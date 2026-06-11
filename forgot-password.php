<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/password-field.php';

redirectIfLoggedIn();

$error = null;
$success = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $result = resetPasswordByEmail($email, $newPassword, $confirmPassword);

    if ($result['success']) {
        $success = $result['message'];
    } else {
        $error = $result['error'];
    }
} elseif ($email === '') {
    $email = getRememberedEmail();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>BrewStock — Reset Password</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cormorant+Garamond:ital,wght@1,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="Styles/login-style.css">
  <link rel="stylesheet" href="Styles/auth-password.css">
  <link rel="stylesheet" href="Styles/signup-validation.css">
</head>
<body>

  <div class="container">

    <div class="left-panel">
      <div class="left-content">
        <a href="index.php" class="logo">Brew</a>
        <h1 class="title">Reset your <span>password</span></h1>
        <p class="subtitle">
          Enter the email on your account and choose a new password. Your login password will be updated immediately.
        </p>
      </div>
    </div>

    <div class="right-panel">
      <div class="form-box">

        <h2 class="form-title">Forgot Password</h2>
        <p class="form-subtitle">
          Set a new password for your BrewStock account.
        </p>

        <?php if ($success): ?>
          <div class="form-alert success" role="status"><?php echo htmlspecialchars($success); ?></div>
          <a href="login.php" class="login-btn">Back to Log In</a>
        <?php else: ?>

          <?php if ($error): ?>
            <div class="form-alert error" role="alert"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>

          <form action="forgot-password.php" method="post" id="reset-form" novalidate>

            <div class="input-group">
              <label for="email">Account Email</label>
              <input id="email" name="email" type="email" placeholder="eg. john@brewstock.com"
                value="<?php echo htmlspecialchars($email); ?>" required autocomplete="email">
            </div>

            <div class="input-group">
              <label for="new_password">New Password</label>
              <?php renderPasswordField('new_password', 'new_password', ['required' => true, 'autocomplete' => 'new-password']); ?>
              <div class="password-strength strength-none" aria-live="polite">
                <div class="password-strength-bar"><span></span></div>
                <p class="password-strength-text">Use 8+ characters with letters, numbers, or symbols.</p>
              </div>
            </div>

            <div class="input-group">
              <label for="confirm_password">Confirm New Password</label>
              <?php renderPasswordField('confirm_password', 'confirm_password', ['required' => true, 'autocomplete' => 'new-password']); ?>
            </div>

            <button class="login-btn" type="submit">Update Password</button>
          </form>

        <?php endif; ?>

        <div class="signup-link">
          Remember your password?
          <a href="login.php">Log in</a>
        </div>

      </div>
    </div>

  </div>

  <script src="js/password-toggle.js"></script>
  <?php if (!$success): ?>
  <script src="js/signup-validation.js"></script>
  <script>
    (function () {
      var form = document.getElementById('reset-form');
      var newPassword = form.querySelector('#new_password');
      var confirmPassword = form.querySelector('#confirm_password');

      function updateStrength() {
        if (!window.SignupValidation) return;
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
        var valid = SignupValidation.validatePassword(newPassword, true);
        if (confirmPassword.value !== newPassword.value) {
          e.preventDefault();
          confirmPassword.setCustomValidity('Passwords do not match.');
          confirmPassword.reportValidity();
          return;
        }
        confirmPassword.setCustomValidity('');
        if (!valid) e.preventDefault();
      });
    })();
  </script>
  <?php endif; ?>

</body>
</html>
