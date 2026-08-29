<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Fetch all students
$stmt = $pdo->query("SELECT reg_number, full_name, department, level, gender, created_at FROM students ORDER BY full_name ASC");
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$filename = 'students_export_' . date('Y-m-d_His') . '.csv';

// Set headers for download
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// Output UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// CSV Header
fputcsv($output, ['Registration Number', 'Full Name', 'Department', 'Level', 'Gender', 'Date Registered']);

// Rows
foreach ($students as $row) {
    fputcsv($output, [
        $row['reg_number'],
        $row['full_name'],
        $row['department'],
        $row['level'],
        $row['gender'],
        $row['created_at']
    ]);
}

fclose($output);
exit;
