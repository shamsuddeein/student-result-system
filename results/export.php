<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$semester = sanitize($_GET['semester'] ?? '');
$session = sanitize($_GET['session'] ?? '');

$query = "
    SELECT s.reg_number, s.full_name, s.department,
           c.course_code, c.course_name, c.credit_unit,
           r.score, r.grade, r.grade_point, r.semester, r.session,
           u.name AS entered_by, r.created_at
    FROM results r
    JOIN students s ON r.student_id = s.id
    JOIN courses c ON r.course_id = c.id
    JOIN users u ON r.entered_by = u.id
";

$conditions = [];
$params = [];

if (!empty($semester)) {
    $conditions[] = "r.semester = ?";
    $params[] = $semester;
}

if (!empty($session)) {
    $conditions[] = "r.session = ?";
    $params[] = $session;
}

if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY s.reg_number ASC, r.session ASC, r.semester ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$filename = 'academic_results_export_' . date('Y-m-d_His') . '.csv';

// Set headers for download
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// UTF-8 BOM for Excel
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// CSV Header
fputcsv($output, [
    'Reg Number',
    'Student Name',
    'Department',
    'Course Code',
    'Course Name',
    'Credit Unit',
    'Score',
    'Grade',
    'Grade Point',
    'Semester',
    'Session',
    'Entered By',
    'Date Recorded'
]);

// Rows
foreach ($results as $row) {
    fputcsv($output, [
        $row['reg_number'],
        $row['full_name'],
        $row['department'],
        $row['course_code'],
        $row['course_name'],
        $row['credit_unit'],
        $row['score'],
        $row['grade'],
        $row['grade_point'],
        $row['semester'],
        $row['session'],
        $row['entered_by'],
        $row['created_at']
    ]);
}

fclose($output);
exit;
