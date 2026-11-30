<?php
session_start();
require_once 'config/db.php';

// දැනටමත් login වෙලා නම් dashboard එකට යවන්න
if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    $redirects = [
        'Admin'        => 'admin_dashboard.php',
        'Student'      => 'student_dashboard.php',
        'Non-Student'  => 'non_student_dashboard.php',
        'Hall Manager' => 'hall_manager_dashboard.php'
    ];
    header("Location: " . ($redirects[$_SESSION['role']] ?? 'index.php'));
    exit;
}

$errors = [];
$success = '';
$selectedRole = $_POST['role'] ?? 'Student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role             = ($selectedRole === 'Non-Student') ? 'Non-Student' : 'Student';
    $full_name        = trim($_POST['full_name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $contact_number   = trim($_POST['contact_number'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Student fields
    $student_reg_no   = strtoupper(trim($_POST['student_reg_no'] ?? ''));
    $faculty          = trim($_POST['faculty'] ?? '');

    // Non-Student fields
    $nic_number       = strtoupper(trim($_POST['nic_number'] ?? ''));
    $address          = trim($_POST['address'] ?? '');

    // 1. Common Validation
    if ($full_name === '' || $email === '' || $contact_number === '' || $password === '') {
        $errors[] = "Please fill in all required fields.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // 2. Role-Specific Validation
    if ($role === 'Student') {
        if ($student_reg_no === '' || $faculty === '') {
            $errors[] = "Student Registration Number and Faculty are required.";
        }
    } else {
        if ($nic_number === '') {
            $errors[] = "NIC Number is required for Non-Students.";
        } elseif (!preg_match('/^([0-9]{9}[VX]|[0-9]{12})$/', $nic_number)) {
            $errors[] = "Invalid NIC format. Use 9 digits + V/X (e.g., 981234567V) or 12 digits.";
        }
    }

    // 3. Duplicate Checks
    if (empty($errors)) {
        $stmtEmail = $pdo->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
        $stmtEmail->execute([':email' => $email]);
        if ($stmtEmail->fetch()) {
            $errors[] = "An account with this email address already exists.";
        }

        if ($role === 'Student') {
            $stmtReg = $pdo->prepare("SELECT student_id FROM students WHERE student_reg_no = :reg LIMIT 1");
            $stmtReg->execute([':reg' => $student_reg_no]);
            if ($stmtReg->fetch()) {
                $errors[] = "This Student Registration Number is already registered.";
            }
        } else {
            $stmtNic = $pdo->prepare("SELECT non_student_id FROM non_students WHERE nic_number = :nic LIMIT 1");
            $stmtNic->execute([':nic' => $nic_number]);
            if ($stmtNic->fetch()) {
                $errors[] = "An account with this NIC number is already registered.";
            }
        }
    }

    // 4. Insert into Database (Transaction)
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Insert into main users table
            $stmtUser = $pdo->prepare("
                INSERT INTO users (email, password, role, account_status)
                VALUES (:email, :password, :role, 'Active')
            ");
            $stmtUser->execute([
                ':email'    => $email,
                ':password' => $hashedPassword,
                ':role'     => $role
            ]);

            $newUserId = $pdo->lastInsertId();

            // Insert into role-specific table
            if ($role === 'Student') {
                $stmtProfile = $pdo->prepare("
                    INSERT INTO students (user_id, student_reg_no, full_name, faculty, contact_number)
                    VALUES (:user_id, :reg_no, :full_name, :faculty, :contact)
                ");
                $stmtProfile->execute([
                    ':user_id'   => $newUserId,
                    ':reg_no'    => $student_reg_no,
                    ':full_name' => $full_name,
                    ':faculty'   => $faculty,
                    ':contact'   => $contact_number
                ]);
            } else {
                $stmtProfile = $pdo->prepare("
                    INSERT INTO non_students (user_id, full_name, nic_number, address, contact_number)
                    VALUES (:user_id, :full_name, :nic, :address, :contact)
                ");
                $stmtProfile->execute([
                    ':user_id'   => $newUserId,
                    ':full_name' => $full_name,
                    ':nic'       => $nic_number,
                    ':address'   => $address,
                    ':contact'   => $contact_number
                ]);
            }

            $pdo->commit();
            $success = "$role account created successfully! You can now sign in.";
            $_POST = [];
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Registration failed. Please try again later.";
        }
    }
}

include 'includes/navbar.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6" data-aos="zoom-in">
                <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="step-icon mx-auto mb-3"><i class="bi bi-person-plus-fill"></i></div>
                        <h3 class="fw-bold mb-1">Create an Account</h3>
                        <p class="text-muted small">Choose your account type to get started with Evently</p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger py-2 small rounded-3">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= htmlspecialchars($err); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if ($success !== ''): ?>
                        <div class="alert alert-success py-3 small rounded-3 text-center">
                            <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($success); ?>
                            <div class="mt-2">
                                <a href="login.php" class="btn btn-success btn-sm rounded-pill px-4">Go to Sign In</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="register.php" id="registerForm">
                        <!-- Role Switcher -->
                        <div class="btn-group w-100 mb-4" role="group">
                            <input type="radio" class="btn-check" name="role" id="roleStudent" value="Student" <?= ($selectedRole !== 'Non-Student') ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-primary py-2 fw-semibold" for="roleStudent">
                                <i class="bi bi-mortarboard me-1"></i> NIIBS Student
                            </label>

                            <input type="radio" class="btn-check" name="role" id="roleNonStudent" value="Non-Student" <?= ($selectedRole === 'Non-Student') ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-primary py-2 fw-semibold" for="roleNonStudent">
                                <i class="bi bi-person-badge me-1"></i> Non-Student
                            </label>
                        </div>

                        <div class="row g-3">
                            <!-- Common Fields -->
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control bg-light border-0 py-2"
                                       placeholder="e.g., Shehan Minura" value="<?= htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" id="emailInput" class="form-control bg-light border-0 py-2"
                                       placeholder="name@student.niibs.lk" value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Contact Number <span class="text-danger">*</span></label>
                                <input type="text" name="contact_number" class="form-control bg-light border-0 py-2"
                                       placeholder="0771234567" value="<?= htmlspecialchars($_POST['contact_number'] ?? ''); ?>" required>
                            </div>

                            <!-- Student Only Fields -->
                            <div class="col-md-6 student-field">
                                <label class="form-label fw-semibold small">Student Reg No <span class="text-danger">*</span></label>
                                <input type="text" name="student_reg_no" class="form-control bg-light border-0 py-2"
                                       placeholder="ITBSC/2025/EA/WD/002" value="<?= htmlspecialchars($_POST['student_reg_no'] ?? ''); ?>">
                            </div>

                            <div class="col-md-6 student-field">
                                <label class="form-label fw-semibold small">Faculty <span class="text-danger">*</span></label>
                                <select name="faculty" class="form-select bg-light border-0 py-2">
                                    <option value="">Select Faculty</option>
                                    <option value="Faculty of Computing & IT" <?= (($_POST['faculty'] ?? '') === 'Faculty of Computing & IT') ? 'selected' : ''; ?>>Faculty of Computing & IT</option>
                                    <option value="Faculty of Buddhist Studies" <?= (($_POST['faculty'] ?? '') === 'Faculty of Buddhist Studies') ? 'selected' : ''; ?>>Faculty of Buddhist Studies</option>
                                    <option value="Faculty of Humanities & Social Sciences" <?= (($_POST['faculty'] ?? '') === 'Faculty of Humanities & Social Sciences') ? 'selected' : ''; ?>>Faculty of Humanities & Social Sciences</option>
                                    <option value="Faculty of Management Studies" <?= (($_POST['faculty'] ?? '') === 'Faculty of Management Studies') ? 'selected' : ''; ?>>Faculty of Management Studies</option>
                                </select>
                            </div>

                            <!-- Non-Student Only Fields -->
                            <div class="col-12 non-student-field d-none">
                                <label class="form-label fw-semibold small">NIC Number <span class="text-danger">*</span></label>
                                <input type="text" name="nic_number" class="form-control bg-light border-0 py-2"
                                       placeholder="200012345678 or 981234567V" value="<?= htmlspecialchars($_POST['nic_number'] ?? ''); ?>">
                            </div>

                            <div class="col-12 non-student-field d-none">
                                <label class="form-label fw-semibold small">Address</label>
                                <textarea name="address" rows="2" class="form-control bg-light border-0 py-2"
                                          placeholder="Your residential address (optional)"><?= htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                            </div>

                            <!-- Password Fields -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control bg-light border-0 py-2"
                                       placeholder="Min. 6 characters" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" name="confirm_password" class="form-control bg-light border-0 py-2"
                                       placeholder="Re-enter password" required>
                            </div>
                        </div>

                        <div class="d-grid mt-4 mb-3">
                            <button type="submit" class="btn btn-primary-custom py-2 rounded-pill">
                                Create Account <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </div>

                        <div class="text-center small text-muted">
                            Already have an account? <a href="login.php" class="text-primary fw-semibold text-decoration-none">Sign In</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="assets/js/register.js"></script>
<?php include 'includes/footer.php'; ?>