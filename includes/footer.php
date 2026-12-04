<?php
$isLoggedIn = !empty($_SESSION['user_id']) || !empty($_SESSION['logged_in']);
$accountUrl = $isLoggedIn ? 'dashboard.php' : 'login.php';
$accountLabel = $isLoggedIn ? 'My Account' : 'Sign In / Register';
?>
<footer class="footer-custom pt-5 pb-4 mt-5">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary border-opacity-25">
            <!-- Brand & Campus Summary -->
            <div class="col-lg-4 col-md-6">
                <a href="index.php" class="d-inline-flex align-items-center text-decoration-none mb-3">
                    <span class="footer-brand-badge me-2">
                        <i class="bi bi-ticket-perforated-fill"></i>
                    </span>
                    <span class="h4 text-white fw-bold mb-0">Evently</span>
                </a>
                <p class="small text-secondary mb-3 lh-lg">
                    Book. Select. Enjoy. The official online Campus Event &amp; Hall Ticket Booking platform for Nāgānanda International Institute for Buddhist Studies (NIIBS).
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="footer-tag"><i class="bi bi-qr-code-scan me-1"></i>Instant QR Passes</span>
                    <span class="footer-tag"><i class="bi bi-building-check me-1"></i>Auditorium Booking</span>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="col-lg-2 col-md-6">
                <h6 class="text-white fw-semibold mb-3 footer-heading">Explore</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2 footer-links mb-0">
                    <li><a href="index.php"><i class="bi bi-chevron-right"></i>Home</a></li>
                    <li><a href="index.php#events"><i class="bi bi-chevron-right"></i>Upcoming Events</a></li>
                    <li><a href="hall-booking.php"><i class="bi bi-chevron-right"></i>Hall Booking</a></li>
                    <li><a href="about.php"><i class="bi bi-chevron-right"></i>About NIIBS</a></li>
                    <li><a href="contact.php"><i class="bi bi-chevron-right"></i>Contact Us</a></li>
                </ul>
            </div>

            <!-- Common User Actions & Info -->
            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-semibold mb-3 footer-heading">Tickets &amp; Support</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2 footer-links mb-0">
                    <li><a href="<?= htmlspecialchars($accountUrl); ?>"><i class="bi bi-chevron-right"></i><?= htmlspecialchars($accountLabel); ?></a></li>
                    <li><a href="register.php"><i class="bi bi-chevron-right"></i>Create an Account</a></li>
                    <li><a href="index.php#events"><i class="bi bi-chevron-right"></i>Book Event Seats</a></li>
                    <li><a href="terms.php"><i class="bi bi-chevron-right"></i>Terms &amp; Refund Policy</a></li>
                    <li><a href="contact.php"><i class="bi bi-chevron-right"></i>Help &amp; Inquiries</a></li>
                </ul>
            </div>

            <!-- Contact NIIBS -->
            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-semibold mb-3 footer-heading">Contact NIIBS</h6>
                <ul class="list-unstyled small text-secondary d-flex flex-column gap-2 footer-contact mb-0">
                    <li>
                        <i class="bi bi-geo-alt-fill text-primary"></i>
                        <span>Manelwatta, Bollegala, Kelaniya</span>
                    </li>
                    <li>
                        <a href="mailto:events@niibs.lk">
                            <i class="bi bi-envelope-fill text-primary"></i>
                            <span>events@niibs.lk</span>
                        </a>
                    </li>
                    <li>
                        <a href="tel:+94112904666">
                            <i class="bi bi-telephone-fill text-primary"></i>
                            <span>+94 11 290 4666</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 pt-3 small text-secondary">
            <p class="mb-0">&copy; <?= date('Y'); ?> Evently - NIIBS Campus Event Booking System. All rights reserved.</p>
            <p class="mb-0">Faculty of Computing &amp; Information Technology</p>
        </div>
    </div>
</footer>

<!-- Floating Chatbot Button -->
<button type="button"
        class="chatbot-btn"
        title="Ask Evently Assistant"
        aria-label="Ask Evently Assistant"
        data-bs-toggle="modal"
        data-bs-target="#chatbotModal">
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