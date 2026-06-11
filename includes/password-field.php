<?php
/**
 * Password input with show/hide toggle.
 *
 * @param string $id       Input id
 * @param string $name     Input name
 * @param array  $attrs    Extra HTML attributes (placeholder, minlength, required, value, etc.)
 */
function renderPasswordField(string $id, string $name, array $attrs = []): void
{
    $defaults = [
        'type' => 'password',
        'placeholder' => 'Enter your password',
    ];
    $merged = array_merge($defaults, $attrs);
    $attrString = '';
    foreach ($merged as $key => $value) {
        if ($value === true) {
            $attrString .= ' ' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8');
        } elseif ($value !== false && $value !== null && $value !== '') {
            $attrString .= ' ' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8')
                . '="' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '"';
        }
    }
    ?>
    <div class="password-field">
      <input id="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>"
             name="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $attrString; ?>>
      <button type="button" class="password-toggle" aria-label="Show password" aria-pressed="false">
        <span class="password-toggle-icons" aria-hidden="true">
          <svg class="icon-svg stroke icon-eye" viewBox="0 0 24 24">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
            <circle cx="12" cy="12" r="3"/>
          </svg>
          <svg class="icon-svg stroke icon-eye-off" viewBox="0 0 24 24">
            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
            <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
            <line x1="1" y1="1" x2="23" y2="23"/>
          </svg>
        </span>
      </button>
    </div>
    <?php
}
