<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);

$dashMap = [
    'Admin'        => 'admin_dashboard.php',
    'Student'      => 'student_dashboard.php',
    'Non-Student'  => 'non_student_dashboard.php',
    'Hall Manager' => 'hall_manager_dashboard.php'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evently | NIIBS Campus Event Booking System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- AOS Scroll Animation CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <!-- Global & Theme CSS (All Pages) -->
    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/theme.css">

    <!-- Page-Specific CSS (Dynamic) -->
    <?php if (!empty($extra_css) && is_array($extra_css)): ?>
        <?php foreach ($extra_css as $cssFile): ?>
            <link rel="stylesheet" href="<?= htmlspecialchars($cssFile); ?>">
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Prevent White Flash in Dark Mode -->
    <script>
        const savedTheme = localStorage.getItem('evently_theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
    </script>
</head>
<body>
<?php include __DIR__ . '/loader.php'; ?>

<nav class="navbar navbar-expand-lg navbar-custom sticky-top py-3">
    <div class="container">
        <a class="navbar-brand fw-bold fs-4 d-flex align-items-center gap-2" href="index.php">
            <i class="bi bi-ticket-perforated-fill text-primary"></i>
            Event<span>ly</span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
    <ul class="navbar-nav mx-auto mb-2 mb-lg-0 fw-medium gap-lg-3">
        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'index.php') ? 'active text-primary fw-semibold' : '' ?>" href="index.php">Home</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'events.php') ? 'active text-primary fw-semibold' : '' ?>" href="events.php">Events</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'hall-booking.php') ? 'active text-primary fw-semibold' : '' ?>" href="hall-booking.php">Hall Booking</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'about.php') ? 'active text-primary fw-semibold' : '' ?>" href="about.php">About Us</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'terms.php') ? 'active text-primary fw-semibold' : '' ?>" href="terms.php">Terms &amp; Conditions</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($current_page == 'contact.php') ? 'active text-primary fw-semibold' : '' ?>" href="contact.php">Contact Us</a>
        </li>
    </ul>
</div>

            <div class="d-flex align-items-center gap-2">
                <!-- Light / Dark Mode Switcher -->
                <button type="button" id="themeToggleBtn" class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;" title="Switch Light/Dark Mode">
                    <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
                </button>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?= $dashMap[$_SESSION['role']] ?? 'index.php'; ?>" class="btn btn-outline-primary rounded-pill px-3 fw-semibold btn-sm">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard
                    </a>
                    <a href="logout.php" class="btn btn-danger rounded-pill px-3 fw-semibold btn-sm logout-confirm">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline-primary rounded-pill px-4 fw-semibold">Sign In</a>
                    <a href="register.php" class="btn btn-primary-custom rounded-pill px-4">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>