<?php
require_once 'includes/auth_check.php';
requireRole('Admin');
require_once 'config/db.php';
include 'includes/navbar.php';

// Live Stats from Database
$totalEvents   = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$totalUsers    = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <span class="badge bg-danger mb-1">System Administrator</span>
            <h2 class="fw-bold mb-0">Welcome, <?= htmlspecialchars($_SESSION['full_name']); ?></h2>
        </div>
        <a href="logout.php" class="btn btn-outline-danger rounded-pill px-4">Logout</a>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="text-muted">Total Events</h6>
                <h2 class="fw-bold text-primary mb-0"><?= $totalEvents; ?></h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="text-muted">Total Bookings</h6>
                <h2 class="fw-bold text-success mb-0"><?= $totalBookings; ?></h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="text-muted">Registered Users</h6>
                <h2 class="fw-bold text-dark mb-0"><?= $totalUsers; ?></h2>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-4">
        <h5 class="fw-bold mb-3">Quick Actions (Coming Next)</h5>
        <div class="d-flex flex-wrap gap-2">
            <a href="#" class="btn btn-primary-custom rounded-pill px-4"><i class="bi bi-plus-circle me-1"></i> Create Event</a>
            <a href="#" class="btn btn-outline-primary rounded-pill px-4"><i class="bi bi-people me-1"></i> Manage Users</a>
            <a href="#" class="btn btn-outline-secondary rounded-pill px-4"><i class="bi bi-percent me-1"></i> Discount Rules</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>