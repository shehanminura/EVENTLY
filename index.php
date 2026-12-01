<?php
require_once 'config/db.php';

$extra_css = ['assets/css/hero.css', 'assets/css/home.css'];
$extra_css = ['assets/css/hero.css', 'assets/css/home.css', 'assets/css/special-events.css'];
include 'includes/navbar.php';

/**
 * Resolve Event Image Path:
 * - Online URL (http/https) -> returns the URL directly
 * - Local path or filename  -> checks assets/images/ folder
 * - Missing/Empty           -> falls back to default image
 */
function getEventImage($dbPath) {
    $defaultImg = 'assets/images/Defult_event.png';
    $path = trim($dbPath ?? '');

    if ($path === '') {
        return $defaultImg;
    }

    // 1. Online URL එකක් නම් කෙලින්ම return කරන්න
    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    // 2. Windows backslashes (\) තිබුණොත් (/) වලට හරවන්න
    $path = str_replace('\\', '/', $path);
    $path = ltrim($path, '/');

    // File name එක විතරක් save වෙලා තිබුණොත් 'assets/images/' එකතු කරන්න
    if (strpos($path, '/') === false) {
        $path = 'assets/images/' . $path;
    }

    // Local file එක ඇත්තටම server එකේ තියෙනවද කියලා check කරන්න
    if (file_exists(__DIR__ . '/' . $path)) {
        return $path;
    }

    return $defaultImg;
}

// Search & Filter values (GET method)
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$date   = isset($_GET['date']) ? trim($_GET['date']) : '';
$access = isset($_GET['access']) ? trim($_GET['access']) : '';

// Database Query
$sql = "SELECT * FROM events WHERE status != 'Cancelled'";
$params = [];

if ($search !== '') {
    $sql .= " AND (event_name LIKE :search OR location LIKE :search OR event_description LIKE :search)";
    $params[':search'] = "%$search%";
}
if ($date !== '') {
    $sql .= " AND event_date = :event_date";
    $params[':event_date'] = $date;
}
if ($access !== '') {
    $sql .= " AND event_type = :event_type";
    $params[':event_type'] = $access;
}

$sql .= " ORDER BY event_date ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

// Campus showcase image (uses local system image if present, otherwise clean fallback)
$campusImg = file_exists(__DIR__ . '/assets/image/system_image/hrimage1.png')
    ? 'assets/image/system_image/hrimage1.png'
    : 'https://images.unsplash.com/photo-1517457373958-b7bdd4587205?auto=format&fit=crop&w=1000&q=80';
?>

<!-- Reusable Hero Section -->
<?php include 'includes/hero.php'; ?>

<!-- Search Bar Section -->
<section class="search-wrapper">
    <div class="container">
        <div class="search-card">
            <form action="index.php#events" method="GET" class="row g-3 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="q" value="<?= htmlspecialchars($search); ?>" class="form-control bg-light border-0 py-2" placeholder="Search event name, venue, or keyword...">
                    </div>
                </div>
                <div class="col-md-3">
                    <input type="date" name="date" value="<?= htmlspecialchars($date); ?>" class="form-control bg-light border-0 py-2">
                </div>
                <div class="col-md-2">
                    <select name="access" class="form-select bg-light border-0 py-2">
                        <option value="">All Events</option>
                        <option value="Open to All" <?= ($access === 'Open to All') ? 'selected' : ''; ?>>Open to All</option>
                        <option value="Students Only" <?= ($access === 'Students Only') ? 'selected' : ''; ?>>Students Only</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary-custom py-2 rounded-3">
                        <i class="bi bi-funnel-fill me-1"></i> Find Events
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- All Events Section -->
<section id="events" class="py-5 mt-3">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h6 class="text-primary fw-bold text-uppercase mb-1">Upcoming Schedule</h6>
                <h2 class="fw-bold mb-0">All Campus Events</h2>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2">
                    <?= count($events); ?> Event<?= count($events) === 1 ? '' : 's'; ?> Available
                </span>
                <?php if ($search !== '' || $date !== '' || $access !== ''): ?>
                    <a href="index.php#events" class="text-decoration-none fw-semibold text-danger small">
                        <i class="bi bi-x-circle me-1"></i>Clear Filters
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="row g-4">
            <?php if (count($events) > 0): ?>
                <?php foreach ($events as $event): ?>
                    <?php $imgSrc = getEventImage($event['image_path']); ?>
                    <div class="col-lg-4 col-md-6" data-aos="fade-up">
                        <div class="card event-card h-100">
                            <div class="event-img-wrapper">
                                <img src="<?= htmlspecialchars($imgSrc); ?>" 
                                     alt="<?= htmlspecialchars($event['event_name']); ?>"
                                     onerror="this.onerror=null; this.src='assets/images/Defult_event.png';">
                                <span class="badge-access <?= ($event['event_type'] === 'Open to All') ? 'bg-success text-white' : 'bg-warning text-dark'; ?>">
                                    <?= htmlspecialchars($event['event_type']); ?>
                                </span>
                            </div>
                            <div class="card-body p-4 d-flex flex-column">
                                <h5 class="card-title fw-bold mb-3"><?= htmlspecialchars($event['event_name']); ?></h5>
                                <div class="small text-muted d-flex flex-column gap-2 mb-4">
                                    <div>
                                        <i class="bi bi-calendar-event text-primary me-2"></i>
                                        <?= date('M d, Y', strtotime($event['event_date'])); ?>
                                    </div>
                                    <div>
                                        <i class="bi bi-clock text-primary me-2"></i>
                                        <?= date('h:i A', strtotime($event['start_time'])) . ' - ' . date('h:i A', strtotime($event['end_time'])); ?>
                                    </div>
                                    <div>
                                        <i class="bi bi-geo-alt text-primary me-2"></i>
                                        <?= htmlspecialchars($event['location']); ?>
                                    </div>
                                </div>
                                <div class="mt-auto d-flex justify-content-between align-items-center pt-3 border-top">
                                    <span class="fw-bold fs-5">
                                        <?= ($event['ticket_price'] == 0) ? 'Free' : 'LKR ' . number_format($event['ticket_price'], 2); ?>
                                    </span>
                                    <?php if ($event['status'] === 'Sold Out'): ?>
                                        <span class="badge bg-danger rounded-pill px-3 py-2">Sold Out</span>
                                    <?php else: ?>
                                        <a href="event-details.php?id=<?= $event['event_id']; ?>" class="btn btn-primary-custom btn-sm rounded-pill px-3 py-2">
                                            Book Seat <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <i class="bi bi-calendar-x display-4 text-muted mb-3 d-block"></i>
                    <h5 class="fw-bold text-muted">No events found</h5>
                    <p class="text-muted small">Try adjusting your search keyword, date, or event type filter.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Quick System Stats (Speed Count-Up) -->
<section class="py-5" id="quick-stats">
    <div class="container">
        <div class="row g-4">
            <div class="col-6 col-lg-3">
                <div class="stats-counter-card">
                    <div class="stats-counter-icon" style="background: rgba(79, 70, 229, 0.12); color: #4F46E5;">
                        <i class="bi bi-calendar-check-fill"></i>
                    </div>
                    <div class="stats-counter-value text-primary speed-count" data-target="24" data-suffix="+">0</div>
                    <div class="stats-counter-label">Total Events</div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="stats-counter-card">
                    <div class="stats-counter-icon" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="stats-counter-value text-success speed-count" data-target="1450" data-suffix="+">0</div>
                    <div class="stats-counter-label">Registered Users</div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="stats-counter-card">
                    <div class="stats-counter-icon" style="background: rgba(236, 72, 153, 0.12); color: #EC4899;">
                        <i class="bi bi-ticket-perforated-fill"></i>
                    </div>
                    <div class="stats-counter-value speed-count" style="color: #EC4899;" data-target="3280" data-suffix="+">0</div>
                    <div class="stats-counter-label">Tickets Sold</div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="stats-counter-card">
                    <div class="stats-counter-icon" style="background: rgba(245, 158, 11, 0.12); color: #F59E0B;">
                        <i class="bi bi-building-fill-check"></i>
                    </div>
                    <div class="stats-counter-value text-warning speed-count" data-target="886" data-suffix="">0</div>
                    <div class="stats-counter-label">Auditorium Seats</div>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="assets/js/counter-stats.js" defer></script>

<!--Event info  -->
<?php include 'includes/special_events.php'; ?>

<!-- How Event Booking System Works -->
<section id="how-it-works" class="py-5 border-top">
    <div class="container py-3">
        <div class="text-center mb-5" data-aos="fade-up">
            <h6 class="text-primary fw-bold text-uppercase mb-1">Simple Process</h6>
            <h2 class="fw-bold">How Evently Works</h2>
        </div>

        <div class="row g-4 text-center">
            <div class="col-md-4" data-aos="fade-up">
                <div class="step-card h-100">
                    <div class="step-icon"><i class="bi bi-compass"></i></div>
                    <h5 class="fw-bold mb-2">1. Discover Events</h5>
                    <p class="text-muted small mb-0">Browse upcoming campus events, workshops, and cultural shows filtered by date or access type.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="50">
                <div class="step-card h-100">
                    <div class="step-icon"><i class="bi bi-grid-3x3-gap"></i></div>
                    <h5 class="fw-bold mb-2">2. Check Details &amp; Select Seat</h5>
                    <p class="text-muted small mb-0">View the interactive hall seat map, pick your preferred seats, and enjoy group booking discounts.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="step-card h-100">
                    <div class="step-icon"><i class="bi bi-qr-code"></i></div>
                    <h5 class="fw-bold mb-2">3. Get Your QR E-Ticket</h5>
                    <p class="text-muted small mb-0">Complete your booking and receive your instant QR code E-Ticket directly to your email.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Hall Booking Banner for Public Users -->
<section class="py-5">
    <div class="container">
        <div class="p-5 rounded-4 text-white text-center text-lg-start d-lg-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #4F46E5, #EC4899);" data-aos="fade-up">
            <div class="mb-4 mb-lg-0">
                <h3 class="fw-bold mb-2">Want to Host an Event at the NIIBS Main Hall?</h3>
                <p class="mb-0 text-white text-opacity-75">External organizations and individuals can submit a hall booking request online.</p>
            </div>
            <a href="hall-booking.php" class="btn btn-light btn-lg rounded-pill px-4 fw-bold text-primary">
                Request Hall Booking
            </a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>