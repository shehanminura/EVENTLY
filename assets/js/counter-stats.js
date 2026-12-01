document.addEventListener('DOMContentLoaded', function () {
    const counters = document.querySelectorAll('.speed-count');
    if (!counters.length) return;

    function runSpeedCount(el) {
        if (el.dataset.counted === 'true') return;
        el.dataset.counted = 'true';

        const target = parseInt(el.dataset.target, 10) || 0;
        const suffix = el.dataset.suffix || '';
        const duration = 950; // Fast & snappy count-up (ms)
        const startTime = performance.now();

        function step(now) {
            const elapsed = now - startTime;
            const progress = Math.min(elapsed / duration, 1);
            // Ease-out quad for smooth finish
            const eased = 1 - Math.pow(1 - progress, 2);
            const currentVal = Math.round(eased * target);

            el.textContent = currentVal.toLocaleString() + suffix;

            if (progress < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = target.toLocaleString() + suffix;
            }
        }

        requestAnimationFrame(step);
    }

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    runSpeedCount(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.25 });

        counters.forEach(counter => observer.observe(counter));
    } else {
        counters.forEach(runSpeedCount);
    }
});