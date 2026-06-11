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
$stats = computeInventoryStats($items);
$itemCount = count($items);

$categories = ['Coffee Beans', 'Dairy', 'Syrups', 'Dry Goods', 'Packaging'];
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BrewStock — Inventory</title>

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
        <a href="index.php">
          <svg viewBox="0 0 24 24"><path d="M4 19h16v2H4v-2zM6 17V9h3v8H6zm5 0V5h3v12h-3zm5 0v-6h3v6h-3z"/></svg>
          Dashboard
        </a>
        <a class="active" href="inventory.php">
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
        <?php if ($itemCount === 0): ?>
          <p>Add products to see health metrics.</p>
          <div class="health-bar"><span style="width:0%"></span></div>
        <?php else: ?>
          <p><?php echo (int) $stats['wasteReduction']; ?>% of batches are outside the 30-day risk window.</p>
          <div class="health-bar"><span style="width:<?php echo min(100, (int) $stats['wasteReduction']); ?>%"></span></div>
        <?php endif; ?>
        <button type="button" onclick="location.href='reports.php'">View Report</button>
      </div>
    </aside>

    <main class="main">

      <div class="top">
        <div class="search">
          <svg viewBox="0 0 24 24"><path d="M10.5 3a7.5 7.5 0 015.85 12.32l4.38 4.38-1.42 1.42-4.38-4.38A7.5 7.5 0 1110.5 3zm0 2a5.5 5.5 0 100 11 5.5 5.5 0 000-11z"/></svg>
          <input type="search" placeholder="Search products, SKUs, batches…" id="inventory-search">
        </div>
        <div class="user">
          <div class="dropdown-wrap">
            <button class="icon-btn has-badge" type="button" id="notifications-btn" aria-label="Notifications" aria-expanded="false" aria-haspopup="true">
              <svg viewBox="0 0 24 24"><path d="M12 2a3 3 0 013 3v1.1A6 6 0 0118 11v4l2 2v1H4v-1l2-2v-4a6 6 0 013-4.9V5a3 3 0 013-3zm0 20a3 3 0 01-3-3h6a3 3 0 01-3 3z"/></svg>
              <?php if ($stats['expiringSoon'] > 0): ?>
              <span class="notif-badge"><?php echo (int) $stats['expiringSoon']; ?></span>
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
          <h1>Inventory</h1>
          <p><?php echo $workspaceName; ?> — add and manage your real product batches. Data is saved to your account.</p>
        </div>
        <button class="btn-primary" type="button" data-add-product>
          <svg viewBox="0 0 24 24"><path d="M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7V4z"/></svg>
          Add Product
        </button>
      </div>

      <div class="stats">
        <div class="stat-card dark">
          <span class="stat-label">Total SKUs</span>
          <h2><?php echo (int) $stats['batchCount']; ?></h2>
          <p class="stat-meta"><?php echo $itemCount === 0 ? 'Add your first product' : 'Unique batches in ' . $workspaceName; ?></p>
        </div>
        <div class="stat-card">
          <span class="stat-label">In Stock</span>
          <h2><?php echo (int) $stats['inStock']; ?></h2>
          <p class="stat-meta">Healthy quantity levels</p>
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

      <div class="filter-bar">
        <div class="filter-group">
          <label for="category-filter">Category</label>
          <select id="category-filter">
            <option value="all">All Categories</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?php echo htmlspecialchars(categorySlug($cat)); ?>"><?php echo htmlspecialchars($cat); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-group">
          <label for="status-filter">Status</label>
          <select id="status-filter">
            <option value="all">All Status</option>
            <option value="in-stock">In Stock</option>
            <option value="low">Low Stock</option>
            <option value="out">Out of Stock</option>
          </select>
        </div>
      </div>

      <div class="panel inventory-panel">
        <div class="panel-head">
          <h3>Product List</h3>
          <span class="panel-tag" id="item-count"><?php echo (int) $itemCount; ?> <?php echo $itemCount === 1 ? 'item' : 'items'; ?></span>
        </div>
        <div class="table-wrap">
          <?php if ($itemCount === 0): ?>
          <div class="inventory-empty-panel">
            <h4>No inventory yet</h4>
            <p>Your list is empty until you add a product. Click <strong>Add Product</strong> to create your first batch.</p>
          </div>
          <?php else: ?>
          <table class="inventory-table">
            <thead>
              <tr>
                <th>SKU</th>
                <th>Product</th>
                <th>Category</th>
                <th>Batch</th>
                <th>Qty</th>
                <th>Expiry</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody id="inventory-body">
              <?php foreach ($items as $item):
                $status = stockStatusForQuantity((int) $item['quantity']);
                $slug = categorySlug($item['category']);
              ?>
              <tr data-category="<?php echo htmlspecialchars($slug); ?>" data-status="<?php echo htmlspecialchars($status); ?>">
                <td><?php echo htmlspecialchars($item['sku']); ?></td>
                <td><?php echo htmlspecialchars($item['name']); ?></td>
                <td><?php echo htmlspecialchars($item['category']); ?></td>
                <td><?php echo htmlspecialchars($item['batch']); ?></td>
                <td><?php echo (int) $item['quantity']; ?></td>
                <td><?php echo htmlspecialchars(formatExpiryDisplay($item['expiry'])); ?></td>
                <td><span class="status-chip <?php echo htmlspecialchars($status); ?>"><?php echo htmlspecialchars(stockStatusLabel($status)); ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>

    </main>
  </div>

  <script src="dashboard-ui.js"></script>
  <script>
    (function () {
      var searchInput = document.getElementById('inventory-search');
      var categoryFilter = document.getElementById('category-filter');
      var statusFilter = document.getElementById('status-filter');
      var rows = document.querySelectorAll('#inventory-body tr');
      var itemCount = document.getElementById('item-count');

      if (!rows.length) return;

      function filterRows() {
        var query = searchInput.value.toLowerCase();
        var category = categoryFilter.value;
        var status = statusFilter.value;
        var visible = 0;

        rows.forEach(function (row) {
          var text = row.textContent.toLowerCase();
          var matchSearch = !query || text.indexOf(query) !== -1;
          var matchCategory = category === 'all' || row.dataset.category === category;
          var matchStatus = status === 'all' || row.dataset.status === status;
          var show = matchSearch && matchCategory && matchStatus;

          row.style.display = show ? '' : 'none';
          if (show) visible++;
        });

        itemCount.textContent = visible + (visible === 1 ? ' item' : ' items');
      }

      searchInput.addEventListener('input', filterRows);
      categoryFilter.addEventListener('change', filterRows);
      statusFilter.addEventListener('change', filterRows);
    })();
  </script>

</body>
</html>
