<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/mail_config.php';

function sendContactSmtpMail($toEmail, $replyToEmail, $replyToName, $subject, $htmlBody) {
    $errno = 0;
    $errstr = '';

    $context = stream_context_create([
        'ssl' => [
            'verify_peer'       => false,
            'verify_peer_name'  => false,
            'allow_self_signed' => true
        ]
    ]);

    $socket = @stream_socket_client(
        SMTP_HOST . ':' . SMTP_PORT,
        $errno,
        $errstr,
        15,
        STREAM_CLIENT_CONNECT,
        $context
    );

    if (!$socket) {
        return false;
    }

    $readResponse = function () use ($socket) {
        $data = '';
        while ($line = fgets($socket, 515)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };

    $sendCmd = function ($cmd, $expectedCode) use ($socket, $readResponse) {
        fwrite($socket, $cmd . "\r\n");
        $resp = $readResponse();
        return strpos($resp, (string)$expectedCode) === 0;
    };

    if (strpos($readResponse(), '220') !== 0) {
        fclose($socket);
        return false;
    }

    if (!$sendCmd('EHLO localhost', 250)) {
        fclose($socket);
        return false;
    }

    $cleanPass = preg_replace('/\s+/', '', SMTP_PASS);

    if (!$sendCmd('AUTH LOGIN', 334) ||
        !$sendCmd(base64_encode(SMTP_USER), 334) ||
        !$sendCmd(base64_encode($cleanPass), 235)) {
        fclose($socket);
        return false;
    }

    if (!$sendCmd('MAIL FROM:<' . SMTP_FROM_EMAIL . '>', 250) ||
        !$sendCmd('RCPT TO:<' . $toEmail . '>', 250) ||
        !$sendCmd('DATA', 354)) {
        fclose($socket);
        return false;
    }

    $safeReplyName  = preg_replace('/[\r\n]+/', ' ', $replyToName);
    $safeReplyEmail = preg_replace('/[\r\n]+/', '', $replyToEmail);
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    $headers  = "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM_EMAIL . ">\r\n";
    $headers .= "To: <" . $toEmail . ">\r\n";
    $headers .= "Reply-To: " . $safeReplyName . " <" . $safeReplyEmail . ">\r\n";
    $headers .= "Subject: " . $encodedSubject . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    $escapedBody = preg_replace('/^\./m', '..', $htmlBody);
    fwrite($socket, $headers . "\r\n" . $escapedBody . "\r\n.\r\n");

    $sent = strpos($readResponse(), '250') === 0;
    $sendCmd('QUIT', 221);
    fclose($socket);

    return $sent;
}

$topics = [
    'Event & QR Ticket Help',
    'Hall Booking Inquiry',
    'Payment & Refund Question',
    'General Campus Support'
];

$formStatus = $_SESSION['contact_flash'] ?? null;
unset($_SESSION['contact_flash']);

$old = [
    'name'    => $_SESSION['user_name'] ?? '',
    'email'   => $_SESSION['user_email'] ?? '',
    'topic'   => '',
    'ref'     => '',
    'message' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['website'])) {
        $_SESSION['contact_flash'] = [
            'type' => 'success',
            'text' => 'Thank you! Your inquiry has been received.'
        ];
        header('Location: contact.php');
        exit;
    }

    $old['name']    = trim($_POST['name'] ?? '');
    $old['email']   = trim($_POST['email'] ?? '');
    $old['topic']   = trim($_POST['topic'] ?? '');
    $old['ref']     = trim($_POST['ref'] ?? '');
    $old['message'] = trim($_POST['message'] ?? '');

    if ($old['name'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL) || $old['topic'] === '' || $old['message'] === '') {
        $formStatus = [
            'type' => 'danger',
            'text' => 'Please enter a valid name, email address, inquiry topic, and message.'
        ];
    } else {
        $refBadge = $old['ref'] !== '' ? htmlspecialchars($old['ref']) : 'Not Provided';
        $mailSubject = "[Evently Contact] {$old['topic']} - {$old['name']}";

        $mailHtml = '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden;">
            <div style="background: linear-gradient(135deg, #0f172a, #312e81); color: #ffffff; padding: 20px 24px;">
                <h2 style="margin: 0; font-size: 18px;">New Contact Inquiry - Evently</h2>
                <p style="margin: 4px 0 0; font-size: 12px; color: #c7d2fe;">NIIBS Campus Event & Auditorium Platform</p>
            </div>
            <div style="padding: 22px 24px; color: #1e293b; font-size: 14px; line-height: 1.6;">
                <p style="margin: 0 0 10px;"><strong>Sender Name:</strong> ' . htmlspecialchars($old['name']) . '</p>
                <p style="margin: 0 0 10px;"><strong>Sender Email:</strong> ' . htmlspecialchars($old['email']) . '</p>
                <p style="margin: 0 0 10px;"><strong>Inquiry Topic:</strong> ' . htmlspecialchars($old['topic']) . '</p>
                <p style="margin: 0 0 16px;"><strong>Booking / Payment Ref:</strong> ' . $refBadge . '</p>
                <div style="background: #f8fafc; border-left: 4px solid #4f46e5; padding: 14px 16px; border-radius: 6px;">
                    <strong style="display:block; margin-bottom:6px; color:#312e81;">Message:</strong>
                    ' . nl2br(htmlspecialchars($old['message'])) . '
                </div>
                <p style="margin: 18px 0 0; font-size: 12px; color: #64748b;">
                    Tip: Click <strong>Reply</strong> in Gmail to respond directly to ' . htmlspecialchars($old['email']) . '.
                </p>
            </div>
        </div>';

        if (sendContactSmtpMail(SMTP_USER, $old['email'], $old['name'], $mailSubject, $mailHtml)) {
            $_SESSION['contact_flash'] = [
                'type' => 'success',
                'text' => 'Thank you, ' . htmlspecialchars($old['name']) . '! Your message has been sent directly to the Evently Admin team.'
            ];
            header('Location: contact.php');
            exit;
        } else {
            $formStatus = [
                'type' => 'danger',
                'text' => 'Could not send email right now. Please verify your SMTP App Password in config/mail_config.php or try again shortly.'
            ];
        }
    }
}

$extra_css = ['assets/css/mini-hero.css', 'assets/css/contact.css'];
include 'includes/navbar.php';

$miniHero = [
    'tag'       => 'NIIBS Campus Support',
    'page_name' => 'Contact Us'
];
include 'includes/mini_hero.php';
?>

<!-- =========================================================
     1. TOP CONTACT INFO CARDS
     ========================================================= -->
<section class="py-5">
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-md-4" data-aos="fade-up">
                <div class="contact-info-card">
                    <div class="contact-icon-badge"><i class="bi bi-geo-alt-fill"></i></div>
                    <h5 class="fw-bold mb-2">Campus & Convention Venue</h5>
                    <p class="text-muted small mb-0">
                        Nāgānanda International Institute for Buddhist Studies (NIIBS), Kelaniya, Sri Lanka.
                    </p>
                </div>
            </div>

            <div class="col-md-4" data-aos="fade-up" data-aos-delay="60">
                <div class="contact-info-card">
                    <div class="contact-icon-badge" style="background: rgba(16, 185, 129, 0.12); color: #10B981;">
                        <i class="bi bi-envelope-at-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Event & Booking Desk</h5>
                    <p class="text-muted small mb-1">
                        For ticket passes, hall requests, and payment references:
                    </p>
                    <a href="mailto:<?= htmlspecialchars(SMTP_USER); ?>" class="small fw-semibold text-primary text-decoration-none">
                        <?= htmlspecialchars(SMTP_USER); ?>
                    </a>
                </div>
            </div>

            <div class="col-md-4" data-aos="fade-up" data-aos-delay="120">
                <div class="contact-info-card">
                    <div class="contact-icon-badge" style="background: rgba(236, 72, 153, 0.12); color: #EC4899;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Support Availability</h5>
                    <p class="text-muted small mb-0">
                        Monday – Friday: 8:30 AM – 5:00 PM<br>
                        Event-day assistance available during scheduled campus sessions.
                    </p>
                </div>
            </div>
        </div>

        <!-- =========================================================
             2. MESSAGE FORM & QUICK ASSISTANCE PANEL
             ========================================================= -->
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-7 d-flex" data-aos="fade-right" ng-app="contactApp" ng-controller="ContactCtrl">
                <div class="contact-form-card w-100">
                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2 mb-3 fw-semibold">
                        Send a Message
                    </span>
                    <h2 class="fw-bold mb-2">How Can We Help You?</h2>
                    <p class="text-muted small mb-4">
                        Choose a quick topic below or fill out the form—your message goes straight to the Evently Admin inbox.
                    </p>

                    <!-- Quick Topic Pills (AngularJS ng-repeat) -->
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        <button type="button"
                                class="contact-topic-pill"
                                ng-repeat="t in topics"
                                ng-class="{'is-selected': form.topic === t}"
                                ng-click="selectTopic(t)">
                            <i class="bi bi-tag"></i>
                            <span>{{ t }}</span>
                        </button>
                    </div>

                    <?php if ($formStatus !== null): ?>
                        <div class="alert alert-<?= $formStatus['type']; ?> rounded-4 small mb-4" role="alert">
                            <i class="bi <?= $formStatus['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'; ?> me-2"></i>
                            <?= $formStatus['text']; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="contact.php" id="contactInquiryForm" ng-submit="onSubmit()">
                        <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute; left:-9999px; opacity:0;" aria-hidden="true">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="contactName" class="form-label small fw-semibold">Full Name *</label>
                                <input type="text"
                                       class="form-control rounded-3 py-2"
                                       id="contactName"
                                       name="name"
                                       value="<?= htmlspecialchars($old['name']); ?>"
                                       placeholder="Enter your full name"
                                       required>
                            </div>

                            <div class="col-md-6">
                                <label for="contactEmail" class="form-label small fw-semibold">Email Address *</label>
                                <input type="email"
                                       class="form-control rounded-3 py-2"
                                       id="contactEmail"
                                       name="email"
                                       value="<?= htmlspecialchars($old['email']); ?>"
                                       placeholder="name@example.com"
                                       required>
                            </div>

                            <div class="col-md-6">
                                <label for="contactTopicSelect" class="form-label small fw-semibold">Inquiry Topic *</label>
                                <select class="form-select rounded-3 py-2"
                                        id="contactTopicSelect"
                                        ng-model="form.topic"
                                        required>
                                    <option value="" disabled>Select a topic</option>
                                    <option ng-repeat="t in topics" value="{{ t }}">{{ t }}</option>
                                </select>
                                <!-- Hidden input sends the exact clean topic string to PHP -->
                                <input type="hidden" name="topic" value="{{ form.topic }}">
                            </div>

                            <div class="col-md-6">
                                <label for="contactRef" class="form-label small fw-semibold">Booking / Payment Ref (Optional)</label>
                                <input type="text"
                                       class="form-control rounded-3 py-2"
                                       id="contactRef"
                                       name="ref"
                                       value="<?= htmlspecialchars($old['ref']); ?>"
                                       placeholder="e.g. EVT-2026-045">
                            </div>

                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="contactMessage" class="form-label small fw-semibold mb-0">Message *</label>
                                    <span class="small text-muted">{{ form.message.length || 0 }} / 1000 chars</span>
                                </div>
                                <textarea class="form-control rounded-3"
                                          id="contactMessage"
                                          name="message"
                                          rows="4"
                                          maxlength="1000"
                                          ng-model="form.message"
                                          placeholder="Share details about your event ticket, hall date, or payment inquiry..."
                                          required></textarea>
                            </div>

                            <div class="col-12 pt-2">
                                <button type="submit"
                                        id="contactSubmitBtn"
                                        class="btn btn-primary-custom rounded-pill px-5 py-2.5 fw-semibold"
                                        ng-disabled="isSubmitting">
                                    <span ng-if="!isSubmitting"><i class="bi bi-send-fill me-2"></i>Send Inquiry</span>
                                    <span ng-if="isSubmitting"><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Sending...</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5 d-flex" data-aos="fade-left">
                <div class="contact-side-panel w-100 d-flex flex-column justify-content-between">
                    <div>
                        <span class="badge bg-primary bg-opacity-25 text-white rounded-pill px-3 py-2 mb-3 fw-semibold">
                            Quick Shortcuts
                        </span>
                        <h3 class="fw-bold mb-2">Looking for Something Specific?</h3>
                        <p class="small text-white text-opacity-75 mb-4">
                            Jump directly to event listings, auditorium reservations, or our payment & booking guidelines.
                        </p>

                        <div class="d-flex flex-column gap-3">
                            <a href="events.php" class="contact-quick-link">
                                <span class="fw-semibold small">
                                    <i class="bi bi-calendar-event text-info me-2"></i>Browse Upcoming Events
                                </span>
                                <i class="bi bi-arrow-right"></i>
                            </a>

                            <a href="hall-booking.php" class="contact-quick-link">
                                <span class="fw-semibold small">
                                    <i class="bi bi-building text-info me-2"></i>Request Main Hall Booking
                                </span>
                                <i class="bi bi-arrow-right"></i>
                            </a>

                            <a href="terms.php" class="contact-quick-link">
                                <span class="fw-semibold small">
                                    <i class="bi bi-shield-check text-info me-2"></i>Terms & Payment Rules
                                </span>
                                <i class="bi bi-arrow-right"></i>
                            </a>

                            <a href="about.php" class="contact-quick-link">
                                <span class="fw-semibold small">
                                    <i class="bi bi-info-circle text-info me-2"></i>About NIIBS Convention Centre
                                </span>
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>

                    <div class="pt-4 mt-4 border-top border-white border-opacity-10">
                        <div class="small text-white text-opacity-75">
                            <i class="bi bi-shield-lock text-info me-1"></i>
                            Include your booking or payment reference ID so our team can assist you faster.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    window.CONTACT_INIT = <?= json_encode([
        'topics'  => $topics,
        'topic'   => $old['topic'],
        'message' => $old['message']
    ], JSON_HEX_TAG | JSON_HEX_AMP); ?>;
</script>
<script src="https://ajax.googleapis.com/ajax/libs/angularjs/1.8.2/angular.min.js"></script>
<script src="assets/js/contact.js"></script>
<?php include 'includes/footer.php'; ?>
