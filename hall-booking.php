<?php
session_start();
require_once 'config/db.php';

$errors = [];

// Handle public hall booking request submission (PRG pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_hall_request'])) {
    $full_name             = trim($_POST['full_name'] ?? '');
    $organization_name     = trim($_POST['organization_name'] ?? '');
    $email                 = trim($_POST['email'] ?? '');
    $contact_number        = trim($_POST['contact_number'] ?? '');
    $event_name            = trim($_POST['event_name'] ?? '');
    $event_purpose         = trim($_POST['event_purpose'] ?? '');
    $requested_date        = $_POST['requested_date'] ?? '';
    $start_time            = $_POST['start_time'] ?? '';
    $end_time              = $_POST['end_time'] ?? '';
    $expected_participants = (int)($_POST['expected_participants'] ?? 0);

    // Basic required field & format validation
    if (
        $full_name === '' || $email === '' || $contact_number === '' ||
        $event_name === '' || $event_purpose === '' || $requested_date === '' ||
        $start_time === '' || $end_time === ''
    ) {
        $errors[] = "Please fill in all required fields marked with (*).";
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Matches HTML min attribute (at least 1 day in advance)
    if ($requested_date !== '' && $requested_date < date('Y-m-d', strtotime('+1 day'))) {
        $errors[] = "Requested date must be at least one day in advance.";
    }

    if ($start_time !== '' && $end_time !== '' && $end_time <= $start_time) {
        $errors[] = "Event end time must be after the start time.";
    }

    // Match UI hall capacity (10 to 886 seats)
    if ($expected_participants < 10 || $expected_participants > 886) {
        $errors[] = "Expected participants must be between 10 and 886 guests.";
    }

    // Check date conflict against non-cancelled events
    if (empty($errors)) {
        $chkConflict = $pdo->prepare("
            SELECT event_name FROM events
            WHERE event_date = :dt AND status != 'Cancelled'
            LIMIT 1
        ");
        $chkConflict->execute([':dt' => $requested_date]);
        $existingEvent = $chkConflict->fetch();

        if ($existingEvent) {
            $errors[] = "The Main Auditorium is already booked on " . date('M d, Y', strtotime($requested_date)) . " for \"" . $existingEvent['event_name'] . "\". Please choose an available date.";
        }
    }

    // Save request and redirect to avoid duplicate POST on refresh
    if (empty($errors)) {
        try {
            $ins = $pdo->prepare("
                INSERT INTO hall_booking_requests
                (full_name, organization_name, email, contact_number, event_name, event_purpose, requested_date, start_time, end_time, expected_participants)
                VALUES (:fn, :org, :em, :cnt, :ename, :epurp, :rdate, :stime, :etime, :part)
            ");
            $ins->execute([
                ':fn'    => $full_name,
                ':org'   => $organization_name,
                ':em'    => $email,
                ':cnt'   => $contact_number,
                ':ename' => $event_name,
                ':epurp' => $event_purpose,
                ':rdate' => $requested_date,
                ':stime' => $start_time,
                ':etime' => $end_time,
                ':part'  => $expected_participants
            ]);

            $_SESSION['swal'] = [
                'icon'  => 'success',
                'title' => 'Hall Request Submitted!',
                'text'  => 'Thank you! Our NIIBS administration team will review your request and contact you via email/phone shortly.'
            ];
            header("Location: hall-booking.php");
            exit;
        } catch (Exception $e) {
            error_log('Hall booking insert failed: ' . $e->getMessage());
            $errors[] = "Could not submit your request right now. Please try again later.";
        }
    }
}

// Fetch upcoming booked dates for availability notes & AngularJS conflict check
$busyStmt = $pdo->query("
    SELECT event_name, event_date
    FROM events
    WHERE event_date >= CURDATE() AND status != 'Cancelled'
    ORDER BY event_date ASC
");
$busyDates = $busyStmt->fetchAll(PDO::FETCH_ASSOC);

// Pre-fill user details from POST or session
$prefillName  = $_POST['full_name'] ?? ($_SESSION['full_name'] ?? '');
$prefillEmail = $_POST['email'] ?? ($_SESSION['email'] ?? '');

$extra_css = ['assets/css/mini-hero.css', 'assets/css/hall-booking.css'];
include 'includes/navbar.php';

$miniHero = [
    'tag'       => 'Current Page',
    'page_name' => 'Hall Booking'
];
include 'includes/mini_hero.php';
?>

<!-- Venue Photo Gallery -->
<section class="py-5" id="venue-gallery">
    <div class="container pt-3">
        <div class="text-center mb-5" data-aos="fade-up">
            <h6 class="text-primary fw-bold text-uppercase mb-1">Inside Our Campus Venue</h6>
            <h2 class="fw-bold">Auditorium & Facility Gallery</h2>
            <p class="text-muted small">Click any photograph to view full details of our auditorium spaces</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-6" data-aos="fade-up">
                <div class="venue-gallery-card" style="height: 340px;"
                     data-img="assets/image/system_image/stage.png"
                     data-title="Main Stage & Conference Setup"
                     data-desc="Wide wooden stage platform equipped with podiums, wireless microphones, and dual projection screens.">
                    <img src="assets/image/system_image/stage.png"
                         onerror="this.onerror=null; this.src='assets/images/Defult_event.png';"
                         alt="Main Stage Setup">
                    <div class="venue-gallery-overlay">
                        <h5 class="fw-bold mb-1">Main Stage & Podium</h5>
                        <p class="small text-white text-opacity-75 mb-0">Ideal for keynote speeches, panels, and cultural performances</p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="100">
                <div class="venue-gallery-card" style="height: 340px;"
                     data-img="assets/image/system_image/midea.png"
                     data-title="Pro Audio & Lighting Control Booth"
                     data-desc="Dedicated sound engineering desk with intelligent stage spotlights and ambient LED wash.">
                    <img src="assets/image/system_image/midea.png"
                         onerror="this.onerror=null; this.src='assets/images/Defult_event.png';"
                         alt="Sound and Lighting">
                    <div class="venue-gallery-overlay">
                        <h6 class="fw-bold mb-1">Sound & Stage Lighting</h6>
                        <p class="small text-white text-opacity-75 mb-0">Digital audio & spotlight control</p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="150">
                <div class="venue-gallery-card" style="height: 340px;"
                     data-img="assets/image/system_image/seat.png"
                     data-title="Tiered Audience Seating & Foyer"
                     data-desc="Cushioned auditorium seating with wide aisles, clear row numbering, and spacious registration lobby.">
                    <img src="assets/image/system_image/seat.png"
                         onerror="this.onerror=null; this.src='assets/images/Defult_event.png';"
                         alt="Audience Seating">
                    <div class="venue-gallery-overlay">
                        <h6 class="fw-bold mb-1">Tiered Seating & Lobby</h6>
                        <p class="small text-white text-opacity-75 mb-0">Comfortable 880+ seat capacity</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Hall Facilities -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h6 class="text-primary fw-bold text-uppercase mb-1">Included Facilities</h6>
            <h2 class="fw-bold">Everything You Need for a Seamless Event</h2>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-4" data-aos="fade-up">
                <div class="amenity-card">
                    <div class="step-icon"><i class="bi bi-people-fill"></i></div>
                    <h5 class="fw-bold mb-2">500+ Tiered Seating</h5>
                    <p class="text-muted small mb-0">Ergonomic cushioned seating arranged in stadium tiers so every attendee enjoys an unobstructed view of the stage.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="50">
                <div class="amenity-card">
                    <div class="step-icon" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                        <i class="bi bi-speaker-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Concert-Grade Sound</h5>
                    <p class="text-muted small mb-0">Full-range line-array speaker system, 6 wireless microphones, podium mics, and dedicated audio technician support.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                <div class="amenity-card">
                    <div class="step-icon" style="background: rgba(244, 63, 94, 0.12); color: #F43F5E;">
                        <i class="bi bi-display"></i>
                    </div>
                    <h5 class="fw-bold mb-2">4K Laser Projection</h5>
                    <p class="text-muted small mb-0">High-brightness widescreen laser projectors with HDMI/wireless presentation inputs for crystal-clear visuals.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4" data-aos="fade-up">
                <div class="amenity-card">
                    <div class="step-icon" style="background: rgba(6, 182, 212, 0.12); color: #06B6D4;">
                        <i class="bi bi-snow2"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Silent Central A/C</h5>
                    <p class="text-muted small mb-0">High-efficiency climate control keeps the entire auditorium cool and comfortable even during full-capacity events.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="50">
                <div class="amenity-card">
                    <div class="step-icon" style="background: rgba(245, 158, 11, 0.12); color: #F59E0B;">
                        <i class="bi bi-door-open-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">VIP Lounge & Green Rooms</h5>
                    <p class="text-muted small mb-0">Private backstage preparation rooms for speakers/performers plus a spacious reception lobby for registration & refreshments.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                <div class="amenity-card">
                    <div class="step-icon" style="background: rgba(99, 102, 241, 0.12); color: #6366F1;">
                        <i class="bi bi-car-front-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Ample Campus Parking</h5>
                    <p class="text-muted small mb-0">Dedicated paved parking inside the NIIBS Manelwatta premises with campus security and backup generator power.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Hall Seating Map -->
<section class="py-5" id="hall-map">
    <div class="container">
        <div class="text-center mb-4">
            <h6 class="text-primary fw-bold text-uppercase mb-1">Venue Layout</h6>
            <h2 class="fw-bold">Main Hall Seating Map</h2>
            <p class="text-muted small mb-0">Main Floor & Balcony seating overview (886 seats total)</p>
        </div>

        <div class="hall-map-card">
            <img src="assets/image/system_image/map.png"
                 onerror="this.onerror=null; this.src='assets/images/Defult_event.png';"
                 alt="NIIBS Main Hall Seating Map">
        </div>
    </div>
</section>

<!-- Hall Booking Request Section -->
<section class="py-5" id="booking-request-form">
    <div class="container pb-4">
        <div class="row g-4 align-items-start">
            <!-- Left Guidelines Sidebar -->
            <div class="col-lg-4" data-aos="fade-up">
                <div class="venue-info-sidebar sticky-top" style="top: 100px;">
                    <span class="badge bg-white bg-opacity-15 text-info rounded-pill px-3 py-1 mb-3">
                        Booking Information
                    </span>
                    <h4 class="fw-bold mb-3">How Hall Reservation Works</h4>
                    <p class="small text-white text-opacity-75 mb-4">
                        External organizations, student societies, and event organizers can request the NIIBS Main Auditorium by submitting this form.
                    </p>

                    <div class="d-flex gap-3 mb-3">
                        <div class="fw-bold text-info">01.</div>
                        <div class="small">
                            <strong class="d-block">Submit Request</strong>
                            <span class="text-white text-opacity-75">Provide your event date, time slot, and expected guest count.</span>
                        </div>
                    </div>

                    <div class="d-flex gap-3 mb-3">
                        <div class="fw-bold text-info">02.</div>
                        <div class="small">
                            <strong class="d-block">Admin Verification</strong>
                            <span class="text-white text-opacity-75">Our venue coordinator checks schedule availability within 24 hours.</span>
                        </div>
                    </div>

                    <div class="d-flex gap-3 mb-4">
                        <div class="fw-bold text-info">03.</div>
                        <div class="small">
                            <strong class="d-block">Confirmation & Setup</strong>
                            <span class="text-white text-opacity-75">Receive official approval and coordinate stage/AV setup with our Hall Manager.</span>
                        </div>
                    </div>

                    <hr class="border-white border-opacity-25 my-4">

                    <div class="small">
                        <div class="mb-2"><i class="bi bi-clock text-info me-2"></i><strong>Operating Hours:</strong> 8:00 AM – 10:00 PM</div>
                        <div class="mb-2"><i class="bi bi-geo-alt text-info me-2"></i><strong>Location:</strong> NIIBS, Manelwatta, Bollegala, Kelaniya</div>
                        <div><i class="bi bi-telephone text-info me-2"></i><strong>Hall Desk:</strong> +94 11 290 4676</div>
                    </div>

                    <?php if (!empty($busyDates)): ?>
                        <div class="mt-4 p-3 rounded-4" style="background: rgba(255,255,255,0.08);">
                            <div class="small fw-bold text-warning mb-2">
                                <i class="bi bi-calendar-x me-1"></i> Upcoming Occupied Dates
                            </div>
                            <ul class="list-unstyled small mb-0 text-white text-opacity-75">
                                <?php foreach (array_slice($busyDates, 0, 4) as $bd): ?>
                                    <li class="mb-1">
                                        • <strong><?= date('M d, Y', strtotime($bd['event_date'])); ?></strong> – <?= htmlspecialchars($bd['event_name']); ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- AngularJS: Scoped strictly to the reservation form card -->
            <div class="col-lg-8" data-aos="fade-up" data-aos-delay="100" ng-app="hallBookingApp" ng-controller="HallBookingCtrl">
                <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5">
                    <div class="mb-4">
                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-1 mb-2">
                            Official Reservation Form
                        </span>
                        <h3 class="fw-bold mb-1">Request Main Auditorium Booking</h3>
                        <p class="text-muted small mb-0">Fill in your contact and event details below to request a date.</p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger py-2 small rounded-3">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= htmlspecialchars($err); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- AngularJS: Live summary bar for title, date, duration, and conflicts -->
                    <div class="alert rounded-3 small py-2 px-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2"
                         ng-class="conflictEvent ? 'alert-warning' : 'alert-info'"
                         ng-if="eventName || requestedDate || participants">
                        <div>
                            <strong>Live Summary:</strong>
                            {{ eventName || 'Untitled Event' }}
                            <span ng-if="requestedDate"> • {{ requestedDate }}</span>
                            <span ng-if="durationHours > 0"> • {{ durationHours }} hrs</span>
                            <div class="mt-1 fw-semibold" ng-if="conflictEvent">
                                <i class="bi bi-exclamation-circle-fill me-1"></i> Occupied by: {{ conflictEvent }} (Please select another date)
                            </div>
                        </div>
                        <span class="badge bg-primary" ng-if="participants">{{ participants }} guests</span>
                    </div>

                    <form method="POST" action="hall-booking.php#booking-request-form" id="hallBookingForm">
                        <input type="hidden" name="submit_hall_request" value="1">

                        <!-- Organizer Info -->
                        <h6 class="fw-bold text-primary text-uppercase small mb-3" style="letter-spacing: 0.8px;">
                            1. Organizer / Applicant Details
                        </h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control bg-light border-0 py-2"
                                       placeholder="e.g., Kasun Perera" value="<?= htmlspecialchars($prefillName); ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Organization / Club / Institute</label>
                                <input type="text" name="organization_name" class="form-control bg-light border-0 py-2"
                                       placeholder="e.g., NIIBS IT Society / ABC Pvt Ltd" value="<?= htmlspecialchars($_POST['organization_name'] ?? ''); ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control bg-light border-0 py-2"
                                       placeholder="organizer@example.com" value="<?= htmlspecialchars($prefillEmail); ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Contact Number <span class="text-danger">*</span></label>
                                <input type="text" name="contact_number" class="form-control bg-light border-0 py-2"
                                       placeholder="0771234567" value="<?= htmlspecialchars($_POST['contact_number'] ?? ''); ?>" required>
                            </div>
                        </div>

                        <!-- Event & Schedule Info -->
                        <h6 class="fw-bold text-primary text-uppercase small mb-3" style="letter-spacing: 0.8px;">
                            2. Event & Schedule Details
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Event Title <span class="text-danger">*</span></label>
                                <input type="text" name="event_name" ng-model="eventName"
                                       ng-init="eventName = <?= htmlspecialchars(json_encode($_POST['event_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                       class="form-control bg-light border-0 py-2"
                                       placeholder="e.g., Annual Tech Symposium 2026" required>
                            </div>

                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Event Category / Purpose <span class="text-danger">*</span></label>
                                <select name="event_purpose" class="form-select bg-light border-0 py-2" required>
                                    <option value="">Select Purpose</option>
                                    <?php
                                        $purposes = [
                                            'Academic Conference / Symposium',
                                            'Seminar / Workshop',
                                            'Cultural Show / Concert',
                                            'Award Ceremony / Convocation',
                                            'Corporate / External Gathering',
                                            'Other Special Event'
                                        ];
                                        $selPurpose = $_POST['event_purpose'] ?? '';
                                        foreach ($purposes as $p) {
                                            $sel = ($selPurpose === $p) ? 'selected' : '';
                                            echo "<option value=\"" . htmlspecialchars($p) . "\" $sel>" . htmlspecialchars($p) . "</option>";
                                        }
                                    ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Preferred Date <span class="text-danger">*</span></label>
                                <input type="date" name="requested_date" id="requestedDateInput"
                                       ng-model="requestedDate"
                                       ng-init="requestedDate = <?= htmlspecialchars(json_encode($_POST['requested_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                       min="<?= date('Y-m-d', strtotime('+1 day')); ?>"
                                       class="form-control bg-light border-0 py-2" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Start Time <span class="text-danger">*</span></label>
                                <input type="time" name="start_time" id="startTimeInput"
                                       ng-model="startTime"
                                       ng-init="startTime = <?= htmlspecialchars(json_encode($_POST['start_time'] ?? '09:00'), ENT_QUOTES, 'UTF-8'); ?>"
                                       class="form-control bg-light border-0 py-2" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">End Time <span class="text-danger">*</span></label>
                                <input type="time" name="end_time" id="endTimeInput"
                                       ng-model="endTime"
                                       ng-init="endTime = <?= htmlspecialchars(json_encode($_POST['end_time'] ?? '16:00'), ENT_QUOTES, 'UTF-8'); ?>"
                                       class="form-control bg-light border-0 py-2" required>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold">Expected Participants <span class="text-danger">*</span></label>
                                <input type="number" name="expected_participants" id="expectedParticipantsInput"
                                       ng-model="participants"
                                       ng-init="participants = <?= (int)($_POST['expected_participants'] ?? 0) ?: "''"; ?>"
                                       min="10" max="886" class="form-control bg-light border-0 py-2"
                                       placeholder="e.g., 250" required>
                                <div class="small mt-1" ng-class="getCapacityClass()">
                                    {{ getCapacityText() }}
                                </div>
                            </div>
                        </div>

                        <div class="d-grid mt-4 pt-2">
                            <button type="submit" id="submitHallRequestBtn" class="btn btn-primary-custom btn-lg rounded-pill fw-bold">
                                Submit Hall Booking Request <i class="bi bi-send-fill ms-2"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Gallery Lightbox Modal -->
<div class="modal fade" id="galleryPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
            <div class="modal-body p-0 position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 bg-dark bg-opacity-50 p-2 rounded-circle" data-bs-dismiss="modal"></button>
                <img src="" id="galleryModalImg" class="w-100" style="max-height: 460px; object-fit: cover;" alt="Venue Preview">
                <div class="p-4">
                    <h5 class="fw-bold mb-1" id="galleryModalTitle"></h5>
                    <p class="text-muted small mb-0" id="galleryModalDesc"></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- AngularJS: Live summary, conflict, duration & capacity controller -->
<script>
    window.BUSY_HALL_DATES = <?= json_encode($busyDates, JSON_HEX_TAG | JSON_HEX_AMP); ?>;
</script>
<script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.8.2/angular.min.js"></script>
<script>
angular.module('hallBookingApp', [])
    .controller('HallBookingCtrl', ['$scope', '$window', function($scope, $window) {
        const busyDates = Array.isArray($window.BUSY_HALL_DATES) ? $window.BUSY_HALL_DATES : [];
        const maxCapacity = 886;

        $scope.eventName = '';
        $scope.requestedDate = '';
        $scope.startTime = '09:00';
        $scope.endTime = '16:00';
        $scope.participants = '';
        $scope.conflictEvent = null;
        $scope.durationHours = 0;

        function computeDuration() {
            if (!$scope.startTime || !$scope.endTime) {
                $scope.durationHours = 0;
                return;
            }
            const [sh, sm] = $scope.startTime.split(':').map(Number);
            const [eh, em] = $scope.endTime.split(':').map(Number);
            if ([sh, sm, eh, em].some(Number.isNaN)) {
                $scope.durationHours = 0;
                return;
            }
            const diffMins = (eh * 60 + em) - (sh * 60 + sm);
            $scope.durationHours = diffMins > 0 ? Math.round((diffMins / 60) * 10) / 10 : 0;
        }

        $scope.getCapacityText = function() {
            const count = parseInt($scope.participants, 10) || 0;
            if (count > maxCapacity) {
                return `Exceeds standard auditorium seating (${maxCapacity} max).`;
            }
            if (count > 0) {
                const pct = Math.round((count / maxCapacity) * 100);
                return `Fits comfortably (${pct}% of ${maxCapacity} hall capacity).`;
            }
            return `Maximum hall capacity: ${maxCapacity} seats.`;
        };

        $scope.getCapacityClass = function() {
            const count = parseInt($scope.participants, 10) || 0;
            if (count > maxCapacity) return 'text-danger fw-semibold';
            if (count > 0) return 'text-success';
            return 'text-muted';
        };

        $scope.$watch('requestedDate', function(newDate) {
            if (!newDate) {
                $scope.conflictEvent = null;
                return;
            }
            const match = busyDates.find(function(item) {
                return item.event_date === newDate;
            });
            $scope.conflictEvent = match ? match.event_name : null;
        });

        $scope.$watchGroup(['startTime', 'endTime'], computeDuration);
    }]);
</script>
<script src="assets/js/hall-booking.js"></script>

<?php include 'includes/footer.php'; ?>
