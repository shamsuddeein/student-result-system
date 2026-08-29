<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$semester = sanitize($_GET['semester'] ?? '');
$session = sanitize($_GET['session'] ?? '');

if ($studentId <= 0 || empty($semester) || empty($session)) {
    header('Location: ../dashboard/index.php');
    exit;
}

$studentStmt = $pdo->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
$studentStmt->execute([$studentId]);
$student = $studentStmt->fetch();

if (!$student) {
    die('Student record not found.');
}

$resultsStmt = $pdo->prepare("
    SELECT r.score, r.grade, r.grade_point, c.course_code, c.course_name, c.credit_unit
    FROM results r
    JOIN courses c ON r.course_id = c.id
    WHERE r.student_id = ? AND r.semester = ? AND r.session = ?
    ORDER BY c.course_code ASC
");
$resultsStmt->execute([$studentId, $semester, $session]);
$results = $resultsStmt->fetchAll();

$gpa = calculateGPA($results);
$gpaClass = getGPAClass($gpa);
$totalUnits = 0;
foreach ($results as $row) {
    $totalUnits += (int)$row['credit_unit'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Result Slip - <?php echo htmlspecialchars($student['full_name']); ?></title>
    <link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg">
    <link rel="alternate icon" href="../favicon.svg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: #ffffff;
            padding: 2rem;
            color: #212529;
        }
        .institution-name {
            font-size: 1.4rem;
            font-weight: 700;
            text-align: center;
            text-transform: uppercase;
            margin-bottom: 0.2rem;
            color: #1a2d40;
        }
        .system-title {
            text-align: center;
            color: #6c757d;
            font-size: 0.95rem;
            margin-bottom: 1rem;
        }
        .slip-title {
            text-align: center;
            font-size: 1.2rem;
            font-weight: 700;
            margin: 1rem 0;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #1a2d40;
        }
        .info-table td {
            padding: 0.3rem 0.75rem;
        }
        .info-table td:first-child {
            font-weight: 600;
            width: 160px;
            color: #495057;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0.5rem;
            }
            @page {
                margin: 1cm;
            }
        }
    </style>
</head>
<body>

    <p class="institution-name">Kaduna Polytechnic</p>
    <p class="system-title">Student Result Analysis System</p>
    <hr>
    <p class="slip-title">Result Slip</p>

    <table class="info-table table table-borderless mb-3" style="max-width: 500px;">
        <tr>
            <td>Name:</td>
            <td><?php echo htmlspecialchars($student['full_name']); ?></td>
        </tr>
        <tr>
            <td>Reg Number:</td>
            <td><?php echo htmlspecialchars($student['reg_number']); ?></td>
        </tr>
        <tr>
            <td>Department:</td>
            <td><?php echo htmlspecialchars($student['department']); ?></td>
        </tr>
        <tr>
            <td>Level:</td>
            <td><?php echo htmlspecialchars($student['level']); ?></td>
        </tr>
        <tr>
            <td>Semester:</td>
            <td><?php echo htmlspecialchars($semester); ?> Semester</td>
        </tr>
        <tr>
            <td>Session:</td>
            <td><?php echo htmlspecialchars($session); ?></td>
        </tr>
    </table>

    <table class="table table-bordered table-sm">
        <thead class="table-dark">
            <tr>
                <th style="width: 50px;">S/N</th>
                <th>Course Code</th>
                <th>Course Name</th>
                <th class="text-center">Credit Units</th>
                <th class="text-center">Score</th>
                <th class="text-center">Grade</th>
                <th class="text-center">Grade Point</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($results)): ?>
                <tr>
                    <td colspan="7" class="text-center py-3 text-muted">No result records found for this semester/session.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($results as $i => $row): ?>
                    <tr>
                        <td class="text-center"><?php echo $i + 1; ?></td>
                        <td><?php echo htmlspecialchars($row['course_code']); ?></td>
                        <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                        <td class="text-center"><?php echo (int)$row['credit_unit']; ?></td>
                        <td class="text-center"><?php echo htmlspecialchars($row['score']); ?></td>
                        <td class="text-center"><strong><?php echo htmlspecialchars($row['grade']); ?></strong></td>
                        <td class="text-center"><?php echo number_format((float)$row['grade_point'], 1); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="text-end"><strong>Total</strong></td>
                <td class="text-center"><strong><?php echo $totalUnits; ?></strong></td>
                <td colspan="3"></td>
            </tr>
            <tr>
                <td colspan="3" class="text-end"><strong>GPA</strong></td>
                <td colspan="4"><strong><?php echo number_format($gpa, 2); ?> &mdash; <?php echo htmlspecialchars($gpaClass); ?></strong></td>
            </tr>
        </tfoot>
    </table>

    <div class="mt-4 no-print">
        <button onclick="window.print()" class="btn btn-primary btn-sm">Print Result Slip</button>
        <button onclick="window.history.back()" class="btn btn-outline-secondary btn-sm ms-2">Go Back</button>
    </div>

</body>
</html>
