<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/password-field.php';

redirectIfLoggedIn();

$error = null;
$formData = [
    'firstName' => '',
    'lastName' => '',
    'email' => '',
    'company' => '',
    'workspace' => '',
    'location' => '',
    'currency' => '',
    'jobTitle' => '',
    'phone' => '',
    'timezone' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($formData as $field => $value) {
        $formData[$field] = trim($_POST[$field] ?? '');
    }

    $result = registerUser(array_merge($formData, [
        'password' => $_POST['password'] ?? '',
    ]));

    if ($result['success']) {
        header('Location: Dashboard/index.php');
        exit;
    }

    $error = $result['error'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>BrewStock — Sign Up</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cormorant+Garamond:ital,wght@1,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="Styles/Signup-style.css">
  <link rel="stylesheet" href="Styles/auth-password.css">
  <link rel="stylesheet" href="Styles/signup-validation.css">
</head>
<body>

  <div class="container">

    <div class="left-panel">
      <div class="left-content">

        <a href="index.php" class="logo">Brew</a>

        <h1 class="title">Get started with <span>BrewStock</span></h1>

        <p class="subtitle">
          Complete these easy steps to register your account and start managing FIFO inventory.
        </p>

        <div class="steps" id="steps-nav">

          <div class="step active" data-step="1" role="button" tabindex="0">
            <div class="number">1</div>
            <span>Sign up your account</span>
          </div>

          <div class="step" data-step="2" role="button" tabindex="0">
            <div class="number">2</div>
            <span>Set up your workspace</span>
          </div>

          <div class="step" data-step="3" role="button" tabindex="0">
            <div class="number">3</div>
            <span>Set up your profile</span>
          </div>

        </div>
      </div>
    </div>

    <div class="right-panel">

      <div class="form-box">

        <h2 class="form-title" id="form-title">Sign Up Account</h2>

        <p class="form-subtitle" id="form-subtitle">
          Enter your personal data to create your account.
        </p>

        <div class="form-summary-error" id="form-summary-error" role="alert" <?php echo $error ? '' : 'hidden'; ?>>
          <?php echo $error ? htmlspecialchars($error) : ''; ?>
        </div>

        <div class="socials step-only-1" id="socials">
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

        <div class="divider step-only-1" id="divider">or</div>

        <form id="signup-form" action="signup.php" method="post" novalidate>

          <div class="form-step active" data-step="1">
            <div class="row">
              <div class="input-group">
                <label for="first-name">First Name</label>
                <input id="first-name" name="firstName" type="text" placeholder="eg. John" autocomplete="given-name"
                  value="<?php echo htmlspecialchars($formData['firstName']); ?>" required
                  aria-describedby="first-name-feedback">
                <p class="field-feedback" id="first-name-feedback" role="alert"></p>
              </div>
              <div class="input-group">
                <label for="last-name">Last Name</label>
                <input id="last-name" name="lastName" type="text" placeholder="eg. Francisco" autocomplete="family-name"
                  value="<?php echo htmlspecialchars($formData['lastName']); ?>" required
                  aria-describedby="last-name-feedback">
                <p class="field-feedback" id="last-name-feedback" role="alert"></p>
              </div>
            </div>
            <div class="input-group">
              <label for="email">Email</label>
              <input id="email" name="email" type="email" placeholder="eg. john@brewstock.com" autocomplete="email"
                value="<?php echo htmlspecialchars($formData['email']); ?>" required
                aria-describedby="email-feedback">
              <p class="field-feedback" id="email-feedback" role="alert"></p>
            </div>
            <div class="input-group">
              <label for="password">Password</label>
              <?php renderPasswordField('password', 'password', ['minlength' => '8', 'required' => true, 'autocomplete' => 'new-password']); ?>
              <div class="password-strength strength-none" id="password-strength" aria-live="polite">
                <div class="password-strength-bar"><span></span></div>
                <p class="password-strength-text">Use 8+ characters with letters, numbers, or symbols.</p>
              </div>
              <p class="field-feedback" id="password-feedback" role="alert"></p>
            </div>
          </div>

          <div class="form-step" data-step="2">
            <div class="input-group">
              <label for="company">Company / Café Name</label>
              <input id="company" name="company" type="text" placeholder="eg. Brew Corner" value="<?php echo htmlspecialchars($formData['company']); ?>" required aria-describedby="company-feedback">
              <p class="field-feedback" id="company-feedback" role="alert"></p>
            </div>
            <div class="input-group">
              <label for="workspace">Workspace Name</label>
              <input id="workspace" name="workspace" type="text" placeholder="eg. Main Inventory"
                value="<?php echo htmlspecialchars($formData['workspace']); ?>" required aria-describedby="workspace-feedback">
              <p class="field-feedback" id="workspace-feedback" role="alert"></p>
            </div>
            <div class="row">
              <div class="input-group">
                <label for="location">Location</label>
                <input id="location" name="location" type="text" placeholder="eg. Manila"
                  value="<?php echo htmlspecialchars($formData['location']); ?>" required aria-describedby="location-feedback">
                <p class="field-feedback" id="location-feedback" role="alert"></p>
              </div>
              <div class="input-group">
                <label for="currency">Currency</label>
                <input id="currency" name="currency" type="text" placeholder="eg. PHP"
                  value="<?php echo htmlspecialchars($formData['currency']); ?>" required aria-describedby="currency-feedback">
                <p class="field-feedback" id="currency-feedback" role="alert"></p>
              </div>
            </div>
          </div>

          <div class="form-step" data-step="3">
            <div class="input-group">
              <label for="job-title">Job Title</label>
              <input id="job-title" name="jobTitle" type="text" placeholder="eg. Inventory Manager"
                value="<?php echo htmlspecialchars($formData['jobTitle']); ?>" required aria-describedby="job-title-feedback">
              <p class="field-feedback" id="job-title-feedback" role="alert"></p>
            </div>
            <div class="input-group">
              <label for="phone">Phone Number</label>
              <input id="phone" name="phone" type="tel" placeholder="eg. +63 912 345 6789"
                value="<?php echo htmlspecialchars($formData['phone']); ?>" required aria-describedby="phone-feedback">
              <p class="field-feedback" id="phone-feedback" role="alert"></p>
            </div>
            <div class="input-group">
              <label for="timezone">Timezone</label>
              <input id="timezone" name="timezone" type="text" placeholder="eg. Asia/Manila"
                value="<?php echo htmlspecialchars($formData['timezone']); ?>" required aria-describedby="timezone-feedback">
              <p class="field-feedback" id="timezone-feedback" role="alert"></p>
            </div>
          </div>

          <div class="form-actions">
            <button class="back-btn hidden" type="button" id="back-btn">Back</button>
            <button class="signup-btn" type="button" id="action-btn">Next</button>
          </div>

        </form>

        <div class="login-link">
          Already have an account?
          <a href="login.php">Log in</a>
        </div>

      </div>

    </div>

  </div>

  <script src="js/password-toggle.js"></script>
  <script src="js/signup-validation.js"></script>
  <script>
    (function () {
      var TOTAL_STEPS = 3;
      var currentStep = 1;
      var maxReached = 1;

      var stepContent = {
        1: {
          title: 'Sign Up Account',
          subtitle: 'Enter your personal data to create your account.'
        },
        2: {
          title: 'Set Up Workspace',
          subtitle: 'Tell us about your business so we can configure FIFO inventory.'
        },
        3: {
          title: 'Set Up Profile',
          subtitle: 'Add a few details so your team knows who you are.'
        }
      };

      var form = document.getElementById('signup-form');
      var formTitle = document.getElementById('form-title');
      var formSubtitle = document.getElementById('form-subtitle');
      var formSummary = document.getElementById('form-summary-error');
      var socials = document.getElementById('socials');
      var divider = document.getElementById('divider');
      var actionBtn = document.getElementById('action-btn');
      var backBtn = document.getElementById('back-btn');
      var stepEls = document.querySelectorAll('#steps-nav .step');
      var formSteps = document.querySelectorAll('.form-step');

      SignupValidation.bindLiveValidation(form);

      function hideFormSummary() {
        if (formSummary) {
          formSummary.hidden = true;
          formSummary.textContent = '';
        }
      }

      function validateStep(step) {
        var panel = document.querySelector('.form-step[data-step="' + step + '"]');
        if (step === 1) {
          return SignupValidation.validateStep1(form, true);
        }
        return SignupValidation.validateGenericStep(panel, true);
      }

      function updateUI() {
        stepEls.forEach(function (el) {
          var step = Number(el.getAttribute('data-step'));
          el.classList.toggle('active', step === currentStep);
          el.classList.toggle('completed', step < currentStep);
        });

        formSteps.forEach(function (el) {
          var step = Number(el.getAttribute('data-step'));
          el.classList.toggle('active', step === currentStep);
        });

        var content = stepContent[currentStep];
        formTitle.textContent = content.title;
        formSubtitle.textContent = content.subtitle;

        socials.classList.toggle('hidden', currentStep !== 1);
        divider.classList.toggle('hidden', currentStep !== 1);

        backBtn.classList.toggle('hidden', currentStep === 1);
        actionBtn.textContent = currentStep === TOTAL_STEPS ? 'Sign Up' : 'Next';
        actionBtn.type = currentStep === TOTAL_STEPS ? 'submit' : 'button';
      }

      function goToStep(step) {
        if (step < 1 || step > TOTAL_STEPS) return;
        currentStep = step;
        if (step > maxReached) maxReached = step;
        updateUI();
      }

      function nextStep() {
        if (!validateStep(currentStep)) return;
        hideFormSummary();
        if (currentStep < TOTAL_STEPS) {
          goToStep(currentStep + 1);
        }
      }

      function prevStep() {
        if (currentStep > 1) goToStep(currentStep - 1);
      }

      actionBtn.addEventListener('click', function () {
        if (currentStep < TOTAL_STEPS) {
          nextStep();
        }
      });

      backBtn.addEventListener('click', prevStep);

      stepEls.forEach(function (el) {
        function activate() {
          var target = Number(el.getAttribute('data-step'));
          if (target <= maxReached) {
            goToStep(target);
            return;
          }
          if (target > currentStep) {
            if (!validateStep(currentStep)) return;
            maxReached = target;
            goToStep(target);
          }
        }

        el.addEventListener('click', activate);
        el.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            activate();
          }
        });
      });

      form.addEventListener('submit', function (e) {
        hideFormSummary();
        for (var s = 1; s <= TOTAL_STEPS; s++) {
          if (!validateStep(s)) {
            e.preventDefault();
            goToStep(s);
            if (formSummary) {
              formSummary.hidden = false;
              formSummary.textContent = 'Please fix the highlighted fields before signing up.';
            }
            return;
          }
        }
      });

      <?php if ($error): ?>
      goToStep(1);
      maxReached = 3;
      <?php endif; ?>

      updateUI();
    })();
  </script>

</body>
</html>
