<?php

require_once __DIR__ . '/db.php';

/**
 * @return array{notification_id: int, type: string, title: string, message: string, is_read: bool, created_at: string, time_ago: string}
 */
function formatNotification(array $row): array
{
    return [
        'notification_id' => (int) $row['notification_id'],
        'type' => $row['type'],
        'title' => $row['title'],
        'message' => $row['message'],
        'is_read' => (bool) $row['is_read'],
        'created_at' => $row['created_at'],
        'time_ago' => formatTimeAgo($row['created_at']),
    ];
}

function formatTimeAgo(string $timestamp): string
{
    $time = strtotime($timestamp);
    if ($time === false) {
        return 'unknown time';
    }

    $diff = time() - $time;

    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        $minutes = (int)($diff / 60);
        return $minutes . ' minute' . ($minutes === 1 ? '' : 's') . ' ago';
    } elseif ($diff < 86400) {
        $hours = (int)($diff / 3600);
        return $hours . ' hour' . ($hours === 1 ? '' : 's') . ' ago';
    } elseif ($diff < 604800) {
        $days = (int)($diff / 86400);
        return $days . ' day' . ($days === 1 ? '' : 's') . ' ago';
    } else {
        return date('M j, Y', $time);
    }
}

/**
 * @return list<array<string, mixed>>
 */
function getNotificationsForOwner(string $ownerId, int $limit = 20): array
{
    $ownerId = trim($ownerId);
    if ($ownerId === '') {
        return [];
    }

    $pdo = getDb();

    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'SELECT notification_id, type, title, message, is_read, created_at
                 FROM USER_NOTIFICATIONS
                 WHERE owner_id = :owner
                 ORDER BY created_at DESC
                 LIMIT :limit'
            );
            $stmt->bindValue(':owner', $ownerId, PDO::PARAM_STR);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();

            $rows = $stmt->fetchAll();
            return array_map('formatNotification', $rows);
        } catch (Throwable $e) {
            return [];
        }
    }

    return [];
}

function getUnreadNotificationCount(string $ownerId): int
{
    $ownerId = trim($ownerId);
    if ($ownerId === '') {
        return 0;
    }

    $pdo = getDb();

    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) as count
                 FROM USER_NOTIFICATIONS
                 WHERE owner_id = :owner AND is_read = FALSE'
            );
            $stmt->execute(['owner' => $ownerId]);
            $row = $stmt->fetch();
            return (int) ($row['count'] ?? 0);
        } catch (Throwable $e) {
            return 0;
        }
    }

    return 0;
}

/**
 * @return array{success: bool, error?: string}
 */
function markNotificationAsRead(string $ownerId, int $notificationId): array
{
    $ownerId = trim($ownerId);
    if ($ownerId === '') {
        return ['success' => false, 'error' => 'Not authenticated.'];
    }

    $pdo = getDb();

    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE USER_NOTIFICATIONS
                 SET is_read = TRUE
                 WHERE notification_id = :id AND owner_id = :owner'
            );
            $stmt->execute(['id' => $notificationId, 'owner' => $ownerId]);
            return ['success' => true];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Could not update notification.'];
        }
    }

    return ['success' => false, 'error' => 'Database not available.'];
}

/**
 * @return array{success: bool, error?: string}
 */
function markAllNotificationsAsRead(string $ownerId): array
{
    $ownerId = trim($ownerId);
    if ($ownerId === '') {
        return ['success' => false, 'error' => 'Not authenticated.'];
    }

    $pdo = getDb();

    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE USER_NOTIFICATIONS
                 SET is_read = TRUE
                 WHERE owner_id = :owner AND is_read = FALSE'
            );
            $stmt->execute(['owner' => $ownerId]);
            return ['success' => true];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Could not update notifications.'];
        }
    }

    return ['success' => false, 'error' => 'Database not available.'];
}

/**
 * @return array{success: bool, error?: string, notification_id?: int}
 */
function createNotification(string $ownerId, string $type, string $title, string $message, ?string $relatedId = null): array
{
    $ownerId = trim($ownerId);
    $type = trim($type);
    $title = trim($title);
    $message = trim($message);

    if ($ownerId === '' || $type === '' || $title === '' || $message === '') {
        return ['success' => false, 'error' => 'Missing required fields.'];
    }

    $pdo = getDb();

    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO USER_NOTIFICATIONS
                 (owner_id, type, title, message, related_id)
                 VALUES (:owner, :type, :title, :message, :related_id)'
            );
            $stmt->execute([
                'owner' => $ownerId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'related_id' => $relatedId,
            ]);

            return ['success' => true, 'notification_id' => (int) $pdo->lastInsertId()];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Could not create notification.'];
        }
    }

    return ['success' => false, 'error' => 'Database not available.'];
}

function handleNotificationPost(string $ownerId): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    if ($action === 'mark_read_all') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(markAllNotificationsAsRead($ownerId));
        exit;
    }

    if ($action === 'mark_read') {
        $notificationId = (int) ($_POST['notification_id'] ?? 0);
        if ($notificationId <= 0) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Invalid notification ID.']);
            exit;
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(markNotificationAsRead($ownerId, $notificationId));
        exit;
    }
}

function handleNotificationGet(string $ownerId): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        return;
    }

    $action = $_GET['action'] ?? '';

    if ($action === 'list') {
        $notifications = getNotificationsForOwner($ownerId, 20);
        $unreadCount = getUnreadNotificationCount($ownerId);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
        ]);
        exit;
    }
}
