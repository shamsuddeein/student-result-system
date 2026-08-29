<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlash('danger', 'Invalid request.');
    redirect('index.php');
}

$id = isset($_POST['result_id']) ? (int)$_POST['result_id'] : 0;

if ($id > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM results WHERE id = ?");
        $stmt->execute([$id]);
        setFlash('success', 'Result deleted.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        setFlash('danger', 'Failed to delete result.');
    }
} else {
    setFlash('danger', 'Invalid result ID.');
}

redirect('index.php');
