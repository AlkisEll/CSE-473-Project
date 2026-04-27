<?php
/**
 * CryptoPredict – Reusable Navbar Component
 *
 * Set before including this file:
 *   $nav_active = 'home' | 'predict' | 'project'   (default: '')
 *   $nav_base   = ''     | '../'        (default: '' — pages in project root)
 */
$nav_active = $nav_active ?? '';
$nav_base   = $nav_base   ?? '';
$on_home    = ($nav_active === 'home');
?>
<!-- ═══════════════════════════════════════════════════════
     NAVBAR
════════════════════════════════════════════════════════ -->
<nav class="navbar" id="navbar" role="navigation" aria-label="Main navigation">
  <div class="container nav-inner">

    <!-- Brand -->
    <a href="<?= $nav_base ?>index.php" class="brand" aria-label="CryptoPredict home">
      <div class="brand-icon" aria-hidden="true">
        <i class="fa-solid fa-chart-line"></i>
      </div>
      <span class="brand-name">Crypto<span>Predict</span></span>
    </a>

    <!-- Navigation Links -->
    <ul class="nav-links" id="navLinks" role="list">
      <li>
        <a href="<?= $on_home ? '#features' : $nav_base . 'index.php#features' ?>"
           <?= $nav_active === 'home' ? 'class="active"' : '' ?>>Features</a>
      </li>
      <li><a href="<?= $on_home ? '#about' : $nav_base . 'index.php#about' ?>">About</a></li>
      <li><a href="<?= $on_home ? '#model' : $nav_base . 'index.php#model' ?>">Model</a></li>
      <li>
        <a href="<?= $nav_base ?>predict.php"
           <?= $nav_active === 'predict' ? 'class="active"' : '' ?>>Predict</a>
      </li>
      <li>
        <a href="<?= $nav_base ?>project_work.php"
           <?= $nav_active === 'project' ? 'class="active"' : '' ?>>Project Work</a>
      </li>
      <li>
        <a href="<?= $nav_base ?>calendar_news.php"
           <?= $nav_active === 'calendar' ? 'class="active"' : '' ?>>
          <i class="fa-solid fa-calendar-week" aria-hidden="true" style="font-size:0.8em;opacity:0.8;"></i>
          Calendar</a>
      </li>
    </ul>

    <!-- Actions -->
    <div class="nav-actions">

      <!-- Dark Mode Toggle -->
      <button class="theme-toggle" id="themeToggle"
              aria-label="Toggle dark mode" title="Toggle dark / light mode">
        <i class="fa-solid fa-moon" id="themeIcon"></i>
      </button>

      <!-- CTA button (hidden on small screens via CSS) -->
<?php if ($on_home): ?>
      <a href="<?= $nav_base ?>predict.php" class="btn-nav-cta" aria-label="Try the prediction model">
        <i class="fa-solid fa-bolt"></i> Live Predict
      </a>
<?php elseif ($nav_active === 'project'): ?>
      <a href="<?= $nav_base ?>predict.php" class="btn-nav-cta" aria-label="Try the prediction model">
        <i class="fa-solid fa-bolt"></i> Live Predict
      </a>
<?php else: ?>
      <a href="#run-prediction" class="btn-nav-cta" aria-label="Run predictions">
        <i class="fa-solid fa-bolt"></i> Run Predictions
      </a>
<?php endif; ?>

      <!-- Hamburger -->
      <button class="hamburger" id="hamburger"
              aria-label="Open navigation menu" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>

    </div><!-- /.nav-actions -->

  </div><!-- /.container nav-inner -->
</nav>
