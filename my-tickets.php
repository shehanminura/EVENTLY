<?php
require_once 'includes/auth_check.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['Student', 'Non-Student'], true)) {
    header("Location: login.php");
    exit;
}

require_once 'config/db.php';

$extra_css = ['assets/css/tickets.css'];
include 'includes/navbar.php';

$userId = (int)$_SESSION['user_id'];

// Helper: Resolve Event Banner Image
function resolveTicketBanner($dbPath) {
    $imgFolder  = 'assets/image/';
    $defaultImg = $imgFolder . 'Defult_event.png';
    $path = trim($dbPath ?? '');
    if ($path === '') return $defaultImg;
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    $localPath = $imgFolder . basename(str_replace('\\', '/', $path));
    return file_exists(__DIR__ . '/' . $localPath) ? $localPath : $defaultImg;
}

// Fetch Buyer Profile Info
$buyerStmt = $pdo->prepare("
    SELECT 
        u.email, u.role,
        COALESCE(s.full_name, ns.full_name, u.email) AS buyer_name,
        COALESCE(s.student_reg_no, ns.nic_number, '-') AS buyer_id_no
    FROM users u
    LEFT JOIN students s ON u.user_id = s.user_id
    LEFT JOIN non_students ns ON u.user_id = ns.user_id
    WHERE u.user_id = :uid
    LIMIT 1
");
$buyerStmt->execute([':uid' => $userId]);
$buyer = $buyerStmt->fetch();

// Fetch All Bookings + Event Artwork + QR Ticket + Payment Info
$stmt = $pdo->prepare("
    SELECT 
        b.*,
        e.event_name, e.event_date, e.start_time, e.end_time, e.location, e.event_type, e.image_path,
        t.qr_code_data, t.is_checked_in, t.generated_at, t.email_sent_at,
        p.payment_method, p.payment_status
    FROM bookings b
    JOIN events e ON b.event_id = e.event_id
    LEFT JOIN e_tickets t ON b.booking_id = t.booking_id
    LEFT JOIN payments p ON b.booking_id = p.booking_id
    WHERE b.user_id = :uid
    ORDER BY b.booking_date DESC
");
$stmt->execute([':uid' => $userId]);
$bookings = $stmt->fetchAll();

// Prepare Seat List Query
$seatListStmt = $pdo->prepare("
    SELECT s.row_label, s.seat_number
    FROM booking_seats bs
    JOIN event_seats es ON bs.event_seat_id = es.event_seat_id
    JOIN seats s ON es.seat_id = s.seat_id
    WHERE bs.booking_id = :bid
    ORDER BY s.row_label ASC, s.seat_number ASC
");
?>

<section class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 no-print">
            <div>
                <h6 class="text-primary fw-bold text-uppercase mb-1">Digital Event Passes</h6>
                <h2 class="fw-bold mb-0">My VIP E-Tickets</h2>
            </div>
            <a href="index.php#events" class="btn btn-primary-custom rounded-pill px-4">
                <i class="bi bi-plus-circle me-1"></i> Book Another Event
            </a>
        </div>

        <?php if (empty($bookings)): ?>
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center" data-aos="fade-up">
                <i class="bi bi-ticket-detailed display-3 text-muted mb-3"></i>
                <h5 class="fw-bold">No Event Tickets Yet</h5>
                <p class="text-muted small mb-4">You haven't booked any campus events yet. Explore upcoming events and reserve your seat!</p>
                <div>
                    <a href="index.php#events" class="btn btn-primary-custom rounded-pill px-4">Explore Events</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($bookings as $b): ?>
                    <?php
                        $seatListStmt->execute([':bid' => $b['booking_id']]);
                        $seats = $seatListStmt->fetchAll();

                        $seatCodes = [];
                        foreach ($seats as $s) {
                            $seatCodes[] = $s['row_label'] . $s['seat_number'];
                        }
                        $seatsFormatted = implode(', ', $seatCodes);

                        $isConfirmed   = ($b['booking_status'] === 'Confirmed' && !empty($b['qr_code_data']));
                        $isStudentOnly = ($b['event_type'] === 'Students Only');
                        $bannerImg     = resolveTicketBanner($b['image_path']);
                        $eventDateStr  = date('D, M d, Y', strtotime($b['event_date']));
                        $eventTimeStr  = date('h:i A', strtotime($b['start_time'])) . ' - ' . date('h:i A', strtotime($b['end_time']));
                        $amountStr     = ($b['total_amount'] <= 0) ? 'FREE ENTRY' : 'LKR ' . number_format((float)$b['total_amount'], 2);

                        // Rich Scannable QR Payload
                        $fullQrPayload = "EVENTLY VIP E-TICKET\n"
                            . "Ticket ID: {$b['qr_code_data']}\n"
                            . "Booking Ref: {$b['booking_reference']}\n"
                            . "Event: {$b['event_name']}\n"
                            . "Date: {$eventDateStr}\n"
                            . "Time: {$eventTimeStr}\n"
                            . "Venue: {$b['location']}\n"
                            . "Attendee: {$buyer['buyer_name']} ({$buyer['role']})\n"
                            . "ID/NIC: {$buyer['buyer_id_no']}\n"
                            . "Seats: {$seatsFormatted} ({$b['total_seats']})\n"
                            . "Paid: {$amountStr}\n"
                            . "Status: " . ($b['is_checked_in'] ? 'CHECKED IN' : 'VALID');

                        $ticketCardId = 'event-pass-' . (int)$b['booking_id'];
                    ?>
                    <div class="col-12" data-aos="fade-up">
                        <div class="event-pass-card" id="<?= $ticketCardId; ?>">
                            <div class="row g-0">
                                <!-- LEFT MAIN PASS BODY -->
                                <div class="col-md-8 d-flex flex-column">
                                    <!-- Event Cover Banner Header -->
                                    <div class="pass-hero-banner <?= $isStudentOnly ? 'student-pass' : ''; ?>"
                                         style="background-image: url('<?= htmlspecialchars($bannerImg); ?>');">
                                        <div class="pass-hero-content d-flex flex-wrap justify-content-between align-items-center gap-2">
                                            <span class="holo-badge">
                                                <i class="bi bi-ticket-perforated-fill me-1"></i> Evently Official Pass
                                            </span>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge bg-white text-dark rounded-pill px-3 py-1 fw-bold">
                                                    <?= htmlspecialchars($b['booking_reference']); ?>
                                                </span>
                                                <span class="badge <?= $isConfirmed ? 'bg-success' : 'bg-warning text-dark'; ?> rounded-pill px-3 py-1">
                                                    <?= htmlspecialchars($b['booking_status']); ?>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="pass-hero-content mt-3">
                                            <span class="badge bg-white bg-opacity-20 text-white border border-white border-opacity-25 rounded-pill px-3 py-1 mb-2 small">
                                                <?= htmlspecialchars($b['event_type']); ?>
                                            </span>
                                            <h3 class="fw-bold mb-0 text-white"><?= htmlspecialchars($b['event_name']); ?></h3>
                                        </div>
                                    </div>

                                    <!-- Event & Attendee Details Body -->
                                    <div class="p-4 flex-grow-1 d-flex flex-column justify-content-between">
                                        <!-- Date, Time, Venue Grid -->
                                        <div class="row g-2 mb-3">
                                            <div class="col-sm-4">
                                                <div class="pass-meta-box">
                                                    <div class="pass-meta-label"><i class="bi bi-calendar-event text-primary me-1"></i>Date</div>
                                                    <div class="fw-bold small text-dark"><?= $eventDateStr; ?></div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="pass-meta-box">
                                                    <div class="pass-meta-label"><i class="bi bi-clock text-primary me-1"></i>Time</div>
                                                    <div class="fw-bold small text-dark"><?= $eventTimeStr; ?></div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="pass-meta-box">
                                                    <div class="pass-meta-label"><i class="bi bi-geo-alt text-primary me-1"></i>Venue</div>
                                                    <div class="fw-bold small text-dark"><?= htmlspecialchars($b['location']); ?></div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Attendee & Payment Grid -->
                                        <div class="row g-2 mb-3">
                                            <div class="col-sm-5">
                                                <div class="pass-meta-box">
                                                    <div class="pass-meta-label">Pass Holder</div>
                                                    <div class="fw-bold small text-dark"><?= htmlspecialchars($buyer['buyer_name']); ?></div>
                                                    <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($buyer['role']); ?></div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="pass-meta-box">
                                                    <div class="pass-meta-label"><?= ($buyer['role'] === 'Student') ? 'Student Reg No' : 'NIC Number'; ?></div>
                                                    <div class="fw-bold small text-dark"><?= htmlspecialchars($buyer['buyer_id_no']); ?></div>
                                                    <div class="text-muted text-truncate" style="font-size: 0.72rem;"><?= htmlspecialchars($buyer['email']); ?></div>
                                                </div>
                                            </div>
                                            <div class="col-sm-3">
                                                <div class="pass-meta-box">
                                                    <div class="pass-meta-label">Total Paid</div>
                                                    <div class="fw-bold small text-primary"><?= $amountStr; ?></div>
                                                    <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($b['payment_method'] ?? 'Card'); ?></div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Reserved Seat Chips -->
                                        <div class="d-flex flex-wrap align-items-center justify-content-between pt-2 border-top gap-2">
                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <span class="small fw-bold text-muted text-uppercase" style="letter-spacing: 0.5px;">
                                                    Admit <?= (int)$b['total_seats']; ?> &bull; Seats:
                                                </span>
                                                <?php foreach ($seatCodes as $code): ?>
                                                    <span class="pass-seat-tag">
                                                        <i class="bi bi-person-fill"></i> <?= htmlspecialchars($code); ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                            <span class="small text-muted fw-semibold">NIIBS Campus Entry</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- RIGHT TEAR-OFF QR STUB -->
                                <div class="col-md-4 p-4 text-center pass-stub-zone">
                                    <?php if ($isConfirmed): ?>
                                        <div class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 1.5px; font-size: 0.7rem;">
                                            Scan At Entrance
                                        </div>

                                        <div class="qr-gradient-ring mb-3">
                                            <div class="qr-white-inner">
                                                <div class="qr-render-target"
                                                     data-qr-payload="<?= htmlspecialchars($fullQrPayload); ?>"></div>
                                            </div>
                                        </div>

                                        <div class="small fw-bold text-dark mb-1"><?= htmlspecialchars($b['qr_code_data']); ?></div>

                                        <?php if ($b['is_checked_in']): ?>
                                            <span class="badge bg-secondary rounded-pill px-3 py-1 mb-2">
                                                <i class="bi bi-check2-all me-1"></i>Checked In
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-3 py-1 mb-2">
                                                <i class="bi bi-patch-check-fill me-1"></i>Valid For Entry
                                            </span>
                                        <?php endif; ?>

                                        <?php if (!empty($b['email_sent_at'])): ?>
                                            <div class="text-muted mb-2" style="font-size: 0.7rem;">
                                                <i class="bi bi-envelope-check text-primary me-1"></i>Sent to <?= htmlspecialchars($buyer['email']); ?>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Action Buttons (Ignored when capturing PNG image) -->
                                        <div class="d-flex justify-content-center gap-2 mt-2 no-print" data-html2canvas-ignore="true">
                                            <button type="button"
                                                    class="btn btn-primary-custom btn-sm rounded-pill px-3 download-ticket-btn"
                                                    data-card-id="<?= $ticketCardId; ?>"
                                                    data-filename="<?= htmlspecialchars($b['booking_reference'] . '-Ticket'); ?>">
                                                <i class="bi bi-download me-1"></i> Download Ticket
                                            </button>
                                            <button type="button" onclick="window.print()" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                                <i class="bi bi-printer me-1"></i> Print
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <i class="bi bi-hourglass-split display-5 text-warning mb-2 d-block"></i>
                                        <h6 class="fw-bold mb-1">Awaiting Payment</h6>
                                        <p class="small text-muted mb-0">Pay at the NIIBS venue counter to unlock your VIP QR Pass.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- QRCode.js + html2canvas (Full Ticket PNG Export) + External Tickets JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="assets/js/tickets.js"></script>

<?php include 'includes/footer.php'; ?>