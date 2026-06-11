<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/password-field.php';
require_once __DIR__ . '/../includes/settings.php';

requireLogin();
$user = getCurrentUser();
$userName = userFullName($user);
$userInitials = userInitials($user);
$userNameSafe = htmlspecialchars($userName);
$userEmail = htmlspecialchars($user['email'] ?? '');
$userRole = htmlspecialchars($user['jobTitle'] ?? 'Inventory Manager');
$userId = $user['id'] ?? '';

$passwordMessage = null;
$passwordError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    $result = changeUserPassword(
        $user['id'],
        $_POST['current_password'] ?? '',
        $_POST['new_password'] ?? '',
        $_POST['confirm_password'] ?? ''
    );

    if ($result['success']) {
        $passwordMessage = $result['message'];
    } else {
        $passwordError = $result['error'];
    }
}

$userSettings = getSettingsForOwner($userId);
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BrewStock — Settings</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cormorant+Garamond:ital,wght@1,500&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../Styles/dashboard-style.css">
  <link rel="stylesheet" href="../Styles/auth-password.css">
  <link rel="stylesheet" href="../Styles/signup-validation.css">
  <style>
    .settings-alert {
      padding: 12px 14px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 500;
      margin-bottom: 16px;
      line-height: 1.5;
    }
    .settings-alert.error {
      background: #fff5f5;
      border: 1px solid #fcc;
      color: #a33;
    }
    .settings-alert.success {
      background: #f3faf4;
      border: 1px solid #b8e0bc;
      color: #2e6b34;
    }
    .settings-password-form .field-group { margin-bottom: 16px; }
    .settings-password-form .btn-primary { margin-top: 8px; }
  </style>
</head>
<body
  data-user-name="<?php echo $userNameSafe; ?>"
  data-user-email="<?php echo $userEmail; ?>"
  data-user-role="<?php echo $userRole; ?>"
  data-user-initials="<?php echo $userInitials; ?>">

  <div class="app">

    <aside class="sidebar">
      <div class="logo">Brew<span>Stock</span></div>

      <nav class="nav">
        <a href="index.php">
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
        <a class="active" href="settings.php">
          <svg viewBox="0 0 24 24"><path d="M12 8a4 4 0 014 4 4 4 0 01-4 4 4 4 0 01-4-4 4 4 0 014-4zm0-6l2.5 2.2a7 7 0 015.5 9.8l-2.1.4a5 5 0 00-9.8 0l-2.1-.4A7 7 0 129.5 4.2L12 2z"/></svg>
          Settings
        </a>
      </nav>

      <div class="health-card">
        <h3>Inventory Health</h3>
        <p>95% of stock is within safe expiry windows.</p>
        <div class="health-bar"><span></span></div>
        <button type="button">View Report</button>
      </div>
    </aside>

    <main class="main">

      <div class="top">
        <div class="search">
          <svg viewBox="0 0 24 24"><path d="M10.5 3a7.5 7.5 0 015.85 12.32l4.38 4.38-1.42 1.42-4.38-4.38A7.5 7.5 0 1110.5 3zm0 2a5.5 5.5 0 100 11 5.5 5.5 0 000-11z"/></svg>
          <input type="search" placeholder="Search settings…">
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
          <h1>Settings</h1>
          <p>Manage your account, notifications, and FIFO inventory preferences.</p>
        </div>
        <button class="btn-primary" type="button">Save Changes</button>
      </div>

      <div class="settings-layout">

        <div class="panel settings-section">
          <div class="panel-head">
            <h3>Profile</h3>
          </div>
          <div class="settings-profile">
            <div class="settings-avatar"><?php echo $userInitials; ?></div>
            <div class="settings-fields">
              <div class="field-row">
                <div class="field-group">
                  <label for="first-name">First Name</label>
                  <input type="text" id="first-name" value="<?php echo htmlspecialchars($user['firstName'] ?? ''); ?>">
                </div>
                <div class="field-group">
                  <label for="last-name">Last Name</label>
                  <input type="text" id="last-name" value="<?php echo htmlspecialchars($user['lastName'] ?? ''); ?>">
                </div>
              </div>
              <div class="field-group">
                <label for="email">Email</label>
                <input type="email" id="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
              </div>
              <div class="field-row">
                <div class="field-group">
                  <label for="company">Company</label>
                  <input type="text" id="company" value="<?php echo htmlspecialchars($user['company'] ?? ''); ?>">
                </div>
                <div class="field-group">
                  <label for="workspace">Workspace</label>
                  <input type="text" id="workspace" value="<?php echo htmlspecialchars($user['workspace'] ?? ''); ?>">
                </div>
              </div>
              <div class="field-row">
                <div class="field-group">
                  <label for="phone">Phone</label>
                  <input type="tel" id="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                </div>
                <div class="field-group">
                  <label for="role">Job Title</label>
                  <input type="text" id="role" value="<?php echo htmlspecialchars($user['jobTitle'] ?? ''); ?>">
                </div>
              </div>
              <div class="field-row">
                <div class="field-group">
                  <label for="location">Location</label>
                  <input type="text" id="location" value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>">
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="panel settings-section">
          <div class="panel-head">
            <h3>Notifications</h3>
          </div>
          <div class="settings-list">
            <label class="setting-toggle">
              <div>
                <strong>Low stock alerts</strong>
                <span>Notify when items fall below reorder point</span>
              </div>
              <input type="checkbox" checked>
            </label>
            <label class="setting-toggle">
              <div>
                <strong>Expiry warnings</strong>
                <span>Alert before batches reach expiry date</span>
              </div>
              <input type="checkbox" checked>
            </label>
            <label class="setting-toggle">
              <div>
                <strong>FIFO queue updates</strong>
                <span>Notify when batches are ready for release</span>
              </div>
              <input type="checkbox" checked>
            </label>
            <label class="setting-toggle">
              <div>
                <strong>Supplier order status</strong>
                <span>Updates on pending and delivered orders</span>
              </div>
              <input type="checkbox">
            </label>
            <label class="setting-toggle">
              <div>
                <strong>Weekly report digest</strong>
                <span>Summary email every Monday morning</span>
              </div>
              <input type="checkbox" checked>
            </label>
          </div>
        </div>

        <div class="panel settings-section">
          <div class="panel-head">
            <h3>FIFO Preferences</h3>
          </div>
          <div class="settings-fields standalone">
            <div class="field-row">
              <div class="field-group">
                <label for="expiry-warning">Expiry warning (days)</label>
                <select id="expiry-warning">
                  <option value="3">3 days</option>
                  <option value="5">5 days</option>
                  <option value="7" selected>7 days</option>
                  <option value="14">14 days</option>
                </select>
              </div>
              <div class="field-group">
                <label for="low-stock">Low stock threshold (%)</label>
                <select id="low-stock">
                  <option value="10">10%</option>
                  <option value="15">15%</option>
                  <option value="20" selected>20%</option>
                  <option value="25">25%</option>
                </select>
              </div>
            </div>
            <label class="setting-toggle">
              <div>
                <strong>Auto-rank FIFO queue</strong>
                <span>Automatically sort batches by received date</span>
              </div>
              <input type="checkbox" checked>
            </label>
            <label class="setting-toggle">
              <div>
                <strong>Priority flag near expiry</strong>
                <span>Move expiring batches to top of queue</span>
              </div>
              <input type="checkbox" checked>
            </label>
          </div>
        </div>

        <div class="panel settings-section" id="security">
          <div class="panel-head">
            <h3>Security</h3>
          </div>
          <div class="settings-fields standalone">
            <?php if ($passwordMessage): ?>
              <div class="settings-alert success" role="status"><?php echo htmlspecialchars($passwordMessage); ?></div>
            <?php endif; ?>
            <?php if ($passwordError): ?>
              <div class="settings-alert error" role="alert"><?php echo htmlspecialchars($passwordError); ?></div>
            <?php endif; ?>

            <form class="settings-password-form" method="post" action="settings.php#security">
              <input type="hidden" name="action" value="change_password">

              <div class="field-group input-group">
                <label for="current-password">Current Password</label>
                <?php renderPasswordField('current-password', 'current_password', [
                  'placeholder' => 'Enter current password',
                  'required' => true,
                  'autocomplete' => 'current-password',
                ]); ?>
              </div>

              <div class="field-row">
                <div class="field-group input-group">
                  <label for="new-password">New Password</label>
                  <?php renderPasswordField('new-password', 'new_password', [
                    'placeholder' => 'Enter new password',
                    'required' => true,
                    'autocomplete' => 'new-password',
                  ]); ?>
                  <div class="password-strength strength-none" aria-live="polite">
                    <div class="password-strength-bar"><span></span></div>
                    <p class="password-strength-text">Use 8+ characters with letters, numbers, or symbols.</p>
                  </div>
                </div>
                <div class="field-group input-group">
                  <label for="confirm-password">Confirm Password</label>
                  <?php renderPasswordField('confirm-password', 'confirm_password', [
                    'placeholder' => 'Confirm new password',
                    'required' => true,
                    'autocomplete' => 'new-password',
                  ]); ?>
                </div>
              </div>

              <button class="btn-primary" type="submit">Update Password</button>
            </form>

            <label class="setting-toggle">
              <div>
                <strong>Two-factor authentication</strong>
                <span>Add an extra layer of account security</span>
              </div>
              <input type="checkbox">
            </label>
          </div>
        </div>

        <div class="panel settings-section danger-zone">
          <div class="panel-head">
            <h3>Account</h3>
          </div>
          <p class="danger-note">Sign out of your session or permanently delete your account and all associated data.</p>
          <div class="danger-actions">
            <button class="btn-secondary" type="button" onclick="window.location.href='../logout.php'">Sign Out</button>
            <button class="btn-danger" type="button">Delete Account</button>
          </div>
        </div>

      </div>

    </main>
  </div>

  <script src="../js/password-toggle.js"></script>
  <script src="../js/signup-validation.js"></script>
  <script>
    (function () {
      // Profile form functionality
      var saveBtn = document.querySelector('.header .btn-primary');
      var profileInputs = document.querySelectorAll('.settings-profile input');

      if (saveBtn && profileInputs.length > 0) {
        saveBtn.addEventListener('click', function () {
          var firstName = document.querySelector('#first-name').value.trim();
          var lastName = document.querySelector('#last-name').value.trim();
          var email = document.querySelector('#email').value.trim();
          var company = document.querySelector('#company') ? document.querySelector('#company').value.trim() : '';
          var workspace = document.querySelector('#workspace') ? document.querySelector('#workspace').value.trim() : '';
          var location = document.querySelector('#location') ? document.querySelector('#location').value.trim() : '';
          var jobTitle = document.querySelector('#role').value.trim();
          var phone = document.querySelector('#phone') ? document.querySelector('#phone').value.trim() : '';

          if (!firstName || !lastName || !email) {
            alert('First name, last name, and email are required.');
            return;
          }

          var formData = new FormData();
          formData.append('action', 'update_profile');
          formData.append('firstName', firstName);
          formData.append('lastName', lastName);
          formData.append('email', email);
          formData.append('company', company);
          formData.append('workspace', workspace);
          formData.append('location', location);
          formData.append('jobTitle', jobTitle);
          formData.append('phone', phone);

          saveBtn.disabled = true;
          saveBtn.textContent = 'Saving...';

          fetch('../api/profile.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
          })
            .then(function (res) {
              return res.json();
            })
            .then(function (data) {
              if (data.success) {
                showNotification('Profile updated successfully!', 'success');
              } else {
                showNotification(data.error || 'Could not update profile.', 'error');
              }
            })
            .catch(function (err) {
              showNotification('An error occurred. Please try again.', 'error');
            })
            .finally(function () {
              saveBtn.disabled = false;
              saveBtn.textContent = 'Save Changes';
            });
        });
      }

      function showNotification(message, type) {
        var existing = document.querySelector('.settings-notification');
        if (existing) existing.remove();

        var notif = document.createElement('div');
        notif.className = 'settings-notification ' + type;
        notif.textContent = message;
        notif.style.cssText = 'position: fixed; top: 20px; right: 20px; padding: 12px 16px; background: ' +
          (type === 'success' ? '#f3faf4' : '#fff5f5') + '; border: 1px solid ' +
          (type === 'success' ? '#b8e0bc' : '#fcc') + '; color: ' +
          (type === 'success' ? '#2e6b34' : '#a33') + '; border-radius: 8px; font-size: 13px; z-index: 9999;';

        document.body.appendChild(notif);

        setTimeout(function () {
          notif.style.opacity = '0';
          notif.style.transition = 'opacity 0.3s ease-out';
          setTimeout(function () {
            notif.remove();
          }, 300);
        }, 3000);
      }

      var form = document.querySelector('.settings-password-form');
      if (!form || !window.SignupValidation) return;

      var newPassword = form.querySelector('#new-password');
      var confirmPassword = form.querySelector('#confirm-password');

      function updateStrength() {
        var group = newPassword.closest('.input-group');
        var meter = group.querySelector('.password-strength');
        var bar = group.querySelector('.password-strength-bar span');
        var label = group.querySelector('.password-strength-text');
        var strength = SignupValidation.getPasswordStrength(newPassword.value);
        meter.classList.remove('strength-none', 'strength-weak', 'strength-medium', 'strength-strong');
        meter.classList.add('strength-' + strength.level);
        var widths = { weak: '33%', medium: '66%', strong: '100%' };
        bar.style.width = widths[strength.level] || '0%';
        label.textContent = strength.level === 'none'
          ? 'Use 8+ characters with letters, numbers, or symbols.'
          : 'Password strength: ' + strength.label;
      }

      newPassword.addEventListener('input', updateStrength);

      form.addEventListener('submit', function (e) {
        if (!SignupValidation.validatePassword(newPassword, true)) {
          e.preventDefault();
          return;
        }
        if (confirmPassword.value !== newPassword.value) {
          e.preventDefault();
          confirmPassword.setCustomValidity('Passwords do not match.');
          confirmPassword.reportValidity();
          return;
        }
        confirmPassword.setCustomValidity('');
      });
      
      // Settings save functionality
      var settingCheckboxes = document.querySelectorAll('.setting-toggle input[type="checkbox"]');
      var settingSelects = document.querySelectorAll('.settings-fields select');
      
      function saveSettingsPrefs() {
        var formData = new FormData();
        formData.append('action', 'update_settings');
        
        // Get all notification checkboxes
        var notifToggles = document.querySelectorAll('.panel.settings-section:nth-of-type(2) .setting-toggle input[type="checkbox"]');
        formData.append('notification_low_stock', notifToggles[0] && notifToggles[0].checked ? 'on' : 'off');
        formData.append('notification_expiry', notifToggles[1] && notifToggles[1].checked ? 'on' : 'off');
        formData.append('notification_fifo', notifToggles[2] && notifToggles[2].checked ? 'on' : 'off');
        formData.append('notification_supplier', notifToggles[3] && notifToggles[3].checked ? 'on' : 'off');
        formData.append('notification_digest', notifToggles[4] && notifToggles[4].checked ? 'on' : 'off');
        
        // Get FIFO preference values
        var expiryWarning = document.querySelector('#expiry-warning');
        var lowStock = document.querySelector('#low-stock');
        var autoRank = document.querySelector('.panel.settings-section:nth-of-type(3) .setting-toggle:nth-of-type(1) input[type="checkbox"]');
        var priorityFlag = document.querySelector('.panel.settings-section:nth-of-type(3) .setting-toggle:nth-of-type(2) input[type="checkbox"]');
        
        formData.append('expiry_warning', expiryWarning ? expiryWarning.value : '7');
        formData.append('low_stock_threshold', lowStock ? lowStock.value : '20');
        formData.append('auto_rank', autoRank && autoRank.checked ? 'on' : 'off');
        formData.append('priority_flag', priorityFlag && priorityFlag.checked ? 'on' : 'off');
        
        fetch('../api/settings.php', {
          method: 'POST',
          body: formData,
          credentials: 'same-origin'
        })
          .then(function (res) { return res.json(); })
          .then(function (data) {
            if (data.success) {
              showNotification('Settings saved successfully!', 'success');
            } else {
              showNotification(data.error || 'Could not save settings.', 'error');
            }
          })
          .catch(function (err) {
            showNotification('An error occurred. Please try again.', 'error');
          });
      }
      
      // Add change listeners to all settings
      settingCheckboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
          setTimeout(saveSettingsPrefs, 300);
        });
      });
      
      settingSelects.forEach(function (select) {
        select.addEventListener('change', function () {
          setTimeout(saveSettingsPrefs, 300);
        });
      });
    })();
  </script>
  <script src="dashboard-ui.js"></script>

</body>
</html>
