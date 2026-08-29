<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Students';
$currentPage = 'students';

$stmt = $pdo->query("SELECT * FROM students ORDER BY full_name ASC");
$students = $stmt->fetchAll();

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
        <h1 class="page-title">Students</h1>
        <p class="page-subtitle">Manage registered polytechnic students and their records</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="export.php" class="btn btn-outline-secondary btn-sm" aria-label="Export students to CSV">
            <i class="bi bi-download me-1" aria-hidden="true"></i> Export CSV
        </a>
        <a href="import.php" class="btn btn-outline-primary btn-sm" aria-label="Import students from CSV">
            <i class="bi bi-upload me-1" aria-hidden="true"></i> Import CSV
        </a>
        <a href="add.php" class="btn btn-primary btn-sm" aria-label="Add new student">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Add Student
        </a>
    </div>
</div>

<?php if (empty($students)): ?>
    <div class="empty-state-box">
        <div class="empty-state-icon">
            <i class="bi bi-people" aria-hidden="true"></i>
        </div>
        <div class="empty-state-title">No students yet</div>
        <div class="empty-state-subtitle">Register your first student or import via CSV to begin managing records.</div>
        <div class="d-flex justify-content-center gap-2">
            <a href="add.php" class="btn btn-primary d-inline-flex align-items-center gap-1">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> New student
            </a>
            <a href="import.php" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1">
                <i class="bi bi-upload" aria-hidden="true"></i> Import CSV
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
                            <th>Reg Number</th>
                            <th>Full Name</th>
                            <th>Department</th>
                            <th>Level</th>
                            <th>Gender</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $index => $student): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><strong><?php echo htmlspecialchars($student['reg_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['department']); ?></td>
                                <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($student['level']); ?></span></td>
                                <td><?php echo htmlspecialchars($student['gender']); ?></td>
                                <td>
                                    <div class="d-flex gap-1 align-items-center">
                                        <a href="view.php?id=<?php echo $student['id']; ?>" class="btn btn-sm btn-outline-primary" aria-label="View profile of <?php echo htmlspecialchars($student['full_name']); ?>" title="View Profile">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $student['id']; ?>" class="btn btn-sm btn-outline-secondary" aria-label="Edit student <?php echo htmlspecialchars($student['full_name']); ?>" title="Edit Student">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                        </a>
                                        <form method="POST" action="delete.php" class="d-inline delete-form" data-confirm="Delete this student? This will also delete all their results.">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete student <?php echo htmlspecialchars($student['full_name']); ?>" title="Delete Student">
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
