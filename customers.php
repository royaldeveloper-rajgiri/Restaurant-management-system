<?php
$page_title = 'Customers';
require_once 'header.php';

$msg = $_GET['msg'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_customer'])) {
        $name = sanitize($conn, $_POST['name'] ?? '');
        $mobile = sanitize($conn, $_POST['mobile'] ?? '');
        $email = sanitize($conn, $_POST['email'] ?? '');
        $address = sanitize($conn, $_POST['address'] ?? '');
        if (!empty($name)) {
            $stmt = $conn->prepare("INSERT INTO customers (name, mobile, email, address) VALUES (?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssss", $name, $mobile, $email, $address);
                $stmt->execute();
                $new_id = $stmt->insert_id;
                log_activity($conn, $admin_id, 'Add Customer', 'customer', $new_id, "Added customer: $name");
            }
        }
        header("Location: customers.php?msg=added");
        exit;
    }
    if (isset($_POST['edit_customer'])) {
        $id = intval($_POST['customer_id'] ?? 0);
        $name = sanitize($conn, $_POST['name'] ?? '');
        $mobile = sanitize($conn, $_POST['mobile'] ?? '');
        $email = sanitize($conn, $_POST['email'] ?? '');
        $address = sanitize($conn, $_POST['address'] ?? '');
        if ($id > 0 && !empty($name)) {
            $stmt = $conn->prepare("UPDATE customers SET name=?, mobile=?, email=?, address=? WHERE id=?");
            if ($stmt) {
                $stmt->bind_param("ssssi", $name, $mobile, $email, $address, $id);
                $stmt->execute();
                log_activity($conn, $admin_id, 'Update Customer', 'customer', $id, "Updated customer: $name");
            }
        }
        header("Location: customers.php?msg=updated");
        exit;
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM customers WHERE id=$id");
    log_activity($conn, $admin_id, 'Delete Customer', 'customer', $id, 'Customer deleted');
    header("Location: customers.php?msg=deleted");
    exit;
}

$search = $_GET['search'] ?? '';
$sql = "SELECT c.*, COUNT(o.id) as order_count, COALESCE(SUM(o.grand_total),0) as total_spent 
        FROM customers c 
        LEFT JOIN orders o ON c.id = o.customer_id 
        WHERE 1=1";
if ($search) $sql .= " AND (c.name LIKE '%" . sanitize($conn, $search) . "%' OR c.mobile LIKE '%" . sanitize($conn, $search) . "%' OR c.email LIKE '%" . sanitize($conn, $search) . "%')";
$sql .= " GROUP BY c.id ORDER BY c.name";
$customers = $conn->query($sql);
if (!$customers) $customers = [];
?>

<?php if ($msg): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php $msgs = ['added' => 'Customer added!', 'updated' => 'Customer updated!', 'deleted' => 'Customer deleted!']; echo $msgs[$msg] ?? 'Done!'; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card fade-in-up">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0"><i class="fas fa-users text-primary me-2"></i>Customers</h5>
        <div class="d-flex gap-2">
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="form-control form-control-sm table-search" placeholder="Search customers..." style="width:200px;" value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
                <i class="fas fa-plus me-1"></i>Add Customer
            </button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>ID</th><th>Name</th><th>Contact</th><th>Orders</th><th>Total Spent</th><th>Loyalty</th><th>Joined</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if ($customers && is_object($customers)): while($c = $customers->fetch_assoc()): ?>
                    <tr class="fade-in">
                        <td>#<?php echo $c['id']; ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-primary bg-gradient rounded-circle d-flex align-items-center justify-content-center me-2" style="width:36px;height:36px;color:#fff;font-size:0.8rem;font-weight:600;">
                                    <?php echo strtoupper(substr($c['name'], 0, 1)); ?>
                                </div>
                                <strong><?php echo htmlspecialchars($c['name']); ?></strong>
                            </div>
                        </td>
                        <td>
                            <small><i class="fas fa-phone me-1 text-muted"></i><?php echo $c['mobile']; ?></small>
                            <?php if($c['email']): ?>
                            <br><small><i class="fas fa-envelope me-1 text-muted"></i><?php echo $c['email']; ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-soft-primary"><?php echo $c['order_count']; ?></span></td>
                        <td><strong><?php echo format_currency($c['total_spent']); ?></strong></td>
                        <td><span class="badge badge-soft-warning"><i class="fas fa-star me-1"></i><?php echo $c['loyalty_points']; ?></span></td>
                        <td class="text-muted small"><?php echo format_datetime($c['created_at'], 'M d, Y'); ?></td>
                        <td>
                            <button class="btn btn-sm btn-info text-white btn-icon" data-bs-toggle="modal" data-bs-target="#editCustomer<?php echo $c['id']; ?>"><i class="fas fa-edit"></i></button>
                            <a href="customers.php?delete=<?php echo $c['id']; ?>" class="btn btn-sm btn-danger btn-icon btn-delete"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                    <?php if(!$customers || (is_object($customers) && $customers->num_rows == 0)): ?>
                    <tr><td colspan="8" class="text-center py-5">
                        <div class="empty-state">
                            <div class="empty-state-icon"><i class="fas fa-users"></i></div>
                            <h5>No customers found</h5>
                            <p>Add your first customer to get started.</p>
                        </div>
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Customer Modal -->
<div class="modal fade" id="addCustomerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2 text-primary"></i>Add Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Full Name</label><input type="text" name="name" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Mobile</label><input type="text" name="mobile" class="form-control" placeholder="+1 (555) 000-0000"></div>
                    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" placeholder="customer@example.com"></div>
                    <div class="mb-3"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_customer" class="btn btn-primary">Add Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
if ($customers && is_object($customers)) {
    $customers->data_seek(0);
    while($c = $customers->fetch_assoc()): 
?>
<div class="modal fade" id="editCustomer<?php echo $c['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="customer_id" value="<?php echo $c['id']; ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2 text-primary"></i>Edit Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Full Name</label><input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($c['name']); ?>"></div>
                    <div class="mb-3"><label class="form-label">Mobile</label><input type="text" name="mobile" class="form-control" value="<?php echo $c['mobile']; ?>"></div>
                    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?php echo $c['email']; ?>"></div>
                    <div class="mb-3"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($c['address'] ?? ''); ?></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_customer" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endwhile; } ?>

<?php require_once 'footer.php'; ?>