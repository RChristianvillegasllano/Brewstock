<?php

require_once __DIR__ . '/db.php';

function settingsFile(): string
{
    return dirname(__DIR__) . '/data/settings.json';
}

function loadSettings(string $ownerId): array
{
    $ownerId = trim($ownerId);
    if ($ownerId === '') {
        return [];
    }

    $file = settingsFile();
    if (!file_exists($file)) {
        return [];
    }

    $data = json_decode(file_get_contents($file), true);
    if (!is_array($data)) {
        return [];
    }

    return $data[$ownerId] ?? [];
}

function saveSettings(string $ownerId, array $settings): bool
{
    $ownerId = trim($ownerId);
    if ($ownerId === '') {
        return false;
    }

    $file = settingsFile();
    $dir = dirname($file);

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $data = [];
    if (file_exists($file)) {
        $loaded = json_decode(file_get_contents($file), true);
        $data = is_array($loaded) ? $loaded : [];
    }

    $data[$ownerId] = $settings;

    return file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT)) !== false;
}

function getSettingValue(string $ownerId, string $key, $default = null)
{
    $settings = loadSettings($ownerId);
    return $settings[$key] ?? $default;
}

function setSettingValue(string $ownerId, string $key, $value): bool
{
    $settings = loadSettings($ownerId);
    $settings[$key] = $value;
    return saveSettings($ownerId, $settings);
}

/**
 * @return array{success: bool, error?: string, settings?: array}
 */
function updateSettings(string $ownerId, array $input): array
{
    $ownerId = trim($ownerId);
    if ($ownerId === '') {
        return ['success' => false, 'error' => 'Not authenticated.'];
    }

    $settings = [
        'notifications' => [
            'low_stock' => isset($input['notification_low_stock']) && $input['notification_low_stock'] === 'on',
            'expiry_warnings' => isset($input['notification_expiry']) && $input['notification_expiry'] === 'on',
            'fifo_updates' => isset($input['notification_fifo']) && $input['notification_fifo'] === 'on',
            'supplier_orders' => isset($input['notification_supplier']) && $input['notification_supplier'] === 'on',
            'weekly_digest' => isset($input['notification_digest']) && $input['notification_digest'] === 'on',
        ],
        'fifo_preferences' => [
            'expiry_warning_days' => (int) ($input['expiry_warning'] ?? 7),
            'low_stock_threshold' => (int) ($input['low_stock_threshold'] ?? 20),
            'auto_rank' => isset($input['auto_rank']) && $input['auto_rank'] === 'on',
            'priority_flag_expiry' => isset($input['priority_flag']) && $input['priority_flag'] === 'on',
        ],
    ];

    if (saveSettings($ownerId, $settings)) {
        return ['success' => true, 'settings' => $settings];
    }

    return ['success' => false, 'error' => 'Could not save settings.'];
}

function getSettingsForOwner(string $ownerId): array
{
    $settings = loadSettings($ownerId);

    $defaults = [
        'notifications' => [
            'low_stock' => true,
            'expiry_warnings' => true,
            'fifo_updates' => true,
            'supplier_orders' => false,
            'weekly_digest' => true,
        ],
        'fifo_preferences' => [
            'expiry_warning_days' => 7,
            'low_stock_threshold' => 20,
            'auto_rank' => true,
            'priority_flag_expiry' => true,
        ],
    ];

    return array_merge($defaults, $settings);
}

function handleSettingsPost(string $ownerId): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_settings') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(updateSettings($ownerId, $_POST));
        exit;
    }
}

function handleSettingsGet(string $ownerId): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        return;
    }

    $action = $_GET['action'] ?? '';

    if ($action === 'get') {
        $settings = getSettingsForOwner($ownerId);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'settings' => $settings]);
        exit;
    }
}
