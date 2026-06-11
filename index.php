<?php
require_once __DIR__ . '/includes/landing.php';

startSession();

$pageTitle = 'BrewStock';
$currentYear = date('Y');
$currentUser = getCurrentUser();
$isLoggedIn = $currentUser !== null;
$userFirstName = $isLoggedIn ? trim($currentUser['firstName'] ?? '') : '';

$waitlistResult = handleLandingPost();
$waitlistError = ($waitlistResult && empty($waitlistResult['success']))
    ? ($waitlistResult['error'] ?? 'Something went wrong.')
    : null;
$waitlistSuccess = ($waitlistResult && !empty($waitlistResult['success']))
    ? ($waitlistResult['message'] ?? 'You are on the waitlist.')
    : null;
$openWaitlistModal = $waitlistResult !== null;

$landing = getLandingPageContext($currentUser);
$inventoryItems = $landing['previewCards'];
$inventoryStats = $landing['inventoryStats'];
$platformStats = $landing['platformStats'];
$previewMode = $landing['previewMode'];
$hasInventory = $landing['hasInventory'];
$workspaceName = $landing['workspaceName'];
$waitlistCount = $platformStats['waitlistCount'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title><?php echo htmlspecialchars($pageTitle); ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Cormorant+Garamond:ital,wght@1,500&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="Styles/main-style.css">
</head>

<body>

  <!-- MAIN CONTAINER -->

  <div class="container">

    <!-- NAVBAR -->

    <div class="nav-sticky">

    <nav class="navbar" aria-label="Main navigation">

      <div class="nav-inner">

        <a href="#hero" class="logo">Brew</a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="nav-menu" aria-label="Toggle menu">
          <span></span>
          <span></span>
          <span></span>
        </button>

        <div class="nav-menu" id="nav-menu">

          <div class="nav-links">

            <a href="#hero" class="active">Home</a>
            <a href="#about">About</a>
            <a href="#features">Features</a>

          </div>

          <div class="nav-actions">
            <?php if ($isLoggedIn): ?>
              <a href="Dashboard/index.php" class="nav-btn waitlist-btn">Dashboard</a>
              <a href="logout.php" class="nav-btn login-btn">Log out</a>
            <?php else: ?>
              <a href="login.php" class="nav-btn login-btn">Log in</a>
              <a href="signup.php" class="nav-btn waitlist-btn">Sign up</a>
            <?php endif; ?>
          </div>

        </div>

      </div>

    </nav>

    </div>

    <?php if ($waitlistSuccess): ?>
      <div class="landing-flash landing-flash-success" role="status">
        <?php echo htmlspecialchars($waitlistSuccess); ?>
      </div>
    <?php endif; ?>

    <?php if ($waitlistError): ?>
      <div class="landing-flash landing-flash-error" role="alert">
        <?php echo htmlspecialchars($waitlistError); ?>
      </div>
    <?php endif; ?>

    <!-- FLOATING ICONS -->

    <div class="gmail-card" aria-hidden="true">
      <svg class="icon-svg" viewBox="0 0 24 24"><path d="M6 3h12a2 2 0 012 2v3H4V5a2 2 0 012-2zm-2 7h16v8a2 2 0 01-2 2H6a2 2 0 01-2-2v-8zm4 3v2h4v-2H8z"/></svg>
    </div>

    <div class="notion-card" aria-hidden="true">
      <svg class="icon-svg" viewBox="0 0 24 24"><path d="M4 7h16v12a2 2 0 01-2 2H6a2 2 0 01-2-2V7zm2 2v8h12V9H6zm2 2h8v2H8v-2z"/></svg>
    </div>

    <!-- CONTENT -->

    <div class="hero" id="hero">

    <div class="content">

      <!-- LEFT -->

      <div class="left">

        <div class="floating-icon"></div>

        <h1 class="title">
          BrewStock <br>
          FIFO Inventory <br>
          <span>Ecosystem</span>
        </h1>

        <p class="desc">
          <?php if ($isLoggedIn && $userFirstName !== ''): ?>
            Welcome back, <b><?php echo htmlspecialchars($userFirstName); ?></b>.
            <?php if ($hasInventory): ?>
              <b><?php echo htmlspecialchars($workspaceName); ?></b> has
              <b><?php echo (int) $inventoryStats['batchCount']; ?></b>
              active batch<?php echo $inventoryStats['batchCount'] === 1 ? '' : 'es'; ?>
              <?php if ($inventoryStats['expiringSoon'] > 0): ?>
                — <b><?php echo (int) $inventoryStats['expiringSoon']; ?></b>
                expiring within 7 days.
              <?php else: ?>
                — all batches are outside the 7-day expiry window.
              <?php endif; ?>
            <?php else: ?>
              You have not added any inventory yet. Add your first batch to start FIFO tracking.
            <?php endif; ?>
          <?php else: ?>
            BrewStock helps businesses automate
            <b>First In First Out inventory management</b>.
            Sign up free — your dashboard stays empty until you add products yourself.
          <?php endif; ?>
        </p>

        <?php if ($isLoggedIn): ?>
          <?php if ($hasInventory): ?>
            <a href="Dashboard/index.php" class="hero-btn hero-btn-link">Open dashboard</a>
          <?php else: ?>
            <a href="Dashboard/inventory.php" class="hero-btn hero-btn-link">Add your first product</a>
          <?php endif; ?>
        <?php else: ?>
          <a href="signup.php" class="hero-btn hero-btn-link">Create free account</a>
          <button class="hero-btn hero-btn-secondary" type="button" data-open-waitlist>Join waitlist</button>
        <?php endif; ?>

      </div>

      <!-- RIGHT -->

      <div class="right">

        <div class="dashboard">

          <!-- TOPBAR -->

          <div class="dash-top">

            <div class="dots">

              <div class="dot"></div>
              <div class="dot"></div>
              <div class="dot"></div>

            </div>

            <div class="top-actions" aria-hidden="true">
              <svg class="icon-svg" viewBox="0 0 24 24"><path d="M12 3l9 8h-3v10h-5v-6H11v6H6V11H3l9-8z"/></svg>
              <svg class="icon-svg" viewBox="0 0 24 24"><path d="M12 4a8 8 0 108 8h-2a6 6 0 11-6-6V4zm1 0v2.5l3.5 2-1 1.7L12 8.2V4z"/></svg>
              <svg class="icon-svg" viewBox="0 0 24 24"><path d="M12 8a4 4 0 014 4 4 4 0 01-4 4 4 4 0 01-4-4 4 4 0 014-4zm0-6l2.5 2.2a7 7 0 015.5 9.8l-2.1.4a5 5 0 00-9.8 0l-2.1-.4A7 7 0 129.5 4.2L12 2z"/></svg>
            </div>

          </div>

          <!-- BODY -->

          <div class="dash-body">

            <!-- SIDEBAR -->

            <div class="sidebar">

              <div class="sidebar-logo">
                BrewStock
              </div>

              <div class="menu">

                <div class="menu-item active">
                  Dashboard
                </div>

                <div class="menu-item">
                  Inventory
                </div>

                <div class="menu-item">
                  FIFO Queue
                </div>

                <div class="menu-item">
                  Expiration
                </div>

                <div class="menu-item">
                  Analytics
                </div>

              </div>

            </div>

            <!-- MAIN -->

            <div class="main">

              <p class="preview-banner preview-banner-<?php echo htmlspecialchars($previewMode); ?>">
                <?php if ($previewMode === 'guest'): ?>
                  Preview — sign in to see <em>your</em> live FIFO queue (starts empty).
                <?php else: ?>
                  Live data — <strong><?php echo htmlspecialchars($workspaceName); ?></strong>
                  (<?php echo (int) $inventoryStats['batchCount']; ?> batch<?php echo $inventoryStats['batchCount'] === 1 ? '' : 'es'; ?>)
                <?php endif; ?>
              </p>

              <?php if ($previewMode === 'guest' || !$hasInventory): ?>
              <div class="preview-empty-state">
                <p class="preview-empty-title">No inventory to show yet</p>
                <p class="preview-empty">
                  <?php if ($previewMode === 'guest'): ?>
                    Create an account, then add products under <strong>Dashboard → Inventory</strong>.
                    Nothing appears here until you save your first batch.
                  <?php else: ?>
                    Add your first product to see batches here, sorted by expiry (FIFO).
                    <a href="Dashboard/inventory.php">Go to Inventory</a>
                  <?php endif; ?>
                </p>
              </div>
              <?php else: ?>

              <input type="search" class="search" id="preview-search" placeholder="Quick Search" aria-label="Filter your inventory preview">

              <p class="preview-meta" id="preview-meta">
                Showing <?php echo count($inventoryItems); ?> of <?php echo (int) $inventoryStats['batchCount']; ?> batches
                · sorted by FIFO expiry
              </p>
              <?php endif; ?>

              <?php if ($hasInventory): foreach ($inventoryItems as $item): ?>
              <div class="inventory-card" data-search="<?php echo htmlspecialchars($item['searchText']); ?>">

                <div class="card-top">

                  <div class="user">

                    <div class="avatar"></div>

                    <div>

                      <div class="name">
                        <?php echo htmlspecialchars($item['name']); ?>
                      </div>

                      <div class="role">
                        <?php echo htmlspecialchars($item['batch']); ?>
                      </div>

                    </div>

                  </div>

                  <div class="status">
                    <?php echo htmlspecialchars($item['time']); ?>
                  </div>

                </div>

                <div class="inventory-info">

                  <div class="tag">
                    <?php echo htmlspecialchars($item['qty']); ?>
                  </div>

                  <div class="tag">
                    <?php echo htmlspecialchars($item['exp']); ?>
                  </div>

                  <div class="tag fifo fifo-<?php echo htmlspecialchars($item['priority']); ?>">
                    <?php echo htmlspecialchars($item['tag']); ?>
                  </div>

                </div>

                <div class="actions">

                  <button class="action-btn view">
                    View Stock
                  </button>

                  <button class="action-btn release">
                    Release Batch
                  </button>

                </div>

              </div>
              <?php endforeach; endif; ?>

            </div>

          </div>

        </div>

      </div>

    </div>

    </div>

    <!-- ABOUT & FEATURES -->

    <section class="below-hero">

      <div class="about-block" id="about">
        <span class="section-label">About BrewStock</span>
        <h2>Smart inventory for <span>modern businesses</span></h2>
        <p>
          BrewStock is an AI-powered FIFO inventory system built for teams that manage perishable goods,
          batch-based stock, and multi-location warehouses. From the moment stock arrives to the moment
          it's released, every batch is logged, ranked, and tracked — so nothing sits past its shelf life
          and older stock always moves out first.
        </p>
      </div>

      <div class="stats-row">

        <?php if ($isLoggedIn && $hasInventory): ?>
        <div class="stat-card">
          <div class="stat-value"><?php echo (int) $inventoryStats['batchCount']; ?></div>
          <div class="stat-label">Your active batches</div>
        </div>
        <div class="stat-card">
          <div class="stat-value"><?php echo (int) $inventoryStats['expiringSoon']; ?></div>
          <div class="stat-label">Expiring within 7 days</div>
        </div>
        <div class="stat-card">
          <div class="stat-value"><?php echo (int) $inventoryStats['totalUnits']; ?></div>
          <div class="stat-label">Total units on hand</div>
        </div>
        <div class="stat-card">
          <div class="stat-value"><?php echo htmlspecialchars($inventoryStats['lastUpdatedLabel']); ?></div>
          <div class="stat-label">Last inventory update</div>
        </div>
        <?php else: ?>
        <div class="stat-card">
          <div class="stat-value"><?php echo (int) $platformStats['registeredUsers']; ?></div>
          <div class="stat-label">Registered accounts</div>
        </div>
        <div class="stat-card">
          <div class="stat-value"><?php echo (int) $platformStats['totalBatches']; ?></div>
          <div class="stat-label">Batches tracked (all users)</div>
        </div>
        <div class="stat-card">
          <div class="stat-value"><?php echo (int) $platformStats['waitlistCount']; ?></div>
          <div class="stat-label">Waitlist signups</div>
        </div>
        <div class="stat-card">
          <div class="stat-value"><?php echo (int) $platformStats['workspaceCount']; ?></div>
          <div class="stat-label">Active workspace<?php echo $platformStats['workspaceCount'] === 1 ? '' : 's'; ?></div>
        </div>
        <?php endif; ?>

      </div>

      <div class="features-block" id="features">

        <div class="section-intro">
          <span class="section-label">Features</span>
          <h2>Core tools for <span>FIFO control</span></h2>
          <p>Three capabilities that keep your inventory accurate, compliant, and waste-free.</p>
        </div>

        <div class="feature-row">

        <div class="feature-card">
          <div class="feature-icon"><svg class="icon-svg" viewBox="0 0 24 24"><path d="M4 7h16v12a2 2 0 01-2 2H6a2 2 0 01-2-2V7zm2 2v8h12V9H6zm2 2h8v2H8v-2z"/></svg></div>
          <h3>Batch Tracking</h3>
          <p>Monitor stock by batch number, quantity, and location — all in one unified dashboard.</p>
          <ul class="feature-detail">
            <li>Unique batch IDs with intake timestamps</li>
            <li>Quantity and location per batch</li>
            <li>Quick search across all inventory</li>
          </ul>
        </div>

        <div class="feature-card">
          <div class="feature-icon"><svg class="icon-svg" viewBox="0 0 24 24"><path d="M12 2a10 10 0 100 20 10 10 0 000-20zm1 5v5l4 2-.9 1.6-4.6-2.3V7h1.5z"/></svg></div>
          <h3>Expiration Alerts</h3>
          <p>Get notified before items expire so you can release older stock first and reduce waste.</p>
          <ul class="feature-detail">
            <li>Configurable alert windows (7, 14, 30 days)</li>
            <li>Priority flags for near-expiry batches</li>
            <li>Email and in-app notifications</li>
          </ul>
        </div>

        <div class="feature-card">
          <div class="feature-icon"><svg class="icon-svg" viewBox="0 0 24 24"><path d="M12 4V2.1A8.001 8.001 0 003.1 11H5a6 6 0 116 6v-2a4 4 0 10-4-4h2zm0 16v1.9A8.001 8.001 0 0020.9 13H19a6 6 0 11-6-6v2a4 4 0 104 4h-2z"/></svg></div>
          <h3>FIFO Automation</h3>
          <p>AI prioritizes which batches to release next, keeping your inventory flow compliant and efficient.</p>
          <ul class="feature-detail">
            <li>Auto-ranked release queue</li>
            <li>One-click batch release workflow</li>
            <li>Full audit trail of stock movement</li>
          </ul>
        </div>

      </div>

      </div>

      <div class="detail-section detail-panel" id="how-it-works">

        <div class="detail-section-header">
          <span class="section-label">How it works</span>
          <h2>From intake to release in <span>three steps</span></h2>
          <p>BrewStock follows a simple workflow that mirrors how real warehouses operate — no complex setup required.</p>
        </div>

        <div class="steps-row">

          <div class="step-card">
            <div class="step-num">1</div>
            <h3>Receive &amp; Register</h3>
            <p>Log incoming stock with batch numbers, quantities, expiration dates, and warehouse location as items arrive.</p>
          </div>

          <div class="step-card">
            <div class="step-num">2</div>
            <h3>Monitor &amp; Alert</h3>
            <p>The system tracks shelf life in real time, flags batches nearing expiry, and ranks them in the FIFO queue automatically.</p>
          </div>

          <div class="step-card">
            <div class="step-num">3</div>
            <h3>Release &amp; Report</h3>
            <p>Release the oldest stock first with one click. Analytics show movement trends, waste reduction, and inventory health.</p>
          </div>

        </div>

      </div>

      <div class="detail-section detail-panel" id="modules">

        <div class="detail-section-header">
          <span class="section-label">System modules</span>
          <h2>Everything you need in <span>one platform</span></h2>
          <p>Each module in the BrewStock dashboard maps to a core part of your inventory workflow.</p>
        </div>

        <div class="modules-grid">

          <div class="module-item">
            <div class="module-icon"><svg class="icon-svg" viewBox="0 0 24 24"><path d="M4 19h16v2H4v-2zM6 17V9h3v8H6zm5 0V5h3v12h-3zm5 0v-6h3v6h-3z"/></svg></div>
            <div>
              <h4>Dashboard</h4>
              <p>Overview of active batches, recent activity, and inventory health at a glance.</p>
            </div>
          </div>

          <div class="module-item">
            <div class="module-icon"><svg class="icon-svg" viewBox="0 0 24 24"><path d="M7 3h10a2 2 0 012 2v16l-4-2-4 2-4-2-4 2V5a2 2 0 012-2zm2 4h6v2H9V7zm0 4h6v2H9v-2z"/></svg></div>
            <div>
              <h4>Inventory</h4>
              <p>Full list of all stock items with batch details, quantities, and current status.</p>
            </div>
          </div>

          <div class="module-item">
            <div class="module-icon"><svg class="icon-svg" viewBox="0 0 24 24"><path d="M4 7h4v2H4V7zm6 0h10v2H10V7zM4 11h6v2H4v-2zm8 0h8v2h-8v-2zM4 15h10v2H4v-2zm12 0h4v2h-4v-2z"/></svg></div>
            <div>
              <h4>FIFO Queue</h4>
              <p>AI-sorted release order — oldest and highest-priority batches surface first.</p>
            </div>
          </div>

          <div class="module-item">
            <div class="module-icon"><svg class="icon-svg" viewBox="0 0 24 24"><path d="M7 3v2H5a2 2 0 00-2 2v12a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2h-2V3h-2v2H9V3H7zm12 8H5v8h14v-8z"/></svg></div>
            <div>
              <h4>Expiration</h4>
              <p>Calendar view of upcoming expiry dates with filters by category and location.</p>
            </div>
          </div>

          <div class="module-item">
            <div class="module-icon"><svg class="icon-svg" viewBox="0 0 24 24"><path d="M4 19h16v2H4v-2zm3-4l3-3 4 4 5-6 1.4 1.2-6.4 7.6-4-4-2.3 2.3L7 15v-4z"/></svg></div>
            <div>
              <h4>Analytics</h4>
              <p>Track waste trends, turnover rates, and batch movement over time.</p>
            </div>
          </div>

          <div class="module-item">
            <div class="module-icon"><svg class="icon-svg" viewBox="0 0 24 24"><path d="M8.5 12a4.5 4.5 0 017.1-3.6l1.4-1.4 1.4 1.4-1.4 1.4A2.5 2.5 0 1015.5 12H18a4.5 4.5 0 01-7.1 3.6l-1.4 1.4-1.4-1.4 1.4-1.4A2.5 2.5 0 1112.5 12H10a4.5 4.5 0 010-9 1.5 1.5 0 011.5 1.5H13a4.5 4.5 0 000 9 1.5 1.5 0 01-1.5-1.5H10z"/></svg></div>
            <div>
              <h4>Integrations</h4>
              <p>Connect with POS, ERP, and supplier systems to sync stock data automatically.</p>
            </div>
          </div>

        </div>

      </div>

      <div class="detail-section" id="built-for">

        <div class="detail-section-header">
          <span class="section-label">Coffee shops</span>
          <h2>From small kiosks to <span>multi-branch chains</span></h2>
          <p>BrewStock scales with you — whether you run a single counter or dozens of locations managing beans, milk, and syrups by batch.</p>
        </div>

        <div class="usecase-row">

          <div class="usecase-card">
            <div class="usecase-icon"><svg class="icon-svg" viewBox="0 0 24 24"><path d="M6 4h12l-1 4H7L6 4zm1 6h10l-1 8H8l-1-8zm2 2v4h6v-4h-6z"/></svg></div>
            <span class="shop-size">Small</span>
            <h4>Home café &amp; kiosks</h4>
            <p>1 location, lean menu — track beans, milk, and syrups with a simple batch list and daily expiry alerts.</p>
          </div>

          <div class="usecase-card">
            <div class="usecase-icon"><svg class="icon-svg" viewBox="0 0 24 24"><path d="M4 10V8l4-4h8l4 4v2h2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V10h2zm2 0h12V9.4L16.6 6H7.4L6 9.4V10zm1 4h4v6H7v-6zm6 0h4v6h-4v-6z"/></svg></div>
            <span class="shop-size">Medium</span>
            <h4>Neighborhood cafés</h4>
            <p>2–5 staff, growing SKUs — FIFO queues, supplier batches, and multi-category stock across one busy shop.</p>
          </div>

          <div class="usecase-card">
            <div class="usecase-icon"><svg class="icon-svg" viewBox="0 0 24 24"><path d="M3 21V9l9-6 9 6v12H3zm2-2h14v-9l-7-4.7L5 10v9zm3-5h2v2H8v-2zm6 0h2v2h-2v-2zM8 13h8v2H8v-2z"/></svg></div>
            <span class="shop-size">Large</span>
            <h4>Multi-branch &amp; roasteries</h4>
            <p>Many locations or central kitchen — high batch volume, warehouse transfers, and analytics across every site.</p>
          </div>

        </div>

      </div>

      <footer class="page-footer">
        <div class="footer-brand">
          <span class="footer-logo">Brew</span>
          <span>&copy; <?php echo htmlspecialchars($currentYear); ?> BrewStock. All rights reserved.</span>
        </div>
        <div class="footer-links">
          <a href="#">Privacy</a>
          <a href="#">Terms</a>
          <a href="#">Contact</a>
        </div>
      </footer>

    </section>

  </div>

  <div class="waitlist-modal<?php echo $openWaitlistModal ? ' is-open' : ''; ?>" id="waitlist-modal" role="dialog" aria-modal="true" aria-labelledby="waitlist-title" hidden>
    <div class="waitlist-modal-backdrop" data-close-waitlist></div>
    <div class="waitlist-modal-panel">
      <button type="button" class="waitlist-modal-close" data-close-waitlist aria-label="Close">&times;</button>
      <h2 id="waitlist-title">Join the BrewStock waitlist</h2>
      <p>Get early access when we open new workspaces. Already registered? <a href="login.php">Log in</a>.</p>
      <form method="post" action="index.php#waitlist" class="waitlist-form">
        <input type="hidden" name="action" value="waitlist">
        <label for="waitlist-name">Name <span class="optional">(optional)</span></label>
        <input type="text" id="waitlist-name" name="name" placeholder="Your name" autocomplete="name">
        <label for="waitlist-email">Email</label>
        <input type="email" id="waitlist-email" name="email" placeholder="you@company.com" required autocomplete="email">
        <button type="submit" class="hero-btn waitlist-submit">Join waitlist</button>
      </form>
      <?php if ($waitlistCount > 0): ?>
        <p class="waitlist-count"><?php echo (int) $waitlistCount; ?> team<?php echo $waitlistCount === 1 ? '' : 's'; ?> already on the list.</p>
      <?php endif; ?>
    </div>
  </div>

  <script>
    (function () {
      var toggle = document.querySelector('.nav-toggle');
      var menu = document.getElementById('nav-menu');
      var navSticky = document.querySelector('.nav-sticky');
      var navLinks = document.querySelectorAll('.nav-links a[href^="#"]');
      var lastScrollY = window.scrollY;
      var scrollThreshold = 60;

      toggle.addEventListener('click', function () {
        var open = menu.classList.toggle('open');
        toggle.setAttribute('aria-expanded', open);
        if (open) {
          navSticky.classList.remove('nav-hidden');
        }
      });

      navLinks.forEach(function (link) {
        link.addEventListener('click', function () {
          navLinks.forEach(function (a) { a.classList.remove('active'); });
          link.classList.add('active');
          menu.classList.remove('open');
          toggle.setAttribute('aria-expanded', 'false');
          navSticky.classList.remove('nav-hidden');
        });
      });

      window.addEventListener('scroll', function () {
        var currentScrollY = window.scrollY;

        if (currentScrollY <= scrollThreshold) {
          navSticky.classList.remove('nav-hidden');
        } else if (currentScrollY > lastScrollY) {
          navSticky.classList.add('nav-hidden');
          menu.classList.remove('open');
          toggle.setAttribute('aria-expanded', 'false');
        } else {
          navSticky.classList.remove('nav-hidden');
        }

        lastScrollY = currentScrollY;
      }, { passive: true });

      window.addEventListener('resize', function () {
        if (window.innerWidth > 768) {
          menu.classList.remove('open');
          toggle.setAttribute('aria-expanded', 'false');
        }
      });

      var modal = document.getElementById('waitlist-modal');
      var openButtons = document.querySelectorAll('[data-open-waitlist]');
      var closeTargets = document.querySelectorAll('[data-close-waitlist]');
      var previewSearch = document.getElementById('preview-search');
      var previewCards = document.querySelectorAll('.inventory-card[data-search]');
      var previewMeta = document.getElementById('preview-meta');
      var totalCards = previewCards.length;

      function setModalOpen(open) {
        if (!modal) {
          return;
        }
        modal.classList.toggle('is-open', open);
        modal.hidden = !open;
        document.body.classList.toggle('modal-open', open);
      }

      openButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
          setModalOpen(true);
          var emailInput = document.getElementById('waitlist-email');
          if (emailInput) {
            emailInput.focus();
          }
        });
      });

      closeTargets.forEach(function (el) {
        el.addEventListener('click', function () {
          setModalOpen(false);
        });
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
          setModalOpen(false);
        }
      });

      if (modal && modal.classList.contains('is-open')) {
        modal.hidden = false;
        document.body.classList.add('modal-open');
      }

      if (previewSearch && previewCards.length) {
        previewSearch.addEventListener('input', function () {
          var query = previewSearch.value.trim().toLowerCase();
          var visible = 0;

          previewCards.forEach(function (card) {
            var haystack = card.getAttribute('data-search') || '';
            var match = query === '' || haystack.indexOf(query) !== -1;
            card.style.display = match ? '' : 'none';
            if (match) {
              visible++;
            }
          });

          if (previewMeta) {
            previewMeta.textContent = query === ''
              ? 'Showing ' + visible + ' of <?php echo (int) $inventoryStats['batchCount']; ?> batches · sorted by FIFO expiry'
              : visible + ' match' + (visible === 1 ? '' : 'es') + ' for “' + previewSearch.value.trim() + '”';
          }
        });
      }
    })();
  </script>

</body>

</html>
