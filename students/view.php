<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Student Profile';
$currentPage = 'students';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    setFlash('danger', 'Invalid student ID.');
    redirect('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    setFlash('danger', 'Student not found.');
    redirect('index.php');
}

$resultsStmt = $pdo->prepare("
    SELECT r.id, r.score, r.grade, r.grade_point, r.semester, r.session,
           c.course_code, c.course_name, c.credit_unit
    FROM results r
    JOIN courses c ON r.course_id = c.id
    WHERE r.student_id = ?
    ORDER BY r.session ASC, r.semester ASC, c.course_code ASC
");
$resultsStmt->execute([$id]);
$results = $resultsStmt->fetchAll();

// Group results by session and semester
$grouped = [];
foreach ($results as $r) {
    $grouped[$r['session']][$r['semester']][] = $r;
}

// Prepare chart data
$chartLabels = array_column($results, 'course_code');
$chartData = array_map('floatval', array_column($results, 'score'));

$chartLabelsJson = json_encode($chartLabels);
$chartDataJson = json_encode($chartData);

$flash = getFlash();

include __DIR__ . '/../includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?> alert-auto-dismiss" role="alert">
        <?php echo htmlspecialchars($flash['message']); ?>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Student Information</span>
                <a href="edit.php?id=<?php echo $id; ?>" class="btn btn-sm btn-outline-secondary" title="Edit Student">
                    <i class="bi bi-pencil"></i> Edit
                </a>
            </div>
            <div class="card-body">
                <table class="table table-borderless table-sm mb-0">
                    <tr>
                        <th class="text-muted" style="width: 40%;">Reg No:</th>
                        <td><strong><?php echo htmlspecialchars($student['reg_number']); ?></strong></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Full Name:</th>
                        <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Department:</th>
                        <td><?php echo htmlspecialchars($student['department']); ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Level:</th>
                        <td><?php echo htmlspecialchars($student['level']); ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Gender:</th>
                        <td><?php echo htmlspecialchars($student['gender']); ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card h-100">
            <div class="card-header">Academic Performance Summary</div>
            <div class="card-body">
                <?php if (empty($grouped)): ?>
                    <p class="text-muted mb-0">No academic results recorded yet.</p>
                <?php else: ?>
                    <div class="row g-2">
                        <?php foreach ($grouped as $sessionName => $semesters): ?>
                            <?php foreach ($semesters as $semesterName => $rows): ?>
                                <?php
                                $gpa = calculateGPA($rows);
                                $gpaClass = getGPAClass($gpa);
                                ?>
                                <div class="col-md-6">
                                    <div class="p-3 border rounded bg-light">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold"><?php echo htmlspecialchars($sessionName); ?> &bull; <?php echo htmlspecialchars($semesterName); ?> Sem</span>
                                            <a href="../reports/print_result.php?student_id=<?php echo $id; ?>&semester=<?php echo urlencode($semesterName); ?>&session=<?php echo urlencode($sessionName); ?>" target="_blank" class="btn btn-outline-secondary btn-sm" title="Print Slip">
                                                <i class="bi bi-printer"></i> Slip
                                            </a>
                                        </div>
                                        <div class="small text-muted">GPA: <span class="fw-bold text-dark"><?php echo number_format($gpa, 2); ?></span> (<?php echo htmlspecialchars($gpaClass); ?>)</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Course Results</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover datatable w-100 mb-0">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Credit Units</th>
                        <th>Score</th>
                        <th>Grade</th>
                        <th>Semester</th>
                        <th>Session</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $row): ?>
                        <tr>
                            <td><span class="badge bg-light text-primary border"><?php echo htmlspecialchars($row['course_code']); ?></span></td>
                            <td><strong><?php echo htmlspecialchars($row['course_name']); ?></strong></td>
                            <td><?php echo (int)$row['credit_unit']; ?> units</td>
                            <td><?php echo htmlspecialchars($row['score']); ?></td>
                            <td>
                                <span class="badge <?php echo ($row['grade'] === 'F') ? 'bg-danger' : 'bg-primary'; ?>">
                                    <?php echo htmlspecialchars($row['grade']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($row['semester']); ?></td>
                            <td><?php echo htmlspecialchars($row['session']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Performance Trend (Scores by Course)</div>
    <div class="card-body">
        <?php if (!empty($chartLabels)): ?>
            <canvas id="scoreChart"></canvas>
        <?php else: ?>
            <p class="text-muted mb-0">No course data available to display chart.</p>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($chartLabels)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('scoreChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo $chartLabelsJson; ?>,
                datasets: [{
                    label: 'Score',
                    data: <?php echo $chartDataJson; ?>,
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    tension: 0.3,
                    fill: false
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        min: 0,
                        max: 100
                    }
                }
            }
        });
    }
});
</script>
<?php endif; ?>

<?php
include __DIR__ . '/../includes/footer.php';
?>
