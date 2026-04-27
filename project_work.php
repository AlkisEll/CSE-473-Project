<?php
$page_title       = "CryptoPredict – Project Work & Methodology";
$page_description = "Academic explanation of the CryptoPredictX system — data collection, preprocessing, LSTM modelling, and system architecture.";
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

  <style>
    /* ── Project Work page – local styles ─────────────────────────────── */

    .pw-hero {
      background: var(--bg-card);
      border-bottom: 1px solid var(--border);
      padding: 72px 0 52px;
      text-align: center;
    }
    .pw-hero-eyebrow {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 8px;
      margin-bottom: 18px;
    }
    .pw-hero-title {
      font-size: clamp(1.9rem, 4vw, 2.8rem);
      font-weight: 800;
      line-height: 1.2;
      color: var(--text-primary);
      margin-bottom: 16px;
    }
    .pw-hero-sub {
      font-size: 1.05rem;
      color: var(--text-secondary);
      max-width: 620px;
      margin: 0 auto 28px;
      line-height: 1.7;
    }
    .pw-hero-meta {
      display: flex;
      justify-content: center;
      gap: 20px;
      flex-wrap: wrap;
    }
    .pw-meta-item {
      display: flex;
      align-items: center;
      gap: 7px;
      font-size: 0.82rem;
      font-weight: 600;
      color: var(--text-muted);
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: var(--radius-full);
      padding: 5px 14px;
    }
    .pw-meta-item i { color: var(--accent); }

    /* ── TOC sidebar + content layout ─────────────────────────────────── */
    .pw-layout {
      display: grid;
      grid-template-columns: 220px 1fr;
      gap: 48px;
      align-items: start;
      padding: 56px 0 80px;
    }
    @media (max-width: 860px) {
      .pw-layout { grid-template-columns: 1fr; }
      .pw-toc    { display: none; }
    }

    /* ── Table of contents ────────────────────────────────────────────── */
    .pw-toc {
      position: sticky;
      top: calc(var(--nav-height) + 20px);
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 20px 18px;
    }
    .pw-toc-title {
      font-size: 0.7rem;
      font-weight: 700;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      color: var(--text-muted);
      margin-bottom: 14px;
    }
    .pw-toc ul {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 2px;
    }
    .pw-toc a {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 0.8rem;
      color: var(--text-secondary);
      padding: 5px 8px;
      border-radius: var(--radius-sm);
      transition: background var(--transition), color var(--transition);
    }
    .pw-toc a:hover,
    .pw-toc a.toc-active {
      background: var(--accent-subtle);
      color: var(--accent);
    }
    .pw-toc a i { font-size: 0.7rem; opacity: 0.7; }

    /* ── Report sections ──────────────────────────────────────────────── */
    .pw-section {
      margin-bottom: 56px;
      scroll-margin-top: calc(var(--nav-height) + 24px);
    }
    .pw-section-header {
      display: flex;
      align-items: center;
      gap: 14px;
      margin-bottom: 20px;
      padding-bottom: 14px;
      border-bottom: 2px solid var(--border);
    }
    .pw-section-icon {
      width: 40px;
      height: 40px;
      border-radius: var(--radius-md);
      background: var(--accent-subtle);
      border: 1px solid var(--accent-border);
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--accent);
      font-size: 1rem;
      flex-shrink: 0;
    }
    .pw-section-num {
      font-size: 0.7rem;
      font-weight: 700;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      color: var(--text-muted);
      margin-bottom: 2px;
    }
    .pw-section-title {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--text-primary);
      line-height: 1.3;
    }
    .pw-body p {
      font-size: 0.97rem;
      color: var(--text-secondary);
      line-height: 1.8;
      margin-bottom: 14px;
    }
    .pw-body p:last-child { margin-bottom: 0; }

    /* ── Feature / challenge / improvement cards ──────────────────────── */
    .pw-cards {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 14px;
      margin-top: 20px;
    }
    .pw-card {
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px 18px;
    }
    .pw-card-icon {
      font-size: 1.1rem;
      margin-bottom: 10px;
    }
    .pw-card-title {
      font-size: 0.85rem;
      font-weight: 700;
      color: var(--text-primary);
      margin-bottom: 6px;
    }
    .pw-card-desc {
      font-size: 0.8rem;
      color: var(--text-muted);
      line-height: 1.6;
    }

    /* ── Architecture diagram ─────────────────────────────────────────── */
    .pw-arch {
      display: flex;
      align-items: stretch;
      gap: 0;
      margin-top: 24px;
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      overflow: hidden;
    }
    @media (max-width: 640px) {
      .pw-arch { flex-direction: column; }
      .pw-arch-arrow { transform: rotate(90deg); }
    }
    .pw-arch-layer {
      flex: 1;
      padding: 22px 18px;
      text-align: center;
      background: var(--bg-card);
    }
    .pw-arch-layer + .pw-arch-layer {
      border-left: 1px solid var(--border);
    }
    @media (max-width: 640px) {
      .pw-arch-layer + .pw-arch-layer { border-left: none; border-top: 1px solid var(--border); }
    }
    .pw-arch-icon {
      font-size: 1.5rem;
      margin-bottom: 10px;
    }
    .pw-arch-name {
      font-size: 0.9rem;
      font-weight: 700;
      color: var(--text-primary);
      margin-bottom: 6px;
    }
    .pw-arch-tech {
      font-size: 0.75rem;
      color: var(--accent);
      font-weight: 600;
      margin-bottom: 8px;
    }
    .pw-arch-desc {
      font-size: 0.78rem;
      color: var(--text-muted);
      line-height: 1.55;
    }
    .pw-arch-connector {
      display: flex;
      align-items: center;
      padding: 0 4px;
      background: var(--bg-card);
      color: var(--text-muted);
      font-size: 1rem;
      border-top: 1px solid var(--border);
      border-bottom: 1px solid var(--border);
    }
    @media (max-width: 640px) {
      .pw-arch-connector {
        justify-content: center;
        padding: 8px 0;
        border: none;
        border-left: 1px solid var(--border);
        border-right: 1px solid var(--border);
      }
    }
  </style>
</head>

<body>

<?php $nav_active = 'project'; include 'includes/navbar.php'; ?>


<!-- ═══════════════════════════════════════════════════════
     HERO
════════════════════════════════════════════════════════ -->
<header class="pw-hero" aria-labelledby="pwHeading">
  <div class="container">

    <div class="pw-hero-eyebrow">
      <div class="live-dot" aria-hidden="true"></div>
      <span class="badge">
        <i class="fa-solid fa-graduation-cap"></i> University ML Research Project
      </span>
    </div>

    <h1 class="pw-hero-title" id="pwHeading">
      Project Work, Methodology
    </h1>

    <p class="pw-hero-sub">
      A structured explanation of how CryptoPredictX works from data collection
      and preprocessing through to LSTM + XGBoost ensemble modelling,
      Gold & news feature integration, and system deployment.
    </p>

    <div class="pw-hero-meta">
      <span class="pw-meta-item"><i class="fa-solid fa-database"></i> MySQL + Binance API</span>
      <span class="pw-meta-item"><i class="fa-brands fa-python"></i> Python / TensorFlow</span>
      <span class="pw-meta-item"><i class="fa-solid fa-brain"></i> LSTM + XGBoost Ensemble</span>
      <span class="pw-meta-item"><i class="fa-solid fa-coins"></i> BTC / ETH + Gold</span>
      <span class="pw-meta-item"><i class="fa-solid fa-newspaper"></i> ForexFactory News</span>
    </div>

  </div>
</header>


<!-- ═══════════════════════════════════════════════════════
     MAIN CONTENT
════════════════════════════════════════════════════════ -->
<main>
  <div class="container">
    <div class="pw-layout">

      <!-- ── Table of contents ─────────────────────────────────────── -->
      <aside class="pw-toc" aria-label="Page contents">
        <div class="pw-toc-title">Contents</div>
        <ul>
          <li><a href="#s1"><i class="fa-solid fa-circle-dot"></i> Why We Made This</a></li>
          <li><a href="#s2"><i class="fa-solid fa-circle-dot"></i> Data Collection</a></li>
          <li><a href="#s3"><i class="fa-solid fa-circle-dot"></i> Preprocessing</a></li>
          <li><a href="#s4"><i class="fa-solid fa-circle-dot"></i> Feature Engineering</a></li>
          <li><a href="#s5"><i class="fa-solid fa-circle-dot"></i> Model, Algorithm</a></li>
          <li><a href="#s6"><i class="fa-solid fa-circle-dot"></i> Prediction Logic</a></li>
          <li><a href="#s7"><i class="fa-solid fa-circle-dot"></i> System Architecture</a></li>
          <li><a href="#s8"><i class="fa-solid fa-circle-dot"></i> Challenges</a></li>
          <li><a href="#s9"><i class="fa-solid fa-circle-dot"></i> Future Improvements</a></li>
        </ul>
      </aside>

      <!-- ── Sections ──────────────────────────────────────────────── -->
      <article>

        <!-- 1. Why we made this project -->
        <section class="pw-section reveal" id="s1">
          <div class="pw-section-header">
            <div class="pw-section-icon" aria-hidden="true">
              <i class="fa-solid fa-lightbulb"></i>
            </div>
            <div>
              <div class="pw-section-num">Section 01</div>
              <h2 class="pw-section-title">Why We Made This Project</h2>
            </div>
          </div>
          <div class="pw-body">
            <p>
              Cryptocurrency markets are notoriously difficult to predict. Prices can change
              dramatically within a single day, and unlike traditional stocks, they trade 24 hours
              a day with no central authority controlling them. This makes them an interesting
              subject for machine learning research.
            </p>
            <p>
              The goal of this project is not to build a trading system or claim we can reliably
              predict the market. The goal is to investigate whether a deep learning model, trained
              on historical price data, can learn patterns in past price movements and produce a
              reasonable forecast for the next day's closing price.
            </p>
            <p>
              We chose Bitcoin and Ethereum because they are the two most widely traded
              cryptocurrencies, and historical data for both is freely available. The project covers
              the full machine learning lifecycle, from data collection and preprocessing
              through to model training, evaluation, and deployment as a working web application.
            </p>
          </div>
        </section>

        <!-- 2. Data Collection -->
        <section class="pw-section reveal" id="s2">
          <div class="pw-section-header">
            <div class="pw-section-icon" aria-hidden="true">
              <i class="fa-solid fa-database"></i>
            </div>
            <div>
              <div class="pw-section-num">Section 02</div>
              <h2 class="pw-section-title">Data Collection</h2>
            </div>
          </div>
          <div class="pw-body">
            <p>
              All price data is collected from the Binance public API, which provides free access
              to historical daily candlestick data for trading pairs including BTCUSDT and ETHUSDT.
              A daily candle contains the open price, high, low, closing price, and volume for one
              calendar day in UTC time. We only use the daily closing price, as it represents the
              final agreed price for that day and is the standard benchmark used in financial analysis.
            </p>
            <p>
              Because running a live Binance API call every time the model needs data would be slow
              and unreliable, we store all historical data in a local MySQL database. Data is fetched
              from Binance once — or incrementally when new days become available — and the model
              always reads from the local database. This separation of concerns makes the system
              faster and more robust.
            </p>
            <p>
              One important rule we enforce is that today's candle is never stored. Since the
              current day's candle is still open and its closing price has not been finalised,
              including it would introduce inaccurate data. The script only stores rows where the
              date is strictly before today's UTC date.
            </p>
            <p>
              Beyond BTC and ETH, the system optionally collects <strong>Gold daily closing prices</strong>
              (PAXGUSDT / XAUTUSDT via Binance) as a cross-asset signal. Gold is stored in a
              separate <code>gold_prices</code> table and merged into the dataset at training time
              only when the Gold feature flag is enabled.
            </p>
            <p>
              A second, independent data source is the <strong>ForexFactory economic calendar</strong>.
              A weekly XML feed is downloaded by <code>update_forexfactory_data.py</code> and stored
              in the <code>forexfactory_events</code> table. This provides structured data about
              high-impact USD macro events — CPI, NFP, FOMC meetings, and rate decisions — which
              can meaningfully move crypto markets.
            </p>
          </div>
        </section>

        <!-- 3. Data Preprocessing -->
        <section class="pw-section reveal" id="s3">
          <div class="pw-section-header">
            <div class="pw-section-icon" aria-hidden="true">
              <i class="fa-solid fa-filter"></i>
            </div>
            <div>
              <div class="pw-section-num">Section 03</div>
              <h2 class="pw-section-title">Data Preprocessing</h2>
            </div>
          </div>
          <div class="pw-body">
            <p>
              Once data is loaded from the database, it goes through a series of cleaning and
              preparation steps before being fed into the model.
            </p>
            <p>
              <strong>Chronological sorting.</strong> All rows are sorted by date in ascending order.
              This is essential because LSTM models are sensitive to the order of data — the sequence
              must reflect the true chronological flow of time.
            </p>
            <p>
              <strong>Multi-source merging.</strong> The BTC and ETH tables are inner-joined on
              date so only days where both assets have a recorded close are kept. When Gold is
              enabled, a further inner join is applied against the <code>gold_prices</code> table.
              Using an inner join ensures the model never trains on a day that is missing data for
              any active source.
            </p>
            <p>
              <strong>News feature merging.</strong> ForexFactory USD event counts are merged via
              a <em>left</em> join so that days with no calendar events are not discarded.
              Any gaps (weekends, holidays) are filled with zero, meaning the model sees
              "no macro events" rather than a missing value.
            </p>
            <p>
              <strong>Dropping incomplete rows.</strong> After feature engineering, rows that still
              contain NaN values — primarily the first 29 days where a 30-day moving average cannot
              yet be computed — are dropped. Rather than imputing estimated values we remove those
              rows entirely to keep the dataset clean.
            </p>
            <p>
              <strong>Scaling.</strong> All feature values are scaled to the range 0–1 using a
              MinMaxScaler. Neural networks train significantly better when all inputs are on the
              same numerical scale. The scaler is fitted only on the training portion of the data
              and then applied to the test set — this prevents data leakage, where the model could
              inadvertently learn something about the future.
            </p>
          </div>
        </section>

        <!-- 4. Feature Engineering -->
        <section class="pw-section reveal" id="s4">
          <div class="pw-section-header">
            <div class="pw-section-icon" aria-hidden="true">
              <i class="fa-solid fa-wrench"></i>
            </div>
            <div>
              <div class="pw-section-num">Section 04</div>
              <h2 class="pw-section-title">Feature Engineering</h2>
            </div>
          </div>
          <div class="pw-body">
            <p>
              Raw closing prices alone do not give the model enough context to detect patterns.
              We engineer additional features from each active data source. The exact feature count
              depends on which optional sources are enabled at run time.
            </p>
          </div>
          <div class="pw-cards">
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--btc)">
                <i class="fa-solid fa-arrow-trend-up"></i>
              </div>
              <div class="pw-card-title">Daily Returns</div>
              <div class="pw-card-desc">
                Percentage change in price day-over-day. Gives the model a
                momentum signal, whether the market has been rising or falling.
                Computed for BTC, ETH, and Gold when enabled.
              </div>
            </div>
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--eth)">
                <i class="fa-solid fa-chart-line"></i>
              </div>
              <div class="pw-card-title">Moving Averages</div>
              <div class="pw-card-desc">
                7, 14, and 30-day rolling averages per asset. Smooths short-term
                noise and reveals the medium and longer-term trend direction.
              </div>
            </div>
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--warning)">
                <i class="fa-solid fa-wave-square"></i>
              </div>
              <div class="pw-card-title">Rolling Volatility</div>
              <div class="pw-card-desc">
                Standard deviation of 7-day returns per asset. High volatility
                periods often behave differently and this signal helps the model adapt.
              </div>
            </div>
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--accent)">
                <i class="fa-solid fa-scale-balanced"></i>
              </div>
              <div class="pw-card-title">BTC / ETH Ratio</div>
              <div class="pw-card-desc">
                The relative price relationship between both assets. Captures
                unusual divergences that can be informative for either prediction.
              </div>
            </div>
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--warning)">
                <i class="fa-solid fa-coins"></i>
              </div>
              <div class="pw-card-title">Gold Features <span style="font-size:0.72rem;color:var(--success);font-weight:700;">&check; Optional</span></div>
              <div class="pw-card-desc">
                When Gold is enabled, six additional features are added: close price,
                daily return, 7-day volatility, and 7/14/30-day moving averages for Gold.
                Acts as a cross-asset risk-sentiment signal.
              </div>
            </div>
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--accent)">
                <i class="fa-solid fa-newspaper"></i>
              </div>
              <div class="pw-card-title">News / Economic Events <span style="font-size:0.72rem;color:var(--success);font-weight:700;">&check; Optional</span></div>
              <div class="pw-card-desc">
                Eight daily count and flag features from the ForexFactory USD calendar:
                total events, high/medium/low impact counts, and binary flags for
                CPI, NFP, FOMC, and rate-decision days.
              </div>
            </div>
          </div>
          <div class="pw-body" style="margin-top:16px;">
            <p>
              The base configuration uses <strong>13 features</strong> (BTC + ETH price, returns,
              volatility, moving averages, and BTC/ETH ratio). Enabling Gold adds 6 more features
              (19 total); enabling News adds a further 8 (up to 27). The model architecture adjusts
              automatically to the active feature count at training time.
            </p>
          </div>
        </section>

        <!-- 5. Model & Algorithm -->
        <section class="pw-section reveal" id="s5">
          <div class="pw-section-header">
            <div class="pw-section-icon" aria-hidden="true">
              <i class="fa-solid fa-brain"></i>
            </div>
            <div>
              <div class="pw-section-num">Section 05</div>
              <h2 class="pw-section-title">Model, Algorithm</h2>
            </div>
          </div>
          <div class="pw-body">
            <p>
              The system uses a <strong>dual-model ensemble</strong>: a Long Short-Term Memory
              (LSTM) neural network and an XGBoost gradient-boosted tree. Both models are trained
              independently on the same data and their predictions are combined in a weighted
              ensemble (70% LSTM + 30% XGBoost) to produce the final forecast.
            </p>
            <p>
              <strong>LSTM.</strong> LSTMs are a type of recurrent neural network designed for
              sequential data where the order of observations matters. The LSTM maintains a form of
              memory across time steps — it can carry information forward and selectively forget
              what is no longer relevant. This makes it well-suited to financial time-series data.
              Our architecture uses two LSTM layers (64 units, then 32), each followed by Dropout
              (0.2) to reduce overfitting, and a final Dense layer that outputs a single price value.
              Training uses the Adam optimiser with MSE loss and early stopping on validation loss.
            </p>
            <p>
              <strong>XGBoost.</strong> XGBoost is a gradient-boosted decision tree algorithm.
              It does not process sequences directly, so the 30-day lookback window is flattened
              into a single vector of features before being passed to XGBoost. It excels at
              capturing non-linear feature interactions that the LSTM may not weight as strongly,
              making it a complementary model in the ensemble.
            </p>
            <p>
              The ensemble weighting (70/30) was chosen because the LSTM's sequential awareness
              is the primary source of predictive signal, while XGBoost acts as a stabilising
              corrective component. Final metrics (RMSE, R², Confidence) reported on the
              prediction page are the ensemble-weighted averages of both models.
            </p>
          </div>
          <!-- LSTM Architecture diagram -->
          <div class="pw-arch" aria-label="LSTM architecture layers" style="margin-bottom:12px;">
            <div class="pw-arch-layer">
              <div class="pw-arch-icon" style="color:var(--accent)">
                <i class="fa-solid fa-table-cells"></i>
              </div>
              <div class="pw-arch-name">Input</div>
              <div class="pw-arch-tech">30 days &times; N features</div>
              <div class="pw-arch-desc">Rolling 30-day window of scaled feature values</div>
            </div>
            <div class="pw-arch-connector" aria-hidden="true">
              <i class="fa-solid fa-arrow-right"></i>
            </div>
            <div class="pw-arch-layer">
              <div class="pw-arch-icon" style="color:var(--btc)">
                <i class="fa-solid fa-memory"></i>
              </div>
              <div class="pw-arch-name">LSTM (64)</div>
              <div class="pw-arch-tech">+ Dropout 0.2</div>
              <div class="pw-arch-desc">Learns sequential patterns and short-term dependencies</div>
            </div>
            <div class="pw-arch-connector" aria-hidden="true">
              <i class="fa-solid fa-arrow-right"></i>
            </div>
            <div class="pw-arch-layer">
              <div class="pw-arch-icon" style="color:var(--eth)">
                <i class="fa-solid fa-memory"></i>
              </div>
              <div class="pw-arch-name">LSTM (32)</div>
              <div class="pw-arch-tech">+ Dropout 0.2</div>
              <div class="pw-arch-desc">Compresses the representation, reduces overfitting</div>
            </div>
            <div class="pw-arch-connector" aria-hidden="true">
              <i class="fa-solid fa-arrow-right"></i>
            </div>
            <div class="pw-arch-layer">
              <div class="pw-arch-icon" style="color:var(--success)">
                <i class="fa-solid fa-bullseye"></i>
              </div>
              <div class="pw-arch-name">Dense (1)</div>
              <div class="pw-arch-tech">LSTM output</div>
              <div class="pw-arch-desc">Single value: LSTM predicted close price (USD)</div>
            </div>
          </div>
          <!-- Ensemble diagram -->
          <div class="pw-arch" aria-label="Ensemble architecture">
            <div class="pw-arch-layer">
              <div class="pw-arch-icon" style="color:var(--btc)">
                <i class="fa-solid fa-memory"></i>
              </div>
              <div class="pw-arch-name">LSTM prediction</div>
              <div class="pw-arch-tech">Weight: 70%</div>
              <div class="pw-arch-desc">Sequence-aware deep learning forecast</div>
            </div>
            <div class="pw-arch-connector" aria-hidden="true">
              <i class="fa-solid fa-plus"></i>
            </div>
            <div class="pw-arch-layer">
              <div class="pw-arch-icon" style="color:var(--warning)">
                <i class="fa-solid fa-tree"></i>
              </div>
              <div class="pw-arch-name">XGBoost prediction</div>
              <div class="pw-arch-tech">Weight: 30%</div>
              <div class="pw-arch-desc">Gradient-boosted tree on flattened window</div>
            </div>
            <div class="pw-arch-connector" aria-hidden="true">
              <i class="fa-solid fa-equals"></i>
            </div>
            <div class="pw-arch-layer">
              <div class="pw-arch-icon" style="color:var(--success)">
                <i class="fa-solid fa-bullseye"></i>
              </div>
              <div class="pw-arch-name">Ensemble output</div>
              <div class="pw-arch-tech">Final prediction (USD)</div>
              <div class="pw-arch-desc">0.7 &times; LSTM + 0.3 &times; XGBoost</div>
            </div>
          </div>
        </section>

        <!-- 6. Prediction Logic -->
        <section class="pw-section reveal" id="s6">
          <div class="pw-section-header">
            <div class="pw-section-icon" aria-hidden="true">
              <i class="fa-solid fa-chart-mixed"></i>
            </div>
            <div>
              <div class="pw-section-num">Section 06</div>
              <h2 class="pw-section-title">Prediction Logic</h2>
            </div>
          </div>
          <div class="pw-body">
            <p>
              Neither model receives the entire dataset as a single input. Both are given a rolling
              window of the last 30 days of feature data and asked to predict the closing price for
              day 31 — the next day. This approach means both models learn to answer one consistent
              question: given the last 30 days of market behaviour, what is the most likely closing
              price tomorrow?
            </p>
            <p>
              When the system runs a live prediction, it takes the most recent 30 rows from the
              database (all fully closed candles), scales them using the same scaler fitted during
              training, and passes the sequence to the LSTM. For XGBoost, the same scaled window
              is flattened into a single 1D feature vector before prediction. Both outputs are
              inverse-transformed back to USD and then combined: <strong>0.7 &times; LSTM
              + 0.3 &times; XGBoost</strong>.
            </p>
            <p>
              Because today's candle is always excluded, the "most recent" data point is always
              yesterday's confirmed closing price. The prediction produced is therefore for
              tomorrow's closing price, based on the 30 closed days ending yesterday.
            </p>
          </div>
        </section>

        <!-- 7. System Architecture -->
        <section class="pw-section reveal" id="s7">
          <div class="pw-section-header">
            <div class="pw-section-icon" aria-hidden="true">
              <i class="fa-solid fa-sitemap"></i>
            </div>
            <div>
              <div class="pw-section-num">Section 07</div>
              <h2 class="pw-section-title">System Architecture</h2>
            </div>
          </div>
          <div class="pw-body">
            <p>
              The system is organised into four layers. Two independent updater scripts feed the
              database; the prediction model reads from it; PHP bridges the model to the browser.
            </p>
          </div>
          <div class="pw-arch" aria-label="System architecture layers">
            <div class="pw-arch-layer">
              <div class="pw-arch-icon" style="color:var(--warning)">
                <i class="fa-solid fa-database"></i>
              </div>
              <div class="pw-arch-name">MySQL</div>
              <div class="pw-arch-tech">Data layer</div>
              <div class="pw-arch-desc">
                Stores BTC, ETH & Gold prices (<code>update_market_data.py</code>)
                and ForexFactory USD events (<code>update_forexfactory_data.py</code>).
              </div>
            </div>
            <div class="pw-arch-connector" aria-hidden="true">
              <i class="fa-solid fa-arrow-right"></i>
            </div>
            <div class="pw-arch-layer">
              <div class="pw-arch-icon" style="color:var(--eth)">
                <i class="fa-brands fa-python"></i>
              </div>
              <div class="pw-arch-name">Python</div>
              <div class="pw-arch-tech">ML backend</div>
              <div class="pw-arch-desc">
                Reads DB, builds features, trains LSTM + XGBoost ensemble,
                outputs predictions as a JSON string to stdout.
              </div>
            </div>
            <div class="pw-arch-connector" aria-hidden="true">
              <i class="fa-solid fa-arrow-right"></i>
            </div>
            <div class="pw-arch-layer">
              <div class="pw-arch-icon" style="color:var(--accent)">
                <i class="fa-solid fa-code"></i>
              </div>
              <div class="pw-arch-name">PHP</div>
              <div class="pw-arch-tech">API bridge</div>
              <div class="pw-arch-desc">
                Launches Python via <code>exec()</code>, captures JSON output,
                injects tomorrow's events, and forwards the payload to the browser.
              </div>
            </div>
            <div class="pw-arch-connector" aria-hidden="true">
              <i class="fa-solid fa-arrow-right"></i>
            </div>
            <div class="pw-arch-layer">
              <div class="pw-arch-icon" style="color:var(--success)">
                <i class="fa-solid fa-display"></i>
              </div>
              <div class="pw-arch-name">Browser</div>
              <div class="pw-arch-tech">Frontend (JS + CSS)</div>
              <div class="pw-arch-desc">
                Parses JSON response and renders predictions,
                charts, and metrics on the page.
              </div>
            </div>
          </div>
          <div class="pw-body" style="margin-top:20px;">
            <p>
              This design keeps concerns cleanly separated. PHP performs no ML calculations; it only
              orchestrates Python and relays results. The two updater scripts run on independent
              schedules (via Windows Task Scheduler) so the database is always fresh before a
              prediction is requested.
            </p>
          </div>
        </section>

        <!-- 8. Challenges -->
        <section class="pw-section reveal" id="s8">
          <div class="pw-section-header">
            <div class="pw-section-icon" aria-hidden="true">
              <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
              <div class="pw-section-num">Section 08</div>
              <h2 class="pw-section-title">Challenges</h2>
            </div>
          </div>
          <div class="pw-body">
            <p>Several practical challenges came up during development.</p>
          </div>
          <div class="pw-cards">
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--danger)">
                <i class="fa-solid fa-clock"></i>
              </div>
              <div class="pw-card-title">Time-Series Correctness</div>
              <div class="pw-card-desc">
                Binance returns the current day's open candle alongside historical data.
                Storing it would silently corrupt results. Strict UTC date filtering was required.
              </div>
            </div>
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--warning)">
                <i class="fa-solid fa-shuffle"></i>
              </div>
              <div class="pw-card-title">Prediction Variance</div>
              <div class="pw-card-desc">
                Retraining on every run introduces slight variation due to random weight
                initialisation. This is expected behaviour, not a bug.
              </div>
            </div>
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--accent)">
                <i class="fa-solid fa-plug"></i>
              </div>
              <div class="pw-card-title">PHP–Python Integration</div>
              <div class="pw-card-desc">
                Launching Python as a subprocess from PHP required handling timeouts,
                stderr capture, and consistent JSON error responses.
              </div>
            </div>
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--eth)">
                <i class="fa-solid fa-vial-virus"></i>
              </div>
              <div class="pw-card-title">Data Leakage</div>
              <div class="pw-card-desc">
                The MinMaxScaler must only be fitted on training data, never on the
                full dataset including the test set. Chronological splitting is essential.
              </div>
            </div>
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--text-muted)">
                <i class="fa-solid fa-oil-can"></i>
              </div>
              <div class="pw-card-title">No Free API for Oil & DXY</div>
              <div class="pw-card-desc">
                Crude oil prices and the US Dollar Index (DXY) were identified as useful
                macro signals, but no free API provides daily data at the same granularity
                as Binance. Both remain viable additions if a suitable data source is found.
              </div>
            </div>
          </div>
        </section>

        <!-- 9. Future Improvements -->
        <section class="pw-section reveal" id="s9">
          <div class="pw-section-header">
            <div class="pw-section-icon" aria-hidden="true">
              <i class="fa-solid fa-rocket"></i>
            </div>
            <div>
              <div class="pw-section-num">Section 09</div>
              <h2 class="pw-section-title">Future Improvements</h2>
            </div>
          </div>
          <div class="pw-body">
            <p>
              Several improvements originally planned as future work have since been implemented.
              The following features are now active in the current version of the system.
            </p>
          </div>
          <div class="pw-cards">
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--warning)">
                <i class="fa-solid fa-coins"></i>
              </div>
              <div class="pw-card-title">Gold Market Data <span style="font-size:0.72rem;color:var(--success);font-weight:700;">&check; Added</span></div>
              <div class="pw-card-desc">
                Gold daily close (PAXGUSDT / XAUTUSDT via Binance) is now an optional feature.
                It adds a cross-asset correlation signal reflecting global risk sentiment.
              </div>
            </div>
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--accent)">
                <i class="fa-solid fa-newspaper"></i>
              </div>
              <div class="pw-card-title">News & Economic Events <span style="font-size:0.72rem;color:var(--success);font-weight:700;">&check; Added</span></div>
              <div class="pw-card-desc">
                ForexFactory USD economic calendar events (CPI, NFP, FOMC, rate decisions)
                are fetched weekly and aggregated into daily impact features for the model.
              </div>
            </div>
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--btc)">
                <i class="fa-solid fa-tree"></i>
              </div>
              <div class="pw-card-title">XGBoost Ensemble <span style="font-size:0.72rem;color:var(--success);font-weight:700;">&check; Added</span></div>
              <div class="pw-card-desc">
                A gradient-boosted tree (XGBoost) model now trains alongside the LSTM.
                The final prediction is a weighted ensemble: 70% LSTM + 30% XGBoost,
                improving robustness over a single model.
              </div>
            </div>
            <div class="pw-card">
              <div class="pw-card-icon" style="color:var(--eth)">
                <i class="fa-solid fa-flask"></i>
              </div>
              <div class="pw-card-title">Oil & DXY <span style="font-size:0.72rem;color:var(--text-muted);font-weight:700;">Future</span></div>
              <div class="pw-card-desc">
                Crude oil prices and the US Dollar Index (DXY) remain candidates for future
                feature additions. No free, reliable API currently matches the daily granularity
                of the Binance data already in use.
              </div>
            </div>
          </div>
        </section>

      </article>
      <!-- /.article -->

    </div><!-- /.pw-layout -->
  </div><!-- /.container -->
</main>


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
      <i class="fa-solid fa-users"></i> Researchers: Alkiviades Ellinides & Antreas Christodoulou
    </div>

  </div><!-- /.container -->
</footer>

<script src="script.js"></script>

</body>
</html>
