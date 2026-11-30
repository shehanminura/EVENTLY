<?php
require_once 'config/db.php';
require_once 'includes/mailer.php';

// Database එකේ තියෙන අන්තිම confirmed booking එක අරගෙන test email එකක් යවමු
$lastBookingId = (int)$pdo->query("SELECT booking_id FROM e_tickets ORDER BY booking_id DESC LIMIT 1")->fetchColumn();

if ($lastBookingId > 0) {
    $result = sendETicketEmail($pdo, $lastBookingId);
    if ($result['success']) {
        echo "<h3 style='color:green; font-family:sans-serif;'>Success! E-Ticket email sent successfully. Check your inbox!</h3>";
    } else {
        echo "<h3 style='color:red; font-family:sans-serif;'>Failed to send email:</h3><pre>" . htmlspecialchars($result['error']) . "</pre>";
    }
} else {
    echo "<h3 style='font-family:sans-serif;'>No confirmed bookings found in database yet. Book a ticket first!</h3>";
}
?>