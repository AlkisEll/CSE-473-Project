<?php
// CryptoPredict - Prediction Page
// Dual LSTM + XGBoost Ensemble pipelines: BTC next-day close + ETH next-day close

$page_title       = "CryptoPredict \xe2\x80\x93 BTC & ETH Next-Day Price Prediction";
$page_description = "Predict next-day closing prices for Bitcoin and Ethereum using an LSTM + XGBoost Ensemble deep learning model trained on historical BTC and ETH market data.";
$current_year     = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="<?= htmlspecialchars($page_description) ?>" />
  <title><?= htmlspecialchars($page_title) ?></title>

  <!-- Anti-flash: apply saved theme before first paint -->
  <script>(function(){if(localStorage.getItem('cryptopredict_theme')==='dark'){document.documentElement.classList.add('dark-mode');}}());</script>

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet" />

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

  <!-- Shared Stylesheet -->
  <link rel="stylesheet" href="style.css" />
</head>

<body>

<?php $nav_active = 'predict'; include 'includes/navbar.php'; ?>


<!-- ===================================================================
     PAGE HERO
=================================================================== -->
<header class="predict-hero" aria-labelledby="predictHeading">
  <div class="container">
    <div class="predict-hero-inner">

      <div class="hero-eyebrow" style="justify-content:center;margin-bottom:18px;">
        <div class="live-dot" aria-hidden="true"></div>
        <span class="badge">
          <i class="fa-solid fa-brain"></i> LSTM + XGBoost Ensemble
        </span>
      </div>

      <h1 class="predict-hero-title" id="predictHeading">
        Bitcoin & Ethereum<br />
        <span class="highlight">Next-Day Price Prediction</span>
      </h1>

      <p class="predict-hero-sub">
        Two independent LSTM + XGBoost Ensemble pipelines trained on historical BTC and ETH
        market data. Click <strong>Run Predictions</strong> to generate live next-day
        forecasts for both assets simultaneously.
      </p>

      <div class="predict-hero-meta">
        <div class="predict-meta-item">
          <i class="fa-solid fa-database" aria-hidden="true"></i>
          <span>BTC & ETH Historical Data</span>
        </div>
        <div class="predict-meta-divider" aria-hidden="true"></div>
        <div class="predict-meta-item">
          <i class="fa-solid fa-brain" aria-hidden="true"></i>
          <span>LSTM + XGBoost Ensemble</span>
        </div>
        <div class="predict-meta-divider" aria-hidden="true"></div>
        <div class="predict-meta-item">
          <i class="fa-solid fa-calendar-day" aria-hidden="true"></i>
          <span>Next-Day Close Forecast</span>
        </div>
      </div>

    </div>
  </div>
</header>


<!-- ===================================================================
     MAIN CONTENT
=================================================================== -->
<main class="predict-main" id="predict-main">
  <div class="container">


    <!-- ── DUAL SUMMARY ROW ─────────────────────────────────────── -->
    <div class="dual-panel-row reveal" id="prediction-summary">

      <!-- BTC Summary Card -->
      <div class="predict-card asset-card btc-asset-card" id="btcSummaryCard">
        <div class="predict-card-header">
          <div class="predict-card-title">
            <span class="coin-badge btc">&#8383; Bitcoin</span>
          </div>

        </div>
        <div class="summary-grid">
          <div class="summary-item">
            <div class="summary-label">Latest BTC Close</div>
            <div class="summary-value" id="btcLastClose">&#8212;</div>
            <div class="summary-note">Last recorded BTC/USD close</div>
          </div>
          <div class="summary-item featured">
            <div class="summary-label">Predicted Next-Day BTC Close</div>
            <div class="summary-value accent btc-accent" id="btcPredicted">&#8212;</div>
            <div class="summary-note">Ensemble output for tomorrow&rsquo;s BTC/USD</div>
          </div>
          <div class="summary-item">
            <div class="summary-label">Model Status</div>
            <div class="summary-value sm" id="btcSummaryStatus">Awaiting Run</div>
            <div class="summary-note">BTC pipeline state</div>
          </div>
          <div class="summary-item">
            <div class="summary-label">Last Updated</div>
            <div class="summary-value sm" id="btcUpdated">&#8212;</div>
            <div class="summary-note">Date of last data row</div>
          </div>
        </div>
      </div><!-- /.btc-asset-card -->

      <!-- ETH Summary Card -->
      <div class="predict-card asset-card eth-asset-card" id="ethSummaryCard">
        <div class="predict-card-header">
          <div class="predict-card-title">
            <span class="coin-badge eth">&#926; Ethereum</span>
          </div>
        </div>
        
        <div class="summary-grid">
          <div class="summary-item">
            <div class="summary-label">Latest ETH Close</div>
            <div class="summary-value" id="ethLastClose">&#8212;</div>
            <div class="summary-note">Last recorded ETH/USD close</div>
          </div>
          <div class="summary-item featured">
            <div class="summary-label">Predicted Next-Day ETH Close</div>
            <div class="summary-value accent eth-accent" id="ethPredicted">&#8212;</div>
            <div class="summary-note">Ensemble output for tomorrow's ETH/USD</div>
          </div>
          <div class="summary-item">
            <div class="summary-label">Model Status</div>
            <div class="summary-value sm" id="ethSummaryStatus">Awaiting Run</div>
            <div class="summary-note">ETH pipeline state</div>
          </div>
          <div class="summary-item">
            <div class="summary-label">Last Updated</div>
            <div class="summary-value sm" id="ethUpdated">&#8212;</div>
            <div class="summary-note">Date of last data row</div>
          </div>
        </div>
      </div><!-- /.eth-asset-card -->

    </div><!-- /.dual-panel-row #prediction-summary -->


    <!-- ── CONTROL ──────────────────────────────────────────────── -->
    <div class="predict-layout" style="display:flex;justify-content:center;">

      <!-- Run Prediction Control Card -->
      <div class="predict-col-left" style="max-width:600px;width:100%;">
        <div class="predict-card reveal" id="run-prediction" aria-label="Prediction controls">
          <div class="predict-card-header">
            <div class="predict-card-title">
              <i class="fa-solid fa-bolt" aria-hidden="true"></i>
              Run Predictions
            </div>
          </div>

          <p class="predict-card-desc">
            Select what to predict, then click <strong>Run</strong>. The LSTM + XGBoost Ensemble
            trains on historical data and returns the selected next-day close forecast.
          </p>

          <div class="mode-selector" role="group" aria-label="Prediction mode">
            <label class="mode-option">
              <input type="radio" name="predMode" value="both" checked />
              <span class="mode-label">
                <span class="mode-title">&#8383; BTC & &#926; ETH</span>
                <span class="mode-sub">Both pipelines simultaneously</span>
              </span>
            </label>
            <label class="mode-option">
              <input type="radio" name="predMode" value="btc" />
              <span class="mode-label">
                <span class="mode-title">&#8383; BTC Only</span>
                <span class="mode-sub">Bitcoin next-day close</span>
              </span>
            </label>
            <label class="mode-option">
              <input type="radio" name="predMode" value="eth" />
              <span class="mode-label">
                <span class="mode-title">&#926; ETH Only</span>
                <span class="mode-sub">Ethereum next-day close</span>
              </span>
            </label>
            <label class="mode-option">
              <input type="radio" name="predMode" value="eth_from_btc" />
              <span class="mode-label">
                <span class="mode-title">&#926; ETH from BTC Data</span>
                <span class="mode-sub">ETH predicted using BTC features only</span>
              </span>
            </label>
          </div>

          <div class="lstm-info-note" id="modeNote">
            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
            <span id="modeNoteText">
              Both BTC and ETH predictions are generated simultaneously using
              13 shared time-series features over a 30-day lookback window.
              First run may take 30-90 seconds while LSTM + XGBoost models train.
            </span>
          </div>

          <!-- ── MARKET FACTORS ─────────────────────────────────────
               Factor selector: choose which external signals are
               included alongside the base crypto features.
               Flags are sent to the API as use_gold / use_news.
               Backend model logic is handled server-side.
          ─────────────────────────────────────────────────────────── -->
          <div class="factor-selector-card" aria-label="Market factors">

            <div class="factor-selector-header">
              <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
              <span class="factor-selector-title">Market Factors Included</span>
            </div>

            <p class="factor-selector-desc">
              External factors allow the model to incorporate broader market signals
              alongside the base cryptocurrency price data.
            </p>

            <div class="factor-list">

              <!-- Base Crypto — always on, cannot be disabled -->
              <div class="factor-item factor-item--locked">
                <span class="factor-check factor-check--on" aria-hidden="true">
                  <i class="fa-solid fa-check"></i>
                </span>
                <span class="factor-label-wrap">
                  <span class="factor-title">
                    <i class="fa-brands fa-bitcoin" aria-hidden="true"></i>
                    Base Crypto Features
                  </span>
                  <span class="factor-sub">BTC &amp; ETH price, returns, MA, volatility &mdash; always included</span>
                </span>
                <span class="factor-badge factor-badge--required">Required</span>
              </div>

              <!-- Gold -->
              <label class="factor-item factor-item--toggle" id="factorGoldLabel">
                <input type="checkbox" id="factorGold" name="factorGold" value="1"
                       class="factor-hidden-cb" aria-label="Include Gold market data" />
                <span class="factor-toggle-track" aria-hidden="true">
                  <span class="factor-toggle-thumb"></span>
                </span>
                <span class="factor-label-wrap">
                  <span class="factor-title">
                    <i class="fa-solid fa-coins" aria-hidden="true"></i>
                    Gold Market Data
                  </span>
                  <span class="factor-sub">Gold daily close via Binance (XAUUSDT / PAXGUSDT / XAUTUSDT) &mdash; cross-asset correlation</span>
                </span>
              </label>

              <!-- News / Economic Events -->
              <label class="factor-item factor-item--toggle" id="factorNewsLabel">
                <input type="checkbox" id="factorNews" name="factorNews" value="1"
                       class="factor-hidden-cb" aria-label="Include News and economic events" />
                <span class="factor-toggle-track" aria-hidden="true">
                  <span class="factor-toggle-thumb"></span>
                </span>
                <span class="factor-label-wrap">
                  <span class="factor-title">
                    <i class="fa-solid fa-newspaper" aria-hidden="true"></i>
                    News &amp; Economic Events
                  </span>
                  <span class="factor-sub">Sentiment signal from economic calendar &amp; crypto news</span>
                </span>
              </label>

            </div><!-- /.factor-list -->

            <!-- Live selection summary -->
            <div class="factor-summary" id="factorSummary" aria-live="polite">
              <i class="fa-solid fa-filter" aria-hidden="true"></i>
              <span id="factorSummaryText">Selected inputs: Crypto only</span>
            </div>

          </div><!-- /.factor-selector-card -->
          <!-- ── END MARKET FACTORS ─────────────────────────────── -->

          <form class="predict-form" id="predictForm" aria-label="Run predictions"
                onsubmit="return false;">
            <button type="submit" class="btn-run" id="runBtn">
              <i class="fa-solid fa-bolt"></i>
              Run Predictions
              <span class="btn-run-note">live</span>
            </button>
            <button type="button" class="btn-clear-pred" id="clearPredBtn"
                    title="Remove saved prediction and reset output cards">
              <i class="fa-solid fa-trash-can"></i> Clear Prediction
            </button>
            <button type="button" class="btn-reset-opts" id="resetOptionsBtn"
                    title="Reset mode and factor choices to defaults">
              <i class="fa-solid fa-rotate-left"></i> Reset Options
            </button>
          </form>
        </div>
      </div><!-- /.predict-col-left -->



    </div><!-- /.predict-layout -->


    <!-- ── SAVED PREDICTION BANNER ─────────────────────────────── -->
    <!-- Shown on page load when a saved prediction is restored from localStorage -->
    <div id="savedPredBanner" class="saved-pred-banner" style="display:none;" role="status" aria-live="polite">
      <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
      Showing saved prediction from <strong id="savedPredTime"></strong>
      &nbsp;&mdash;&nbsp;
      <button type="button" class="saved-pred-dismiss" onclick="hideSavedBanner()">Dismiss</button>
    </div>

    <!-- ── DUAL RESULT ROW ──────────────────────────────────────── -->
    <div class="dual-panel-row reveal" id="prediction-result">

      <!-- BTC Result Card -->
      <div class="predict-card" id="btcResultCard">
        <div class="predict-card-header">
          <div class="predict-card-title">
            <i class="fa-solid fa-square-poll-vertical" aria-hidden="true"></i>
            BTC Prediction Output
          </div>
          <span class="predict-card-badge">Next-Day BTC/USD</span>
        </div>

        <div class="result-placeholder" id="btcResultArea">
          <div class="result-placeholder-icon" aria-hidden="true">&#8383;</div>
          <div class="result-placeholder-title">Bitcoin prediction will appear here</div>
          <div class="result-placeholder-sub">
            Click <strong>Run Predictions</strong> to start the BTC LSTM + XGBoost Ensemble pipeline.
          </div>
        </div>

        <div class="result-metrics-row">
          <div class="result-metric">
            <div class="result-metric-label">Confidence</div>
            <div class="result-metric-value green" id="btcConfidence">&#8212;</div>
            <div class="result-metric-note">How closely the model's test predictions matched actual prices (100% &minus; normalised RMSE)</div>
          </div>
          <div class="result-metric">
            <div class="result-metric-label">RMSE</div>
            <div class="result-metric-value amber" id="btcRmse">&#8212;</div>
            <div class="result-metric-note">Root Mean Squared Error: average dollar deviation between predicted and actual BTC closes on the test set</div>
          </div>
          <div class="result-metric">
            <div class="result-metric-label">R&sup2; Score</div>
            <div class="result-metric-value purple" id="btcR2">&#8212;</div>
            <div class="result-metric-note">Proportion of price variance explained by the model; 1.0 is perfect, 0 means no better than the mean</div>
          </div>
        </div>
      </div><!-- /.predict-card BTC result -->

      <!-- ETH Result Card -->
      <div class="predict-card" id="ethResultCard">
        <div class="predict-card-header">
          <div class="predict-card-title">
            <i class="fa-solid fa-square-poll-vertical" aria-hidden="true"></i>
            ETH Prediction Output
          </div>
          <span class="predict-card-badge">Next-Day ETH/USD</span>
        </div>

        <div class="result-placeholder" id="ethResultArea">
          <div class="result-placeholder-icon" aria-hidden="true">&#926;</div>
          <div class="result-placeholder-title">Ethereum prediction will appear here</div>
          <div class="result-placeholder-sub">
            Click <strong>Run Predictions</strong> to start the ETH LSTM + XGBoost Ensemble pipeline.
          </div>
        </div>

        <div class="result-metrics-row">
          <div class="result-metric">
            <div class="result-metric-label">Confidence</div>
            <div class="result-metric-value green" id="ethConfidence">&#8212;</div>
            <div class="result-metric-note">How closely the model's test predictions matched actual prices (100% - normalised RMSE)</div>
          </div>
          <div class="result-metric">
            <div class="result-metric-label">RMSE</div>
            <div class="result-metric-value amber" id="ethRmse">&#8212;</div>
            <div class="result-metric-note">Root Mean Squared Error: average dollar deviation between predicted and actual ETH closes on the test set</div>
          </div>
          <div class="result-metric">
            <div class="result-metric-label">R&sup2; Score</div>
            <div class="result-metric-value purple" id="ethR2">&#8212;</div>
            <div class="result-metric-note">Proportion of price variance explained by the model; 1.0 is perfect, 0 means no better than the mean</div>
          </div>
        </div>
      </div><!-- /.predict-card ETH result -->

    </div><!-- /.dual-panel-row #prediction-result -->

    <!-- ── TOMORROW USD MARKET EVENTS ───────────────────────────── -->
    <!-- Populated by buildTomorrowEventsHTML() in script.js after prediction runs -->
    <div id="tomorrowEventsArea" style="display:none;" aria-live="polite"></div>





    <!-- ── BACK / CTA ───────────────────────────────────────────── -->
    <div class="predict-cta reveal">
      <a href="index.php" class="btn-outline">
        <i class="fa-solid fa-arrow-left"></i> Back to Home
      </a>
    </div>

  </div><!-- /.container -->
</main>


<!-- ===================================================================
     FOOTER
=================================================================== -->
<footer class="footer" role="contentinfo">
  <div class="container">
    <div class="footer-grid">

      <!-- Brand col -->
      <div class="footer-brand">
        <div class="brand">
          <div class="brand-icon"><i class="fa-solid fa-chart-line"></i></div>
          <span class="brand-name">Crypto<span>Predict</span></span>
        </div>
        <p class="footer-desc">
          A deep learning cryptocurrency forecasting platform built as a university
          machine learning research project. Powered by dual LSTM + XGBoost Ensemble networks trained
          on historical BTC and ETH market data.
        </p>
        <div class="footer-socials" aria-label="Social links">
          <a href="https://github.com/AlkisEll/CSE-473-Project" class="social-btn" aria-label="GitHub" target="_blank" rel="noopener noreferrer">
            <i class="fa-brands fa-github"></i>
          </a>
        </div>
      </div>

      <!-- Navigation col -->
      <div class="footer-col">
        <h4>Navigation</h4>
        <ul class="footer-links" role="list">
          <li><a href="#">Home</a></li>
          <li><a href="#features">Features</a></li>
          <li><a href="#about">About</a></li>
          <li><a href="#model">Model</a></li>
          <li><a href="#cta">Dashboard</a></li>
        </ul>
      </div>

      <!-- Technology col -->
      <div class="footer-col">
        <h4>Technology</h4>
        <ul class="footer-links" role="list">
          <li><a href="#">Python / TensorFlow</a></li>
          <li><a href="#">Keras LSTM + XGBoost</a></li>
          <li><a href="#">NumPy / Pandas</a></li>
          <li><a href="#">PHP Backend</a></li>
          <li><a href="#">Binance API Data</a></li>
        </ul>
      </div>

    </div><!-- /.footer-grid -->

    <!-- Footer bottom bar -->
    <div class="footer-bottom">
      <span class="footer-copy">
        &copy; <?= $current_year ?> CryptoPredict. Cyprus University of Technology Data Science Research Project.
      </span>

      <span class="footer-badge">
        <i class="fa-solid fa-flask"></i> Research Project
      </span>
    </div>
    <div class="footer-researchers">
      <i class="fa-solid fa-users"></i> Researchers: Alkiviades Ellinides &amp; Antreas Christodoulou
    </div>

  </div><!-- /.container -->
</footer>

<!-- Shared prediction logic: fetch, parse, render charts -->
<script src="script.js"></script>

</body>
</html>
