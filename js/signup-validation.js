(function () {
  var NAME_REGEX = /^[A-Za-z\s\-']+$/;
  var EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  function getPasswordStrength(password) {
    if (!password) {
      return { level: 'none', label: '', score: 0 };
    }

    var score = 0;

    if (password.length >= 8) score++;
    if (password.length >= 12) score++;
    if (/[a-z]/.test(password)) score++;
    if (/[A-Z]/.test(password)) score++;
    if (/[0-9]/.test(password)) score++;
    if (/[^A-Za-z0-9]/.test(password)) score++;

    if (password.length < 8) {
      return { level: 'weak', label: 'Too short', score: score };
    }
    if (score <= 2) {
      return { level: 'weak', label: 'Weak', score: score };
    }
    if (score <= 4) {
      return { level: 'medium', label: 'Fair', score: score };
    }
    return { level: 'strong', label: 'Strong', score: score };
  }

  function getFieldErrorEl(input) {
    var group = input.closest('.input-group');
    if (!group) return null;
    return group.querySelector('.field-feedback');
  }

  function clearFieldError(input) {
    var group = input.closest('.input-group');
    var feedback = getFieldErrorEl(input);
    if (group) group.classList.remove('has-error');
    if (feedback) {
      feedback.textContent = '';
      feedback.classList.remove('is-visible', 'is-hint');
    }
    input.removeAttribute('aria-invalid');
  }

  function showFieldError(input, message) {
    var group = input.closest('.input-group');
    var feedback = getFieldErrorEl(input);
    if (group) group.classList.add('has-error');
    if (feedback) {
      feedback.textContent = message;
      feedback.classList.add('is-visible');
      feedback.classList.remove('is-hint');
    }
    input.setAttribute('aria-invalid', 'true');
  }

  function validateFirstName(input, show) {
    var value = input.value.trim();
    if (!value) {
      if (show) showFieldError(input, 'Please enter your first name.');
      return false;
    }
    if (value.length < 2) {
      if (show) showFieldError(input, 'First name must be at least 2 characters.');
      return false;
    }
    if (!NAME_REGEX.test(value)) {
      if (show) {
        showFieldError(
          input,
          'First name can only use letters, spaces, hyphens, and apostrophes — no numbers or symbols.'
        );
      }
      return false;
    }
    if (show) clearFieldError(input);
    return true;
  }

  function validateLastName(input, show) {
    var value = input.value.trim();
    if (!value) {
      if (show) showFieldError(input, 'Please enter your last name.');
      return false;
    }
    if (value.length < 2) {
      if (show) showFieldError(input, 'Last name must be at least 2 characters.');
      return false;
    }
    if (!NAME_REGEX.test(value)) {
      if (show) {
        showFieldError(
          input,
          'Last name can only use letters, spaces, hyphens, and apostrophes — no numbers or symbols.'
        );
      }
      return false;
    }
    if (show) clearFieldError(input);
    return true;
  }

  function validateEmail(input, show) {
    var value = input.value.trim();
    if (!value) {
      if (show) showFieldError(input, 'Please enter your email address.');
      return false;
    }
    if (!EMAIL_REGEX.test(value)) {
      if (show) {
        showFieldError(input, 'Please enter a valid email (for example: name@company.com).');
      }
      return false;
    }
    if (show) clearFieldError(input);
    return true;
  }

  function updatePasswordStrengthUI(passwordInput) {
    var group = passwordInput.closest('.input-group');
    if (!group) return;

    var meter = group.querySelector('.password-strength');
    var bar = group.querySelector('.password-strength-bar span');
    var label = group.querySelector('.password-strength-text');
    if (!meter || !bar || !label) return;

    var strength = getPasswordStrength(passwordInput.value);
    meter.classList.remove('strength-none', 'strength-weak', 'strength-medium', 'strength-strong');
    meter.classList.add('strength-' + strength.level);

    if (strength.level === 'none') {
      label.textContent = 'Use 8+ characters with letters, numbers, or symbols.';
      bar.style.width = '0%';
      return;
    }

    var widths = { weak: '33%', medium: '66%', strong: '100%' };
    bar.style.width = widths[strength.level] || '0%';
    label.textContent = 'Password strength: ' + strength.label;
  }

  function validatePassword(input, show) {
    var value = input.value;
    var strength = getPasswordStrength(value);

    updatePasswordStrengthUI(input);

    if (!value) {
      if (show) showFieldError(input, 'Please create a password.');
      return false;
    }
    if (value.length < 8) {
      if (show) showFieldError(input, 'Password must be at least 8 characters long.');
      return false;
    }
    if (strength.level === 'weak') {
      if (show) {
        showFieldError(
          input,
          'This password is too weak. Add uppercase letters, numbers, or symbols to strengthen it.'
        );
      }
      return false;
    }
    if (show) clearFieldError(input);
    return true;
  }

  function validateRequired(input, show, emptyMessage) {
    if (input.value.trim()) {
      if (show) clearFieldError(input);
      return true;
    }
    if (show) showFieldError(input, emptyMessage);
    return false;
  }

  function bindLiveValidation(form) {
    var firstName = form.querySelector('#first-name');
    var lastName = form.querySelector('#last-name');
    var email = form.querySelector('#email');
    var password = form.querySelector('#password');

    if (firstName) {
      firstName.addEventListener('input', function () {
        validateFirstName(firstName, firstName.value.trim() !== '');
      });
      firstName.addEventListener('blur', function () {
        validateFirstName(firstName, true);
      });
    }

    if (lastName) {
      lastName.addEventListener('input', function () {
        validateLastName(lastName, lastName.value.trim() !== '');
      });
      lastName.addEventListener('blur', function () {
        validateLastName(lastName, true);
      });
    }

    if (email) {
      email.addEventListener('input', function () {
        validateEmail(email, email.value.trim() !== '');
      });
      email.addEventListener('blur', function () {
        validateEmail(email, true);
      });
    }

    if (password) {
      password.addEventListener('input', function () {
        updatePasswordStrengthUI(password);
        if (password.value) validatePassword(password, true);
        else clearFieldError(password);
      });
      password.addEventListener('blur', function () {
        validatePassword(password, true);
      });
    }
  }

  function validateStep1(form, showErrors) {
    var firstName = form.querySelector('#first-name');
    var lastName = form.querySelector('#last-name');
    var email = form.querySelector('#email');
    var password = form.querySelector('#password');
    var valid = true;

    if (!validateFirstName(firstName, showErrors)) valid = false;
    if (!validateLastName(lastName, showErrors)) valid = false;
    if (!validateEmail(email, showErrors)) valid = false;
    if (!validatePassword(password, showErrors)) valid = false;

    if (!valid && showErrors) {
      var firstInvalid = form.querySelector('.input-group.has-error input');
      if (firstInvalid) firstInvalid.focus();
    }

    return valid;
  }

  function validateGenericStep(panel, showErrors) {
    var inputs = panel.querySelectorAll('input[required]');
    var valid = true;
    var firstBad = null;

    inputs.forEach(function (input) {
      var label = panel.querySelector('label[for="' + input.id + '"]');
      var name = label ? label.textContent.replace(/\s*\*$/, '') : 'This field';
      if (!validateRequired(input, showErrors, 'Please enter your ' + name.toLowerCase() + '.')) {
        valid = false;
        if (!firstBad) firstBad = input;
      }
    });

    if (!valid && showErrors && firstBad) firstBad.focus();
    return valid;
  }

  window.SignupValidation = {
    bindLiveValidation: bindLiveValidation,
    validateStep1: validateStep1,
    validateGenericStep: validateGenericStep,
    getPasswordStrength: getPasswordStrength,
  };
})();
