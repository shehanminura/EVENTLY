document.addEventListener('DOMContentLoaded', function () {
    // 1. Initialize AOS Scroll Animations
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 700,
            easing: 'ease-out-cubic',
            once: true,
            offset: 60
        });
    }

    // 2. Logout Confirmation Popup (for any link/button with class 'logout-confirm')
    document.querySelectorAll('.logout-confirm').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const logoutUrl = this.getAttribute('href');

            Swal.fire({
                title: 'Are you sure?',
                text: 'You will be logged out of your Evently session.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#64748B',
                confirmButtonText: 'Yes, Logout',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = logoutUrl;
                }
            });
        });
    });
});

// 3. Hide Page Preloader smoothly once page finishes loading
window.addEventListener('load', function () {
    const loader = document.getElementById('page-loader');
    if (loader) {
        setTimeout(() => {
            loader.classList.add('loader-hidden');
        }, 250);
    }
});

// 4. Light / Dark Mode Switcher
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const themeIcon      = document.getElementById('themeIcon');

    function updateThemeIcon(theme) {
        if (!themeIcon) return;
        if (theme === 'dark') {
            themeIcon.className = 'bi bi-sun-fill text-warning';
        } else {
            themeIcon.className = 'bi bi-moon-stars-fill';
        }
    }

    // Set initial icon on page load
    updateThemeIcon(document.documentElement.getAttribute('data-bs-theme') || 'light');

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function () {
            const currentTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
            const newTheme = (currentTheme === 'dark') ? 'light' : 'dark';

            document.documentElement.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('evently_theme', newTheme);
            updateThemeIcon(newTheme);
        });
    }