<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Analysis';
$currentPage = 'analysis';

// Filters
$department = sanitize($_GET['department'] ?? '');
$level = sanitize($_GET['level'] ?? '');
$semester = sanitize($_GET['semester'] ?? '');
$session = sanitize($_GET['session'] ?? '');

$conditions = [];
$params = [];

if (!empty($department)) {
    $conditions[] = "s.department = ?";
    $params[] = $department;
}

if (!empty($level)) {
    $conditions[] = "s.level = ?";
    $params[] = $level;
}

if (!empty($semester)) {
    $conditions[] = "r.semester = ?";
    $params[] = $semester;
}

if (!empty($session)) {
    $conditions[] = "r.session = ?";
    $params[] = $session;
}

$whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

// 1. Total distinct students
$totalStudentsStmt = $pdo->prepare("
    SELECT COUNT(DISTINCT r.student_id)
    FROM results r
    JOIN students s ON r.student_id = s.id
    $whereClause
");
$totalStudentsStmt->execute($params);
$totalStudents = (int)$totalStudentsStmt->fetchColumn();

// 2. Average score
$avgScoreStmt = $pdo->prepare("
    SELECT AVG(r.score)
    FROM results r
    JOIN students s ON r.student_id = s.id
    $whereClause
");
$avgScoreStmt->execute($params);
$avgScoreRaw = $avgScoreStmt->fetchColumn();
$avgScore = ($avgScoreRaw !== false && $avgScoreRaw !== null) ? number_format((float)$avgScoreRaw, 2) : '0.00';

// 3. Pass count (score >= 45)
$passConditions = array_merge(['r.score >= 45'], $conditions);
$passWhere = 'WHERE ' . implode(' AND ', $passConditions);
$passStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM results r
    JOIN students s ON r.student_id = s.id
    $passWhere
");
$passStmt->execute($params);
$passCount = (int)$passStmt->fetchColumn();

// 4. Fail count (score < 45)
$failConditions = array_merge(['r.score < 45'], $conditions);
$failWhere = 'WHERE ' . implode(' AND ', $failConditions);
$failStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM results r
    JOIN students s ON r.student_id = s.id
    $failWhere
");
$failStmt->execute($params);
$failCount = (int)$failStmt->fetchColumn();

// 5. Grade distribution
$gradeStmt = $pdo->prepare("
    SELECT r.grade, COUNT(*) as count
    FROM results r
    JOIN students s ON r.student_id = s.id
    $whereClause
    GROUP BY r.grade
    ORDER BY FIELD(r.grade, 'A', 'B', 'C', 'D', 'F')
");
$gradeStmt->execute($params);
$gradeRows = $gradeStmt->fetchAll();

$gradeDistMap = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
foreach ($gradeRows as $gRow) {
    if (isset($gradeDistMap[$gRow['grade']])) {
        $gradeDistMap[$gRow['grade']] = (int)$gRow['count'];
    }
}

// 6. Student ranking
$rankingStmt = $pdo->prepare("
    SELECT s.reg_number, s.full_name, s.department, s.level,
           ROUND(SUM(r.grade_point * c.credit_unit) / SUM(c.credit_unit), 2) AS gpa,
           SUM(c.credit_unit) AS total_units
    FROM results r
    JOIN students s ON r.student_id = s.id
    JOIN courses c ON r.course_id = c.id
    $whereClause
    GROUP BY r.student_id, s.reg_number, s.full_name, s.department, s.level
    ORDER BY gpa DESC
");
$rankingStmt->execute($params);
$rankingList = $rankingStmt->fetchAll();

// Chart JSON Data
$gradeDistLabels = array_keys($gradeDistMap);
$gradeDistData = array_values($gradeDistMap);

$gradeDistLabelsJson = json_encode($gradeDistLabels);
$gradeDistDataJson = json_encode($gradeDistData);

$flash = getFlash();

include __DIR__ . '/../includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?> alert-auto-dismiss" role="alert">
        <?php echo htmlspecialchars($flash['message']); ?>
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="page-title">Analysis</h1>
        <p class="page-subtitle">Academic performance breakdown, grade distribution, and student rankings</p>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="department" class="form-label small text-muted">Department</label>
                <input type="text" name="department" id="department" class="form-control form-control-sm" placeholder="e.g. Computer Science" value="<?php echo htmlspecialchars($department); ?>">
            </div>
            <div class="col-md-2">
                <label for="level" class="form-label small text-muted">Level</label>
                <select name="level" id="level" class="form-select form-select-sm">
                    <option value="">All Levels</option>
                    <option value="ND1" <?php echo ($level === 'ND1') ? 'selected' : ''; ?>>ND1</option>
                    <option value="ND2" <?php echo ($level === 'ND2') ? 'selected' : ''; ?>>ND2</option>
                    <option value="HND1" <?php echo ($level === 'HND1') ? 'selected' : ''; ?>>HND1</option>
                    <option value="HND2" <?php echo ($level === 'HND2') ? 'selected' : ''; ?>>HND2</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="semester" class="form-label small text-muted">Semester</label>
                <select name="semester" id="semester" class="form-select form-select-sm">
                    <option value="">All Semesters</option>
                    <option value="First" <?php echo ($semester === 'First') ? 'selected' : ''; ?>>First</option>
                    <option value="Second" <?php echo ($semester === 'Second') ? 'selected' : ''; ?>>Second</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="session" class="form-label small text-muted">Session</label>
                <input type="text" name="session" id="session" class="form-control form-control-sm" placeholder="e.g. 2023/2024" value="<?php echo htmlspecialchars($session); ?>">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Apply</button>
                <a href="analysis.php" class="btn btn-outline-secondary btn-sm">Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="modern-stat-card h-100">
            <div class="modern-stat-icon icon-teal">
                <i class="bi bi-people-fill" aria-hidden="true"></i>
            </div>
            <div>
                <div class="stat-metric-label">Total Students</div>
                <div class="stat-metric-value"><?php echo $totalStudents; ?></div>
                <div class="stat-metric-sub">Evaluated cohort</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="modern-stat-card h-100">
            <div class="modern-stat-icon icon-indigo">
                <i class="bi bi-calculator-fill" aria-hidden="true"></i>
            </div>
            <div>
                <div class="stat-metric-label">Average Score</div>
                <div class="stat-metric-value"><?php echo $avgScore; ?></div>
                <div class="stat-metric-sub">Mean grade mark</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="modern-stat-card h-100">
            <div class="modern-stat-icon icon-emerald">
                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
            </div>
            <div>
                <div class="stat-metric-label">Pass Count</div>
                <div class="stat-metric-value"><?php echo $passCount; ?></div>
                <div class="stat-metric-sub">Score &ge; 45%</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="modern-stat-card h-100">
            <div class="modern-stat-icon icon-amber">
                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
            </div>
            <div>
                <div class="stat-metric-label">Fail Count</div>
                <div class="stat-metric-value"><?php echo $failCount; ?></div>
                <div class="stat-metric-sub">Score &lt; 45%</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        <div class="card h-100">
            <div class="card-header">Grade Count</div>
            <div class="card-body">
                <canvas id="gradeBarChart" role="img" aria-label="Bar chart showing frequency of each grade letter"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card h-100">
            <div class="card-header">Grade Distribution</div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="gradePieChart" role="img" aria-label="Pie chart showing percentage breakdown of grades"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Student Performance Ranking</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover datatable w-100 mb-0">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Reg No</th>
                        <th>Full Name</th>
                        <th>Department</th>
                        <th>Level</th>
                        <th>Total Units</th>
                        <th>GPA</th>
                        <th>Class</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rankingList as $index => $row): ?>
                        <?php
                        $gpaVal = (float)$row['gpa'];
                        $classLabel = getGPAClass($gpaVal);
                        ?>
                        <tr>
                            <td><strong><?php echo $index + 1; ?></strong></td>
                            <td><?php echo htmlspecialchars($row['reg_number']); ?></td>
                            <td><strong><?php echo htmlspecialchars($row['full_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['department']); ?></td>
                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($row['level']); ?></span></td>
                            <td><?php echo (int)$row['total_units']; ?> units</td>
                            <td><strong class="text-primary"><?php echo number_format($gpaVal, 2); ?></strong></td>
                            <td>
                                <span class="badge <?php echo ($gpaVal >= 3.5) ? 'bg-success' : (($gpaVal >= 3.0) ? 'bg-primary' : (($gpaVal >= 2.0) ? 'bg-info text-dark' : (($gpaVal >= 1.0) ? 'bg-warning text-dark' : 'bg-danger'))); ?>">
                                    <?php echo htmlspecialchars($classLabel); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const barCtx = document.getElementById('gradeBarChart');
    if (barCtx) {
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: <?php echo $gradeDistLabelsJson; ?>,
                datasets: [{
                    label: 'Count',
                    data: <?php echo $gradeDistDataJson; ?>,
                    backgroundColor: '#0d6efd'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    }

    const pieCtx = document.getElementById('gradePieChart');
    if (pieCtx) {
        new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: <?php echo $gradeDistLabelsJson; ?>,
                datasets: [{
                    data: <?php echo $gradeDistDataJson; ?>,
                    backgroundColor: ['#198754', '#0d6efd', '#ffc107', '#fd7e14', '#dc3545']
                }]
            },
            options: {
                responsive: true
            }
        });
    }
});
</script>

<?php
include __DIR__ . '/../includes/footer.php';
?>
