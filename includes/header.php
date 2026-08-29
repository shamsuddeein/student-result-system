<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> | Result System</title>
    <link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg">
    <link rel="alternate icon" href="../favicon.svg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="d-flex">

<a href="#main-content" class="visually-hidden-focusable btn btn-primary position-fixed top-0 start-0 m-2" style="z-index: 9999;">Skip to main content</a>

<!-- Desktop Sidebar (Hidden on Mobile) -->
<aside id="sidebar" class="d-none d-lg-flex" aria-label="Main Navigation">
    <a href="../dashboard/index.php" class="brand-wrapper">
        <div class="brand-icon-box">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 3L2 8L12 13L22 8L12 3Z" stroke="white" stroke-width="2" stroke-linejoin="round"/>
                <path d="M4 11V16.5C4 18.5 7.5 21 12 21C16.5 21 20 18.5 20 16.5V11" stroke="#93C5FD" stroke-width="2" stroke-linecap="round"/>
                <path d="M22 8V15" stroke="white" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </div>
        <div>
            <div class="brand-text-title">Result System</div>
            <div class="brand-text-subtitle">Academic Portal</div>
        </div>
    </a>

    <nav class="nav flex-column mt-2" aria-label="Primary Navigation">
        <a class="nav-link <?php echo ($currentPage === 'dashboard') ? 'active' : ''; ?>" href="../dashboard/index.php" <?php echo ($currentPage === 'dashboard') ? 'aria-current="page"' : ''; ?>>
            <i class="bi bi-grid-1x2" aria-hidden="true"></i>
            <span>Dashboard</span>
        </a>
        <a class="nav-link <?php echo ($currentPage === 'students') ? 'active' : ''; ?>" href="../students/index.php" <?php echo ($currentPage === 'students') ? 'aria-current="page"' : ''; ?>>
            <i class="bi bi-people" aria-hidden="true"></i>
            <span>Students</span>
        </a>
        <a class="nav-link <?php echo ($currentPage === 'courses') ? 'active' : ''; ?>" href="../courses/index.php" <?php echo ($currentPage === 'courses') ? 'aria-current="page"' : ''; ?>>
            <i class="bi bi-journal-bookmark" aria-hidden="true"></i>
            <span>Courses</span>
        </a>
        <a class="nav-link <?php echo ($currentPage === 'results') ? 'active' : ''; ?>" href="../results/index.php" <?php echo ($currentPage === 'results') ? 'aria-current="page"' : ''; ?>>
            <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
            <span>Results</span>
        </a>
        <a class="nav-link <?php echo ($currentPage === 'analysis') ? 'active' : ''; ?>" href="../results/analysis.php" <?php echo ($currentPage === 'analysis') ? 'aria-current="page"' : ''; ?>>
            <i class="bi bi-bar-chart" aria-hidden="true"></i>
            <span>Analysis</span>
        </a>
        <?php if (function_exists('isAdmin') && isAdmin()): ?>
        <a class="nav-link <?php echo ($currentPage === 'users') ? 'active' : ''; ?>" href="../users/index.php" <?php echo ($currentPage === 'users') ? 'aria-current="page"' : ''; ?>>
            <i class="bi bi-person-gear" aria-hidden="true"></i>
            <span>Users</span>
        </a>
        <?php endif; ?>
        <a class="nav-link <?php echo ($currentPage === 'profile') ? 'active' : ''; ?>" href="../users/profile.php" <?php echo ($currentPage === 'profile') ? 'aria-current="page"' : ''; ?>>
            <i class="bi bi-gear" aria-hidden="true"></i>
            <span>Settings</span>
        </a>
    </nav>

    <div class="sidebar-bottom">
        <a href="../auth/logout.php" class="logout-link" title="Sign out of account">
            <i class="bi bi-box-arrow-left" aria-hidden="true"></i>
            <span>Log out</span>
        </a>
    </div>
</aside>

<div id="main-wrapper" class="flex-grow-1 d-flex flex-column min-vh-100">
    <!-- Top Navbar -->
    <header id="top-navbar" class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <!-- Mobile Brand Logo (Visible on Mobile) -->
            <a href="../dashboard/index.php" class="d-lg-none d-flex align-items-center gap-2 text-decoration-none">
                <div class="brand-icon-box" style="width: 32px; height: 32px; font-size: 1rem;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 3L2 8L12 13L22 8L12 3Z" stroke="white" stroke-width="2" stroke-linejoin="round"/>
                        <path d="M4 11V16.5C4 18.5 7.5 21 12 21C16.5 21 20 18.5 20 16.5V11" stroke="#93C5FD" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>
                <span class="fw-bold text-dark fs-6">Result System</span>
            </a>
            <!-- Desktop Date (Visible on Desktop) -->
            <span class="navbar-date d-none d-lg-inline"><?php echo date('l, d F Y'); ?></span>
        </div>

        <!-- User Avatar / Dropdown -->
        <div class="dropdown">
            <button class="btn btn-link p-0 border-0 text-decoration-none dropdown-toggle d-flex align-items-center" type="button" id="userMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="avatar-pill">
                    <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>
                </div>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border" aria-labelledby="userMenuButton">
                <li><h6 class="dropdown-header"><?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?> (<?php echo ucfirst(htmlspecialchars($_SESSION['role'] ?? '')); ?>)</h6></li>
                <li><a class="dropdown-item d-flex align-items-center gap-2" href="../users/profile.php"><i class="bi bi-person text-muted" aria-hidden="true"></i> Personal info</a></li>
                <li><a class="dropdown-item d-flex align-items-center gap-2" href="../users/profile.php#change-password"><i class="bi bi-key text-muted" aria-hidden="true"></i> Security & Password</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item d-flex align-items-center gap-2 text-danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Log out</a></li>
            </ul>
        </div>
    </header>

    <!-- Main Content Body -->
    <main id="main-content" class="p-3 p-md-4 flex-grow-1" tabindex="-1">
