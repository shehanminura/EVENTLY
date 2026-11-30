<?php
require_once 'includes/auth_check.php';
requireRole('Hall Manager');
require_once 'config/db.php';

$userId = (int)$_SESSION['user_id'];

// 1. Fetch Hall Manager Profile ID
$hmStmt = $pdo->prepare("SELECT hall_manager_id, full_name FROM hall_managers WHERE user_id = :uid LIMIT 1");
$hmStmt->execute([':uid' => $userId]);
$hmProfile = $hmStmt->fetch();
$hallManagerId = $hmProfile ? (int)$hmProfile['hall_manager_id'] : 0;

// Helper: Fetch Seat Codes for a Booking
function getBookingSeatCodes(PDO $pdo, int $bookingId): string {
    $stmt = $pdo->prepare("
        SELECT s.row_label, s.seat_number
        FROM booking_seats bs
        JOIN event_seats es ON bs.event_seat_id = es.event_seat_id
        JOIN seats s ON es.seat_id = s.seat_id
        WHERE bs.booking_id = :bid
        ORDER BY s.row_label ASC, s.seat_number ASC
    ");
    $stmt->execute([':bid' => $bookingId]);
    $codes = [];
    foreach ($stmt->fetchAll() as $r) {
        $codes[] = $r['row_label'] . $r['seat_number'];
    }
    return implode(', ', $codes);
}

// =========================================================
// 2. AJAX ENDPOINT: LIVE QR / TICKET / NIC VERIFICATION
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['ajax_action'] ?? '') === 'verify_ticket') {
    header('Content-Type: application/json');
    $rawCode = trim($_POST['scan_code'] ?? '');

    if ($rawCode === '') {
        echo json_encode([
            'status'  => 'invalid',
            'title'   => 'Empty Input',
            'message' => 'Please scan a QR code or enter a Ticket ID / Booking Ref / NIC.'
        ]);
        exit;
    }

    // Extract Ticket ID or Booking Reference if full multi-line QR payload was scanned
    $searchCode = $rawCode;
    if (preg_match('/(EVENTLY-QR-[A-Z0-9\-]+)/i', $rawCode, $m)) {
        $searchCode = strtoupper($m[1]);
    } elseif (preg_match('/(EVT-\d{4}-\d+)/i', $rawCode, $m)) {
        $searchCode = strtoupper($m[1]);
    }

    // Search among events assigned to this Hall Manager
    $verifyStmt = $pdo->prepare("
        SELECT 
            b.booking_id, b.booking_reference, b.total_seats, b.booking_status,
            e.event_id, e.event_name, e.assigned_hall_manager_id,
            t.ticket_id, t.qr_code_data, t.is_checked_in,
            u.role,
            COALESCE(s.full_name, ns.full_name, u.email) AS attendee_name,
            COALESCE(s.student_reg_no, ns.nic_number, '-') AS identifier
        FROM bookings b
        JOIN events e ON b.event_id = e.event_id
        JOIN users u ON b.user_id = u.user_id
        LEFT JOIN students s ON u.user_id = s.user_id
        LEFT JOIN non_students ns ON u.user_id = ns.user_id
        LEFT JOIN e_tickets t ON b.booking_id = t.booking_id
        WHERE e.assigned_hall_manager_id = :hmid
          AND (
              t.qr_code_data = :code1
              OR b.booking_reference = :code2
              OR s.student_reg_no = :code3
              OR ns.nic_number = :code4
          )
        ORDER BY b.booking_date DESC
        LIMIT 1
    ");
    $verifyStmt->execute([
        ':hmid'  => $hallManagerId,
        ':code1' => $searchCode,
        ':code2' => $searchCode,
        ':code3' => strtoupper($searchCode),
        ':code4' => strtoupper($searchCode)
    ]);
    $record = $verifyStmt->fetch();

    if (!$record) {
        echo json_encode([
            'status'  => 'invalid',
            'title'   => 'Ticket Not Found',
            'message' => 'No matching booking found for your assigned hall events.'
        ]);
        exit;
    }

    $seatsStr = getBookingSeatCodes($pdo, (int)$record['booking_id']);
    $ticketPayload = [
        'booking_reference' => $record['booking_reference'],
        'qr_code_data'      => $record['qr_code_data'],
        'attendee_name'     => $record['attendee_name'],
        'identifier'        => $record['identifier'],
        'event_name'        => $record['event_name'],
        'total_seats'       => (int)$record['total_seats'],
        'seats'             => $seatsStr
    ];

    if ($record['booking_status'] !== 'Confirmed' || empty($record['ticket_id'])) {
        echo json_encode([
            'status'  => 'pending_payment',
            'title'   => 'Payment Not Completed',
            'message' => 'This reservation is still Pending. Direct attendee to the payment counter.',
            'ticket'  => $ticketPayload
        ]);
        exit;
    }

    if ((int)$record['is_checked_in'] === 1) {
        echo json_encode([
            'status'  => 'already_checked_in',
            'title'   => 'Duplicate Entry Blocked!',
            'message' => 'This QR E-Ticket has already been scanned and checked in.',
            'ticket'  => $ticketPayload
        ]);
        exit;
    }

    // Mark Ticket as Checked In
    $upd = $pdo->prepare("UPDATE e_tickets SET is_checked_in = 1 WHERE ticket_id = :tid");
    $upd->execute([':tid' => $record['ticket_id']]);

    echo json_encode([
        'status'     => 'valid',
        'booking_id' => (int)$record['booking_id'],
        'title'      => 'Valid Ticket & Checked In!',
        'message'    => 'Attendee entry verified successfully.',
        'ticket'     => $ticketPayload
    ]);
    exit;
}

// =========================================================
// 3. CSV EXPORT ENDPOINT (ATTENDEE LIST DOWNLOAD)
// =========================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filterEventId = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;

    $csvSql = "
        SELECT 
            b.booking_id, b.booking_reference, b.total_seats, b.total_amount, b.booking_status,
            e.event_name, e.event_date,
            u.email, u.role,
            COALESCE(s.full_name, ns.full_name, u.email) AS attendee_name,
            COALESCE(s.student_reg_no, ns.nic_number, '-') AS identifier,
            COALESCE(s.contact_number, ns.contact_number, '-') AS contact_number,
            t.qr_code_data, t.is_checked_in
        FROM bookings b
        JOIN events e ON b.event_id = e.event_id
        JOIN users u ON b.user_id = u.user_id
        LEFT JOIN students s ON u.user_id = s.user_id
        LEFT JOIN non_students ns ON u.user_id = ns.user_id
        LEFT JOIN e_tickets t ON b.booking_id = t.booking_id
        WHERE e.assigned_hall_manager_id = :hmid
          AND b.booking_status = 'Confirmed'
    ";
    $params = [':hmid' => $hallManagerId];

    if ($filterEventId > 0) {
        $csvSql .= " AND e.event_id = :eid";
        $params[':eid'] = $filterEventId;
    }
    $csvSql .= " ORDER BY e.event_date ASC, b.booking_reference ASC";

    $csvStmt = $pdo->prepare($csvSql);
    $csvStmt->execute($params);
    $rows = $csvStmt->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Evently-Attendees-' . date('Ymd-His') . '.csv');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Booking Ref', 'Event Name', 'Event Date', 'Attendee Name', 'Role', 'Reg No / NIC', 'Email', 'Contact', 'Seats', 'Ticket ID', 'Check-In Status']);

    foreach ($rows as $r) {
        $seats = getBookingSeatCodes($pdo, (int)$r['booking_id']);
        $statusText = ((int)$r['is_checked_in'] === 1) ? 'Checked In' : 'Pending Entry';
        fputcsv($out, [
            $r['booking_reference'],
            $r['event_name'],
            $r['event_date'],
            $r['attendee_name'],
            $r['role'],
            $r['identifier'],
            $r['email'],
            $r['contact_number'],
            $seats,
            $r['qr_code_data'] ?? '-',
            $statusText
        ]);
    }
    fclose($out);
    exit;
}

// =========================================================
// 4. FETCH ASSIGNED EVENTS & CONFIRMED ATTENDEES
// =========================================================
$eventsStmt = $pdo->prepare("
    SELECT e.*,
        (SELECT COUNT(*) FROM event_seats es WHERE es.event_id = e.event_id AND es.seat_status = 'Booked') AS booked_seats,
        (SELECT COUNT(*) FROM event_seats es WHERE es.event_id = e.event_id) AS total_mapped_seats,
        (SELECT COUNT(*) FROM bookings b JOIN e_tickets t ON b.booking_id = t.booking_id WHERE b.event_id = e.event_id AND t.is_checked_in = 1) AS checked_in_tickets,
        (SELECT COUNT(*) FROM bookings b WHERE b.event_id = e.event_id AND b.booking_status = 'Confirmed') AS confirmed_bookings
    FROM events e
    WHERE e.assigned_hall_manager_id = :hmid
    ORDER BY e.event_date ASC
");
$eventsStmt->execute([':hmid' => $hallManagerId]);
$assignedEvents = $eventsStmt->fetchAll();

// Fetch Confirmed Attendees for Assigned Events
$attStmt = $pdo->prepare("
    SELECT 
        b.booking_id, b.booking_reference, b.total_seats, b.booking_status,
        e.event_id, e.event_name, e.event_date,
        u.email, u.role,
        COALESCE(s.full_name, ns.full_name, u.email) AS attendee_name,
        COALESCE(s.student_reg_no, ns.nic_number, '-') AS identifier,
        COALESCE(s.contact_number, ns.contact_number, '-') AS contact_number,
        t.qr_code_data, t.is_checked_in
    FROM bookings b
    JOIN events e ON b.event_id = e.event_id
    JOIN users u ON b.user_id = u.user_id
    LEFT JOIN students s ON u.user_id = s.user_id
    LEFT JOIN non_students ns ON u.user_id = ns.user_id
    LEFT JOIN e_tickets t ON b.booking_id = t.booking_id
    WHERE e.assigned_hall_manager_id = :hmid
      AND b.booking_status = 'Confirmed'
    ORDER BY e.event_date ASC, b.booking_date DESC
");
$attStmt->execute([':hmid' => $hallManagerId]);
$attendees = $attStmt->fetchAll();

// Calculate Top KPI Counters
$totalAssignedCount = count($assignedEvents);
$totalTicketsCount  = count($attendees);
$checkedInCount     = 0;
foreach ($attendees as $a) {
    if ((int)$a['is_checked_in'] === 1) {
        $checkedInCount++;
    }
}
$pendingEntryCount = max(0, $totalTicketsCount - $checkedInCount);

$extra_css = ['assets/css/hall-manager.css'];
include 'includes/navbar.php';
?>

<section class="py-5">
    <div class="container">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3" data-aos="fade-down">
            <div>
                <span class="badge bg-warning bg-opacity-25 text-dark border border-warning rounded-pill px-3 py-1 mb-1">
                    <i class="bi bi-building-lock me-1"></i> Hall Manager Portal
                </span>
                <h2 class="fw-bold mb-0">Welcome, <?= htmlspecialchars($_SESSION['full_name']); ?></h2>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="hall_manager_dashboard.php?export=csv" id="exportCsvBtn" class="btn btn-outline-success rounded-pill px-4 fw-semibold">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
                </a>
                <button type="button" id="exportPdfBtn" class="btn btn-primary-custom rounded-pill px-4">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                </button>
            </div>
        </div>

        <!-- KPI Stats Row -->
        <div class="row g-4 mb-5">
            <div class="col-sm-6 col-xl-3" data-aos="fade-up">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold">Assigned Events</span>
                            <h2 class="fw-bold text-primary mt-1 mb-0"><?= $totalAssignedCount; ?></h2>
                        </div>
                        <div class="step-icon mb-0"><i class="bi bi-calendar2-check"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3" data-aos="fade-up" data-aos-delay="50">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold">Confirmed Passes</span>
                            <h2 class="fw-bold text-dark mt-1 mb-0"><?= $totalTicketsCount; ?></h2>
                        </div>
                        <div class="step-icon mb-0" style="background: rgba(99, 102, 241, 0.12); color: #6366F1;">
                            <i class="bi bi-ticket-perforated"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3" data-aos="fade-up" data-aos-delay="100">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold">Checked-In</span>
                            <h2 class="fw-bold text-success mt-1 mb-0" id="statCheckedInCount"><?= $checkedInCount; ?></h2>
                        </div>
                        <div class="step-icon mb-0" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                            <i class="bi bi-person-check-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3" data-aos="fade-up" data-aos-delay="150">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold">Awaiting Entry</span>
                            <h2 class="fw-bold text-warning mt-1 mb-0" id="statPendingCount"><?= $pendingEntryCount; ?></h2>
                        </div>
                        <div class="step-icon mb-0" style="background: rgba(245, 158, 11, 0.12); color: #F59E0B;">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- QR SCANNER & LIVE TICKET VERIFICATION SECTION -->
        <div class="row g-4 mb-5">
            <!-- Left: Live Camera QR Scanner -->
            <div class="col-lg-5" data-aos="fade-up">
                <div class="scanner-viewport-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0"><i class="bi bi-qr-code-scan text-info me-2"></i>Live QR Gate Scanner</h5>
                        <span class="badge bg-white bg-opacity-10 text-info border border-info border-opacity-25 rounded-pill px-3">
                            Auto-Verify
                        </span>
                    </div>

                    <div class="scanner-laser d-none" id="scannerLaser"></div>

                    <div id="qr-reader" class="d-flex align-items-center justify-content-center">
                        <div id="cameraPlaceholder" class="text-center p-4 text-white text-opacity-75">
                            <i class="bi bi-camera-video display-4 d-block mb-2 text-info"></i>
                            <p class="small mb-0">Click <strong>Start Camera</strong> to scan attendee QR E-Tickets at the hall entrance.</p>
                        </div>
                    </div>

                    <div class="d-grid gap-2 mt-3">
                        <button type="button" id="startCameraBtn" class="btn btn-primary-custom rounded-pill py-2">
                            <i class="bi bi-camera-fill me-1"></i> Start Camera Scanner
                        </button>
                        <button type="button" id="stopCameraBtn" class="btn btn-outline-danger rounded-pill py-2 d-none">
                            <i class="bi bi-stop-circle me-1"></i> Stop Camera
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right: Manual Check-In & Live Verification Result -->
            <div class="col-lg-7" data-aos="fade-up" data-aos-delay="100">
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <h4 class="fw-bold mb-1"><i class="bi bi-shield-check text-primary me-2"></i>Ticket &amp; Attendee Verification</h4>
                        <p class="text-muted small mb-4">
                            Enter a <strong>Ticket ID</strong> (<code>EVENTLY-QR-...</code>), <strong>Booking Ref</strong> (<code>EVT-2026-...</code>), <strong>Student Reg No</strong>, or <strong>NIC</strong> to verify and check in.
                        </p>

                        <form id="manualVerifyForm" class="mb-4">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-light border-0"><i class="bi bi-search text-primary"></i></span>
                                <input type="text" id="manualCodeInput" class="form-control bg-light border-0 fs-6"
                                       placeholder="e.g., EVT-2026-0001 or 200012345678" required>
                                <button type="submit" class="btn btn-primary-custom px-4 fw-semibold">
                                    Verify &amp; Check In
                                </button>
                            </div>
                        </form>

                        <!-- Dynamic Verification Result Output -->
                        <div id="verifyResultContainer">
                            <div class="border border-dashed rounded-4 p-4 text-center text-muted">
                                <i class="bi bi-upc-scan fs-2 d-block mb-2 text-primary opacity-75"></i>
                                <span class="small">Scan a QR pass or enter an ID above to see live verification status here.</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center pt-3 mt-4 border-top small text-muted">
                        <span><i class="bi bi-info-circle text-primary me-1"></i> Duplicate QR scans are automatically blocked.</span>
                        <span>NIIBS Hall Access Control</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ASSIGNED HALL EVENTS OVERVIEW -->
        <div class="mb-5" data-aos="fade-up">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold mb-0">My Assigned Hall Events</h4>
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2">
                    <?= $totalAssignedCount; ?> Scheduled
                </span>
            </div>

            <?php if (empty($assignedEvents)): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 text-center text-muted">
                    No events have been assigned to your Hall Manager profile yet.
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($assignedEvents as $ev): ?>
                        <?php
                            $totSeats  = max(1, (int)$ev['total_mapped_seats']);
                            $bkSeats   = (int)$ev['booked_seats'];
                            $seatPct   = round(($bkSeats / $totSeats) * 100);
                            $totPass   = max(1, (int)$ev['confirmed_bookings']);
                            $chkPass   = (int)$ev['checked_in_tickets'];
                            $chkPct    = ((int)$ev['confirmed_bookings'] > 0) ? round(($chkPass / $totPass) * 100) : 0;
                        ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="assigned-event-card p-4 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3">
                                            <?= date('M d, Y', strtotime($ev['event_date'])); ?>
                                        </span>
                                        <span class="badge <?= ($ev['status'] === 'Sold Out') ? 'bg-danger' : 'bg-success'; ?> rounded-pill">
                                            <?= htmlspecialchars($ev['status']); ?>
                                        </span>
                                    </div>
                                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($ev['event_name']); ?></h5>
                                    <p class="small text-muted mb-3">
                                        <i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($ev['start_time'])); ?> &bull;
                                        <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($ev['location']); ?>
                                    </p>

                                    <div class="mb-2 small">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="text-muted">Seats Booked</span>
                                            <span class="fw-semibold"><?= $bkSeats; ?> / <?= $totSeats; ?> (<?= $seatPct; ?>%)</span>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar bg-primary" style="width: <?= $seatPct; ?>%;"></div>
                                        </div>
                                    </div>

                                    <div class="mb-3 small">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="text-muted">Gate Check-In</span>
                                            <span class="fw-semibold text-success"><?= $chkPass; ?> / <?= (int)$ev['confirmed_bookings']; ?> (<?= $chkPct; ?>%)</span>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar bg-success" style="width: <?= $chkPct; ?>%;"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex gap-2 pt-2 border-top">
                                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill flex-grow-1 filter-by-event-btn"
                                            data-event-id="<?= $ev['event_id']; ?>">
                                        <i class="bi bi-people me-1"></i> View Attendees
                                    </button>
                                    <a href="event-details.php?id=<?= $ev['event_id']; ?>" class="btn btn-light btn-sm rounded-pill" title="Live Seat Map">
                                        <i class="bi bi-grid-3x3-gap"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- ATTENDEE LIST & EXPORT TABLE -->
        <div class="card border-0 shadow-sm rounded-4 p-4" id="attendeeSection" data-aos="fade-up">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h4 class="fw-bold mb-0">Confirmed Attendee List</h4>
                    <small class="text-muted">Search attendees, verify entry manually, or export reports</small>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="row g-2 mb-4">
                <div class="col-md-4">
                    <select id="filterEventSelect" class="form-select bg-light border-0">
                        <option value="">All Assigned Events</option>
                        <?php foreach ($assignedEvents as $ev): ?>
                            <option value="<?= $ev['event_id']; ?>"><?= htmlspecialchars($ev['event_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select id="filterCheckinSelect" class="form-select bg-light border-0">
                        <option value="">All Entry Statuses</option>
                        <option value="checked_in">Checked In</option>
                        <option value="pending">Awaiting Entry</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="attendeeSearchInput" class="form-control bg-light border-0"
                               placeholder="Search name, booking ref, NIC, or reg no...">
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase">
                        <tr>
                            <th>Booking &amp; Ticket</th>
                            <th>Attendee</th>
                            <th>Role</th>
                            <th>Reg No / NIC</th>
                            <th>Seats</th>
                            <th>Entry Status</th>
                            <th class="text-end">Gate Action</th>
                        </tr>
                    </thead>
                    <tbody class="small" id="attendeeTableBody">
                        <?php if (empty($attendees)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No confirmed bookings found for your assigned events yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($attendees as $att): ?>
                                <?php
                                    $seatList    = getBookingSeatCodes($pdo, (int)$att['booking_id']);
                                    $isCheckedIn = ((int)$att['is_checked_in'] === 1);
                                ?>
                                <tr data-booking-id="<?= $att['booking_id']; ?>"
                                    data-event-id="<?= $att['event_id']; ?>"
                                    data-checkin-status="<?= $isCheckedIn ? 'checked_in' : 'pending'; ?>">
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($att['booking_reference']); ?></div>
                                        <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($att['qr_code_data'] ?? '-'); ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($att['attendee_name']); ?></div>
                                        <div class="text-muted"><?= htmlspecialchars($att['event_name']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge <?= ($att['role'] === 'Student') ? 'bg-primary' : 'bg-success'; ?> rounded-pill">
                                            <?= htmlspecialchars($att['role']); ?>
                                        </span>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($att['identifier']); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border fw-bold"><?= htmlspecialchars($seatList); ?></span>
                                    </td>
                                    <td class="checkin-status-cell">
                                        <?php if ($isCheckedIn): ?>
                                            <span class="badge bg-success rounded-pill px-3">
                                                <i class="bi bi-check2-all me-1"></i>Checked In
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning bg-opacity-25 text-dark rounded-pill px-3">
                                                Awaiting Entry
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end checkin-action-cell">
                                        <?php if ($isCheckedIn): ?>
                                            <span class="text-success small fw-semibold">
                                                <i class="bi bi-check-circle-fill me-1"></i>Verified
                                            </span>
                                        <?php else: ?>
                                            <button type="button"
                                                    class="btn btn-primary-custom btn-sm rounded-pill px-3 quick-checkin-btn"
                                                    data-ref="<?= htmlspecialchars($att['booking_reference']); ?>">
                                                Check In
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<!-- HTML5 QR Code Scanner + jsPDF Export Libraries + External Hall Manager JS -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
<script src="assets/js/hall-manager.js"></script>

<?php include 'includes/footer.php'; ?>