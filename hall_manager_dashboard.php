<?php
require_once 'includes/auth_check.php';
requireRole('Hall Manager');
require_once 'config/db.php';
include 'includes/navbar.php';

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM events e
    JOIN hall_managers hm ON e.assigned_hall_manager_id = hm.hall_manager_id
    WHERE hm.user_id = :uid
");
$stmt->execute([':uid' => $_SESSION['user_id']]);
$assignedEvents = $stmt->fetchColumn();
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <span class="badge bg-warning text-dark mb-1">Hall Manager</span>
            <h2 class="fw-bold mb-0">Welcome, <?= htmlspecialchars($_SESSION['full_name']); ?></h2>
        </div>
        <a href="#" class="btn btn-primary-custom rounded-pill px-4"><i class="bi bi-qr-code-scan me-1"></i> Scan QR Ticket</a>
    </div>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="text-muted">Assigned Hall Events</h6>
                <h2 class="fw-bold text-primary mb-2"><?= $assignedEvents; ?></h2>
                <p class="small text-muted mb-0">Monitor live seat bookings and attendee lists for your scheduled events.</p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="text-muted">Attendance & Exports</h6>
                <p class="small text-muted mt-2 mb-3">Search bookings by Booking ID / NIC or export attendee lists (PDF/CSV).</p>
                <a href="#" class="btn btn-outline-primary btn-sm rounded-pill px-3">Manage Attendance</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>