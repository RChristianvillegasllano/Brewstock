<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';

requireLogin();
$user = getCurrentUser();
$ownerId = $user['id'] ?? '';

handleNotificationPost($ownerId);
handleNotificationGet($ownerId);

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => false, 'error' => 'Invalid request.']);
