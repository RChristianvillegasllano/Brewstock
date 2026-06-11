(function () {
  function createEl(tag, className, html) {
    var el = document.createElement(tag);
    if (className) el.className = className;
    if (html != null) el.innerHTML = html;
    return el;
  }

  function getUserData() {
    var body = document.body;
    return {
      name: body.dataset.userName || 'Jane Doe',
      email: body.dataset.userEmail || 'jane.doe@brewstock.com',
      role: body.dataset.userRole || 'Inventory Manager',
      initials: body.dataset.userInitials || 'JD'
    };
  }

  function loadNotifications(callback) {
    fetch('../api/notifications.php?action=list', {
      method: 'GET',
      credentials: 'same-origin'
    })
      .then(function (res) {
        return res.json();
      })
      .then(function (data) {
        if (data.success) {
          callback(data.notifications || [], data.unread_count || 0);
        }
      })
      .catch(function () {
        callback([], 0);
      });
  }

  function formatNotificationHTML(notif) {
    var readClass = notif.is_read ? '' : 'unread';
    return '<div class="notif-item ' + readClass + '" data-notif-id="' + notif.notification_id + '">' +
      '<span class="notif-dot"></span>' +
      '<div>' +
      '<strong>' + escapeHtml(notif.title) + '</strong>' +
      '<span>' + escapeHtml(notif.message) + '</span>' +
      '<time>' + escapeHtml(notif.time_ago) + '</time>' +
      '</div>' +
      '</div>';
  }

  function escapeHtml(text) {
    var div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  function injectUI() {
    var user = getUserData();

    var notifications = createEl('div', 'dropdown-panel notifications-panel');
    notifications.id = 'notifications-panel';
    notifications.hidden = true;
    notifications.innerHTML = '<div class="notif-list"></div>';

    var profile = createEl('div', 'dropdown-panel profile-panel', [
      '<div class="profile-panel-head">',
      '  <span class="avatar avatar-lg">' + user.initials + '</span>',
      '  <div>',
      '    <strong>' + user.name + '</strong>',
      '    <span>' + user.email + '</span>',
      '    <span class="profile-role">' + user.role + '</span>',
      '  </div>',
      '</div>',
      '<div class="profile-links">',
      '  <a href="settings.php">',
      '    <svg viewBox="0 0 24 24"><path d="M12 8a4 4 0 014 4 4 4 0 01-4 4 4 4 0 01-4-4 4 4 0 014-4zm0-6l2.5 2.2a7 7 0 015.5 9.8l-2.1.4a5 5 0 00-9.8 0l-2.1-.4A7 7 0 129.5 4.2L12 2z"/></svg>',
      '    Account Settings',
      '  </a>',
      '  <a href="reports.php">',
      '    <svg viewBox="0 0 24 24"><path d="M7 3h10a2 2 0 012 2v16l-4-2-4 2-4-2-4 2V5a2 2 0 012-2zm2 4h6v2H9V7zm0 4h6v2H9v-2z"/></svg>',
      '    My Reports',
      '  </a>',
      '  <a href="../logout.php">',
      '    <svg viewBox="0 0 24 24"><path d="M10 3h8a2 2 0 012 2v14a2 2 0 01-2 2h-8v-2h8V5h-8V3zM2 12l5-5v3h9v4H7v3l-5-5z"/></svg>',
      '    Sign Out',
      '  </a>',
      '</div>'
    ].join(''));
    profile.id = 'profile-panel';
    profile.hidden = true;

    var modal = createEl('div', 'modal-overlay', [
      '<div class="modal" role="dialog" aria-labelledby="add-product-title" aria-modal="true">',
      '  <div class="modal-head">',
      '    <div>',
      '      <h2 id="add-product-title">Add Product</h2>',
      '      <p>Add a new item to your inventory with batch details.</p>',
      '    </div>',
      '    <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>',
      '  </div>',
      '  <form class="modal-form" id="add-product-form">',
      '    <div class="field-row">',
      '      <div class="field-group">',
      '        <label for="product-name">Product Name</label>',
      '        <input type="text" id="product-name" name="productName" placeholder="e.g. Arabica Coffee Beans" required>',
      '      </div>',
      '      <div class="field-group">',
      '        <label for="product-sku">SKU</label>',
      '        <input type="text" id="product-sku" name="sku" placeholder="e.g. CB-006" required>',
      '      </div>',
      '    </div>',
      '    <div class="field-row">',
      '      <div class="field-group">',
      '        <label for="product-category">Category</label>',
      '        <select id="product-category" name="category" required>',
      '          <option value="">Select category</option>',
      '          <option value="Coffee Beans">Coffee Beans</option>',
      '          <option value="Dairy">Dairy</option>',
      '          <option value="Syrups">Syrups</option>',
      '          <option value="Dry Goods">Dry Goods</option>',
      '          <option value="Packaging">Packaging</option>',
      '        </select>',
      '      </div>',
      '      <div class="field-group">',
      '        <label for="product-batch">Batch ID</label>',
      '        <input type="text" id="product-batch" name="batch" placeholder="e.g. A-120" required>',
      '      </div>',
      '    </div>',
      '    <div class="field-row">',
      '      <div class="field-group">',
      '        <label for="product-qty">Quantity</label>',
      '        <input type="number" id="product-qty" name="quantity" min="1" placeholder="0" required>',
      '      </div>',
      '      <div class="field-group">',
      '        <label for="product-expiry">Expiry Date</label>',
      '        <input type="date" id="product-expiry" name="expiry">',
      '      </div>',
      '    </div>',
      '    <div class="modal-actions">',
      '      <button type="button" class="btn-secondary" data-close-modal>Cancel</button>',
      '      <button type="submit" class="btn-primary">Add Product</button>',
      '    </div>',
      '  </form>',
      '</div>'
    ].join(''));
    modal.id = 'add-product-modal';
    modal.hidden = true;

    document.body.appendChild(notifications);
    document.body.appendChild(profile);
    document.body.appendChild(modal);

    loadNotifications(function (notifList, unreadCount) {
      updateNotificationsPanel(notifList, unreadCount);
    });
  }

  function updateProfilePanel(user) {
    var panel = document.getElementById('profile-panel');
    if (!panel) return;

    var headEl = panel.querySelector('.profile-panel-head');
    if (headEl) {
      headEl.innerHTML = '<span class="avatar avatar-lg">' + user.initials + '</span>' +
        '<div>' +
        '<strong>' + escapeHtml(user.name) + '</strong>' +
        '<span>' + escapeHtml(user.email) + '</span>' +
        '<span class="profile-role">' + escapeHtml(user.role) + '</span>' +
        '</div>';
    }
  }

  function updateNotificationsPanel(notifList, unreadCount) {
    var panel = document.getElementById('notifications-panel');
    var badge = document.querySelector('.notif-badge');
    var notifListEl = panel ? panel.querySelector('.notif-list') : null;

    if (!notifListEl) return;

    if (notifList.length === 0) {
      notifListEl.innerHTML = '<div style="padding: 20px; text-align: center; color: #666;">No notifications</div>';
    } else {
      notifListEl.innerHTML = notifList.map(formatNotificationHTML).join('');
    }

    var headHTML = '<div class="dropdown-head">' +
      '<h4>Notifications</h4>' +
      '<button type="button" class="dropdown-action" data-mark-read>Mark all read</button>' +
      '</div>';

    var headEl = panel.querySelector('.dropdown-head');
    if (headEl) {
      headEl.outerHTML = headHTML;
    } else {
      var head = document.createElement('div');
      head.innerHTML = headHTML;
      notifListEl.parentNode.insertBefore(head.firstChild, notifListEl);
    }

    var footerEl = panel.querySelector('.dropdown-footer');
    if (!footerEl) {
      var footer = document.createElement('a');
      footer.className = 'dropdown-footer';
      footer.href = 'reports.php';
      footer.textContent = 'View all in Reports';
      panel.appendChild(footer);
    }

    if (badge) {
      badge.hidden = unreadCount === 0;
      badge.textContent = unreadCount;
    }
  }

  function closeAllDropdowns() {
    ['notifications-panel', 'profile-panel'].forEach(function (id) {
      var panel = document.getElementById(id);
      var btnId = id === 'notifications-panel' ? 'notifications-btn' : 'profile-btn';
      var btn = document.getElementById(btnId);
      if (panel) panel.hidden = true;
      if (btn) btn.setAttribute('aria-expanded', 'false');
    });
  }

  function toggleDropdown(panelId, btnId) {
    var panel = document.getElementById(panelId);
    var btn = document.getElementById(btnId);
    if (!panel || !btn) return;

    var willOpen = panel.hidden;
    closeAllDropdowns();
    panel.hidden = !willOpen;
    btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
  }

  function openModal(id) {
    var modal = document.getElementById(id);
    if (!modal) return;
    modal.hidden = false;
    document.body.classList.add('modal-open');
    var firstInput = modal.querySelector('input, select');
    if (firstInput) firstInput.focus();
  }

  function closeModal(id) {
    var modal = document.getElementById(id);
    if (!modal) return;
    modal.hidden = true;
    document.body.classList.remove('modal-open');
  }

  function positionDropdown(btn, panel) {
    if (!btn || !panel || panel.hidden) return;
    var rect = btn.getBoundingClientRect();
    panel.style.top = rect.bottom + 8 + 'px';
    panel.style.right = Math.max(16, window.innerWidth - rect.right) + 'px';
  }

  function bindEvents() {
    var notifBtn = document.getElementById('notifications-btn');
    var profileBtn = document.getElementById('profile-btn');
    var addProductBtns = document.querySelectorAll('[data-add-product]');
    var modal = document.getElementById('add-product-modal');
    var form = document.getElementById('add-product-form');
    var badge = document.querySelector('.notif-badge');

    if (notifBtn) {
      notifBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        toggleDropdown('notifications-panel', 'notifications-btn');
        positionDropdown(notifBtn, document.getElementById('notifications-panel'));
      });
    }

    if (profileBtn) {
      profileBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        toggleDropdown('profile-panel', 'profile-btn');
        positionDropdown(profileBtn, document.getElementById('profile-panel'));
      });
    }

    addProductBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        openModal('add-product-modal');
      });
    });

    if (modal) {
      modal.addEventListener('click', function (e) {
        if (e.target === modal || e.target.closest('[data-close-modal]')) {
          closeModal('add-product-modal');
        }
      });
    }

    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();

        var apiUrl = document.body.dataset.inventoryApi || 'inventory.php';
        var submitBtn = form.querySelector('button[type="submit"]');
        var formData = new FormData(form);
        formData.append('action', 'add');

        if (submitBtn) {
          submitBtn.disabled = true;
        }

        fetch(apiUrl, {
          method: 'POST',
          body: formData,
          credentials: 'same-origin'
        })
          .then(function (res) {
            return res.json();
          })
          .then(function (data) {
            if (!data.success) {
              throw new Error(data.error || 'Could not save product.');
            }
            closeModal('add-product-modal');
            form.reset();
            showToast('Product saved. Refreshing inventory…');
            window.setTimeout(function () {
              window.location.reload();
            }, 600);
          })
          .catch(function (err) {
            showToast(err.message || 'Could not save product.');
          })
          .finally(function () {
            if (submitBtn) {
              submitBtn.disabled = false;
            }
          });
      });
    }

    var markRead = document.querySelector('[data-mark-read]');
    if (markRead) {
      markRead.addEventListener('click', function () {
        fetch('../api/notifications.php', {
          method: 'POST',
          body: new URLSearchParams({action: 'mark_read_all'}),
          credentials: 'same-origin',
          headers: {'Content-Type': 'application/x-www-form-urlencoded'}
        })
          .then(function (res) {
            return res.json();
          })
          .then(function (data) {
            if (data.success) {
              loadNotifications(function (notifList, unreadCount) {
                updateNotificationsPanel(notifList, unreadCount);
              });
            }
          })
          .catch(function () {});
      });
    }

    var notifPanel = document.getElementById('notifications-panel');
    if (notifPanel) {
      notifPanel.addEventListener('click', function (e) {
        var notifItem = e.target.closest('.notif-item');
        if (notifItem) {
          var notifId = notifItem.dataset.notifId;
          if (notifId && !notifItem.classList.contains('unread')) return;

          if (notifId) {
            fetch('../api/notifications.php', {
              method: 'POST',
              body: new URLSearchParams({action: 'mark_read', notification_id: notifId}),
              credentials: 'same-origin',
              headers: {'Content-Type': 'application/x-www-form-urlencoded'}
            })
              .then(function (res) {
                return res.json();
              })
              .then(function (data) {
                if (data.success) {
                  notifItem.classList.remove('unread');
                  loadNotifications(function (notifList, unreadCount) {
                    if (badge) {
                      badge.hidden = unreadCount === 0;
                      badge.textContent = unreadCount;
                    }
                  });
                }
              })
              .catch(function () {});
          }
        }
      });
    }

    document.addEventListener('click', function () {
      closeAllDropdowns();
    });

    document.querySelectorAll('.dropdown-panel').forEach(function (panel) {
      panel.addEventListener('click', function (e) {
        e.stopPropagation();
      });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeAllDropdowns();
        closeModal('add-product-modal');
      }
    });

    window.addEventListener('resize', function () {
      positionDropdown(notifBtn, document.getElementById('notifications-panel'));
      positionDropdown(profileBtn, document.getElementById('profile-panel'));
    });
  }

  function showToast(message) {
    var existing = document.querySelector('.dashboard-toast');
    if (existing) existing.remove();

    var toast = createEl('div', 'dashboard-toast', message);
    document.body.appendChild(toast);
    requestAnimationFrame(function () {
      toast.classList.add('visible');
    });
    setTimeout(function () {
      toast.classList.remove('visible');
      setTimeout(function () {
        toast.remove();
      }, 300);
    }, 2800);
  }

  injectUI();
  bindEvents();
})();
