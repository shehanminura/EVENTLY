<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireRole($allowedRole) {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header("Location: login.php");
        exit;
    }

    if ($_SESSION['role'] !== $allowedRole) {
        // වෙන role එකක page එකකට යන්න හැදුවොත් තමන්ගේ dashboard එකට හරවන්න
        $redirects = [
            'Admin'        => 'admin_dashboard.php',
            'Student'      => 'student_dashboard.php',
            'Non-Student'  => 'non_student_dashboard.php',
            'Hall Manager' => 'hall_manager_dashboard.php'
        ];
        $target = $redirects[$_SESSION['role']] ?? 'index.php';
        header("Location: $target");
        exit;
    }
}
?>