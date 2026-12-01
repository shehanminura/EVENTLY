<?php
// Resolve local event image path cleanly
function resolveSpecialEventImg($path, $fallback) {
    $clean = ltrim(str_replace('\\', '/', trim($path ?? '')), '/');
    if ($clean !== '' && file_exists(__DIR__ . '/../' . $clean)) {
        return $clean;
    }
    return $fallback;
}

$specialPhotos = [
    [
        'img'     => resolveSpecialEventImg('assets/image/system_image/hrimage4.png', 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?auto=format&fit=crop&w=800&q=80'),
        'caption' => 'Live Stage & Music Nights',
        'size'    => 'tile-tall'
    ],
    [
        'img'     => resolveSpecialEventImg('assets/image/system_image/hrimage3.png', 'https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=800&q=80'),
        'caption' => 'Vibrant Student Energy',
        'size'    => 'tile-short'
    ],
    [
        'img'     => resolveSpecialEventImg('assets/image/system_image/hrimage2.png', 'https://images.unsplash.com/photo-1508700115892-45ecd05ae2ad?auto=format&fit=crop&w=800&q=80'),
        'caption' => 'Cultural & Dance Showcases',
        'size'    => 'tile-short'
    ],
    [
        'img'     => resolveSpecialEventImg('assets/image/system_image/hrimage1.png', 'https://images.unsplash.com/photo-1517457373958-b7bdd4587205?auto=format&fit=crop&w=800&q=80'),
        'caption' => 'Grand Auditorium Experiences',
        'size'    => 'tile-tall'
    ]
];
?>

<section id="special-events" class="special-events-section py-5 border-top">
    <div class="container py-2">
        <div class="row align-items-center g-5">
            <!-- Left: Staggered 4-Photo Collage (Matches Sketch) -->
            <div class="col-lg-6" data-aos="fade-right">
                <div class="special-collage-wrap">
                    <!-- Left Column: Tall Top + Short Bottom -->
                    <div class="special-col-stack">
                        <div class="special-photo-tile <?= $specialPhotos[0]['size']; ?>">
                            <img src="<?= htmlspecialchars($specialPhotos[0]['img']); ?>"
                                 onerror="this.onerror=null; this.src='assets/images/Defult_event.png';"
                                 alt="<?= htmlspecialchars($specialPhotos[0]['caption']); ?>">
                            <div class="special-tile-caption"><?= htmlspecialchars($specialPhotos[0]['caption']); ?></div>
                        </div>

                        <div class="special-photo-tile <?= $specialPhotos[1]['size']; ?>">
                            <img src="<?= htmlspecialchars($specialPhotos[1]['img']); ?>"
                                 onerror="this.onerror=null; this.src='assets/images/Defult_event.png';"
                                 alt="<?= htmlspecialchars($specialPhotos[1]['caption']); ?>">
                            <div class="special-tile-caption"><?= htmlspecialchars($specialPhotos[1]['caption']); ?></div>
                        </div>
                    </div>

                    <!-- Right Column: Short Top + Tall Bottom -->
                    <div class="special-col-stack">
                        <div class="special-photo-tile <?= $specialPhotos[2]['size']; ?>">
                            <img src="<?= htmlspecialchars($specialPhotos[2]['img']); ?>"
                                 onerror="this.onerror=null; this.src='assets/images/Defult_event.png';"
                                 alt="<?= htmlspecialchars($specialPhotos[2]['caption']); ?>">
                            <div class="special-tile-caption"><?= htmlspecialchars($specialPhotos[2]['caption']); ?></div>
                        </div>

                        <div class="special-photo-tile <?= $specialPhotos[3]['size']; ?>">
                            <img src="<?= htmlspecialchars($specialPhotos[3]['img']); ?>"
                                 onerror="this.onerror=null; this.src='assets/images/Defult_event.png';"
                                 alt="<?= htmlspecialchars($specialPhotos[3]['caption']); ?>">
                            <div class="special-tile-caption"><?= htmlspecialchars($specialPhotos[3]['caption']); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Special Highlights of Our Events + Event CTA Button -->
            <div class="col-lg-6" data-aos="fade-left">
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2 mb-2 fw-semibold">
                    What Makes Our Events Special
                </span>
                <h2 class="fw-bold mb-3">Memorable Moments Crafted for the Campus Community</h2>
                <p class="text-muted mb-4">
                    From high-energy concerts and cultural nights to academic symposiums, every event on <strong>Evently</strong> is designed to bring students, lecturers, and guests together with seamless seat booking and instant digital passes.
                </p>

                <div class="d-flex flex-column gap-3 mb-4">
                    <div class="special-point-item">
                        <div class="special-point-icon"><i class="bi bi-stars"></i></div>
                        <div>
                            <div class="fw-bold small">Curated Stage &amp; Cultural Experiences</div>
                            <div class="text-muted small">Live performances, student talents, and milestone campus celebrations.</div>
                        </div>
                    </div>

                    <div class="special-point-item">
                        <div class="special-point-icon"><i class="bi bi-cursor-fill"></i></div>
                        <div>
                            <div class="fw-bold small">Exact Seat Selection &amp; Group Perks</div>
                            <div class="text-muted small">Choose your favorite seats visually and book together with batch discounts.</div>
                        </div>
                    </div>

                    <div class="special-point-item">
                        <div class="special-point-icon"><i class="bi bi-qr-code-scan"></i></div>
                        <div>
                            <div class="fw-bold small">Fast, Paperless QR Gate Entry</div>
                            <div class="text-muted small">Instant E-Tickets with zero waiting lines at the venue entrance.</div>
                        </div>
                    </div>
                </div>

                <a href="index.php#events" class="btn btn-primary-custom btn-lg rounded-pill px-5">
                    <i class="bi bi-calendar2-event me-2"></i>Event
                </a>
            </div>
        </div>
    </div>
</section>

<script src="assets/js/special-events.js" defer></script>