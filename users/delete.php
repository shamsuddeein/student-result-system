<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) {
    setFlash('danger', 'Access denied.');
    redirect('../dashboard/index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlash('danger', 'Invalid security token.');
    redirect('index.php');
}

$id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;

if ($id <= 0) {
    setFlash('danger', 'Invalid user ID.');
    redirect('index.php');
}

if ($id === (int)$_SESSION['user_id']) {
    setFlash('danger', 'You cannot delete your own account.');
    redirect('index.php');
}

try {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);
    setFlash('success', 'User deleted.');
} catch (PDOException $e) {
    error_log($e->getMessage());
    setFlash('danger', 'Failed to delete user.');
}

redirect('index.php');
