<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Active page detect කරන්න
$current_page = basename($_SERVER['PHP_SELF']);

// Role එකට අදාළ Dashboard mapping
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
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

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
                    <a class="nav-link" href="index.php#events">Events</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="index.php#how-it-works">How It Works</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'hall-booking.php') ? 'active text-primary fw-semibold' : '' ?>" href="hall-booking.php">Hall Booking</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?= $dashMap[$_SESSION['role']] ?? 'index.php'; ?>" class="btn btn-outline-primary rounded-pill px-3 fw-semibold btn-sm">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard
                    </a>
                    <a href="logout.php" class="btn btn-danger rounded-pill px-3 fw-semibold btn-sm">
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