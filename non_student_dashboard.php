<?php
require_once 'includes/auth_check.php';
requireRole('Non-Student');
require_once 'config/db.php';

$userId = (int)$_SESSION['user_id'];
$errors = [];

// 1. Fetch Non-Student Profile Info
$nsStmt = $pdo->prepare("SELECT non_student_id, full_name, nic_number, contact_number, address FROM non_students WHERE user_id = :uid LIMIT 1");
$nsStmt->execute([':uid' => $userId]);
$nonStudentRow = $nsStmt->fetch();

$fullName      = $nonStudentRow['full_name'] ?? ($_SESSION['full_name'] ?? '');
$nicNumber     = $nonStudentRow['nic_number'] ?? '-';
$contactNumber = $nonStudentRow['contact_number'] ?? '';
$address       = $nonStudentRow['address'] ?? '';

// 2. Handle Simple Non-Student Info Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_non_student_info'])) {
    $newName    = trim($_POST['full_name'] ?? '');
    $newContact = trim($_POST['contact_number'] ?? '');
    $newAddress = trim($_POST['address'] ?? '');
    $newPass    = $_POST['new_password'] ?? '';

    if ($newName === '' || $newContact === '') {
        $errors[] = "Full Name and Contact Number are required.";
    }

    if ($newPass !== '' && strlen($newPass) < 6) {
        $errors[] = "New password must be at least 6 characters.";
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("UPDATE non_students SET full_name = :fn, contact_number = :cnt, address = :addr WHERE user_id = :uid");
        $upd->execute([
            ':fn'   => $newName,
            ':cnt'  => $newContact,
            ':addr' => $newAddress,
            ':uid'  => $userId
        ]);

        if ($newPass !== '') {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $updPass = $pdo->prepare("UPDATE users SET password = :ph WHERE user_id = :uid");
            $updPass->execute([':ph' => $hash, ':uid' => $userId]);
        }

        $_SESSION['full_name'] = $newName;
        $_SESSION['swal'] = [
            'icon'  => 'success',
            'title' => 'Info Updated!',
            'text'  => 'Your registration information has been updated.'
        ];
        header("Location: non_student_dashboard.php");
        exit;
    }

    $fullName      = $newName;
    $contactNumber = $newContact;
    $address       = $newAddress;
}

// 3. Fetch Non-Student Bookings
$bkStmt = $pdo->prepare("
    SELECT b.booking_id, b.booking_reference, b.total_seats, b.total_amount, b.booking_status, b.booking_date,
           e.event_id, e.event_name, e.event_date, e.location
    FROM bookings b
    JOIN events e ON b.event_id = e.event_id
    WHERE b.user_id = :uid
    ORDER BY b.booking_date DESC
");
$bkStmt->execute([':uid' => $userId]);
$bookings = $bkStmt->fetchAll();

// 4. Fetch Open to All Events
$evStmt = $pdo->query("SELECT * FROM events WHERE status = 'Available' AND event_type = 'Open to All' ORDER BY event_date ASC LIMIT 6");
$upcomingEvents = $evStmt->fetchAll();

$confirmedCount = 0;
foreach ($bookings as $b) {
    if ($b['booking_status'] === 'Confirmed') {
        $confirmedCount++;
    }
}

$extra_css = ['assets/css/member-portal.css'];
include 'includes/navbar.php';
?>

<section class="py-5">
    <div class="container">
        <!-- Non-Student Hero Banner -->
        <div class="portal-hero-banner guest-theme mb-4" data-aos="fade-down">
            <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
                <div class="col-lg-8">
                    <span class="badge bg-success rounded-pill px-3 py-1 mb-2">
                        <i class="bi bi-person-badge-fill me-1"></i> Guest / Non-Student Portal
                    </span>
                    <h2 class="fw-bold mb-1">Welcome back, <?= htmlspecialchars($fullName); ?></h2>
                    <p class="text-white text-opacity-75 small mb-0">
                        NIC: <strong><?= htmlspecialchars($nicNumber); ?></strong> &bull; Manage your public event bookings, request the main hall, and update your profile info.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                        <a href="my-tickets.php" class="btn btn-primary-custom rounded-pill px-4">
                            <i class="bi bi-qr-code me-1"></i> My QR Tickets
                        </a>
                        <a href="hall-booking.php" class="btn btn-outline-light rounded-pill px-4">
                            Book Main Hall
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger py-2 small rounded-3 mb-4">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Quick Stats -->
        <div class="row g-4 mb-5">
            <div class="col-md-4" data-aos="fade-up">
                <div class="portal-stat-box">
                    <span class="text-muted small fw-semibold">Total Bookings</span>
                    <h2 class="fw-bold text-primary mt-1 mb-0"><?= count($bookings); ?></h2>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="50">
                <div class="portal-stat-box">
                    <span class="text-muted small fw-semibold">Confirmed Passes</span>
                    <h2 class="fw-bold text-success mt-1 mb-0"><?= $confirmedCount; ?></h2>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="portal-stat-box">
                    <span class="text-muted small fw-semibold">Event Eligibility</span>
                    <h5 class="fw-bold mt-2 mb-0">Open to All Events</h5>
                </div>
            </div>
        </div>

        <!-- My Bookings Table -->
        <div class="portal-form-card p-4 mb-5" data-aos="fade-up">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <h4 class="fw-bold mb-0">My Bookings</h4>
                <div class="d-flex flex-wrap gap-2">
                    <select id="portalBookingStatus" class="form-select form-select-sm bg-light border-0 rounded-pill px-3" style="width: auto;">
                        <option value="">All Statuses</option>
                        <option value="Confirmed">Confirmed</option>
                        <option value="Pending">Pending</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                    <input type="text" id="portalBookingSearch" class="form-control form-control-sm bg-light border-0 rounded-pill px-3"
                           placeholder="Search event or ref..." style="width: 200px;">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Booking Ref</th>
                            <th>Event</th>
                            <th>Date</th>
                            <th>Seats</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody class="small" id="portalBookingsBody">
                        <?php if (empty($bookings)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No bookings yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($bookings as $bk): ?>
                                <?php
                                    $st = $bk['booking_status'];
                                    $badge = ($st === 'Confirmed') ? 'bg-success' : (($st === 'Pending') ? 'bg-warning text-dark' : 'bg-secondary');
                                ?>
                                <tr data-status="<?= htmlspecialchars($st); ?>">
                                    <td class="fw-bold text-primary"><?= htmlspecialchars($bk['booking_reference']); ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($bk['event_name']); ?></td>
                                    <td><?= date('M d, Y', strtotime($bk['event_date'])); ?></td>
                                    <td><?= (int)$bk['total_seats']; ?></td>
                                    <td class="fw-bold"><?= ((float)$bk['total_amount'] <= 0) ? 'Free' : 'LKR ' . number_format((float)$bk['total_amount'], 2); ?></td>
                                    <td><span class="badge <?= $badge; ?> rounded-pill px-3"><?= htmlspecialchars($st); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Update Non-Student Registration Information -->
        <div class="portal-form-card p-4 p-md-5 mb-5" id="update-info" data-aos="fade-up">
            <h4 class="fw-bold mb-1"><i class="bi bi-person-gear text-primary me-2"></i>Update Registration Information</h4>
            <p class="text-muted small mb-4">Update your contact number, address, or password anytime.</p>

            <form method="POST" action="non_student_dashboard.php#update-info">
                <input type="hidden" name="update_non_student_info" value="1">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control bg-light border-0 py-2"
                               value="<?= htmlspecialchars($fullName); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">NIC Number</label>
                        <input type="text" class="form-control bg-light border-0 py-2"
                               value="<?= htmlspecialchars($nicNumber); ?>" readonly disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Contact Number <span class="text-danger">*</span></label>
                        <input type="text" name="contact_number" class="form-control bg-light border-0 py-2"
                               value="<?= htmlspecialchars($contactNumber); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Address</label>
                        <input type="text" name="address" class="form-control bg-light border-0 py-2"
                               placeholder="Enter your address"
                               value="<?= htmlspecialchars($address); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">New Password <span class="text-muted fw-normal">(Optional)</span></label>
                        <div class="input-group">
                            <input type="password" name="new_password" id="portalNewPassword"
                                   class="form-control bg-light border-0 py-2"
                                   placeholder="Leave blank to keep current password">
                            <button type="button" id="togglePortalPassBtn" class="btn btn-light border-0" title="Show/Hide Password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary-custom rounded-pill px-4">
                        <i class="bi bi-check-circle me-1"></i> Save My Info
                    </button>
                </div>
            </form>
        </div>

        <!-- Open to All Events -->
        <div data-aos="fade-up">
            <h4 class="fw-bold mb-3">Open to All Events</h4>
            <div class="row g-4">
                <?php foreach ($upcomingEvents as $ev): ?>
                    <?php
                        $rawImg = trim($ev['image_path'] ?? '');
                        if ($rawImg === '') {
                            $imgPath = 'assets/images/Defult_event.png';
                        } elseif (preg_match('/^https?:\/\//i', $rawImg)) {
                            $imgPath = $rawImg;
                        } else {
                            $clean = ltrim(str_replace('\\', '/', $rawImg), '/');
                            $imgPath = (strpos($clean, '/') === false) ? 'assets/images/' . $clean : $clean;
                        }
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="portal-event-card">
                            <img src="<?= htmlspecialchars($imgPath); ?>"
                                 onerror="this.onerror=null; this.src='assets/images/Defult_event.png';"
                                 alt="<?= htmlspecialchars($ev['event_name']); ?>">
                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <span class="badge bg-success rounded-pill align-self-start mb-2">
                                    <?= htmlspecialchars($ev['event_type']); ?>
                                </span>
                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($ev['event_name']); ?></h6>
                                <p class="small text-muted mb-3">
                                    <?= date('M d, Y', strtotime($ev['event_date'])); ?> &bull; <?= htmlspecialchars($ev['location']); ?>
                                </p>
                                <div class="mt-auto d-flex justify-content-between align-items-center pt-3 border-top">
                                    <span class="fw-bold text-primary">
                                        <?= ((float)$ev['ticket_price'] <= 0) ? 'Free' : 'LKR ' . number_format((float)$ev['ticket_price'], 2); ?>
                                    </span>
                                    <a href="event-details.php?id=<?= (int)$ev['event_id']; ?>" class="btn btn-primary-custom btn-sm rounded-pill px-3">
                                        Book Seat
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<script src="assets/js/member-portal.js"></script>
<?php include 'includes/footer.php'; ?>