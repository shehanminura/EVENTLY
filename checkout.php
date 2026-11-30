<?php
session_start();
require_once 'config/db.php';
require_once 'includes/mailer.php';

// 1. Only logged-in Students & Non-Students can book
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['Student', 'Non-Student'], true)) {
    header("Location: login.php");
    exit;
}

// Must arrive via POST with event_id and selected_seats
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['event_id']) || empty($_POST['selected_seats'])) {
    header("Location: index.php#events");
    exit;
}

$userId   = (int)$_SESSION['user_id'];
$userRole = $_SESSION['role'];
$eventId  = (int)$_POST['event_id'];
$seatIds  = array_values(array_unique(array_map('intval', (array)$_POST['selected_seats'])));

// 2. Fetch Event & Validate Access Permission (BR-02)
$stmtEvent = $pdo->prepare("SELECT * FROM events WHERE event_id = :eid AND status = 'Available' LIMIT 1");
$stmtEvent->execute([':eid' => $eventId]);
$event = $stmtEvent->fetch();

if (!$event || ($userRole === 'Non-Student' && $event['event_type'] === 'Students Only')) {
    $_SESSION['swal'] = [
        'icon'  => 'error',
        'title' => 'Access Restricted',
        'text'  => 'You are not eligible to book this event or it is no longer available.'
    ];
    header("Location: index.php#events");
    exit;
}

// 3. Fetch Selected Seats Info & Verify Availability
$placeholders = implode(',', array_fill(0, count($seatIds), '?'));
$sqlSeats = "
    SELECT es.event_seat_id, es.seat_status, s.row_label, s.seat_number
    FROM event_seats es
    JOIN seats s ON es.seat_id = s.seat_id
    WHERE es.event_id = ? AND es.event_seat_id IN ($placeholders)
    ORDER BY s.row_label ASC, s.seat_number ASC
";
$stmtSeats = $pdo->prepare($sqlSeats);
$stmtSeats->execute(array_merge([$eventId], $seatIds));
$selectedSeatRows = $stmtSeats->fetchAll();

if (count($selectedSeatRows) !== count($seatIds)) {
    $_SESSION['swal'] = [
        'icon'  => 'error',
        'title' => 'Invalid Seats',
        'text'  => 'Some selected seats could not be verified. Please try again.'
    ];
    header("Location: event-details.php?id=$eventId");
    exit;
}

foreach ($selectedSeatRows as $sr) {
    if ($sr['seat_status'] !== 'Available') {
        $_SESSION['swal'] = [
            'icon'  => 'warning',
            'title' => 'Seat Unavailable',
            'text'  => "Seat {$sr['row_label']}{$sr['seat_number']} was just taken. Please pick another seat."
        ];
        header("Location: event-details.php?id=$eventId");
        exit;
    }
}

// 4. Server-Side Price & Group Discount Calculation (BR-10)
$totalSeats = count($selectedSeatRows);
$unitPrice  = (float)$event['ticket_price'];
$subtotal   = $totalSeats * $unitPrice;

$discountStmt = $pdo->query("SELECT min_seats, discount_percentage FROM discount_rules WHERE is_active = 1 ORDER BY min_seats DESC");
$discountRules = $discountStmt->fetchAll();

$appliedPct = 0;
foreach ($discountRules as $rule) {
    if ($totalSeats >= (int)$rule['min_seats']) {
        $appliedPct = (float)$rule['discount_percentage'];
        break;
    }
}
$discountAmount = round(($subtotal * $appliedPct) / 100, 2);
$totalAmount    = round($subtotal - $discountAmount, 2);
$isFreeEvent    = ($totalAmount <= 0);

$errorMsg = '';

// 5. Handle Final Payment & Booking Confirmation (Step 2 Submit)
if (isset($_POST['confirm_booking'])) {
    $paymentMethod = $_POST['payment_method'] ?? 'Credit Card';
    $allowedMethods = ['Credit Card', 'Debit Card', 'Cash at the Venue'];
    if (!in_array($paymentMethod, $allowedMethods, true)) {
        $paymentMethod = 'Credit Card';
    }

    // Validate card fields if paying by card on a paid event
    if (!$isFreeEvent && $paymentMethod !== 'Cash at the Venue') {
        $cardNumber = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
        $cardHolder = trim($_POST['card_holder'] ?? '');
        $cardExpiry = trim($_POST['card_expiry'] ?? '');
        $cardCvv    = trim($_POST['card_cvv'] ?? '');

        if (strlen($cardNumber) < 13 || $cardHolder === '' || strlen($cardExpiry) < 4 || strlen($cardCvv) < 3) {
            $errorMsg = "Please enter valid Debit/Credit Card details to complete payment.";
        }
    }

    if ($errorMsg === '') {
        try {
            $pdo->beginTransaction();

            // Lock selected seats to prevent concurrent double booking (BR-07)
            $lockSql = "SELECT event_seat_id, seat_status FROM event_seats WHERE event_id = ? AND event_seat_id IN ($placeholders) FOR UPDATE";
            $lockStmt = $pdo->prepare($lockSql);
            $lockStmt->execute(array_merge([$eventId], $seatIds));
            $lockedSeats = $lockStmt->fetchAll();

            foreach ($lockedSeats as $ls) {
                if ($ls['seat_status'] !== 'Available') {
                    throw new Exception("One or more selected seats are no longer available.");
                }
            }

            // Determine statuses (Card / Free = Confirmed immediately; Cash at Venue = Pending/Reserved)
            $isInstantConfirm = ($isFreeEvent || $paymentMethod !== 'Cash at the Venue');
            $bookingStatus    = $isInstantConfirm ? 'Confirmed' : 'Pending';
            $seatNewStatus    = $isInstantConfirm ? 'Booked' : 'Reserved';
            $paymentStatus    = $isInstantConfirm ? 'Successful' : 'Pending';
            $txnRef           = $isInstantConfirm ? ('TXN-' . date('Ymd') . '-' . rand(1000, 9999)) : null;

            // Insert Booking
            $tempRef = 'TMP-' . uniqid();
            $insBooking = $pdo->prepare("
                INSERT INTO bookings (booking_reference, user_id, event_id, total_seats, subtotal, discount_amount, total_amount, booking_status)
                VALUES (:ref, :uid, :eid, :tseats, :sub, :disc, :tot, :bstatus)
            ");
            $insBooking->execute([
                ':ref'     => $tempRef,
                ':uid'     => $userId,
                ':eid'     => $eventId,
                ':tseats'  => $totalSeats,
                ':sub'     => $subtotal,
                ':disc'    => $discountAmount,
                ':tot'     => $totalAmount,
                ':bstatus' => $bookingStatus
            ]);

            $bookingId  = (int)$pdo->lastInsertId();
            $bookingRef = 'EVT-' . date('Y') . '-' . str_pad($bookingId, 4, '0', STR_PAD_LEFT);

            $pdo->prepare("UPDATE bookings SET booking_reference = :ref WHERE booking_id = :bid")
                ->execute([':ref' => $bookingRef, ':bid' => $bookingId]);

            // Insert booking_seats & update event_seats
            $insBSeat = $pdo->prepare("INSERT INTO booking_seats (booking_id, event_seat_id, unit_price) VALUES (:bid, :esid, :price)");
            $updSeat  = $pdo->prepare("UPDATE event_seats SET seat_status = :st, reserved_by = :uid WHERE event_seat_id = :esid");

            foreach ($seatIds as $esId) {
                $insBSeat->execute([':bid' => $bookingId, ':esid' => $esId, ':price' => $unitPrice]);
                $updSeat->execute([':st' => $seatNewStatus, ':uid' => $userId, ':esid' => $esId]);
            }

            // Insert Payment Record
            $insPay = $pdo->prepare("
                INSERT INTO payments (booking_id, payment_method, amount, payment_status, transaction_ref)
                VALUES (:bid, :pmethod, :amt, :pstatus, :txref)
            ");
            $insPay->execute([
                ':bid'     => $bookingId,
                ':pmethod' => $paymentMethod,
                ':amt'     => $totalAmount,
                ':pstatus' => $paymentStatus,
                ':txref'   => $txnRef
            ]);

            // Generate 1 Unique QR E-Ticket if Confirmed (BR-11, BR-12)
            if ($isInstantConfirm) {
                $qrData = 'EVENTLY-QR-' . $bookingRef . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
                $insTicket = $pdo->prepare("
                    INSERT INTO e_tickets (booking_id, qr_code_data)
                    VALUES (:bid, :qr)
                ");
                $insTicket->execute([':bid' => $bookingId, ':qr' => $qrData]);
            }

            // Check if any Available seats remain; if 0, mark event as Sold Out (BR-08)
            $remStmt = $pdo->prepare("SELECT COUNT(*) FROM event_seats WHERE event_id = :eid AND seat_status = 'Available'");
            $remStmt->execute([':eid' => $eventId]);
            if ((int)$remStmt->fetchColumn() === 0) {
                $pdo->prepare("UPDATE events SET status = 'Sold Out' WHERE event_id = :eid")
                    ->execute([':eid' => $eventId]);
            }

            $pdo->commit();

            // Send VIP E-Ticket HTML Email if booking is confirmed
            $mailStatusText = '!';
            if ($isInstantConfirm) {
                $mailRes = sendETicketEmail($pdo, $bookingId);
                if (!empty($mailRes['success'])) {
                    $mailStatusText = ' and sent to your email!';
                }
            }

            $_SESSION['swal'] = [
                'icon'  => 'success',
                'title' => $isInstantConfirm ? 'Booking Confirmed!' : 'Seats Reserved!',
                'text'  => $isInstantConfirm
                    ? "Your QR E-Ticket ($bookingRef) is ready{$mailStatusText}"
                    : "Your seats ($bookingRef) are reserved. Pay at the venue to unlock your QR E-Ticket."
            ];
            header("Location: my-tickets.php");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $errorMsg = $e->getMessage();
        }
    }
}

// Load CSS & Navbar after all redirects
$extra_css = ['assets/css/checkout.css'];
include 'includes/navbar.php';
?>

<section class="py-5">
    <div class="container">
        <a href="event-details.php?id=<?= $eventId; ?>" class="text-decoration-none text-muted small fw-semibold d-inline-block mb-4">
            <i class="bi bi-arrow-left me-1"></i> Change Seat Selection
        </a>

        <div class="row g-4">
            <!-- Left: Payment Section -->
            <div class="col-lg-7" data-aos="fade-up">
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                    <h4 class="fw-bold mb-1"><i class="bi bi-shield-lock-fill text-primary me-2"></i>Complete Your Booking</h4>
                    <p class="text-muted small mb-4">Secure checkout for <strong><?= htmlspecialchars($event['event_name']); ?></strong></p>

                    <?php if ($errorMsg !== ''): ?>
                        <div class="alert alert-danger py-2 small rounded-3">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($errorMsg); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="checkout.php" id="paymentForm">
                        <input type="hidden" name="event_id" value="<?= $eventId; ?>">
                        <input type="hidden" name="confirm_booking" value="1">
                        <?php foreach ($seatIds as $id): ?>
                            <input type="hidden" name="selected_seats[]" value="<?= $id; ?>">
                        <?php endforeach; ?>

                        <?php if ($isFreeEvent): ?>
                            <div class="alert alert-success rounded-4 p-4 text-center">
                                <i class="bi bi-gift-fill fs-1 d-block mb-2"></i>
                                <h5 class="fw-bold">This is a Free Event!</h5>
                                <p class="small mb-0">No payment is required. Click below to instantly generate your QR E-Ticket.</p>
                            </div>
                        <?php else: ?>
                            <!-- Payment Method Selector -->
                            <label class="form-label fw-semibold small mb-2">Select Payment Method</label>
                            <div class="row g-2 mb-4">
                                <div class="col-4">
                                    <input type="radio" class="btn-check" name="payment_method" id="payCredit" value="Credit Card" checked>
                                    <label class="btn btn-outline-primary w-100 py-2 small fw-semibold" for="payCredit">
                                        <i class="bi bi-credit-card d-block fs-5 mb-1"></i>Credit Card
                                    </label>
                                </div>
                                <div class="col-4">
                                    <input type="radio" class="btn-check" name="payment_method" id="payDebit" value="Debit Card">
                                    <label class="btn btn-outline-primary w-100 py-2 small fw-semibold" for="payDebit">
                                        <i class="bi bi-credit-card-2-front d-block fs-5 mb-1"></i>Debit Card
                                    </label>
                                </div>
                                <div class="col-4">
                                    <input type="radio" class="btn-check" name="payment_method" id="payCash" value="Cash at the Venue">
                                    <label class="btn btn-outline-secondary w-100 py-2 small fw-semibold" for="payCash">
                                        <i class="bi bi-cash-coin d-block fs-5 mb-1"></i>Pay at Venue
                                    </label>
                                </div>
                            </div>

                            <!-- Card Details & Live Virtual Card Preview -->
                            <div id="cardDetailsSection">
                                <div class="virtual-card">
                                    <!-- Top Row: EMV Chip + Contactless + Card Type -->
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="card-chip"></div>
                                            <i class="bi bi-wifi fs-4 text-white text-opacity-75" style="transform: rotate(90deg);"></i>
                                        </div>
                                        <span class="badge bg-white bg-opacity-20 text-white border border-white border-opacity-25 rounded-pill px-3 py-1" id="previewCardType" style="font-size: 0.7rem; letter-spacing: 1px;">
                                            CREDIT CARD
                                        </span>
                                    </div>

                                    <!-- Middle Row: Card Number -->
                                    <div class="my-2">
                                        <div class="card-number-display" id="previewCardNumber">
                                            •••• •••• •••• ••••
                                        </div>
                                    </div>

                                    <!-- Bottom Row: Holder Name + Expiry + Brand Circles -->
                                    <div class="d-flex justify-content-between align-items-end">
                                        <div>
                                            <div class="text-white text-opacity-75" style="font-size: 0.6rem; letter-spacing: 1px;">CARD HOLDER</div>
                                            <div class="fw-semibold small text-truncate" style="max-width: 170px;" id="previewCardName">
                                                <?= strtoupper(htmlspecialchars($_SESSION['full_name'])); ?>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="text-white text-opacity-75" style="font-size: 0.6rem; letter-spacing: 1px;">VALID THRU</div>
                                            <div class="fw-semibold small" id="previewCardExpiry">MM/YY</div>
                                        </div>
                                        <div id="previewCardBrand">
                                            <div class="card-brand-circles"><span></span><span></span></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label fw-semibold small">Cardholder Name</label>
                                        <input type="text" name="card_holder" id="cardNameInput" class="form-control bg-light border-0 py-2"
                                               value="<?= htmlspecialchars($_SESSION['full_name']); ?>" placeholder="Name on card" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold small">Card Number</label>
                                        <input type="text" name="card_number" id="cardNumberInput" class="form-control bg-light border-0 py-2"
                                               placeholder="4532 •••• •••• ••••" maxlength="19" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-semibold small">Expiry Date</label>
                                        <input type="text" name="card_expiry" id="cardExpiryInput" class="form-control bg-light border-0 py-2"
                                               placeholder="MM/YY" maxlength="5" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-semibold small">CVV</label>
                                        <input type="password" name="card_cvv" class="form-control bg-light border-0 py-2"
                                               placeholder="123" maxlength="4" required>
                                    </div>
                                </div>
                            </div>

                            <!-- Cash at Venue Notice -->
                            <div id="cashVenueNotice" class="alert alert-warning rounded-4 p-3 small d-none">
                                <i class="bi bi-clock-history me-1"></i>
                                <strong>Pay at the Venue:</strong> Your seats will be marked as <em>Reserved</em>. Your QR E-Ticket will be activated once payment is completed at the NIIBS counter.
                            </div>
                        <?php endif; ?>

                        <div class="d-grid mt-4">
                            <button type="submit" id="confirmPayBtn" class="btn btn-primary-custom btn-lg rounded-pill fw-bold">
                                <?= $isFreeEvent ? 'Confirm Free Ticket' : 'Pay LKR ' . number_format($totalAmount, 2); ?>
                                <i class="bi bi-check-circle ms-1"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right: Order Summary -->
            <div class="col-lg-5" data-aos="fade-up" data-aos-delay="100">
                <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 100px;">
                    <h5 class="fw-bold mb-3">Order Summary</h5>
                    <h6 class="fw-bold text-primary mb-1"><?= htmlspecialchars($event['event_name']); ?></h6>
                    <p class="small text-muted mb-3">
                        <i class="bi bi-calendar-event me-1"></i> <?= date('M d, Y', strtotime($event['event_date'])); ?> |
                        <i class="bi bi-geo-alt me-1"></i> <?= htmlspecialchars($event['location']); ?>
                    </p>

                    <div class="mb-3">
                        <span class="small text-muted d-block mb-2">Selected Seats (<?= $totalSeats; ?>)</span>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($selectedSeatRows as $sr): ?>
                                <span class="badge bg-primary rounded-pill px-3 py-2">
                                    <?= htmlspecialchars($sr['row_label'] . $sr['seat_number']); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-semibold">LKR <?= number_format($subtotal, 2); ?></span>
                    </div>

                    <?php if ($discountAmount > 0): ?>
                        <div class="d-flex justify-content-between small mb-2 text-success">
                            <span>Group Discount (<?= $appliedPct; ?>%)</span>
                            <span class="fw-semibold">- LKR <?= number_format($discountAmount, 2); ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between fs-5 fw-bold mt-3 pt-2 border-top">
                        <span>Total Payable</span>
                        <span class="text-primary">LKR <?= number_format($totalAmount, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="assets/js/checkout.js"></script>
<?php include 'includes/footer.php'; ?>