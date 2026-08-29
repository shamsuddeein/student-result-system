<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'My Profile';
$currentPage = 'profile';

$userId = (int)$_SESSION['user_id'];

// Load current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('danger', 'User profile not found.');
    redirect('../auth/logout.php');
}

// Activity statistics
$resultsCountStmt = $pdo->prepare("SELECT COUNT(*) FROM results WHERE entered_by = ?");
$resultsCountStmt->execute([$userId]);
$resultsEnteredCount = (int)$resultsCountStmt->fetchColumn();

$profileErrors = [];
$passwordErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirect('profile.php');
    }

    $formAction = $_POST['form_action'] ?? '';

    // Handle Profile Update
    if ($formAction === 'update_profile') {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');

        if (empty($name)) {
            $profileErrors['name'] = 'Full name is required.';
        }

        if (empty($email) || !filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            $profileErrors['email'] = 'A valid email address is required.';
        } else {
            $emailCheck = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
            $emailCheck->execute([$email, $userId]);
            if ($emailCheck->fetch()) {
                $profileErrors['email'] = 'This email is already in use by another account.';
            }
        }

        if (empty($profileErrors)) {
            try {
                $updateStmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $updateStmt->execute([$name, $email, $userId]);

                $_SESSION['user_name'] = $name;
                $user['name'] = $name;
                $user['email'] = $email;

                setFlash('success', 'Profile information updated successfully.');
                redirect('profile.php');
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $profileErrors['general'] = 'Failed to update profile. Please try again.';
            }
        }
    }

    // Handle Password Change
    if ($formAction === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword)) {
            $passwordErrors['current_password'] = 'Please enter your current password.';
        } elseif (!password_verify($currentPassword, $user['password'])) {
            $passwordErrors['current_password'] = 'Current password is incorrect.';
        }

        if (empty($newPassword)) {
            $passwordErrors['new_password'] = 'Please enter a new password.';
        } elseif (strlen($newPassword) < 8) {
            $passwordErrors['new_password'] = 'New password must be at least 8 characters long.';
        }

        if ($newPassword !== $confirmPassword) {
            $passwordErrors['confirm_password'] = 'Password confirmation does not match.';
        }

        if (empty($passwordErrors)) {
            try {
                $hashedNewPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $updatePassStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $updatePassStmt->execute([$hashedNewPassword, $userId]);

                // Refresh user password in memory
                $user['password'] = $hashedNewPassword;

                setFlash('success', 'Password changed successfully.');
                redirect('profile.php');
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $passwordErrors['general'] = 'Failed to change password. Please try again.';
            }
        }
    }
}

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
        <h1 class="page-title">Settings</h1>
        <p class="page-subtitle">Manage your account profile information and security password</p>
    </div>
</div>

<div class="row g-4 justify-content-center">
    <div class="col-lg-8">
        <!-- Update Profile Details -->
        <div class="card mb-4">
            <div class="card-header border-bottom-0 pb-0 pt-4 px-4 bg-white">
                <h5 class="fw-bold mb-1 text-dark">Personal information</h5>
                <p class="text-muted small mb-0">Shown on result records and activity logs</p>
            </div>
            <div class="card-body p-4">
                <?php if (isset($profileErrors['general'])): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo htmlspecialchars($profileErrors['general']); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="form_action" value="update_profile">

                    <div class="mb-3">
                        <label for="name" class="form-label">Full name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?php echo isset($profileErrors['name']) ? 'is-invalid' : ''; ?>" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" placeholder="e.g. Administrator" required>
                        <?php if (isset($profileErrors['name'])): ?>
                            <span class="text-danger small"><?php echo htmlspecialchars($profileErrors['name']); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control <?php echo isset($profileErrors['email']) ? 'is-invalid' : ''; ?>" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" placeholder="e.g. admin@school.edu" autocomplete="email" required>
                        <?php if (isset($profileErrors['email'])): ?>
                            <span class="text-danger small"><?php echo htmlspecialchars($profileErrors['email']); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Account role</label>
                        <input type="text" class="form-control bg-light" value="<?php echo ucfirst(htmlspecialchars($user['role'])); ?>" readonly>
                        <div class="form-text small">System roles cannot be self-modified.</div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card" id="change-password">
            <div class="card-header border-bottom-0 pb-0 pt-4 px-4 bg-white">
                <h5 class="fw-bold mb-1 text-dark">Security & Password</h5>
                <p class="text-muted small mb-0">Update your login authentication credentials</p>
            </div>
            <div class="card-body p-4">
                <?php if (isset($passwordErrors['general'])): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo htmlspecialchars($passwordErrors['general']); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="form_action" value="change_password">

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control <?php echo isset($passwordErrors['current_password']) ? 'is-invalid' : ''; ?>" id="current_password" name="current_password" placeholder="Enter current password" autocomplete="current-password" required>
                        <?php if (isset($passwordErrors['current_password'])): ?>
                            <span class="text-danger small"><?php echo htmlspecialchars($passwordErrors['current_password']); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label">New password (min. 8 characters) <span class="text-danger">*</span></label>
                        <input type="password" class="form-control <?php echo isset($passwordErrors['new_password']) ? 'is-invalid' : ''; ?>" id="new_password" name="new_password" minlength="8" placeholder="Enter new password (min. 8 characters)" autocomplete="new-password" required>
                        <?php if (isset($passwordErrors['new_password'])): ?>
                            <span class="text-danger small"><?php echo htmlspecialchars($passwordErrors['new_password']); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Confirm new password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control <?php echo isset($passwordErrors['confirm_password']) ? 'is-invalid' : ''; ?>" id="confirm_password" name="confirm_password" minlength="8" placeholder="Re-type new password to confirm" autocomplete="new-password" required>
                        <?php if (isset($passwordErrors['confirm_password'])): ?>
                            <span class="text-danger small"><?php echo htmlspecialchars($passwordErrors['confirm_password']); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">Update password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
include __DIR__ . '/../includes/footer.php';
?>
