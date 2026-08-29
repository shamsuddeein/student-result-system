<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Results';
$currentPage = 'results';

$semester = sanitize($_GET['semester'] ?? '');
$session = sanitize($_GET['session'] ?? '');

$query = "
    SELECT r.id, r.score, r.grade, r.semester, r.session, r.created_at,
           s.reg_number, s.full_name, c.course_code, c.course_name, u.name AS entered_by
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

$query .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$results = $stmt->fetchAll();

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
        <h1 class="page-title">Results</h1>
        <p class="page-subtitle">View and filter student academic marks across semesters</p>
    </div>
    <div class="d-flex gap-2">
        <a href="export.php<?php echo (!empty($semester) || !empty($session)) ? ('?' . http_build_query(['semester' => $semester, 'session' => $session])) : ''; ?>" class="btn btn-outline-secondary btn-sm" aria-label="Export results to CSV" title="Export Results">
            <i class="bi bi-download me-1" aria-hidden="true"></i> Export CSV
        </a>
        <a href="add.php" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Enter Result
        </a>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="semester" class="form-label small text-muted">Semester</label>
                <select name="semester" id="semester" class="form-select form-select-sm">
                    <option value="">All Semesters</option>
                    <option value="First" <?php echo ($semester === 'First') ? 'selected' : ''; ?>>First</option>
                    <option value="Second" <?php echo ($semester === 'Second') ? 'selected' : ''; ?>>Second</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="session" class="form-label small text-muted">Session</label>
                <input type="text" name="session" id="session" class="form-control form-control-sm" placeholder="e.g. 2023/2024" value="<?php echo htmlspecialchars($session); ?>">
            </div>
            <div class="col-md-4 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
                    <i class="bi bi-funnel" aria-hidden="true"></i> Apply Filter
                </button>
                <a href="index.php" class="btn btn-outline-secondary btn-sm">Clear</a>
                <a href="export.php<?php echo (!empty($semester) || !empty($session)) ? ('?' . http_build_query(['semester' => $semester, 'session' => $session])) : ''; ?>" class="btn btn-outline-secondary btn-sm" aria-label="Export results to CSV" title="Export Results">
                    <i class="bi bi-download me-1" aria-hidden="true"></i> Export CSV
                </a>
            </div>
        </form>
    </div>
</div>

<?php if (empty($results)): ?>
    <div class="empty-state-box">
        <div class="empty-state-icon">
            <i class="bi bi-clipboard-data" aria-hidden="true"></i>
        </div>
        <div class="empty-state-title">No results recorded yet</div>
        <div class="empty-state-subtitle">Enter student scores for courses and semesters to see them listed here.</div>
        <div class="d-flex justify-content-center">
            <a href="add.php" class="btn btn-primary d-inline-flex align-items-center gap-1">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> New result
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover datatable w-100 mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Reg No</th>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Score</th>
                            <th>Grade</th>
                            <th>Semester</th>
                            <th>Session</th>
                            <th>Entered By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $index => $row): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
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
                                <td><?php echo htmlspecialchars($row['entered_by']); ?></td>
                                <td>
                                    <div class="d-flex gap-1 align-items-center">
                                        <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-secondary" aria-label="Edit result for <?php echo htmlspecialchars($row['reg_number']); ?>" title="Edit Score">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                        </a>
                                        <form method="POST" action="delete.php" class="d-inline delete-form" data-confirm="Are you sure you want to delete this result record?">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="result_id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete result for <?php echo htmlspecialchars($row['reg_number']); ?>" title="Delete Result">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
include __DIR__ . '/../includes/footer.php';
?>
