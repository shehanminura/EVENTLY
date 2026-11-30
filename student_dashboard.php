<?php
require_once 'includes/auth_check.php';
requireRole('Student');
require_once 'config/db.php';
include 'includes/navbar.php';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = :uid");
$stmt->execute([':uid' => $_SESSION['user_id']]);
$myBookings = $stmt->fetchColumn();
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <span class="badge bg-primary mb-1">NIIBS Student</span>
            <h2 class="fw-bold mb-0">Welcome, <?= htmlspecialchars($_SESSION['full_name']); ?></h2>
        </div>
        <a href="index.php#events" class="btn btn-primary-custom rounded-pill px-4">Browse All Events</a>
    </div>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="text-muted">My Bookings</h6>
                <h2 class="fw-bold text-primary mb-2"><?= $myBookings; ?></h2>
                <p class="small text-muted mb-0">You have access to both "Students Only" and "Open to All" events.</p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="text-muted">My QR E-Tickets</h6>
                <p class="small text-muted mt-2 mb-3">View and download your confirmed event tickets.</p>
                <a href="my-tickets.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">View E-Tickets</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>