/* =============================================================================
   CryptoPredictX - Shared JavaScript
   Dual LSTM prediction: BTC + ETH next-day close
   ============================================================================= */

'use strict';

/* -- Constants --------------------------------------------------------------- */
const API_ENDPOINT  = 'api/predict_api.php';
const API_CACHED    = 'api/predict_api.php?cached=1';
const STORAGE_KEY   = 'cryptopredict_theme';
const PRED_SAVE_KEY = 'cp_last_prediction';
const PRED_TIME_KEY = 'cp_last_prediction_time';
const MODE_KEY      = 'cp_selected_mode';
const GOLD_KEY      = 'cp_use_gold';
const NEWS_KEY      = 'cp_use_news';

/* -- DOM-ready helper -------------------------------------------------------- */
function ready(fn) {
  if (document.readyState !== 'loading') { fn(); }
  else { document.addEventListener('DOMContentLoaded', fn); }
}

/* =============================================================================
   RENDER PREDICTION RESULT
   Shared render path used by both fresh API results and localStorage restore.
   ============================================================================= */
function renderPredictionResult(data) {
  const mode    = data.mode || 'both';
  const showBtc = (mode === 'btc' || mode === 'both');
  const showEth = (mode === 'eth' || mode === 'eth_from_btc' || mode === 'both');

  const btc = data.btc_prediction || {};
  const eth = data.eth_prediction || {};

  const statusPill = document.getElementById('modelStatusPill');

  /* -- BTC Summary Card ----------------------------------------------------- */
  setElementText('btcLastClose',     formatUSD(btc.last_known_btc_close));
  setElementText('btcPredicted',     formatUSD(btc.predicted_next_day_btc_close));
  setElementText('btcUpdated',       btc.last_updated || data.last_updated || '---');
  setElementText('btcSummaryStatus', btc.status === 'ok' ? 'Complete' : (btc.status || 'Error'));

  /* -- ETH Summary Card ----------------------------------------------------- */
  setElementText('ethLastClose',     formatUSD(eth.last_known_eth_close));
  setElementText('ethPredicted',     formatUSD(eth.predicted_next_day_eth_close));
  setElementText('ethUpdated',       eth.last_updated || data.last_updated || '---');
  setElementText('ethSummaryStatus', eth.status === 'ok' ? 'Complete' : (eth.status || 'Error'));

  /* -- Status pill ---------------------------------------------------------- */
  if (statusPill) {
    statusPill.className = 'status-pill status-success';
    statusPill.innerHTML = '<span class="status-dot"></span> Complete';
  }

  /* -- BTC Result Panel ----------------------------------------------------- */
  const btcArea = document.getElementById('btcResultArea');
  if (btcArea && data.btc_prediction) btcArea.innerHTML = buildCoinResultHTML('btc', btc, data.tomorrow_events);

  /* -- ETH Result Panel ----------------------------------------------------- */
  const ethArea = document.getElementById('ethResultArea');
  if (ethArea && data.eth_prediction) ethArea.innerHTML = buildCoinResultHTML('eth', eth, data.tomorrow_events);

  /* -- BTC Metrics ---------------------------------------------------------- */
  setElementText('btcConfidence', btc.confidence != null ? btc.confidence.toFixed(2) + '%' : '---');
  setElementText('btcRmse',  btc.rmse != null ? '$' + Number(btc.rmse).toLocaleString() : '---');
  setElementText('btcR2',    btc.r2   != null ? String(btc.r2) : '---');

  /* -- ETH Metrics ---------------------------------------------------------- */
  setElementText('ethConfidence', eth.confidence != null ? eth.confidence.toFixed(2) + '%' : '---');
  setElementText('ethRmse',  eth.rmse != null ? '$' + Number(eth.rmse).toLocaleString() : '---');
  setElementText('ethR2',    eth.r2   != null ? String(eth.r2) : '---');

  /* -- Charts --------------------------------------------------------------- */
  if (typeof Chart !== 'undefined') {
    if (data.btc_prediction) drawCoinChart('btcChart', 'btc', btc, data.last_updated);
    if (data.eth_prediction) drawCoinChart('ethChart', 'eth', eth, data.last_updated);
  }

  /* -- Handle missing or excluded predictions ------------------------------- */
  if (!data.btc_prediction) {
    const btcArea2 = document.getElementById('btcResultArea');
    if (showBtc) {
      if (btcArea2) btcArea2.innerHTML = buildMissingPredictionHTML('btc', mode);
      setElementText('btcSummaryStatus', 'Error');
    } else {
      if (btcArea2) btcArea2.innerHTML = buildNotRunHTML('btc');
      setElementText('btcSummaryStatus', 'Not run');
    }
    setElementText('btcLastClose',  '---');
    setElementText('btcPredicted',  '---');
    setElementText('btcUpdated',    '---');
    setElementText('btcConfidence', '---');
    setElementText('btcRmse',       '---');
    setElementText('btcR2',         '---');
  }
  if (!data.eth_prediction) {
    const ethArea2 = document.getElementById('ethResultArea');
    if (showEth) {
      if (ethArea2) ethArea2.innerHTML = buildMissingPredictionHTML('eth', mode);
      setElementText('ethSummaryStatus', 'Error');
    } else {
      if (ethArea2) ethArea2.innerHTML = buildNotRunHTML('eth');
      setElementText('ethSummaryStatus', 'Not run');
    }
    setElementText('ethLastClose',  '---');
    setElementText('ethPredicted',  '---');
    setElementText('ethUpdated',    '---');
    setElementText('ethConfidence', '---');
    setElementText('ethRmse',       '---');
    setElementText('ethR2',         '---');
  }
}

/* =============================================================================
   SAVE / RESTORE / CLEAR PREDICTION  (localStorage)
   ============================================================================= */
function savePrediction(data) {
  try {
    localStorage.setItem(PRED_SAVE_KEY, JSON.stringify(data));
    localStorage.setItem(PRED_TIME_KEY, new Date().toISOString());
  } catch (_) {}
}

function loadSavedPrediction() {
  try {
    const raw  = localStorage.getItem(PRED_SAVE_KEY);
    const time = localStorage.getItem(PRED_TIME_KEY);
    if (!raw) return;
    const data = JSON.parse(raw);
    if (!data || typeof data !== 'object') return;

    renderPredictionResult(data);
    showSavedBanner(time);
  } catch (_) {}
}

function clearPrediction() {
  localStorage.removeItem(PRED_SAVE_KEY);
  localStorage.removeItem(PRED_TIME_KEY);

  /* Reset result areas to placeholder state */
  const btcArea = document.getElementById('btcResultArea');
  const ethArea = document.getElementById('ethResultArea');
  if (btcArea) btcArea.innerHTML = ''
    + '<div class="result-placeholder-icon" aria-hidden="true">&#8383;</div>'
    + '<div class="result-placeholder-title">Bitcoin prediction will appear here</div>'
    + '<div class="result-placeholder-sub">Click <strong>Run Predictions</strong> to start the BTC LSTM + XGBoost Ensemble pipeline.</div>';
  if (ethArea) ethArea.innerHTML = ''
    + '<div class="result-placeholder-icon" aria-hidden="true">&#926;</div>'
    + '<div class="result-placeholder-title">Ethereum prediction will appear here</div>'
    + '<div class="result-placeholder-sub">Click <strong>Run Predictions</strong> to start the ETH LSTM + XGBoost Ensemble pipeline.</div>';

  /* Reset all metric / summary elements */
  ['btcLastClose','btcPredicted','btcUpdated','btcConfidence','btcRmse','btcR2',
   'ethLastClose','ethPredicted','ethUpdated','ethConfidence','ethRmse','ethR2'].forEach(function (id) {
    setElementText(id, '\u2014');
  });
  ['btcSummaryStatus','ethSummaryStatus'].forEach(function (id) {
    setElementText(id, 'Awaiting Run');
  });

  /* Destroy any rendered charts */
  ['btcChart','ethChart'].forEach(function (id) {
    const canvas = document.getElementById(id);
    if (canvas && canvas._chartInstance) {
      canvas._chartInstance.destroy();
      canvas._chartInstance = null;
    }
    const placeholder = document.getElementById(id + 'Placeholder');
    if (placeholder) placeholder.style.display = '';
  });

  /* Reset status pill */
  const statusPill = document.getElementById('modelStatusPill');
  if (statusPill) {
    statusPill.className = 'status-pill status-pending';
    statusPill.innerHTML = '<span class="status-dot"></span> Not run';
  }

  hideSavedBanner();
}

function showSavedBanner(isoTime) {
  const banner = document.getElementById('savedPredBanner');
  const timeEl = document.getElementById('savedPredTime');
  if (!banner) return;
  if (timeEl && isoTime) {
    try {
      timeEl.textContent = new Date(isoTime).toLocaleString(undefined, {
        day: 'numeric', month: 'short', year: 'numeric',
        hour: '2-digit', minute: '2-digit',
      });
    } catch (_) {
      timeEl.textContent = isoTime;
    }
  }
  banner.style.display = '';
}

function hideSavedBanner() {
  const banner = document.getElementById('savedPredBanner');
  if (banner) banner.style.display = 'none';
}

/* =============================================================================
   FACTOR SUMMARY  — global so restoreChoices / resetOptions can call it
   ============================================================================= */
function updateFactorSummary() {
  var gold = document.getElementById('factorGold');
  var news = document.getElementById('factorNews');
  var parts = ['Crypto'];
  if (gold && gold.checked) parts.push('Gold');
  if (news && news.checked) parts.push('News');
  var el = document.getElementById('factorSummaryText');
  if (el) el.textContent = parts.length === 1
    ? 'Selected inputs: Crypto only'
    : 'Selected inputs: ' + parts.join(' + ');
  ['Gold', 'News'].forEach(function (name) {
    var label = document.getElementById('factor' + name + 'Label');
    var cb    = document.getElementById('factor' + name);
    if (label && cb) label.classList.toggle('factor-item--active', cb.checked);
  });
}

/* =============================================================================
   MODE NOTES  — global so restoreChoices / resetOptions can update the note
   ============================================================================= */
var CP_MODE_NOTES = {
  'both':         'Both BTC and ETH predictions generated simultaneously using 13 shared time-series features over a 30-day lookback window. First run may take 30\u201390 seconds.',
  'btc':          'Bitcoin LSTM trained on 13 shared time-series features over a 30-day lookback. Skips ETH pipeline \u2014 faster run.',
  'eth':          'Ethereum LSTM trained on 13 shared time-series features over a 30-day lookback. Skips BTC pipeline \u2014 faster run.',
  'eth_from_btc': 'ETH predicted using 6 BTC-only features over a 30-day lookback (no ETH price data). Tests how well BTC movements alone predict Ethereum next-day price.',
};

function updateModeNote(mode) {
  var el = document.getElementById('modeNoteText');
  if (el) el.textContent = CP_MODE_NOTES[mode] || CP_MODE_NOTES['both'];
}

/* =============================================================================
   CHOICE PERSISTENCE  — mode + factor checkboxes
   ============================================================================= */
function saveChoices() {
  try {
    var modeEl = document.querySelector('input[name="predMode"]:checked');
    if (modeEl) localStorage.setItem(MODE_KEY, modeEl.value);
    var gold = document.getElementById('factorGold');
    var news = document.getElementById('factorNews');
    if (gold) localStorage.setItem(GOLD_KEY, gold.checked ? '1' : '0');
    if (news) localStorage.setItem(NEWS_KEY, news.checked ? '1' : '0');
  } catch (_) {}
}

function restoreChoices() {
  /* -- Mode radio ----------------------------------------------------------- */
  var mode  = localStorage.getItem(MODE_KEY) || 'both';
  var radio = document.querySelector('input[name="predMode"][value="' + mode + '"]');
  if (radio) radio.checked = true;
  updateModeNote(mode);
  updatePanelVisibility(mode);
  /* -- Factor checkboxes ---------------------------------------------------- */
  var gold = document.getElementById('factorGold');
  var news = document.getElementById('factorNews');
  if (gold) gold.checked = (localStorage.getItem(GOLD_KEY) === '1');
  if (news) news.checked = (localStorage.getItem(NEWS_KEY) === '1');
  updateFactorSummary();
}

function resetOptions() {
  localStorage.removeItem(MODE_KEY);
  localStorage.removeItem(GOLD_KEY);
  localStorage.removeItem(NEWS_KEY);
  /* Reset mode to default */
  var defaultRadio = document.querySelector('input[name="predMode"][value="both"]');
  if (defaultRadio) defaultRadio.checked = true;
  updateModeNote('both');
  updatePanelVisibility('both');
  /* Reset factor checkboxes */
  var gold = document.getElementById('factorGold');
  var news = document.getElementById('factorNews');
  if (gold) gold.checked = false;
  if (news) news.checked = false;
  updateFactorSummary();
}

/* =============================================================================
   PREDICTION FETCH
   One request returns both BTC and ETH predictions in a single JSON payload.
   ============================================================================= */
async function runPrediction({ useCached = false } = {}) {
  const modeEl  = document.querySelector('input[name="predMode"]:checked');
  const mode    = modeEl ? modeEl.value : 'both';
  updatePanelVisibility(mode);

  // ── Market Factors ────────────────────────────────────────────────────────
  // Read optional factor checkboxes and append flags to the API request.
  // The backend receives use_gold / use_news as 0 or 1.
  const useGold = document.getElementById('factorGold') && document.getElementById('factorGold').checked ? 1 : 0;
  const useNews = document.getElementById('factorNews') && document.getElementById('factorNews').checked  ? 1 : 0;

  /* Persist the current mode + factor choices before every run */
  saveChoices();

  const _base = useCached ? API_CACHED : API_ENDPOINT;
  const url   = _base
    + (_base.includes('?') ? '&' : '?')
    + 'mode='     + encodeURIComponent(mode)
    + '&use_gold=' + useGold
    + '&use_news=' + useNews;

  console.log('[CryptoPredictX] selectedMode:', mode);
  console.log('[CryptoPredictX] selectedFactors:', { useGold, useNews });
  console.log('[CryptoPredictX] requestURL:', url);
  const statusPill = document.getElementById('modelStatusPill');
  const runBtn     = document.getElementById('runBtn');

  /* -- Loading state -------------------------------------------------------- */
  if (runBtn) {
    runBtn.disabled  = true;
    runBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Running\u2026';
  }
  if (statusPill) {
    statusPill.className = 'status-pill status-running';
    statusPill.innerHTML = '<span class="status-dot"></span> Running';
  }

  try {
    const response = await fetch(url, { cache: 'no-store' });
    if (!response.ok) {
      throw new Error('HTTP ' + response.status + ': ' + response.statusText);
    }

    let data;
    try {
      data = await response.json();
    } catch (jsonErr) {
      // Empty or truncated response — model may still have run on the server.
      // Offer the user a chance to load the cached result.
      const retryMsg = 'The server returned an empty response (the model may still have run). '
        + 'Try clicking \u201cRun Predictions\u201d again, or use the cached result below.';
      const retryErr = new Error(retryMsg);
      retryErr.isEmptyResponse = true;
      throw retryErr;
    }
    console.log('[CryptoPredictX] rawAPIResponse:', data);

    if (data.success === false) {
      const err   = new Error(data.error || data.message || 'Unknown error from prediction API');
      err.apiData = data;
      throw err;
    }

    /* Save to localStorage before rendering */
    savePrediction(data);

    /* Render all panels */
    renderPredictionResult(data);

    /* Hide saved banner — this is a fresh result */
    hideSavedBanner();

  } catch (err) {
    console.error('[CryptoPredict] Prediction error:', err);

    const d = err.apiData || {};
    const debugRows = [
      d.raw_output         ? '<div class="debug-row"><span class="debug-label">Python output</span><pre class="debug-pre">' + escapeHtml(d.raw_output) + '</pre></div>' : '',
      d.command_used       ? '<div class="debug-row"><span class="debug-label">Command</span><code class="debug-code">' + escapeHtml(d.command_used) + '</code></div>' : '',
      d.python_script_path ? '<div class="debug-row"><span class="debug-label">Script path</span><code class="debug-code">' + escapeHtml(d.python_script_path) + '</code></div>' : '',
      typeof d.exit_code === 'number' ? '<div class="debug-row"><span class="debug-label">Exit code</span><code class="debug-code">' + d.exit_code + '</code></div>' : '',
    ].filter(Boolean).join('');

    const errHtml = '<div class="result-error-panel">'
      + '<div class="result-error-header">'
      + '<span class="result-error-icon">&#9888;</span>'
      + '<span class="result-error-title">Prediction failed</span>'
      + '</div>'
      + '<p class="result-error-message">' + escapeHtml(err.message) + '</p>'
      + (err.isEmptyResponse
          ? '<button type="button" class="btn-load-cached" onclick="runPrediction({useCached:true})">'
            + '<i class="fa-solid fa-clock-rotate-left"></i> Load Cached Result</button>'
          : '')
      + (debugRows ? '<div class="result-error-debug">' + debugRows + '</div>' : '')
      + '</div>';

    const btcArea = document.getElementById('btcResultArea');
    const ethArea = document.getElementById('ethResultArea');
    if (btcArea) btcArea.innerHTML = errHtml;
    if (ethArea) ethArea.innerHTML = errHtml;

    if (statusPill) {
      statusPill.className = 'status-pill status-pending';
      statusPill.innerHTML = '<span class="status-dot"></span> Error';
    }
  } finally {
    if (runBtn) {
      runBtn.disabled  = false;
      runBtn.innerHTML = '<i class="fa-solid fa-bolt"></i> Run Predictions <span class="btn-run-note">live</span>';
    }
  }
}

/* =============================================================================
   RESULT HTML BUILDER
   Builds the inner HTML for a single coin result panel.
   ============================================================================= */
function buildCoinResultHTML(coin, pred, tomorrowEvents) {
  const isBtc   = (coin === 'btc');
  const sym     = isBtc ? '\u20bf' : '\u039e';  // ₿ or Ξ
  const label   = isBtc ? 'BTC' : 'ETH';
  const predKey = isBtc ? 'predicted_next_day_btc_close' : 'predicted_next_day_eth_close';
  const lastKey = isBtc ? 'last_known_btc_close'         : 'last_known_eth_close';

  const predVal = pred[predKey];
  const lastVal = pred[lastKey];
  const chgPct  = (predVal != null && lastVal != null && lastVal !== 0)
    ? ((predVal - lastVal) / lastVal * 100)
    : null;
  const dir     = chgPct == null ? 'up' : chgPct >= 0 ? 'up' : 'down';

  const r2    = pred.r2 != null ? pred.r2 : null;
  const r2cls = r2 == null ? '' : r2 >= 0.80 ? 'r2-good' : r2 >= 0 ? 'r2-ok' : 'r2-poor';
  const rmseStr = pred.rmse != null ? 'RMSE&nbsp;$' + Number(pred.rmse).toLocaleString() : '---';

  const method    = pred.method || 'LSTM + XGBoost Ensemble';
  const tmrwBlock = tomorrowEvents
    ? '<div class="tmrw-inline-wrap">' + buildTomorrowEventsHTML(tomorrowEvents) + '</div>'
    : '';

  return '<div class="result-eth-panel ' + coin + '">'
    + '<div class="result-coin-label">'
    + '<span class="coin-badge ' + coin + '">' + sym + ' ' + label + '</span>'
    + '<span class="result-model-tag-inline">LSTM + XGBoost</span>'
    + '</div>'
    + '<div class="pred-label">Predicted Next-Day Close</div>'
    + '<div class="pred-value">' + formatUSD(predVal) + '</div>'
    + '<div class="pred-change' + (dir === 'down' ? ' down' : '') + '">'
    + '<i class="fa-solid fa-arrow-trend-' + dir + '"></i> '
    + (chgPct != null ? (chgPct >= 0 ? '+' : '') + chgPct.toFixed(2) + '% vs last close' : 'Change N/A')
    + '</div>'
    + tmrwBlock
    + '<div class="result-model-tag">' + escapeHtml(method)
    + '&nbsp;&middot;&nbsp;R\u00b2&nbsp;<span class="' + r2cls + '">' + (r2 != null ? r2 : '---') + '</span>'
    + '&nbsp;&middot;&nbsp;' + rmseStr
    + '</div>'
    + '<div class="result-known-row">'
    + '<span class="result-known-label">Last Known ' + label + ' Close</span>'
    + '<span class="result-known-val">' + formatUSD(lastVal) + '</span>'
    + '</div>'
    + '</div>';
}

/* =============================================================================
   TOMORROW USD EVENTS PANEL
   Renders the "Tomorrow Market Events" block from the API tomorrow_events object.
   Does NOT claim causation — only states that prediction includes event signals.
   ============================================================================= */
function buildTomorrowEventsHTML(ev) {
  if (!ev) return '';

  const dateLabel = ev.date
    ? new Date(ev.date + 'T00:00:00Z').toLocaleDateString('en-GB', {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
        timeZone: 'UTC',
      })
    : 'Tomorrow';

  let inner = '';

  if (ev.has_major_usd_event && Array.isArray(ev.events) && ev.events.length > 0) {
    const rows = ev.events.map(function (e) {
      return '<div class="tmrw-event-row">'
        + '<span class="tmrw-event-time">' + escapeHtml(e.time || 'TBD') + '</span>'
        + '<span class="tmrw-event-name">' + escapeHtml(e.event_name) + '</span>'
        + '<span class="impact-badge impact-high">High</span>'
        + '</div>';
    }).join('');

    inner = '<div class="tmrw-events-header">'
      + '<i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>'
      + ' Prediction includes tomorrow\u2019s USD event signals:'
      + '</div>'
      + '<div class="tmrw-event-list">' + rows + '</div>';
  } else {
    inner = '<div class="tmrw-events-empty">'
      + '<i class="fa-regular fa-calendar-check" aria-hidden="true"></i>'
      + ' ' + escapeHtml(ev.message || 'No major USD event affects the market tomorrow.')
      + '</div>';
  }

  return '<div class="tmrw-events-card">'
    + '<div class="tmrw-events-title">'
    + '<i class="fa-solid fa-calendar-week" aria-hidden="true"></i>'
    + ' Tomorrow Market Events'
    + '<span class="tmrw-date-label">' + escapeHtml(dateLabel) + '</span>'
    + '</div>'
    + inner
    + '</div>';
}

/* =============================================================================
   NOT-RUN PANEL
   Shown when a coin was intentionally excluded from the selected prediction mode.
   ============================================================================= */
function buildNotRunHTML(coin) {
  const sym   = coin === 'btc' ? '\u20bf' : '\u039e';
  const label = coin === 'btc' ? 'BTC' : 'ETH';
  return '<div class="result-not-run">'
    + '<div class="result-not-run-icon">' + sym + '</div>'
    + '<div class="result-not-run-title">' + label + ' not included in this mode</div>'
    + '<div class="result-not-run-sub">Select a mode that includes ' + label + ' and run again.</div>'
    + '</div>';
}

/* =============================================================================
   MISSING PREDICTION PANEL
   Shown when a coin was expected in the selected mode but the API returned no data.
   ============================================================================= */
function buildMissingPredictionHTML(coin, mode) {
  const label = coin === 'btc' ? 'BTC' : 'ETH';
  return '<div class="result-error-panel">'
    + '<div class="result-error-header">'
    + '<span class="result-error-icon">&#9888;</span>'
    + '<span class="result-error-title">' + label + ' prediction unavailable</span>'
    + '</div>'
    + '<p class="result-error-message">'
    + label + ' prediction was expected in mode \u2018' + escapeHtml(mode) + '\u2019 '
    + 'but the API returned no ' + label + ' data. '
    + 'Check the backend logs for details.'
    + '</p>'
    + '</div>';
}

/* =============================================================================
   CHART — renders a two-point line chart (last known + prediction) per coin
   ============================================================================= */
function drawCoinChart(canvasId, coin, pred, lastUpdated) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  /* Hide the decorative placeholder when the real chart renders */
  const placeholder = document.getElementById(canvasId + 'Placeholder');
  if (placeholder) placeholder.style.display = 'none';

  if (canvas._chartInstance) canvas._chartInstance.destroy();

  const isBtc     = (coin === 'btc');
  const predKey   = isBtc ? 'predicted_next_day_btc_close' : 'predicted_next_day_eth_close';
  const lastKey   = isBtc ? 'last_known_btc_close'         : 'last_known_eth_close';
  const coinLabel = isBtc ? 'BTC' : 'ETH';
  const closeVal  = pred[lastKey];
  const predVal   = pred[predKey];
  const dateLabel = lastUpdated || pred.last_updated || 'Last Known';

  const actualColor = isBtc ? '#f7931a' : '#627eea';
  const actualBg    = isBtc ? 'rgba(247,147,26,0.12)'  : 'rgba(98,126,234,0.12)';
  const predColor   = isBtc ? '#fbb040'                : '#a78bfa';
  const predBg      = isBtc ? 'rgba(251,176,64,0.12)'  : 'rgba(167,139,250,0.12)';

  const isDark    = document.body.classList.contains('dark-mode');
  const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
  const textColor = isDark ? '#a5b4fc' : '#4b5563';

  canvas._chartInstance = new Chart(canvas, {
    type: 'line',
    data: {
      labels: [dateLabel, 'Next Day (Predicted)'],
      datasets: [
        {
          label:           'Actual ' + coinLabel + ' Close',
          data:            [closeVal, null],
          borderColor:     actualColor,
          backgroundColor: actualBg,
          borderWidth: 2, pointRadius: 5,
          spanGaps: false, tension: 0.3,
        },
        {
          label:           coinLabel + ' Predicted',
          data:            [null, predVal],
          borderColor:     predColor,
          backgroundColor: predBg,
          borderWidth: 2, pointRadius: 6,
          borderDash: [6, 3],
          spanGaps: false, tension: 0.3,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          labels: { color: textColor, font: { family: 'Inter, sans-serif' } },
        },
        tooltip: {
          callbacks: {
            label: function (ctx) {
              return ' $' + Number(ctx.parsed.y).toLocaleString(undefined, { minimumFractionDigits: 2 });
            },
          },
        },
      },
      scales: {
        x: { ticks: { color: textColor }, grid: { color: gridColor } },
        y: {
          ticks: {
            color: textColor,
            callback: function (val) { return '$' + Number(val).toLocaleString(); },
          },
          grid: { color: gridColor },
        },
      },
    },
  });
}

/* =============================================================================
   HELPERS
   ============================================================================= */
function formatUSD(value) {
  if (value == null || value === '' || isNaN(Number(value))) return '---';
  return '$' + Number(value).toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
}

function setElementText(id, text) {
  const el = document.getElementById(id);
  if (el) el.textContent = text;
}

function escapeHtml(str) {
  if (str == null) return '';
  return String(str)
    .replace(/&/g,  '&amp;')
    .replace(/</g,  '&lt;')
    .replace(/>/g,  '&gt;')
    .replace(/"/g,  '&quot;')
    .replace(/'/g,  '&#039;');
}

/* =============================================================================
   PANEL VISIBILITY
   Show/hide BTC and ETH cards based on the selected prediction mode.
   Single-mode selections collapse the grid to one centred column.
   ============================================================================= */
function updatePanelVisibility(mode) {
  var showBtc = (mode === 'btc' || mode === 'both');
  var showEth = (mode === 'eth' || mode === 'eth_from_btc' || mode === 'both');

  /* summary cards */
  var btcS = document.getElementById('btcSummaryCard');
  var ethS = document.getElementById('ethSummaryCard');
  if (btcS) btcS.style.display = showBtc ? '' : 'none';
  if (ethS) ethS.style.display = showEth ? '' : 'none';

  /* result cards */
  var btcR = document.getElementById('btcResultCard');
  var ethR = document.getElementById('ethResultCard');
  if (btcR) btcR.style.display = showBtc ? '' : 'none';
  if (ethR) ethR.style.display = showEth ? '' : 'none';

  /* chart cards */
  var btcC = document.getElementById('btcChartCard');
  var ethC = document.getElementById('ethChartCard');
  if (btcC) btcC.style.display = showBtc ? '' : 'none';
  if (ethC) ethC.style.display = showEth ? '' : 'none';

  /* toggle grid class so single-mode expands to full width */
  var single = (mode !== 'both');
  var rows = [
    document.getElementById('prediction-summary'),
    document.getElementById('prediction-result'),
    document.querySelector('#chart-preview .dual-panel-row'),
  ];
  rows.forEach(function (el) {
    if (el) el.classList.toggle('single-panel-row', single);
  });

  /* update run button label */
  var runBtn = document.getElementById('runBtn');
  if (runBtn) {
    var labels = {
      'both':        'Run Both Predictions',
      'btc':         'Run BTC Prediction',
      'eth':         'Run ETH Prediction',
      'eth_from_btc':'Run ETH from BTC',
    };
    runBtn.innerHTML = '<i class="fa-solid fa-bolt"></i> '
      + (labels[mode] || 'Run Predictions')
      + ' <span class="btn-run-note">live</span>';
  }
}

/* =============================================================================
   HERO LIVE PRICE TICKER — Binance public API, no key required
   ============================================================================= */
function fetchHeroLivePrices() {
  fetch('https://api.binance.com/api/v3/ticker/24hr?symbols=[%22BTCUSDT%22,%22ETHUSDT%22]', { cache: 'no-store' })
    .then(function (res) { return res.ok ? res.json() : null; })
    .then(function (data) {
      if (!Array.isArray(data)) return;
      data.forEach(function (ticker) {
        var price = parseFloat(ticker.lastPrice);
        var pct   = parseFloat(ticker.priceChangePercent);
        if (ticker.symbol === 'BTCUSDT') {
          var priceEl  = document.getElementById('heroBtcPrice');
          var changeEl = document.getElementById('heroBtcChange');
          if (priceEl)  priceEl.textContent = formatUSD(price);
          if (changeEl) {
            var dir  = pct >= 0 ? 'up' : 'down';
            var sign = pct >= 0 ? '+' : '';
            changeEl.className = 'pred-change' + (pct < 0 ? ' down' : '');
            changeEl.innerHTML = '<i class="fa-solid fa-arrow-trend-' + dir + '"></i> '
              + sign + pct.toFixed(2) + '% (24h)';
          }
        }
        if (ticker.symbol === 'ETHUSDT') {
          var ethEl = document.getElementById('heroEthPrice');
          if (ethEl) ethEl.textContent = formatUSD(price);
        }
      });
    })
    .catch(function () {});
}

/* =============================================================================
   SHARED UI — theme toggle, navbar, hamburger, scroll-reveal
   ============================================================================= */
ready(function () {

  /* -- Dark mode ------------------------------------------------------------- */
  const themeToggle = document.getElementById('themeToggle');
  const themeIcon   = document.getElementById('themeIcon');

  function applyTheme(dark) {
    // Toggle on both <html> (covers anti-flash period) and <body> (CSS variables)
    document.documentElement.classList.toggle('dark-mode', dark);
    document.body.classList.toggle('dark-mode', dark);
    if (themeIcon) {
      themeIcon.className = dark ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
    }
    if (themeToggle) {
      themeToggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    }
  }

  // On load: restore saved preference or fall back to OS setting
  const saved = localStorage.getItem(STORAGE_KEY);
  applyTheme(saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches);

  // Toggle on button click
  if (themeToggle) {
    themeToggle.addEventListener('click', function () {
      const isDark = !document.body.classList.contains('dark-mode');
      applyTheme(isDark);
      localStorage.setItem(STORAGE_KEY, isDark ? 'dark' : 'light');
    });
  }

  // Sync with OS preference change (only when no saved preference)
  window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function (e) {
    if (!localStorage.getItem(STORAGE_KEY)) { applyTheme(e.matches); }
  });

  /* -- Navbar sticky shadow -------------------------------------------------- */
  const navbar = document.getElementById('navbar');
  if (navbar) {
    window.addEventListener('scroll', function () {
      navbar.classList.toggle('scrolled', window.scrollY > 20);
    }, { passive: true });
  }

  /* -- Hamburger menu -------------------------------------------------------- */
  const hamburger = document.getElementById('hamburger');
  const navLinks  = document.getElementById('navLinks');
  if (hamburger && navLinks) {
    hamburger.addEventListener('click', function () {
      const open = navLinks.classList.toggle('mobile-open');
      hamburger.classList.toggle('open', open);
      hamburger.setAttribute('aria-expanded', String(open));
    });
    // Close on nav link click
    navLinks.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        navLinks.classList.remove('mobile-open');
        hamburger.classList.remove('open');
        hamburger.setAttribute('aria-expanded', 'false');
      });
    });
    // Close when clicking outside the navbar
    document.addEventListener('click', function (e) {
      if (navbar && !navbar.contains(e.target) && navLinks.classList.contains('mobile-open')) {
        navLinks.classList.remove('mobile-open');
        hamburger.classList.remove('open');
        hamburger.setAttribute('aria-expanded', 'false');
      }
    });
  }

  /* -- Active nav link on scroll (index.php anchor sections) ---------------- */
  const sections = document.querySelectorAll('section[id]');
  if (sections.length && navLinks) {
    function updateActiveLink() {
      const scrollY = window.scrollY + 120;
      sections.forEach(function (section) {
        const anchor = navLinks.querySelector('a[href="#' + section.getAttribute('id') + '"]');
        if (anchor) {
          anchor.classList.toggle(
            'active',
            scrollY >= section.offsetTop && scrollY < section.offsetTop + section.offsetHeight
          );
        }
      });
    }
    window.addEventListener('scroll', updateActiveLink, { passive: true });
    updateActiveLink();
  }

  /* -- Scroll reveal --------------------------------------------------------- */
  const revealEls = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && revealEls.length) {
    const obs = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (e) {
          if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); }
        });
      },
      { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
    );
    revealEls.forEach(function (el) { obs.observe(el); });
  } else {
    revealEls.forEach(function (el) { el.classList.add('visible'); });
  }

  /* -- Smooth scroll for anchor links --------------------------------------- */
  document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
    anchor.addEventListener('click', function (e) {
      const target = document.querySelector(this.getAttribute('href'));
      if (target) {
        e.preventDefault();
        const offset = parseInt(
          getComputedStyle(document.documentElement).getPropertyValue('--nav-height'), 10
        ) || 72;
        window.scrollTo({ top: target.getBoundingClientRect().top + window.scrollY - offset, behavior: 'smooth' });
      }
    });
  });

  /* -- Hero live price ticker (index.php only) ------------------------------ */
  if (document.getElementById('heroBtcPrice')) {
    fetchHeroLivePrices();
    setInterval(fetchHeroLivePrices, 4000);
  }

  /* -- predict.php: restore choices + last prediction from localStorage ----- */
  restoreChoices();
  loadSavedPrediction();

  /* -- predict.php: wire Clear Prediction button ---------------------------- */
  const clearBtn = document.getElementById('clearPredBtn');
  if (clearBtn) {
    clearBtn.addEventListener('click', function () { clearPrediction(); });
  }

  /* -- predict.php: wire Reset Options button ------------------------------- */
  const resetOptBtn = document.getElementById('resetOptionsBtn');
  if (resetOptBtn) {
    resetOptBtn.addEventListener('click', function () { resetOptions(); });
  }

  /* -- predict.php: wire Run Predictions button ----------------------------- */
  const runBtn  = document.getElementById('runBtn');
  const runForm = document.getElementById('predictForm');
  if (runBtn && runForm) {
    runForm.addEventListener('submit', function (e) { e.preventDefault(); runPrediction(); });
    runBtn.addEventListener('click',   function (e) { e.preventDefault(); runPrediction(); });
  }

  /* -- predict.php: mode note text ------------------------------------------ */
  document.querySelectorAll('input[name="predMode"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      updateModeNote(this.value);
      updatePanelVisibility(this.value);
      saveChoices();
    });
  });

  // ── Market Factors: live selection summary ────────────────────────────────
  // updateFactorSummary is defined globally; wire each factor checkbox
  ['factorGold', 'factorNews'].forEach(function (id) {
    var cb = document.getElementById(id);
    if (cb) cb.addEventListener('change', function () { updateFactorSummary(); saveChoices(); });
  });

  // Initialise summary text on page load
  updateFactorSummary();
  // ── End Market Factors ───────────────────────────────────────────────────

});
