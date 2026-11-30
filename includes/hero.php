<?php
/**
 * Reusable Cinematic Marketing Hero Component
 * Customize via $heroConfig array before including this file.
 */
$hero = array_merge([
    'badge'         => 'NIIBS Official Campus Event Platform',
    'title'         => 'Experience Campus Events <span class="hero-gradient-text">Like Never Before</span>',
    'subtitle'      => 'Discover upcoming university concerts, tech symposiums, and cultural nights. Pick your exact seat and get an instant VIP QR E-Ticket.',
    'primary_btn'   => ['text' => 'Explore Events', 'url' => '#events', 'icon' => 'bi-ticket-perforated-fill'],
    'secondary_btn' => ['text' => 'Book Auditorium', 'url' => 'hall-booking.php', 'icon' => 'bi-building-check'],
    'extra_html'    => '',
    'float_top'     => ['icon' => 'bi-qr-code-scan text-info', 'title' => 'Instant QR Pass', 'sub' => 'Zero-queue gate entry'],
    'float_bottom'  => ['icon' => 'bi-patch-check-fill text-success', 'title' => 'Live Seat Map', 'sub' => 'Real-time seat locking'],
    'stats'         => [
        ['value' => '500+', 'label' => 'Auditorium Seats', 'color' => 'text-info'],
        ['value' => '100%', 'label' => 'Digital E-Tickets', 'color' => 'text-warning'],
        ['value' => '24/7', 'label' => 'Instant Booking', 'color' => 'text-success'],
        ['value' => 'VIP',  'label' => 'Group Discounts', 'color' => 'text-white']
    ],
    'slides'        => [
        [
            'image'    => 'assets/image/system_image/hrimage4.png',
            'tag'      => 'Campus Events',
            'title'    => 'Conferences & Tech Symposiums',
            'subtitle' => 'Reserve your front-row seat online in seconds'
        ],
        [
            'image'    => 'assets/image/system_image/hrimage2.png',
            'tag'      => 'Main Auditorium',
            'title'    => 'Grand Cultural & Musical Nights',
            'subtitle' => 'Concert-grade acoustics & 4K stage projection'
        ],
        [
            'image'    => 'assets/image/system_image/hrimage3.png',
            'tag'      => 'Group Discounts',
            'title'    => 'Bring Your Batch & Save More',
            'subtitle' => 'Automatic group discounts on multi-seat bookings'
        ],
        [
            'image'    => 'assets/image/system_image/hrimage1.png',
            'tag'      => 'Main Auditorium',
            'title'    => 'Grand Cultural & Musical Nights',
            'subtitle' => 'Concert-grade acoustics & 4K stage projection'
        ]

    ]
], $heroConfig ?? []);
?>

<section class="evently-hero" id="eventlyHeroSection">
    <div class="hero-glow-orb orb-pink"></div>
    <div class="hero-glow-orb orb-cyan"></div>

    <!-- Interactive Mouse-Following Spotlight & Stardust Trail -->
    <div class="hero-mouse-spotlight" id="heroMouseSpotlight"></div>
    <canvas class="hero-particle-canvas" id="heroParticleCanvas"></canvas>

    <div class="container position-relative" style="z-index: 2;">
        <div class="row align-items-center g-5">
            <!-- Left Marketing Copy & Actions -->
            <div class="col-lg-6" data-aos="fade-right">
                <div class="d-inline-flex align-items-center gap-2 bg-white bg-opacity-10 border border-info border-opacity-25 rounded-pill px-3 py-2 mb-3 small">
                    <span class="badge bg-primary rounded-pill">EVENTLY</span>
                    <span class="text-info fw-semibold"><?= htmlspecialchars($hero['badge']); ?></span>
                </div>

                <h1 class="display-5 fw-extrabold mb-3" style="line-height: 1.16;">
                    <?= $hero['title']; ?>
                </h1>

                <p class="lead text-white text-opacity-75 mb-4">
                    <?= htmlspecialchars($hero['subtitle']); ?>
                </p>

                <!-- Optional Embedded Widget -->
                <?php if (!empty($hero['extra_html'])): ?>
                    <div class="mb-4">
                        <?= $hero['extra_html']; ?>
                    </div>
                <?php endif; ?>

                <!-- Action CTA Buttons -->
                <?php if (!empty($hero['primary_btn']) || !empty($hero['secondary_btn'])): ?>
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <?php if (!empty($hero['primary_btn'])): ?>
                            <a href="<?= htmlspecialchars($hero['primary_btn']['url']); ?>" class="btn btn-primary-custom btn-lg rounded-pill px-4">
                                <i class="bi <?= htmlspecialchars($hero['primary_btn']['icon']); ?> me-2"></i><?= htmlspecialchars($hero['primary_btn']['text']); ?>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($hero['secondary_btn'])): ?>
                            <a href="<?= htmlspecialchars($hero['secondary_btn']['url']); ?>" class="btn btn-outline-light btn-lg rounded-pill px-4">
                                <i class="bi <?= htmlspecialchars($hero['secondary_btn']['icon']); ?> me-2"></i><?= htmlspecialchars($hero['secondary_btn']['text']); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Marketing KPI Stats Row -->
                <?php if (!empty($hero['stats'])): ?>
                    <div class="row g-2 g-sm-3 mt-2">
                        <?php foreach ($hero['stats'] as $st): ?>
                            <div class="col-6 col-sm-3">
                                <div class="hero-kpi-box text-center">
                                    <div class="fs-4 fw-bold <?= htmlspecialchars($st['color'] ?? 'text-info'); ?>">
                                        <?= htmlspecialchars($st['value']); ?>
                                    </div>
                                    <div class="small text-white text-opacity-75" style="font-size: 0.75rem;">
                                        <?= htmlspecialchars($st['label']); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Auto-Sliding Marketing Image Showcase -->
            <div class="col-lg-6" data-aos="fade-left">
                <div class="hero-showcase-stage px-2 px-sm-3">
                    <!-- Floating Top-Left Marketing Badge -->
                    <?php if (!empty($hero['float_top'])): ?>
                        <div class="hero-float-pill pill-top-left d-none d-sm-flex">
                            <i class="bi <?= htmlspecialchars($hero['float_top']['icon']); ?> fs-4"></i>
                            <div style="line-height: 1.2;">
                                <div class="fw-bold small"><?= htmlspecialchars($hero['float_top']['title']); ?></div>
                                <div class="text-white text-opacity-75" style="font-size: 0.7rem;"><?= htmlspecialchars($hero['float_top']['sub']); ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Main Auto-Sliding Image Frame -->
                    <div class="hero-slider-frame" id="eventlyHeroSlider">
                        <!-- Top Story Progress Bars -->
                        <div class="hero-progress-bars">
                            <?php foreach ($hero['slides'] as $idx => $s): ?>
                                <div class="hero-progress-track" data-slide-index="<?= $idx; ?>">
                                    <div class="hero-progress-fill"></div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Manual Arrow Controls -->
                        <?php if (count($hero['slides']) > 1): ?>
                            <div class="hero-nav-arrows">
                                <button type="button" class="hero-arrow-btn" id="heroPrevSlide" title="Previous Image">
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                                <button type="button" class="hero-arrow-btn" id="heroNextSlide" title="Next Image">
                                    <i class="bi bi-chevron-right"></i>
                                </button>
                            </div>
                        <?php endif; ?>

                        <!-- Slides -->
                        <?php foreach ($hero['slides'] as $idx => $slide): ?>
                            <div class="hero-slide-item <?= ($idx === 0) ? 'active' : ''; ?>">
                                <img src="<?= htmlspecialchars($slide['image']); ?>"
                                     onerror="this.onerror=null; this.src='assets/image/Defult_event.png';"
                                     alt="<?= htmlspecialchars($slide['title']); ?>">
                                <div class="hero-slide-overlay">
                                    <span class="badge bg-primary rounded-pill align-self-start mb-2 px-3 py-1">
                                        <?= htmlspecialchars($slide['tag']); ?>
                                    </span>
                                    <h4 class="fw-bold mb-1 text-white"><?= htmlspecialchars($slide['title']); ?></h4>
                                    <p class="small text-white text-opacity-75 mb-0"><?= htmlspecialchars($slide['subtitle']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Floating Bottom-Right Marketing Badge -->
                    <?php if (!empty($hero['float_bottom'])): ?>
                        <div class="hero-float-pill pill-bottom-right d-none d-sm-flex">
                            <i class="bi <?= htmlspecialchars($hero['float_bottom']['icon']); ?> fs-4"></i>
                            <div style="line-height: 1.2;">
                                <div class="fw-bold small"><?= htmlspecialchars($hero['float_bottom']['title']); ?></div>
                                <div class="text-white text-opacity-75" style="font-size: 0.7rem;"><?= htmlspecialchars($hero['float_bottom']['sub']); ?></div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="assets/js/hero.js" defer></script>