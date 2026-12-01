<?php
require_once 'config/db.php';
$extra_css = ['assets/css/seat-map.css']; 
include 'includes/navbar.php';

// 1. Validate Event ID
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($event_id <= 0) {
    header("Location: index.php");
    exit;
}

// 2. Fetch Event Details
$stmt = $pdo->prepare("SELECT * FROM events WHERE event_id = :id AND status != 'Cancelled' LIMIT 1");
$stmt->execute([':id' => $event_id]);
$event = $stmt->fetch();

if (!$event) {
    echo "<div class='container py-5 text-center'><h3>Event not found.</h3><a href='index.php' class='btn btn-primary-custom mt-3 rounded-pill'>Back to Home</a></div>";
    include 'includes/footer.php';
    exit;
}

// Image Path Resolver (assets/images/ + Online URL support)
function resolveEventImg($dbPath) {
    $imgFolder  = 'assets/image/';
    $defaultImg = $imgFolder . 'Defult_event.png';
    $path = trim($dbPath ?? '');
    if ($path === '') return $defaultImg;
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    $localPath = $imgFolder . basename(str_replace('\\', '/', $path));
    return file_exists(__DIR__ . '/' . $localPath) ? $localPath : $defaultImg;
}
$imgSrc = resolveEventImg($event['image_path']);

// 3. Fetch Live Seats for this Event (Grouped by Row A, B, C...)
$seatStmt = $pdo->prepare("
    SELECT es.event_seat_id, es.seat_status, s.row_label, s.seat_number
    FROM event_seats es
    JOIN seats s ON es.seat_id = s.seat_id
    WHERE es.event_id = :eid
    ORDER BY s.row_label ASC, s.seat_number ASC
");
$seatStmt->execute([':eid' => $event_id]);
$allSeats = $seatStmt->fetchAll();

$seatsByRow = [];
$availableCount = 0;
foreach ($allSeats as $seat) {
    $seatsByRow[$seat['row_label']][] = $seat;
    if ($seat['seat_status'] === 'Available') {
        $availableCount++;
    }
}

// 4. Fetch Active Group Discount Rules
$discountStmt = $pdo->query("SELECT min_seats, discount_percentage FROM discount_rules WHERE is_active = 1 ORDER BY min_seats DESC");
$discountRules = $discountStmt->fetchAll();

// 5. Role & Access Permission Check (BR-01, BR-02)
$isLoggedIn = isset($_SESSION['user_id']);
$userRole   = $_SESSION['role'] ?? 'Public';
$canBook    = false;
$blockMsg   = '';

if ($event['status'] === 'Sold Out' || $availableCount === 0) {
    $blockMsg = "This event is currently Sold Out.";
} elseif (!$isLoggedIn) {
    $blockMsg = "Please sign in as a Student or Non-Student to select seats and book tickets.";
} elseif ($userRole === 'Non-Student' && $event['event_type'] === 'Students Only') {
    $blockMsg = "This event is restricted to NIIBS Students Only.";
} elseif ($userRole === 'Admin' || $userRole === 'Hall Manager') {
    $blockMsg = "You are viewing the live seat map as $userRole. Ticket booking is only for Student & Non-Student accounts.";
} else {
    $canBook = true;
}
?>

<section class="py-5">
    <div class="container">
        <!-- Back Button -->
        <a href="index.php#events" class="text-decoration-none text-muted small fw-semibold d-inline-block mb-4">
            <i class="bi bi-arrow-left me-1"></i> Back to All Events
        </a>

        <!-- Event Header Card -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5" data-aos="fade-up">
            <div class="row g-0">
                <div class="col-lg-5">
                    <img src="<?= htmlspecialchars($imgSrc); ?>" 
                         alt="<?= htmlspecialchars($event['event_name']); ?>"
                         onerror="this.onerror=null; this.src='assets/image/Defult_event.png';"
                         class="w-100 h-100" style="object-fit: cover; min-height: 280px;">
                </div>
                <div class="col-lg-7 p-4 p-md-5 d-flex flex-column justify-content-center">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge rounded-pill px-3 py-2 <?= ($event['event_type'] === 'Open to All') ? 'bg-success' : 'bg-warning text-dark'; ?>">
                            <?= htmlspecialchars($event['event_type']); ?>
                        </span>
                        <span class="badge rounded-pill px-3 py-2 bg-primary bg-opacity-10 text-primary">
                            <?= $availableCount; ?> Seats Available
                        </span>
                    </div>

                    <h2 class="fw-bold mb-3"><?= htmlspecialchars($event['event_name']); ?></h2>
                    <p class="text-muted mb-4"><?= nl2br(htmlspecialchars($event['event_description'])); ?></p>

                    <div class="row g-3 small text-dark fw-medium">
                        <div class="col-sm-4">
                            <i class="bi bi-calendar-event text-primary me-2"></i>
                            <?= date('M d, Y', strtotime($event['event_date'])); ?>
                        </div>
                        <div class="col-sm-4">
                            <i class="bi bi-clock text-primary me-2"></i>
                            <?= date('h:i A', strtotime($event['start_time'])) . ' - ' . date('h:i A', strtotime($event['end_time'])); ?>
                        </div>
                        <div class="col-sm-4">
                            <i class="bi bi-geo-alt text-primary me-2"></i>
                            <?= htmlspecialchars($event['location']); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Seat Selection & Booking Summary -->
        <div class="row g-4">
            <!-- Left: Interactive Seat Map -->
            <div class="col-lg-8" data-aos="fade-up">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="fw-bold mb-0"><i class="bi bi-grid-3x3-gap text-primary me-2"></i>Select Your Seats</h4>
                        <span class="badge bg-light text-dark border px-3 py-2">
                            Ticket: <?= ($event['ticket_price'] == 0) ? 'Free' : 'LKR ' . number_format($event['ticket_price'], 2); ?>
                        </span>
                    </div>

                    <?php if ($blockMsg !== ''): ?>
                        <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2 rounded-3 small">
                            <div><i class="bi bi-info-circle-fill me-2"></i><?= htmlspecialchars($blockMsg); ?></div>
                            <?php if (!$isLoggedIn): ?>
                                <a href="login.php" class="btn btn-primary-custom btn-sm rounded-pill px-3">Sign In Now</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Stage Indicator -->
                    <div class="stage-screen">STAGE / SCREEN</div>

                    <!-- Seat Grid -->
                    <div class="overflow-x-auto pb-2">
                        <?php foreach ($seatsByRow as $rowLabel => $seats): ?>
                            <div class="seat-row">
                                <span class="row-label"><?= htmlspecialchars($rowLabel); ?></span>
                                <?php foreach ($seats as $seat): ?>
                                    <?php
                                        $statusClass = strtolower($seat['seat_status']); // available, reserved, booked
                                        $seatCode    = $seat['row_label'] . $seat['seat_number'];
                                        $isClickable = ($canBook && $statusClass === 'available');
                                    ?>
                                    <button type="button"
                                            class="seat-btn <?= $statusClass; ?>"
                                            data-seat-id="<?= $seat['event_seat_id']; ?>"
                                            data-seat-code="<?= $seatCode; ?>"
                                            <?= $isClickable ? '' : 'disabled'; ?>
                                            title="Seat <?= $seatCode; ?> (<?= $seat['seat_status']; ?>)">
                                        <?= $seatCode; ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Seat Legend -->
                    <div class="d-flex flex-wrap justify-content-center gap-4 mt-4 pt-3 border-top small text-muted">
                        <div class="d-flex align-items-center gap-2">
                            <span class="seat-legend-box border border-2 bg-white"></span> Available
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="seat-legend-box" style="background: var(--primary);"></span> Selected
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="seat-legend-box" style="background: #FEF3C7; border: 1px solid #F59E0B;"></span> Reserved
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="seat-legend-box" style="background: #E2E8F0;"></span> Booked
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Live Booking Summary -->
            <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
                <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 100px;">
                    <h5 class="fw-bold mb-3">Booking Summary</h5>

                    <?php if (!empty($discountRules)): ?>
                        <div class="alert alert-primary bg-primary bg-opacity-10 border-0 py-2 px-3 small rounded-3 mb-3">
                            <i class="bi bi-tags-fill me-1"></i> <strong>Group Discounts:</strong>
                            <?php
                                $ruleTexts = [];
                                foreach (array_reverse($discountRules) as $r) {
                                    $ruleTexts[] = "{$r['min_seats']}+ seats = " . (float)$r['discount_percentage'] . "% OFF";
                                }
                                echo implode(' | ', $ruleTexts);
                            ?>
                        </div>
                    <?php endif; ?>

                    <form action="checkout.php" method="POST" id="bookingForm">
                        <input type="hidden" name="event_id" value="<?= $event['event_id']; ?>">
                        <div id="hiddenSeatsContainer"></div>

                        <div class="mb-3">
                            <label class="small text-muted fw-semibold d-block mb-2">Selected Seats</label>
                            <div id="selectedSeatsDisplay" class="d-flex flex-wrap gap-2">
                                <span class="text-muted small fst-italic">No seats selected yet</span>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Tickets (<span id="seatCount">0</span>)</span>
                            <span class="fw-semibold">LKR <span id="subtotalDisplay">0.00</span></span>
                        </div>

                        <div class="d-flex justify-content-between small mb-2 text-success d-none" id="discountRow">
                            <span>Group Discount (<span id="discountPercent">0</span>%)</span>
                            <span class="fw-semibold">- LKR <span id="discountDisplay">0.00</span></span>
                        </div>

                        <div class="d-flex justify-content-between fs-5 fw-bold mt-3 pt-2 border-top">
                            <span>Total</span>
                            <span class="text-primary">LKR <span id="totalDisplay">0.00</span></span>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" id="proceedBtn" class="btn btn-primary-custom py-2 rounded-pill" disabled>
                                Proceed to Payment <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Pass PHP data to External JS -->
<script>
    window.EVENT_CONFIG = {
        unitPrice: <?= (float)$event['ticket_price']; ?>,
        discountRules: <?= json_encode($discountRules); ?>
    };
</script>
<script src="assets/js/seat-map.js"></script>

<?php include 'includes/footer.php'; ?>