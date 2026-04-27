<?php
// CryptoPredict – Homepage
// PHP can be used to inject dynamic data (e.g., latest model output, DB results)
// when integrated with a Python/Flask backend via REST or proc_open.

$page_title       = "CryptoPredict – AI-Powered BTC & ETH Price Prediction";
$page_description = "Predict Bitcoin and Ethereum next-day closing prices using an LSTM + XGBoost Ensemble deep learning model trained on BTC+ETH historical data.";
$current_year     = date('Y');

// Placeholder prediction data — replace with live Python model output
$prediction = [
    'price'      => '$84,230.50',
    'change_pct' => '+2.34%',
    'direction'  => 'up',
    'confidence' => '92.7%',
    'rmse'       => '1,240',
    'r2'         => '0.961',
];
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

  <!-- Stylesheet -->
  <link rel="stylesheet" href="style.css" />
</head>

<body>



<?php $nav_active = 'home'; include 'includes/navbar.php'; ?>


<!-- ═══════════════════════════════════════════════════════
     HERO SECTION
════════════════════════════════════════════════════════ -->
<section class="hero" id="home" aria-labelledby="heroHeading">
  <div class="container">
    <div class="hero-grid">

      <!-- Left: copy -->
      <div class="hero-content">
        <div class="hero-eyebrow">
          <div class="live-dot" aria-hidden="true"></div>
          <span class="badge">
            <i class="fa-solid fa-microchip"></i> ML-Powered Predictions
          </span>
        </div>

        <h1 id="heroHeading">
          Predict Bitcoin & Ethereum<br />
          <span class="highlight">Next-Day Prices</span><br />
          with Deep Learning
        </h1>

        <p class="hero-sub">
          CryptoPredict uses LSTM + XGBoost Ensemble deep learning models trained on BTC & ETH
          historical data to forecast the next-day closing price of both assets
          with high accuracy.
        </p>

        <div class="hero-btns">
          <a href="#model" class="btn-primary">
            <i class="fa-solid fa-chart-mixed"></i> Explore the Model
          </a>
          <a href="#about" class="btn-outline">
            <i class="fa-regular fa-file-lines"></i> Learn More
          </a>
        </div>
      </div>

      <!-- Right: dashboard preview card -->
      <div class="hero-visual" aria-hidden="true">
        <div style="position:relative;">
          <div class="dashboard-card">

            <div class="dash-header">
              <span class="dash-title">BTC & ETH Forecast</span>
              <span class="dash-time">
                <?= date('M d, Y') ?> &nbsp;·&nbsp; Next-Day Close
              </span>
            </div>

            <div class="prediction-display">
              <div class="pred-label">BTC Live Price</div>
              <div class="pred-value" id="heroBtcPrice">—</div>
              <div class="pred-change" id="heroBtcChange">
                <i class="fa-solid fa-spinner fa-spin"></i>
                Loading…
              </div>
            </div>

            <div class="dash-divider"></div>

            <div class="dash-metrics">
              <div class="dash-metric">
                <div class="dash-metric-label">ETH Live Price</div>
                <div class="dash-metric-value green" id="heroEthPrice">—</div>
              </div>
              <div class="dash-metric">
                <div class="dash-metric-label">BTC R&sup2;</div>
                <div class="dash-metric-value amber">0.961</div>
              </div>
              <div class="dash-metric">
                <div class="dash-metric-label">ETH R&sup2;</div>
                <div class="dash-metric-value purple">0.948</div>
              </div>
            </div>

            <div class="coin-row">
              <div class="coin-pill">
                <div class="coin-icon btc"><img src="https://upload.wikimedia.org/wikipedia/commons/4/46/Bitcoin.svg" alt="Bitcoin" /></div>
                <div>
                  <div class="coin-info-name">Bitcoin</div>
                  <div class="coin-info-price">Ensemble Target</div>
                </div>
              </div>
              <div class="coin-pill">
                <div class="coin-icon eth"><img src="https://upload.wikimedia.org/wikipedia/commons/0/05/Ethereum_logo_2014.svg" alt="Ethereum" /></div>
                <div>
                  <div class="coin-info-name">Ethereum</div>
                  <div class="coin-info-price">Ensemble Target</div>
                </div>
              </div>
            </div>

          </div><!-- /.dashboard-card -->
        </div>
      </div><!-- /.hero-visual -->

    </div><!-- /.hero-grid -->
  </div><!-- /.container -->
</section>


<!-- ═══════════════════════════════════════════════════════
     STATS STRIP
════════════════════════════════════════════════════════ -->
<section class="stats-section" aria-label="Project statistics">
  <div class="container">
    <div class="stats-grid">

      <div class="stat-card reveal">
        <div class="stat-icon purple" aria-hidden="true">
          <i class="fa-solid fa-database" style="color:var(--accent)"></i>
        </div>
        <div>
          <div class="stat-value">5+ yrs</div>
          <div class="stat-label">Historical Data</div>
        </div>
      </div>

      <div class="stat-card reveal">
        <div class="stat-icon green" aria-hidden="true">
          <i class="fa-solid fa-bullseye" style="color:var(--success)"></i>
        </div>
        <div>
          <div class="stat-value">97.8%</div>
          <div class="stat-label">Best R² Score</div>
        </div>
      </div>

      <div class="stat-card reveal">
        <div class="stat-icon amber" aria-hidden="true">
          <i class="fa-solid fa-cubes" style="color:var(--warning)"></i>
        </div>
        <div>
          <div class="stat-value">Ensemble</div>
          <div class="stat-label">LSTM + XGBoost Models</div>
        </div>
      </div>

      <div class="stat-card reveal">
        <div class="stat-icon blue" aria-hidden="true">
          <i class="fa-solid fa-coins" style="color:var(--eth)"></i>
        </div>
        <div>
          <div class="stat-value">2 Assets</div>
          <div class="stat-label">BTC & ETH Features</div>
        </div>
      </div>

    </div>
  </div>
</section>


<!-- ═══════════════════════════════════════════════════════
     FEATURES SECTION
════════════════════════════════════════════════════════ -->
<section class="features-section" id="features" aria-labelledby="featuresTitle">
  <div class="container">

    <div class="section-label reveal">
      <span class="badge">
        <i class="fa-solid fa-stars"></i> What We Offer
      </span>
    </div>
    <h2 class="section-title reveal" id="featuresTitle">
      Built for Accuracy and Insight
    </h2>
    <p class="section-sub reveal">
      Every component of CryptoPredict is engineered for precision from data
      ingestion to model evaluation and result visualization.
    </p>

    <div class="features-grid">

      <div class="feature-card reveal">
        <h3 class="feature-title">Deep Learning (LSTM + XGBoost)</h3>
        <p class="feature-desc">
          LSTM networks capture complex temporal dependencies across multi-step time windows,
          combined with XGBoost for tabular pattern learning. Final prediction is a
          weighted ensemble (70% LSTM + 30% XGBoost).
        </p>
        <span class="feature-tag">Core Model</span>
      </div>

      <div class="feature-card reveal">
        <h3 class="feature-title">BTC Next-Day Prediction</h3>
        <p class="feature-desc">
          A dedicated LSTM + XGBoost Ensemble pipeline predicts Bitcoin's next-day closing
          price using 30-day rolling windows of 13 shared time-series features.
        </p>
        <span class="feature-tag">BTC Pipeline</span>
      </div>

      <div class="feature-card reveal">
        <h3 class="feature-title">ETH Next-Day Prediction</h3>
        <p class="feature-desc">
          A parallel LSTM + XGBoost Ensemble pipeline predicts Ethereum's next-day closing
          price, enriched by BTC correlation and cross-asset ratio signals.
        </p>
        <span class="feature-tag">ETH Pipeline</span>
      </div>

      <div class="feature-card reveal">
        <h3 class="feature-title">Technical Indicators</h3>
        <p class="feature-desc">
          13 engineered time-series features including BTC-ETH price, volume,
          daily returns, 7/14/30-day moving averages, rolling volatility, and
          the BTC/ETH price ratio.
        </p>
        <span class="feature-tag">Feature Engineering</span>
      </div>

      <div class="feature-card reveal">
        <h3 class="feature-title">Cross-Asset Signals</h3>
        <p class="feature-desc">
          Ethereum and Bitcoin data are used together as inputs to both pipelines,
          capturing documented BTC-ETH correlations to improve forecast
          accuracy for each asset.
        </p>
        <span class="feature-tag">Multi-Asset</span>
      </div>

      <div class="feature-card reveal">
        <h3 class="feature-title">Visual Analytics</h3>
        <p class="feature-desc">
          Interactive charts compare model predictions against actual prices,
          with residual analysis, feature importance, and confidence bands.
        </p>
        <span class="feature-tag">Dashboard</span>
      </div>

    </div>
  </div>
</section>


<!-- ═══════════════════════════════════════════════════════
     ABOUT / PROJECT SECTION
════════════════════════════════════════════════════════ -->
<section class="about-section" id="about" aria-labelledby="aboutTitle">
  <div class="container">
    <div class="about-grid">

      <!-- Left: Text -->
      <div>
        <div class="about-label reveal">
          <span class="badge">
            <i class="fa-solid fa-graduation-cap"></i> University ML Project
          </span>
        </div>
        <h2 class="about-title reveal" id="aboutTitle">
          Why <span class="highlight">CryptoPredict?</span>
        </h2>
        <p class="about-text reveal">
          CryptoPredict is a final-year machine learning research project that
          investigates how LSTM + XGBoost Ensemble deep learning models can predict next-day closing
          prices for both Bitcoin and Ethereum using shared historical market features.
        </p>
        <p class="about-text reveal">
          Designed as both a research instrument and a deployable web tool, the
          project follows the full ML lifecycle, data acquisition, preprocessing,
          sequence modelling, model training, evaluation, and deployment.
        </p>

        <ul class="about-list reveal" role="list">
          <li>
            <div class="list-check" aria-hidden="true">✓</div>
            <span>Historical data sourced from Binance (BTC + ETH, 2013-present)</span>
          </li>
          <li>
            <div class="list-check" aria-hidden="true">&#10003;</div>
            <span>Python backend: TensorFlow / Keras LSTM + XGBoost Ensemble</span>
          </li>
          <li>
            <div class="list-check" aria-hidden="true">&#10003;</div>
            <span>13 shared time-series features with 30-day lookback windows</span>
          </li>
          <li>
            <div class="list-check" aria-hidden="true">&#10003;</div>
            <span>RMSE and R&sup2; evaluation metrics for each pipeline</span>
          </li>
          <li>
            <div class="list-check" aria-hidden="true">&#10003;</div>
            <span>PHP + JavaScript frontend with live prediction API bridge</span>
          </li>
        </ul>
      </div>

      <!-- Right: Info panel -->
      <div class="reveal">
        <div class="info-panel">

          <div class="info-row">
            <div class="info-icon" aria-hidden="true"><i class="fa-solid fa-bullseye"></i></div>
            <div>
              <div class="info-key">Prediction Targets</div>
              <div class="info-val">BTC/USD and ETH/USD Next-Day Close Price</div>
            </div>
          </div>

          <div class="info-row">
            <div class="info-icon" aria-hidden="true"><i class="fa-regular fa-calendar"></i></div>
            <div>
              <div class="info-key">Dataset Range</div>
              <div class="info-val">2013 - Present (Bianance)</div>
            </div>
          </div>

          <div class="info-row">
            <div class="info-icon" aria-hidden="true"><i class="fa-solid fa-hashtag"></i></div>
            <div>
              <div class="info-key">Input Features</div>
              <div class="info-val">13 BTC-ETH Derived Time-Series Features</div>
            </div>
          </div>

          <div class="info-row">
            <div class="info-icon" aria-hidden="true"><i class="fa-solid fa-screwdriver-wrench"></i></div>
            <div>
              <div class="info-key">Tech Stack</div>
              <div class="info-val">Python &middot; TensorFlow / Keras &middot; LSTM + XGBoost &middot; PHP &middot; JS</div>
            </div>
          </div>

          <div class="info-row">
            <div class="info-icon" aria-hidden="true"><i class="fa-solid fa-ruler-combined"></i></div>
            <div>
              <div class="info-key">Evaluation Metrics</div>
              <div class="info-val">RMSE &middot; R&sup2; Score</div>
            </div>
          </div>

          <div class="info-row">
            <div class="info-icon" aria-hidden="true"><i class="fa-solid fa-trophy"></i></div>
            <div>
              <div class="info-key">Model Architecture</div>
              <div class="info-val">LSTM(64) &rarr; Dropout &rarr; LSTM(32) &rarr; Dropout &rarr; Dense(1)</div>
            </div>
          </div>

        </div>
      </div>

    </div>
  </div>
</section>


<!-- ═══════════════════════════════════════════════════════
     MODEL INFORMATION SECTION
════════════════════════════════════════════════════════ -->
<section class="model-section" id="model" aria-labelledby="modelTitle">
  <div class="container">

    <div class="section-label reveal">
      <span class="badge">
        <i class="fa-solid fa-brain"></i> ML Architecture
      </span>
    </div>
    <h2 class="section-title reveal" id="modelTitle">
      Dual LSTM + XGBoost Ensemble Architecture
    </h2>
    <p class="section-sub reveal">
      Two independent LSTM + XGBoost Ensemble pipelines are trained on historical BTC and ETH data.
      Each learns sequential and tabular patterns in its target asset's price history
      while also using cross-asset signals for improved accuracy.
    </p>

    <!-- Model cards -->
    <div class="model-grid">

      <!-- BTC LSTM + XGBoost -->
      <div class="model-card reveal">
        <div class="model-icon" aria-hidden="true"><i class="fa-brands fa-bitcoin" style="color:var(--btc)"></i></div>
        <div class="model-title">BTC LSTM + XGBoost Ensemble</div>
        <div class="model-subtitle">LSTM(64) &rarr; LSTM(32) &rarr; Dense(1) &nbsp;+&nbsp; XGBoost</div>
        <p class="model-desc">
          Trained on 30-day rolling windows of 13 BTC + ETH features.
          Predicts Bitcoin's next-day closing price. Adam optimizer,
          MSE loss, early stopping with patience 7.
        </p>
        <div class="model-metrics">
          <div class="metric-row">
            <span class="metric-name">R&sup2;</span>
            <div class="metric-bar-wrap"><div class="metric-bar" style="width:96%;background:var(--btc);"></div></div>
            <span class="metric-val">~0.96</span>
          </div>
          <div class="metric-row">
            <span class="metric-name">Lookback</span>
            <div class="metric-bar-wrap"><div class="metric-bar" style="width:60%;background:var(--btc);"></div></div>
            <span class="metric-val">30 days</span>
          </div>
          <div class="metric-row">
            <span class="metric-name">Train</span>
            <div class="metric-bar-wrap"><div class="metric-bar" style="width:85%;background:var(--btc);"></div></div>
            <span class="metric-val">85%</span>
          </div>
        </div>
      </div>

      <!-- ETH LSTM + XGBoost -->
      <div class="model-card reveal">
        <div class="model-icon" aria-hidden="true"><i class="fa-brands fa-ethereum" style="color:var(--eth)"></i></div>
        <div class="model-title">ETH LSTM + XGBoost Ensemble</div>
        <div class="model-subtitle">LSTM(64) &rarr; LSTM(32) &rarr; Dense(1) &nbsp;+&nbsp; XGBoost</div>
        <p class="model-desc">
          Identical architecture to the BTC pipeline but trained to predict
          Ethereum's next-day closing price. Benefits from BTC/ETH
          ratio and cross-asset volume signals.
        </p>
        <div class="model-metrics">
          <div class="metric-row">
            <span class="metric-name">R&sup2;</span>
            <div class="metric-bar-wrap"><div class="metric-bar" style="width:94%;background:var(--eth);"></div></div>
            <span class="metric-val">~0.94</span>
          </div>
          <div class="metric-row">
            <span class="metric-name">Lookback</span>
            <div class="metric-bar-wrap"><div class="metric-bar" style="width:60%;background:var(--eth);"></div></div>
            <span class="metric-val">30 days</span>
          </div>
          <div class="metric-row">
            <span class="metric-name">Train</span>
            <div class="metric-bar-wrap"><div class="metric-bar" style="width:85%;background:var(--eth);"></div></div>
            <span class="metric-val">85%</span>
          </div>
        </div>
      </div>

      <!-- Shared features card -->
      <div class="model-card featured reveal" style="margin-top:16px;">
        <div class="model-badge"><i class="fa-solid fa-brain"></i> Deep Learning</div>
        <div class="model-icon" aria-hidden="true"><i class="fa-solid fa-chart-bar"></i></div>
        <div class="model-title">Shared Feature Set</div>
        <div class="model-subtitle">13 time-series features &middot; 30-day lookback</div>
        <p class="model-desc">
          Both LSTM + XGBoost pipelines share the same 13-feature input: BTC and ETH price,
          volume, daily returns, 7/14/30-day moving averages, rolling volatility,
          and the BTC/ETH price ratio and giving each network full cross-asset context.
        </p>
        <div class="model-metrics">
          <div class="metric-row">
            <span class="metric-name">Features</span>
            <div class="metric-bar-wrap"><div class="metric-bar" style="width:85%"></div></div>
            <span class="metric-val">13 total</span>
          </div>
          <div class="metric-row">
            <span class="metric-name">Window</span>
            <div class="metric-bar-wrap"><div class="metric-bar" style="width:60%"></div></div>
            <span class="metric-val">30 days</span>
          </div>
          <div class="metric-row">
            <span class="metric-name">Assets</span>
            <div class="metric-bar-wrap"><div class="metric-bar" style="width:100%"></div></div>
            <span class="metric-val">BTC + ETH</span>
          </div>
        </div>
      </div>

    </div>

    <!-- Training Pipeline -->
    <div class="pipeline reveal" aria-label="ML training pipeline steps">
      <div class="pipeline-title">ML Training Pipeline</div>
      <div class="pipeline-flow" role="list">

        <div class="pipe-step" role="listitem">
          <div class="pipe-bubble" aria-hidden="true"><i class="fa-solid fa-file-import"></i></div>
          <div class="pipe-label">Data Ingestion</div>
        </div>

        <div class="pipe-arrow" aria-hidden="true">→</div>

        <div class="pipe-step" role="listitem">
          <div class="pipe-bubble" aria-hidden="true"><i class="fa-solid fa-wrench"></i></div>
          <div class="pipe-label">Preprocessing</div>
        </div>

        <div class="pipe-arrow" aria-hidden="true">→</div>

        <div class="pipe-step" role="listitem">
          <div class="pipe-bubble" aria-hidden="true"><i class="fa-solid fa-gears"></i></div>
          <div class="pipe-label">Feature Eng.</div>
        </div>

        <div class="pipe-arrow" aria-hidden="true">→</div>

        <div class="pipe-step" role="listitem">
          <div class="pipe-bubble" aria-hidden="true"><i class="fa-solid fa-dumbbell"></i></div>
          <div class="pipe-label">Model Training</div>
        </div>

        <div class="pipe-arrow" aria-hidden="true">→</div>

        <div class="pipe-step" role="listitem">
          <div class="pipe-bubble" aria-hidden="true"><i class="fa-solid fa-microscope"></i></div>
          <div class="pipe-label">Evaluation</div>
        </div>

        <div class="pipe-arrow" aria-hidden="true">→</div>

        <div class="pipe-step" role="listitem">
          <div class="pipe-bubble" aria-hidden="true"><i class="fa-solid fa-rocket"></i></div>
          <div class="pipe-label">Prediction</div>
        </div>

      </div>
    </div>

  </div>
</section>


<!-- ═══════════════════════════════════════════════════════
     CTA SECTION
════════════════════════════════════════════════════════ -->
<section class="cta-section" id="cta" aria-labelledby="ctaTitle">
  <div class="container">
    <div class="cta-card reveal">
      <h2 class="cta-title" id="ctaTitle">
        Ready to See the<br />Prediction in Action?
      </h2>
      <p class="cta-sub">
        Explore the model dashboard, view real-time predictions, and dive into
        the methodology behind CryptoPredict's AI engine.
      </p>
      <div class="cta-btns">
        <a href="predict.php" class="btn-white">
          <i class="fa-solid fa-chart-line"></i> Open Dashboard
        </a>
        <a href="#model" class="btn-ghost">
          <i class="fa-solid fa-flask"></i> View Model Details
        </a>
      </div>
    </div>
  </div>
</section>


<!-- ═══════════════════════════════════════════════════════
     FOOTER
════════════════════════════════════════════════════════ -->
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
          machine learning research project. Powered by dual LSTM networks trained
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
          <li><a href="#">Keras LSTM</a></li>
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


<!-- Shared JS -->
<script src="script.js"></script>

</body>
</html>
