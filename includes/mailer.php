<?php
require_once __DIR__ . '/../config/mail_config.php';

/**
 * Send VIP QR E-Ticket HTML Email via Gmail SMTP (XAMPP SSL Compatible)
 * Returns ['success' => true/false, 'error' => '...']
 */
function sendETicketEmail(PDO $pdo, int $bookingId): array {
    // 1. Fetch Booking, Event, Buyer, Payment & QR Ticket Info
    $stmt = $pdo->prepare("
        SELECT 
            b.booking_reference, b.total_seats, b.total_amount,
            e.event_name, e.event_date, e.start_time, e.end_time, e.location, e.event_type,
            u.email, u.role,
            COALESCE(s.full_name, ns.full_name, u.email) AS buyer_name,
            COALESCE(s.student_reg_no, ns.nic_number, '-') AS buyer_id_no,
            p.payment_method,
            t.qr_code_data
        FROM bookings b
        JOIN events e ON b.event_id = e.event_id
        JOIN users u ON b.user_id = u.user_id
        LEFT JOIN students s ON u.user_id = s.user_id
        LEFT JOIN non_students ns ON u.user_id = ns.user_id
        LEFT JOIN payments p ON b.booking_id = p.booking_id
        JOIN e_tickets t ON b.booking_id = t.booking_id
        WHERE b.booking_id = :bid
        LIMIT 1
    ");
    $stmt->execute([':bid' => $bookingId]);
    $data = $stmt->fetch();

    if (!$data) {
        return ['success' => false, 'error' => 'Booking or E-Ticket record not found.'];
    }

    // 2. Fetch Booked Seat Labels
    $seatStmt = $pdo->prepare("
        SELECT s.row_label, s.seat_number
        FROM booking_seats bs
        JOIN event_seats es ON bs.event_seat_id = es.event_seat_id
        JOIN seats s ON es.seat_id = s.seat_id
        WHERE bs.booking_id = :bid
        ORDER BY s.row_label ASC, s.seat_number ASC
    ");
    $seatStmt->execute([':bid' => $bookingId]);
    $seatRows = $seatStmt->fetchAll();

    $seatCodes = [];
    foreach ($seatRows as $sr) {
        $seatCodes[] = $sr['row_label'] . $sr['seat_number'];
    }
    $seatsText = implode(', ', $seatCodes);

    // 3. Format Event & Payment Details
    $eventDate = date('D, M d, Y', strtotime($data['event_date']));
    $eventTime = date('h:i A', strtotime($data['start_time'])) . ' - ' . date('h:i A', strtotime($data['end_time']));
    $paidText  = ((float)$data['total_amount'] <= 0) ? 'FREE ENTRY' : 'LKR ' . number_format((float)$data['total_amount'], 2);

    $qrPayload = "EVENTLY VIP E-TICKET\n"
        . "Ticket ID: {$data['qr_code_data']}\n"
        . "Booking Ref: {$data['booking_reference']}\n"
        . "Event: {$data['event_name']}\n"
        . "Date: {$eventDate}\n"
        . "Time: {$eventTime}\n"
        . "Venue: {$data['location']}\n"
        . "Attendee: {$data['buyer_name']} ({$data['role']})\n"
        . "ID/NIC: {$data['buyer_id_no']}\n"
        . "Seats: {$seatsText}\n"
        . "Paid: {$paidText}\n"
        . "Status: VALID";

    $qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($qrPayload);
    $subject    = "Your Evently VIP E-Ticket - {$data['event_name']} ({$data['booking_reference']})";

    // 4. Colorful HTML Email Template
    $htmlBody = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'></head>
    <body style='margin:0; padding:24px; background-color:#F1F5F9; font-family:Arial, Helvetica, sans-serif; color:#0F172A;'>
        <div style='max-width:600px; margin:0 auto; background:#FFFFFF; border-radius:20px; overflow:hidden; box-shadow:0 10px 30px rgba(15,23,42,0.08); border:1px solid #E2E8F0;'>
            <div style='background:linear-gradient(135deg, #312E81 0%, #4F46E5 55%, #EC4899 100%); padding:30px 24px; text-align:center; color:#FFFFFF;'>
                <div style='font-size:12px; letter-spacing:2px; text-transform:uppercase; opacity:0.85; margin-bottom:6px;'>NIIBS Campus Event Pass</div>
                <h1 style='margin:0; font-size:26px; font-weight:800;'>Evently VIP E-Ticket</h1>
                <div style='display:inline-block; margin-top:10px; background:rgba(255,255,255,0.2); padding:5px 14px; border-radius:50px; font-size:13px; font-weight:bold;'>
                    {$data['booking_reference']}
                </div>
            </div>
            <div style='padding:28px;'>
                <p style='margin-top:0; font-size:15px;'>Hi <strong>" . htmlspecialchars($data['buyer_name']) . "</strong>,</p>
                <p style='color:#475569; font-size:14px; line-height:1.5;'>
                    Your booking is confirmed! Present the QR code below at the hall entrance for check-in.
                </p>
                <div style='background:#F8FAFC; border:1px solid #E2E8F0; border-radius:14px; padding:20px; margin:20px 0;'>
                    <h2 style='margin:0 0 14px; font-size:19px; color:#4F46E5;'>" . htmlspecialchars($data['event_name']) . "</h2>
                    <table style='width:100%; font-size:13px; border-collapse:collapse;'>
                        <tr><td style='padding:6px 0; color:#64748B; width:36%;'>Attendee:</td><td style='padding:6px 0; font-weight:bold;'>" . htmlspecialchars($data['buyer_name']) . " ({$data['role']})</td></tr>
                        <tr><td style='padding:6px 0; color:#64748B;'>Reg No / NIC:</td><td style='padding:6px 0; font-weight:bold;'>" . htmlspecialchars($data['buyer_id_no']) . "</td></tr>
                        <tr><td style='padding:6px 0; color:#64748B;'>Date &amp; Time:</td><td style='padding:6px 0;'>{$eventDate} | {$eventTime}</td></tr>
                        <tr><td style='padding:6px 0; color:#64748B;'>Venue:</td><td style='padding:6px 0;'>" . htmlspecialchars($data['location']) . "</td></tr>
                        <tr><td style='padding:6px 0; color:#64748B;'>Reserved Seats:</td><td style='padding:6px 0; font-weight:bold; color:#4F46E5; font-size:14px;'>{$seatsText}</td></tr>
                        <tr><td style='padding:6px 0; color:#64748B;'>Amount Paid:</td><td style='padding:6px 0; font-weight:bold; color:#10B981;'>{$paidText} ({$data['payment_method']})</td></tr>
                    </table>
                </div>
                <div style='text-align:center; padding:22px; background:#EEF2FF; border:2px dashed #818CF8; border-radius:16px;'>
                    <div style='font-size:11px; font-weight:bold; letter-spacing:1.5px; color:#4F46E5; margin-bottom:12px;'>SCAN AT ENTRANCE</div>
                    <img src='{$qrImageUrl}' alt='QR E-Ticket' style='width:180px; height:180px; background:#FFFFFF; padding:10px; border-radius:12px; display:block; margin:0 auto 12px;'>
                    <div style='font-size:13px; font-weight:bold; color:#0F172A;'>{$data['qr_code_data']}</div>
                    <div style='display:inline-block; margin-top:8px; background:#DCFCE7; color:#15803D; font-size:11px; font-weight:bold; padding:4px 12px; border-radius:50px;'>VALID FOR ENTRY</div>
                </div>
            </div>
            <div style='background:#0F172A; color:#94A3B8; text-align:center; padding:16px; font-size:12px;'>
                &copy; Evently &bull; Nāgānanda International Institute for Buddhist Studies (NIIBS)
            </div>
        </div>
    </body>
    </html>";

    // 5. Configure SSL Context (Fixes Windows XAMPP Certificate Verification Issue)
    $host = SMTP_HOST;
    $port = (int)SMTP_PORT;

    if ($port === 587 && strpos($host, 'ssl://') === 0) {
        $host = substr($host, 6);
    } elseif ($port === 465 && strpos($host, 'ssl://') !== 0) {
        $host = 'ssl://' . $host;
    }

    $context = stream_context_create([
        'ssl' => [
            'verify_peer'       => false,
            'verify_peer_name'  => false,
            'allow_self_signed' => true
        ]
    ]);

    $socket = @stream_socket_client($host . ':' . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        $lastErr = error_get_last();
        $detail  = $errstr !== '' ? $errstr : ($lastErr['message'] ?? 'Check if extension=openssl is enabled in php.ini');
        return ['success' => false, 'error' => "SMTP Connection failed ($errno): $detail"];
    }

    $read = function ($sock) {
        $resp = '';
        while ($line = fgets($sock, 515)) {
            $resp .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $resp;
    };

    $sendCmd = function ($sock, $cmd, $expectedCode) use ($read) {
        fwrite($sock, $cmd . "\r\n");
        $resp = $read($sock);
        if (strpos($resp, (string)$expectedCode) !== 0) {
            throw new Exception("SMTP Error on '$cmd': $resp");
        }
        return $resp;
    };

    try {
        $greeting = $read($socket);
        if (strpos($greeting, '220') !== 0) {
            throw new Exception("Invalid SMTP greeting: $greeting");
        }

        $sendCmd($socket, "EHLO localhost", 250);

        // If using Port 587 (STARTTLS), upgrade connection to TLS
        if ($port === 587) {
            $sendCmd($socket, "STARTTLS", 220);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new Exception("Failed to enable TLS encryption on port 587.");
            }
            $sendCmd($socket, "EHLO localhost", 250);
        }

        $sendCmd($socket, "AUTH LOGIN", 334);
        $sendCmd($socket, base64_encode(SMTP_USER), 334);
        $sendCmd($socket, base64_encode(SMTP_PASS), 235);
        $sendCmd($socket, "MAIL FROM:<" . SMTP_FROM_EMAIL . ">", 250);
        $sendCmd($socket, "RCPT TO:<" . $data['email'] . ">", 250);
        $sendCmd($socket, "DATA", 354);

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers  = "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM_EMAIL . ">\r\n";
        $headers .= "To: " . $data['buyer_name'] . " <" . $data['email'] . ">\r\n";
        $headers .= "Subject: {$encodedSubject}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

        $sendCmd($socket, $headers . "\r\n" . $htmlBody . "\r\n.", 250);
        fwrite($socket, "QUIT\r\n");
        fclose($socket);

        $pdo->prepare("UPDATE e_tickets SET email_sent_at = NOW() WHERE booking_id = :bid")
            ->execute([':bid' => $bookingId]);

        return ['success' => true, 'error' => ''];
    } catch (Exception $e) {
        if (is_resource($socket)) {
            fclose($socket);
        }
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
?>