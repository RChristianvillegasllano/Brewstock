<?php

require_once __DIR__ . '/validation.php';

function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    tryAutoLoginFromRemember();
}

function authCookieOptions(int $expires): array
{
    return [
        'expires' => $expires,
        'path' => '/',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function usersFile(): string
{
    return dirname(__DIR__) . '/data/users.json';
}

function getUsers(): array
{
    $file = usersFile();

    if (!file_exists($file)) {
        return [];
    }

    $data = json_decode(file_get_contents($file), true);

    return is_array($data) ? $data : [];
}

function saveUsers(array $users): bool
{
    $dir = dirname(usersFile());

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return file_put_contents(
        usersFile(),
        json_encode(array_values($users), JSON_PRETTY_PRINT)
    ) !== false;
}

function findUserByEmail(string $email): ?array
{
    $email = strtolower(trim($email));

    foreach (getUsers() as $user) {
        if (strtolower($user['email']) === $email) {
            return $user;
        }
    }

    return null;
}

function findUserById(string $id): ?array
{
    foreach (getUsers() as $user) {
        if (($user['id'] ?? '') === $id) {
            return $user;
        }
    }

    return null;
}

function updateUserPasswordHash(string $userId, string $newPassword): bool
{
    $users = getUsers();
    $updated = false;

    foreach ($users as $index => $user) {
        if (($user['id'] ?? '') !== $userId) {
            continue;
        }

        $users[$index]['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        $updated = true;
        break;
    }

    if (!$updated) {
        return false;
    }

    return saveUsers($users);
}

function changeUserPassword(string $userId, string $currentPassword, string $newPassword, string $confirmPassword): array
{
    if ($newPassword !== $confirmPassword) {
        return ['success' => false, 'error' => 'New password and confirmation do not match.'];
    }

    $passwordError = validatePassword($newPassword);
    if ($passwordError !== null) {
        return ['success' => false, 'error' => $passwordError];
    }

    $user = findUserById($userId);
    if (!$user) {
        return ['success' => false, 'error' => 'Account not found.'];
    }

    if (!password_verify($currentPassword, $user['password'])) {
        return ['success' => false, 'error' => 'Your current password is incorrect.'];
    }

    if (password_verify($newPassword, $user['password'])) {
        return ['success' => false, 'error' => 'Choose a new password that is different from your current one.'];
    }

    if (!updateUserPasswordHash($userId, $newPassword)) {
        return ['success' => false, 'error' => 'Unable to update password. Please try again.'];
    }

    return ['success' => true, 'message' => 'Your password has been updated successfully.'];
}

function resetPasswordByEmail(string $email, string $newPassword, string $confirmPassword): array
{
    $email = strtolower(trim($email));

    if ($email === '') {
        return ['success' => false, 'error' => 'Please enter your email address.'];
    }

    $emailError = validateEmailAddress($email);
    if ($emailError !== null) {
        return ['success' => false, 'error' => $emailError];
    }

    if ($newPassword !== $confirmPassword) {
        return ['success' => false, 'error' => 'New password and confirmation do not match.'];
    }

    $passwordError = validatePassword($newPassword);
    if ($passwordError !== null) {
        return ['success' => false, 'error' => $passwordError];
    }

    $user = findUserByEmail($email);
    if (!$user) {
        return ['success' => false, 'error' => 'No account was found with that email address.'];
    }

    if (!updateUserPasswordHash($user['id'], $newPassword)) {
        return ['success' => false, 'error' => 'Unable to reset password. Please try again.'];
    }

    return [
        'success' => true,
        'message' => 'Your password has been reset. You can now log in with your new password.',
    ];
}

function rememberEmailCookieName(): string
{
    return 'brewstock_remember_email';
}

function rememberTokenCookieName(): string
{
    return 'brewstock_remember';
}

function rememberLifetimeSeconds(): int
{
    return 60 * 60 * 24 * 30;
}

function setRememberTokenForUser(string $userId): void
{
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $users = getUsers();
    $updated = false;

    foreach ($users as $index => $user) {
        if (($user['id'] ?? '') !== $userId) {
            continue;
        }

        $users[$index]['rememberTokenHash'] = $hash;
        $updated = true;
        break;
    }

    if ($updated) {
        saveUsers($users);
    }

    setcookie(rememberTokenCookieName(), $token, authCookieOptions(time() + rememberLifetimeSeconds()));
}

function clearRememberTokenForUser(string $userId): void
{
    $users = getUsers();
    $updated = false;

    foreach ($users as $index => $user) {
        if (($user['id'] ?? '') !== $userId) {
            continue;
        }

        unset($users[$index]['rememberTokenHash']);
        $updated = true;
        break;
    }

    if ($updated) {
        saveUsers($users);
    }
}

function findUserByRememberToken(string $token): ?array
{
    if ($token === '') {
        return null;
    }

    $hash = hash('sha256', $token);

    foreach (getUsers() as $user) {
        $stored = $user['rememberTokenHash'] ?? '';
        if ($stored !== '' && hash_equals($stored, $hash)) {
            return $user;
        }
    }

    return null;
}

function clearRememberTokenCookie(): void
{
    setcookie(rememberTokenCookieName(), '', authCookieOptions(time() - 3600));
}

function tryAutoLoginFromRemember(): void
{
    if (!empty($_SESSION['user_id'])) {
        return;
    }

    $token = $_COOKIE[rememberTokenCookieName()] ?? '';
    if ($token === '') {
        return;
    }

    $user = findUserByRememberToken($token);
    if (!$user) {
        clearRememberTokenCookie();
        return;
    }

    loginUserSession($user, true);
    setRememberedEmail($user['email'], true);
}

function getRememberedEmail(): string
{
    $name = rememberEmailCookieName();

    return isset($_COOKIE[$name]) ? trim($_COOKIE[$name]) : '';
}

function setRememberedEmail(string $email, bool $remember): void
{
    $name = rememberEmailCookieName();

    if ($remember && $email !== '') {
        setcookie($name, strtolower($email), authCookieOptions(time() + rememberLifetimeSeconds()));
        return;
    }

    setcookie($name, '', authCookieOptions(time() - 3600));
}

function extendSessionCookie(int $lifetimeSeconds): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $params = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'expires' => time() + $lifetimeSeconds,
        'path' => $params['path'] ?: '/',
        'domain' => $params['domain'] ?? '',
        'secure' => (bool) ($params['secure'] ?? false),
        'httponly' => (bool) ($params['httponly'] ?? true),
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
}

function registerUser(array $data): array
{
    $step1Error = validateSignupStep1($data);
    if ($step1Error !== null) {
        return ['success' => false, 'error' => $step1Error];
    }

    $email = strtolower(trim($data['email'] ?? ''));

    if (findUserByEmail($email)) {
        return ['success' => false, 'error' => 'An account with this email already exists. Please log in or use a different email.'];
    }

    $password = $data['password'] ?? '';

    $required = [
        'firstName' => 'First name',
        'lastName' => 'Last name',
        'company' => 'Company name',
        'workspace' => 'Workspace name',
        'location' => 'Location',
        'currency' => 'Currency',
        'jobTitle' => 'Job title',
        'phone' => 'Phone number',
        'timezone' => 'Timezone',
    ];

    foreach ($required as $field => $label) {
        if (trim($data[$field] ?? '') === '') {
            return ['success' => false, 'error' => $label . ' is required.'];
        }
    }

    $user = [
        'id' => uniqid('user_', true),
        'firstName' => trim($data['firstName']),
        'lastName' => trim($data['lastName']),
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'company' => trim($data['company']),
        'workspace' => trim($data['workspace']),
        'location' => trim($data['location']),
        'currency' => trim($data['currency']),
        'jobTitle' => trim($data['jobTitle']),
        'phone' => trim($data['phone']),
        'timezone' => trim($data['timezone']),
        'createdAt' => date('c'),
    ];

    $users = getUsers();
    $users[] = $user;

    if (!saveUsers($users)) {
        return ['success' => false, 'error' => 'Unable to save account. Please try again.'];
    }

    loginUserSession($user, false);

    return ['success' => true];
}

function loginUser(string $email, string $password, bool $remember = false): array
{
    $user = findUserByEmail($email);

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'error' => 'Invalid email or password.'];
    }

    if ($remember) {
        setRememberTokenForUser($user['id']);
        setRememberedEmail($email, true);
    } else {
        clearRememberTokenForUser($user['id']);
        clearRememberTokenCookie();
        setRememberedEmail($email, false);
    }

    loginUserSession($user, $remember);

    return ['success' => true];
}

function loginUserSession(array $user, bool $remember = false): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if ($remember) {
        $_SESSION['remember_login'] = true;
        extendSessionCookie(rememberLifetimeSeconds());
    } else {
        unset($_SESSION['remember_login']);
    }

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user'] = [
        'id' => $user['id'],
        'firstName' => $user['firstName'],
        'lastName' => $user['lastName'],
        'email' => $user['email'],
        'company' => $user['company'],
        'workspace' => $user['workspace'],
        'location' => $user['location'],
        'currency' => $user['currency'],
        'jobTitle' => $user['jobTitle'],
        'phone' => $user['phone'],
        'timezone' => $user['timezone'],
    ];
}

function getCurrentUser(): ?array
{
    startSession();

    if (!empty($_SESSION['remember_login'])) {
        extendSessionCookie(rememberLifetimeSeconds());
    }

    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return getCurrentUser() !== null;
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ../login.php');
        exit;
    }
}

function redirectIfLoggedIn(): void
{
    if (isLoggedIn()) {
        header('Location: Dashboard/index.php');
        exit;
    }
}

function logoutUser(): void
{
    startSession();

    $userId = $_SESSION['user_id'] ?? null;
    if ($userId) {
        clearRememberTokenForUser($userId);
    }

    clearRememberTokenCookie();
    setRememberedEmail('', false);

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

function setFlash(string $type, string $message): void
{
    startSession();
    $_SESSION['flash_' . $type] = $message;
}

function getFlash(string $type): ?string
{
    startSession();

    if (empty($_SESSION['flash_' . $type])) {
        return null;
    }

    $message = $_SESSION['flash_' . $type];
    unset($_SESSION['flash_' . $type]);

    return $message;
}

function userInitials(?array $user): string
{
    if (!$user) {
        return 'JD';
    }

    $first = strtoupper(substr($user['firstName'], 0, 1));
    $last = strtoupper(substr($user['lastName'], 0, 1));

    return $first . $last;
}

function userFullName(?array $user): string
{
    if (!$user) {
        return 'Jane Doe';
    }

    return trim($user['firstName'] . ' ' . $user['lastName']);
}

function updateUserProfile(string $userId, array $data): array
{
    $user = findUserById($userId);
    if (!$user) {
        return ['success' => false, 'error' => 'User not found.'];
    }

    $firstName = trim($data['firstName'] ?? '');
    $lastName = trim($data['lastName'] ?? '');
    $email = strtolower(trim($data['email'] ?? ''));
    $company = trim($data['company'] ?? '');
    $workspace = trim($data['workspace'] ?? '');
    $location = trim($data['location'] ?? '');
    $jobTitle = trim($data['jobTitle'] ?? '');
    $phone = trim($data['phone'] ?? '');

    if ($firstName === '' || $lastName === '') {
        return ['success' => false, 'error' => 'First and last names are required.'];
    }

    if ($email === '') {
        return ['success' => false, 'error' => 'Email is required.'];
    }

    $emailError = validateEmailAddress($email);
    if ($emailError !== null) {
        return ['success' => false, 'error' => $emailError];
    }

    if ($email !== $user['email']) {
        $existing = findUserByEmail($email);
        if ($existing) {
            return ['success' => false, 'error' => 'This email is already in use by another account.'];
        }
    }

    $users = getUsers();
    $updated = false;

    foreach ($users as $index => $u) {
        if (($u['id'] ?? '') !== $userId) {
            continue;
        }

        $users[$index]['firstName'] = $firstName;
        $users[$index]['lastName'] = $lastName;
        $users[$index]['email'] = $email;
        $users[$index]['company'] = $company;
        $users[$index]['workspace'] = $workspace;
        $users[$index]['location'] = $location;
        $users[$index]['jobTitle'] = $jobTitle;
        $users[$index]['phone'] = $phone;
        $updated = true;
        break;
    }

    if (!$updated) {
        return ['success' => false, 'error' => 'Could not update profile.'];
    }

    if (!saveUsers($users)) {
        return ['success' => false, 'error' => 'Unable to save changes. Please try again.'];
    }

    return ['success' => true, 'message' => 'Profile updated successfully.'];
}
