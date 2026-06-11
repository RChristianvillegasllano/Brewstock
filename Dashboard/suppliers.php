<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inventory.php';
require_once __DIR__ . '/../includes/suppliers.php';

requireLogin();
$user = getCurrentUser();
$ownerId = $user['id'] ?? '';

handleSupplierPost($ownerId);

$userName = userFullName($user);
$userInitials = userInitials($user);
$userNameSafe = htmlspecialchars($userName);
$userEmail = htmlspecialchars($user['email'] ?? '');
$userRole = htmlspecialchars($user['jobTitle'] ?? 'Inventory Manager');
$workspaceName = htmlspecialchars(trim($user['workspace'] ?? 'Workspace'));

$suppliers = getSuppliersForOwner($ownerId);
$supplierStats = computeSupplierStats($suppliers);
$items = getInventoryForOwner($ownerId);
$invStats = computeInventoryStats($items);
$featured = array_slice($suppliers, 0, 3);

$categories = ['Coffee Beans', 'Dairy', 'Syrups', 'Dry Goods', 'Packaging'];
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BrewStock — Suppliers</title>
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
  data-supplier-api="suppliers.php">

  <div class="app">
    <aside class="sidebar">
      <div class="logo">Brew<span>Stock</span></div>
      <nav class="nav">
        <a href="index.php"><svg viewBox="0 0 24 24"><path d="M4 19h16v2H4v-2zM6 17V9h3v8H6zm5 0V5h3v12h-3zm5 0v-6h3v6h-3z"/></svg>Dashboard</a>
        <a href="inventory.php"><svg viewBox="0 0 24 24"><path d="M4 7h16v12a2 2 0 01-2 2H6a2 2 0 01-2-2V7zm2 2v8h12V9H6zm2 2h8v2H8v-2z"/></svg>Inventory</a>
        <a href="fifo-queue.php"><svg viewBox="0 0 24 24"><path d="M4 7h4v2H4V7zm6 0h10v2H10V7zM4 11h6v2H4v-2zm8 0h8v2h-8v-2zM4 15h10v2H4v-2zm12 0h4v2h-4v-2z"/></svg>FIFO Queue</a>
        <a class="active" href="suppliers.php"><svg viewBox="0 0 24 24"><path d="M3 6h13l3 4v10a2 2 0 01-2 2H5a2 2 0 01-2-2V6zm2 2v10h14V9.5L16.5 6H5zm3 3h6v2H8V9z"/></svg>Suppliers</a>
        <a href="reports.php"><svg viewBox="0 0 24 24"><path d="M7 3h10a2 2 0 012 2v16l-4-2-4 2-4-2-4 2V5a2 2 0 012-2zm2 4h6v2H9V7zm0 4h6v2H9v-2z"/></svg>Reports</a>
        <a href="settings.php"><svg viewBox="0 0 24 24"><path d="M12 8a4 4 0 014 4 4 4 0 01-4 4 4 4 0 01-4-4 4 4 0 014-4zm0-6l2.5 2.2a7 7 0 015.5 9.8l-2.1.4a5 5 0 00-9.8 0l-2.1-.4A7 7 0 129.5 4.2L12 2z"/></svg>Settings</a>
      </nav>
      <div class="health-card">
        <h3>Inventory Health</h3>
        <?php if (count($items) === 0): ?>
          <p>Add inventory to track supplier-linked stock.</p>
          <div class="health-bar"><span style="width:0%"></span></div>
        <?php else: ?>
          <p><?php echo (int) $invStats['wasteReduction']; ?>% of batches outside the 30-day risk window.</p>
          <div class="health-bar"><span style="width:<?php echo min(100, (int) $invStats['wasteReduction']); ?>%"></span></div>
        <?php endif; ?>
        <button type="button" onclick="location.href='reports.php'">View reports</button>
      </div>
    </aside>

    <main class="main">
      <div class="top">
        <div class="search">
          <svg viewBox="0 0 24 24"><path d="M10.5 3a7.5 7.5 0 015.85 12.32l4.38 4.38-1.42 1.42-4.38-4.38A7.5 7.5 0 1110.5 3zm0 2a5.5 5.5 0 100 11 5.5 5.5 0 000-11z"/></svg>
          <input type="search" placeholder="Search suppliers, contacts…" id="supplier-search"<?php echo $suppliers === [] ? ' disabled' : ''; ?>>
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
          <h1>Suppliers</h1>
          <p><?php echo $workspaceName; ?> — vendors you add appear here (starts empty).</p>
        </div>
        <button class="btn-primary" type="button" data-add-supplier>
          <svg viewBox="0 0 24 24"><path d="M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7V4z"/></svg>
          Add Supplier
        </button>
      </div>

      <div class="stats">
        <div class="stat-card dark">
          <span class="stat-label">Active Suppliers</span>
          <h2><?php echo (int) $supplierStats['active']; ?></h2>
          <p class="stat-meta"><?php echo (int) $supplierStats['total']; ?> total in directory</p>
        </div>
        <div class="stat-card">
          <span class="stat-label">Pending Orders</span>
          <h2><?php echo (int) $supplierStats['pending']; ?></h2>
          <p class="stat-meta">Status: pending order</p>
        </div>
        <div class="stat-card">
          <span class="stat-label">Avg Lead Time</span>
          <h2><?php echo $supplierStats['avgLeadTime']; ?>d</h2>
          <p class="stat-meta">Across your suppliers</p>
        </div>
        <div class="stat-card">
          <span class="stat-label">Inactive</span>
          <h2><?php echo (int) $supplierStats['inactive']; ?></h2>
          <p class="stat-meta">Not currently ordering</p>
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
            <option value="active">Active</option>
            <option value="pending">Pending Order</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
      </div>

      <div class="panel inventory-panel">
        <div class="panel-head">
          <h3>Supplier Directory</h3>
          <span class="panel-tag" id="supplier-count"><?php echo (int) $supplierStats['total']; ?> <?php echo $supplierStats['total'] === 1 ? 'supplier' : 'suppliers'; ?></span>
        </div>
        <div class="table-wrap">
          <?php if ($suppliers === []): ?>
          <div class="inventory-empty-panel">
            <h4>No suppliers yet</h4>
            <p>Click <strong>Add Supplier</strong> to register your first vendor.</p>
          </div>
          <?php else: ?>
          <table class="inventory-table supplier-table">
            <thead>
              <tr>
                <th>Supplier</th>
                <th>Contact</th>
                <th>Category</th>
                <th>Products</th>
                <th>Lead Time</th>
                <th>Last Order</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody id="supplier-body">
              <?php foreach ($suppliers as $supplier):
                $slug = categorySlug($supplier['category']);
                $status = $supplier['status'];
                $chipClass = $status === 'active' ? 'in-stock' : ($status === 'pending' ? 'low' : 'out');
                $productCount = countInventoryByCategory($ownerId, $supplier['category']);
                $contact = $supplier['email'] !== '' ? $supplier['email'] : ($supplier['contactName'] !== '' ? $supplier['contactName'] : '—');
              ?>
              <tr data-category="<?php echo htmlspecialchars($slug); ?>" data-status="<?php echo htmlspecialchars($status); ?>">
                <td><strong><?php echo htmlspecialchars($supplier['name']); ?></strong></td>
                <td><?php echo htmlspecialchars($contact); ?></td>
                <td><?php echo htmlspecialchars($supplier['category']); ?></td>
                <td><?php echo (int) $productCount; ?></td>
                <td><?php echo (int) $supplier['leadTimeDays']; ?> days</td>
                <td><?php echo htmlspecialchars(formatLastOrder($supplier['lastOrderDate'])); ?></td>
                <td><span class="status-chip <?php echo $chipClass; ?>"><?php echo htmlspecialchars(supplierStatusLabel($status)); ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($featured !== []): ?>
      <div class="supplier-cards">
        <?php foreach ($featured as $supplier): ?>
        <div class="panel supplier-card">
          <div class="supplier-card-head">
            <div class="supplier-avatar"><?php echo htmlspecialchars(supplierInitials($supplier['name'])); ?></div>
            <div>
              <h4><?php echo htmlspecialchars($supplier['name']); ?></h4>
              <span><?php echo htmlspecialchars($supplier['category']); ?> · <?php echo htmlspecialchars(supplierStatusLabel($supplier['status'])); ?></span>
            </div>
          </div>
          <p><?php echo $supplier['notes'] !== '' ? htmlspecialchars($supplier['notes']) : 'Lead time ' . (int) $supplier['leadTimeDays'] . ' days.'; ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </main>
  </div>

  <div class="modal-overlay" id="add-supplier-modal" hidden>
    <div class="modal" role="dialog" aria-labelledby="add-supplier-title" aria-modal="true">
      <div class="modal-head">
        <div>
          <h2 id="add-supplier-title">Add Supplier</h2>
          <p>Register a vendor for <?php echo $workspaceName; ?>.</p>
        </div>
        <button type="button" class="modal-close" data-close-supplier-modal aria-label="Close">&times;</button>
      </div>
      <form class="modal-form" id="add-supplier-form">
        <input type="hidden" name="action" value="add">
        <div class="field-row">
          <div class="field-group">
            <label for="supplier-name">Supplier Name</label>
            <input type="text" id="supplier-name" name="supplierName" required placeholder="e.g. Bean Origin Co.">
          </div>
          <div class="field-group">
            <label for="supplier-category">Category</label>
            <select id="supplier-category" name="category" required>
              <option value="">Select category</option>
              <?php foreach ($categories as $cat): ?>
              <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="field-row">
          <div class="field-group">
            <label for="supplier-contact">Contact Name</label>
            <input type="text" id="supplier-contact" name="contactName" placeholder="e.g. Maria Santos">
          </div>
          <div class="field-group">
            <label for="supplier-email">Email</label>
            <input type="email" id="supplier-email" name="email" placeholder="vendor@company.com">
          </div>
        </div>
        <div class="field-row">
          <div class="field-group">
            <label for="supplier-phone">Phone</label>
            <input type="text" id="supplier-phone" name="phone" placeholder="Optional">
          </div>
          <div class="field-group">
            <label for="supplier-lead">Lead Time (days)</label>
            <input type="number" id="supplier-lead" name="leadTimeDays" min="0" value="3">
          </div>
        </div>
        <div class="field-row">
          <div class="field-group">
            <label for="supplier-status">Status</label>
            <select id="supplier-status" name="status">
              <option value="active">Active</option>
              <option value="pending">Pending Order</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
          <div class="field-group">
            <label for="supplier-last-order">Last Order Date</label>
            <input type="date" id="supplier-last-order" name="lastOrderDate">
          </div>
        </div>
        <div class="field-group">
          <label for="supplier-notes">Notes</label>
          <input type="text" id="supplier-notes" name="notes" placeholder="Optional notes about this vendor">
        </div>
        <div class="modal-actions">
          <button type="button" class="btn-secondary" data-close-supplier-modal>Cancel</button>
          <button type="submit" class="btn-primary">Save Supplier</button>
        </div>
      </form>
    </div>
  </div>

  <script src="dashboard-ui.js"></script>
  <script>
    (function () {
      var apiUrl = document.body.dataset.supplierApi || 'suppliers.php';
      var addBtn = document.querySelector('[data-add-supplier]');
      var modal = document.getElementById('add-supplier-modal');
      var form = document.getElementById('add-supplier-form');
      var searchInput = document.getElementById('supplier-search');
      var categoryFilter = document.getElementById('category-filter');
      var statusFilter = document.getElementById('status-filter');
      var rows = document.querySelectorAll('#supplier-body tr');
      var supplierCount = document.getElementById('supplier-count');

      function openModal() {
        if (!modal) return;
        modal.hidden = false;
        document.body.classList.add('modal-open');
      }

      function closeModal() {
        if (!modal) return;
        modal.hidden = true;
        document.body.classList.remove('modal-open');
      }

      if (addBtn) addBtn.addEventListener('click', openModal);
      document.querySelectorAll('[data-close-supplier-modal]').forEach(function (el) {
        el.addEventListener('click', closeModal);
      });
      if (modal) {
        modal.addEventListener('click', function (e) {
          if (e.target === modal) closeModal();
        });
      }

      if (form) {
        form.addEventListener('submit', function (e) {
          e.preventDefault();
          var submitBtn = form.querySelector('button[type="submit"]');
          if (submitBtn) submitBtn.disabled = true;
          fetch(apiUrl, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
              if (!data.success) throw new Error(data.error || 'Could not save supplier.');
              window.location.reload();
            })
            .catch(function (err) {
              alert(err.message);
              if (submitBtn) submitBtn.disabled = false;
            });
        });
      }

      if (!rows.length || !searchInput) return;

      function filterRows() {
        var query = searchInput.value.toLowerCase();
        var category = categoryFilter.value;
        var status = statusFilter.value;
        var visible = 0;
        rows.forEach(function (row) {
          var text = row.textContent.toLowerCase();
          var show = (!query || text.indexOf(query) !== -1)
            && (category === 'all' || row.dataset.category === category)
            && (status === 'all' || row.dataset.status === status);
          row.style.display = show ? '' : 'none';
          if (show) visible++;
        });
        if (supplierCount) {
          supplierCount.textContent = visible + (visible === 1 ? ' supplier' : ' suppliers');
        }
      }

      searchInput.addEventListener('input', filterRows);
      categoryFilter.addEventListener('change', filterRows);
      statusFilter.addEventListener('change', filterRows);
    })();
  </script>
</body>
</html>
