<?php
$page_title = 'Table Management';
require_once 'header.php';

$msg = $_GET['msg'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_table'])) {
        $table_no = sanitize($conn, $_POST['table_no'] ?? '');
        $capacity = intval($_POST['capacity'] ?? 4);
        $location = sanitize($conn, $_POST['location'] ?? 'Main Hall');
        if (!empty($table_no)) {
            $stmt = $conn->prepare("INSERT INTO restaurant_tables (table_no, capacity, location) VALUES (?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("sis", $table_no, $capacity, $location);
                $stmt->execute();
                log_activity($conn, $admin_id, 'Add Table', 'table', $stmt->insert_id, "Added table $table_no");
            }
        }
        header("Location: tables.php?msg=added");
        exit;
    }
    if (isset($_POST['edit_table'])) {
        $id = intval($_POST['table_id'] ?? 0);
        $table_no = sanitize($conn, $_POST['table_no'] ?? '');
        $capacity = intval($_POST['capacity'] ?? 4);
        $location = sanitize($conn, $_POST['location'] ?? 'Main Hall');
        $status = $_POST['status'] ?? 'Available';
        if ($id > 0 && !empty($table_no)) {
            $stmt = $conn->prepare("UPDATE restaurant_tables SET table_no=?, capacity=?, location=?, status=? WHERE id=?");
            if ($stmt) {
                $stmt->bind_param("sissi", $table_no, $capacity, $location, $status, $id);
                $stmt->execute();
                log_activity($conn, $admin_id, 'Update Table', 'table', $id, "Updated table $table_no");
            }
        }
        header("Location: tables.php?msg=updated");
        exit;
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM restaurant_tables WHERE id=$id");
    log_activity($conn, $admin_id, 'Delete Table', 'table', $id, 'Table deleted');
    header("Location: tables.php?msg=deleted");
    exit;
}

if (isset($_GET['set_status'])) {
    $id = intval($_GET['id'] ?? 0);
    $status = $_GET['set_status'] ?? '';
    if ($id > 0 && !empty($status)) {
        $conn->query("UPDATE restaurant_tables SET status='$status' WHERE id=$id");
        log_activity($conn, $admin_id, 'Update Table Status', 'table', $id, "Status changed to $status");
    }
    header("Location: tables.php?msg=status_updated");
    exit;
}

$tables = $conn->query("SELECT * FROM restaurant_tables ORDER BY CAST(table_no AS UNSIGNED), table_no");
if (!$tables) $tables = [];

$status_counts = [];
foreach (['Available','Occupied','Reserved','Cleaning','Maintenance'] as $s) {
    $r = $conn->query("SELECT COUNT(*) as count FROM restaurant_tables WHERE status='$s'");
    $status_counts[$s] = ($r && $row = $r->fetch_assoc()) ? $row['count'] : 0;
}
?>

<?php if ($msg): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php $msgs = ['added' => 'Table added!', 'updated' => 'Table updated!', 'deleted' => 'Table deleted!', 'status_updated' => 'Status updated!']; echo $msgs[$msg] ?? 'Done!'; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3 mb-4 stagger-children">
    <?php foreach($status_counts as $status => $count): ?>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card text-center">
            <div class="card-body py-3">
                <h3 class="mb-1 fw-bold"><?php echo $count; ?></h3>
                <span class="badge <?php echo get_status_badge_class($status); ?>"><?php echo $status; ?></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card fade-in-up">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-chair text-primary me-2"></i>Tables</h5>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addTableModal">
            <i class="fas fa-plus me-1"></i>Add Table
        </button>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <?php if ($tables && is_object($tables)): while($table = $tables->fetch_assoc()): 
                $status_class = [
                    'Available' => 'available',
                    'Occupied' => 'occupied',
                    'Reserved' => 'reserved',
                    'Cleaning' => 'cleaning',
                    'Maintenance' => 'maintenance'
                ][$table['status']] ?? 'available';

                $current_order = null;
                if ($table['status'] == 'Occupied') {
                    $order_result = $conn->query("SELECT id FROM orders WHERE table_id = " . intval($table['id']) . " AND status IN ('Pending','Preparing','Ready','Served') ORDER BY id DESC LIMIT 1");
                    if ($order_result && $order_result->num_rows > 0) {
                        $current_order = $order_result->fetch_assoc();
                    }
                }
            ?>
            <div class="col-md-3 col-sm-4 col-6">
                <div class="table-status <?php echo $status_class; ?> w-100 mb-2" style="height:110px;"
                     <?php if($current_order): ?>onclick="location.href='billing.php?order_id=<?php echo $current_order['id']; ?>'" style="cursor:pointer;"<?php endif; ?>>
                    <i class="fas fa-utensils mb-2"></i>
                    <span><?php echo $table['table_no']; ?></span>
                    <small><?php echo $table['capacity']; ?> seats · <?php echo $table['location']; ?></small>
                </div>
                <div class="d-flex gap-1 justify-content-center">
                    <?php if($table['status'] == 'Occupied'): ?>
                    <a href="tables.php?set_status=Available&id=<?php echo $table['id']; ?>" class="btn btn-sm btn-success btn-icon custom-tooltip" data-tooltip="Free Table"><i class="fas fa-check"></i></a>
                    <?php else: ?>
                    <a href="tables.php?set_status=Occupied&id=<?php echo $table['id']; ?>" class="btn btn-sm btn-danger btn-icon custom-tooltip" data-tooltip="Occupy"><i class="fas fa-user"></i></a>
                    <?php endif; ?>
                    <a href="tables.php?set_status=Reserved&id=<?php echo $table['id']; ?>" class="btn btn-sm btn-warning btn-icon custom-tooltip" data-tooltip="Reserve"><i class="fas fa-bookmark"></i></a>
                    <a href="tables.php?set_status=Cleaning&id=<?php echo $table['id']; ?>" class="btn btn-sm btn-info btn-icon custom-tooltip" data-tooltip="Cleaning"><i class="fas fa-broom"></i></a>
                    <button class="btn btn-sm btn-secondary btn-icon custom-tooltip" data-tooltip="Edit" data-bs-toggle="modal" data-bs-target="#editTable<?php echo $table['id']; ?>"><i class="fas fa-edit"></i></button>
                </div>
            </div>
            <?php endwhile; endif; ?>
            <?php if(!$tables || (is_object($tables) && $tables->num_rows == 0)): ?>
            <div class="col-12 text-center py-5">
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fas fa-chair"></i></div>
                    <h5>No tables found</h5>
                    <p>Add your first table to get started.</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Table Modal -->
<div class="modal fade" id="addTableModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2 text-primary"></i>Add Table</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Table Number</label><input type="text" name="table_no" class="form-control" required placeholder="e.g., T09"></div>
                    <div class="mb-3"><label class="form-label">Capacity</label><input type="number" name="capacity" class="form-control" required value="4" min="1"></div>
                    <div class="mb-3"><label class="form-label">Location</label>
                        <select name="location" class="form-select">
                            <option value="Main Hall">Main Hall</option>
                            <option value="Window">Window</option>
                            <option value="Bar Area">Bar Area</option>
                            <option value="Garden">Garden</option>
                            <option value="Private Room">Private Room</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_table" class="btn btn-primary">Add Table</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
if ($tables && is_object($tables)) {
    $tables->data_seek(0);
    while($table = $tables->fetch_assoc()): 
?>
<div class="modal fade" id="editTable<?php echo $table['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="table_id" value="<?php echo $table['id']; ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2 text-primary"></i>Edit Table <?php echo $table['table_no']; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Table Number</label><input type="text" name="table_no" class="form-control" required value="<?php echo $table['table_no']; ?>"></div>
                    <div class="mb-3"><label class="form-label">Capacity</label><input type="number" name="capacity" class="form-control" required value="<?php echo $table['capacity']; ?>" min="1"></div>
                    <div class="mb-3"><label class="form-label">Location</label>
                        <select name="location" class="form-select">
                            <option value="Main Hall" <?php echo $table['location'] == 'Main Hall' ? 'selected' : ''; ?>>Main Hall</option>
                            <option value="Window" <?php echo $table['location'] == 'Window' ? 'selected' : ''; ?>>Window</option>
                            <option value="Bar Area" <?php echo $table['location'] == 'Bar Area' ? 'selected' : ''; ?>>Bar Area</option>
                            <option value="Garden" <?php echo $table['location'] == 'Garden' ? 'selected' : ''; ?>>Garden</option>
                            <option value="Private Room" <?php echo $table['location'] == 'Private Room' ? 'selected' : ''; ?>>Private Room</option>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Available" <?php echo $table['status'] == 'Available' ? 'selected' : ''; ?>>Available</option>
                            <option value="Occupied" <?php echo $table['status'] == 'Occupied' ? 'selected' : ''; ?>>Occupied</option>
                            <option value="Reserved" <?php echo $table['status'] == 'Reserved' ? 'selected' : ''; ?>>Reserved</option>
                            <option value="Cleaning" <?php echo $table['status'] == 'Cleaning' ? 'selected' : ''; ?>>Cleaning</option>
                            <option value="Maintenance" <?php echo $table['status'] == 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="tables.php?delete=<?php echo $table['id']; ?>" class="btn btn-danger btn-delete">Delete</a>
                    <button type="submit" name="edit_table" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endwhile; } ?>

<?php require_once 'footer.php'; ?>