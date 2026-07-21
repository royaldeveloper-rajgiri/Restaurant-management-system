<?php
$page_title = 'Staff Management';
require_once 'header.php';

$msg = $_GET['msg'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_staff'])) {
        $name = sanitize($conn, $_POST['name'] ?? '');
        $position = sanitize($conn, $_POST['position'] ?? '');
        $salary = floatval($_POST['salary'] ?? 0);
        $phone = sanitize($conn, $_POST['phone'] ?? '');
        $email = sanitize($conn, $_POST['email'] ?? '');
        $address = sanitize($conn, $_POST['address'] ?? '');
        $join_date = $_POST['join_date'] ?? date('Y-m-d');
        if (!empty($name) && !empty($position)) {
            $stmt = $conn->prepare("INSERT INTO staff (name, position, salary, phone, email, address, join_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) { $stmt->bind_param("ssdssss", $name, $position, $salary, $phone, $email, $address, $join_date); $stmt->execute(); }
        }
        header("Location: staff.php?msg=added"); exit;
    }
    if (isset($_POST['edit_staff'])) {
        $id = intval($_POST['staff_id'] ?? 0);
        $name = sanitize($conn, $_POST['name'] ?? '');
        $position = sanitize($conn, $_POST['position'] ?? '');
        $salary = floatval($_POST['salary'] ?? 0);
        $phone = sanitize($conn, $_POST['phone'] ?? '');
        $email = sanitize($conn, $_POST['email'] ?? '');
        $address = sanitize($conn, $_POST['address'] ?? '');
        $status = $_POST['status'] ?? 'Active';
        if ($id > 0 && !empty($name)) {
            $stmt = $conn->prepare("UPDATE staff SET name=?, position=?, salary=?, phone=?, email=?, address=?, status=? WHERE id=?");
            if ($stmt) { $stmt->bind_param("ssdssssi", $name, $position, $salary, $phone, $email, $address, $status, $id); $stmt->execute(); }
        }
        header("Location: staff.php?msg=updated"); exit;
    }
}

if (isset($_GET['delete'])) { $id = intval($_GET['delete']); $conn->query("DELETE FROM staff WHERE id=$id"); header("Location: staff.php?msg=deleted"); exit; }

$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM staff WHERE 1=1";
if ($search) $sql .= " AND name LIKE '%" . sanitize($conn, $search) . "%'";
$sql .= " ORDER BY name";
$staff = $conn->query($sql);
if (!$staff) $staff = [];

$total_salary = 0;
$active_count = 0;
try {
    $total_result = $conn->query("SELECT COALESCE(SUM(salary),0) as total FROM staff WHERE status='Active'");
    if ($total_result && $row = $total_result->fetch_assoc()) $total_salary = $row['total'];
    $active_result = $conn->query("SELECT COUNT(*) as count FROM staff WHERE status='Active'");
    if ($active_result && $row = $active_result->fetch_assoc()) $active_count = $row['count'];
} catch (Exception $e) {}
?>

<?php if ($msg): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php $msgs = ['added'=>'Staff added!', 'updated'=>'Staff updated!', 'deleted'=>'Staff deleted!']; echo $msgs[$msg] ?? 'Done!'; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4 mb-4 stagger-children">
    <div class="col-md-4">
        <div class="card stat-card primary">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div><h6 class="text-muted text-uppercase mb-1 small fw-bold">Total Staff</h6><h3 class="mb-0 fw-bold"><?php echo is_object($staff) ? $staff->num_rows : 0; ?></h3></div>
                <div class="stat-icon primary"><i class="fas fa-users"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card success">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div><h6 class="text-muted text-uppercase mb-1 small fw-bold">Active Staff</h6><h3 class="mb-0 fw-bold"><?php echo $active_count; ?></h3></div>
                <div class="stat-icon success"><i class="fas fa-user-check"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card warning">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div><h6 class="text-muted text-uppercase mb-1 small fw-bold">Monthly Payroll</h6><h3 class="mb-0 fw-bold"><?php echo format_currency($total_salary); ?></h3></div>
                <div class="stat-icon warning"><i class="fas fa-money-bill-wave"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="card fade-in-up">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0"><i class="fas fa-user-tie text-primary me-2"></i>Staff</h5>
        <div class="d-flex gap-2">
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="form-control form-control-sm table-search" placeholder="Search staff..." style="width:180px;">
            </div>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addStaffModal"><i class="fas fa-plus me-1"></i>Add Staff</button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Name</th><th>Position</th><th>Phone</th><th>Salary</th><th>Join Date</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if ($staff && is_object($staff)): while($s = $staff->fetch_assoc()): ?>
                    <tr class="fade-in">
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-success bg-gradient rounded-circle d-flex align-items-center justify-content-center me-2" style="width:36px;height:36px;color:#fff;font-size:0.8rem;font-weight:600;">
                                    <?php echo strtoupper(substr($s['name'], 0, 1)); ?>
                                </div>
                                <strong><?php echo htmlspecialchars($s['name']); ?></strong>
                            </div>
                        </td>
                        <td><span class="badge badge-soft-secondary"><?php echo $s['position']; ?></span></td>
                        <td><?php echo $s['phone']; ?></td>
                        <td><strong><?php echo format_currency($s['salary']); ?></strong></td>
                        <td><?php echo format_datetime($s['join_date'], 'M d, Y'); ?></td>
                        <td><span class="badge <?php echo get_status_badge_class($s['status']); ?>"><?php echo $s['status']; ?></span></td>
                        <td>
                            <button class="btn btn-sm btn-info text-white btn-icon" data-bs-toggle="modal" data-bs-target="#editStaff<?php echo $s['id']; ?>"><i class="fas fa-edit"></i></button>
                            <a href="staff.php?delete=<?php echo $s['id']; ?>" class="btn btn-sm btn-danger btn-icon btn-delete"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                    <?php if(!$staff || (is_object($staff) && $staff->num_rows == 0)): ?>
                    <tr><td colspan="7" class="text-center py-5">
                        <div class="empty-state">
                            <div class="empty-state-icon"><i class="fas fa-user-tie"></i></div>
                            <h5>No staff found</h5>
                            <p>Add your first staff member to get started.</p>
                        </div>
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Staff Modal -->
<div class="modal fade" id="addStaffModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2 text-primary"></i>Add Staff</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Position</label><input type="text" name="position" class="form-control" required placeholder="e.g., Chef"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Salary ($)</label><input type="number" step="0.01" name="salary" class="form-control" value="0"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control"></div>
                    </div>
                    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
                    <div class="mb-3"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"></textarea></div>
                    <div class="mb-3"><label class="form-label">Join Date</label><input type="date" name="join_date" class="form-control" value="<?php echo date('Y-m-d'); ?>"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_staff" class="btn btn-primary">Add Staff</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
if ($staff && is_object($staff)) {
    $staff->data_seek(0);
    while($s = $staff->fetch_assoc()): 
?>
<div class="modal fade" id="editStaff<?php echo $s['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="staff_id" value="<?php echo $s['id']; ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2 text-primary"></i>Edit Staff</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($s['name']); ?>"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Position</label><input type="text" name="position" class="form-control" required value="<?php echo $s['position']; ?>"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Salary ($)</label><input type="number" step="0.01" name="salary" class="form-control" value="<?php echo $s['salary']; ?>"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?php echo $s['phone']; ?>"></div>
                    </div>
                    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?php echo $s['email']; ?>"></div>
                    <div class="mb-3"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($s['address'] ?? ''); ?></textarea></div>
                    <div class="mb-3"><label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Active" <?php echo $s['status']=='Active'?'selected':''; ?>>Active</option>
                            <option value="Inactive" <?php echo $s['status']=='Inactive'?'selected':''; ?>>Inactive</option>
                            <option value="On Leave" <?php echo $s['status']=='On Leave'?'selected':''; ?>>On Leave</option>
                            <option value="Terminated" <?php echo $s['status']=='Terminated'?'selected':''; ?>>Terminated</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_staff" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endwhile; } ?>

<?php require_once 'footer.php'; ?>