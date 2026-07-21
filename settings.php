<?php
$page_title = 'Settings';
require_once 'header.php';

$msg = $_GET['msg'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = sanitize($conn, $_POST['name'] ?? '');
        $email = sanitize($conn, $_POST['email'] ?? '');
        $phone = sanitize($conn, $_POST['phone'] ?? '');
        if (!empty($name) && !empty($email)) {
            $stmt = $conn->prepare("UPDATE admins SET name=?, email=?, phone=? WHERE id=?");
            if ($stmt) { $stmt->bind_param("sssi", $name, $email, $phone, $admin_id); $stmt->execute(); $stmt->close(); }
            $_SESSION['admin_name'] = $name;
            $_SESSION['admin_email'] = $email;
            log_activity($conn, $admin_id, 'Update Profile', 'admin', $admin_id, 'Profile updated');
        }
        header("Location: settings.php?msg=profile_updated"); exit;
    }
    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $db_password = '';
        $result = $conn->query("SELECT password FROM admins WHERE id=$admin_id");
        if ($result) { $row = $result->fetch_row(); if ($row) $db_password = $row[0]; }

        if (password_verify($current, $db_password)) {
            if ($new == $confirm && strlen($new) >= 6) {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $conn->query("UPDATE admins SET password='$hash' WHERE id=$admin_id");
                log_activity($conn, $admin_id, 'Change Password', 'admin', $admin_id, 'Password changed');
                header("Location: settings.php?msg=password_changed"); exit;
            }
        }
        header("Location: settings.php?msg=password_error"); exit;
    }
}

$admin = ['name' => '', 'email' => '', 'phone' => '', 'role' => ''];
$admin_result = $conn->query("SELECT * FROM admins WHERE id=$admin_id");
if ($admin_result && $admin_result->num_rows > 0) { $admin = $admin_result->fetch_assoc(); }
?>

<?php if ($msg): ?>
<div class="alert alert-<?php echo $msg == 'password_error' ? 'danger' : 'success'; ?> alert-dismissible fade show" role="alert">
    <?php $msgs = ['profile_updated' => 'Profile updated!', 'password_changed' => 'Password changed!', 'password_error' => 'Password change failed!']; echo $msgs[$msg] ?? 'Done!'; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4 fade-in-up">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-user text-primary me-2"></i>Profile Settings</h5></div>
            <div class="card-body">
                <form method="POST">
                    <div class="text-center mb-4">
                        <div class="bg-primary bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center" style="width:80px;height:80px;color:#fff;font-size:1.5rem;font-weight:700;">
                            <?php echo strtoupper(substr($admin['name'], 0, 1)); ?>
                        </div>
                        <h5 class="mt-2 mb-0"><?php echo htmlspecialchars($admin['name']); ?></h5>
                        <small class="text-muted"><?php echo $admin['role']; ?></small>
                    </div>
                    <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($admin['name']); ?>" required></div>
                    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($admin['email']); ?>" required></div>
                    <div class="mb-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>"></div>
                    <div class="mb-3"><label class="form-label">Role</label><input type="text" class="form-control" value="<?php echo $admin['role']; ?>" disabled></div>
                    <button type="submit" name="update_profile" class="btn btn-primary"><i class="fas fa-save me-2"></i>Update Profile</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-lock text-primary me-2"></i>Change Password</h5></div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3"><label class="form-label">Current Password</label>
                        <div class="input-group-custom">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" name="current_password" class="form-control" required>
                            <i class="fas fa-eye password-toggle"></i>
                        </div>
                    </div>
                    <div class="mb-3"><label class="form-label">New Password</label>
                        <div class="input-group-custom">
                            <i class="fas fa-key input-icon"></i>
                            <input type="password" name="new_password" class="form-control" required minlength="6">
                        </div>
                    </div>
                    <div class="mb-3"><label class="form-label">Confirm Password</label>
                        <div class="input-group-custom">
                            <i class="fas fa-key input-icon"></i>
                            <input type="password" name="confirm_password" class="form-control" required minlength="6">
                        </div>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-primary"><i class="fas fa-key me-2"></i>Change Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>