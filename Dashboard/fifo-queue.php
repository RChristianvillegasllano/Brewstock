<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inventory.php';

requireLogin();
$user = getCurrentUser();
$ownerId = $user['id'] ?? '';

handleInventoryPost($ownerId);

$userName = userFullName($user);
$userInitials = userInitials($user);
$userNameSafe = htmlspecialchars($userName);
$userEmail = htmlspecialchars($user['email'] ?? '');
$userRole = htmlspecialchars($user['jobTitle'] ?? 'Inventory Manager');
$workspaceName = htmlspecialchars(trim($user['workspace'] ?? 'Workspace'));

$items = getInventoryForOwner($ownerId);
$invStats = computeInventoryStats($items);
$queue = getFifoQueueForOwner($ownerId);
$fifoStats = computeFifoStats($queue);
$topThree = array_slice($queue, 0, 3);

$categories = [];
foreach ($queue as $row) {
    $categories[$row['categorySlug']] = $row['category'];
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BrewStock — FIFO Queue</title>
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
  data-fifo-api="fifo-queue.php">

  <div class="app">
    <aside class="sidebar">
      <div class="logo">Brew<span>Stock</span></div>
      <nav class="nav">
        <a href="index.php"><svg viewBox="0 0 24 24"><path d="M4 19h16v2H4v-2zM6 17V9h3v8H6zm5 0V5h3v12h-3zm5 0v-6h3v6h-3z"/></svg>Dashboard</a>
        <a href="inventory.php"><svg viewBox="0 0 24 24"><path d="M4 7h16v12a2 2 0 01-2 2H6a2 2 0 01-2-2V7zm2 2v8h12V9H6zm2 2h8v2H8v-2z"/></svg>Inventory</a>
        <a class="active" href="fifo-queue.php"><svg viewBox="0 0 24 24"><path d="M4 7h4v2H4V7zm6 0h10v2H10V7zM4 11h6v2H4v-2zm8 0h8v2h-8v-2zM4 15h10v2H4v-2zm12 0h4v2h-4v-2z"/></svg>FIFO Queue</a>
        <a href="suppliers.php"><svg viewBox="0 0 24 24"><path d="M3 6h13l3 4v10a2 2 0 01-2 2H5a2 2 0 01-2-2V6zm2 2v10h14V9.5L16.5 6H5zm3 3h6v2H8V9z"/></svg>Suppliers</a>
        <a href="reports.php"><svg viewBox="0 0 24 24"><path d="M7 3h10a2 2 0 012 2v16l-4-2-4 2-4-2-4 2V5a2 2 0 012-2zm2 4h6v2H9V7zm0 4h6v2H9v-2z"/></svg>Reports</a>
        <a href="settings.php"><svg viewBox="0 0 24 24"><path d="M12 8a4 4 0 014 4 4 4 0 01-4 4 4 4 0 01-4-4 4 4 0 014-4zm0-6l2.5 2.2a7 7 0 015.5 9.8l-2.1.4a5 5 0 00-9.8 0l-2.1-.4A7 7 0 129.5 4.2L12 2z"/></svg>Settings</a>
      </nav>
      <div class="health-card">
        <h3>Inventory Health</h3>
        <?php if (count($items) === 0): ?>
          <p>Add inventory to build your FIFO queue.</p>
          <div class="health-bar"><span style="width:0%"></span></div>
        <?php else: ?>
          <p><?php echo (int) $invStats['wasteReduction']; ?>% of batches outside the 30-day risk window.</p>
          <div class="health-bar"><span style="width:<?php echo min(100, (int) $invStats['wasteReduction']); ?>%"></span></div>
        <?php endif; ?>
        <button type="button" onclick="location.href='inventory.php'">Manage inventory</button>
      </div>
    </aside>

    <main class="main">
      <div class="top">
        <div class="search">
          <svg viewBox="0 0 24 24"><path d="M10.5 3a7.5 7.5 0 015.85 12.32l4.38 4.38-1.42 1.42-4.38-4.38A7.5 7.5 0 1110.5 3zm0 2a5.5 5.5 0 100 11 5.5 5.5 0 000-11z"/></svg>
          <input type="search" placeholder="Search batches, products…" id="fifo-search"<?php echo $queue === [] ? ' disabled' : ''; ?>>
        </div>
        <div class="user">
          <div class="dropdown-wrap">
            <button class="icon-btn<?php echo $fifoStats['expiringThisWeek'] > 0 ? ' has-badge' : ''; ?>" type="button" id="notifications-btn" aria-label="Notifications" aria-expanded="false" aria-haspopup="true">
              <svg viewBox="0 0 24 24"><path d="M12 2a3 3 0 013 3v1.1A6 6 0 0118 11v4l2 2v1H4v-1l2-2v-4a6 6 0 013-4.9V5a3 3 0 013-3zm0 20a3 3 0 01-3-3h6a3 3 0 01-3 3z"/></svg>
              <?php if ($fifoStats['expiringThisWeek'] > 0): ?>
              <span class="notif-badge"><?php echo (int) $fifoStats['expiringThisWeek']; ?></span>
              <?php endif; ?>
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
          <h1>FIFO Queue</h1>
          <p><?php echo $workspaceName; ?> — live release order from your inventory (earliest expiry first).</p>
        </div>
        <button class="btn-primary" type="button" id="release-next-btn"<?php echo $queue === [] ? ' disabled' : ''; ?>>
          <svg viewBox="0 0 24 24"><path d="M8 5v14l11-7L8 5z"/></svg>
          Release Next Batch
        </button>
      </div>

      <div class="stats">
        <div class="stat-card dark">
          <span class="stat-label">Queued Batches</span>
          <h2><?php echo (int) $fifoStats['queuedBatches']; ?></h2>
          <p class="stat-meta"><?php echo $fifoStats['queuedBatches'] === 0 ? 'Add inventory to queue' : 'Across ' . (int) $fifoStats['uniqueProducts'] . ' products'; ?></p>
        </div>
        <div class="stat-card">
          <span class="stat-label">Ready to Release</span>
          <h2><?php echo (int) $fifoStats['readyToRelease']; ?></h2>
          <p class="stat-meta">Critical or urgent priority</p>
        </div>
        <div class="stat-card">
          <span class="stat-label">Expiring This Week</span>
          <h2><?php echo (int) $fifoStats['expiringThisWeek']; ?></h2>
          <p class="stat-meta">Within 7 days</p>
        </div>
        <div class="stat-card">
          <span class="stat-label">Avg Queue Time</span>
          <h2><?php echo (int) $fifoStats['avgQueueDays']; ?>d</h2>
          <p class="stat-meta">Since batch received</p>
        </div>
      </div>

      <?php if ($queue === []): ?>
      <div class="inventory-empty-panel">
        <h4>FIFO queue is empty</h4>
        <p>Add products with quantity &gt; 0 under <a href="inventory.php">Inventory</a>. Batches appear here sorted by expiry date.</p>
      </div>
      <?php else: ?>

      <div class="filter-bar">
        <div class="filter-group">
          <label for="product-filter">Product</label>
          <select id="product-filter">
            <option value="all">All Products</option>
            <?php foreach ($categories as $slug => $label): ?>
            <option value="<?php echo htmlspecialchars($slug); ?>"><?php echo htmlspecialchars($label); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-group">
          <label for="priority-filter">Priority</label>
          <select id="priority-filter">
            <option value="all">All Priority</option>
            <option value="critical">Critical</option>
            <option value="urgent">Urgent</option>
            <option value="normal">Normal</option>
          </select>
        </div>
      </div>

      <div class="grid fifo-grid">
        <div class="panel inventory-panel">
          <div class="panel-head">
            <h3>Release Queue</h3>
            <span class="panel-tag" id="queue-count"><?php echo count($queue); ?> <?php echo count($queue) === 1 ? 'batch' : 'batches'; ?></span>
          </div>
          <div class="table-wrap">
            <table class="inventory-table fifo-table">
              <thead>
                <tr>
                  <th>Rank</th>
                  <th>Batch</th>
                  <th>Product</th>
                  <th>Received</th>
                  <th>Expiry</th>
                  <th>Qty</th>
                  <th>Priority</th>
                </tr>
              </thead>
              <tbody id="fifo-body">
                <?php foreach ($queue as $row):
                  $rankClass = $row['rank'] <= 3 ? '' : ' muted';
                  $chipClass = $row['priority'] === 'normal' ? 'in-stock' : 'low';
                ?>
                <tr data-product="<?php echo htmlspecialchars($row['categorySlug']); ?>" data-priority="<?php echo htmlspecialchars($row['priority']); ?>">
                  <td><span class="fifo-rank inline<?php echo $rankClass; ?>"><?php echo (int) $row['rank']; ?></span></td>
                  <td><?php echo htmlspecialchars($row['batch']); ?></td>
                  <td><?php echo htmlspecialchars($row['name']); ?></td>
                  <td><?php echo htmlspecialchars($row['received']); ?></td>
                  <td><?php echo htmlspecialchars($row['expiry']); ?></td>
                  <td><?php echo (int) $row['quantity']; ?></td>
                  <td><span class="status-chip <?php echo $chipClass; ?>"><?php echo htmlspecialchars($row['priorityLabel']); ?></span></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="panel">
          <div class="panel-head">
            <h3>Next to Release</h3>
            <span class="panel-tag">Top <?php echo min(3, count($topThree)); ?></span>
          </div>
          <?php if ($topThree === []): ?>
            <p class="panel-empty-note">No batches queued.</p>
          <?php else: ?>
            <?php foreach ($topThree as $row): ?>
            <div class="fifo-item">
              <div class="fifo-rank"><?php echo (int) $row['rank']; ?></div>
              <div class="fifo-text">
                <strong>Batch <?php echo htmlspecialchars($row['batch']); ?></strong>
                <span><?php echo htmlspecialchars($row['name']); ?> · <?php echo (int) $row['quantity']; ?> units · <?php echo htmlspecialchars($row['expiryCaption']); ?></span>
              </div>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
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
      </div>
      <?php endif; ?>
    </main>
  </div>

  <script src="dashboard-ui.js"></script>
  <script>
    (function () {
      var releaseBtn = document.getElementById('release-next-btn');
      var apiUrl = document.body.dataset.fifoApi || 'fifo-queue.php';
      var searchInput = document.getElementById('fifo-search');
      var productFilter = document.getElementById('product-filter');
      var priorityFilter = document.getElementById('priority-filter');
      var rows = document.querySelectorAll('#fifo-body tr');
      var queueCount = document.getElementById('queue-count');

      if (releaseBtn) {
        releaseBtn.addEventListener('click', function () {
          if (releaseBtn.disabled) return;
          releaseBtn.disabled = true;
          var body = new FormData();
          body.append('action', 'release');
          fetch(apiUrl, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
              if (!data.success) throw new Error(data.error || 'Release failed.');
              window.location.reload();
            })
            .catch(function (err) {
              alert(err.message);
              releaseBtn.disabled = false;
            });
        });
      }

      if (!rows.length || !searchInput) return;

      function filterRows() {
        var query = searchInput.value.toLowerCase();
        var product = productFilter.value;
        var priority = priorityFilter.value;
        var visible = 0;
        rows.forEach(function (row) {
          var text = row.textContent.toLowerCase();
          var show = (!query || text.indexOf(query) !== -1)
            && (product === 'all' || row.dataset.product === product)
            && (priority === 'all' || row.dataset.priority === priority);
          row.style.display = show ? '' : 'none';
          if (show) visible++;
        });
        if (queueCount) {
          queueCount.textContent = visible + (visible === 1 ? ' batch' : ' batches');
        }
      }

      searchInput.addEventListener('input', filterRows);
      productFilter.addEventListener('change', filterRows);
      priorityFilter.addEventListener('change', filterRows);
    })();
  </script>
</body>
</html>
