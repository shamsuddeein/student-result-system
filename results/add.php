<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Enter Result';
$currentPage = 'results';

// Load students and courses
$studentsStmt = $pdo->query("SELECT id, reg_number, full_name FROM students ORDER BY full_name ASC");
$students = $studentsStmt->fetchAll();

$coursesStmt = $pdo->query("SELECT id, course_code, course_name FROM courses ORDER BY course_code ASC");
$courses = $coursesStmt->fetchAll();

$errors = [];
$old = [
    'student_id' => '',
    'course_id' => '',
    'score' => '',
    'semester' => '',
    'session' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirect('add.php');
    }

    $old['student_id'] = trim($_POST['student_id'] ?? '');
    $old['course_id'] = trim($_POST['course_id'] ?? '');
    $old['score'] = trim($_POST['score'] ?? '');
    $old['semester'] = sanitize($_POST['semester'] ?? '');
    $old['session'] = sanitize($_POST['session'] ?? '');

    // Validate Student ID
    $studentId = (int)$old['student_id'];
    if ($studentId <= 0) {
        $errors['student_id'] = 'Please select a student.';
    }

    // Validate Course ID
    $courseId = (int)$old['course_id'];
    if ($courseId <= 0) {
        $errors['course_id'] = 'Please select a course.';
    }

    // Validate Score
    if ($old['score'] === '' || !is_numeric($old['score'])) {
        $errors['score'] = 'Score is required and must be numeric.';
    } else {
        $scoreFloat = (float)$old['score'];
        if ($scoreFloat < 0 || $scoreFloat > 100) {
            $errors['score'] = 'Score must be between 0 and 100.';
        }
    }

    // Validate Semester
    $validSemesters = ['First', 'Second'];
    if (empty($old['semester']) || !in_array($old['semester'], $validSemesters, true)) {
        $errors['semester'] = 'Please select a valid semester.';
    }

    // Validate Session format (e.g. 2023/2024)
    if (empty($old['session'])) {
        $errors['session'] = 'Academic session is required.';
    } elseif (!preg_match('/^\d{4}\/\d{4}$/', $old['session'])) {
        $errors['session'] = 'Session format must be YYYY/YYYY (e.g. 2023/2024).';
    }

    // Duplicate Check
    if (empty($errors)) {
        $dupStmt = $pdo->prepare("
            SELECT id FROM results
            WHERE student_id = ? AND course_id = ? AND semester = ? AND session = ?
            LIMIT 1
        ");
        $dupStmt->execute([$studentId, $courseId, $old['semester'], $old['session']]);
        if ($dupStmt->fetch()) {
            $errors['duplicate'] = 'Result already entered for this student, course, semester, and session.';
        }
    }

    if (empty($errors)) {
        try {
            $gradeInfo = calculateGrade((float)$old['score']);
            $enteredBy = (int)$_SESSION['user_id'];

            $insertStmt = $pdo->prepare("
                INSERT INTO results (student_id, course_id, score, grade, grade_point, semester, session, entered_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insertStmt->execute([
                $studentId,
                $courseId,
                (float)$old['score'],
                $gradeInfo['grade'],
                $gradeInfo['grade_point'],
                $old['semester'],
                $old['session'],
                $enteredBy
            ]);

            setFlash('success', 'Result entered successfully.');
            redirect('index.php');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors['general'] = 'Failed to save result. Please try again.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="back-link">
        <i class="bi bi-chevron-left" aria-hidden="true"></i> Back to results
    </a>
    <h1 class="page-title mt-1">New result</h1>
</div>

<div class="form-card-container">
    <?php if (isset($errors['general'])): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($errors['general']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($errors['duplicate'])): ?>
        <div class="alert alert-warning" role="alert">
            <?php echo htmlspecialchars($errors['duplicate']); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

        <div class="mb-3">
            <label for="student_id" class="form-label">Student <span class="text-danger">*</span></label>
            <select class="form-select <?php echo isset($errors['student_id']) ? 'is-invalid' : ''; ?>" id="student_id" name="student_id" required autofocus>
                <option value="">Select Student</option>
                <?php foreach ($students as $s): ?>
                    <option value="<?php echo $s['id']; ?>" <?php echo ($old['student_id'] == $s['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($s['reg_number'] . ' - ' . $s['full_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['student_id'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['student_id']); ?></span>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label for="course_id" class="form-label">Course <span class="text-danger">*</span></label>
            <select class="form-select <?php echo isset($errors['course_id']) ? 'is-invalid' : ''; ?>" id="course_id" name="course_id" required>
                <option value="">Select Course</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?php echo $c['id']; ?>" <?php echo ($old['course_id'] == $c['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($c['course_code'] . ' - ' . $c['course_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['course_id'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['course_id']); ?></span>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label for="score-input" class="form-label">Score (0 - 100) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0" max="100" class="form-control <?php echo isset($errors['score']) ? 'is-invalid' : ''; ?>" id="score-input" name="score" value="<?php echo htmlspecialchars($old['score']); ?>" placeholder="e.g. 75.50" required>
            <div class="mt-2 small text-muted d-flex align-items-center gap-1">
                <span>Calculated grade:</span>
                <span id="grade-preview" class="badge bg-light text-primary border">--</span>
            </div>
            <?php if (isset($errors['score'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['score']); ?></span>
            <?php endif; ?>
        </div>

        <div class="row g-3 mb-4">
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

            <div class="col-md-6">
                <label for="session" class="form-label">Academic session <span class="text-danger">*</span></label>
                <input type="text" pattern="\d{4}/\d{4}" class="form-control <?php echo isset($errors['session']) ? 'is-invalid' : ''; ?>" id="session" name="session" value="<?php echo htmlspecialchars($old['session']); ?>" placeholder="e.g. 2023/2024" required>
                <?php if (isset($errors['session'])): ?>
                    <span class="text-danger small"><?php echo htmlspecialchars($errors['session']); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save result</button>
        </div>
    </form>
</div>

<?php
include __DIR__ . '/../includes/footer.php';
?>
