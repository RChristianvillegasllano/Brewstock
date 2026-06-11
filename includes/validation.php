<?php

function validatePersonName(string $name, string $label): ?string
{
    $name = trim($name);

    if ($name === '') {
        return $label . ' is required.';
    }

    if (strlen($name) < 2) {
        return $label . ' must be at least 2 characters long.';
    }

    if (!preg_match("/^[A-Za-z\s\-']+$/u", $name)) {
        return $label . ' can only contain letters, spaces, hyphens, and apostrophes — no numbers or symbols.';
    }

    return null;
}

function validateEmailAddress(string $email): ?string
{
    $email = trim($email);

    if ($email === '') {
        return 'Email address is required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address (for example: name@company.com).';
    }

    return null;
}

/**
 * @return array{level: string, label: string, score: int}
 */
function getPasswordStrength(string $password): array
{
    if ($password === '') {
        return ['level' => 'none', 'label' => '', 'score' => 0];
    }

    $score = 0;

    if (strlen($password) >= 8) {
        $score++;
    }
    if (strlen($password) >= 12) {
        $score++;
    }
    if (preg_match('/[a-z]/', $password)) {
        $score++;
    }
    if (preg_match('/[A-Z]/', $password)) {
        $score++;
    }
    if (preg_match('/[0-9]/', $password)) {
        $score++;
    }
    if (preg_match('/[^A-Za-z0-9]/', $password)) {
        $score++;
    }

    if (strlen($password) < 8) {
        return ['level' => 'weak', 'label' => 'Too short', 'score' => $score];
    }

    if ($score <= 2) {
        return ['level' => 'weak', 'label' => 'Weak', 'score' => $score];
    }

    if ($score <= 4) {
        return ['level' => 'medium', 'label' => 'Fair', 'score' => $score];
    }

    return ['level' => 'strong', 'label' => 'Strong', 'score' => $score];
}

function validatePassword(string $password): ?string
{
    if ($password === '') {
        return 'Password is required.';
    }

    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }

    $strength = getPasswordStrength($password);

    if ($strength['level'] === 'weak') {
        return 'Your password is too weak. Mix uppercase and lowercase letters, add numbers or symbols, or use a longer password.';
    }

    return null;
}

function validateSignupStep1(array $data): ?string
{
    foreach (['firstName' => 'First name', 'lastName' => 'Last name'] as $field => $label) {
        $error = validatePersonName($data[$field] ?? '', $label);
        if ($error !== null) {
            return $error;
        }
    }

    $error = validateEmailAddress($data['email'] ?? '');
    if ($error !== null) {
        return $error;
    }

    return validatePassword($data['password'] ?? '');
}
