(function () {
  document.querySelectorAll('.password-field').forEach(function (wrap) {
    var input = wrap.querySelector('input');
    var toggle = wrap.querySelector('.password-toggle');
    if (!input || !toggle) return;

    function syncToggle() {
      var visible = input.type === 'text';
      toggle.classList.toggle('is-visible', visible);
      toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
      toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    }

    toggle.addEventListener('click', function () {
      input.type = input.type === 'password' ? 'text' : 'password';
      syncToggle();
    });

    syncToggle();
  });
})();
