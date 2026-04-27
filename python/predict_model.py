# =============================================================================
# CryptoPredictX - Dual LSTM + XGBoost Ensemble Cryptocurrency Price Predictor
# =============================================================================
# Runs two independent prediction pipelines per coin:
#   1. LSTM deep learning model  (sequence-based, 30-day lookback)
#   2. XGBoost gradient-boosted tree model  (flattened tabular features)
#
# Final prediction = weighted ensemble: 0.7 * LSTM  +  0.3 * XGBoost
#
# Extended feature set:
#   - BTC market features
#   - ETH market features
#   - GOLD market features
#   - BTC/ETH ratio
#
# Input   : MySQL database 'cryptopredict'
#           Tables:
#             bitcoin_prices(date, close_price)
#             ethereum_prices(date, close_price)
#             gold_prices(date, close_price)
#
# Usage:
#   python python/predict_model.py         (train + predict)
#   python python/predict_model.py --json  (also saves output/prediction.json)
#   python python/predict_model.py --test  (preflight DB connection check only)
#
# Modes:
#   btc          -> BTC prediction only
#   eth          -> ETH prediction only
#   both         -> BTC + ETH prediction
#   eth_from_btc -> ETH prediction using BTC-derived features only
# =============================================================================

import os
# Suppress TensorFlow C++ noise BEFORE importing TF
os.environ["TF_CPP_MIN_LOG_LEVEL"] = "3"
os.environ["TF_ENABLE_ONEDNN_OPTS"] = "0"
os.environ["CUDA_VISIBLE_DEVICES"] = "-1"  # force CPU to avoid GPU init output

import sys
import json
import math
import logging
import warnings
from pathlib import Path
from datetime import datetime

warnings.filterwarnings("ignore")

import numpy as np
import pandas as pd
import mysql.connector
from sklearn.preprocessing import MinMaxScaler
from sklearn.metrics import mean_squared_error

# Suppress TF Python-level logs
os.environ["TF_CPP_MIN_LOG_LEVEL"] = "3"
import tensorflow as tf

tf.get_logger().setLevel("ERROR")
logging.getLogger("tensorflow").setLevel(logging.ERROR)
logging.getLogger("absl").setLevel(logging.ERROR)

from tensorflow.keras.models import Sequential
from tensorflow.keras.layers import LSTM, Dense, Dropout, Input
from tensorflow.keras.optimizers import Adam
from tensorflow.keras.callbacks import EarlyStopping

from xgboost import XGBRegressor

# -----------------------------------------------------------------------------
# Paths
# -----------------------------------------------------------------------------
ROOT = Path(__file__).resolve().parents[1]   # CryptoPredictX/
OUTPUT_DIR = ROOT / "output"
MODEL_DIR = ROOT / "model"

OUTPUT_JSON = OUTPUT_DIR / "prediction.json"
LOG_FILE = OUTPUT_DIR / "predict.log"

# -----------------------------------------------------------------------------
# MySQL database configuration
# -----------------------------------------------------------------------------
DB_HOST = "localhost"
DB_USER = "root"
DB_PASSWORD = ""
DB_NAME = "cryptopredict"

# -----------------------------------------------------------------------------
# Hyper-parameters
# -----------------------------------------------------------------------------
LOOKBACK = 30
EPOCHS = 50
BATCH_SIZE = 32
TEST_FRACTION = 0.15
LSTM_UNITS_1 = 64
LSTM_UNITS_2 = 32
DROPOUT = 0.2
LR = 0.001
ES_PATIENCE = 7

# XGBoost hyper-parameters
XGB_N_ESTIMATORS = 200
XGB_MAX_DEPTH = 6
XGB_LEARNING_RATE = 0.05
XGB_SUBSAMPLE = 0.8
XGB_COLSAMPLE = 0.8
XGB_RANDOM_STATE = 42

# Ensemble weights
ENSEMBLE_WEIGHT_LSTM = 0.7
ENSEMBLE_WEIGHT_XGB = 0.3

# -----------------------------------------------------------------------------
# ForexFactory USD daily news features
# These are aggregated from forexfactory_events (currency = 'USD') and merged
# into the main dataset by date.  Missing days are filled with 0 (no events).
# Only used in btc / eth / both modes — NOT in eth_from_btc.
# -----------------------------------------------------------------------------
FF_FEATURE_COLS = [
    "usd_total_events",
    "usd_high_impact_count",
    "usd_medium_impact_count",
    "usd_low_impact_count",
    "usd_cpi_flag",
    "usd_nfp_flag",
    "usd_fomc_flag",
    "usd_rate_decision_flag",
]

SAVE_JSON = "--json" in sys.argv
SELF_TEST = "--test" in sys.argv

# Mode: btc, eth, eth_from_btc, both
_mode_idx = next((i for i, a in enumerate(sys.argv) if a == "--mode"), None)
MODE = sys.argv[_mode_idx + 1].lower() if _mode_idx is not None and _mode_idx + 1 < len(sys.argv) else "both"
if MODE not in ("btc", "eth", "eth_from_btc", "both"):
    MODE = "both"

# Optional feature flags (default OFF — must be explicitly enabled by the frontend)
def _flag(name: str) -> bool:
    try:
        idx = sys.argv.index(name)
        return sys.argv[idx + 1] == "1"
    except (ValueError, IndexError):
        return False

USE_GOLD = _flag("--use_gold")
USE_NEWS = _flag("--use_news") and (MODE != "eth_from_btc")  # news N/A for eth_from_btc


# =============================================================================
# Helpers
# =============================================================================

def log(message: str) -> None:
    """Write to predict.log only — never to stdout."""
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
    ts = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    with open(LOG_FILE, "a", encoding="utf-8") as f:
        f.write(f"[{ts}] {message}\n")


def print_json(obj: dict) -> None:
    """The ONLY function that writes to stdout."""
    print(json.dumps(obj, indent=2))
    sys.exit(0)


def load_data_from_db(table: str, prefix: str) -> pd.DataFrame:
    """Load close price data from MySQL and return a clean DataFrame."""
    conn = mysql.connector.connect(
        host=DB_HOST,
        user=DB_USER,
        password=DB_PASSWORD,
        database=DB_NAME,
    )
    try:
        query = f"SELECT date, close_price FROM {table} ORDER BY date ASC"
        df = pd.read_sql(query, conn)
    finally:
        conn.close()

    df.rename(columns={"date": "Date", "close_price": f"{prefix}_close"}, inplace=True)
    df["Date"] = pd.to_datetime(df["Date"]).dt.normalize()
    df[f"{prefix}_close"] = pd.to_numeric(df[f"{prefix}_close"], errors="coerce")
    return df.dropna().sort_values("Date").reset_index(drop=True)


def build_lstm_model(n_features: int, n_steps: int) -> Sequential:
    """Two-layer LSTM with dropout ending in a single Dense output."""
    model = Sequential(
        [
            Input(shape=(n_steps, n_features)),
            LSTM(LSTM_UNITS_1, return_sequences=True),
            Dropout(DROPOUT),
            LSTM(LSTM_UNITS_2),
            Dropout(DROPOUT),
            Dense(1),
        ],
        name="lstm_crypto_predictor",
    )
    model.compile(optimizer=Adam(learning_rate=LR), loss="mse")
    return model


def evaluate_predictions(model, X_te_sc, y_te_raw, target_scaler):
    """Evaluate LSTM predictions in real price scale."""
    y_pred_sc = model.predict(X_te_sc, verbose=0).flatten()
    y_pred = target_scaler.inverse_transform(y_pred_sc.reshape(-1, 1)).flatten()
    rmse = float(math.sqrt(mean_squared_error(y_te_raw, y_pred)))
    ss_res = float(np.sum((y_te_raw - y_pred) ** 2))
    ss_tot = float(np.sum((y_te_raw - np.mean(y_te_raw)) ** 2))
    r2 = float(1 - ss_res / ss_tot) if ss_tot != 0 else 0.0
    confidence = round(max(0.0, min(1.0, r2)) * 100, 2)
    return rmse, r2, confidence


def evaluate_regression_metrics(y_true: np.ndarray, y_pred: np.ndarray):
    """Compute RMSE, R², and confidence for any regressor in real space."""
    rmse = float(math.sqrt(mean_squared_error(y_true, y_pred)))
    ss_res = float(np.sum((y_true - y_pred) ** 2))
    ss_tot = float(np.sum((y_true - np.mean(y_true)) ** 2))
    r2 = float(1 - ss_res / ss_tot) if ss_tot != 0 else 0.0
    confidence = round(max(0.0, min(1.0, r2)) * 100, 2)
    return rmse, r2, confidence


def train_xgboost_model(X_train_flat: np.ndarray, y_train: np.ndarray) -> XGBRegressor:
    """Train XGBoost on flattened sequences."""
    xgb = XGBRegressor(
        n_estimators=XGB_N_ESTIMATORS,
        max_depth=XGB_MAX_DEPTH,
        learning_rate=XGB_LEARNING_RATE,
        subsample=XGB_SUBSAMPLE,
        colsample_bytree=XGB_COLSAMPLE,
        random_state=XGB_RANDOM_STATE,
        verbosity=0,
        n_jobs=-1,
    )
    xgb.fit(X_train_flat, y_train)
    return xgb


def add_market_features(df: pd.DataFrame, prefix: str) -> pd.DataFrame:
    """Add return, volatility, and moving averages for a given asset prefix."""
    for w in (7, 14, 30):
        df[f"{prefix}_ma{w}"] = df[f"{prefix}_close"].rolling(w).mean()

    df[f"{prefix}_return"] = df[f"{prefix}_close"].pct_change(1)
    df[f"{prefix}_vol7d"] = df[f"{prefix}_return"].rolling(7).std()
    return df


def load_forex_features() -> pd.DataFrame:
    """
    Load USD economic calendar events from forexfactory_events and aggregate
    into daily numeric features for model input.

    Only USD events are used.  Non-USD currencies are ignored entirely.
    Flag columns use keyword matching on event_name (case-insensitive):
        usd_cpi_flag           — CPI release
        usd_nfp_flag           — Non-Farm Payrolls
        usd_fomc_flag          — FOMC statement / meeting minutes
        usd_rate_decision_flag — Interest rate / rate decision

    Returns an empty DataFrame if the table does not exist or the query
    fails, so the pipeline degrades gracefully (all FF columns become 0).
    """
    try:
        conn = mysql.connector.connect(
            host=DB_HOST,
            user=DB_USER,
            password=DB_PASSWORD,
            database=DB_NAME,
        )
        try:
            query = """
                SELECT event_date, event_name, impact
                FROM forexfactory_events
                WHERE UPPER(TRIM(currency)) = 'USD'
                ORDER BY event_date ASC
            """
            df = pd.read_sql(query, conn)
        finally:
            conn.close()
    except Exception as exc:
        log(f"ForexFactory feature load skipped: {exc}")
        return pd.DataFrame()

    if df.empty:
        return pd.DataFrame()

    df["event_date"] = pd.to_datetime(df["event_date"]).dt.normalize()
    df["impact_lc"]  = df["impact"].str.lower().fillna("")
    df["name_lc"]    = df["event_name"].str.lower().fillna("")

    # Daily count aggregates
    grp = df.groupby("event_date")
    agg = grp.size().rename("usd_total_events").to_frame()
    agg["usd_high_impact_count"]   = grp["impact_lc"].apply(lambda s: int((s == "high").sum()))
    agg["usd_medium_impact_count"] = grp["impact_lc"].apply(lambda s: int((s == "medium").sum()))
    agg["usd_low_impact_count"]    = grp["impact_lc"].apply(lambda s: int((s == "low").sum()))

    # Keyword flags: 1 if at least one matching event occurred that day
    agg["usd_cpi_flag"]           = grp["name_lc"].apply(
        lambda s: int(s.str.contains(r"\bcpi\b", regex=True).any())
    )
    agg["usd_nfp_flag"]           = grp["name_lc"].apply(
        lambda s: int(s.str.contains(r"non.farm|\bnfp\b", regex=True).any())
    )
    agg["usd_fomc_flag"]          = grp["name_lc"].apply(
        lambda s: int(s.str.contains(r"\bfomc\b", regex=True).any())
    )
    agg["usd_rate_decision_flag"] = grp["name_lc"].apply(
        lambda s: int(s.str.contains(r"rate decision|interest rate", regex=True).any())
    )

    agg = agg.reset_index().rename(columns={"event_date": "Date"})
    return agg.sort_values("Date").reset_index(drop=True)


def weighted_rmse(lstm_rmse, xgb_rmse):
    if lstm_rmse is not None and xgb_rmse is not None:
        return round(ENSEMBLE_WEIGHT_LSTM * lstm_rmse + ENSEMBLE_WEIGHT_XGB * xgb_rmse, 2)
    if lstm_rmse is not None:
        return round(lstm_rmse, 2)
    if xgb_rmse is not None:
        return round(xgb_rmse, 2)
    return None


def weighted_r2(lstm_r2, xgb_r2):
    if lstm_r2 is not None and xgb_r2 is not None:
        return round(ENSEMBLE_WEIGHT_LSTM * lstm_r2 + ENSEMBLE_WEIGHT_XGB * xgb_r2, 4)
    if lstm_r2 is not None:
        return round(lstm_r2, 4)
    if xgb_r2 is not None:
        return round(xgb_r2, 4)
    return None


def weighted_conf(lstm_conf, xgb_conf):
    if lstm_conf is not None and xgb_conf is not None:
        return round(ENSEMBLE_WEIGHT_LSTM * lstm_conf + ENSEMBLE_WEIGHT_XGB * xgb_conf, 2)
    return lstm_conf if lstm_conf is not None else xgb_conf


# =============================================================================
# --test mode
# =============================================================================
if SELF_TEST:
    report = {
        "success": True,
        "mode": "self-test",
        "message": "All checks passed. Ready to run the ensemble pipelines.",
        "checks": {},
    }

    required_tables = [
        ("bitcoin_prices", "bitcoin_prices"),
        ("ethereum_prices", "ethereum_prices"),
        ("gold_prices", "gold_prices"),
    ]

    for label, table in required_tables:
        entry = {"table": table, "host": DB_HOST, "database": DB_NAME}
        try:
            conn = mysql.connector.connect(
                host=DB_HOST,
                user=DB_USER,
                password=DB_PASSWORD,
                database=DB_NAME,
            )
            cursor = conn.cursor()
            cursor.execute(f"SELECT COUNT(*) FROM {table}")
            row_count = cursor.fetchone()[0]
            cursor.close()
            conn.close()

            entry["connected"] = True
            entry["row_count"] = row_count
            entry["ok"] = row_count > 0

            if not entry["ok"]:
                entry["error"] = "Table exists but has no rows."
                report["success"] = False
                report["message"] = "Empty table found."
        except Exception as e:
            entry["connected"] = False
            entry["ok"] = False
            entry["error"] = str(e)
            report["success"] = False
            report["message"] = "Database connection failed."

        report["checks"][label] = entry

    print_json(report)


# =============================================================================
# Main prediction pipeline
# =============================================================================
try:
    log("=" * 60)
    log("Starting LSTM + XGBoost ensemble prediction pipeline")

    # -------------------------------------------------------------------------
    # 1. Load data from MySQL
    # -------------------------------------------------------------------------
    btc = load_data_from_db("bitcoin_prices", "btc")
    eth = load_data_from_db("ethereum_prices", "eth")
    log(f"Loaded BTC rows: {len(btc)} | ETH rows: {len(eth)}")

    if USE_GOLD:
        gold = load_data_from_db("gold_prices", "gold")
        log(f"Loaded GOLD rows: {len(gold)}")
    else:
        gold = None
        log("Gold features disabled (use_gold=0)")

    if USE_NEWS:
        forex_daily = load_forex_features()
        if not forex_daily.empty:
            log(f"Loaded ForexFactory USD features: {len(forex_daily)} days")
        else:
            log("ForexFactory features not available — news columns will be zero.")
    else:
        forex_daily = pd.DataFrame()
        log("News features disabled (use_news=0)")

    # Align by date — inner-join only the sources that are active
    data = pd.merge(btc, eth, on="Date", how="inner")
    if USE_GOLD and gold is not None:
        data = pd.merge(data, gold, on="Date", how="inner")
    data = data.sort_values("Date").reset_index(drop=True)

    # Merge USD news features (left join — missing days become 0)
    if USE_NEWS and not forex_daily.empty:
        data = pd.merge(data, forex_daily, on="Date", how="left")
    for _ff_col in FF_FEATURE_COLS:
        if _ff_col not in data.columns:
            data[_ff_col] = 0
    data[FF_FEATURE_COLS] = data[FF_FEATURE_COLS].fillna(0).astype(np.float32)

    log(f"Rows after merge: {len(data)}")

    # -------------------------------------------------------------------------
    # 2. Feature engineering
    # -------------------------------------------------------------------------
    data = add_market_features(data, "btc")
    data = add_market_features(data, "eth")
    if USE_GOLD:
        data = add_market_features(data, "gold")

    # Cross-asset ratio
    data["btc_eth_ratio"] = data["btc_close"] / data["eth_close"]

    data = data.dropna().reset_index(drop=True)
    log(f"Rows after feature engineering + dropna: {len(data)}")

    # -------------------------------------------------------------------------
    # 3. Feature selection — built dynamically from enabled flags
    # -------------------------------------------------------------------------
    if MODE == "eth_from_btc":
        # eth_from_btc: BTC-derived features only; gold/news never included.
        FEATURE_COLS = [
            "btc_close", "btc_return", "btc_vol7d",
            "btc_ma7", "btc_ma14", "btc_ma30",
        ]
    else:
        # Base crypto features — always included
        FEATURE_COLS = [
            "btc_close", "btc_return", "btc_vol7d",
            "btc_ma7", "btc_ma14", "btc_ma30",
            "eth_close", "eth_return", "eth_vol7d",
            "eth_ma7", "eth_ma14", "eth_ma30",
            "btc_eth_ratio",
        ]
        if USE_GOLD:
            FEATURE_COLS += [
                "gold_close", "gold_return", "gold_vol7d",
                "gold_ma7", "gold_ma14", "gold_ma30",
            ]
        if USE_NEWS:
            FEATURE_COLS += FF_FEATURE_COLS

    N_FEATURES = len(FEATURE_COLS)
    log(f"Mode: {MODE} | Feature count: {N_FEATURES}")

    X_raw = data[FEATURE_COLS].values
    y_btc = data["btc_close"].values
    y_eth = data["eth_close"].values

    # -------------------------------------------------------------------------
    # 4. Build rolling lookback sequences
    # -------------------------------------------------------------------------
    X_seq, y_btc_seq, y_eth_seq = [], [], []

    for s in range(len(X_raw) - LOOKBACK):
        X_seq.append(X_raw[s:s + LOOKBACK])
        y_btc_seq.append(y_btc[s + LOOKBACK])
        y_eth_seq.append(y_eth[s + LOOKBACK])

    X_seq = np.array(X_seq, dtype=np.float32)
    y_btc_seq = np.array(y_btc_seq, dtype=np.float32)
    y_eth_seq = np.array(y_eth_seq, dtype=np.float32)

    N = len(X_seq)
    log(f"Sequences built: {N} | shape: {X_seq.shape}")

    # -------------------------------------------------------------------------
    # 5. Chronological train/test split
    # -------------------------------------------------------------------------
    split = int(N * (1 - TEST_FRACTION))

    X_train = X_seq[:split]
    X_test = X_seq[split:]

    yb_train = y_btc_seq[:split]
    yb_test = y_btc_seq[split:]

    ye_train = y_eth_seq[:split]
    ye_test = y_eth_seq[split:]

    log(f"Train: {len(X_train)} sequences | Test: {len(X_test)} sequences")

    # -------------------------------------------------------------------------
    # 6. Scale features and targets
    # -------------------------------------------------------------------------
    n_tr = len(X_train)
    n_te = len(X_test)

    feat_scaler = MinMaxScaler(feature_range=(0, 1))
    feat_scaler.fit(X_train.reshape(n_tr * LOOKBACK, N_FEATURES))

    X_train_sc = feat_scaler.transform(
        X_train.reshape(n_tr * LOOKBACK, N_FEATURES)
    ).reshape(n_tr, LOOKBACK, N_FEATURES)

    X_test_sc = feat_scaler.transform(
        X_test.reshape(n_te * LOOKBACK, N_FEATURES)
    ).reshape(n_te, LOOKBACK, N_FEATURES)

    btc_scaler = MinMaxScaler(feature_range=(0, 1))
    eth_scaler = MinMaxScaler(feature_range=(0, 1))

    yb_train_sc = btc_scaler.fit_transform(yb_train.reshape(-1, 1)).flatten()
    ye_train_sc = eth_scaler.fit_transform(ye_train.reshape(-1, 1)).flatten()

    # -------------------------------------------------------------------------
    # 7. Shared early-stopping callback
    # -------------------------------------------------------------------------
    def make_es():
        return EarlyStopping(
            monitor="val_loss",
            patience=ES_PATIENCE,
            restore_best_weights=True,
            verbose=0,
        )

    # Flatten for XGBoost
    X_train_flat = X_train_sc.reshape(n_tr, LOOKBACK * N_FEATURES)
    X_test_flat = X_test_sc.reshape(n_te, LOOKBACK * N_FEATURES)

    # -------------------------------------------------------------------------
    # 8. Train LSTM models
    # -------------------------------------------------------------------------
    btc_model = None
    if MODE in ("btc", "both"):
        log("Training BTC LSTM pipeline ...")
        btc_model = build_lstm_model(N_FEATURES, LOOKBACK)
        btc_model.fit(
            X_train_sc,
            yb_train_sc,
            validation_split=0.1,
            epochs=EPOCHS,
            batch_size=BATCH_SIZE,
            callbacks=[make_es()],
            verbose=0,
        )

    eth_model = None
    if MODE in ("eth", "both", "eth_from_btc"):
        log("Training ETH LSTM pipeline ...")
        eth_model = build_lstm_model(N_FEATURES, LOOKBACK)
        eth_model.fit(
            X_train_sc,
            ye_train_sc,
            validation_split=0.1,
            epochs=EPOCHS,
            batch_size=BATCH_SIZE,
            callbacks=[make_es()],
            verbose=0,
        )

    # -------------------------------------------------------------------------
    # 9. Train XGBoost models
    # -------------------------------------------------------------------------
    btc_xgb = None
    if MODE in ("btc", "both"):
        log("Training BTC XGBoost model ...")
        btc_xgb = train_xgboost_model(X_train_flat, yb_train)

    eth_xgb = None
    if MODE in ("eth", "both", "eth_from_btc"):
        log("Training ETH XGBoost model ...")
        eth_xgb = train_xgboost_model(X_train_flat, ye_train)

    # -------------------------------------------------------------------------
    # 10. Evaluate models
    # -------------------------------------------------------------------------
    btc_lstm_rmse = btc_lstm_r2 = btc_lstm_conf = None
    eth_lstm_rmse = eth_lstm_r2 = eth_lstm_conf = None
    btc_xgb_rmse = btc_xgb_r2 = btc_xgb_conf = None
    eth_xgb_rmse = eth_xgb_r2 = eth_xgb_conf = None

    if btc_model is not None:
        btc_lstm_rmse, btc_lstm_r2, btc_lstm_conf = evaluate_predictions(
            btc_model, X_test_sc, yb_test, btc_scaler
        )
        log(f"BTC LSTM RMSE={btc_lstm_rmse:,.2f} R2={btc_lstm_r2:.4f} Conf={btc_lstm_conf}")

    if eth_model is not None:
        eth_lstm_rmse, eth_lstm_r2, eth_lstm_conf = evaluate_predictions(
            eth_model, X_test_sc, ye_test, eth_scaler
        )
        log(f"ETH LSTM RMSE={eth_lstm_rmse:,.2f} R2={eth_lstm_r2:.4f} Conf={eth_lstm_conf}")

    if btc_xgb is not None:
        btc_xgb_pred_te = btc_xgb.predict(X_test_flat)
        btc_xgb_rmse, btc_xgb_r2, btc_xgb_conf = evaluate_regression_metrics(yb_test, btc_xgb_pred_te)
        log(f"BTC XGBoost RMSE={btc_xgb_rmse:,.2f} R2={btc_xgb_r2:.4f} Conf={btc_xgb_conf}")

    if eth_xgb is not None:
        eth_xgb_pred_te = eth_xgb.predict(X_test_flat)
        eth_xgb_rmse, eth_xgb_r2, eth_xgb_conf = evaluate_regression_metrics(ye_test, eth_xgb_pred_te)
        log(f"ETH XGBoost RMSE={eth_xgb_rmse:,.2f} R2={eth_xgb_r2:.4f} Conf={eth_xgb_conf}")

    # -------------------------------------------------------------------------
    # 11. Next-day prediction
    # -------------------------------------------------------------------------
    last_seq_raw = X_raw[-LOOKBACK:]
    last_seq_sc = feat_scaler.transform(last_seq_raw).reshape(1, LOOKBACK, N_FEATURES)
    last_flat = last_seq_sc.reshape(1, LOOKBACK * N_FEATURES)

    btc_lstm_next = None
    eth_lstm_next = None
    btc_xgb_next = None
    eth_xgb_next = None

    if btc_model is not None:
        btc_lstm_sc = float(btc_model.predict(last_seq_sc, verbose=0)[0, 0])
        btc_lstm_next = float(btc_scaler.inverse_transform([[btc_lstm_sc]])[0, 0])
        log(f"BTC LSTM next-day: {btc_lstm_next:,.2f}")

    if eth_model is not None:
        eth_lstm_sc = float(eth_model.predict(last_seq_sc, verbose=0)[0, 0])
        eth_lstm_next = float(eth_scaler.inverse_transform([[eth_lstm_sc]])[0, 0])
        log(f"ETH LSTM next-day: {eth_lstm_next:,.2f}")

    if btc_xgb is not None:
        btc_xgb_next = float(btc_xgb.predict(last_flat)[0])
        log(f"BTC XGBoost next-day: {btc_xgb_next:,.2f}")

    if eth_xgb is not None:
        eth_xgb_next = float(eth_xgb.predict(last_flat)[0])
        log(f"ETH XGBoost next-day: {eth_xgb_next:,.2f}")

    # -------------------------------------------------------------------------
    # 12. Ensemble prediction
    # -------------------------------------------------------------------------
    btc_ensemble = None
    if btc_lstm_next is not None and btc_xgb_next is not None:
        btc_ensemble = ENSEMBLE_WEIGHT_LSTM * btc_lstm_next + ENSEMBLE_WEIGHT_XGB * btc_xgb_next
    elif btc_lstm_next is not None:
        btc_ensemble = btc_lstm_next
    elif btc_xgb_next is not None:
        btc_ensemble = btc_xgb_next

    eth_ensemble = None
    if eth_lstm_next is not None and eth_xgb_next is not None:
        eth_ensemble = ENSEMBLE_WEIGHT_LSTM * eth_lstm_next + ENSEMBLE_WEIGHT_XGB * eth_xgb_next
    elif eth_lstm_next is not None:
        eth_ensemble = eth_lstm_next
    elif eth_xgb_next is not None:
        eth_ensemble = eth_xgb_next

    if btc_ensemble is not None:
        log(f"BTC Ensemble next-day: {btc_ensemble:,.2f}")
    if eth_ensemble is not None:
        log(f"ETH Ensemble next-day: {eth_ensemble:,.2f}")

    last_btc = float(data["btc_close"].iloc[-1])
    last_eth = float(data["eth_close"].iloc[-1])
    last_date = str(data["Date"].iloc[-1].date())
    if USE_GOLD and "gold_close" in data.columns:
        last_gold = float(data["gold_close"].iloc[-1])
        log(f"Last known GOLD close used in dataset: {last_gold:,.2f}")
    else:
        last_gold = None

    # -------------------------------------------------------------------------
    # 13. Save models
    # -------------------------------------------------------------------------
    try:
        MODEL_DIR.mkdir(parents=True, exist_ok=True)
        if btc_model is not None:
            btc_model.save(str(MODEL_DIR / "btc_lstm.keras"))
        if eth_model is not None:
            fname = "eth_from_btc_lstm.keras" if MODE == "eth_from_btc" else "eth_lstm.keras"
            eth_model.save(str(MODEL_DIR / fname))
        log("Model(s) saved to model/")
    except Exception as e:
        log(f"Model save skipped: {e}")

    # -------------------------------------------------------------------------
    # 14. Build JSON result
    # -------------------------------------------------------------------------
    # Dynamic method label based on active features
    _method_parts = ["LSTM + XGBoost Ensemble"]
    if USE_GOLD:
        _method_parts.append("Gold Features")
    if USE_NEWS:
        _method_parts.append("USD News Features")
    _method_label = " + ".join(_method_parts)
    _eth_method_label = (
        "LSTM + XGBoost Ensemble on BTC-derived features"
        if MODE == "eth_from_btc"
        else _method_label
    )

    btc_pred_block = None
    if btc_ensemble is not None:
        btc_pred_block = {
            "status": "ok",
            "predicted_next_day_btc_close": round(btc_ensemble, 2),
            "last_known_btc_close": round(last_btc, 2),
            "rmse": weighted_rmse(btc_lstm_rmse, btc_xgb_rmse),
            "r2": weighted_r2(btc_lstm_r2, btc_xgb_r2),
            "confidence": weighted_conf(btc_lstm_conf, btc_xgb_conf),
            "last_updated": last_date,
            "lstm_prediction": round(btc_lstm_next, 2) if btc_lstm_next is not None else None,
            "xgboost_prediction": round(btc_xgb_next, 2) if btc_xgb_next is not None else None,
            "ensemble_prediction": round(btc_ensemble, 2),
            "lstm_rmse": round(btc_lstm_rmse, 2) if btc_lstm_rmse is not None else None,
            "xgboost_rmse": round(btc_xgb_rmse, 2) if btc_xgb_rmse is not None else None,
            "lstm_r2": round(btc_lstm_r2, 4) if btc_lstm_r2 is not None else None,
            "xgboost_r2": round(btc_xgb_r2, 4) if btc_xgb_r2 is not None else None,
            "method": _method_label,
            "used_gold": USE_GOLD,
            "used_news": USE_NEWS,
        }

    eth_pred_block = None
    if eth_ensemble is not None:
        eth_pred_block = {
            "status": "ok",
            "predicted_next_day_eth_close": round(eth_ensemble, 2),
            "last_known_eth_close": round(last_eth, 2),
            "rmse": weighted_rmse(eth_lstm_rmse, eth_xgb_rmse),
            "r2": weighted_r2(eth_lstm_r2, eth_xgb_r2),
            "confidence": weighted_conf(eth_lstm_conf, eth_xgb_conf),
            "last_updated": last_date,
            "lstm_prediction": round(eth_lstm_next, 2) if eth_lstm_next is not None else None,
            "xgboost_prediction": round(eth_xgb_next, 2) if eth_xgb_next is not None else None,
            "ensemble_prediction": round(eth_ensemble, 2),
            "lstm_rmse": round(eth_lstm_rmse, 2) if eth_lstm_rmse is not None else None,
            "xgboost_rmse": round(eth_xgb_rmse, 2) if eth_xgb_rmse is not None else None,
            "lstm_r2": round(eth_lstm_r2, 4) if eth_lstm_r2 is not None else None,
            "xgboost_r2": round(eth_xgb_r2, 4) if eth_xgb_r2 is not None else None,
            "method": _eth_method_label,
            "used_gold": USE_GOLD,
            "used_news": USE_NEWS,
        }

    result = {
        "success": True,
        "status": "ok",
        "mode": MODE,
        "btc_prediction": btc_pred_block,
        "eth_prediction": eth_pred_block,
        "last_updated": last_date,
        "train_rows": int(n_tr),
        "test_rows": int(n_te),
        "features_used": N_FEATURES,
        "lookback_days": LOOKBACK,
        "used_gold": USE_GOLD,
        "used_news": USE_NEWS,
        "message": f"Prediction complete ({_method_label}).",
    }

    if SAVE_JSON:
        OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
        with open(OUTPUT_JSON, "w", encoding="utf-8") as f:
            json.dump(result, f, indent=2)
        log("Saved output/prediction.json")

    print_json(result)

except Exception as exc:
    import traceback

    tb = traceback.format_exc()
    try:
        log(f"FATAL ERROR: {exc}\n{tb}")
    except Exception:
        pass

    print(json.dumps({
        "success": False,
        "status": "error",
        "error": str(exc),
        "btc_prediction": None,
        "eth_prediction": None,
        "message": f"Ensemble pipeline failed: {exc}",
    }, indent=2))
    sys.exit(1)