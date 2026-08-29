<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Edit Result';
$currentPage = 'results';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0 && isset($_POST['result_id'])) {
    $id = (int)$_POST['result_id'];
}

if ($id <= 0) {
    setFlash('danger', 'Invalid result ID.');
    redirect('index.php');
}

$stmt = $pdo->prepare("
    SELECT r.*, s.reg_number, s.full_name, c.course_code, c.course_name
    FROM results r
    JOIN students s ON r.student_id = s.id
    JOIN courses c ON r.course_id = c.id
    WHERE r.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$result = $stmt->fetch();

if (!$result) {
    setFlash('danger', 'Result record not found.');
    redirect('index.php');
}

$errors = [];
$score = (string)$result['score'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirect('edit.php?id=' . $id);
    }

    $scoreInput = trim($_POST['score'] ?? '');
    $score = $scoreInput;

    if ($scoreInput === '' || !is_numeric($scoreInput)) {
        $errors['score'] = 'Score is required and must be numeric.';
    } else {
        $scoreFloat = (float)$scoreInput;
        if ($scoreFloat < 0 || $scoreFloat > 100) {
            $errors['score'] = 'Score must be between 0 and 100.';
        }
    }

    if (empty($errors)) {
        try {
            $gradeInfo = calculateGrade((float)$scoreInput);
            $updateStmt = $pdo->prepare("
                UPDATE results
                SET score = ?, grade = ?, grade_point = ?
                WHERE id = ?
            ");
            $updateStmt->execute([
                (float)$scoreInput,
                $gradeInfo['grade'],
                $gradeInfo['grade_point'],
                $id
            ]);

            setFlash('success', 'Result updated.');
            redirect('index.php');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors['general'] = 'Failed to update result. Please try again.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="back-link">
        <i class="bi bi-chevron-left" aria-hidden="true"></i> Back to results
    </a>
    <h1 class="page-title mt-1">Edit score</h1>
</div>

<div class="form-card-container">
    <?php if (isset($errors['general'])): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($errors['general']); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        <input type="hidden" name="result_id" value="<?php echo $id; ?>">

        <div class="mb-3">
            <label class="form-label text-muted">Student</label>
            <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($result['reg_number'] . ' - ' . $result['full_name']); ?>" readonly>
        </div>

        <div class="mb-3">
            <label class="form-label text-muted">Course</label>
            <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($result['course_code'] . ' - ' . $result['course_name']); ?>" readonly>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label text-muted">Semester</label>
                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($result['semester']); ?> Semester" readonly>
            </div>
            <div class="col-md-6">
                <label class="form-label text-muted">Academic Session</label>
                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($result['session']); ?>" readonly>
            </div>
        </div>

        <div class="mb-4">
            <label for="score-input" class="form-label">Score (0 - 100) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0" max="100" class="form-control <?php echo isset($errors['score']) ? 'is-invalid' : ''; ?>" id="score-input" name="score" value="<?php echo htmlspecialchars($score); ?>" required autofocus>
            <div class="mt-2 small text-muted d-flex align-items-center gap-1">
                <span>Calculated grade:</span>
                <span id="grade-preview" class="badge bg-light text-primary border"><?php echo htmlspecialchars($result['grade']); ?> (<?php echo number_format($result['grade_point'], 1); ?>)</span>
            </div>
            <?php if (isset($errors['score'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['score']); ?></span>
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
