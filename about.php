<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
require_once 'config/db.php';

function resolveAboutVisual($path, $fallback) {
    $clean = ltrim(str_replace('\\', '/', trim($path ?? '')), '/');
    if ($clean !== '' && file_exists(__DIR__ . '/' . $clean)) {
        return $clean;
    }
    return $fallback;
}

$campusHeroImg = resolveAboutVisual(
    'assets/image/system_image/campus.png',
    'assets/images/Defult_event.png'
);

$eventFormats = [
    'Local Seminars',
    'Regional Symposiums',
    'Speeches',
    'Presentations',
    'Concerts',
    'Prize Giving Events',
    'Dramas',
    'Indoor Musical Events',
    'International Conferences'
];

$extra_css = [
    'assets/css/mini-hero.css',
    'assets/css/about.css',
    'assets/css/special-events.css'
];
include 'includes/navbar.php';

$miniHero = [
    'tag'       => 'NIIBS Campus Platform',
    'page_name' => 'About Evently'
];
include 'includes/mini_hero.php';
?>

<!-- =========================================================
     1. NIIBS CONVENTION CENTRE OVERVIEW & VISUAL
     ========================================================= -->
<section class="py-5">
    <div class="container">
        <div class="row g-4 align-items-stretch">
            <!-- Left Column -->
            <div class="col-lg-7 d-flex" data-aos="fade-right">
                <div class="convention-feature-card w-100 d-flex flex-column justify-content-between">
                    <div>
                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2 mb-3 fw-semibold">
                            NIIBS Convention Centre
                        </span>
                        <h2 class="fw-bold mb-3">Your Partner for Seamless Campus &amp; Grand Events</h2>

                        <p class="text-muted mb-3">
                            A Dedicated Team of professionals at the NIIBS Convention Centre works tirelessly to provide comprehensive event planning support, from initial conceptualization to flawless execution. Our experienced staff understands the intricacies of event management and strives to create a friendly and welcoming atmosphere.
                        </p>

                        <p class="text-muted mb-4">
                            The NIIBS Convention Centre prioritizes the comfort of attendees with facilities such as comfortable seating, attractive atmosphere, and ample parking. The goal is to enhance the overall event experience, making it not only productive but also enjoyable for all participants.
                        </p>

                        <div class="convention-quote-box mb-4">
                            <p class="small mb-0 fw-medium">
                                Whether you are organizing a local seminar, a regional symposium, Speeches, Presentations, Concerts, Prize Giving Events, Dramas and indoor Musical Events or an international conference, make the NIIBS Convention Centre your partner for success.
                            </p>
                        </div>
                    </div>

                    <div class="pt-3 border-top">
                        <div class="small fw-bold text-uppercase text-primary mb-2" style="letter-spacing: 0.6px;">
                            Hosted Event Formats
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($eventFormats as $fmt): ?>
                                <span class="convention-event-pill">
                                    <i class="bi bi-check2-circle"></i>
                                    <span><?= htmlspecialchars($fmt); ?></span>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="col-lg-5 d-flex" data-aos="fade-left">
                <div class="d-flex flex-column gap-4 w-100">
                    <div class="about-visual-frame">
                        <img src="<?= htmlspecialchars($campusHeroImg); ?>"
                            onerror="this.onerror=null; this.src='assets/image/system_image/campus.png';"
                            alt="NIIBS Campus">
                        <div class="about-visual-badge">
                            <div class="fw-bold small mb-1">
                                <i class="bi bi-building-check text-info me-1"></i> NIIBS Campus
                            </div>
                          
                        </div>
                    </div>

                    <div class="convention-side-card">
                        <h5 class="fw-bold mb-3">Why Organizers Choose Us</h5>
                        <div class="convention-perk-list">
                            <div class="convention-perk-row">
                                <div class="convention-perk-icon"><i class="bi bi-people-fill"></i></div>
                                <div>
                                    <div class="fw-semibold small">Dedicated Planning &amp; Support Team</div>
                                    <div class="small text-white text-opacity-75">End-to-end assistance from concept to execution in a welcoming environment.</div>
                                </div>
                            </div>

                            <div class="convention-perk-row">
                                <div class="convention-perk-icon"><i class="bi bi-stars"></i></div>
                                <div>
                                    <div class="fw-semibold small">Comfortable Seating &amp; Inviting Ambience</div>
                                    <div class="small text-white text-opacity-75">Thoughtful layout and attractive atmosphere for every guest.</div>
                                </div>
                            </div>

                            <div class="convention-perk-row">
                                <div class="convention-perk-icon"><i class="bi bi-p-circle-fill"></i></div>
                                <div>
                                    <div class="fw-semibold small">Ample Parking &amp; Smooth Access</div>
                                    <div class="small text-white text-opacity-75">Convenient arrival and parking for attendees, speakers, and performers.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="about-visual-frame2">
                        <img src="assets/image/system_image/stage.png"
                            onerror="this.onerror=null; this.src='assets/image/Defult_event.png';"
                            alt="NIIBS Convention Hall">
                    </div>

                </div>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================
     2. CENTER SPECIAL EVENTS HIGHLIGHT SECTION
     ========================================================= -->
<?php include 'includes/special_events.php'; ?>

<!-- =========================================================
     3. MISSION, VISION & CORE VALUES
     ========================================================= -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h6 class="text-primary fw-bold text-uppercase mb-1">Our Foundation</h6>
            <h2 class="fw-bold">Built Around Clarity, Speed &amp; Community</h2>
            <p class="text-muted small mb-0">Core principles guiding every booking and campus experience on Evently</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4" data-aos="fade-up">
                <div class="about-pillar-card">
                    <div class="about-icon-box"><i class="bi bi-eye-fill"></i></div>
                    <h5 class="fw-bold mb-2">Our Vision</h5>
                    <p class="text-muted small mb-0">
                        To be a seamless digital hub for campus gatherings, cultural celebrations, and venue coordination across the NIIBS community.
                    </p>
                </div>
            </div>

            <div class="col-md-4" data-aos="fade-up" data-aos-delay="60">
                <div class="about-pillar-card">
                    <div class="about-icon-box" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                        <i class="bi bi-lightning-charge-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Effortless Booking</h5>
                    <p class="text-muted small mb-0">
                        Clear event schedules, transparent access rules, interactive seat selection, and fast hall request workflows without unnecessary friction.
                    </p>
                </div>
            </div>

            <div class="col-md-4" data-aos="fade-up" data-aos-delay="120">
                <div class="about-pillar-card">
                    <div class="about-icon-box" style="background: rgba(236, 72, 153, 0.12); color: #EC4899;">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Campus Connection</h5>
                    <p class="text-muted small mb-0">
                        Connecting students, clubs, faculties, and visiting guests through organized, memorable campus events.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================
     4. QUICK ACTION CALLOUT
     ========================================================= -->
<section class="pb-5">
    <div class="container">
        <div class="about-cta-banner d-lg-flex justify-content-between align-items-center gap-4 text-center text-lg-start" data-aos="fade-up">
            <div>
                <h3 class="fw-bold mb-2">Ready to Join an Event or Reserve the Main Hall?</h3>
                <p class="mb-0 text-white text-opacity-75">
                    Explore upcoming campus events or submit a hall reservation request in just a few steps.
                </p>
            </div>
            <div class="d-flex flex-wrap justify-content-center gap-3 flex-shrink-0">
                <a href="events.php" class="btn btn-primary-custom rounded-pill px-4 py-2 fw-semibold">
                    Explore Events
                </a>
                <a href="hall-booking.php" class="btn btn-outline-light rounded-pill px-4 py-2 fw-semibold">
                    Book Main Hall
                </a>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>