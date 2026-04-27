"""
update_market_data.py
=====================
CryptoPredictX — Database maintenance script.

PURPOSE
-------
Fetches daily closing prices for Bitcoin (BTCUSDT), Ethereum (ETHUSDT),
and Gold from the public Binance Klines API and stores them in
a local MySQL database.

Gold symbol is resolved dynamically via the Binance exchangeInfo endpoint
(candidates tried in order: XAUUSDT, PAXGUSDT, XAUTUSDT).  If none are
traded on Binance the gold update is skipped cleanly.

  - First run  : downloads the full available history
                   BTC  → ~2017-08-17
                   ETH  → ~2017-11-09
                   GOLD → depends on which symbol is active on Binance
  - Later runs : only fetches rows that are newer than the latest date in the DB

This script does NOT train or run any model.
Run it once before training and again whenever you want fresh prices.

USAGE
-----
    python update_market_data.py

REQUIREMENTS
------------
    pip install requests pandas mysql-connector-python

DATABASE
--------
    host     : localhost
    user     : root
    password : (empty)
    database : cryptopredict

TABLES EXPECTED
---------------
    bitcoin_prices  (id INT AUTO_INCREMENT PK, date DATE UNIQUE, close_price DECIMAL(18,8))
    ethereum_prices (id INT AUTO_INCREMENT PK, date DATE UNIQUE, close_price DECIMAL(18,8))
    gold_prices     (id INT AUTO_INCREMENT PK, date DATE UNIQUE, close_price DECIMAL(18,8))
"""

import sys
import time
from datetime import datetime, timedelta, timezone

import mysql.connector
import pandas as pd
import requests

# ── Configuration ──────────────────────────────────────────────────────────────

DB_CONFIG = {
    "host":     "localhost",
    "user":     "root",
    "password": "",
    "database": "cryptopredict",
}

# Binance public REST endpoints – no API key required
BINANCE_KLINES_URL       = "https://api.binance.com/api/v3/klines"
BINANCE_EXCHANGE_INFO_URL = "https://api.binance.com/api/v3/exchangeInfo"

# Maximum rows Binance will return per request
BINANCE_BATCH_LIMIT = 1000

# Earliest dates Binance has data for each symbol.
# Any symbol not listed here falls back to "2017-01-01".
BINANCE_GENESIS = {
    "BTCUSDT":  "2017-08-17",
    "ETHUSDT":  "2017-11-09",
    # ── GOLD candidates ───────────────────────────────────────────────────────
    # resolve_gold_symbol() picks whichever of these is active on Binance.
    # XAUUSDT  — Gold spot (Binance listed ~2019-07-29, delisted in some regions)
    # PAXGUSDT — PAX Gold token backed 1:1 by physical gold
    # XAUTUSDT — Tether Gold token backed 1:1 by physical gold
    "XAUUSDT":  "2019-07-29",
    "PAXGUSDT": "2019-09-26",
    "XAUTUSDT": "2020-01-23",
}


# ── Database helpers ───────────────────────────────────────────────────────────

def get_connection():
    """
    Open and return a MySQL connection.
    Exits with a clear error message if the connection fails.
    """
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        return conn
    except mysql.connector.Error as err:
        print(f"[ERROR] Cannot connect to MySQL: {err}")
        print("        Check that XAMPP MySQL is running and the DB_CONFIG is correct.")
        sys.exit(1)


def get_latest_date(cursor, table_name):
    """
    Return the most recent date stored in *table_name*, or None if the table is empty.

    Parameters
    ----------
    cursor     : mysql.connector cursor (already open)
    table_name : str  e.g. 'bitcoin_prices'

    Returns
    -------
    datetime.date or None
    """
    cursor.execute(f"SELECT MAX(date) FROM `{table_name}`")
    row = cursor.fetchone()
    return row[0]   # None when table is empty; datetime.date when it has rows


# ── Binance API helpers ────────────────────────────────────────────────────────

def fetch_binance_batch(symbol, start_time_ms, limit=BINANCE_BATCH_LIMIT):
    """
    Fetch one batch of daily Klines from Binance.

    Parameters
    ----------
    symbol       : str   e.g. 'BTCUSDT'
    start_time_ms: int   Unix timestamp in milliseconds (start of range)
    limit        : int   Max rows to fetch (Binance cap = 1000)

    Returns
    -------
    list of raw Kline rows from Binance, or [] on error.

    Each Kline row looks like:
        [open_time, open, high, low, close, volume, close_time, ...]
    We only use index 0 (open_time) and index 4 (close price).
    """
    params = {
        "symbol":    symbol,
        "interval":  "1d",
        "startTime": start_time_ms,
        "limit":     limit,
    }
    try:
        response = requests.get(BINANCE_KLINES_URL, params=params, timeout=15)
        response.raise_for_status()
        return response.json()
    except requests.exceptions.ConnectionError:
        print(f"[ERROR] Network error — cannot reach Binance API. Check your internet connection.")
        return []
    except requests.exceptions.Timeout:
        print(f"[ERROR] Binance API request timed out.")
        return []
    except requests.exceptions.HTTPError as err:
        print(f"[ERROR] Binance API returned an error: {err}")
        return []
    except Exception as err:
        print(f"[ERROR] Unexpected error fetching from Binance: {err}")
        return []


def fetch_all_missing_data(symbol, start_date=None):
    """
    Fetch ALL daily rows for *symbol* starting from *start_date*.
    Handles Binance's 1000-row limit by fetching in batches automatically.

    Parameters
    ----------
    symbol     : str            e.g. 'BTCUSDT'
    start_date : str or None    'YYYY-MM-DD'  (None → use BINANCE_GENESIS date)

    Returns
    -------
    pandas.DataFrame with columns: date (datetime.date), close_price (float)
    """
    # ── Determine start timestamp ──────────────────────────────────────────
    if start_date is None:
        genesis = BINANCE_GENESIS.get(symbol, "2017-01-01")
        start_date = genesis
        print(f"  [INFO] Table is empty. Fetching full history from {start_date}.")
    else:
        print(f"  [INFO] Latest date in DB is {start_date}. Fetching newer rows.")

    # Convert 'YYYY-MM-DD' → milliseconds UTC
    start_dt = datetime.strptime(start_date, "%Y-%m-%d").replace(tzinfo=timezone.utc)
    start_ms = int(start_dt.timestamp() * 1000)

    all_rows = []
    batch_num = 0

    while True:
        batch_num += 1
        print(f"  [FETCH] Requesting batch {batch_num} for {symbol} "
              f"(from {datetime.fromtimestamp(start_ms / 1000, timezone.utc).strftime('%Y-%m-%d')}) …", end=" ")

        raw = fetch_binance_batch(symbol, start_time_ms=start_ms)

        if not raw:
            # API error or genuinely no more data
            print("no data returned.")
            break

        print(f"{len(raw)} rows.")
        all_rows.extend(raw)

        if len(raw) < BINANCE_BATCH_LIMIT:
            # Fewer rows than the limit means we've reached the end
            break

        # Advance start_ms to 1 ms after the last candle's open_time
        last_open_time_ms = raw[-1][0]
        start_ms = last_open_time_ms + (24 * 60 * 60 * 1000)  # +1 day in ms

        # Small delay to be polite to the API
        time.sleep(0.25)

    if not all_rows:
        return pd.DataFrame(columns=["date", "close_price"])

    # ── Parse into a clean DataFrame ──────────────────────────────────────
    records = []
    for row in all_rows:
        open_time_ms  = row[0]
        close_price   = float(row[4])
        date = datetime.fromtimestamp(open_time_ms / 1000, timezone.utc).date()
        records.append({"date": date, "close_price": close_price})

    df = pd.DataFrame(records)
    df.drop_duplicates(subset="date", keep="last", inplace=True)
    df.sort_values("date", inplace=True)
    df.reset_index(drop=True, inplace=True)

    # ═══════════════════════════════════════════════════════════════════
    # STRICT CANDLE FILTER — remove today's incomplete (open) candle
    # ═══════════════════════════════════════════════════════════════════
    # Binance always includes the current day's candle even though its
    # close_time is still in the future and the price is not final.
    # We MUST exclude it so the database — and the model — only ever
    # contain fully closed daily candles.
    #
    # Rule enforced here:  date < today_utc  (strict less-than)
    #   ✓  2026-03-27  →  kept   (yesterday, candle closed at 00:00 UTC)
    #   ✗  2026-03-28  →  DROPPED (today, candle still open)
    # ═══════════════════════════════════════════════════════════════════
    today_utc = datetime.now(timezone.utc).date()   # current UTC calendar date
    before    = len(df)

    df = df[df["date"] < today_utc].reset_index(drop=True)  # ← THE critical line

    after = len(df)
    if before > after:
        print(f"  [FILTER] Filtering out today's open candle ({today_utc}). "
              f"It will be available tomorrow once the candle closes at 00:00 UTC.")

    return df


# ── Database insertion ─────────────────────────────────────────────────────────

def insert_prices(conn, table_name, df):
    """
    Insert rows from *df* into *table_name*.
    Uses INSERT … ON DUPLICATE KEY UPDATE so re-running is always safe.

    Parameters
    ----------
    conn       : mysql.connector connection
    table_name : str
    df         : pandas.DataFrame with columns: date, close_price
    """
    if df.empty:
        print(f"  [INFO]  No new data available for `{table_name}`.")
        return

    cursor = conn.cursor()

    # Safety check: delete any row whose date = today (should never happen,
    # but this is a belt-and-suspenders guard for database consistency).
    today_utc = datetime.now(timezone.utc).date()
    cursor.execute(
        f"DELETE FROM `{table_name}` WHERE date = %s",
        (str(today_utc),)
    )
    if cursor.rowcount > 0:
        print(f"  [SAFETY] Removed {cursor.rowcount} row(s) with today's date "
              f"({today_utc}) from `{table_name}` — incomplete candle purged.")
        conn.commit()

    sql = (
        f"INSERT INTO `{table_name}` (date, close_price) "
        f"VALUES (%s, %s) "
        f"ON DUPLICATE KEY UPDATE close_price = VALUES(close_price)"
    )

    rows = [(str(row["date"]), float(row["close_price"])) for _, row in df.iterrows()]

    cursor.executemany(sql, rows)
    conn.commit()
    inserted = cursor.rowcount
    cursor.close()
    print(f"  [OK]    Inserted {inserted} new row(s) into `{table_name}`."
          f"  Latest stored date: {df['date'].max()}")


# ── Gold symbol resolver ────────────────────────────────────────────────────

# Candidates tried in priority order.
# resolve_gold_symbol() validates each against Binance exchangeInfo before
# attempting a klines probe, so HTTP 400s are avoided entirely.
GOLD_SYMBOL_CANDIDATES = ("XAUUSDT", "PAXGUSDT", "XAUTUSDT")


def get_binance_symbols():
    """
    Fetch the set of all currently-traded symbol names from Binance exchangeInfo.

    Returns
    -------
    set of str   e.g. {'BTCUSDT', 'ETHUSDT', 'PAXGUSDT', ...}
    Returns an empty set on any network or parse error.
    """
    try:
        response = requests.get(BINANCE_EXCHANGE_INFO_URL, timeout=15)
        response.raise_for_status()
        data = response.json()
        return {s["symbol"] for s in data.get("symbols", [])}
    except Exception as err:
        print(f"  [WARN] Could not fetch Binance exchangeInfo: {err}")
        return set()


def resolve_gold_symbol():
    """
    Detect which gold-related symbol is currently active on Binance.

    Strategy
    --------
    1. Fetch all traded symbols from Binance exchangeInfo (no HTTP 400 risk).
    2. Walk GOLD_SYMBOL_CANDIDATES in order; pick the first that appears in
       the exchangeInfo response.
    3. Confirm the chosen symbol actually has klines data with a 1-candle probe.
    4. Return the validated symbol, or None if nothing works.

    Returns
    -------
    str or None
    """
    print("  [INFO] Resolving gold symbol from Binance exchangeInfo...")

    # ── Step 1: fetch the authoritative symbol list ────────────────────────
    traded_symbols = get_binance_symbols()
    if not traded_symbols:
        print("  [WARN] exchangeInfo returned no symbols — gold update skipped.")
        return None

    # ── Step 2: find first candidate that Binance actually trades ──────────
    matched = None
    for candidate in GOLD_SYMBOL_CANDIDATES:
        if candidate in traded_symbols:
            matched = candidate
            break
        else:
            print(f"  [INFO] {candidate} not found in Binance exchangeInfo — skipping.")

    if matched is None:
        print("  [WARN] No valid Binance gold symbol found. Gold update skipped.")
        return None

    # ── Step 3: klines probe to confirm live data exists ──────────────────
    probe_start_ms = int(
        datetime(2023, 1, 1, tzinfo=timezone.utc).timestamp() * 1000
    )
    params = {
        "symbol":    matched,
        "interval":  "1d",
        "startTime": probe_start_ms,
        "limit":     1,
    }
    try:
        probe = requests.get(BINANCE_KLINES_URL, params=params, timeout=10)
        if probe.status_code == 200 and isinstance(probe.json(), list) and len(probe.json()) > 0:
            print(f"  [INFO] Using gold symbol: {matched}")
            return matched
        else:
            print(f"  [WARN] {matched} found in exchangeInfo but klines probe returned no data.")
            return None
    except Exception as err:
        print(f"  [WARN] klines probe for {matched} failed ({err}). Gold update skipped.")
        return None


# ── Per-coin update logic ──────────────────────────────────────────────────────

def update_coin(symbol, table_name):
    """
    Full update workflow for one coin:
      1. Connect to the database
      2. Find the latest date already stored
      3. Fetch only the missing rows from Binance
      4. Insert them into the table

    Parameters
    ----------
    symbol     : str  e.g. 'BTCUSDT'
    table_name : str  e.g. 'bitcoin_prices'
    """
    print(f"\n{'='*60}")
    print(f"  Updating {symbol} -> table `{table_name}`")
    print(f"{'='*60}")

    conn   = get_connection()
    cursor = conn.cursor()

    latest = get_latest_date(cursor, table_name)
    cursor.close()

    if latest is None:
        # Table is empty — fetch everything from genesis
        df = fetch_all_missing_data(symbol, start_date=None)
    else:
        # Table has rows — only fetch from day after latest
        # Use timezone-aware UTC date for the comparison (never use utcnow() which is naive)
        today_utc = datetime.now(timezone.utc).date()
        last_valid = today_utc - timedelta(days=1)  # yesterday is the latest allowed date

        print(f"  [INFO] Latest stored date: {latest}")

        if latest >= last_valid:
            print(f"  [INFO] `{table_name}` is already up to date "
                  f"(latest: {latest}, last valid: {last_valid}). Nothing to do.")
            conn.close()
            return

        next_day = (latest + timedelta(days=1)).strftime("%Y-%m-%d")
        df = fetch_all_missing_data(symbol, start_date=next_day)

    if df.empty:
        print(f"  [INFO] No new rows found for {symbol}.")
    else:
        print(f"  [INFO] Fetched {len(df)} new row(s). Inserting …")
        insert_prices(conn, table_name, df)

    conn.close()
    print(f"  [DONE]  {symbol} database update complete.")


# ── Entry point ────────────────────────────────────────────────────────────────

def main():
    print("\n" + "="*60)
    print("  CryptoPredictX — Market Data Updater")
    print("  Fetching daily close prices from Binance")
    print("="*60)

    print("\n  [INFO] Updating BTC...")
    update_coin("BTCUSDT", "bitcoin_prices")

    print("\n  [INFO] Updating ETH...")
    update_coin("ETHUSDT", "ethereum_prices")

    # ── GOLD integration ──────────────────────────────────────────────────────
    # Gold symbol is resolved dynamically so we never hard-code a symbol that
    # Binance may have delisted.  If none of the candidates are active the
    # section is skipped cleanly without affecting BTC / ETH.
    print("\n  [INFO] Updating GOLD...")
    try:
        gold_symbol = resolve_gold_symbol()
        if gold_symbol is not None:
            update_coin(gold_symbol, "gold_prices")
        else:
            print("  [WARN] Gold update skipped — no valid Binance symbol available.")
            print("         BTC and ETH updates are unaffected.")
    except Exception as gold_err:
        print(f"  [ERROR] Gold update failed and was skipped: {gold_err}")
        print("          BTC and ETH updates are unaffected.")
    # ── end GOLD integration ───────────────────────────────────────────────────

    print("\n" + "="*60)
    print("  All updates finished.")
    print("="*60 + "\n")


if __name__ == "__main__":
    main()
