<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
require_once 'config/db.php';

$extra_css = ['assets/css/mini-hero.css', 'assets/css/terms.css'];
include 'includes/navbar.php';

$miniHero = [
    'tag'       => 'Policies & Guidelines',
    'page_name' => 'Terms & Conditions'
];
include 'includes/mini_hero.php';
?>

<!-- =========================================================
     1. CENTERED & SCROLL-FIXED SECTION JUMP BAR
     ========================================================= -->
<section class="pb-2" id="termsTopBarSection">
    <div class="container">
        <div class="terms-top-bar" id="termsTopBar">
            <div class="terms-pills-row">
                <a href="#sec-tickets" class="terms-jump-pill is-active">
                    <i class="bi bi-ticket-perforated"></i> 1. Tickets &amp; Entry
                </a>
                <a href="#sec-payments" class="terms-jump-pill">
                    <i class="bi bi-credit-card"></i> 2. Payments &amp; Billing
                </a>
                <a href="#sec-refunds" class="terms-jump-pill">
                    <i class="bi bi-arrow-counterclockwise"></i> 3. Refunds &amp; Changes
                </a>
                <a href="#sec-hall" class="terms-jump-pill">
                    <i class="bi bi-building"></i> 4. Hall Booking
                </a>
                <a href="#sec-conduct" class="terms-jump-pill">
                    <i class="bi bi-shield-check"></i> 5. Conduct &amp; Liability
                </a>
            </div>

            <div class="terms-updated-meta">
                <i class="bi bi-calendar3 text-primary me-1"></i> Last Updated: December 2026
            </div>
        </div>
    </div>
</section>

<!-- =========================================================
     2. MAIN TERMS & PAYMENTS CONTENT
     ========================================================= -->
<section class="py-5">
    <div class="container">
        <div class="row g-4 align-items-start">
            <!-- Left Column: Core Terms Sections -->
            <div class="col-lg-8 d-flex flex-column gap-4">
                <!-- Section 1 -->
                <article id="sec-tickets" class="terms-section-card" data-aos="fade-up">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="terms-num-badge">01</span>
                        <div>
                            <h4 class="fw-bold mb-0">Event Bookings &amp; QR E-Tickets</h4>
                            <small class="text-muted">Seat reservations, access eligibility, and venue check-in</small>
                        </div>
                    </div>
                    <ul class="terms-list text-muted">
                        <li><strong>Accurate Details:</strong> Users must provide valid name, email, and contact details when reserving seats or registering for campus events.</li>
                        <li><strong>Access Categories:</strong> Events marked as <em>Students Only</em> require valid NIIBS student verification, while <em>Open to All</em> events welcome registered campus and external attendees.</li>
                        <li><strong>QR E-Ticket Validity:</strong> Each E-Ticket carries a unique QR pass or seat reference. Sharing or duplicating passes may result in denied gate entry.</li>
                        <li><strong>Seat Availability:</strong> Seats are confirmed only after successful booking completion; sold-out events cannot accept additional bookings.</li>
                    </ul>
                </article>

                <!-- Section 2 -->
                <article id="sec-payments" class="terms-section-card" data-aos="fade-up">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="terms-num-badge">02</span>
                        <div>
                            <h4 class="fw-bold mb-0">Payments, Pricing &amp; Billing Rules</h4>
                            <small class="text-muted">Currency, payment confirmation, and transaction safeguards</small>
                        </div>
                    </div>
                    <ul class="terms-list text-muted">
                        <li><strong>Currency &amp; Pricing:</strong> All paid event tickets and hall/service charges are displayed in <strong>Sri Lankan Rupees (LKR)</strong>, while free events are marked as <em>Free</em>.</li>
                        <li><strong>Payment Confirmation:</strong> A paid booking or hall reservation is treated as confirmed only once payment status is verified by the system or NIIBS administration.</li>
                        <li><strong>Pending or Failed Payments:</strong> If a transaction times out or fails while funds appear deducted, do not immediately re-book multiple times before checking your booking status or contacting support with your reference ID.</li>
                        <li><strong>No Hidden Surcharges:</strong> Applicable ticket prices, discounts, or approved hall charges are shown clearly prior to final confirmation.</li>
                    </ul>
                </article>

                <!-- Section 3 -->
                <article id="sec-refunds" class="terms-section-card" data-aos="fade-up">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="terms-num-badge">03</span>
                        <div>
                            <h4 class="fw-bold mb-0">Cancellations, Rescheduling &amp; Refunds</h4>
                            <small class="text-muted">How event changes, cancellations, and refund requests are handled</small>
                        </div>
                    </div>
                    <ul class="terms-list text-muted">
                        <li><strong>Event Cancellation by Organizer:</strong> If a paid event is cancelled by the organizer or NIIBS administration, eligible ticket holders will be notified and guided through the applicable refund or credit process.</li>
                        <li><strong>Postponed or Rescheduled Events:</strong> When an event date or time changes, existing confirmed tickets generally remain valid for the rescheduled date unless a refund option is officially announced.</li>
                        <li><strong>User-Initiated Cancellations:</strong> Voluntary ticket cancellations or no-shows after confirmation may be non-refundable or subject to cut-off timelines depending on the specific event policy.</li>
                        <li><strong>Processing Window:</strong> Approved refunds or adjustments depend on verification and payment channel processing timelines.</li>
                    </ul>
                </article>

                <!-- Section 4 -->
                <article id="sec-hall" class="terms-section-card" data-aos="fade-up">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="terms-num-badge">04</span>
                        <div>
                            <h4 class="fw-bold mb-0">Hall Booking &amp; Venue Usage</h4>
                            <small class="text-muted">NIIBS Main Auditorium &amp; Convention Centre request rules</small>
                        </div>
                    </div>
                    <ul class="terms-list text-muted">
                        <li><strong>Request vs. Approval:</strong> Submitting a hall booking form registers your request for review; final booking approval is subject to availability and NIIBS administrative clearance.</li>
                        <li><strong>Scheduled Time Slots:</strong> Organizers must respect approved start and end times, including setup and teardown windows.</li>
                        <li><strong>Facility &amp; Equipment Care:</strong> Organizers and guests are responsible for keeping the auditorium, seating, stage, and campus premises clean and free from damage.</li>
                        <li><strong>Schedule Conflicts:</strong> Dates already occupied by official campus events or maintenance may be declined or require an alternative date.</li>
                    </ul>
                </article>

                <!-- Section 5 -->
                <article id="sec-conduct" class="terms-section-card" data-aos="fade-up">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="terms-num-badge">05</span>
                        <div>
                            <h4 class="fw-bold mb-0">Campus Conduct, Privacy &amp; Liability</h4>
                            <small class="text-muted">Respectful behavior and platform usage boundaries</small>
                        </div>
                    </div>
                    <ul class="terms-list text-muted">
                        <li><strong>Respectful Conduct:</strong> All attendees and organizers must follow NIIBS campus rules, safety instructions, and respectful behavior during events.</li>
                        <li><strong>System Integrity:</strong> Attempting unauthorized access, automated scraping, fake bookings, or payment manipulation is strictly prohibited.</li>
                        <li><strong>Policy Updates:</strong> Evently and NIIBS administration may update these terms periodically to reflect operational or policy improvements.</li>
                    </ul>
                </article>
            </div>

            <!-- Right Column: Payments Summary & Support Box -->
            <div class="col-lg-4 d-flex flex-column gap-4" data-aos="fade-left">
                <div class="terms-payment-banner">
                    <span class="badge bg-primary bg-opacity-25 text-white rounded-pill px-3 py-2 mb-3 fw-semibold">
                        <i class="bi bi-wallet2 me-1"></i> Payment Quick Guide
                    </span>
                    <h4 class="fw-bold mb-2">Payments on Evently</h4>
                    <p class="small text-white text-opacity-75 mb-4">
                        Key points to keep in mind before paying for event tickets or requesting venue bookings.
                    </p>

                    <div class="d-flex flex-column gap-3">
                        <div class="terms-payment-item">
                            <div class="fw-semibold small mb-1">
                                <i class="bi bi-cash-coin text-info me-1"></i> Official Currency (LKR)
                            </div>
                            <div class="small text-white text-opacity-75">
                                Paid ticket prices and booking amounts are processed in LKR with clear itemized totals.
                            </div>
                        </div>

                        <div class="terms-payment-item">
                            <div class="fw-semibold small mb-1">
                                <i class="bi bi-receipt-cutoff text-info me-1"></i> Keep Your Reference ID
                            </div>
                            <div class="small text-white text-opacity-75">
                                Save your booking/payment reference or E-Ticket details for quick verification and support.
                            </div>
                        </div>

                        <div class="terms-payment-item">
                            <div class="fw-semibold small mb-1">
                                <i class="bi bi-headset text-info me-1"></i> Need Payment Help?
                            </div>
                            <div class="small text-white text-opacity-75 mb-2">
                                Facing a payment or booking question? Reach out to our support team directly.
                            </div>
                            <a href="contact.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
                                Contact Support <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="terms-ack-box">
                    <h6 class="fw-bold mb-2">Review &amp; Continue</h6>
                    <p class="small text-muted mb-3">
                        By using Evently to browse events, purchase tickets, or request hall bookings, you agree to these terms.
                    </p>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="termsAgreeCheck">
                        <label class="form-check-label small fw-medium" for="termsAgreeCheck">
                            I have read the Terms &amp; Conditions and Payment Rules
                        </label>
                    </div>
                    <div id="termsAgreeStatus" class="small text-muted mb-3">
                        <i class="bi bi-info-circle me-1"></i> Please check the box to confirm you have read these terms.
                    </div>
                    <div class="d-grid gap-2">
                        <a href="events.php" class="btn btn-primary-custom rounded-pill py-2 fw-semibold">
                            Browse Events
                        </a>
                        <a href="hall-booking.php" class="btn btn-outline-primary rounded-pill py-2 fw-semibold">
                            Request Hall Booking
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="assets/js/terms.js" defer></script>
<?php include 'includes/footer.php'; ?>