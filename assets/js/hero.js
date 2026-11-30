document.addEventListener('DOMContentLoaded', function () {
    // =========================================================
    // 1. AUTO-SLIDING MARKETING SHOWCASE & 3D TILT
    // =========================================================
    const sliderFrame    = document.getElementById('eventlyHeroSlider');
    const slides         = document.querySelectorAll('.hero-slide-item');
    const progressFills  = document.querySelectorAll('.hero-progress-fill');
    const progressTracks = document.querySelectorAll('.hero-progress-track');
    const prevBtn        = document.getElementById('heroPrevSlide');
    const nextBtn        = document.getElementById('heroNextSlide');

    if (sliderFrame && slides.length > 0) {
        const slideDuration = 4800;
        let currentIndex    = 0;
        let startTime       = performance.now();
        let isPaused        = false;
        let elapsedBeforePause = 0;

        function goToSlide(index) {
            currentIndex = (index + slides.length) % slides.length;

            slides.forEach((slide, i) => {
                slide.classList.toggle('active', i === currentIndex);
            });

            progressFills.forEach((fill, i) => {
                fill.style.width = (i < currentIndex) ? '100%' : '0%';
            });

            elapsedBeforePause = 0;
            startTime = performance.now();
        }

        function animateProgress(now) {
            if (!isPaused && slides.length > 1) {
                const elapsed = elapsedBeforePause + (now - startTime);
                const pct = Math.min(100, (elapsed / slideDuration) * 100);

                if (progressFills[currentIndex]) {
                    progressFills[currentIndex].style.width = pct + '%';
                }

                if (elapsed >= slideDuration) {
                    goToSlide(currentIndex + 1);
                }
            }
            requestAnimationFrame(animateProgress);
        }

        if (prevBtn) prevBtn.addEventListener('click', () => goToSlide(currentIndex - 1));
        if (nextBtn) nextBtn.addEventListener('click', () => goToSlide(currentIndex + 1));
        progressTracks.forEach((track, idx) => {
            track.addEventListener('click', () => goToSlide(idx));
        });

        sliderFrame.addEventListener('mouseenter', function () {
            if (!isPaused) {
                elapsedBeforePause += performance.now() - startTime;
                isPaused = true;
            }
        });

        sliderFrame.addEventListener('mousemove', function (e) {
            const rect = this.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width - 0.5;
            const y = (e.clientY - rect.top) / rect.height - 0.5;
            this.style.transform = `rotateX(${(-y * 9).toFixed(2)}deg) rotateY(${(x * 9).toFixed(2)}deg)`;
        });

        sliderFrame.addEventListener('mouseleave', function () {
            this.style.transform = 'rotateX(0deg) rotateY(0deg)';
            if (isPaused) {
                startTime = performance.now();
                isPaused = false;
            }
        });

        goToSlide(0);
        requestAnimationFrame(animateProgress);
    }

    // =========================================================
    // 2. MOUSE-FOLLOWING LIQUID SPOTLIGHT & STARDUST TRAIL
    // =========================================================
    const heroSection = document.getElementById('eventlyHeroSection');
    const spotlight   = document.getElementById('heroMouseSpotlight');
    const canvas      = document.getElementById('heroParticleCanvas');

    if (!heroSection || !canvas) return;

    const ctx = canvas.getContext('2d');
    const neonPalette = ['#38BDF8', '#818CF8', '#F472B6', '#34D399', '#FBBF24'];
    let particles = [];

    // Smooth spotlight coordinates (Linear Interpolation)
    let targetX = 0, targetY = 0;
    let currentX = 0, currentY = 0;
    let isMouseInside = false;

    function resizeCanvas() {
        const rect = heroSection.getBoundingClientRect();
        canvas.width  = rect.width;
        canvas.height = rect.height;
    }

    resizeCanvas();
    window.addEventListener('resize', resizeCanvas);

    // Spawn glowing particles along cursor path
    function spawnTrailParticles(x, y) {
        const count = 3;
        for (let i = 0; i < count; i++) {
            const angle = Math.random() * Math.PI * 2;
            const speed = Math.random() * 1.4 + 0.3;
            particles.push({
                x: x + (Math.random() - 0.5) * 10,
                y: y + (Math.random() - 0.5) * 10,
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed - 0.4, // gentle upward drift
                radius: Math.random() * 2.6 + 1.2,
                color: neonPalette[Math.floor(Math.random() * neonPalette.length)],
                alpha: 1,
                decay: Math.random() * 0.022 + 0.015
            });
        }
        // Cap max particles for 60fps performance
        if (particles.length > 90) {
            particles.splice(0, particles.length - 90);
        }
    }

    heroSection.addEventListener('mouseenter', function (e) {
        const rect = heroSection.getBoundingClientRect();
        targetX = currentX = e.clientX - rect.left;
        targetY = currentY = e.clientY - rect.top;
        isMouseInside = true;
        if (spotlight) spotlight.style.opacity = '1';
    });

    heroSection.addEventListener('mousemove', function (e) {
        const rect = heroSection.getBoundingClientRect();
        targetX = e.clientX - rect.left;
        targetY = e.clientY - rect.top;

        if (!isMouseInside) {
            currentX = targetX;
            currentY = targetY;
            isMouseInside = true;
            if (spotlight) spotlight.style.opacity = '1';
        }

        spawnTrailParticles(targetX, targetY);
    });

    heroSection.addEventListener('mouseleave', function () {
        isMouseInside = false;
        if (spotlight) spotlight.style.opacity = '0';
    });

    // Main 60fps Animation Loop for Spotlight + Stardust Constellation
    function renderMouseEffects() {
        // 1. Smoothly glide spotlight behind cursor
        if (spotlight && isMouseInside) {
            currentX += (targetX - currentX) * 0.14;
            currentY += (targetY - currentY) * 0.14;
            spotlight.style.left = currentX + 'px';
            spotlight.style.top  = currentY + 'px';
        }

        // 2. Render & connect stardust particles
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        if (particles.length > 0) {
            ctx.globalCompositeOperation = 'lighter';

            for (let i = particles.length - 1; i >= 0; i--) {
                const p = particles[i];
                p.x += p.vx;
                p.y += p.vy;
                p.alpha -= p.decay;

                if (p.alpha <= 0) {
                    particles.splice(i, 1);
                    continue;
                }

                // Draw glowing particle core
                ctx.save();
                ctx.globalAlpha = p.alpha;
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
                ctx.fillStyle = p.color;
                ctx.shadowBlur = 12;
                ctx.shadowColor = p.color;
                ctx.fill();
                ctx.restore();

                // Connect nearby trail particles with subtle neon threads
                for (let j = i - 1; j >= 0; j--) {
                    const p2 = particles[j];
                    const dx = p.x - p2.x;
                    const dy = p.y - p2.y;
                    const dist = Math.hypot(dx, dy);

                    if (dist < 65) {
                        ctx.save();
                        ctx.globalAlpha = Math.min(p.alpha, p2.alpha) * (1 - dist / 65) * 0.45;
                        ctx.strokeStyle = p.color;
                        ctx.lineWidth = 0.8;
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(p2.x, p2.y);
                        ctx.stroke();
                        ctx.restore();
                    }
                }
            }
            ctx.globalCompositeOperation = 'source-over';
        }

        requestAnimationFrame(renderMouseEffects);
    }

    requestAnimationFrame(renderMouseEffects);
});