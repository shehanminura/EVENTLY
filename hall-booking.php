<?php
session_start();
require_once 'config/db.php';

$errors = [];

// =========================================================
// 1. HANDLE PUBLIC HALL BOOKING REQUEST SUBMISSION (PRG)
// =========================================================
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

    // Validation
    if ($full_name === '' || $email === '' || $contact_number === '' || $event_name === '' || $event_purpose === '' || $requested_date === '' || $start_time === '' || $end_time === '') {
        $errors[] = "Please fill in all required fields marked with (*).";
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if ($requested_date !== '' && $requested_date < date('Y-m-d')) {
        $errors[] = "Requested date cannot be in the past.";
    }

    if ($start_time !== '' && $end_time !== '' && $end_time <= $start_time) {
        $errors[] = "Event end time must be after the start time.";
    }

    if ($expected_participants < 10) {
        $errors[] = "Expected participants must be at least 10 guests.";
    }

    // Check if an official event already occupies the Main Auditorium on that date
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

    // Insert into hall_booking_requests table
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
            $errors[] = "Could not submit your request right now. Please try again later.";
        }
    }
}

// =========================================================
// 2. FETCH UPCOMING SCHEDULED DATES (FOR LIVE AVAILABILITY HINT)
// =========================================================
$busyStmt = $pdo->query("
    SELECT event_name, event_date 
    FROM events 
    WHERE event_date >= CURDATE() AND status != 'Cancelled' 
    ORDER BY event_date ASC
");
$busyDates = $busyStmt->fetchAll();

// Pre-fill user details if logged in
$prefillName  = $_POST['full_name'] ?? ($_SESSION['full_name'] ?? '');
$prefillEmail = $_POST['email'] ?? ($_SESSION['email'] ?? '');

$extra_css = ['assets/css/hall-booking.css'];
include 'includes/navbar.php';
?>

<!-- =========================================================
     HERO SECTION: NIIBS MAIN AUDITORIUM
     ========================================================= -->
<section class="hall-hero-section">
    <div class="container position-relative" style="z-index: 2;">
        <div class="row align-items-center g-5">
            <div class="col-lg-7" data-aos="fade-right">
                <span class="badge bg-white bg-opacity-10 text-info border border-info border-opacity-25 rounded-pill px-3 py-2 mb-3">
                    <i class="bi bi-building-check me-1"></i> NIIBS Campus Venue Reservation
                </span>
                <h1 class="display-5 fw-extrabold mb-3" style="line-height: 1.2;">
                    Host Your Next Grand Event at the <span class="text-info">NIIBS Main Auditorium</span>
                </h1>
                <p class="lead text-white text-opacity-75 mb-4">
                    Equipped with modern acoustic engineering, 4K projection, full air-conditioning, and tiered seating for up to 500 guests—ideal for conferences, convocations, cultural festivals, and corporate seminars.
                </p>

                <div class="d-flex flex-wrap gap-3 mb-5">
                    <a href="#booking-request-form" class="btn btn-primary-custom btn-lg rounded-pill px-4">
                        <i class="bi bi-calendar-plus me-2"></i>Request Hall Booking
                    </a>
                    <a href="#venue-gallery" class="btn btn-outline-light btn-lg rounded-pill px-4">
                        <i class="bi bi-images me-2"></i>Explore Venue
                    </a>
                </div>

                <!-- Quick Venue Highlights -->
                <div class="row g-3">
                    <div class="col-6 col-sm-3">
                        <div class="hall-stat-pill text-center">
                            <div class="fs-4 fw-bold text-info">500+</div>
                            <div class="small text-white text-opacity-75">Seat Capacity</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="hall-stat-pill text-center">
                            <div class="fs-4 fw-bold text-warning">4K</div>
                            <div class="small text-white text-opacity-75">Laser Visuals</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="hall-stat-pill text-center">
                            <div class="fs-4 fw-bold text-success">100%</div>
                            <div class="small text-white text-opacity-75">Central A/C</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="hall-stat-pill text-center">
                            <div class="fs-4 fw-bold text-white">24/7</div>
                            <div class="small text-white text-opacity-75">Backup Power</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Hero Feature Photo -->
            <div class="col-lg-5" data-aos="fade-left">
                <div class="venue-gallery-card shadow-lg" style="height: 390px;"
                     data-img="https://images.unsplash.com/photo-1517457373958-b7bdd4587205?auto=format&fit=crop&w=1200&q=80"
                     data-title="NIIBS Main Auditorium - Panoramic Stage View"
                     data-desc="Tiered ergonomic seating with unobstructed stage visibility and concert-grade line-array sound.">
                    <img src="https://images.unsplash.com/photo-1517457373958-b7bdd4587205?auto=format&fit=crop&w=1000&q=80"
                         onerror="this.onerror=null; this.src='assets/image/Defult_event.png';"
                         alt="NIIBS Main Auditorium">
                    <div class="venue-gallery-overlay">
                        <span class="badge bg-primary rounded-pill align-self-start mb-2 px-3">Main Auditorium</span>
                        <h5 class="fw-bold mb-1">Manelwatta Campus, Kelaniya</h5>
                        <p class="small text-white text-opacity-75 mb-0"><i class="bi bi-zoom-in me-1"></i>Click to inspect venue view</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================
     VENUE PHOTO GALLERY SHOWCASE
     ========================================================= -->
<section class="py-5" id="venue-gallery">
    <div class="container pt-3">
        <div class="text-center mb-5" data-aos="fade-up">
            <h6 class="text-primary fw-bold text-uppercase mb-1">Inside Our Campus Venue</h6>
            <h2 class="fw-bold">Auditorium &amp; Facility Gallery</h2>
            <p class="text-muted small">Click any photograph to view full details of our auditorium spaces</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-6" data-aos="fade-up">
                <div class="venue-gallery-card" style="height: 340px;"
                     data-img="https://images.unsplash.com/photo-1505373877841-8d25f7d46678?auto=format&fit=crop&w=1200&q=80"
                     data-title="Main Stage & Conference Setup"
                     data-desc="Wide wooden stage platform equipped with podiums, wireless microphones, and dual projection screens.">
                    <img src="https://images.unsplash.com/photo-1505373877841-8d25f7d46678?auto=format&fit=crop&w=900&q=80"
                         onerror="this.onerror=null; this.src='assets/image/Defult_event.png';"
                         alt="Main Stage Setup">
                    <div class="venue-gallery-overlay">
                        <h5 class="fw-bold mb-1">Main Stage &amp; Podium</h5>
                        <p class="small text-white text-opacity-75 mb-0">Ideal for keynote speeches, panels, and cultural performances</p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="100">
                <div class="venue-gallery-card" style="height: 340px;"
                     data-img="https://images.unsplash.com/photo-1475721027785-f74eccf877e2?auto=format&fit=crop&w=1200&q=80"
                     data-title="Pro Audio & Lighting Control Booth"
                     data-desc="Dedicated sound engineering desk with intelligent stage spotlights and ambient LED wash.">
                    <img src="https://images.unsplash.com/photo-1475721027785-f74eccf877e2?auto=format&fit=crop&w=700&q=80"
                         onerror="this.onerror=null; this.src='assets/image/Defult_event.png';"
                         alt="Sound and Lighting">
                    <div class="venue-gallery-overlay">
                        <h6 class="fw-bold mb-1">Sound &amp; Stage Lighting</h6>
                        <p class="small text-white text-opacity-75 mb-0">Digital audio &amp; spotlight control</p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="150">
                <div class="venue-gallery-card" style="height: 340px;"
                     data-img="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1200&q=80"
                     data-title="Tiered Audience Seating & Foyer"
                     data-desc="Cushioned auditorium seating with wide aisles, clear row numbering, and spacious registration lobby.">
                    <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=700&q=80"
                         onerror="this.onerror=null; this.src='assets/image/Defult_event.png';"
                         alt="Audience Seating">
                    <div class="venue-gallery-overlay">
                        <h6 class="fw-bold mb-1">Tiered Seating &amp; Lobby</h6>
                        <p class="small text-white text-opacity-75 mb-0">Comfortable 500-seat capacity</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================
     HALL SPECIFICATIONS & INCLUDED AMENITIES
     ========================================================= -->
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
                    <h5 class="fw-bold mb-2">VIP Lounge &amp; Green Rooms</h5>
                    <p class="text-muted small mb-0">Private backstage preparation rooms for speakers/performers plus a spacious reception lobby for registration &amp; refreshments.</p>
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

<!-- =========================================================
     PUBLIC HALL BOOKING REQUEST FORM SECTION
     ========================================================= -->
<section class="py-5" id="booking-request-form">
    <div class="container pb-4">
        <div class="row g-4 align-items-start">
            <!-- Left Sticky Venue Guidelines Card -->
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
                            <strong class="d-block">Confirmation &amp; Setup</strong>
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
                                        &bull; <strong><?= date('M d, Y', strtotime($bd['event_date'])); ?></strong> – <?= htmlspecialchars($bd['event_name']); ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Hall Booking Request Form -->
            <div class="col-lg-8" data-aos="fade-up" data-aos-delay="100">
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
                            2. Event &amp; Schedule Details
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Event Title <span class="text-danger">*</span></label>
                                <input type="text" name="event_name" class="form-control bg-light border-0 py-2"
                                       placeholder="e.g., Annual Tech Symposium 2026" value="<?= htmlspecialchars($_POST['event_name'] ?? ''); ?>" required>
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
                                       min="<?= date('Y-m-d', strtotime('+1 day')); ?>"
                                       class="form-control bg-light border-0 py-2"
                                       value="<?= htmlspecialchars($_POST['requested_date'] ?? ''); ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Start Time <span class="text-danger">*</span></label>
                                <input type="time" name="start_time" id="startTimeInput"
                                       class="form-control bg-light border-0 py-2"
                                       value="<?= htmlspecialchars($_POST['start_time'] ?? '09:00'); ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">End Time <span class="text-danger">*</span></label>
                                <input type="time" name="end_time" id="endTimeInput"
                                       class="form-control bg-light border-0 py-2"
                                       value="<?= htmlspecialchars($_POST['end_time'] ?? '16:00'); ?>" required>
                            </div>

                            <!-- Live Busy Date Alert -->
                            <div class="col-12">
                                <div id="busyDateWarning" class="alert alert-warning py-2 small rounded-3 mb-0 d-none"></div>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold">Expected Participants <span class="text-danger">*</span></label>
                                <input type="number" name="expected_participants" id="expectedParticipantsInput"
                                       min="10" max="600" class="form-control bg-light border-0 py-2"
                                       placeholder="e.g., 250" value="<?= htmlspecialchars($_POST['expected_participants'] ?? ''); ?>" required>
                                <div id="capacityHintText" class="small text-muted mt-1">Maximum hall capacity: 500 guests.</div>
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

<!-- =========================================================
     GALLERY LIGHTBOX MODAL
     ========================================================= -->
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

<!-- Pass Scheduled Dates to External JS -->
<script>
    window.BUSY_HALL_DATES = <?= json_encode($busyDates); ?>;
</script>
<script src="assets/js/hall-booking.js"></script>

<?php include 'includes/footer.php'; ?>