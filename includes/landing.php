<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/inventory.php';

function waitlistFile(): string
{
    return dirname(__DIR__) . '/data/waitlist.json';
}

function getWaitlistEntries(): array
{
    $file = waitlistFile();

    if (!file_exists($file)) {
        return [];
    }

    $data = json_decode(file_get_contents($file), true);

    return is_array($data) ? $data : [];
}

function saveWaitlist(array $entries): bool
{
    $dir = dirname(waitlistFile());

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return file_put_contents(
        waitlistFile(),
        json_encode(array_values($entries), JSON_PRETTY_PRINT)
    ) !== false;
}

function findWaitlistByEmail(string $email): ?array
{
    $email = strtolower(trim($email));

    foreach (getWaitlistEntries() as $entry) {
        if (strtolower($entry['email'] ?? '') === $email) {
            return $entry;
        }
    }

    return null;
}

/**
 * @return array{success: bool, error?: string, message?: string}
 */
function submitWaitlist(string $email, string $name = ''): array
{
    $email = strtolower(trim($email));
    $name = trim($name);

    $emailError = validateEmailAddress($email);
    if ($emailError !== null) {
        return ['success' => false, 'error' => $emailError];
    }

    if (findUserByEmail($email)) {
        return [
            'success' => false,
            'error' => 'You already have an account. Please log in instead.',
        ];
    }

    if (findWaitlistByEmail($email)) {
        return [
            'success' => true,
            'message' => 'You are already on the waitlist. We will email you when BrewStock opens for your workspace.',
        ];
    }

    $entries = getWaitlistEntries();
    $entries[] = [
        'id' => uniqid('wait_', true),
        'email' => $email,
        'name' => $name,
        'joinedAt' => date('c'),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
    ];

    if (!saveWaitlist($entries)) {
        return ['success' => false, 'error' => 'Unable to save your request. Please try again.'];
    }

    return [
        'success' => true,
        'message' => 'Thanks for joining the waitlist! We will notify you at ' . $email . ' when early access opens.',
    ];
}

function handleLandingPost(): ?array
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return null;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'waitlist') {
        return submitWaitlist(
            $_POST['email'] ?? '',
            $_POST['name'] ?? ''
        );
    }

    return null;
}

/**
 * Landing context for index.php — only real user/platform data.
 *
 * @return array<string, mixed>
 */
function getLandingPageContext(?array $currentUser): array
{
    $isLoggedIn = $currentUser !== null;
    $ownerId = $currentUser['id'] ?? '';
    $workspace = trim($currentUser['workspace'] ?? '');

    $userInventory = $isLoggedIn ? getInventoryForOwner($ownerId) : [];
    $inventoryStats = computeInventoryStats($userInventory);
    $previewCards = inventoryToLandingCards($userInventory, 5);

    $users = getUsers();
    $workspaces = [];
    foreach ($users as $user) {
        $ws = trim($user['workspace'] ?? '');
        if ($ws !== '') {
            $workspaces[$ws] = true;
        }
    }

    $platformBatches = count(getAllInventoryBatches());

    return [
        'isLoggedIn' => $isLoggedIn,
        'workspaceName' => $workspace !== '' ? $workspace : 'your workspace',
        'previewCards' => $previewCards,
        'previewMode' => $isLoggedIn ? 'user' : 'guest',
        'hasInventory' => count($userInventory) > 0,
        'inventoryStats' => $inventoryStats,
        'platformStats' => [
            'registeredUsers' => count($users),
            'workspaceCount' => max(count($workspaces), count($users) > 0 ? 1 : 0),
            'waitlistCount' => count(getWaitlistEntries()),
            'totalBatches' => $platformBatches,
        ],
        'usingDatabase' => getDb() !== null,
    ];
}

function formatStatNumber(int $value): string
{
    if ($value >= 1000) {
        return number_format($value) . '+';
    }

    return (string) $value;
}
