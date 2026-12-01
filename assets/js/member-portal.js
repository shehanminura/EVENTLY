document.addEventListener('DOMContentLoaded', function () {
    // 1. Simple Live Search & Status Filter on Bookings Table
    const searchInput  = document.getElementById('portalBookingSearch');
    const statusSelect = document.getElementById('portalBookingStatus');
    const rows         = document.querySelectorAll('#portalBookingsBody tr[data-status]');

    function filterBookings() {
        const q  = (searchInput?.value || '').toLowerCase().trim();
        const st = (statusSelect?.value || '').toLowerCase();

        rows.forEach(row => {
            const rowStatus = (row.dataset.status || '').toLowerCase();
            const rowText   = row.textContent.toLowerCase();
            const matchQ    = (q === '' || rowText.includes(q));
            const matchSt   = (st === '' || rowStatus === st);

            row.style.display = (matchQ && matchSt) ? '' : 'none';
        });
    }

    if (searchInput)  searchInput.addEventListener('input', filterBookings);
    if (statusSelect) statusSelect.addEventListener('change', filterBookings);

    // 2. Show / Hide Password Toggle
    const togglePassBtn = document.getElementById('togglePortalPassBtn');
    const passInput     = document.getElementById('portalNewPassword');

    if (togglePassBtn && passInput) {
        togglePassBtn.addEventListener('click', function () {
            const isHidden = passInput.type === 'password';
            passInput.type = isHidden ? 'text' : 'password';
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    }
});