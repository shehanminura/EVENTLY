document.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('.all-event-card');
    const filterForm = document.getElementById('eventsFilterForm');
    const sortSelect = document.getElementById('sortSelect');

    // Staggered smooth reveal for all loaded event cards
    cards.forEach((card, index) => {
        setTimeout(() => {
            card.classList.add('is-visible');
        }, Math.min(index * 55, 360));
    });

    // Auto-submit when sort dropdown changes
    if (sortSelect && filterForm) {
        sortSelect.addEventListener('change', () => {
            filterForm.submit();
        });
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const filterForm = document.getElementById('eventsFilterForm');
    const sortSelect = document.getElementById('sortSelect');

    if (sortSelect && filterForm) {
        sortSelect.addEventListener('change', () => {
            filterForm.submit();
        });
    }
});