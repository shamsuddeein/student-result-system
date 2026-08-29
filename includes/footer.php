    </main>
</div>

<!-- Mobile Bottom App Bar (Ausad Style) -->
<nav class="mobile-bottom-nav d-lg-none" aria-label="Mobile Navigation">
    <a href="../dashboard/index.php" class="mobile-nav-item <?php echo ($currentPage === 'dashboard') ? 'active' : ''; ?>">
        <i class="bi <?php echo ($currentPage === 'dashboard') ? 'bi-house-door-fill' : 'bi-house-door'; ?>" aria-hidden="true"></i>
        <span>Home</span>
    </a>
    <a href="../students/index.php" class="mobile-nav-item <?php echo ($currentPage === 'students') ? 'active' : ''; ?>">
        <i class="bi <?php echo ($currentPage === 'students') ? 'bi-people-fill' : 'bi-people'; ?>" aria-hidden="true"></i>
        <span>Students</span>
    </a>
    <div class="mobile-fab-wrapper">
        <button type="button" class="mobile-fab-btn" data-bs-toggle="modal" data-bs-target="#quickActionModal" aria-label="Open quick actions menu">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
        </button>
    </div>
    <a href="../results/index.php" class="mobile-nav-item <?php echo ($currentPage === 'results') ? 'active' : ''; ?>">
        <i class="bi <?php echo ($currentPage === 'results') ? 'bi-file-earmark-text-fill' : 'bi-file-earmark-text'; ?>" aria-hidden="true"></i>
        <span>Results</span>
    </a>
    <button type="button" class="mobile-nav-item border-0 bg-transparent <?php echo in_array($currentPage, ['courses', 'analysis', 'users', 'profile']) ? 'active' : ''; ?>" data-bs-toggle="offcanvas" data-bs-target="#mobileMoreDrawer" aria-controls="mobileMoreDrawer" aria-label="Open more menu">
        <i class="bi bi-three-dots" aria-hidden="true"></i>
        <span>More</span>
    </button>
</nav>

<!-- Mobile Quick Action Modal (FAB +) -->
<div class="modal fade" id="quickActionModal" tabindex="-1" aria-labelledby="quickActionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow" style="border-radius: 16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-dark" id="quickActionModalLabel">Quick Actions</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-3">
                <div class="d-grid gap-2">
                    <a href="../results/add.php" class="btn btn-primary text-start d-flex align-items-center gap-2 py-2">
                        <i class="bi bi-file-earmark-plus fs-5" aria-hidden="true"></i>
                        <span>New Result</span>
                    </a>
                    <a href="../students/add.php" class="btn btn-outline-secondary text-start d-flex align-items-center gap-2 py-2">
                        <i class="bi bi-person-plus fs-5 text-primary" aria-hidden="true"></i>
                        <span>New Student</span>
                    </a>
                    <a href="../courses/add.php" class="btn btn-outline-secondary text-start d-flex align-items-center gap-2 py-2">
                        <i class="bi bi-journal-plus fs-5 text-primary" aria-hidden="true"></i>
                        <span>New Course</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Mobile More Offcanvas Drawer -->
<div class="offcanvas offcanvas-bottom" tabindex="-1" id="mobileMoreDrawer" aria-labelledby="mobileMoreDrawerLabel" style="border-top-left-radius: 20px; border-top-right-radius: 20px; height: auto; max-height: 80vh;">
    <div class="offcanvas-header border-bottom py-3">
        <h6 class="offcanvas-title fw-bold text-dark" id="mobileMoreDrawerLabel">Navigation Menu</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-3">
        <div class="list-group list-group-flush">
            <a href="../courses/index.php" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 border-0 rounded <?php echo ($currentPage === 'courses') ? 'bg-light text-primary fw-semibold' : 'text-dark'; ?>">
                <i class="bi bi-journal-bookmark fs-5 text-muted" aria-hidden="true"></i>
                <span>Courses</span>
            </a>
            <a href="../results/analysis.php" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 border-0 rounded <?php echo ($currentPage === 'analysis') ? 'bg-light text-primary fw-semibold' : 'text-dark'; ?>">
                <i class="bi bi-bar-chart fs-5 text-muted" aria-hidden="true"></i>
                <span>Performance Analysis</span>
            </a>
            <?php if (function_exists('isAdmin') && isAdmin()): ?>
            <a href="../users/index.php" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 border-0 rounded <?php echo ($currentPage === 'users') ? 'bg-light text-primary fw-semibold' : 'text-dark'; ?>">
                <i class="bi bi-person-gear fs-5 text-muted" aria-hidden="true"></i>
                <span>System Users</span>
            </a>
            <?php endif; ?>
            <a href="../users/profile.php" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 border-0 rounded <?php echo ($currentPage === 'profile') ? 'bg-light text-primary fw-semibold' : 'text-dark'; ?>">
                <i class="bi bi-gear fs-5 text-muted" aria-hidden="true"></i>
                <span>Settings & Profile</span>
            </a>
            <hr class="my-2 text-muted">
            <a href="../auth/logout.php" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 border-0 rounded text-danger">
                <i class="bi bi-box-arrow-left fs-5" aria-hidden="true"></i>
                <span class="fw-semibold">Log out</span>
            </a>
        </div>
    </div>
</div>

<!-- Reusable Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow" style="border-radius: 16px;">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold text-dark" id="deleteConfirmModalLabel">Confirm Deletion</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3 text-secondary small" id="deleteConfirmModalBody">
                Are you sure you want to delete this record? This action cannot be undone.
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-danger" id="deleteConfirmBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>
