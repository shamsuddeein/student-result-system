<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) {
    setFlash('danger', 'Access denied. Administrator privileges required.');
    redirect('../dashboard/index.php');
}

$pageTitle = 'Add User';
$currentPage = 'users';

$errors = [];
$old = [
    'name' => '',
    'email' => '',
    'role' => 'lecturer'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirect('add.php');
    }

    $old['name'] = sanitize($_POST['name'] ?? '');
    $old['email'] = sanitize($_POST['email'] ?? '');
    $old['role'] = sanitize($_POST['role'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate Name
    if (empty($old['name'])) {
        $errors['name'] = 'Full name is required.';
    }

    // Validate Email
    if (empty($old['email']) || !filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'A valid email address is required.';
    } else {
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $checkStmt->execute([$old['email']]);
        if ($checkStmt->fetch()) {
            $errors['email'] = 'This email is already registered.';
        }
    }

    // Validate Password
    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters long.';
    }

    // Validate Role
    $validRoles = ['admin', 'lecturer'];
    if (empty($old['role']) || !in_array($old['role'], $validRoles, true)) {
        $errors['role'] = 'Please select a valid role.';
    }

    if (empty($errors)) {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $insertStmt = $pdo->prepare("
                INSERT INTO users (name, email, password, role)
                VALUES (?, ?, ?, ?)
            ");
            $insertStmt->execute([
                $old['name'],
                $old['email'],
                $hashedPassword,
                $old['role']
            ]);

            setFlash('success', 'User added successfully.');
            redirect('index.php');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors['general'] = 'Failed to add user. Please try again.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="back-link">
        <i class="bi bi-chevron-left" aria-hidden="true"></i> Back to users
    </a>
    <h1 class="page-title mt-1">New user</h1>
</div>

<div class="form-card-container">
    <?php if (isset($errors['general'])): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($errors['general']); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

        <div class="mb-3">
            <label for="name" class="form-label">Full name <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?php echo isset($errors['name']) ? 'is-invalid' : ''; ?>" id="name" name="name" value="<?php echo htmlspecialchars($old['name']); ?>" placeholder="e.g. Dr. Ibrahim Musa" required autofocus>
            <?php if (isset($errors['name'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['name']); ?></span>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email address <span class="text-danger">*</span></label>
            <input type="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" id="email" name="email" value="<?php echo htmlspecialchars($old['email']); ?>" placeholder="e.g. ibrahim.musa@school.edu" required>
            <?php if (isset($errors['email'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['email']); ?></span>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label for="user_password" class="form-label">Password (Min. 8 characters) <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" id="user_password" name="password" minlength="8" placeholder="Enter secure password" required>
                <button class="btn btn-outline-secondary" type="button" onclick="const p = document.getElementById('user_password'); const i = this.querySelector('i'); const isPass = p.type === 'password'; p.type = isPass ? 'text' : 'password'; i.className = isPass ? 'bi bi-eye-slash' : 'bi bi-eye';" aria-label="Toggle password visibility">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
            <?php if (isset($errors['password'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['password']); ?></span>
            <?php endif; ?>
        </div>

        <div class="mb-4">
            <label for="role" class="form-label">User role <span class="text-danger">*</span></label>
            <select class="form-select <?php echo isset($errors['role']) ? 'is-invalid' : ''; ?>" id="role" name="role" required>
                <option value="lecturer" <?php echo ($old['role'] === 'lecturer') ? 'selected' : ''; ?>>Lecturer</option>
                <option value="admin" <?php echo ($old['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
            </select>
            <?php if (isset($errors['role'])): ?>
                <span class="text-danger small"><?php echo htmlspecialchars($errors['role']); ?></span>
            <?php endif; ?>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Create user</button>
        </div>
    </form>
</div>

<?php
include __DIR__ . '/../includes/footer.php';
?>
