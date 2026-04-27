<?php
/**
 * CryptoPredictX – ForexFactory Economic Calendar News
 *
 * Displays this week's macro-economic events stored in the
 * forexfactory_events MySQL table.  All output is escaped with
 * htmlspecialchars(); all DB queries use PDO prepared statements.
 */

$page_title       = "CryptoPredictX – Economic Calendar News";
$page_description = "This week's ForexFactory macro-economic calendar events — filtered by currency and impact level.";
$current_year     = date('Y');

/* ── Database connection ───────────────────────────────────── */
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'cryptopredict';

$db_error = null;
$pdo      = null;

try {
    $dsn = "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    $db_error = "Database connection failed. Please check your MySQL server.";
}

/* ── Current-week date range (Mon → Sun) ──────────────────── */
$today     = new DateTime();
$monday    = (clone $today)->modify('monday this week')->format('Y-m-d');
$sunday    = (clone $today)->modify('sunday this week')->format('Y-m-d');
$today_str = $today->format('Y-m-d');
$tomorrow  = (clone $today)->modify('+1 day')->format('Y-m-d');

/* ── Query helper ─────────────────────────────────────────── */
function fetch_events(PDO $pdo, string $date_from, string $date_to): array {
    $sql = "SELECT id, event_date, event_time, currency, impact,
                   event_name, actual_value, forecast_value,
                   previous_value, created_at
            FROM forexfactory_events
            WHERE event_date BETWEEN :date_from AND :date_to
            ORDER BY event_date ASC, event_time ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':date_from' => $date_from, ':date_to' => $date_to]);
    return $stmt->fetchAll();
}

/* ── Stats query ──────────────────────────────────────────── */
function fetch_stats(PDO $pdo, string $date_from, string $date_to): array {
    $sql = "SELECT
                COUNT(*) AS total_events,
                SUM(LOWER(impact) = 'high')    AS high_impact,
                SUM(LOWER(currency) = 'usd')   AS usd_events,
                MAX(created_at)                AS last_updated
            FROM forexfactory_events
            WHERE event_date BETWEEN :date_from AND :date_to";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':date_from' => $date_from, ':date_to' => $date_to]);
    return $stmt->fetch() ?: ['total_events' => 0, 'high_impact' => 0, 'usd_events' => 0, 'last_updated' => null];
}

/* ── Fetch data ───────────────────────────────────────────── */
$events = [];
$stats  = ['total_events' => 0, 'high_impact' => 0, 'usd_events' => 0, 'last_updated' => null];

if ($pdo && !$db_error) {
    try {
        $events = fetch_events($pdo, $monday, $sunday);
        $stats  = fetch_stats($pdo, $monday, $sunday);
    } catch (PDOException $e) {
        $db_error = "Failed to load calendar data.";
    }
}

/* ── Group events by date ─────────────────────────────────── */
$grouped = [];
foreach ($events as $ev) {
    $grouped[$ev['event_date']][] = $ev;
}

/* ── Impact badge helper ──────────────────────────────────── */
function impact_badge(string $impact): string {
    $map = [
        'high'    => ['cls' => 'impact-high',    'label' => 'High'],
        'medium'  => ['cls' => 'impact-medium',  'label' => 'Medium'],
        'low'     => ['cls' => 'impact-low',      'label' => 'Low'],
        'holiday' => ['cls' => 'impact-holiday',  'label' => 'Holiday'],
    ];
    $key  = strtolower(trim($impact));
    $info = $map[$key] ?? ['cls' => 'impact-holiday', 'label' => htmlspecialchars($impact, ENT_QUOTES, 'UTF-8')];
    return '<span class="impact-badge ' . $info['cls'] . '">' . $info['label'] . '</span>';
}

/* ── Last updated formatting ──────────────────────────────── */
$last_updated_str = '—';
if (!empty($stats['last_updated'])) {
    try {
        $lu = new DateTime($stats['last_updated']);
        $last_updated_str = $lu->format('d M Y, H:i');
    } catch (Exception $e) { /* keep default */ }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="<?= htmlspecialchars($page_description, ENT_QUOTES, 'UTF-8') ?>" />
  <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>

  <!-- Anti-flash: apply saved theme before first paint -->
  <script>(function(){if(localStorage.getItem('cryptopredict_theme')==='dark'){document.documentElement.classList.add('dark-mode');}}());</script>

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

  <!-- Shared Stylesheet -->
  <link rel="stylesheet" href="style.css" />
</head>

<body>

<?php $nav_active = 'calendar'; include 'includes/navbar.php'; ?>


<!-- ═══════════════════════════════════════════════════════
     PAGE HERO
════════════════════════════════════════════════════════ -->
<header class="cal-hero" aria-labelledby="calHeading">
  <div class="container">
    <div class="cal-hero-inner">

      <div class="hero-eyebrow" style="justify-content:center;margin-bottom:16px;">
        <div class="live-dot" aria-hidden="true"></div>
        <span class="badge">
          <i class="fa-solid fa-calendar-week"></i> ForexFactory Economic Calendar
        </span>
      </div>

      <h1 class="cal-hero-title" id="calHeading">
        Calendar <span class="highlight">News</span>
      </h1>

      <p class="cal-hero-sub">
        This week's macro-economic events sourced from ForexFactory.
        Filter by currency or impact level to focus on what matters for your prediction.
      </p>

      <div class="cal-week-range">
        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
        Week of <?= htmlspecialchars(date('d M', strtotime($monday)), ENT_QUOTES, 'UTF-8') ?>
        – <?= htmlspecialchars(date('d M Y', strtotime($sunday)), ENT_QUOTES, 'UTF-8') ?>
      </div>

    </div>
  </div>
</header>


<!-- ═══════════════════════════════════════════════════════
     MAIN
════════════════════════════════════════════════════════ -->
<main class="cal-main" id="cal-main">
  <div class="container">

<?php if ($db_error): ?>
    <!-- DB Error Banner -->
    <div class="cal-error-banner" role="alert">
      <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
      <?= htmlspecialchars($db_error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>


    <!-- ── STATS ROW ──────────────────────────────────────────── -->
    <div class="cal-stats-row reveal" id="calStatsRow" aria-label="Weekly event statistics">

      <div class="cal-stat-card">
        <div class="cal-stat-icon cal-stat-icon--total">
          <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
        </div>
        <div class="cal-stat-body">
          <span class="cal-stat-value" id="statTotal"><?= (int)$stats['total_events'] ?></span>
          <span class="cal-stat-label">Total Events</span>
        </div>
      </div>

      <div class="cal-stat-card">
        <div class="cal-stat-icon cal-stat-icon--high">
          <i class="fa-solid fa-fire" aria-hidden="true"></i>
        </div>
        <div class="cal-stat-body">
          <span class="cal-stat-value cal-stat-value--danger" id="statHigh"><?= (int)$stats['high_impact'] ?></span>
          <span class="cal-stat-label">High Impact</span>
        </div>
      </div>

      <div class="cal-stat-card">
        <div class="cal-stat-icon cal-stat-icon--usd">
          <i class="fa-solid fa-dollar-sign" aria-hidden="true"></i>
        </div>
        <div class="cal-stat-body">
          <span class="cal-stat-value cal-stat-value--accent" id="statUsd"><?= (int)$stats['usd_events'] ?></span>
          <span class="cal-stat-label">USD Events</span>
        </div>
      </div>

      <div class="cal-stat-card">
        <div class="cal-stat-icon cal-stat-icon--update">
          <i class="fa-solid fa-rotate" aria-hidden="true"></i>
        </div>
        <div class="cal-stat-body">
          <span class="cal-stat-value cal-stat-value--sm"><?= htmlspecialchars($last_updated_str, ENT_QUOTES, 'UTF-8') ?></span>
          <span class="cal-stat-label">Last Updated</span>
        </div>
      </div>

    </div><!-- /.cal-stats-row -->


    <!-- ── FILTER BAR ─────────────────────────────────────────── -->
    <div class="cal-filter-bar reveal" id="calFilterBar" role="search" aria-label="Filter events">

      <!-- Search -->
      <div class="cal-filter-group cal-filter-group--search">
        <label class="cal-filter-label" for="searchInput">
          <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Search
        </label>
        <div class="cal-search-wrap">
          <i class="fa-solid fa-magnifying-glass cal-search-icon" aria-hidden="true"></i>
          <input type="search" id="searchInput" class="cal-input"
                 placeholder="Event name or currency…" autocomplete="off"
                 aria-label="Search by event name or currency" />
        </div>
      </div>

      <!-- Currency -->
      <div class="cal-filter-group">
        <label class="cal-filter-label" for="currencyFilter">
          <i class="fa-solid fa-coins" aria-hidden="true"></i> Currency
        </label>
        <select id="currencyFilter" class="cal-select" aria-label="Filter by currency">
          <option value="">All</option>
          <option value="USD">USD</option>
          <option value="EUR">EUR</option>
          <option value="GBP">GBP</option>
          <option value="JPY">JPY</option>
          <option value="CAD">CAD</option>
          <option value="AUD">AUD</option>
          <option value="NZD">NZD</option>
          <option value="CHF">CHF</option>
          <option value="CNY">CNY</option>
        </select>
      </div>

      <!-- Impact -->
      <div class="cal-filter-group">
        <label class="cal-filter-label" for="impactFilter">
          <i class="fa-solid fa-bolt" aria-hidden="true"></i> Impact
        </label>
        <select id="impactFilter" class="cal-select" aria-label="Filter by impact">
          <option value="">All</option>
          <option value="high">High</option>
          <option value="medium">Medium</option>
          <option value="low">Low</option>
          <option value="holiday">Holiday</option>
        </select>
      </div>

      <!-- Date range -->
      <div class="cal-filter-group">
        <label class="cal-filter-label" for="dateFilter">
          <i class="fa-regular fa-calendar" aria-hidden="true"></i> Period
        </label>
        <select id="dateFilter" class="cal-select" aria-label="Filter by date period">
          <option value="week">This Week</option>
          <option value="today">Today</option>
          <option value="tomorrow">Tomorrow</option>
          <option value="custom">Custom Date</option>
        </select>
      </div>

      <!-- Custom date (hidden until "custom" is selected) -->
      <div class="cal-filter-group cal-filter-group--custom" id="customDateGroup" style="display:none;">
        <label class="cal-filter-label" for="customDateInput">
          <i class="fa-regular fa-calendar-days" aria-hidden="true"></i> Date
        </label>
        <input type="date" id="customDateInput" class="cal-input cal-input--date"
               aria-label="Pick a custom date" />
      </div>

      <!-- Timezone -->
      <div class="cal-filter-group">
        <label class="cal-filter-label" for="timezoneSelect">
          <i class="fa-solid fa-clock" aria-hidden="true"></i> Timezone
        </label>
        <select id="timezoneSelect" class="cal-select" aria-label="Select display timezone">
          <option value="UTC">UTC</option>
          <option value="Europe/Athens">Europe/Athens</option>
          <option value="Europe/London">Europe/London</option>
          <option value="America/New_York">America/New_York</option>
          <option value="Asia/Tokyo">Asia/Tokyo</option>
        </select>
      </div>

      <!-- Clear -->
      <div class="cal-filter-group cal-filter-group--clear">
        <button type="button" id="clearFilters" class="cal-btn-clear" title="Clear all filters">
          <i class="fa-solid fa-xmark" aria-hidden="true"></i> Clear
        </button>
      </div>

    </div><!-- /.cal-filter-bar -->


    <!-- Visible event counter -->
    <div class="cal-results-meta" id="calResultsMeta" aria-live="polite">
      Showing <strong id="visibleCount"><?= count($events) ?></strong>
      of <strong><?= count($events) ?></strong> events
    </div>


    <!-- ── EVENT GROUPS ───────────────────────────────────────── -->
    <div id="calEventGroups">

<?php if (empty($events) && !$db_error): ?>
      <div class="cal-empty-state" id="noDataState">
        <i class="fa-regular fa-calendar-xmark" aria-hidden="true"></i>
        <p>No events found for this week.</p>
        <small>Run <code>py -3 python/update_forexfactory_data.py</code> to fetch data.</small>
      </div>
<?php else: ?>

      <?php foreach ($grouped as $date => $day_events): ?>
        <?php
            $dt        = new DateTime($date);
            $label     = $dt->format('l, d F Y');
            $is_today  = ($date === $today_str);
            $is_tmrw   = ($date === $tomorrow);
        ?>
        <section class="cal-day-group reveal"
                 data-date="<?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>"
                 aria-label="Events for <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>">

          <div class="cal-day-header">
            <h2 class="cal-day-title">
              <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
              <?php if ($is_today): ?>
                <span class="cal-day-chip cal-day-chip--today">Today</span>
              <?php elseif ($is_tmrw): ?>
                <span class="cal-day-chip cal-day-chip--tomorrow">Tomorrow</span>
              <?php endif; ?>
            </h2>
            <span class="cal-day-count" data-day-count>
              <?= count($day_events) ?> event<?= count($day_events) !== 1 ? 's' : '' ?>
            </span>
          </div>

          <div class="cal-table-wrap">
            <table class="cal-table" aria-label="Events on <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>">
              <thead>
                <tr>
                  <th scope="col">Time</th>
                  <th scope="col">Currency</th>
                  <th scope="col">Impact</th>
                  <th scope="col">Event</th>
                  <th scope="col">Actual</th>
                  <th scope="col">Forecast</th>
                  <th scope="col">Previous</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($day_events as $ev): ?>
                  <?php
                      $currency = strtoupper(trim((string)$ev['currency']));
                      $impact   = strtolower(trim((string)$ev['impact']));
                  ?>
                  <tr class="cal-row"
                      data-currency="<?= htmlspecialchars($currency, ENT_QUOTES, 'UTF-8') ?>"
                      data-impact="<?= htmlspecialchars($impact, ENT_QUOTES, 'UTF-8') ?>"
                      data-date="<?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>"
                      data-name="<?= htmlspecialchars(strtolower((string)$ev['event_name']), ENT_QUOTES, 'UTF-8') ?>">

                    <?php
                        $raw_time  = (string)($ev['event_time'] ?? '');
                        $disp_time = $raw_time !== '' ? htmlspecialchars($raw_time, ENT_QUOTES, 'UTF-8') : '—';
                        // Normalise stored time to HH:MM for JS (strip am/pm if present)
                        $norm_time = '';
                        if ($raw_time !== '' && stripos($raw_time, 'all day') === false) {
                            $t = DateTime::createFromFormat('g:ia', strtolower($raw_time))
                              ?: DateTime::createFromFormat('H:i',  $raw_time)
                              ?: DateTime::createFromFormat('g:i a', strtolower($raw_time));
                            if ($t) { $norm_time = $t->format('H:i'); }
                        }
                    ?>
                    <td class="cal-td cal-td--time"
                        data-event-date="<?= htmlspecialchars($date,      ENT_QUOTES, 'UTF-8') ?>"
                        data-event-time="<?= htmlspecialchars($norm_time, ENT_QUOTES, 'UTF-8') ?>">
                      <span class="cal-tz-time"><?= $disp_time ?></span>
                    </td>

                    <td class="cal-td">
                      <span class="cal-currency-badge"><?= htmlspecialchars($currency ?: '—', ENT_QUOTES, 'UTF-8') ?></span>
                    </td>

                    <td class="cal-td">
                      <?= impact_badge((string)($ev['impact'] ?? 'low')) ?>
                    </td>

                    <td class="cal-td cal-td--event">
                      <?= htmlspecialchars((string)$ev['event_name'], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td class="cal-td cal-td--value cal-td--actual">
                      <?= htmlspecialchars((string)($ev['actual_value'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td class="cal-td cal-td--value">
                      <?= htmlspecialchars((string)($ev['forecast_value'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td class="cal-td cal-td--value">
                      <?= htmlspecialchars((string)($ev['previous_value'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                    </td>

                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div><!-- /.cal-table-wrap -->

        </section><!-- /.cal-day-group -->
      <?php endforeach; ?>

<?php endif; ?>

    </div><!-- /#calEventGroups -->


    <!-- No results state (shown by JS when filters hide everything) -->
    <div class="cal-empty-state" id="noResultsState" style="display:none;" aria-live="polite">
      <i class="fa-solid fa-filter-circle-xmark" aria-hidden="true"></i>
      <p>No events match your filters.</p>
      <button type="button" class="cal-btn-clear" id="clearFiltersEmpty">
        <i class="fa-solid fa-xmark"></i> Clear Filters
      </button>
    </div>


    <!-- ── BACK BUTTON ────────────────────────────────────────── -->
    <div class="cal-back-row">
      <a href="predict.php" class="cal-btn-back">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Prediction Page
      </a>
    </div>

  </div><!-- /.container -->
</main>


<!-- ═══════════════════════════════════════════════════════
     FOOTER (minimal)
════════════════════════════════════════════════════════ -->
<footer class="cal-footer">
  <div class="container">
    <p>&copy; <?= $current_year ?> CryptoPredictX &mdash; Economic Calendar Data by
      <a href="https://www.forexfactory.com" target="_blank" rel="noopener noreferrer">ForexFactory</a>
    </p>
  </div>
</footer>


<!-- ═══════════════════════════════════════════════════════
     INLINE DATA  (PHP → JS)
     Embed per-row date info so JS can do date filtering
     without page reload.
════════════════════════════════════════════════════════ -->
<script>
  /* Dates injected from PHP for JS date-range filtering */
  const CAL_DATES = {
    today:    <?= json_encode($today_str) ?>,
    tomorrow: <?= json_encode($tomorrow) ?>,
    monday:   <?= json_encode($monday) ?>,
    sunday:   <?= json_encode($sunday) ?>
  };
</script>


<!-- ═══════════════════════════════════════════════════════
     CALENDAR NEWS  — JAVASCRIPT
════════════════════════════════════════════════════════ -->
<script>
(function () {
  'use strict';

  /* ── Element refs ─────────────────────────────────────── */
  const searchInput      = document.getElementById('searchInput');
  const currencyFilter   = document.getElementById('currencyFilter');
  const impactFilter     = document.getElementById('impactFilter');
  const dateFilter       = document.getElementById('dateFilter');
  const customDateGroup  = document.getElementById('customDateGroup');
  const customDateInput  = document.getElementById('customDateInput');
  const timezoneSelect   = document.getElementById('timezoneSelect');
  const clearBtn         = document.getElementById('clearFilters');
  const clearBtnEmpty    = document.getElementById('clearFiltersEmpty');
  const visibleCount     = document.getElementById('visibleCount');
  const noResultsState   = document.getElementById('noResultsState');
  const eventGroups      = document.querySelectorAll('.cal-day-group');
  const allRows          = document.querySelectorAll('.cal-row');

  /* ── Timezone conversion ──────────────────────────────── */
  const TZ_STORAGE_KEY = 'cp_timezone';

  /**
   * Convert a UTC date+time string to a display string in the
   * selected timezone.  Returns null if the time cannot be parsed
   * (e.g. 'All Day' or empty), so the caller can leave the cell
   * unchanged.
   *
   * @param {string} dateStr  'YYYY-MM-DD'
   * @param {string} timeStr  'HH:MM'  (24-hour, from data-event-time)
   * @param {string} tz       IANA timezone string
   * @returns {string|null}
   */
  function convertTime(dateStr, timeStr, tz) {
    if (!dateStr || !timeStr) return null;
    try {
      // Build a UTC Date object from the stored values
      const utcDate = new Date(dateStr + 'T' + timeStr + ':00Z');
      if (isNaN(utcDate.getTime())) return null;

      return new Intl.DateTimeFormat('en-GB', {
        timeZone: tz,
        hour:     '2-digit',
        minute:   '2-digit',
        hour12:   false
      }).format(utcDate);
    } catch (e) {
      return null; // unknown timezone or browser limitation
    }
  }

  /**
   * Update every time cell to display in the chosen timezone.
   * Cells with no parseable time (All Day / missing) are left as-is.
   */
  function applyTimezone() {
    const tz = timezoneSelect ? timezoneSelect.value : 'UTC';

    document.querySelectorAll('td[data-event-date]').forEach(function (td) {
      const dateStr = td.dataset.eventDate || '';
      const timeStr = td.dataset.eventTime || '';
      const span    = td.querySelector('.cal-tz-time');
      if (!span) return;

      const converted = convertTime(dateStr, timeStr, tz);
      if (converted !== null) {
        span.textContent = converted;
      }
      // If null (All Day / unparseable), leave the original text alone
    });

    // Persist choice
    try { localStorage.setItem(TZ_STORAGE_KEY, tz); } catch (e) {}
  }

  /* Restore saved timezone on page load */
  (function restoreTimezone() {
    if (!timezoneSelect) return;
    try {
      const saved = localStorage.getItem(TZ_STORAGE_KEY);
      if (saved) {
        // Only apply if it matches one of our options
        const opt = timezoneSelect.querySelector('option[value="' + CSS.escape(saved) + '"]');
        if (opt) {
          timezoneSelect.value = saved;
        }
      }
    } catch (e) {}
    applyTimezone(); // apply whatever is selected (default UTC or saved)
  }());

  timezoneSelect && timezoneSelect.addEventListener('change', applyTimezone);

  /* ── Filter persistence ──────────────────────────────── */
  const FILTER_KEYS = {
    search:     'cp_search',
    currency:   'cp_currency',
    impact:     'cp_impact',
    dateFilter: 'cp_date_filter',
    custom:     'cp_custom_date',
  };

  function saveFilters() {
    try {
      localStorage.setItem(FILTER_KEYS.search,     searchInput     ? searchInput.value     : '');
      localStorage.setItem(FILTER_KEYS.currency,   currencyFilter  ? currencyFilter.value  : '');
      localStorage.setItem(FILTER_KEYS.impact,     impactFilter    ? impactFilter.value    : '');
      localStorage.setItem(FILTER_KEYS.dateFilter, dateFilter      ? dateFilter.value      : 'week');
      localStorage.setItem(FILTER_KEYS.custom,     customDateInput ? customDateInput.value : '');
    } catch (e) {}
  }

  /* Restore filter state on page load */
  (function restoreFilters() {
    try {
      const s = localStorage.getItem(FILTER_KEYS.search);
      const c = localStorage.getItem(FILTER_KEYS.currency);
      const i = localStorage.getItem(FILTER_KEYS.impact);
      const d = localStorage.getItem(FILTER_KEYS.dateFilter);
      const x = localStorage.getItem(FILTER_KEYS.custom);

      if (searchInput     && s !== null) searchInput.value     = s;
      if (currencyFilter  && c !== null) currencyFilter.value  = c;
      if (impactFilter    && i !== null) impactFilter.value    = i;
      if (dateFilter      && d !== null) dateFilter.value      = d;
      if (customDateInput && x !== null) customDateInput.value = x;

      /* Re-show custom date picker if it was active */
      if (customDateGroup && dateFilter && dateFilter.value === 'custom') {
        customDateGroup.style.display = 'flex';
      }
    } catch (e) {}
    applyFilters();
  }());

  /* ── Show / hide custom date input ───────────────────── */
  dateFilter && dateFilter.addEventListener('change', function () {
    if (customDateGroup) {
      customDateGroup.style.display = (this.value === 'custom') ? 'flex' : 'none';
    }
    applyFilters();
  });

  customDateInput && customDateInput.addEventListener('change', applyFilters);

  /* ── Main filter function ─────────────────────────────── */
  function applyFilters() {
    const search   = searchInput   ? searchInput.value.toLowerCase().trim()   : '';
    const currency = currencyFilter ? currencyFilter.value.toUpperCase().trim() : '';
    const impact   = impactFilter   ? impactFilter.value.toLowerCase().trim()   : '';
    const period   = dateFilter     ? dateFilter.value                           : 'week';
    const custom   = customDateInput ? customDateInput.value                     : '';

    /* Determine active date range */
    let dateFrom = null;
    let dateTo   = null;

    if (period === 'today') {
      dateFrom = dateTo = CAL_DATES.today;
    } else if (period === 'tomorrow') {
      dateFrom = dateTo = CAL_DATES.tomorrow;
    } else if (period === 'week') {
      dateFrom = CAL_DATES.monday;
      dateTo   = CAL_DATES.sunday;
    } else if (period === 'custom' && custom) {
      dateFrom = dateTo = custom;
    }

    let visible = 0;

    allRows.forEach(function (row) {
      const rowCurrency = (row.dataset.currency || '').toUpperCase();
      const rowImpact   = (row.dataset.impact   || '').toLowerCase();
      const rowDate     = (row.dataset.date     || '');
      const rowName     = (row.dataset.name     || '').toLowerCase();

      const matchSearch   = !search   || rowName.includes(search) || rowCurrency.toLowerCase().includes(search);
      const matchCurrency = !currency || rowCurrency === currency;
      const matchImpact   = !impact   || rowImpact   === impact;
      const matchDate     = !dateFrom || (rowDate >= dateFrom && rowDate <= dateTo);

      const show = matchSearch && matchCurrency && matchImpact && matchDate;
      row.style.display = show ? '' : 'none';
      if (show) visible++;
    });

    /* Update counter */
    if (visibleCount) visibleCount.textContent = visible;

    /* Show/hide day groups; update per-day count */
    let anyGroupVisible = false;
    eventGroups.forEach(function (group) {
      const rows        = group.querySelectorAll('.cal-row');
      const groupDate   = group.dataset.date || '';
      const matchDate   = !dateFrom || (groupDate >= dateFrom && groupDate <= dateTo);
      const visibleRows = Array.from(rows).filter(r => r.style.display !== 'none');

      /* If date doesn't match at all, hide entire group immediately */
      if (!matchDate) {
        group.style.display = 'none';
        return;
      }

      const hasVisible = visibleRows.length > 0;
      group.style.display = hasVisible ? '' : 'none';
      if (hasVisible) anyGroupVisible = true;

      /* Update day event count badge */
      const countEl = group.querySelector('[data-day-count]');
      if (countEl) {
        countEl.textContent = visibleRows.length + ' event' + (visibleRows.length !== 1 ? 's' : '');
      }
    });

    /* Show "no results" state */
    if (noResultsState) {
      noResultsState.style.display = anyGroupVisible ? 'none' : 'flex';
    }

    /* Persist current filter state */
    saveFilters();
  }

  /* ── Event listeners ──────────────────────────────────── */
  searchInput    && searchInput.addEventListener('input',  applyFilters);
  currencyFilter && currencyFilter.addEventListener('change', applyFilters);
  impactFilter   && impactFilter.addEventListener('change', applyFilters);

  function clearAllFilters() {
    if (searchInput)    searchInput.value    = '';
    if (currencyFilter) currencyFilter.value = '';
    if (impactFilter)   impactFilter.value   = '';
    if (dateFilter)     dateFilter.value     = 'week';
    if (customDateGroup) customDateGroup.style.display = 'none';
    if (customDateInput) customDateInput.value = '';
    /* Do NOT reset timezone on clear — it is a display preference */
    try { Object.values(FILTER_KEYS).forEach(function (k) { localStorage.removeItem(k); }); } catch (e) {}
    applyFilters();
  }

  clearBtn      && clearBtn.addEventListener('click',      clearAllFilters);
  clearBtnEmpty && clearBtnEmpty.addEventListener('click', clearAllFilters);

  /* ── Scroll-reveal (re-use existing pattern if present) ─ */
  if ('IntersectionObserver' in window) {
    const revealEls = document.querySelectorAll('.reveal');
    const io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('revealed');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.07 });
    revealEls.forEach(function (el) { io.observe(el); });
  }

  /* ── Re-use existing navbar / theme script from script.js ─
     (navbar hamburger + theme toggle are already wired in
      the shared script.js; nothing extra needed here)       */

})();
</script>

<!-- Shared JS (handles navbar, theme toggle, scroll reveal) -->
<script src="script.js"></script>

</body>
</html>
