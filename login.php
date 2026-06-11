<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/password-field.php';

redirectIfLoggedIn();

$error = null;
$email = '';
$remember = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = !empty($_POST['remember']);

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $result = loginUser($email, $password, $remember);

        if ($result['success']) {
            header('Location: Dashboard/index.php');
            exit;
        }

        $error = $result['error'];
    }
} elseif ($email === '') {
    $email = getRememberedEmail();
    $remember = $email !== '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>BrewStock — Log In</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cormorant+Garamond:ital,wght@1,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="Styles/login-style.css">
  <link rel="stylesheet" href="Styles/auth-password.css">
</head>
<body>

  <div class="container">

    <div class="left-panel">
      <div class="left-content">

        <a href="index.php" class="logo">Brew</a>

        <h1 class="title">Welcome back to <span>BrewStock</span></h1>

        <p class="subtitle">
          Sign in to access your dashboard, track batches, and manage FIFO inventory in real time.
        </p>

        <div class="highlights">

          <div class="highlight">
            <div class="highlight-icon">1</div>
            <span>Batch tracking &amp; expiration alerts</span>
          </div>

          <div class="highlight">
            <div class="highlight-icon">2</div>
            <span>Automated FIFO release queue</span>
          </div>

          <div class="highlight">
            <div class="highlight-icon">3</div>
            <span>Warehouse analytics at a glance</span>
          </div>

        </div>

      </div>
    </div>

    <div class="right-panel">

      <div class="form-box">

        <h2 class="form-title">Log In</h2>

        <p class="form-subtitle">
          Enter your email and password to access your account.
        </p>

        <?php if ($error): ?>
          <div class="form-alert error" role="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="socials">
          <button class="social-btn" type="button" disabled title="Coming soon">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
              <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
              <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
              <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
            </svg>
            Google
          </button>
          <button class="social-btn" type="button" disabled title="Coming soon">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
            </svg>
            Facebook
          </button>
        </div>

        <div class="divider">or</div>

        <form action="login.php" method="post">

          <div class="input-group">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" placeholder="eg. john@brewstock.com"
              value="<?php echo htmlspecialchars($email); ?>" required autocomplete="username">
          </div>

          <div class="input-group">
            <label for="password">Password</label>
            <?php renderPasswordField('password', 'password', ['required' => true, 'autocomplete' => 'current-password']); ?>
          </div>

          <div class="form-row">
            <div class="remember-wrap">
              <label class="remember">
                <input type="checkbox" name="remember" value="1"<?php echo $remember ? ' checked' : ''; ?>>
                Remember me
              </label>
              <span class="remember-hint">Stay signed in for 30 days on this device</span>
            </div>
            <a href="forgot-password.php" class="forgot">Forgot password?</a>
          </div>

          <button class="login-btn" type="submit">Log In</button>

        </form>

        <div class="signup-link">
          Don't have an account?
          <a href="signup.php">Sign up</a>
        </div>

      </div>

    </div>

  </div>

  <script src="js/password-toggle.js"></script>

</body>
</html>
