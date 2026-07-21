<?php
session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

require_once 'db.php';

$error = '';
$success = '';
$active_tab = $_GET['tab'] ?? 'login';

// ==================== LOGIN ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password, role, status FROM admins WHERE email = ?");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $stmt->bind_result($db_id, $db_name, $db_email, $db_password, $db_role, $db_status);
                $stmt->fetch();

                if ($db_status != 'Active') {
                    $error = 'Your account is inactive or suspended. Please contact the administrator.';
                } elseif (password_verify($password, $db_password)) {
                    $_SESSION['admin_id'] = $db_id;
                    $_SESSION['admin_name'] = $db_name;
                    $_SESSION['admin_email'] = $db_email;
                    $_SESSION['admin_role'] = $db_role;

                    $conn->query("UPDATE admins SET last_login = NOW() WHERE id = $db_id");
                    log_activity($conn, $db_id, 'Login', 'admin', $db_id, 'User logged in successfully');

                    if ($remember) {
                        setcookie('remember_email', $email, time() + 30 * 24 * 60 * 60, '/');
                    }

                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error = 'Invalid password. Please try again.';
                }
            } else {
                $error = 'No account found with this email address.';
            }
            $stmt->close();
        } else {
            $error = 'Database error. Please try again later.';
        }
    }
}

// ==================== REGISTER ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $name = trim($_POST['reg_name'] ?? '');
    $email = trim($_POST['reg_email'] ?? '');
    $phone = trim($_POST['reg_phone'] ?? '');
    $password = $_POST['reg_password'] ?? '';
    $confirm_password = $_POST['reg_confirm_password'] ?? '';

    $errors = [];
    if (empty($name)) $errors[] = 'Name is required.';
    if (empty($email)) $errors[] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (empty($password)) $errors[] = 'Password is required.';
    elseif (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters long.';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $check = $conn->prepare("SELECT id FROM admins WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $errors[] = 'An account with this email already exists.';
        }
        $check->close();
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO admins (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, 'Admin', 'Active')");
        if ($stmt) {
            $stmt->bind_param("ssss", $name, $email, $phone, $hashed_password);
            if ($stmt->execute()) {
                $new_id = $stmt->insert_id;
                log_activity($conn, $new_id, 'Register', 'admin', $new_id, 'New account registered');
                $success = 'Account created successfully! Please log in.';
                $active_tab = 'login';
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
            $stmt->close();
        }
    }

    if (!empty($errors)) {
        $error = implode(' ', $errors);
        $active_tab = 'register';
    }
}

$remembered_email = $_COOKIE['remember_email'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - RestoManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <i class="fas fa-utensils"></i>
            <h3>RestoManager</h3>
            <p class="text-muted mb-0">Restaurant Management System</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="login-tabs">
            <button class="login-tab <?php echo $active_tab == 'login' ? 'active' : ''; ?>" onclick="switchTab('login')">
                <i class="fas fa-sign-in-alt me-1"></i> Sign In
            </button>
            <button class="login-tab <?php echo $active_tab == 'register' ? 'active' : ''; ?>" onclick="switchTab('register')">
                <i class="fas fa-user-plus me-1"></i> Register
            </button>
        </div>

        <div id="loginForm" style="<?php echo $active_tab == 'register' ? 'display:none;' : ''; ?>">
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <div class="input-group-custom">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" name="email" class="form-control" placeholder="admin@restaurant.com" required 
                               value="<?php echo htmlspecialchars($remembered_email); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-group-custom">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                        <i class="fas fa-eye password-toggle"></i>
                    </div>
                </div>
                <div class="form-group d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember" <?php echo $remembered_email ? 'checked' : ''; ?>>
                        <label class="form-check-label text-muted" for="remember" style="font-size:0.85rem;">Remember me</label>
                    </div>
                    <a href="#" class="text-decoration-none text-primary" style="font-size:0.85rem;" onclick="forgotPassword(); return false;">Forgot password?</a>
                </div>
                <button type="submit" name="login" class="btn-login">
                    <i class="fas fa-sign-in-alt me-2"></i>Sign In
                </button>
            </form>

            <div class="divider">
                <span>or continue with</span>
            </div>

            <div class="social-login">
                <button type="button" class="social-btn" onclick="socialLogin('google')">
                    <i class="fab fa-google text-danger"></i> Google
                </button>
                <button type="button" class="social-btn" onclick="socialLogin('github')">
                    <i class="fab fa-github text-dark"></i> GitHub
                </button>
            </div>
        </div>

        <div id="registerForm" style="<?php echo $active_tab == 'login' ? 'display:none;' : ''; ?>">
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <div class="input-group-custom">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" name="reg_name" class="form-control" placeholder="John Doe" required
                               value="<?php echo htmlspecialchars($_POST['reg_name'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <div class="input-group-custom">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" name="reg_email" class="form-control" placeholder="john@example.com" required
                               value="<?php echo htmlspecialchars($_POST['reg_email'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <div class="input-group-custom">
                        <i class="fas fa-phone input-icon"></i>
                        <input type="tel" name="reg_phone" class="form-control" placeholder="+1 (555) 000-0000"
                               value="<?php echo htmlspecialchars($_POST['reg_phone'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-group-custom">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="reg_password" class="form-control" placeholder="Min. 6 characters" required minlength="6">
                        <i class="fas fa-eye password-toggle"></i>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm Password</label>
                    <div class="input-group-custom">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="reg_confirm_password" class="form-control" placeholder="Confirm your password" required minlength="6">
                    </div>
                </div>
                <div class="form-group mb-4">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                        <label class="form-check-label text-muted" for="terms" style="font-size:0.8rem;">
                            I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                        </label>
                    </div>
                </div>
                <button type="submit" name="register" class="btn-login">
                    <i class="fas fa-user-plus me-2"></i>Create Account
                </button>
            </form>
        </div>

        <div class="login-footer">
            <p class="text-muted small mb-0">
                <i class="fas fa-shield-alt me-1"></i> Secure & encrypted connection
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    function switchTab(tab) {
        document.querySelectorAll('.login-tab').forEach(t => t.classList.remove('active'));
        event.target.closest('.login-tab').classList.add('active');

        if (tab === 'login') {
            document.getElementById('loginForm').style.display = 'block';
            document.getElementById('registerForm').style.display = 'none';
        } else {
            document.getElementById('loginForm').style.display = 'none';
            document.getElementById('registerForm').style.display = 'block';
        }
    }

    function forgotPassword() {
        Swal.fire({
            title: 'Reset Password',
            text: 'Please contact your system administrator to reset your password.',
            icon: 'info',
            confirmButtonColor: '#4e73df',
            confirmButtonText: 'Got it'
        });
    }

    function socialLogin(provider) {
        Swal.fire({
            title: 'Coming Soon',
            text: provider + ' login will be available in the next update!',
            icon: 'info',
            confirmButtonColor: '#4e73df'
        });
    }

    document.querySelectorAll('.password-toggle').forEach(toggle => {
        toggle.addEventListener('click', function() {
            const input = this.closest('.input-group-custom').querySelector('input');
            if (input.type === 'password') {
                input.type = 'text';
                this.classList.remove('fa-eye');
                this.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                this.classList.remove('fa-eye-slash');
                this.classList.add('fa-eye');
            }
        });
    });
    </script>
</body>
</html>