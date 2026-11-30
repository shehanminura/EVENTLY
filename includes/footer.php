<footer class="footer-custom pt-5 pb-4 mt-5">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary border-opacity-25">
            <div class="col-lg-4 col-md-6">
                <h4 class="text-white fw-bold mb-3">
                    <i class="bi bi-ticket-perforated-fill text-primary me-2"></i>Evently
                </h4>
                <p class="small text-secondary mb-3">
                    Book. Select. Enjoy. The official online Campus Event & Hall Ticket Booking platform for Nāgānanda International Institute for Buddhist Studies (NIIBS).
                </p>
            </div>

            <div class="col-lg-2 col-md-6">
                <h6 class="text-white fw-semibold mb-3">Quick Links</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="#events">Browse Events</a></li>
                    <li><a href="hall-booking.php">Hall Booking Request</a></li>
                    <li><a href="login.php">Sign In</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-semibold mb-3">User Portals</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2">
                    <li><a href="login.php">Student Login</a></li>
                    <li><a href="register.php">Non-Student Registration</a></li>
                    <li><a href="login.php">Hall Manager Portal</a></li>
                    <li><a href="login.php">Admin Dashboard</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-semibold mb-3">Contact NIIBS</h6>
                <ul class="list-unstyled small text-secondary d-flex flex-column gap-2">
                    <li><i class="bi bi-geo-alt me-2 text-primary"></i>Manelwatta, Bollegala, Kelaniya</li>
                    <li><i class="bi bi-envelope me-2 text-primary"></i>events@niibs.lk</li>
                    <li><i class="bi bi-telephone me-2 text-primary"></i>+94 11 290 4666</li>
                </ul>
            </div>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-3 small text-secondary">
            <p class="mb-0">&copy; <?= date('Y'); ?> Evently - NIIBS Campus Event Booking System. All rights reserved.</p>
            <p class="mb-0">Faculty of Computing & Information Technology</p>
        </div>
    </div>
</footer>

<!-- Floating Chatbot Button -->
<button class="chatbot-btn" title="Ask Evently Assistant" data-bs-toggle="modal" data-bs-target="#chatbotModal">
    <i class="bi bi-chat-dots-fill"></i>
</button>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- AOS Animation JS -->
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Custom Global JS -->
<script src="assets/js/main.js"></script>

<?php if (isset($_SESSION['swal'])): ?>
<script>
    Swal.fire({
        icon: <?= json_encode($_SESSION['swal']['icon']); ?>,
        title: <?= json_encode($_SESSION['swal']['title']); ?>,
        text: <?= json_encode($_SESSION['swal']['text']); ?>,
        confirmButtonColor: '#4F46E5',
        timer: 3000,
        timerProgressBar: true
    });
</script>
<?php unset($_SESSION['swal']); endif; ?>
</body>
</html>