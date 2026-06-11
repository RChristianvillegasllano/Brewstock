<?php
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
$user = getCurrentUser();
$userId = $user['id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $result = updateUserProfile($userId, $_POST);

        if ($result['success']) {
            $_SESSION['user'] = array_merge($user, [
                'firstName' => $_POST['firstName'],
                'lastName' => $_POST['lastName'],
                'email' => $_POST['email'],
                'company' => $_POST['company'],
                'workspace' => $_POST['workspace'],
                'location' => $_POST['location'],
                'jobTitle' => $_POST['jobTitle'],
                'phone' => $_POST['phone'],
            ]);
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result);
        exit;
    }
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => false, 'error' => 'Invalid request.']);
