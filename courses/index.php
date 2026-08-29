<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Courses';
$currentPage = 'courses';

$stmt = $pdo->query("SELECT * FROM courses ORDER BY course_code ASC");
$courses = $stmt->fetchAll();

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
        <h1 class="page-title">Courses</h1>
        <p class="page-subtitle">Manage curriculum courses and credit units</p>
    </div>
    <a href="add.php" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Add Course
    </a>
</div>

<?php if (empty($courses)): ?>
    <div class="empty-state-box">
        <div class="empty-state-icon">
            <i class="bi bi-book" aria-hidden="true"></i>
        </div>
        <div class="empty-state-title">No courses yet</div>
        <div class="empty-state-subtitle">Add curriculum courses to start recording grades for students.</div>
        <div class="d-flex justify-content-center">
            <a href="add.php" class="btn btn-primary d-inline-flex align-items-center gap-1">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> New course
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
                            <th>Code</th>
                            <th>Name</th>
                            <th>Credit Units</th>
                            <th>Department</th>
                            <th>Semester</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $index => $course): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><span class="badge bg-light text-primary border"><?php echo htmlspecialchars($course['course_code']); ?></span></td>
                                <td><strong><?php echo htmlspecialchars($course['course_name']); ?></strong></td>
                                <td><?php echo (int)$course['credit_unit']; ?> units</td>
                                <td><?php echo htmlspecialchars($course['department']); ?></td>
                                <td><?php echo htmlspecialchars($course['semester']); ?></td>
                                <td>
                                    <div class="d-flex gap-1 align-items-center">
                                        <a href="edit.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-outline-secondary" aria-label="Edit course <?php echo htmlspecialchars($course['course_code']); ?>" title="Edit Course">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                        </a>
                                        <form method="POST" action="delete.php" class="d-inline delete-form" data-confirm="Delete this course? This will also delete all associated results.">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete course <?php echo htmlspecialchars($course['course_code']); ?>" title="Delete Course">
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
