<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inventory.php';
require_once __DIR__ . '/../includes/suppliers.php';
require_once __DIR__ . '/../includes/reports.php';

requireLogin();
$user = getCurrentUser();
$ownerId = $user['id'] ?? '';

handleReportPost($ownerId);

$userName = userFullName($user);
$userInitials = userInitials($user);
$userNameSafe = htmlspecialchars($userName);
$userEmail = htmlspecialchars($user['email'] ?? '');
$userRole = htmlspecialchars($user['jobTitle'] ?? 'Inventory Manager');
$workspaceName = htmlspecialchars(trim($user['workspace'] ?? 'Workspace'));

$reports = getReportsForOwner($ownerId);
$reportStats = computeReportStats($ownerId, $reports);
$chart = buildStockMovementChart($ownerId);
$highlights = buildReportHighlights($ownerId);
$items = getInventoryForOwner($ownerId);
$invStats = computeInventoryStats($items);
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BrewStock — Reports</title>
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
  data-report-api="reports.php">

  <div class="app">
    <aside class="sidebar">
      <div class="logo">Brew<span>Stock</span></div>
      <nav class="nav">
        <a href="index.php"><svg viewBox="0 0 24 24"><path d="M4 19h16v2H4v-2zM6 17V9h3v8H6zm5 0V5h3v12h-3zm5 0v-6h3v6h-3z"/></svg>Dashboard</a>
        <a href="inventory.php"><svg viewBox="0 0 24 24"><path d="M4 7h16v12a2 2 0 01-2 2H6a2 2 0 01-2-2V7zm2 2v8h12V9H6zm2 2h8v2H8v-2z"/></svg>Inventory</a>
        <a href="fifo-queue.php"><svg viewBox="0 0 24 24"><path d="M4 7h4v2H4V7zm6 0h10v2H10V7zM4 11h6v2H4v-2zm8 0h8v2h-8v-2zM4 15h10v2H4v-2zm12 0h4v2h-4v-2z"/></svg>FIFO Queue</a>
        <a href="suppliers.php"><svg viewBox="0 0 24 24"><path d="M3 6h13l3 4v10a2 2 0 01-2 2H5a2 2 0 01-2-2V6zm2 2v10h14V9.5L16.5 6H5zm3 3h6v2H8V9z"/></svg>Suppliers</a>
        <a class="active" href="reports.php"><svg viewBox="0 0 24 24"><path d="M7 3h10a2 2 0 012 2v16l-4-2-4 2-4-2-4 2V5a2 2 0 012-2zm2 4h6v2H9V7zm0 4h6v2H9v-2z"/></svg>Reports</a>
        <a href="settings.php"><svg viewBox="0 0 24 24"><path d="M12 8a4 4 0 014 4 4 4 0 01-4 4 4 4 0 01-4-4 4 4 0 014-4zm0-6l2.5 2.2a7 7 0 015.5 9.8l-2.1.4a5 5 0 00-9.8 0l-2.1-.4A7 7 0 129.5 4.2L12 2z"/></svg>Settings</a>
      </nav>
      <div class="health-card">
        <h3>Inventory Health</h3>
        <?php if (count($items) === 0): ?>
          <p>Add inventory to generate meaningful reports.</p>
          <div class="health-bar"><span style="width:0%"></span></div>
        <?php else: ?>
          <p><?php echo (int) $invStats['wasteReduction']; ?>% of batches outside the 30-day risk window.</p>
          <div class="health-bar"><span style="width:<?php echo min(100, (int) $invStats['wasteReduction']); ?>%"></span></div>
        <?php endif; ?>
        <button type="button" onclick="location.href='inventory.php'">Add inventory</button>
      </div>
    </aside>

    <main class="main">
      <div class="top">
        <div class="search">
          <svg viewBox="0 0 24 24"><path d="M10.5 3a7.5 7.5 0 015.85 12.32l4.38 4.38-1.42 1.42-4.38-4.38A7.5 7.5 0 1110.5 3zm0 2a5.5 5.5 0 100 11 5.5 5.5 0 000-11z"/></svg>
          <input type="search" placeholder="Search reports…" id="report-search"<?php echo $reports === [] ? ' disabled' : ''; ?>>
        </div>
        <div class="user">
          <div class="dropdown-wrap">
            <button class="icon-btn" type="button" id="notifications-btn" aria-label="Notifications" aria-expanded="false" aria-haspopup="true">
              <svg viewBox="0 0 24 24"><path d="M12 2a3 3 0 013 3v1.1A6 6 0 0118 11v4l2 2v1H4v-1l2-2v-4a6 6 0 013-4.9V5a3 3 0 013-3zm0 20a3 3 0 01-3-3h6a3 3 0 01-3 3z"/></svg>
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
          <h1>Reports</h1>
          <p><?php echo $workspaceName; ?> — generate reports from your inventory and supplier data.</p>
        </div>
        <button class="btn-primary" type="button" data-generate-report="inventory">
          <svg viewBox="0 0 24 24"><path d="M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7V4z"/></svg>
          Generate Inventory Report
        </button>
      </div>

      <div class="stats">
        <div class="stat-card dark">
          <span class="stat-label">Reports Generated</span>
          <h2><?php echo (int) $reportStats['reportsGenerated']; ?></h2>
          <p class="stat-meta"><?php echo (int) $reportStats['reportsThisMonth']; ?> this month</p>
        </div>
        <div class="stat-card">
          <span class="stat-label">Stock Turnover</span>
          <h2><?php echo $reportStats['stockTurnover']; ?>×</h2>
          <p class="stat-meta">Units per batch (avg)</p>
        </div>
        <div class="stat-card">
          <span class="stat-label">Waste Reduction</span>
          <h2><?php echo (int) $reportStats['wasteReduction']; ?>%</h2>
          <p class="stat-meta">Outside 30-day risk window</p>
        </div>
        <div class="stat-card">
          <span class="stat-label">FIFO Progress</span>
          <h2><?php echo (int) $reportStats['fifoProgress']; ?>%</h2>
          <p class="stat-meta">Outside 7-day expiry window</p>
        </div>
      </div>

      <div class="filter-bar">
        <div class="filter-group">
          <label for="type-filter">Report Type</label>
          <select id="type-filter">
            <option value="all">All Types</option>
            <option value="inventory">Inventory</option>
            <option value="fifo">FIFO</option>
            <option value="supplier">Supplier</option>
            <option value="expiry">Expiry</option>
          </select>
        </div>
        <div class="filter-group">
          <label for="period-filter">Period</label>
          <select id="period-filter">
            <option value="all">All Time</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
            <option value="quarter">This Quarter</option>
          </select>
        </div>
      </div>

      <div class="report-types">
        <div class="panel report-type-card">
          <h4>Inventory Summary</h4>
          <p>Stock levels, low-stock alerts, and category breakdown from your batches.</p>
          <button class="btn-secondary" type="button" data-generate-report="inventory">Generate</button>
        </div>
        <div class="panel report-type-card">
          <h4>FIFO Compliance</h4>
          <p>Batch release order and expiry adherence from your live queue.</p>
          <button class="btn-secondary" type="button" data-generate-report="fifo">Generate</button>
        </div>
        <div class="panel report-type-card">
          <h4>Supplier Performance</h4>
          <p>Lead times and status from suppliers you have added.</p>
          <button class="btn-secondary" type="button" data-generate-report="supplier">Generate</button>
        </div>
        <div class="panel report-type-card">
          <h4>Expiry &amp; Waste</h4>
          <p>Expiring batches and risk windows from your inventory.</p>
          <button class="btn-secondary" type="button" data-generate-report="expiry">Generate</button>
        </div>
      </div>

      <div class="grid reports-grid">
        <div class="panel">
          <div class="panel-head">
            <h3>Stock Movement</h3>
            <span class="panel-tag">Batches added — last 6 months</span>
          </div>
          <div class="chart">
            <?php foreach ($chart as $bar): ?>
            <div class="bar-wrap" title="<?php echo (int) $bar['count']; ?> batch(es)">
              <div class="bar" style="height:<?php echo max(4, (int) $bar['height']); ?>%"></div>
              <span class="bar-label"><?php echo htmlspecialchars($bar['label']); ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="panel">
          <div class="panel-head">
            <h3>Report Highlights</h3>
            <span class="panel-tag">Live from your data</span>
          </div>
          <?php foreach ($highlights as $h): ?>
          <div class="alert">
            <div class="alert-info">
              <strong><?php echo htmlspecialchars($h['strong']); ?></strong>
              <span><?php echo htmlspecialchars($h['span']); ?></span>
            </div>
            <span class="badge<?php echo $h['badgeClass'] !== '' ? ' ' . htmlspecialchars($h['badgeClass']) : ''; ?>"><?php echo htmlspecialchars($h['badge']); ?></span>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="panel inventory-panel">
          <div class="panel-head">
            <h3>Recent Reports</h3>
            <span class="panel-tag" id="report-count"><?php echo count($reports); ?> <?php echo count($reports) === 1 ? 'report' : 'reports'; ?></span>
          </div>
          <div class="table-wrap">
            <?php if ($reports === []): ?>
            <div class="inventory-empty-panel">
              <h4>No reports generated yet</h4>
              <p>Click a <strong>Generate</strong> button above to create your first report from live data.</p>
            </div>
            <?php else: ?>
            <table class="inventory-table">
              <thead>
                <tr>
                  <th>Report</th>
                  <th>Type</th>
                  <th>Period</th>
                  <th>Generated</th>
                  <th>Format</th>
                </tr>
              </thead>
              <tbody id="report-body">
                <?php foreach ($reports as $report): ?>
                <tr data-type="<?php echo htmlspecialchars($report['type']); ?>" data-period="<?php echo htmlspecialchars($report['periodKey']); ?>">
                  <td><strong><?php echo htmlspecialchars($report['title']); ?></strong></td>
                  <td><?php echo htmlspecialchars(reportTypeLabel($report['type'])); ?></td>
                  <td><?php echo htmlspecialchars($report['periodLabel']); ?></td>
                  <td><?php echo htmlspecialchars(date('M d, Y', strtotime($report['generatedAt']))); ?></td>
                  <td><span class="status-chip in-stock"><?php echo htmlspecialchars($report['format']); ?></span></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script src="dashboard-ui.js"></script>
  <script>
    (function () {
      var apiUrl = document.body.dataset.reportApi || 'reports.php';
      var generateBtns = document.querySelectorAll('[data-generate-report]');
      var searchInput = document.getElementById('report-search');
      var typeFilter = document.getElementById('type-filter');
      var periodFilter = document.getElementById('period-filter');
      var rows = document.querySelectorAll('#report-body tr');
      var reportCount = document.getElementById('report-count');

      function generateReport(type, btn) {
        var body = new FormData();
        body.append('action', 'generate');
        body.append('reportType', type);
        if (btn) btn.disabled = true;
        fetch(apiUrl, { method: 'POST', body: body, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (!data.success) throw new Error(data.error || 'Could not generate report.');
            window.location.reload();
          })
          .catch(function (err) {
            alert(err.message);
            if (btn) btn.disabled = false;
          });
      }

      generateBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
          generateReport(btn.getAttribute('data-generate-report'), btn);
        });
      });

      if (!rows.length || !searchInput) return;

      function filterRows() {
        var query = searchInput.value.toLowerCase();
        var type = typeFilter.value;
        var period = periodFilter.value;
        var visible = 0;
        rows.forEach(function (row) {
          var text = row.textContent.toLowerCase();
          var show = (!query || text.indexOf(query) !== -1)
            && (type === 'all' || row.dataset.type === type)
            && (period === 'all' || row.dataset.period === period);
          row.style.display = show ? '' : 'none';
          if (show) visible++;
        });
        if (reportCount) {
          reportCount.textContent = visible + (visible === 1 ? ' report' : ' reports');
        }
      }

      searchInput.addEventListener('input', filterRows);
      typeFilter.addEventListener('change', filterRows);
      periodFilter.addEventListener('change', filterRows);
    })();
  </script>
</body>
</html>
