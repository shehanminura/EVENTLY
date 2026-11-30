<?php
session_start();
require_once 'config/db.php';

// දැනටමත් login වෙලා නම් අදාළ dashboard එකට යවන්න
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

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Please enter both email and password.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['account_status'] !== 'Active') {
                $error = "Your account is currently " . htmlspecialchars($user['account_status']) . ". Please contact Admin.";
            } else {
                // User ගේ Full Name එක අදාළ profile table එකෙන් ගන්න
                $profileTables = [
                    'Admin'        => 'admins',
                    'Student'      => 'students',
                    'Non-Student'  => 'non_students',
                    'Hall Manager' => 'hall_managers'
                ];
                $table = $profileTables[$user['role']];
                $pStmt = $pdo->prepare("SELECT full_name FROM $table WHERE user_id = :uid LIMIT 1");
                $pStmt->execute([':uid' => $user['user_id']]);
                $profile = $pStmt->fetch();

                // Session variables set කරන්න
                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['email']     = $user['email'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['full_name'] = $profile['full_name'] ?? $user['email'];

                // Login Success SweetAlert Popup
                $_SESSION['swal'] = [
                    'icon'  => 'success',
                    'title' => 'Welcome Back, ' . $_SESSION['full_name'] . '!',
                    'text'  => 'You have successfully signed in to Evently.'
                ];

                // Role එක අනුව Dashboard එකට Redirect කරන්න
                $redirects = [
                    'Admin'        => 'admin_dashboard.php',
                    'Student'      => 'student_dashboard.php',
                    'Non-Student'  => 'non_student_dashboard.php',
                    'Hall Manager' => 'hall_manager_dashboard.php'
                ];
                header("Location: " . ($redirects[$user['role']] ?? 'index.php'));
                exit;
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}

include 'includes/navbar.php';
?>

<section class="py-5" style="min-height: 75vh; display: flex; align-items: center;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5" data-aos="zoom-in">
                <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="step-icon mx-auto mb-3"><i class="bi bi-person-lock"></i></div>
                        <h3 class="fw-bold mb-1">Welcome Back</h3>
                        <p class="text-muted small">Sign in to access your Evently dashboard</p>
                    </div>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger py-2 small rounded-3">
                            <i class="bi bi-exclamation-circle me-1"></i> <?= htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="login.php">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Email Address</label>
                            <input type="email" name="email" class="form-control bg-light border-0 py-2" 
                                   placeholder="name@niibs.lk" value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Password</label>
                            <input type="password" name="password" class="form-control bg-light border-0 py-2" 
                                   placeholder="Enter your password" required>
                        </div>

                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary-custom py-2 rounded-pill">
                                Sign In <i class="bi bi-box-arrow-in-right ms-1"></i>
                            </button>
                        </div>

                        <div class="text-center small text-muted">
                            Don't have an account? <a href="register.php" class="text-primary fw-semibold text-decoration-none">Create Account</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>