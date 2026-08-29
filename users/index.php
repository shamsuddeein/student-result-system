<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) {
    setFlash('danger', 'Access denied. Administrator privileges required.');
    redirect('../dashboard/index.php');
}

$pageTitle = 'Users';
$currentPage = 'users';

$stmt = $pdo->query("SELECT * FROM users ORDER BY name ASC");
$users = $stmt->fetchAll();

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
        <h1 class="page-title">Users</h1>
        <p class="page-subtitle">Manage administrative and academic staff user accounts</p>
    </div>
    <a href="add.php" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
        <i class="bi bi-plus-lg" aria-hidden="true"></i> Add User
    </a>
</div>

<?php if (empty($users)): ?>
    <div class="empty-state-box">
        <div class="empty-state-icon">
            <i class="bi bi-people" aria-hidden="true"></i>
        </div>
        <div class="empty-state-title">No system users yet</div>
        <div class="empty-state-subtitle">Register lecturers or administrators to manage results and students.</div>
        <div class="d-flex justify-content-center">
            <a href="add.php" class="btn btn-primary d-inline-flex align-items-center gap-1">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> New user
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
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $index => $user): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><strong><?php echo htmlspecialchars($user['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="badge <?php echo ($user['role'] === 'admin') ? 'bg-primary' : 'bg-secondary'; ?>">
                                        <?php echo ucfirst(htmlspecialchars($user['role'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ((int)$user['id'] === (int)$_SESSION['user_id']): ?>
                                        <button class="btn btn-sm btn-outline-secondary" disabled aria-label="Cannot delete your own account" title="Cannot delete your own account">
                                            <i class="bi bi-lock" aria-hidden="true"></i> Current
                                        </button>
                                    <?php else: ?>
                                        <form method="POST" action="delete.php" class="d-inline delete-form" data-confirm="Are you sure you want to delete this user?">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete user <?php echo htmlspecialchars($user['name']); ?>" title="Delete User">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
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
