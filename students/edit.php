<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Edit Student';
$currentPage = 'students';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0 && isset($_POST['student_id'])) {
    $id = (int)$_POST['student_id'];
}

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

$errors = [];
$old = [
    'reg_number' => $student['reg_number'],
    'full_name' => $student['full_name'],
    'department' => $student['department'],
    'level' => $student['level'],
    'gender' => $student['gender']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirect('edit.php?id=' . $id);
    }

    $old['reg_number'] = sanitize($_POST['reg_number'] ?? '');
    $old['full_name'] = sanitize($_POST['full_name'] ?? '');
    $old['department'] = sanitize($_POST['department'] ?? '');
    $old['level'] = sanitize($_POST['level'] ?? '');
    $old['gender'] = sanitize($_POST['gender'] ?? '');

    // Validation
    if (empty($old['reg_number'])) {
        $errors['reg_number'] = 'Registration number is required.';
    } else {
        $checkStmt = $pdo->prepare("SELECT id FROM students WHERE reg_number = ? AND id != ? LIMIT 1");
        $checkStmt->execute([$old['reg_number'], $id]);
        if ($checkStmt->fetch()) {
            $errors['reg_number'] = 'Registration number already exists.';
        }
    }

    if (empty($old['full_name'])) {
        $errors['full_name'] = 'Full name is required.';
    }

    if (empty($old['department'])) {
        $errors['department'] = 'Department is required.';
    }

    $validLevels = ['ND1', 'ND2', 'HND1', 'HND2'];
    if (empty($old['level']) || !in_array($old['level'], $validLevels, true)) {
        $errors['level'] = 'Please select a valid level.';
    }

    $validGenders = ['Male', 'Female'];
    if (empty($old['gender']) || !in_array($old['gender'], $validGenders, true)) {
        $errors['gender'] = 'Please select a valid gender.';
    }

    if (empty($errors)) {
        try {
            $updateStmt = $pdo->prepare("
                UPDATE students
                SET reg_number = ?, full_name = ?, department = ?, level = ?, gender = ?
                WHERE id = ?
            ");
            $updateStmt->execute([
                $old['reg_number'],
                $old['full_name'],
                $old['department'],
                $old['level'],
                $old['gender'],
                $id
            ]);

            setFlash('success', 'Student updated.');
            redirect('index.php');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors['general'] = 'Failed to update student. Please try again.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="back-link">
        <i class="bi bi-chevron-left" aria-hidden="true"></i> Back to students
    </a>
    <h1 class="page-title mt-1">Edit student</h1>
</div>

<div class="form-card-container">
    <?php if (isset($errors['general'])): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($errors['general']); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        <input type="hidden" name="student_id" value="<?php echo $id; ?>">

        <div class="mb-3">
            <label for="reg_number" class="form-label">Registration number <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?php echo isset($errors['reg_number']) ? 'is-invalid' : ''; ?>" id="reg_number" name="reg_number" value="<?php echo htmlspecialchars($old['reg_number']); ?>" placeholder="e.g. KPT/CS/23/001" required>
            <?php if (isset($errors['reg_number'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['reg_number']); ?></span>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label for="full_name" class="form-label">Full name <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?php echo isset($errors['full_name']) ? 'is-invalid' : ''; ?>" id="full_name" name="full_name" value="<?php echo htmlspecialchars($old['full_name']); ?>" placeholder="e.g. Abubakar Sani Garba" required>
            <?php if (isset($errors['full_name'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['full_name']); ?></span>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label for="department" class="form-label">Department <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?php echo isset($errors['department']) ? 'is-invalid' : ''; ?>" id="department" name="department" value="<?php echo htmlspecialchars($old['department']); ?>" placeholder="e.g. Computer Science" required>
            <?php if (isset($errors['department'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['department']); ?></span>
            <?php endif; ?>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label for="level" class="form-label">Level <span class="text-danger">*</span></label>
                <select class="form-select <?php echo isset($errors['level']) ? 'is-invalid' : ''; ?>" id="level" name="level" required>
                    <option value="">Select Level</option>
                    <option value="ND1" <?php echo ($old['level'] === 'ND1') ? 'selected' : ''; ?>>ND1</option>
                    <option value="ND2" <?php echo ($old['level'] === 'ND2') ? 'selected' : ''; ?>>ND2</option>
                    <option value="HND1" <?php echo ($old['level'] === 'HND1') ? 'selected' : ''; ?>>HND1</option>
                    <option value="HND2" <?php echo ($old['level'] === 'HND2') ? 'selected' : ''; ?>>HND2</option>
                </select>
                <?php if (isset($errors['level'])): ?>
                    <span class="text-danger small"><?php echo htmlspecialchars($errors['level']); ?></span>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
                <select class="form-select <?php echo isset($errors['gender']) ? 'is-invalid' : ''; ?>" id="gender" name="gender" required>
                    <option value="">Select Gender</option>
                    <option value="Male" <?php echo ($old['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo ($old['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                </select>
                <?php if (isset($errors['gender'])): ?>
                    <span class="text-danger small"><?php echo htmlspecialchars($errors['gender']); ?></span>
                <?php endif; ?>
            </div>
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
