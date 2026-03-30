# =============================================================================
# CryptoPredictX - Dual LSTM Cryptocurrency Price Predictor
# =============================================================================
# Runs two independent LSTM deep learning pipelines:
#   1. BTC pipeline - predicts Bitcoin next-day closing price
#   2. ETH pipeline - predicts Ethereum next-day closing price
#
# Both pipelines share a unified feature set built from historical
# BTC and ETH market data (price, returns, moving averages,
# volatility, BTC/ETH ratio) over a 30-day lookback window.
#
# Input   : MySQL database 'cryptopredict'
#           Tables: bitcoin_prices(date, close_price)
#                   ethereum_prices(date, close_price)
#
# Usage:
#   python python/predict_model.py         (train both + predict)
#   python python/predict_model.py --json  (also saves output/prediction.json)
#   python python/predict_model.py --test  (preflight DB connection check only)
#
# Output JSON:
#   success, status, btc_prediction{}, eth_prediction{},
#   last_updated, train_rows, test_rows, features_used,
#   lookback_days, message
# =============================================================================

import os
# Suppress TensorFlow C++ noise BEFORE importing TF
os.environ['TF_CPP_MIN_LOG_LEVEL'] = '3'
os.environ['TF_ENABLE_ONEDNN_OPTS'] = '0'
os.environ['CUDA_VISIBLE_DEVICES']  = '-1'   # force CPU to avoid GPU init output

import sys
import json
import math
import logging
import warnings
warnings.filterwarnings('ignore')

import numpy  as np
import pandas as pd
import mysql.connector
from pathlib  import Path
from datetime import datetime
from sklearn.preprocessing import MinMaxScaler
from sklearn.metrics       import mean_squared_error

# Suppress TF Python-level logs
os.environ['TF_CPP_MIN_LOG_LEVEL'] = '3'
import tensorflow as tf
tf.get_logger().setLevel('ERROR')
logging.getLogger('tensorflow').setLevel(logging.ERROR)
logging.getLogger('absl').setLevel(logging.ERROR)

from tensorflow.keras.models    import Sequential
from tensorflow.keras.layers    import LSTM, Dense, Dropout, Input
from tensorflow.keras.optimizers import Adam
from tensorflow.keras.callbacks  import EarlyStopping

# -- Paths (always relative to this script file, independent of CWD) ---------
ROOT       = Path(__file__).resolve().parents[1]   # CryptoPredictX/
OUTPUT_DIR = ROOT / 'output'
MODEL_DIR  = ROOT / 'model'

OUTPUT_JSON = OUTPUT_DIR / 'prediction.json'
LOG_FILE    = OUTPUT_DIR / 'predict.log'

# -- MySQL database configuration ---------------------------------------------
DB_HOST     = 'localhost'
DB_USER     = 'root'
DB_PASSWORD = ''
DB_NAME     = 'cryptopredict'

# -- Hyper-parameters ---------------------------------------------------------
LOOKBACK      = 30     # rolling window size in days
EPOCHS        = 50     # max training epochs
BATCH_SIZE    = 32
TEST_FRACTION = 0.15   # last 15% of sequences held out for evaluation
LSTM_UNITS_1  = 64
LSTM_UNITS_2  = 32
DROPOUT       = 0.2
LR            = 0.001
ES_PATIENCE   = 7      # early-stopping patience

SAVE_JSON = '--json' in sys.argv
SELF_TEST = '--test' in sys.argv

# Mode: btc (BTC only), eth (ETH only), eth_from_btc (ETH from BTC features only), both (default)
_mode_idx = next((i for i, a in enumerate(sys.argv) if a == '--mode'), None)
MODE = sys.argv[_mode_idx + 1].lower() if _mode_idx is not None and _mode_idx + 1 < len(sys.argv) else 'both'
if MODE not in ('btc', 'eth', 'eth_from_btc', 'both'):
    MODE = 'both'


# =============================================================================
# Helpers
# =============================================================================

def log(message: str) -> None:
    """Write to predict.log only — never to stdout."""
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
    ts = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    with open(LOG_FILE, 'a', encoding='utf-8') as f:
        f.write(f'[{ts}] {message}\n')


def print_json(obj: dict) -> None:
    """The ONLY function that writes to stdout. Exits after printing."""
    print(json.dumps(obj, indent=2))
    sys.exit(0)


def load_data_from_db(table: str, prefix: str) -> pd.DataFrame:
    """Load close price data from MySQL and return a clean DataFrame.

    Returns columns: Date, {prefix}_close
    Sorted ascending by date, no nulls.
    """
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
    df.rename(columns={'date': 'Date', 'close_price': f'{prefix}_close'}, inplace=True)
    df['Date'] = pd.to_datetime(df['Date']).dt.normalize()
    df[f'{prefix}_close'] = pd.to_numeric(df[f'{prefix}_close'], errors='coerce')
    return df.dropna().sort_values('Date').reset_index(drop=True)


def build_lstm_model(n_features: int, n_steps: int) -> Sequential:
    """
    Two-layer LSTM with dropout, ending in a single Dense output.
    Architecture: LSTM(64) -> Dropout -> LSTM(32) -> Dropout -> Dense(1)
    Suitable for a university deep learning forecasting project.
    """
    model = Sequential([
        Input(shape=(n_steps, n_features)),
        LSTM(LSTM_UNITS_1, return_sequences=True),
        Dropout(DROPOUT),
        LSTM(LSTM_UNITS_2),
        Dropout(DROPOUT),
        Dense(1),
    ], name='lstm_crypto_predictor')
    model.compile(optimizer=Adam(learning_rate=LR), loss='mse')
    return model


def evaluate_predictions(model, X_te_sc, y_te_raw, target_scaler):
    """
    Predict on scaled test sequences, inverse-transform to real price scale,
    and compute RMSE and R^2.
    """
    y_pred_sc = model.predict(X_te_sc, verbose=0).flatten()
    y_pred    = target_scaler.inverse_transform(y_pred_sc.reshape(-1, 1)).flatten()
    rmse      = float(math.sqrt(mean_squared_error(y_te_raw, y_pred)))
    ss_res    = float(np.sum((y_te_raw - y_pred) ** 2))
    ss_tot    = float(np.sum((y_te_raw - np.mean(y_te_raw)) ** 2))
    r2        = float(1 - ss_res / ss_tot) if ss_tot != 0 else 0.0
    confidence = round(max(0.0, min(1.0, r2)) * 100, 2)
    return rmse, r2, confidence


# =============================================================================
# --test mode: preflight DB connection check only, no training
# =============================================================================
if SELF_TEST:
    report = {
        'success': True, 'mode': 'self-test',
        'message': 'All checks passed. Ready to run the LSTM pipelines.',
        'checks': {},
    }
    for label, table in [('bitcoin_prices', 'bitcoin_prices'), ('ethereum_prices', 'ethereum_prices')]:
        entry = {'table': table, 'host': DB_HOST, 'database': DB_NAME}
        try:
            conn = mysql.connector.connect(
                host=DB_HOST, user=DB_USER,
                password=DB_PASSWORD, database=DB_NAME,
            )
            cursor = conn.cursor()
            cursor.execute(f"SELECT COUNT(*) FROM {table}")
            row_count = cursor.fetchone()[0]
            cursor.close()
            conn.close()
            entry['connected'] = True
            entry['row_count'] = row_count
            entry['ok']        = row_count > 0
            if not entry['ok']:
                entry['error']    = 'Table exists but has no rows.'
                report['success'] = False
                report['message'] = 'Empty table found.'
        except Exception as e:
            entry['connected'] = False
            entry['ok']        = False
            entry['error']     = str(e)
            report['success']  = False
            report['message']  = 'Database connection failed.'
        report['checks'][label] = entry
    print_json(report)


# =============================================================================
# Main dual prediction pipeline
# =============================================================================
try:
    log('=' * 60)
    log('Starting dual LSTM prediction pipeline')

    # -- 1. Load data from MySQL ----------------------------------------------
    btc = load_data_from_db('bitcoin_prices',  'btc')
    eth = load_data_from_db('ethereum_prices', 'eth')
    log(f'Loaded  BTC rows: {len(btc)}  |  ETH rows: {len(eth)}')

    # Align by date (inner join — only days present in both datasets)
    data = pd.merge(btc, eth, on='Date', how='inner')
    data = data.sort_values('Date').reset_index(drop=True)
    log(f'Rows after inner-join merge: {len(data)}')

    # -- 2. Feature engineering -----------------------------------------------
    # Moving averages (rolling windows over raw close price)
    for w in [7, 14, 30]:
        data[f'btc_ma{w}'] = data['btc_close'].rolling(w).mean()
        data[f'eth_ma{w}'] = data['eth_close'].rolling(w).mean()

    # Daily log-returns
    data['btc_return'] = data['btc_close'].pct_change(1)
    data['eth_return'] = data['eth_close'].pct_change(1)

    # Rolling 7-day volatility (std of daily returns)
    data['btc_vol7d'] = data['btc_return'].rolling(7).std()
    data['eth_vol7d'] = data['eth_return'].rolling(7).std()

    # Cross-asset ratio (captures relative BTC/ETH pricing dynamics)
    data['btc_eth_ratio'] = data['btc_close'] / data['eth_close']

    data = data.dropna().reset_index(drop=True)
    log(f'Rows after feature engineering + dropna: {len(data)}')

    # -- 3. Define feature set based on prediction mode -----------------------
    if MODE == 'eth_from_btc':
        # Only BTC-derived features — tests cross-asset predictability
        FEATURE_COLS = [
            'btc_close',  'btc_return', 'btc_vol7d',
            'btc_ma7',    'btc_ma14',   'btc_ma30',
        ]
    else:
        FEATURE_COLS = [
            'btc_close',    'btc_return',  'btc_vol7d',
            'btc_ma7',      'btc_ma14',    'btc_ma30',
            'eth_close',    'eth_return',  'eth_vol7d',
            'eth_ma7',      'eth_ma14',    'eth_ma30',
            'btc_eth_ratio',
        ]
    N_FEATURES = len(FEATURE_COLS)
    log(f'Mode: {MODE}  |  Feature count: {N_FEATURES}')

    X_raw  = data[FEATURE_COLS].values   # [N_rows, N_FEATURES]
    y_btc  = data['btc_close'].values    # BTC close price (target)
    y_eth  = data['eth_close'].values    # ETH close price (target)

    # -- 4. Build rolling lookback sequences ----------------------------------
    # For each position s, the input is the LOOKBACK rows of features ending at s+LOOKBACK-1,
    # and the target is the close price at s+LOOKBACK (the "next day" relative to the window).
    X_seq, y_btc_seq, y_eth_seq = [], [], []
    for s in range(len(X_raw) - LOOKBACK):
        X_seq.append(X_raw[s : s + LOOKBACK])        # [LOOKBACK, N_FEATURES]
        y_btc_seq.append(y_btc[s + LOOKBACK])         # scalar
        y_eth_seq.append(y_eth[s + LOOKBACK])         # scalar

    X_seq     = np.array(X_seq,     dtype=np.float32)  # [N, LOOKBACK, N_FEATURES]
    y_btc_seq = np.array(y_btc_seq, dtype=np.float32)  # [N]
    y_eth_seq = np.array(y_eth_seq, dtype=np.float32)  # [N]
    N = len(X_seq)
    log(f'Sequences built: {N}  shape: {X_seq.shape}')

    # -- 5. Chronological train / test split (no shuffling) -------------------
    split    = int(N * (1 - TEST_FRACTION))
    X_train  = X_seq[:split];    X_test  = X_seq[split:]
    yb_train = y_btc_seq[:split]; yb_test = y_btc_seq[split:]
    ye_train = y_eth_seq[:split]; ye_test = y_eth_seq[split:]
    log(f'Train: {len(X_train)} sequences  |  Test: {len(X_test)} sequences')

    # -- 6. Scale features (fit on training data only) ------------------------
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

    # Scale targets separately so each can be independently inverse-transformed
    btc_scaler = MinMaxScaler(feature_range=(0, 1))
    eth_scaler = MinMaxScaler(feature_range=(0, 1))

    yb_train_sc = btc_scaler.fit_transform(yb_train.reshape(-1, 1)).flatten()
    yb_test_sc  = btc_scaler.transform(yb_test.reshape(-1, 1)).flatten()
    ye_train_sc = eth_scaler.fit_transform(ye_train.reshape(-1, 1)).flatten()
    ye_test_sc  = eth_scaler.transform(ye_test.reshape(-1, 1)).flatten()

    # -- 7. Shared early-stopping callback ------------------------------------
    def make_es():
        return EarlyStopping(
            monitor='val_loss', patience=ES_PATIENCE,
            restore_best_weights=True, verbose=0,
        )

    # -- 8. Train BTC LSTM pipeline (skipped for eth / eth_from_btc modes) ----
    btc_model = None
    if MODE in ('btc', 'both'):
        log('Training BTC LSTM pipeline ...')
        btc_model = build_lstm_model(N_FEATURES, LOOKBACK)
        btc_model.fit(
            X_train_sc, yb_train_sc,
            validation_split=0.1,
            epochs=EPOCHS, batch_size=BATCH_SIZE,
            callbacks=[make_es()], verbose=0,
        )

    # -- 9. Train ETH LSTM pipeline -------------------------------------------
    eth_model = None
    if MODE in ('eth', 'both', 'eth_from_btc'):
        log('Training ETH LSTM pipeline ...')
        eth_model = build_lstm_model(N_FEATURES, LOOKBACK)
        eth_model.fit(
            X_train_sc, ye_train_sc,
            validation_split=0.1,
            epochs=EPOCHS, batch_size=BATCH_SIZE,
            callbacks=[make_es()], verbose=0,
        )

    # -- 10. Evaluate on test set (in real price scale) -----------------------
    btc_rmse = btc_r2 = btc_conf = None
    eth_rmse = eth_r2 = eth_conf = None
    if btc_model is not None:
        btc_rmse, btc_r2, btc_conf = evaluate_predictions(
            btc_model, X_test_sc, yb_test, btc_scaler
        )
        log(f'BTC LSTM  RMSE={btc_rmse:,.0f}  R2={btc_r2:.4f}  Conf={btc_conf}')
    if eth_model is not None:
        eth_rmse, eth_r2, eth_conf = evaluate_predictions(
            eth_model, X_test_sc, ye_test, eth_scaler
        )
        log(f'ETH LSTM  RMSE={eth_rmse:,.0f}  R2={eth_r2:.4f}  Conf={eth_conf}')

    # -- 11. Predict next-day close (using last LOOKBACK rows of data) ---------
    last_seq_raw = X_raw[-LOOKBACK:]
    last_seq_sc  = feat_scaler.transform(last_seq_raw).reshape(1, LOOKBACK, N_FEATURES)

    btc_next = None
    eth_next = None
    if btc_model is not None:
        btc_next_sc = float(btc_model.predict(last_seq_sc, verbose=0)[0, 0])
        btc_next    = float(btc_scaler.inverse_transform([[btc_next_sc]])[0, 0])
        log(f'BTC next-day prediction: {btc_next:,.2f}')
    if eth_model is not None:
        eth_next_sc = float(eth_model.predict(last_seq_sc, verbose=0)[0, 0])
        eth_next    = float(eth_scaler.inverse_transform([[eth_next_sc]])[0, 0])
        log(f'ETH next-day prediction: {eth_next:,.2f}')

    last_btc  = float(data['btc_close'].iloc[-1])
    last_eth  = float(data['eth_close'].iloc[-1])
    last_date = str(data['Date'].iloc[-1].date())

    # -- 12. Optionally save models -------------------------------------------
    try:
        MODEL_DIR.mkdir(parents=True, exist_ok=True)
        if btc_model is not None:
            btc_model.save(str(MODEL_DIR / 'btc_lstm.keras'))
        if eth_model is not None:
            fname = 'eth_from_btc_lstm.keras' if MODE == 'eth_from_btc' else 'eth_lstm.keras'
            eth_model.save(str(MODEL_DIR / fname))
        log('Model(s) saved to model/')
    except Exception as e:
        log(f'Model save skipped: {e}')

    # -- 13. Build and output result JSON -------------------------------------
    btc_pred_block = None
    if btc_next is not None:
        btc_pred_block = {
            'status':                       'ok',
            'predicted_next_day_btc_close': round(btc_next, 2),
            'last_known_btc_close':         round(last_btc, 2),
            'rmse':                         round(btc_rmse, 2),
            'r2':                           round(btc_r2, 4),
            'confidence':                   btc_conf,
            'last_updated':                 last_date,
        }
    eth_pred_block = None
    if eth_next is not None:
        eth_pred_block = {
            'status':                       'ok',
            'predicted_next_day_eth_close': round(eth_next, 2),
            'last_known_eth_close':         round(last_eth, 2),
            'rmse':                         round(eth_rmse, 2),
            'r2':                           round(eth_r2, 4),
            'confidence':                   eth_conf,
            'last_updated':                 last_date,
            'method': 'LSTM on BTC features only' if MODE == 'eth_from_btc' else 'LSTM',
        }
    _mode_msgs = {
        'btc':         'BTC next-day close prediction (LSTM).',
        'eth':         'ETH next-day close prediction (LSTM).',
        'eth_from_btc':'ETH predicted from BTC features only (cross-asset LSTM).',
        'both':        'BTC and ETH next-day close predictions complete (Dual LSTM).',
    }
    result = {
        'success':        True,
        'status':         'ok',
        'mode':           MODE,
        'btc_prediction': btc_pred_block,
        'eth_prediction': eth_pred_block,
        'last_updated':   last_date,
        'train_rows':     int(n_tr),
        'test_rows':      int(n_te),
        'features_used':  N_FEATURES,
        'lookback_days':  LOOKBACK,
        'message':        _mode_msgs.get(MODE, 'Prediction complete.'),
    }

    if SAVE_JSON:
        OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
        with open(OUTPUT_JSON, 'w', encoding='utf-8') as f:
            json.dump(result, f, indent=2)
        log('Saved output/prediction.json')

    print_json(result)

except Exception as exc:
    import traceback
    tb = traceback.format_exc()
    try:
        log(f'FATAL ERROR: {exc}\n{tb}')
    except Exception:
        pass
    print(json.dumps({
        'success':        False,
        'status':         'error',
        'error':          str(exc),
        'btc_prediction': None,
        'eth_prediction': None,
        'message':        f'Dual LSTM pipeline failed: {exc}',
    }, indent=2))
    sys.exit(1)