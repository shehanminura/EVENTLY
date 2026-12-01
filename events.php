<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
require_once 'config/db.php';

function resolveAllEventImage($dbPath) {
    $defaultImg = 'assets/images/Defult_event.png';
    $path = trim($dbPath ?? '');

    if ($path === '') {
        return $defaultImg;
    }
    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    $path = str_replace('\\', '/', $path);
    $path = ltrim($path, '/');

    if (strpos($path, '/') === false) {
        $path = 'assets/images/' . $path;
    }
    if (file_exists(__DIR__ . '/' . $path)) {
        return $path;
    }
    return $defaultImg;
}

// Filters & Sorting
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$date   = isset($_GET['date']) ? trim($_GET['date']) : '';
$access = isset($_GET['access']) ? trim($_GET['access']) : '';
$price  = isset($_GET['price']) ? trim($_GET['price']) : '';
$sort   = isset($_GET['sort']) ? trim($_GET['sort']) : 'upcoming';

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
if ($price === 'free') {
    $sql .= " AND ticket_price = 0";
} elseif ($price === 'paid') {
    $sql .= " AND ticket_price > 0";
}

switch ($sort) {
    case 'latest':
        $sql .= " ORDER BY event_id DESC";
        break;
    case 'price_low':
        $sql .= " ORDER BY ticket_price ASC, event_date ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY ticket_price DESC, event_date ASC";
        break;
    case 'upcoming':
    default:
        $sql .= " ORDER BY event_date ASC, start_time ASC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allEvents = $stmt->fetchAll();

$hasActiveFilter = ($search !== '' || $date !== '' || $access !== '' || $price !== '');

// Load home.css too so .search-card and .event-card inherit the exact Home Page dark/light styling!
$extra_css = ['assets/css/mini-hero.css', 'assets/css/home.css', 'assets/css/events.css'];
include 'includes/navbar.php';

$miniHero = [
    'tag'       => 'NIIBS Campus Directory',
    'page_name' => 'All Campus Events'
];
include 'includes/mini_hero.php';
?>

<!-- Search & Filter Bar (Same .search-wrapper & .search-card as Home Page) -->
<section class="search-wrapper">
    <div class="container">
        <div class="search-card">
            <form action="events.php" method="GET" id="eventsFilterForm" class="row g-3 align-items-center">
                <div class="col-lg-4 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="q" value="<?= htmlspecialchars($search); ?>"
                               class="form-control bg-light border-0 py-2"
                               placeholder="Search event name, venue, or keyword...">
                    </div>
                </div>

                <div class="col-lg-2 col-md-6">
                    <input type="date" name="date" value="<?= htmlspecialchars($date); ?>"
                           class="form-control bg-light border-0 py-2">
                </div>

                <div class="col-lg-2 col-md-4">
                    <select name="access" class="form-select bg-light border-0 py-2">
                        <option value="">All Events</option>
                        <option value="Open to All" <?= ($access === 'Open to All') ? 'selected' : ''; ?>>Open to All</option>
                        <option value="Students Only" <?= ($access === 'Students Only') ? 'selected' : ''; ?>>Students Only</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <select name="price" class="form-select bg-light border-0 py-2">
                        <option value="">All Tickets</option>
                        <option value="free" <?= ($price === 'free') ? 'selected' : ''; ?>>Free Only</option>
                        <option value="paid" <?= ($price === 'paid') ? 'selected' : ''; ?>>Paid Tickets</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 d-grid">
                    <button type="submit" class="btn btn-primary-custom py-2 rounded-3">
                        <i class="bi bi-funnel-fill me-1"></i> Find Events
                    </button>
                </div>

                <input type="hidden" name="sort" value="<?= htmlspecialchars($sort); ?>">
            </form>
        </div>
    </div>
</section>

<!-- Complete Events Grid (Same .card.event-card as Home Page) -->
<section class="py-5 mt-3">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h6 class="text-primary fw-bold text-uppercase mb-1">Complete Schedule</h6>
                <h2 class="fw-bold mb-0">Explore All Campus Events</h2>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-3">
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2">
                    <?= count($allEvents); ?> Event<?= count($allEvents) === 1 ? '' : 's'; ?> Available
                </span>

                <div class="d-flex align-items-center gap-2">
                    <label for="sortSelect" class="small text-muted fw-semibold mb-0">Sort:</label>
                    <select id="sortSelect" name="sort" form="eventsFilterForm" class="form-select form-select-sm bg-light border-0 rounded-pill px-3 py-2" style="width: auto;">
                        <option value="upcoming" <?= ($sort === 'upcoming') ? 'selected' : ''; ?>>Upcoming Date</option>
                        <option value="latest" <?= ($sort === 'latest') ? 'selected' : ''; ?>>Newest Added</option>
                        <option value="price_low" <?= ($sort === 'price_low') ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?= ($sort === 'price_high') ? 'selected' : ''; ?>>Price: High to Low</option>
                    </select>
                </div>

                <?php if ($hasActiveFilter): ?>
                    <a href="events.php" class="text-decoration-none fw-semibold text-danger small">
                        <i class="bi bi-x-circle me-1"></i>Clear Filters
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="row g-4">
            <?php if (count($allEvents) > 0): ?>
                <?php foreach ($allEvents as $event): ?>
                    <?php $imgSrc = resolveAllEventImage($event['image_path'] ?? ''); ?>
                    <div class="col-lg-4 col-md-6" data-aos="fade-up">
                        <div class="card event-card h-100">
                            <div class="event-img-wrapper">
                                <img src="<?= htmlspecialchars($imgSrc); ?>"
                                     alt="<?= htmlspecialchars($event['event_name']); ?>"
                                     onerror="this.onerror=null; this.src='assets/images/Defult_event.png';">
                                <span class="badge-access <?= (($event['event_type'] ?? '') === 'Open to All') ? 'bg-success text-white' : 'bg-warning text-dark'; ?>">
                                    <?= htmlspecialchars($event['event_type'] ?? 'Event'); ?>
                                </span>
                            </div>

                            <div class="card-body p-4 d-flex flex-column">
                                <h5 class="card-title fw-bold mb-2"><?= htmlspecialchars($event['event_name']); ?></h5>

                                <?php if (!empty($event['event_description'])): ?>
                                    <p class="text-muted small all-event-desc mb-3">
                                        <?= htmlspecialchars($event['event_description']); ?>
                                    </p>
                                <?php endif; ?>

                                <div class="small text-muted d-flex flex-column gap-2 mb-4">
                                    <div>
                                        <i class="bi bi-calendar-event text-primary me-2"></i>
                                        <?= !empty($event['event_date']) ? date('M d, Y', strtotime($event['event_date'])) : 'TBA'; ?>
                                    </div>
                                    <div>
                                        <i class="bi bi-clock text-primary me-2"></i>
                                        <?= (!empty($event['start_time']) ? date('h:i A', strtotime($event['start_time'])) : 'TBA')
                                            . (!empty($event['end_time']) ? ' - ' . date('h:i A', strtotime($event['end_time'])) : ''); ?>
                                    </div>
                                    <div>
                                        <i class="bi bi-geo-alt text-primary me-2"></i>
                                        <?= htmlspecialchars($event['location'] ?? 'NIIBS Campus'); ?>
                                    </div>
                                </div>

                                <div class="mt-auto d-flex justify-content-between align-items-center pt-3 border-top">
                                    <span class="fw-bold fs-5">
                                        <?= ((float)($event['ticket_price'] ?? 0) == 0) ? 'Free' : 'LKR ' . number_format((float)$event['ticket_price'], 2); ?>
                                    </span>

                                    <?php if (($event['status'] ?? '') === 'Sold Out'): ?>
                                        <span class="badge bg-danger rounded-pill px-3 py-2">Sold Out</span>
                                    <?php else: ?>
                                        <a href="event-details.php?id=<?= (int)$event['event_id']; ?>" class="btn btn-primary-custom btn-sm rounded-pill px-3 py-2">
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
                    <h5 class="fw-bold text-muted">No matching events found</h5>
                    <p class="text-muted small">Try adjusting your search keyword, date, price, or event type filter.</p>
                    <?php if ($hasActiveFilter): ?>
                        <a href="events.php" class="btn btn-primary-custom rounded-pill px-4 mt-2">Show All Events</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script src="assets/js/events.js" defer></script>
<?php include 'includes/footer.php'; ?>