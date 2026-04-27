"""
update_forexfactory_data.py
===========================
CryptoPredictX — ForexFactory Economic Calendar ingestion script.

PURPOSE
-------
Downloads the ForexFactory weekly economic calendar XML feed and
stores each event as a structured row in the `forexfactory_events`
MySQL table.  Duplicate events (matched on event_date + event_time +
currency + event_name) are updated in-place so that actual, forecast,
and previous values stay current without creating extra rows.

This script does NOT modify the prediction model or any price tables.
It only collects and stores structured macro-economic event data.

FUTURE MODEL FEATURES (not implemented yet)
--------------------------------------------
Once enough history has been collected, these raw events will be
aggregated into daily numerical features for the LSTM model, e.g.:

    ff_total_high_impact  — count of HIGH-impact events that day
    ff_usd_high_impact    — HIGH-impact USD events
    ff_eur_high_impact    — HIGH-impact EUR events
    ff_cpi_flag           — 1 if a CPI release occurred that day
    ff_nfp_flag           — 1 if NFP (Non-Farm Payrolls) occurred that day
    ff_fomc_flag          — 1 if an FOMC statement/rate decision occurred

Do NOT add those features until the model integration phase begins.

USAGE
-----
    py -3 python/update_forexfactory_data.py

REQUIREMENTS
------------
    pip install requests mysql-connector-python

DATABASE
--------
    host     : localhost
    user     : root
    password : (empty)
    database : cryptopredict

TABLE EXPECTED
--------------
    forexfactory_events (
        id             INT AUTO_INCREMENT PRIMARY KEY,
        event_date     DATE          NOT NULL,
        event_time     VARCHAR(20),
        currency       VARCHAR(10),
        impact         VARCHAR(20),
        event_name     VARCHAR(255)  NOT NULL,
        actual_value   VARCHAR(50),
        forecast_value VARCHAR(50),
        previous_value VARCHAR(50),
        source         VARCHAR(50)   DEFAULT 'ForexFactory',
        created_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_event (event_date, event_time, currency, event_name)
    )
"""

import sys
import xml.etree.ElementTree as ET
from datetime import datetime
from pathlib import Path

import requests
import mysql.connector
from mysql.connector import Error as MySQLError

# ---------------------------------------------------------------------------
# Paths
# ---------------------------------------------------------------------------

ROOT      = Path(__file__).resolve().parents[1]   # CryptoPredictX/
CACHE_XML = ROOT / "output" / "calendar_cache.xml"

# ---------------------------------------------------------------------------
# Configuration
# ---------------------------------------------------------------------------

FF_XML_URL = "https://nfs.faireconomy.media/ff_calendar_thisweek.xml"

DB_CONFIG = {
    "host":     "localhost",
    "user":     "root",
    "password": "",
    "database": "cryptopredict",
}

SOURCE_TAG = "ForexFactory"

# Timeout (seconds) for the HTTP request
HTTP_TIMEOUT = 30

# ---------------------------------------------------------------------------
# Helpers
# ---------------------------------------------------------------------------

def log(level: str, msg: str) -> None:
    """Print a formatted log line to stdout."""
    print(f"[{level}] {msg}", flush=True)


def parse_date(raw: str) -> str | None:
    """
    Attempt to parse a date string from the ForexFactory XML feed into
    the MySQL DATE format (YYYY-MM-DD).

    ForexFactory typically uses one of:
        '01-20-2025'   (MM-DD-YYYY)
        '2025-01-20'   (YYYY-MM-DD  — already correct)
        'January 20, 2025'

    Returns None if parsing fails so we can skip invalid rows.
    """
    if not raw:
        return None
    raw = raw.strip()

    for fmt in ("%m-%d-%Y", "%Y-%m-%d", "%B %d, %Y", "%b %d, %Y",
                "%d-%m-%Y", "%m/%d/%Y", "%Y/%m/%d"):
        try:
            return datetime.strptime(raw, fmt).strftime("%Y-%m-%d")
        except ValueError:
            continue

    log("WARN", f"Could not parse date: '{raw}'")
    return None


def parse_time(raw: str) -> str | None:
    """
    Return a cleaned time string (or None for empty / 'All Day' entries).
    The value is stored as VARCHAR so we keep the original representation
    (e.g. '8:30am', '10:00', 'All Day').
    """
    if not raw:
        return None
    cleaned = raw.strip()
    return cleaned if cleaned else None


def get_text(element, tag: str) -> str | None:
    """Return stripped text of a child tag, or None if absent / empty."""
    child = element.find(tag)
    if child is None or child.text is None:
        return None
    value = child.text.strip()
    return value if value else None

# ---------------------------------------------------------------------------
# Core logic
# ---------------------------------------------------------------------------

def download_xml(url: str) -> bytes:
    """
    Download the XML feed and save it to output/calendar_cache.xml.

    If the download fails, falls back to the locally cached copy.
    Exits with code 1 only if both the download and the cache are unavailable.
    """
    log("INFO", f"Downloading ForexFactory XML from: {url}")
    try:
        response = requests.get(url, timeout=HTTP_TIMEOUT)
        response.raise_for_status()
        xml_bytes = response.content
        log("INFO", f"Download successful ({len(xml_bytes):,} bytes).")

        # ── Save to local cache ──────────────────────────────────────────
        try:
            CACHE_XML.parent.mkdir(parents=True, exist_ok=True)
            CACHE_XML.write_bytes(xml_bytes)
            log("OK",   f"Saved calendar_cache.xml ({len(xml_bytes):,} bytes → {CACHE_XML})")
        except OSError as exc:
            log("WARN", f"Could not save calendar_cache.xml: {exc}")

        return xml_bytes

    except requests.exceptions.RequestException as exc:
        log("WARN", f"Download failed: {exc}")

    # ── Fallback: use locally cached XML ────────────────────────────────
    if CACHE_XML.exists():
        log("INFO", f"Falling back to cached XML: {CACHE_XML}")
        try:
            xml_bytes = CACHE_XML.read_bytes()
            log("OK",   f"Loaded calendar_cache.xml ({len(xml_bytes):,} bytes).")
            return xml_bytes
        except OSError as exc:
            log("ERROR", f"Could not read cached XML: {exc}")
            sys.exit(1)
    else:
        log("ERROR", "No network and no local cache available. Cannot continue.")
        sys.exit(1)


def parse_events(xml_bytes: bytes) -> list[dict]:
    """
    Parse the ForexFactory XML feed and return a list of event dicts.

    XML structure (abbreviated):
        <weeklyevents>
          <event>
            <title>...</title>
            <country>...</country>
            <date>...</date>
            <time>...</time>
            <impact>...</impact>
            <forecast>...</forecast>
            <previous>...</previous>
            <actual>...</actual>
          </event>
          ...
        </weeklyevents>

    Tag → DB column mapping:
        title    → event_name
        country  → currency
        date     → event_date
        time     → event_time
        impact   → impact
        actual   → actual_value
        forecast → forecast_value
        previous → previous_value
    """
    try:
        root = ET.fromstring(xml_bytes)
    except ET.ParseError as exc:
        log("ERROR", f"XML parsing failed: {exc}")
        sys.exit(1)

    events = []

    for event_el in root.iter("event"):
        raw_date = get_text(event_el, "date")
        event_date = parse_date(raw_date)

        if event_date is None:
            log("WARN", "Skipping event with unparseable or missing date.")
            continue

        record = {
            "event_date":     event_date,
            "event_time":     parse_time(get_text(event_el, "time") or ""),
            "currency":       get_text(event_el, "country"),
            "impact":         get_text(event_el, "impact"),
            "event_name":     get_text(event_el, "title"),
            "actual_value":   get_text(event_el, "actual"),
            "forecast_value": get_text(event_el, "forecast"),
            "previous_value": get_text(event_el, "previous"),
            "source":         SOURCE_TAG,
        }

        # event_name is part of the unique key — skip if absent
        if not record["event_name"]:
            log("WARN", f"Skipping event on {event_date} with no title.")
            continue

        events.append(record)

    return events


def upsert_events(events: list[dict]) -> int:
    """
    Insert or update events in the forexfactory_events table.

    Uses INSERT ... ON DUPLICATE KEY UPDATE so that:
        - New events are inserted.
        - Existing events (same event_date + event_time + currency +
          event_name) have their actual, forecast, previous, and impact
          values refreshed without creating duplicate rows.

    Returns the number of rows affected (inserted + updated).
    """
    if not events:
        log("INFO", "No events to insert.")
        return 0

    sql = """
        INSERT INTO forexfactory_events
            (event_date, event_time, currency, impact, event_name,
             actual_value, forecast_value, previous_value, source)
        VALUES
            (%(event_date)s, %(event_time)s, %(currency)s, %(impact)s,
             %(event_name)s, %(actual_value)s, %(forecast_value)s,
             %(previous_value)s, %(source)s)
        ON DUPLICATE KEY UPDATE
            actual_value   = VALUES(actual_value),
            forecast_value = VALUES(forecast_value),
            previous_value = VALUES(previous_value),
            impact         = VALUES(impact)
    """

    conn = None
    try:
        log("INFO", "Connecting to MySQL database...")
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()

        affected = 0
        for record in events:
            cursor.execute(sql, record)
            affected += cursor.rowcount

        conn.commit()
        cursor.close()
        return affected

    except MySQLError as exc:
        log("ERROR", f"Database error: {exc}")
        if conn:
            try:
                conn.rollback()
            except MySQLError:
                pass
        sys.exit(1)
    finally:
        if conn and conn.is_connected():
            conn.close()


# ---------------------------------------------------------------------------
# Entry point
# ---------------------------------------------------------------------------

def main() -> None:
    log("INFO", "=========================================")
    log("INFO", "CryptoPredictX — ForexFactory Update")
    log("INFO", "=========================================")

    # Step 1: Download XML feed (saves to output/calendar_cache.xml)
    log("INFO", "Downloading ForexFactory XML...")
    xml_bytes = download_xml(FF_XML_URL)

    # Step 2: Parse events from XML
    events = parse_events(xml_bytes)
    log("INFO", f"Parsed {len(events)} events.")

    if not events:
        log("WARN", "No valid events were parsed. Nothing to insert.")
        log("DONE", "ForexFactory update complete.")
        return

    # Step 3: Upsert into database
    affected = upsert_events(events)
    log("OK",   f"Inserted/updated {affected} events into forexfactory_events.")
    log("DONE", "ForexFactory update complete.")
    log("INFO", "=========================================")


if __name__ == "__main__":
    main()
