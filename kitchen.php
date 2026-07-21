<?php
$page_title = 'Kitchen Panel';
require_once 'header.php';

if (isset($_GET['update_item'])) {
    $item_id = intval($_GET['update_item']);
    $status = $_GET['status'] ?? '';
    if ($item_id > 0 && !empty($status)) {
        $conn->query("UPDATE order_items SET status='$status' WHERE id=$item_id");

        $order_result = $conn->query("SELECT order_id FROM order_items WHERE id=$item_id");
        if ($order_result && $row = $order_result->fetch_assoc()) {
            $order_id = $row['order_id'];
            $pending = $conn->query("SELECT COUNT(*) as count FROM order_items WHERE order_id=$order_id AND status IN ('Pending','Preparing')");
            if ($pending && $p = $pending->fetch_assoc() && $p['count'] == 0) {
                $conn->query("UPDATE orders SET status='Ready' WHERE id=$order_id");
            }
        }
        log_activity($conn, $admin_id, 'Update Kitchen Item', 'order_item', $item_id, "Status changed to $status");
    }
    header("Location: kitchen.php?msg=updated");
    exit;
}

$msg = $_GET['msg'] ?? '';

$pending_items = null;
try {
    $pending_items = $conn->query("SELECT oi.*, o.id as order_id, o.table_id, o.order_type, o.notes, o.created_at, m.food_name, m.description, t.table_no, c.name as customer_name
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN menu m ON oi.menu_id = m.id
        LEFT JOIN restaurant_tables t ON o.table_id = t.id
        LEFT JOIN customers c ON o.customer_id = c.id
        WHERE oi.status IN ('Pending','Preparing') AND o.status != 'Cancelled'
        ORDER BY o.created_at ASC");
} catch (Exception $e) { $pending_items = null; }

$ready_items = null;
try {
    $ready_items = $conn->query("SELECT oi.*, o.id as order_id, o.table_id, o.order_type, o.notes, o.created_at, m.food_name, t.table_no, c.name as customer_name
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN menu m ON oi.menu_id = m.id
        LEFT JOIN restaurant_tables t ON o.table_id = t.id
        LEFT JOIN customers c ON o.customer_id = c.id
        WHERE oi.status = 'Ready' AND o.status != 'Cancelled'
        ORDER BY o.created_at ASC");
} catch (Exception $e) { $ready_items = null; }
?>

<?php if ($msg): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i>Status updated successfully!
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4 fade-in-up">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-fire me-2"></i>Pending / Preparing Orders</h5>
            </div>
            <div class="card-body">
                <?php if($pending_items && is_object($pending_items) && $pending_items->num_rows > 0): ?>
                <div class="row g-3">
                    <?php while($item = $pending_items->fetch_assoc()): 
                        $time_diff = strtotime('now') - strtotime($item['created_at']);
                        $minutes = floor($time_diff / 60);
                        $is_urgent = $minutes > 20;
                    ?>
                    <div class="col-md-6">
                        <div class="kitchen-card <?php echo $item['status'] == 'Pending' ? 'pending' : 'preparing'; ?> fade-in">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="mb-1 fw-bold">Order #<?php echo str_pad($item['order_id'], 4, '0', STR_PAD_LEFT); ?></h6>
                                    <small class="text-muted">
                                        <?php echo $item['table_no'] ? '<i class="fas fa-chair me-1"></i>Table ' . $item['table_no'] : $item['order_type']; ?> · 
                                        <?php echo $item['customer_name'] ?? 'Walk-in'; ?>
                                    </small>
                                </div>
                                <span class="badge <?php echo $is_urgent ? 'bg-danger' : 'bg-dark'; ?>">
                                    <i class="fas fa-clock me-1"></i><?php echo $minutes; ?>m
                                </span>
                            </div>
                            <h5 class="mb-2"><?php echo htmlspecialchars($item['food_name']); ?> <span class="badge bg-dark">x<?php echo $item['qty']; ?></span></h5>
                            <?php if($item['notes']): ?>
                            <p class="small mb-2 text-muted"><i class="fas fa-sticky-note me-1 text-warning"></i><?php echo htmlspecialchars($item['notes']); ?></p>
                            <?php endif; ?>
                            <div class="d-flex gap-2">
                                <?php if($item['status'] == 'Pending'): ?>
                                <a href="kitchen.php?update_item=<?php echo $item['id']; ?>&status=Preparing" class="btn btn-sm btn-info text-white">
                                    <i class="fas fa-play me-1"></i>Start Cooking
                                </a>
                                <?php else: ?>
                                <a href="kitchen.php?update_item=<?php echo $item['id']; ?>&status=Ready" class="btn btn-sm btn-success">
                                    <i class="fas fa-check me-1"></i>Mark Ready
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-5">
                    <div class="empty-state-icon mx-auto mb-3" style="width:80px;height:80px;"><i class="fas fa-utensils fa-2x"></i></div>
                    <h5 class="text-muted">No pending orders</h5>
                    <p class="text-muted">Kitchen is all caught up!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-check me-2"></i>Ready to Serve</h5>
            </div>
            <div class="card-body">
                <?php if($ready_items && is_object($ready_items) && $ready_items->num_rows > 0): ?>
                <div class="list-group list-group-flush">
                    <?php while($item = $ready_items->fetch_assoc()): ?>
                    <div class="list-group-item fade-in">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?php echo htmlspecialchars($item['food_name']); ?></strong>
                                <small class="d-block text-muted">Order #<?php echo str_pad($item['order_id'], 4, '0', STR_PAD_LEFT); ?> · <?php echo $item['table_no'] ? 'Table ' . $item['table_no'] : $item['order_type']; ?></small>
                            </div>
                            <span class="badge bg-success">x<?php echo $item['qty']; ?></span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <p class="text-muted mb-0"><i class="fas fa-check-circle me-1 text-success"></i>No items ready</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

