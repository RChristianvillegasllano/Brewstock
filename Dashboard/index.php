<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inventory.php';
require_once __DIR__ . '/../includes/reports.php';
requireLogin();
$user = getCurrentUser();
$ownerId = $user['id'] ?? '';
$items = getInventoryForOwner($ownerId);
$stats = computeInventoryStats($items);
$fifoQueue = getFifoQueueForOwner($ownerId);
$fifoStats = computeFifoStats($fifoQueue);
$expirationAlerts = getExpirationAlertsForOwner($ownerId, 30, 5);
$fifoTopThree = array_slice($fifoQueue, 0, 3);
$recentRows = getRecentInventoryRows($ownerId, 3);
$stockChart = buildStockMovementChart($ownerId);
$userName = userFullName($user);
$userInitials = userInitials($user);
$userNameSafe = htmlspecialchars($userName);
$userEmail = htmlspecialchars($user['email'] ?? '');
$userRole = htmlspecialchars($user['jobTitle'] ?? 'Inventory Manager');
$workspaceName = htmlspecialchars(trim($user['workspace'] ?? 'Workspace'));
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BrewStock — FIFO Inventory Dashboard</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cormorant+Garamond:ital,wght@1,500&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../Styles/dashboard-style.css">
</head>
<body
  data-user-name="<?php echo $userNameSafe; ?>"
  data-user-email="<?php echo $userEmail; ?>"
  data-user-role="<?php echo $userRole; ?>"
  data-user-initials="<?php echo $userInitials; ?>"
  data-inventory-api="inventory.php">

  <div class="app">

    <aside class="sidebar">
      <div class="logo">Brew<span>Stock</span></div>

      <nav class="nav">
        <a class="active" href="index.php">
          <svg viewBox="0 0 24 24"><path d="M4 19h16v2H4v-2zM6 17V9h3v8H6zm5 0V5h3v12h-3zm5 0v-6h3v6h-3z"/></svg>
          Dashboard
        </a>
        <a href="inventory.php">
          <svg viewBox="0 0 24 24"><path d="M4 7h16v12a2 2 0 01-2 2H6a2 2 0 01-2-2V7zm2 2v8h12V9H6zm2 2h8v2H8v-2z"/></svg>
          Inventory
        </a>
        <a href="fifo-queue.php">
          <svg viewBox="0 0 24 24"><path d="M4 7h4v2H4V7zm6 0h10v2H10V7zM4 11h6v2H4v-2zm8 0h8v2h-8v-2zM4 15h10v2H4v-2zm12 0h4v2h-4v-2z"/></svg>
          FIFO Queue
        </a>
        <a href="suppliers.php">
          <svg viewBox="0 0 24 24"><path d="M3 6h13l3 4v10a2 2 0 01-2 2H5a2 2 0 01-2-2V6zm2 2v10h14V9.5L16.5 6H5zm3 3h6v2H8V9z"/></svg>
          Suppliers
        </a>
        <a href="reports.php">
          <svg viewBox="0 0 24 24"><path d="M7 3h10a2 2 0 012 2v16l-4-2-4 2-4-2-4 2V5a2 2 0 012-2zm2 4h6v2H9V7zm0 4h6v2H9v-2z"/></svg>
          Reports
        </a>
        <a href="settings.php">
          <svg viewBox="0 0 24 24"><path d="M12 8a4 4 0 014 4 4 4 0 01-4 4 4 4 0 01-4-4 4 4 0 014-4zm0-6l2.5 2.2a7 7 0 015.5 9.8l-2.1.4a5 5 0 00-9.8 0l-2.1-.4A7 7 0 129.5 4.2L12 2z"/></svg>
          Settings
        </a>
      </nav>

      <div class="health-card">
        <h3>Inventory Health</h3>
        <?php if (count($items) === 0): ?>
          <p>Add inventory to see health metrics.</p>
          <div class="health-bar"><span style="width:0%"></span></div>
        <?php else: ?>
          <p><?php echo (int) $stats['wasteReduction']; ?>% of batches are outside the 30-day risk window.</p>
          <div class="health-bar"><span style="width:<?php echo min(100, (int) $stats['wasteReduction']); ?>%"></span></div>
        <?php endif; ?>
        <button type="button" onclick="location.href='inventory.php'"><?php echo count($items) === 0 ? 'Add inventory' : 'Manage inventory'; ?></button>
      </div>
    </aside>

    <main class="main">

      <div class="top">
        <div class="search">
          <svg viewBox="0 0 24 24"><path d="M10.5 3a7.5 7.5 0 015.85 12.32l4.38 4.38-1.42 1.42-4.38-4.38A7.5 7.5 0 1110.5 3zm0 2a5.5 5.5 0 100 11 5.5 5.5 0 000-11z"/></svg>
          <input type="search" placeholder="Search inventory, batches, SKUs…">
        </div>
        <div class="user">
          <div class="dropdown-wrap">
            <button class="icon-btn has-badge" type="button" id="notifications-btn" aria-label="Notifications" aria-expanded="false" aria-haspopup="true">
              <svg viewBox="0 0 24 24"><path d="M12 2a3 3 0 013 3v1.1A6 6 0 0118 11v4l2 2v1H4v-1l2-2v-4a6 6 0 013-4.9V5a3 3 0 013-3zm0 20a3 3 0 01-3-3h6a3 3 0 01-3 3z"/></svg>
              <span class="notif-badge">3</span>
            </button>
          </div>
          <div class="dropdown-wrap">
            <button class="avatar-btn" type="button" id="profile-btn" aria-label="Profile menu" aria-expanded="false" aria-haspopup="true">
              <span class="avatar"><?php echo $userInitials; ?></span>
            </button>
          </div>
        </div>
      </div>

      <div class="header">
        <div>
          <h1>FIFO Inventory Dashboard</h1>
          <p><?php echo $workspaceName; ?> — live counts from inventory you add.</p>
        </div>
        <button class="btn-primary" type="button" data-add-product>
          <svg viewBox="0 0 24 24"><path d="M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7V4z"/></svg>
          Add Product
        </button>
      </div>

      <div class="stats">
        <div class="stat-card dark">
          <span class="stat-label">Total Products</span>
          <h2><?php echo (int) $stats['batchCount']; ?></h2>
          <p class="stat-meta"><?php echo count($items) === 0 ? 'Add your first batch' : 'Active SKUs in ' . $workspaceName; ?></p>
        </div>
        <div class="stat-card">
          <span class="stat-label">Available Stock</span>
          <h2><?php echo (int) $stats['inStock']; ?></h2>
          <p class="stat-meta">In-stock batches</p>
        </div>
        <div class="stat-card">
          <span class="stat-label">Low Stock</span>
          <h2><?php echo (int) $stats['lowStock']; ?></h2>
          <p class="stat-meta">Below 20 units</p>
        </div>
        <div class="stat-card">
          <span class="stat-label">Expiring Soon</span>
          <h2><?php echo (int) $stats['expiringSoon']; ?></h2>
          <p class="stat-meta">Within 7 days</p>
        </div>
      </div>

      <div class="grid">

        <div class="panel">
          <div class="panel-head">
            <h3>Inventory Analytics</h3>
            <span class="panel-tag">Batches added — last 6 months</span>
          </div>
          <div class="chart">
            <?php foreach ($stockChart as $bar): ?>
            <div class="bar-wrap" title="<?php echo (int) $bar['count']; ?> batch(es)">
              <div class="bar" style="height:<?php echo max(4, (int) $bar['height']); ?>%"></div>
              <span class="bar-label"><?php echo htmlspecialchars($bar['label']); ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="panel">
          <div class="panel-head">
            <h3>Expiration Alerts</h3>
            <span class="panel-tag"><?php echo count($expirationAlerts); ?> active</span>
          </div>
          <?php if ($expirationAlerts === []): ?>
          <p class="panel-empty-note">
            <?php if (count($items) === 0): ?>
              No inventory yet. <a href="inventory.php">Add products</a> with expiry dates to see alerts.
            <?php else: ?>
              No batches expiring within 30 days.
            <?php endif; ?>
          </p>
          <?php else: ?>
            <?php foreach ($expirationAlerts as $alert): ?>
          <div class="alert">
            <div class="alert-info">
              <strong><?php echo htmlspecialchars($alert['name']); ?></strong>
              <span>Batch #<?php echo htmlspecialchars($alert['batch']); ?> · <?php echo htmlspecialchars($alert['daysLabel']); ?></span>
            </div>
            <span class="badge<?php echo $alert['badgeClass'] !== '' ? ' ' . htmlspecialchars($alert['badgeClass']) : ''; ?>"><?php echo htmlspecialchars($alert['badge']); ?></span>
          </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <div class="panel">
          <div class="panel-head">
            <h3>FIFO Queue</h3>
            <span class="panel-tag"><?php echo $fifoQueue === [] ? 'Empty' : 'Auto-ranked'; ?></span>
          </div>
          <?php if ($fifoTopThree === []): ?>
          <p class="panel-empty-note">
            No batches in queue. <a href="inventory.php">Add inventory</a> with stock on hand.
          </p>
          <?php else: ?>
            <?php foreach ($fifoTopThree as $i => $row): ?>
          <div class="fifo-item">
            <div class="fifo-rank"><?php echo (int) $row['rank']; ?></div>
            <div class="fifo-text">
              <strong>Batch <?php echo htmlspecialchars($row['batch']); ?></strong>
              <span><?php echo htmlspecialchars($row['name']); ?> · <?php echo htmlspecialchars(fifoDashboardSubtitle($row, $i === 0)); ?></span>
            </div>
          </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <div class="panel">
          <div class="panel-head">
            <h3>Recent Inventory</h3>
            <span class="panel-tag">Latest updates</span>
          </div>
          <div class="table-wrap">
            <?php if ($recentRows === []): ?>
            <p class="panel-empty-note">No products yet.</p>
            <?php else: ?>
            <table>
              <thead>
                <tr>
                  <th>Product</th>
                  <th>Qty</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentRows as $row): ?>
                <tr>
                  <td><?php echo htmlspecialchars($row['name']); ?></td>
                  <td><?php echo (int) $row['quantity']; ?> <?php echo htmlspecialchars($row['unit']); ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php endif; ?>
          </div>
        </div>

        <div class="panel">
          <div class="panel-head">
            <h3>FIFO Progress</h3>
            <span class="panel-tag">Your workspace</span>
          </div>
          <div class="progress-wrap">
            <div class="progress-ring">
              <span class="progress-value"><?php echo (int) $fifoStats['fifoProgress']; ?>%</span>
            </div>
            <p class="progress-caption">Batches outside the<br>7-day expiry window</p>
          </div>
        </div>

        <div class="panel timer">
          <div class="panel-head">
            <h3>System Uptime</h3>
            <span class="panel-tag">Live</span>
          </div>
          <div class="time" id="clock">00:00:00</div>
          <p class="timer-note">Session active since page load</p>
        </div>

      </div>
    </main>
  </div>

  <script src="dashboard-ui.js"></script>
  <script>
    (function () {
      var seconds = 0;
      var clock = document.getElementById('clock');

      setInterval(function () {
        seconds++;
        var h = String(Math.floor(seconds / 3600)).padStart(2, '0');
        var m = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
        var sec = String(seconds % 60).padStart(2, '0');
        clock.textContent = h + ':' + m + ':' + sec;
      }, 1000);
    })();
  </script>

</body>
</html>
