<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Edit Course';
$currentPage = 'courses';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0 && isset($_POST['course_id'])) {
    $id = (int)$_POST['course_id'];
}

if ($id <= 0) {
    setFlash('danger', 'Invalid course ID.');
    redirect('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    setFlash('danger', 'Course not found.');
    redirect('index.php');
}

$errors = [];
$old = [
    'course_code' => $course['course_code'],
    'course_name' => $course['course_name'],
    'credit_unit' => (string)$course['credit_unit'],
    'department' => $course['department'],
    'semester' => $course['semester']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirect('edit.php?id=' . $id);
    }

    $old['course_code'] = strtoupper(sanitize($_POST['course_code'] ?? ''));
    $old['course_name'] = sanitize($_POST['course_name'] ?? '');
    $old['credit_unit'] = trim($_POST['credit_unit'] ?? '');
    $old['department'] = sanitize($_POST['department'] ?? '');
    $old['semester'] = sanitize($_POST['semester'] ?? '');

    // Validation
    if (empty($old['course_code'])) {
        $errors['course_code'] = 'Course code is required.';
    } else {
        $checkStmt = $pdo->prepare("SELECT id FROM courses WHERE course_code = ? AND id != ? LIMIT 1");
        $checkStmt->execute([$old['course_code'], $id]);
        if ($checkStmt->fetch()) {
            $errors['course_code'] = 'Course code already exists.';
        }
    }

    if (empty($old['course_name'])) {
        $errors['course_name'] = 'Course name is required.';
    }

    if ($old['credit_unit'] === '' || !is_numeric($old['credit_unit'])) {
        $errors['credit_unit'] = 'Credit unit is required and must be numeric.';
    } else {
        $creditInt = (int)$old['credit_unit'];
        if ($creditInt < 1 || $creditInt > 6) {
            $errors['credit_unit'] = 'Credit unit must be between 1 and 6.';
        }
    }

    if (empty($old['department'])) {
        $errors['department'] = 'Department is required.';
    }

    $validSemesters = ['First', 'Second'];
    if (empty($old['semester']) || !in_array($old['semester'], $validSemesters, true)) {
        $errors['semester'] = 'Please select a valid semester.';
    }

    if (empty($errors)) {
        try {
            $updateStmt = $pdo->prepare("
                UPDATE courses
                SET course_code = ?, course_name = ?, credit_unit = ?, department = ?, semester = ?
                WHERE id = ?
            ");
            $updateStmt->execute([
                $old['course_code'],
                $old['course_name'],
                (int)$old['credit_unit'],
                $old['department'],
                $old['semester'],
                $id
            ]);

            setFlash('success', 'Course updated.');
            redirect('index.php');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors['general'] = 'Failed to update course. Please try again.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="back-link">
        <i class="bi bi-chevron-left" aria-hidden="true"></i> Back to courses
    </a>
    <h1 class="page-title mt-1">Edit course</h1>
</div>

<div class="form-card-container">
    <?php if (isset($errors['general'])): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($errors['general']); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        <input type="hidden" name="course_id" value="<?php echo $id; ?>">

        <div class="mb-3">
            <label for="course_code" class="form-label">Course code <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?php echo isset($errors['course_code']) ? 'is-invalid' : ''; ?>" id="course_code" name="course_code" value="<?php echo htmlspecialchars($old['course_code']); ?>" placeholder="e.g. COM111" required autofocus>
            <?php if (isset($errors['course_code'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['course_code']); ?></span>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label for="course_name" class="form-label">Course name <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?php echo isset($errors['course_name']) ? 'is-invalid' : ''; ?>" id="course_name" name="course_name" value="<?php echo htmlspecialchars($old['course_name']); ?>" placeholder="e.g. Introduction to Computing" required>
            <?php if (isset($errors['course_name'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['course_name']); ?></span>
            <?php endif; ?>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="credit_unit" class="form-label">Credit units (1 - 6) <span class="text-danger">*</span></label>
                <input type="number" min="1" max="6" class="form-control <?php echo isset($errors['credit_unit']) ? 'is-invalid' : ''; ?>" id="credit_unit" name="credit_unit" value="<?php echo htmlspecialchars($old['credit_unit']); ?>" placeholder="e.g. 3" required>
                <?php if (isset($errors['credit_unit'])): ?>
                    <span class="text-danger small"><?php echo htmlspecialchars($errors['credit_unit']); ?></span>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                <select class="form-select <?php echo isset($errors['semester']) ? 'is-invalid' : ''; ?>" id="semester" name="semester" required>
                    <option value="">Select Semester</option>
                    <option value="First" <?php echo ($old['semester'] === 'First') ? 'selected' : ''; ?>>First</option>
                    <option value="Second" <?php echo ($old['semester'] === 'Second') ? 'selected' : ''; ?>>Second</option>
                </select>
                <?php if (isset($errors['semester'])): ?>
                    <span class="text-danger small"><?php echo htmlspecialchars($errors['semester']); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="mb-4">
            <label for="department" class="form-label">Department <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?php echo isset($errors['department']) ? 'is-invalid' : ''; ?>" id="department" name="department" value="<?php echo htmlspecialchars($old['department']); ?>" placeholder="e.g. Computer Science" required>
            <?php if (isset($errors['department'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['department']); ?></span>
            <?php endif; ?>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save changes</button>
        </div>
    </form>
</div>

<?php
include __DIR__ . '/../includes/footer.php';
?>
