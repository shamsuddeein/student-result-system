<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

// Fetch summary counts
$totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalCourses = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$totalResults = (int)$pdo->query("SELECT COUNT(*) FROM results")->fetchColumn();

$passCount = (int)$pdo->query("SELECT COUNT(*) FROM results WHERE score >= 45")->fetchColumn();
$passRate = ($totalResults > 0) ? number_format(($passCount / $totalResults) * 100, 1) : '0.0';

// Fetch Top 10 Students by cumulative GPA
$topStudentsStmt = $pdo->query("
    SELECT s.full_name,
           ROUND(SUM(r.grade_point * c.credit_unit) / SUM(c.credit_unit), 2) AS gpa
    FROM results r
    JOIN students s ON r.student_id = s.id
    JOIN courses c ON r.course_id = c.id
    GROUP BY r.student_id, s.full_name
    ORDER BY gpa DESC
    LIMIT 10
");
$topStudents = $topStudentsStmt->fetchAll();

// Fetch Grade Distribution
$gradeDistStmt = $pdo->query("
    SELECT grade, COUNT(*) as count
    FROM results
    GROUP BY grade
    ORDER BY FIELD(grade, 'A', 'B', 'C', 'D', 'F')
");
$gradeDistRaw = $gradeDistStmt->fetchAll();

// Ensure all standard grades exist in order
$gradeMap = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
foreach ($gradeDistRaw as $row) {
    if (isset($gradeMap[$row['grade']])) {
        $gradeMap[$row['grade']] = (int)$row['count'];
    }
}

// Fetch 10 Recent Results
$recentResultsStmt = $pdo->query("
    SELECT r.score, r.grade, r.session, r.semester, r.created_at,
           s.full_name, s.reg_number, c.course_code
    FROM results r
    JOIN students s ON r.student_id = s.id
    JOIN courses c ON r.course_id = c.id
    ORDER BY r.created_at DESC
    LIMIT 10
");
$recentResults = $recentResultsStmt->fetchAll();

// Build Chart Data
$barLabels = array_column($topStudents, 'full_name');
$barData = array_map('floatval', array_column($topStudents, 'gpa'));
$pieLabels = array_keys($gradeMap);
$pieData = array_values($gradeMap);

$barLabelsJson = json_encode($barLabels);
$barDataJson = json_encode($barData);
$pieLabelsJson = json_encode($pieLabels);
$pieDataJson = json_encode($pieData);

$flash = getFlash();

include __DIR__ . '/../includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?> alert-auto-dismiss" role="alert">
        <?php echo htmlspecialchars($flash['message']); ?>
    </div>
<?php endif; ?>

<!-- Dashboard Header Section -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="page-title">Hello, <?php echo htmlspecialchars(strtolower(explode(' ', $_SESSION['user_name'] ?? 'User')[0])); ?></h1>
        <p class="page-subtitle">Overview of student academic results & performance</p>
    </div>
    <div class="d-flex gap-2">
        <a href="../results/add.php" class="btn btn-primary d-inline-flex align-items-center gap-1">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>New Result</span>
        </a>
    </div>
</div>

<!-- Modern Metric Cards (Matching Screenshot) -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="modern-stat-card h-100">
            <div class="modern-stat-icon icon-teal">
                <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
            </div>
            <div>
                <div class="stat-metric-label">Total Students</div>
                <div class="stat-metric-value"><?php echo $totalStudents; ?></div>
                <div class="stat-metric-sub">Registered active</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="modern-stat-card h-100">
            <div class="modern-stat-icon icon-indigo">
                <i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
            </div>
            <div>
                <div class="stat-metric-label">Total Courses</div>
                <div class="stat-metric-value"><?php echo $totalCourses; ?></div>
                <div class="stat-metric-sub">Across curriculum</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="modern-stat-card h-100">
            <div class="modern-stat-icon icon-amber">
                <i class="bi bi-clipboard2-data-fill" aria-hidden="true"></i>
            </div>
            <div>
                <div class="stat-metric-label">Total Results</div>
                <div class="stat-metric-value"><?php echo $totalResults; ?></div>
                <div class="stat-metric-sub">Scores recorded</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="modern-stat-card h-100">
            <div class="modern-stat-icon icon-emerald">
                <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
            </div>
            <div>
                <div class="stat-metric-label">Pass Rate</div>
                <div class="stat-metric-value"><?php echo $passRate; ?>%</div>
                <div class="stat-metric-sub">Scores &ge; 45%</div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Top 10 Students by Cumulative GPA</span>
            </div>
            <div class="card-body">
                <canvas id="barChart" role="img" aria-label="Bar chart displaying top 10 students by GPA"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Grade Distribution</span>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="pieChart" role="img" aria-label="Pie chart showing grade distribution across A, B, C, D, and F"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Results Table Section -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Results</span>
                <a href="../results/index.php" class="btn btn-sm btn-link text-decoration-none p-0 text-primary">View all</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Reg No</th>
                                <th>Student Name</th>
                                <th>Course</th>
                                <th>Score</th>
                                <th>Grade</th>
                                <th>Semester</th>
                                <th>Session</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentResults)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">No result records found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentResults as $row): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($row['reg_number']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($row['course_code']); ?></span></td>
                                        <td><?php echo htmlspecialchars($row['score']); ?></td>
                                        <td>
                                            <span class="badge <?php echo ($row['grade'] === 'F') ? 'bg-danger' : 'bg-primary'; ?>">
                                                <?php echo htmlspecialchars($row['grade']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['semester']); ?></td>
                                        <td><?php echo htmlspecialchars($row['session']); ?></td>
                                        <td><?php echo htmlspecialchars(date('M d, Y', strtotime($row['created_at']))); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const barCtx = document.getElementById('barChart');
    if (barCtx) {
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: <?php echo $barLabelsJson; ?>,
                datasets: [{
                    label: 'GPA',
                    data: <?php echo $barDataJson; ?>,
                    backgroundColor: '#4f46e5',
                    borderRadius: 6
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
                        min: 0,
                        max: 4,
                        ticks: {
                            stepSize: 1
                        },
                        grid: {
                            color: '#f1f5f9'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    const pieCtx = document.getElementById('pieChart');
    if (pieCtx) {
        new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: <?php echo $pieLabelsJson; ?>,
                datasets: [{
                    data: <?php echo $pieDataJson; ?>,
                    backgroundColor: ['#10b981', '#6366f1', '#f59e0b', '#f97316', '#ef4444'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 15
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php
include __DIR__ . '/../includes/footer.php';
?>
