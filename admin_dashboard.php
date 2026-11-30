<?php
require_once 'includes/auth_check.php';
requireRole('Admin');
require_once 'config/db.php';

$userId = (int)$_SESSION['user_id'];

// Get current Admin ID
$stmtAdmin = $pdo->prepare("SELECT admin_id FROM admins WHERE user_id = :uid LIMIT 1");
$stmtAdmin->execute([':uid' => $userId]);
$currentAdminId = $stmtAdmin->fetchColumn() ?: null;

// Helper: Handle Event Image Upload or URL
function processEventImage($fileKey, $urlKey, $fallbackPath = 'assets/image/Defult_event.png') {
    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowedExt, true)) {
            $uploadDir = __DIR__ . '/assets/image/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $newFileName = 'event_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadDir . $newFileName)) {
                return 'assets/image/' . $newFileName;
            }
        }
    }

    $url = trim($_POST[$urlKey] ?? '');
    return ($url !== '') ? $url : $fallbackPath;
}

// Helper: Ensure Master Seats exist & populate event_seats
function generateSeatsForEvent(PDO $pdo, int $eventId, int $capacity) {
    $capacity = max(10, min(200, $capacity));
    $seatsPerRow = 10;
    $rowsNeeded = (int)ceil($capacity / $seatsPerRow);

    $insertMaster = $pdo->prepare("INSERT IGNORE INTO seats (row_label, seat_number) VALUES (:r, :n)");
    for ($r = 0; $r < $rowsNeeded; $r++) {
        $rowLabel = chr(65 + $r);
        for ($n = 1; $n <= $seatsPerRow; $n++) {
            $insertMaster->execute([':r' => $rowLabel, ':n' => $n]);
        }
    }

    $stmtSeats = $pdo->prepare("SELECT seat_id FROM seats ORDER BY row_label ASC, seat_number ASC LIMIT :cap");
    $stmtSeats->bindValue(':cap', $capacity, PDO::PARAM_INT);
    $stmtSeats->execute();
    $seatIds = $stmtSeats->fetchAll(PDO::FETCH_COLUMN);

    $insEventSeat = $pdo->prepare("INSERT INTO event_seats (event_id, seat_id, seat_status) VALUES (:eid, :sid, 'Available')");
    foreach ($seatIds as $sid) {
        $insEventSeat->execute([':eid' => $eventId, ':sid' => $sid]);
    }
}

// Helper: Insert Role Profile Row
function insertRoleProfile(PDO $pdo, int $uid, string $role, array $data) {
    if ($role === 'Student') {
        $stmt = $pdo->prepare("INSERT INTO students (user_id, student_reg_no, full_name, faculty, contact_number) VALUES (:uid, :reg, :fn, :fac, :cnt)");
        $stmt->execute([
            ':uid' => $uid,
            ':reg' => $data['student_reg_no'],
            ':fn'  => $data['full_name'],
            ':fac' => $data['faculty'],
            ':cnt' => $data['contact_number']
        ]);
    } else {
        $tableMap = [
            'Non-Student'  => 'non_students',
            'Hall Manager' => 'hall_managers',
            'Admin'        => 'admins'
        ];
        $table = $tableMap[$role];
        $stmt = $pdo->prepare("INSERT INTO $table (user_id, full_name, nic_number, address, contact_number) VALUES (:uid, :fn, :nic, :addr, :cnt)");
        $stmt->execute([
            ':uid'  => $uid,
            ':fn'   => $data['full_name'],
            ':nic'  => $data['nic_number'],
            ':addr' => $data['address'],
            ':cnt'  => $data['contact_number']
        ]);
    }
}

// =========================================================
// HANDLE POST ACTIONS (PRG Pattern with SweetAlert2)
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    try {
        // 1. CREATE EVENT
        if ($action === 'create_event') {
            $name     = trim($_POST['event_name'] ?? '');
            $desc     = trim($_POST['event_description'] ?? '');
            $date     = $_POST['event_date'] ?? '';
            $start    = $_POST['start_time'] ?? '';
            $end      = $_POST['end_time'] ?? '';
            $location = trim($_POST['location'] ?? '');
            $type     = ($_POST['event_type'] === 'Students Only') ? 'Students Only' : 'Open to All';
            $price    = max(0, (float)($_POST['ticket_price'] ?? 0));
            $capacity = max(10, (int)($_POST['seat_capacity'] ?? 30));
            $hmId     = !empty($_POST['assigned_hall_manager_id']) ? (int)$_POST['assigned_hall_manager_id'] : null;

            if ($name === '' || $date === '' || $start === '' || $end === '' || $location === '') {
                throw new Exception("Please fill in all required event fields.");
            }

            $imgPath = processEventImage('event_image_file', 'event_image_url');

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("
                INSERT INTO events (event_name, event_description, event_date, start_time, end_time, location, event_type, ticket_price, seat_capacity, image_path, status, created_by, assigned_hall_manager_id)
                VALUES (:name, :desc, :date, :start, :end, :loc, :type, :price, :cap, :img, 'Available', :admin, :hm)
            ");
            $stmt->execute([
                ':name'  => $name, ':desc' => $desc, ':date' => $date, ':start' => $start, ':end' => $end,
                ':loc'   => $location, ':type' => $type, ':price' => $price, ':cap' => $capacity,
                ':img'   => $imgPath, ':admin' => $currentAdminId, ':hm' => $hmId
            ]);

            $newEventId = (int)$pdo->lastInsertId();
            generateSeatsForEvent($pdo, $newEventId, $capacity);
            $pdo->commit();

            $_SESSION['swal'] = ['icon' => 'success', 'title' => 'Event Created!', 'text' => "$name published with $capacity seats."];
        }

        // 2. UPDATE EVENT
        elseif ($action === 'update_event') {
            $eid      = (int)$_POST['event_id'];
            $name     = trim($_POST['event_name'] ?? '');
            $desc     = trim($_POST['event_description'] ?? '');
            $date     = $_POST['event_date'] ?? '';
            $start    = $_POST['start_time'] ?? '';
            $end      = $_POST['end_time'] ?? '';
            $location = trim($_POST['location'] ?? '');
            $type     = ($_POST['event_type'] === 'Students Only') ? 'Students Only' : 'Open to All';
            $price    = max(0, (float)($_POST['ticket_price'] ?? 0));
            $status   = in_array($_POST['status'], ['Available', 'Sold Out', 'Cancelled'], true) ? $_POST['status'] : 'Available';
            $hmId     = !empty($_POST['assigned_hall_manager_id']) ? (int)$_POST['assigned_hall_manager_id'] : null;
            $oldImg   = $_POST['current_image'] ?? 'assets/image/Defult_event.png';

            $imgPath = processEventImage('edit_image_file', 'edit_image_url', $oldImg);

            $stmt = $pdo->prepare("
                UPDATE events SET
                    event_name = :name, event_description = :desc, event_date = :date,
                    start_time = :start, end_time = :end, location = :loc,
                    event_type = :type, ticket_price = :price, status = :status,
                    image_path = :img, assigned_hall_manager_id = :hm
                WHERE event_id = :eid
            ");
            $stmt->execute([
                ':name' => $name, ':desc' => $desc, ':date' => $date, ':start' => $start, ':end' => $end,
                ':loc'  => $location, ':type' => $type, ':price' => $price, ':status' => $status,
                ':img'  => $imgPath, ':hm' => $hmId, ':eid' => $eid
            ]);

            $_SESSION['swal'] = ['icon' => 'success', 'title' => 'Event Updated!', 'text' => 'Event details saved successfully.'];
        }

        // 3. DELETE EVENT
        elseif ($action === 'delete_event') {
            $eid = (int)$_POST['event_id'];
            $pdo->prepare("DELETE FROM events WHERE event_id = :eid")->execute([':eid' => $eid]);
            $_SESSION['swal'] = ['icon' => 'success', 'title' => 'Event Deleted', 'text' => 'The event has been removed.'];
        }

        // 4. CREATE USER (All 4 Roles: Admin, Hall Manager, Student, Non-Student)
        elseif ($action === 'create_user') {
            $allowedRoles = ['Admin', 'Hall Manager', 'Student', 'Non-Student'];
            $role     = in_array($_POST['role'] ?? '', $allowedRoles, true) ? $_POST['role'] : 'Student';
            $fullName = trim($_POST['full_name'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $contact  = trim($_POST['contact_number'] ?? '');
            $status   = in_array($_POST['account_status'] ?? '', ['Active', 'Pending', 'Suspended'], true) ? $_POST['account_status'] : 'Active';
            $pass     = $_POST['password'] ?? '';

            $regNo    = strtoupper(trim($_POST['student_reg_no'] ?? ''));
            $faculty  = trim($_POST['faculty'] ?? '');
            $nic      = strtoupper(trim($_POST['nic_number'] ?? ''));
            $address  = trim($_POST['address'] ?? '');

            if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
                throw new Exception("Please enter a valid Name, Email, and Password (min. 6 characters).");
            }
            if ($role === 'Student' && ($regNo === '' || $faculty === '')) {
                throw new Exception("Student Registration Number and Faculty are required.");
            }
            if ($role !== 'Student' && $nic === '') {
                throw new Exception("NIC Number is required for $role accounts.");
            }

            // Duplicate Email Check
            $chkEmail = $pdo->prepare("SELECT user_id FROM users WHERE email = :em LIMIT 1");
            $chkEmail->execute([':em' => $email]);
            if ($chkEmail->fetch()) {
                throw new Exception("This email address is already registered.");
            }

            $pdo->beginTransaction();
            $insUser = $pdo->prepare("INSERT INTO users (email, password, role, account_status) VALUES (:em, :pw, :role, :st)");
            $insUser->execute([
                ':em'   => $email,
                ':pw'   => password_hash($pass, PASSWORD_DEFAULT),
                ':role' => $role,
                ':st'   => $status
            ]);
            $newUid = (int)$pdo->lastInsertId();

            insertRoleProfile($pdo, $newUid, $role, [
                'full_name'      => $fullName,
                'contact_number' => $contact,
                'student_reg_no' => $regNo,
                'faculty'        => $faculty,
                'nic_number'     => $nic,
                'address'        => $address
            ]);

            $pdo->commit();
            $_SESSION['swal'] = ['icon' => 'success', 'title' => "$role Created!", 'text' => "$fullName has been added successfully."];
        }

        // 5. UPDATE USER (All 4 Roles + Optional Password Reset + Role Switch)
        elseif ($action === 'update_user') {
            $targetUid = (int)$_POST['target_user_id'];
            $allowedRoles = ['Admin', 'Hall Manager', 'Student', 'Non-Student'];
            $newRole   = in_array($_POST['role'] ?? '', $allowedRoles, true) ? $_POST['role'] : 'Student';
            $fullName  = trim($_POST['full_name'] ?? '');
            $email     = trim($_POST['email'] ?? '');
            $contact   = trim($_POST['contact_number'] ?? '');
            $status    = in_array($_POST['account_status'] ?? '', ['Active', 'Pending', 'Suspended'], true) ? $_POST['account_status'] : 'Active';
            $newPass   = $_POST['password'] ?? '';

            $regNo     = strtoupper(trim($_POST['student_reg_no'] ?? ''));
            $faculty   = trim($_POST['faculty'] ?? '');
            $nic       = strtoupper(trim($_POST['nic_number'] ?? ''));
            $address   = trim($_POST['address'] ?? '');

            if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Please provide a valid Name and Email.");
            }
            if ($targetUid === $userId && ($newRole !== 'Admin' || $status !== 'Active')) {
                throw new Exception("You cannot remove your own Admin role or suspend your own account.");
            }

            // Check duplicate email excluding current user
            $chkEmail = $pdo->prepare("SELECT user_id FROM users WHERE email = :em AND user_id != :uid LIMIT 1");
            $chkEmail->execute([':em' => $email, ':uid' => $targetUid]);
            if ($chkEmail->fetch()) {
                throw new Exception("Another account is already using this email address.");
            }

            $oldUserStmt = $pdo->prepare("SELECT role FROM users WHERE user_id = :uid LIMIT 1");
            $oldUserStmt->execute([':uid' => $targetUid]);
            $oldRole = $oldUserStmt->fetchColumn();

            $pdo->beginTransaction();

            // Update main users table
            if ($newPass !== '') {
                if (strlen($newPass) < 6) {
                    throw new Exception("New password must be at least 6 characters.");
                }
                $updUser = $pdo->prepare("UPDATE users SET email = :em, password = :pw, role = :role, account_status = :st WHERE user_id = :uid");
                $updUser->execute([
                    ':em' => $email, ':pw' => password_hash($newPass, PASSWORD_DEFAULT),
                    ':role' => $newRole, ':st' => $status, ':uid' => $targetUid
                ]);
            } else {
                $updUser = $pdo->prepare("UPDATE users SET email = :em, role = :role, account_status = :st WHERE user_id = :uid");
                $updUser->execute([
                    ':em' => $email, ':role' => $newRole, ':st' => $status, ':uid' => $targetUid
                ]);
            }

            // Update or Migrate Role Profile Table
            $profileData = [
                'full_name'      => $fullName,
                'contact_number' => $contact,
                'student_reg_no' => $regNo,
                'faculty'        => $faculty,
                'nic_number'     => $nic,
                'address'        => $address
            ];

            if ($oldRole !== $newRole) {
                $tableMap = [
                    'Student'      => 'students',
                    'Non-Student'  => 'non_students',
                    'Hall Manager' => 'hall_managers',
                    'Admin'        => 'admins'
                ];
                if (isset($tableMap[$oldRole])) {
                    $pdo->prepare("DELETE FROM {$tableMap[$oldRole]} WHERE user_id = :uid")->execute([':uid' => $targetUid]);
                }
                insertRoleProfile($pdo, $targetUid, $newRole, $profileData);
            } else {
                if ($newRole === 'Student') {
                    $updProf = $pdo->prepare("UPDATE students SET student_reg_no = :reg, full_name = :fn, faculty = :fac, contact_number = :cnt WHERE user_id = :uid");
                    $updProf->execute([':reg' => $regNo, ':fn' => $fullName, ':fac' => $faculty, ':cnt' => $contact, ':uid' => $targetUid]);
                } else {
                    $tableMap = ['Non-Student' => 'non_students', 'Hall Manager' => 'hall_managers', 'Admin' => 'admins'];
                    $tbl = $tableMap[$newRole];
                    $updProf = $pdo->prepare("UPDATE $tbl SET full_name = :fn, nic_number = :nic, address = :addr, contact_number = :cnt WHERE user_id = :uid");
                    $updProf->execute([':fn' => $fullName, ':nic' => $nic, ':addr' => $address, ':cnt' => $contact, ':uid' => $targetUid]);
                }
            }

            $pdo->commit();
            $_SESSION['swal'] = ['icon' => 'success', 'title' => 'User Updated!', 'text' => "$fullName's profile has been updated."];
        }

        // 6. DELETE USER (All 4 Roles - Cascades to Profile Table)
        elseif ($action === 'delete_user') {
            $targetUid = (int)$_POST['target_user_id'];
            if ($targetUid === $userId) {
                throw new Exception("You cannot delete your own active Admin account.");
            }
            $pdo->prepare("DELETE FROM users WHERE user_id = :uid")->execute([':uid' => $targetUid]);
            $_SESSION['swal'] = ['icon' => 'success', 'title' => 'User Deleted', 'text' => 'The user account and profile have been removed.'];
        }

        // 7. CONFIRM PENDING CASH BOOKING -> GENERATE QR TICKET
        elseif ($action === 'confirm_cash_booking') {
            $bid = (int)$_POST['booking_id'];
            $pdo->beginTransaction();

            $bStmt = $pdo->prepare("SELECT booking_reference, booking_status FROM bookings WHERE booking_id = :bid FOR UPDATE");
            $bStmt->execute([':bid' => $bid]);
            $bk = $bStmt->fetch();

            if ($bk && $bk['booking_status'] === 'Pending') {
                $pdo->prepare("UPDATE bookings SET booking_status = 'Confirmed' WHERE booking_id = :bid")->execute([':bid' => $bid]);
                $pdo->prepare("UPDATE payments SET payment_status = 'Successful', transaction_ref = :tx WHERE booking_id = :bid")
                    ->execute([':tx' => 'CASH-' . date('Ymd') . '-' . rand(1000, 9999), ':bid' => $bid]);
                $pdo->prepare("
                    UPDATE event_seats es
                    JOIN booking_seats bs ON es.event_seat_id = bs.event_seat_id
                    SET es.seat_status = 'Booked'
                    WHERE bs.booking_id = :bid
                ")->execute([':bid' => $bid]);

                $qrData = 'EVENTLY-QR-' . $bk['booking_reference'] . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
                $pdo->prepare("INSERT IGNORE INTO e_tickets (booking_id, qr_code_data, email_sent_at) VALUES (:bid, :qr, NOW())")
                    ->execute([':bid' => $bid, ':qr' => $qrData]);
            }

            $pdo->commit();
            $_SESSION['swal'] = ['icon' => 'success', 'title' => 'Payment Confirmed!', 'text' => 'Booking confirmed and QR E-Ticket generated.'];
        }

        // 8. ADD / TOGGLE / DELETE DISCOUNT RULES
        elseif ($action === 'add_discount') {
            $minSeats = max(2, (int)$_POST['min_seats']);
            $pct      = min(90, max(1, (float)$_POST['discount_percentage']));
            $pdo->prepare("INSERT INTO discount_rules (min_seats, discount_percentage, is_active) VALUES (:ms, :pct, 1)")
                ->execute([':ms' => $minSeats, ':pct' => $pct]);
            $_SESSION['swal'] = ['icon' => 'success', 'title' => 'Discount Added', 'text' => "$minSeats+ seats = $pct% discount rule created."];
        } elseif ($action === 'toggle_discount') {
            $did = (int)$_POST['discount_id'];
            $pdo->prepare("UPDATE discount_rules SET is_active = IF(is_active = 1, 0, 1) WHERE discount_id = :did")->execute([':did' => $did]);
            $_SESSION['swal'] = ['icon' => 'success', 'title' => 'Rule Updated', 'text' => 'Discount rule status updated.'];
        } elseif ($action === 'delete_discount') {
            $did = (int)$_POST['discount_id'];
            $pdo->prepare("DELETE FROM discount_rules WHERE discount_id = :did")->execute([':did' => $did]);
            $_SESSION['swal'] = ['icon' => 'success', 'title' => 'Rule Deleted', 'text' => 'Discount rule removed.'];
        }

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['swal'] = ['icon' => 'error', 'title' => 'Action Failed', 'text' => $e->getMessage()];
    }

    header("Location: admin_dashboard.php");
    exit;
}

// =========================================================
// FETCH DASHBOARD METRICS & TABLE DATA
// =========================================================
$totalEvents   = (int)$pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$totalBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$totalUsers    = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalRevenue  = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'Successful'")->fetchColumn();

$hallManagers = $pdo->query("SELECT hall_manager_id, full_name FROM hall_managers ORDER BY full_name ASC")->fetchAll();

$eventsList = $pdo->query("
    SELECT e.*, hm.full_name AS hall_manager_name,
        (SELECT COUNT(*) FROM event_seats es WHERE es.event_id = e.event_id AND es.seat_status = 'Booked') AS booked_seats,
        (SELECT COUNT(*) FROM event_seats es WHERE es.event_id = e.event_id) AS total_mapped_seats
    FROM events e
    LEFT JOIN hall_managers hm ON e.assigned_hall_manager_id = hm.hall_manager_id
    ORDER BY e.event_date DESC
")->fetchAll();

$bookingsList = $pdo->query("
    SELECT b.*, u.email AS user_email, u.role AS user_role, e.event_name,
           p.payment_method, p.payment_status, t.qr_code_data
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN events e ON b.event_id = e.event_id
    LEFT JOIN payments p ON b.booking_id = p.booking_id
    LEFT JOIN e_tickets t ON b.booking_id = t.booking_id
    ORDER BY b.booking_date DESC
")->fetchAll();

// Fetch All Users with Complete Role-Specific Details
$usersList = $pdo->query("
    SELECT u.user_id, u.email, u.role, u.account_status, u.created_at,
        COALESCE(s.full_name, ns.full_name, hm.full_name, a.full_name, u.email) AS full_name,
        COALESCE(s.contact_number, ns.contact_number, hm.contact_number, a.contact_number, '') AS contact_number,
        s.student_reg_no,
        s.faculty,
        COALESCE(ns.nic_number, hm.nic_number, a.nic_number, '') AS nic_number,
        COALESCE(ns.address, hm.address, a.address, '') AS address
    FROM users u
    LEFT JOIN students s ON u.user_id = s.user_id
    LEFT JOIN non_students ns ON u.user_id = ns.user_id
    LEFT JOIN hall_managers hm ON u.user_id = hm.user_id
    LEFT JOIN admins a ON u.user_id = a.user_id
    ORDER BY u.created_at DESC
")->fetchAll();

$discountsList    = $pdo->query("SELECT * FROM discount_rules ORDER BY min_seats ASC")->fetchAll();
$hallRequestsList = $pdo->query("SELECT * FROM hall_booking_requests ORDER BY created_at DESC")->fetchAll();

include 'includes/navbar.php';
?>

<section class="py-5">
    <div class="container">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3" data-aos="fade-down">
            <div>
                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-pill px-3 py-1 mb-1">
                    System Administrator Portal
                </span>
                <h2 class="fw-bold mb-0">Welcome, <?= htmlspecialchars($_SESSION['full_name']); ?></h2>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-primary-custom rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#createEventModal">
                    <i class="bi bi-plus-circle me-1"></i> Create Event
                </button>
                <button class="btn btn-outline-primary rounded-pill px-4 fw-semibold" data-bs-toggle="modal" data-bs-target="#createUserModal">
                    <i class="bi bi-person-plus me-1"></i> Add User / Staff
                </button>
            </div>
        </div>

        <!-- KPI Stats Cards -->
        <div class="row g-4 mb-5">
            <div class="col-sm-6 col-xl-3" data-aos="fade-up">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold">Total Events</span>
                            <h2 class="fw-bold text-primary mt-1 mb-0"><?= $totalEvents; ?></h2>
                        </div>
                        <div class="step-icon mb-0"><i class="bi bi-calendar-event"></i></div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3" data-aos="fade-up" data-aos-delay="50">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold">Total Bookings</span>
                            <h2 class="fw-bold text-success mt-1 mb-0"><?= $totalBookings; ?></h2>
                        </div>
                        <div class="step-icon mb-0" style="background: rgba(16, 185, 129, 0.1); color: #10B981;">
                            <i class="bi bi-ticket-perforated"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3" data-aos="fade-up" data-aos-delay="100">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold">Registered Users</span>
                            <h2 class="fw-bold text-dark mt-1 mb-0"><?= $totalUsers; ?></h2>
                        </div>
                        <div class="step-icon mb-0" style="background: rgba(244, 63, 94, 0.1); color: #F43F5E;">
                            <i class="bi bi-people"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3" data-aos="fade-up" data-aos-delay="150">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold">Total Revenue</span>
                            <h3 class="fw-bold text-dark mt-1 mb-0">LKR <?= number_format($totalRevenue, 0); ?></h3>
                        </div>
                        <div class="step-icon mb-0" style="background: rgba(245, 158, 11, 0.1); color: #F59E0B;">
                            <i class="bi bi-wallet2"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Management Navigation Pills -->
        <ul class="nav nav-pills gap-2 mb-4 bg-white p-2 rounded-4 shadow-sm d-inline-flex flex-wrap" id="adminTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active rounded-pill fw-semibold px-4" data-bs-toggle="pill" data-bs-target="#tab-events" type="button">
                    <i class="bi bi-calendar3 me-1"></i> Events (<?= count($eventsList); ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link rounded-pill fw-semibold px-4" data-bs-toggle="pill" data-bs-target="#tab-bookings" type="button">
                    <i class="bi bi-receipt me-1"></i> Bookings (<?= count($bookingsList); ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link rounded-pill fw-semibold px-4" data-bs-toggle="pill" data-bs-target="#tab-users" type="button">
                    <i class="bi bi-person-gear me-1"></i> Users & Roles (<?= count($usersList); ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link rounded-pill fw-semibold px-4" data-bs-toggle="pill" data-bs-target="#tab-discounts" type="button">
                    <i class="bi bi-percent me-1"></i> Discounts
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link rounded-pill fw-semibold px-4" data-bs-toggle="pill" data-bs-target="#tab-hall-requests" type="button">
                    <i class="bi bi-building-check me-1"></i> Hall Requests (<?= count($hallRequestsList); ?>)
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content">
            <!-- TAB 1: MANAGE EVENTS -->
            <div class="tab-pane fade show active" id="tab-events">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Campus Events Management</h5>
                        <button class="btn btn-primary-custom btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#createEventModal">
                            <i class="bi bi-plus-lg me-1"></i> New Event
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-uppercase">
                                <tr>
                                    <th>Event</th>
                                    <th>Date & Time</th>
                                    <th>Access</th>
                                    <th>Hall Manager</th>
                                    <th>Seat Occupancy</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                <?php foreach ($eventsList as $ev): ?>
                                    <?php
                                        $totSeats = max(1, (int)$ev['total_mapped_seats']);
                                        $bkSeats  = (int)$ev['booked_seats'];
                                        $pctFill  = round(($bkSeats / $totSeats) * 100);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($ev['event_name']); ?></div>
                                            <div class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($ev['location']); ?> &bull; LKR <?= number_format($ev['ticket_price'], 2); ?></div>
                                        </td>
                                        <td>
                                            <div><?= date('M d, Y', strtotime($ev['event_date'])); ?></div>
                                            <div class="text-muted"><?= date('h:i A', strtotime($ev['start_time'])); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill <?= ($ev['event_type'] === 'Open to All') ? 'bg-success bg-opacity-10 text-success' : 'bg-warning bg-opacity-25 text-dark'; ?>">
                                                <?= htmlspecialchars($ev['event_type']); ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($ev['hall_manager_name'] ?? 'Unassigned'); ?></td>
                                        <td style="min-width: 140px;">
                                            <div class="d-flex justify-content-between mb-1">
                                                <span><?= $bkSeats; ?> / <?= $totSeats; ?></span>
                                                <span class="fw-semibold"><?= $pctFill; ?>%</span>
                                            </div>
                                            <div class="progress" style="height: 6px;">
                                                <div class="progress-bar bg-primary" style="width: <?= $pctFill; ?>%;"></div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php
                                                $stBadge = 'bg-success';
                                                if ($ev['status'] === 'Sold Out') $stBadge = 'bg-danger';
                                                if ($ev['status'] === 'Cancelled') $stBadge = 'bg-secondary';
                                            ?>
                                            <span class="badge <?= $stBadge; ?> rounded-pill"><?= htmlspecialchars($ev['status']); ?></span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="event-details.php?id=<?= $ev['event_id']; ?>" class="btn btn-light btn-sm rounded-pill" title="View Seat Map">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill"
                                                    data-bs-toggle="modal" data-bs-target="#editEventModal"
                                                    data-id="<?= $ev['event_id']; ?>"
                                                    data-name="<?= htmlspecialchars($ev['event_name']); ?>"
                                                    data-desc="<?= htmlspecialchars($ev['event_description']); ?>"
                                                    data-date="<?= $ev['event_date']; ?>"
                                                    data-start="<?= $ev['start_time']; ?>"
                                                    data-end="<?= $ev['end_time']; ?>"
                                                    data-location="<?= htmlspecialchars($ev['location']); ?>"
                                                    data-type="<?= $ev['event_type']; ?>"
                                                    data-price="<?= $ev['ticket_price']; ?>"
                                                    data-status="<?= $ev['status']; ?>"
                                                    data-hm="<?= $ev['assigned_hall_manager_id']; ?>"
                                                    data-image="<?= htmlspecialchars($ev['image_path']); ?>"
                                                    title="Edit Event">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form method="POST" class="d-inline swal-action-form"
                                                  data-title="Delete Event?"
                                                  data-text="All seats and bookings linked to this event will be permanently deleted."
                                                  data-confirm-text="Yes, Delete">
                                                <input type="hidden" name="action" value="delete_event">
                                                <input type="hidden" name="event_id" value="<?= $ev['event_id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill" title="Delete Event">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 2: ALL BOOKINGS -->
            <div class="tab-pane fade" id="tab-bookings">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h5 class="fw-bold mb-3">All Event Bookings</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-uppercase">
                                <tr>
                                    <th>Ref ID</th>
                                    <th>User</th>
                                    <th>Event</th>
                                    <th>Seats</th>
                                    <th>Amount</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                <?php foreach ($bookingsList as $bk): ?>
                                    <tr>
                                        <td class="fw-bold"><?= htmlspecialchars($bk['booking_reference']); ?></td>
                                        <td>
                                            <div><?= htmlspecialchars($bk['user_email']); ?></div>
                                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($bk['user_role']); ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($bk['event_name']); ?></td>
                                        <td><?= (int)$bk['total_seats']; ?></td>
                                        <td class="fw-semibold">LKR <?= number_format($bk['total_amount'], 2); ?></td>
                                        <td><?= htmlspecialchars($bk['payment_method'] ?? '-'); ?></td>
                                        <td>
                                            <span class="badge rounded-pill <?= ($bk['booking_status'] === 'Confirmed') ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                                <?= htmlspecialchars($bk['booking_status']); ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($bk['booking_status'] === 'Pending'): ?>
                                                <form method="POST" class="d-inline swal-action-form"
                                                      data-icon="question"
                                                      data-title="Confirm Cash Payment?"
                                                      data-text="This will mark booking <?= htmlspecialchars($bk['booking_reference']); ?> as Confirmed and issue the QR E-Ticket."
                                                      data-confirm-text="Confirm Payment">
                                                    <input type="hidden" name="action" value="confirm_cash_booking">
                                                    <input type="hidden" name="booking_id" value="<?= $bk['booking_id']; ?>">
                                                    <button type="submit" class="btn btn-success btn-sm rounded-pill px-3">
                                                        Confirm Payment
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted"><i class="bi bi-qr-code me-1"></i>Issued</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 3: FULL USER CRUD (ADMINS, HALL MANAGERS, STUDENTS, NON-STUDENTS) -->
            <div class="tab-pane fade" id="tab-users">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                        <div>
                            <h5 class="fw-bold mb-0">All System Users Management</h5>
                            <small class="text-muted">Create, edit, filter, or remove Admins, Hall Managers, Students, and Non-Students</small>
                        </div>
                        <button class="btn btn-primary-custom btn-sm rounded-pill px-4 py-2" data-bs-toggle="modal" data-bs-target="#createUserModal">
                            <i class="bi bi-person-plus-fill me-1"></i> Add New User
                        </button>
                    </div>

                    <!-- Search & Role Filter Bar -->
                    <div class="row g-2 mb-3">
                        <div class="col-md-8">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" id="userSearchInput" class="form-control bg-light border-0" placeholder="Search by name, email, NIC, or student reg no...">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select id="userRoleFilter" class="form-select bg-light border-0">
                                <option value="">All User Roles</option>
                                <option value="Admin">Admins</option>
                                <option value="Hall Manager">Hall Managers</option>
                                <option value="Student">Students</option>
                                <option value="Non-Student">Non-Students</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-uppercase">
                                <tr>
                                    <th>User Details</th>
                                    <th>Role</th>
                                    <th>Reg No / NIC & Info</th>
                                    <th>Contact</th>
                                    <th>Status</th>
                                    <th class="text-end">CRUD Actions</th>
                                </tr>
                            </thead>
                            <tbody class="small" id="usersTableBody">
                                <?php foreach ($usersList as $usr): ?>
                                    <tr data-role="<?= htmlspecialchars($usr['role']); ?>">
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($usr['full_name']); ?></div>
                                            <div class="text-muted"><?= htmlspecialchars($usr['email']); ?></div>
                                        </td>
                                        <td>
                                            <?php
                                                $rColor = 'bg-primary';
                                                if ($usr['role'] === 'Admin') $rColor = 'bg-danger';
                                                if ($usr['role'] === 'Hall Manager') $rColor = 'bg-warning text-dark';
                                                if ($usr['role'] === 'Non-Student') $rColor = 'bg-success';
                                            ?>
                                            <span class="badge <?= $rColor; ?> rounded-pill px-3"><?= htmlspecialchars($usr['role']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($usr['role'] === 'Student'): ?>
                                                <div class="fw-semibold"><?= htmlspecialchars($usr['student_reg_no'] ?: '-'); ?></div>
                                                <div class="text-muted"><?= htmlspecialchars($usr['faculty'] ?: '-'); ?></div>
                                            <?php else: ?>
                                                <div class="fw-semibold"><?= htmlspecialchars($usr['nic_number'] ?: '-'); ?></div>
                                                <div class="text-muted text-truncate" style="max-width: 180px;"><?= htmlspecialchars($usr['address'] ?: '-'); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($usr['contact_number'] ?: '-'); ?></td>
                                        <td>
                                            <span class="badge rounded-pill <?= ($usr['account_status'] === 'Active') ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger'; ?>">
                                                <?= htmlspecialchars($usr['account_status']); ?>
                                            </span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <!-- Edit User Button -->
                                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill"
                                                    data-bs-toggle="modal" data-bs-target="#editUserModal"
                                                    data-uid="<?= $usr['user_id']; ?>"
                                                    data-role="<?= htmlspecialchars($usr['role']); ?>"
                                                    data-name="<?= htmlspecialchars($usr['full_name']); ?>"
                                                    data-email="<?= htmlspecialchars($usr['email']); ?>"
                                                    data-contact="<?= htmlspecialchars($usr['contact_number']); ?>"
                                                    data-status="<?= htmlspecialchars($usr['account_status']); ?>"
                                                    data-reg="<?= htmlspecialchars($usr['student_reg_no'] ?? ''); ?>"
                                                    data-faculty="<?= htmlspecialchars($usr['faculty'] ?? ''); ?>"
                                                    data-nic="<?= htmlspecialchars($usr['nic_number'] ?? ''); ?>"
                                                    data-address="<?= htmlspecialchars($usr['address'] ?? ''); ?>"
                                                    title="Edit User">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>

                                            <!-- Delete User Button -->
                                            <?php if ((int)$usr['user_id'] !== $userId): ?>
                                                <form method="POST" class="d-inline swal-action-form"
                                                      data-icon="warning"
                                                      data-title="Delete User Account?"
                                                      data-text="Are you sure you want to permanently delete <?= htmlspecialchars($usr['full_name']); ?> (<?= htmlspecialchars($usr['role']); ?>)?"
                                                      data-confirm-text="Yes, Delete">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="target_user_id" value="<?= $usr['user_id']; ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill" title="Delete User">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted border ms-1">You</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 4: GROUP DISCOUNT RULES -->
            <div class="tab-pane fade" id="tab-discounts">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm rounded-4 p-4">
                            <h5 class="fw-bold mb-3">Add Group Discount Rule</h5>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_discount">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Minimum Seats Required</label>
                                    <input type="number" name="min_seats" min="2" max="50" value="5" class="form-control bg-light border-0" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Discount Percentage (%)</label>
                                    <input type="number" name="discount_percentage" step="0.5" min="1" max="90" value="10" class="form-control bg-light border-0" required>
                                </div>
                                <button type="submit" class="btn btn-primary-custom w-100 rounded-pill">Save Rule</button>
                            </form>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="card border-0 shadow-sm rounded-4 p-4">
                            <h5 class="fw-bold mb-3">Active & Saved Discount Rules</h5>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light small text-uppercase">
                                        <tr>
                                            <th>Condition</th>
                                            <th>Discount</th>
                                            <th>Status</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="small">
                                        <?php foreach ($discountsList as $dr): ?>
                                            <tr>
                                                <td class="fw-bold"><?= (int)$dr['min_seats']; ?> or more seats</td>
                                                <td class="text-success fw-bold"><?= (float)$dr['discount_percentage']; ?>% OFF</td>
                                                <td>
                                                    <span class="badge rounded-pill <?= $dr['is_active'] ? 'bg-success' : 'bg-secondary'; ?>">
                                                        <?= $dr['is_active'] ? 'Active' : 'Inactive'; ?>
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="action" value="toggle_discount">
                                                        <input type="hidden" name="discount_id" value="<?= $dr['discount_id']; ?>">
                                                        <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-3">Toggle</button>
                                                    </form>
                                                    <form method="POST" class="d-inline swal-action-form"
                                                          data-title="Delete Discount Rule?"
                                                          data-confirm-text="Delete">
                                                        <input type="hidden" name="action" value="delete_discount">
                                                        <input type="hidden" name="discount_id" value="<?= $dr['discount_id']; ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill"><i class="bi bi-trash"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 5: PUBLIC HALL BOOKING REQUESTS -->
            <div class="tab-pane fade" id="tab-hall-requests">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h5 class="fw-bold mb-3">Main Campus Hall Booking Requests</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-uppercase">
                                <tr>
                                    <th>Requester</th>
                                    <th>Event & Purpose</th>
                                    <th>Requested Date & Time</th>
                                    <th>Participants</th>
                                    <th>Contact</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                <?php foreach ($hallRequestsList as $hr): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($hr['full_name']); ?></div>
                                            <div class="text-muted"><?= htmlspecialchars($hr['organization_name'] ?: 'Individual'); ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-primary"><?= htmlspecialchars($hr['event_name']); ?></div>
                                            <div class="text-muted"><?= htmlspecialchars($hr['event_purpose']); ?></div>
                                        </td>
                                        <td>
                                            <div><?= date('M d, Y', strtotime($hr['requested_date'])); ?></div>
                                            <div class="text-muted"><?= date('h:i A', strtotime($hr['start_time'])) . ' - ' . date('h:i A', strtotime($hr['end_time'])); ?></div>
                                        </td>
                                        <td><?= (int)$hr['expected_participants']; ?></td>
                                        <td>
                                            <div><?= htmlspecialchars($hr['email']); ?></div>
                                            <div class="text-muted"><?= htmlspecialchars($hr['contact_number']); ?></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================
     MODAL 1: CREATE NEW USER (ALL 4 ROLES)
     ========================================================= -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill text-primary me-2"></i>Create New User Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create_user">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Account Role *</label>
                            <select name="role" id="create_user_role" class="form-select bg-light border-0">
                                <option value="Student">Student</option>
                                <option value="Non-Student">Non-Student</option>
                                <option value="Hall Manager">Hall Manager</option>
                                <option value="Admin">System Administrator</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Account Status *</label>
                            <select name="account_status" class="form-select bg-light border-0">
                                <option value="Active">Active</option>
                                <option value="Pending">Pending</option>
                                <option value="Suspended">Suspended</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Full Name *</label>
                            <input type="text" name="full_name" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email Address *</label>
                            <input type="email" name="email" class="form-control bg-light border-0" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Contact Number</label>
                            <input type="text" name="contact_number" class="form-control bg-light border-0" placeholder="0771234567">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Password *</label>
                            <input type="password" name="password" class="form-control bg-light border-0" placeholder="Min. 6 characters" required>
                        </div>

                        <!-- Student Specific -->
                        <div class="col-md-6 create-student-field">
                            <label class="form-label small fw-semibold">Student Reg No *</label>
                            <input type="text" name="student_reg_no" class="form-control bg-light border-0" placeholder="ITBSC/2025/EA/WD/002">
                        </div>
                        <div class="col-md-6 create-student-field">
                            <label class="form-label small fw-semibold">Faculty *</label>
                            <select name="faculty" class="form-select bg-light border-0">
                                <option value="Faculty of Computing & IT">Faculty of Computing & IT</option>
                                <option value="Faculty of Buddhist Studies">Faculty of Buddhist Studies</option>
                                <option value="Faculty of Humanities & Social Sciences">Faculty of Humanities & Social Sciences</option>
                                <option value="Faculty of Management Studies">Faculty of Management Studies</option>
                            </select>
                        </div>

                        <!-- Non-Student / Hall Manager / Admin Specific -->
                        <div class="col-md-6 create-nic-field d-none">
                            <label class="form-label small fw-semibold">NIC Number *</label>
                            <input type="text" name="nic_number" class="form-control bg-light border-0" placeholder="200012345678 or 981234567V">
                        </div>
                        <div class="col-md-6 create-nic-field d-none">
                            <label class="form-label small fw-semibold">Address</label>
                            <input type="text" name="address" class="form-control bg-light border-0" placeholder="Residential address">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom rounded-pill px-4">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL 2: EDIT USER (ALL 4 ROLES)
     ========================================================= -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit User Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="target_user_id" id="edit_user_id">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Account Role *</label>
                            <select name="role" id="edit_user_role" class="form-select bg-light border-0">
                                <option value="Student">Student</option>
                                <option value="Non-Student">Non-Student</option>
                                <option value="Hall Manager">Hall Manager</option>
                                <option value="Admin">System Administrator</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Account Status *</label>
                            <select name="account_status" id="edit_user_status" class="form-select bg-light border-0">
                                <option value="Active">Active</option>
                                <option value="Pending">Pending</option>
                                <option value="Suspended">Suspended</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Full Name *</label>
                            <input type="text" name="full_name" id="edit_user_name" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email Address *</label>
                            <input type="email" name="email" id="edit_user_email" class="form-control bg-light border-0" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Contact Number</label>
                            <input type="text" name="contact_number" id="edit_user_contact" class="form-control bg-light border-0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">New Password (Optional)</label>
                            <input type="password" name="password" id="edit_user_password" class="form-control bg-light border-0" placeholder="Leave blank to keep current">
                        </div>

                        <!-- Student Specific -->
                        <div class="col-md-6 edit-student-field">
                            <label class="form-label small fw-semibold">Student Reg No *</label>
                            <input type="text" name="student_reg_no" id="edit_user_reg_no" class="form-control bg-light border-0">
                        </div>
                        <div class="col-md-6 edit-student-field">
                            <label class="form-label small fw-semibold">Faculty *</label>
                            <select name="faculty" id="edit_user_faculty" class="form-select bg-light border-0">
                                <option value="Faculty of Computing & IT">Faculty of Computing & IT</option>
                                <option value="Faculty of Buddhist Studies">Faculty of Buddhist Studies</option>
                                <option value="Faculty of Humanities & Social Sciences">Faculty of Humanities & Social Sciences</option>
                                <option value="Faculty of Management Studies">Faculty of Management Studies</option>
                            </select>
                        </div>

                        <!-- Non-Student / Hall Manager / Admin Specific -->
                        <div class="col-md-6 edit-nic-field d-none">
                            <label class="form-label small fw-semibold">NIC Number *</label>
                            <input type="text" name="nic_number" id="edit_user_nic" class="form-control bg-light border-0">
                        </div>
                        <div class="col-md-6 edit-nic-field d-none">
                            <label class="form-label small fw-semibold">Address</label>
                            <input type="text" name="address" id="edit_user_address" class="form-control bg-light border-0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom rounded-pill px-4">Save User Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL 3: CREATE NEW EVENT
     ========================================================= -->
<div class="modal fade" id="createEventModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Create New Campus Event</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="create_event">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Event Name *</label>
                            <input type="text" name="event_name" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Access Type *</label>
                            <select name="event_type" class="form-select bg-light border-0">
                                <option value="Open to All">Open to All</option>
                                <option value="Students Only">Students Only</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Description *</label>
                            <textarea name="event_description" rows="2" class="form-control bg-light border-0" required></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Event Date *</label>
                            <input type="date" name="event_date" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Start Time *</label>
                            <input type="time" name="start_time" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">End Time *</label>
                            <input type="time" name="end_time" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Location / Hall *</label>
                            <input type="text" name="location" value="Main Auditorium" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Assign Hall Manager</label>
                            <select name="assigned_hall_manager_id" class="form-select bg-light border-0">
                                <option value="">-- Select Hall Manager --</option>
                                <?php foreach ($hallManagers as $hm): ?>
                                    <option value="<?= $hm['hall_manager_id']; ?>"><?= htmlspecialchars($hm['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ticket Price (LKR) *</label>
                            <input type="number" name="ticket_price" step="0.01" min="0" value="0" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Seat Capacity *</label>
                            <input type="number" name="seat_capacity" min="10" max="200" value="30" class="form-control bg-light border-0" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold d-block">Event Banner Image</label>
                            <div class="btn-group btn-group-sm mb-2" role="group">
                                <input type="radio" class="btn-check img-source-toggle" data-prefix="create" name="create_img_mode" id="createModeUpload" value="upload" checked>
                                <label class="btn btn-outline-primary" for="createModeUpload">Upload Image File</label>

                                <input type="radio" class="btn-check img-source-toggle" data-prefix="create" name="create_img_mode" id="createModeUrl" value="url">
                                <label class="btn btn-outline-primary" for="createModeUrl">Online Image URL</label>
                            </div>

                            <div id="createFileBox">
                                <input type="file" name="event_image_file" accept="image/*" class="form-control bg-light border-0">
                            </div>
                            <div id="createUrlBox" class="d-none">
                                <input type="url" name="event_image_url" placeholder="https://example.com/banner.jpg" class="form-control bg-light border-0">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom rounded-pill px-4">Publish Event</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL 4: EDIT EVENT
     ========================================================= -->
<div class="modal fade" id="editEventModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Event Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_event">
                <input type="hidden" name="event_id" id="edit_event_id">
                <input type="hidden" name="current_image" id="edit_current_image">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Event Name *</label>
                            <input type="text" name="event_name" id="edit_event_name" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Status *</label>
                            <select name="status" id="edit_status" class="form-select bg-light border-0">
                                <option value="Available">Available</option>
                                <option value="Sold Out">Sold Out</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Description *</label>
                            <textarea name="event_description" id="edit_event_description" rows="2" class="form-control bg-light border-0" required></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Event Date *</label>
                            <input type="date" name="event_date" id="edit_event_date" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Start Time *</label>
                            <input type="time" name="start_time" id="edit_start_time" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">End Time *</label>
                            <input type="time" name="end_time" id="edit_end_time" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Location *</label>
                            <input type="text" name="location" id="edit_location" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Access Type *</label>
                            <select name="event_type" id="edit_event_type" class="form-select bg-light border-0">
                                <option value="Open to All">Open to All</option>
                                <option value="Students Only">Students Only</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Ticket Price (LKR) *</label>
                            <input type="number" name="ticket_price" id="edit_ticket_price" step="0.01" min="0" class="form-control bg-light border-0" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Assigned Hall Manager</label>
                            <select name="assigned_hall_manager_id" id="edit_hall_manager" class="form-select bg-light border-0">
                                <option value="">-- Unassigned --</option>
                                <?php foreach ($hallManagers as $hm): ?>
                                    <option value="<?= $hm['hall_manager_id']; ?>"><?= htmlspecialchars($hm['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold d-block">Replace Banner Image (Optional)</label>
                            <div class="btn-group btn-group-sm mb-2" role="group">
                                <input type="radio" class="btn-check img-source-toggle" data-prefix="edit" name="edit_img_mode" id="editModeUpload" value="upload" checked>
                                <label class="btn btn-outline-primary" for="editModeUpload">Upload New File</label>

                                <input type="radio" class="btn-check img-source-toggle" data-prefix="edit" name="edit_img_mode" id="editModeUrl" value="url">
                                <label class="btn btn-outline-primary" for="editModeUrl">New Image URL</label>
                            </div>
                            <div id="editFileBox">
                                <input type="file" name="edit_image_file" accept="image/*" class="form-control bg-light border-0">
                            </div>
                            <div id="editUrlBox" class="d-none">
                                <input type="url" name="edit_image_url" placeholder="https://example.com/new-banner.jpg" class="form-control bg-light border-0">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom rounded-pill px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="assets/js/admin.js"></script>
<?php include 'includes/footer.php'; ?>