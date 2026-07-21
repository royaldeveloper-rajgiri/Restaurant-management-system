<?php
$page_title = 'Orders';
require_once 'header.php';

$message = $_GET['msg'] ?? '';
$action = $_GET['action'] ?? 'list';

// ==================== CREATE ORDER ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_order'])) {
    $customer_id = !empty($_POST['customer_id']) ? intval($_POST['customer_id']) : null;
    $table_id = !empty($_POST['table_id']) ? intval($_POST['table_id']) : null;
    $order_type = $_POST['order_type'] ?? 'Dine-in';
    $notes = trim($_POST['notes'] ?? '');
    $discount = floatval($_POST['discount'] ?? 0);
    $discount_type = $_POST['discount_type'] ?? 'Fixed';

    $items = $_POST['items'] ?? [];

    if (!empty($items)) {
        $order_no = generate_order_no($conn);
        $stmt = $conn->prepare("INSERT INTO orders (order_no, customer_id, table_id, order_type, notes, status, served_by) VALUES (?, ?, ?, ?, ?, 'Pending', ?)");

        if ($stmt) {
            $stmt->bind_param("siissi", $order_no, $customer_id, $table_id, $order_type, $notes, $admin_id);
            $stmt->execute();
            $order_id = $conn->insert_id;

            $subtotal = 0;
            foreach ($items as $item) {
                $menu_id = intval($item['menu_id'] ?? 0);
                $qty = intval($item['qty'] ?? 1);
                $price = floatval($item['price'] ?? 0);
                if ($menu_id > 0 && $qty > 0 && $price > 0) {
                    $item_total = $qty * $price;
                    $subtotal += $item_total;

                    $item_stmt = $conn->prepare("INSERT INTO order_items (order_id, menu_id, qty, price, total) VALUES (?, ?, ?, ?, ?)");
                    if ($item_stmt) {
                        $item_stmt->bind_param("iiidd", $order_id, $menu_id, $qty, $price, $item_total);
                        $item_stmt->execute();
                    }
                }
            }

            if ($subtotal > 0) {
                $tax = $subtotal * 0.10;
                $discount_amount = $discount_type == 'Percentage' ? ($subtotal * $discount / 100) : $discount;
                $grand_total = $subtotal + $tax - $discount_amount;

                $conn->query("UPDATE orders SET subtotal=$subtotal, tax=$tax, discount=$discount_amount, grand_total=$grand_total WHERE id=$order_id");
            }

            if ($table_id) {
                $conn->query("UPDATE restaurant_tables SET status='Occupied' WHERE id=$table_id");
            }

            log_activity($conn, $admin_id, 'Create Order', 'order', $order_id, "Created order $order_no");
            header("Location: orders.php?msg=order_created&id=$order_id");
            exit;
        }
    }
}

// Update order status
if (isset($_GET['update_status'])) {
    $order_id = intval($_GET['id'] ?? 0);
    $status = $_GET['update_status'];
    if ($order_id > 0) {
        $conn->query("UPDATE orders SET status='$status' WHERE id=$order_id");

        if ($status == 'Served' || $status == 'Completed') {
            $conn->query("UPDATE order_items SET status='Served' WHERE order_id=$order_id");
        }

        log_activity($conn, $admin_id, 'Update Status', 'order', $order_id, "Status changed to $status");
    }
    header("Location: orders.php?msg=status_updated");
    exit;
}

// Delete order
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM order_items WHERE order_id=$id");
    $conn->query("DELETE FROM orders WHERE id=$id");
    log_activity($conn, $admin_id, 'Delete Order', 'order', $id, 'Order deleted');
    header("Location: orders.php?msg=order_deleted");
    exit;
}

// Get filters
$filter_status = $_GET['status'] ?? '';
$filter_date = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';

// Get orders
$sql = "SELECT o.*, c.name as customer_name, c.mobile as customer_mobile, t.table_no 
        FROM orders o 
        LEFT JOIN customers c ON o.customer_id = c.id 
        LEFT JOIN restaurant_tables t ON o.table_id = t.id 
        WHERE 1=1";
if ($filter_status) $sql .= " AND o.status = '" . sanitize($conn, $filter_status) . "'";
if ($filter_date) $sql .= " AND DATE(o.created_at) = '" . sanitize($conn, $filter_date) . "'";
if ($search) $sql .= " AND (c.name LIKE '%" . sanitize($conn, $search) . "%' OR o.id LIKE '%" . sanitize($conn, $search) . "%' OR o.order_no LIKE '%" . sanitize($conn, $search) . "%')";
$sql .= " ORDER BY o.created_at DESC";
$orders = $conn->query($sql);
if (!$orders) $orders = [];

// Get data for new order
$customers = $conn->query("SELECT id, name, mobile FROM customers WHERE status='Active' ORDER BY name");
$tables = $conn->query("SELECT id, table_no, capacity FROM restaurant_tables WHERE status = 'Available' ORDER BY table_no");
$menu_items = $conn->query("SELECT m.*, c.name as category_name FROM menu m JOIN categories c ON m.category_id = c.id WHERE m.status = 'Available' ORDER BY c.name, m.food_name");
?>

<?php if ($message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php 
    $msgs = [
        'order_created' => 'Order created successfully!', 
        'status_updated' => 'Status updated!', 
        'order_deleted' => 'Order deleted!'
    ]; 
    echo $msgs[$message] ?? 'Operation successful!';
    if ($message == 'order_created' && isset($_GET['id'])) {
        echo ' <a href="billing.php?order_id=' . intval($_GET['id']) . '" class="alert-link fw-bold">View Invoice &rarr;</a>';
    }
    ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($action == 'new'): ?>
<!-- New Order Form -->
<div class="card fade-in-up">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-plus-circle text-primary me-2"></i>Create New Order</h5>
    </div>
    <div class="card-body">
        <form method="POST" id="orderForm">
            <div class="row mb-4">
                <div class="col-md-4">
                    <label class="form-label">Customer</label>
                    <select name="customer_id" class="form-select">
                        <option value="">Walk-in Customer</option>
                        <?php if ($customers && is_object($customers)): while($cust = $customers->fetch_assoc()): ?>
                        <option value="<?php echo $cust['id']; ?>"><?php echo htmlspecialchars($cust['name'] . ' (' . $cust['mobile'] . ')'); ?></option>
                        <?php endwhile; endif; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Table</label>
                    <select name="table_id" class="form-select">
                        <option value="">No Table</option>
                        <?php if ($tables && is_object($tables)): while($tbl = $tables->fetch_assoc()): ?>
                        <option value="<?php echo $tbl['id']; ?>">Table <?php echo $tbl['table_no']; ?> (<?php echo $tbl['capacity']; ?> seats)</option>
                        <?php endwhile; endif; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Order Type</label>
                    <select name="order_type" class="form-select">
                        <option value="Dine-in">Dine-in</option>
                        <option value="Takeaway">Takeaway</option>
                        <option value="Delivery">Delivery</option>
                    </select>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold">Add Items</label>
                <div id="itemsContainer">
                    <div class="order-item-row fade-in">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-5">
                                <label class="small text-muted mb-1">Menu Item</label>
                                <select class="form-select item-select" name="items[0][menu_id]" required onchange="updateItemPrice(this)">
                                    <option value="">Select Item</option>
                                    <?php if ($menu_items && is_object($menu_items)): 
                                        $current_cat = '';
                                        $menu_items->data_seek(0);
                                        while($item = $menu_items->fetch_assoc()): 
                                            if ($current_cat != $item['category_name']) {
                                                if ($current_cat) echo '</optgroup>';
                                                echo '<optgroup label="' . htmlspecialchars($item['category_name']) . '">';
                                                $current_cat = $item['category_name'];
                                            }
                                    ?>
                                    <option value="<?php echo $item['id']; ?>" data-price="<?php echo $item['price']; ?>"><?php echo htmlspecialchars($item['food_name']); ?> - <?php echo format_currency($item['price']); ?></option>
                                    <?php endwhile; if ($current_cat) echo '</optgroup>'; endif; ?>
                                </select>
                                <input type="hidden" class="item-price" name="items[0][price]">
                            </div>
                            <div class="col-md-2">
                                <label class="small text-muted mb-1">Qty</label>
                                <input type="number" class="form-control item-qty" name="items[0][qty]" value="1" min="1" onchange="calculateTotal()">
                            </div>
                            <div class="col-md-3">
                                <label class="small text-muted mb-1">Total</label>
                                <div class="form-control bg-white border-0 fw-bold item-total text-end"><?php echo format_currency(0); ?></div>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="removeItem(this)" disabled>
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm mt-3" onclick="addItemRow()">
                    <i class="fas fa-plus me-1"></i>Add Another Item
                </button>
            </div>

            <div class="row mb-4">
                <div class="col-md-6">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Special instructions..."></textarea>
                </div>
                <div class="col-md-6">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Discount</label>
                            <input type="number" step="0.01" name="discount" class="form-control" value="0" min="0" onchange="calculateTotal()">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Type</label>
                            <select name="discount_type" class="form-select" onchange="calculateTotal()">
                                <option value="Fixed">Fixed ($)</option>
                                <option value="Percentage">Percentage (%)</option>
                            </select>
                        </div>
                    </div>
                    <div class="card bg-light border-0">
                        <div class="card-body py-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Subtotal:</span>
                                <strong id="subtotal"><?php echo format_currency(0); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Tax (10%):</span>
                                <strong id="tax"><?php echo format_currency(0); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2 text-success" id="discountRow" style="display:none !important;">
                                <span class="text-muted">Discount:</span>
                                <strong id="discountAmount">-<?php echo format_currency(0); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between pt-2 border-top">
                                <span class="h5 mb-0 fw-bold">Grand Total:</span>
                                <span class="h5 mb-0 text-primary fw-bold" id="grandTotal"><?php echo format_currency(0); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" name="create_order" class="btn btn-primary btn-lg">
                    <i class="fas fa-check me-2"></i>Create Order
                </button>
                <a href="orders.php" class="btn btn-outline-secondary btn-lg">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
let itemCount = 1;

function updateItemPrice(select) {
    const option = select.options[select.selectedIndex];
    const price = option.getAttribute('data-price') || 0;
    const row = select.closest('.order-item-row');
    row.querySelector('.item-price').value = price;
    calculateTotal();
}

function calculateTotal() {
    let subtotal = 0;
    document.querySelectorAll('.order-item-row').forEach(row => {
        const select = row.querySelector('.item-select');
        const qty = parseInt(row.querySelector('.item-qty').value) || 0;
        const option = select.options[select.selectedIndex];
        const price = parseFloat(option.getAttribute('data-price')) || 0;
        const itemTotal = qty * price;
        row.querySelector('.item-total').textContent = '$' + itemTotal.toFixed(2);
        subtotal += itemTotal;
    });

    const tax = subtotal * 0.10;
    const discountVal = parseFloat(document.querySelector('input[name="discount"]').value) || 0;
    const discountType = document.querySelector('select[name="discount_type"]').value;
    const discountAmount = discountType === 'Percentage' ? (subtotal * discountVal / 100) : discountVal;
    const grand = Math.max(0, subtotal + tax - discountAmount);

    document.getElementById('subtotal').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('tax').textContent = '$' + tax.toFixed(2);

    const discountRow = document.getElementById('discountRow');
    if (discountAmount > 0) {
        discountRow.style.display = 'flex !important';
        document.getElementById('discountAmount').textContent = '-$' + discountAmount.toFixed(2);
    } else {
        discountRow.style.display = 'none !important';
    }

    document.getElementById('grandTotal').textContent = '$' + grand.toFixed(2);
}

function addItemRow() {
    const container = document.getElementById('itemsContainer');
    const firstRow = container.querySelector('.order-item-row');
    const newRow = firstRow.cloneNode(true);

    newRow.querySelector('.item-select').name = 'items[' + itemCount + '][menu_id]';
    newRow.querySelector('.item-select').selectedIndex = 0;
    newRow.querySelector('.item-price').name = 'items[' + itemCount + '][price]';
    newRow.querySelector('.item-price').value = '';
    newRow.querySelector('.item-qty').name = 'items[' + itemCount + '][qty]';
    newRow.querySelector('.item-qty').value = 1;
    newRow.querySelector('.item-total').textContent = '$0.00';

    const removeBtn = newRow.querySelector('button');
    removeBtn.disabled = false;

    newRow.classList.add('fade-in');
    container.appendChild(newRow);
    itemCount++;
}

function removeItem(btn) {
    const rows = document.querySelectorAll('.order-item-row');
    if (rows.length > 1) {
        btn.closest('.order-item-row').remove();
        calculateTotal();
    }
}
</script>

<?php else: ?>
<!-- Orders List -->
<div class="card fade-in-up">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0"><i class="fas fa-receipt text-primary me-2"></i>All Orders</h5>
        <div class="d-flex gap-2">
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="form-control form-control-sm table-search" placeholder="Search orders..." style="width:180px;" value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <select class="form-select form-select-sm" onchange="location.href='orders.php?<?php echo $filter_date ? 'date=' . $filter_date . '&' : ''; ?>status='+this.value" style="width:130px;">
                <option value="">All Status</option>
                <option value="Pending" <?php echo $filter_status == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="Preparing" <?php echo $filter_status == 'Preparing' ? 'selected' : ''; ?>>Preparing</option>
                <option value="Ready" <?php echo $filter_status == 'Ready' ? 'selected' : ''; ?>>Ready</option>
                <option value="Served" <?php echo $filter_status == 'Served' ? 'selected' : ''; ?>>Served</option>
                <option value="Completed" <?php echo $filter_status == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="Cancelled" <?php echo $filter_status == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
            <input type="date" class="form-control form-control-sm" onchange="location.href='orders.php?<?php echo $filter_status ? 'status=' . $filter_status . '&' : ''; ?>date='+this.value" value="<?php echo $filter_date; ?>">
            <a href="orders.php?action=new" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1"></i>New Order
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Table/Type</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Time</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orders && is_object($orders)): while($order = $orders->fetch_assoc()): 
                        $item_count = 0;
                        $count_result = $conn->query("SELECT COUNT(*) as count FROM order_items WHERE order_id = " . intval($order['id']));
                        if ($count_result && $row = $count_result->fetch_assoc()) {
                            $item_count = $row['count'];
                        }
                    ?>
                    <tr class="fade-in">
                        <td><strong>#<?php echo str_pad($order['id'], 4, '0', STR_PAD_LEFT); ?></strong>
                            <?php if($order['order_no']): ?><br><small class="text-muted"><?php echo $order['order_no']; ?></small><?php endif; ?></td>
                        <td>
                            <?php echo htmlspecialchars($order['customer_name'] ?? 'Walk-in'); ?>
                            <?php if($order['customer_mobile']): ?>
                            <small class="d-block text-muted"><?php echo $order['customer_mobile']; ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($order['table_no']): ?>
                            <span class="badge badge-soft-primary">Table <?php echo $order['table_no']; ?></span>
                            <?php endif; ?>
                            <span class="badge bg-secondary"><?php echo $order['order_type']; ?></span>
                        </td>
                        <td><?php echo $item_count; ?> items</td>
                        <td><strong><?php echo format_currency($order['grand_total'] ?? 0); ?></strong></td>
                        <td>
                            <span class="badge <?php echo get_status_badge_class($order['status']); ?>">
                                <?php echo $order['status']; ?>
                            </span>
                        </td>
                        <td class="text-muted small"><?php echo format_datetime($order['created_at'], 'M d, h:i A'); ?></td>
                        <td>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
                                    Actions
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="billing.php?order_id=<?php echo $order['id']; ?>"><i class="fas fa-file-invoice me-2 text-primary"></i>View Invoice</a></li>
                                    <?php if($order['status'] == 'Pending'): ?>
                                    <li><a class="dropdown-item" href="orders.php?update_status=Preparing&id=<?php echo $order['id']; ?>"><i class="fas fa-fire me-2 text-info"></i>Start Preparing</a></li>
                                    <?php endif; ?>
                                    <?php if($order['status'] == 'Preparing'): ?>
                                    <li><a class="dropdown-item" href="orders.php?update_status=Ready&id=<?php echo $order['id']; ?>"><i class="fas fa-check me-2 text-primary"></i>Mark Ready</a></li>
                                    <?php endif; ?>
                                    <?php if($order['status'] == 'Ready'): ?>
                                    <li><a class="dropdown-item" href="orders.php?update_status=Served&id=<?php echo $order['id']; ?>"><i class="fas fa-utensils me-2 text-success"></i>Mark Served</a></li>
                                    <?php endif; ?>
                                    <?php if($order['status'] == 'Served'): ?>
                                    <li><a class="dropdown-item" href="orders.php?update_status=Completed&id=<?php echo $order['id']; ?>"><i class="fas fa-check-double me-2 text-secondary"></i>Complete</a></li>
                                    <?php endif; ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="orders.php?delete=<?php echo $order['id']; ?>"><i class="fas fa-trash me-2"></i>Delete</a></li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                    <?php if(!$orders || (is_object($orders) && $orders->num_rows == 0)): ?>
                    <tr><td colspan="8" class="text-center py-5">
                        <div class="empty-state">
                            <div class="empty-state-icon"><i class="fas fa-receipt"></i></div>
                            <h5>No orders found</h5>
                            <p>Create your first order to get started.</p>
                            <a href="orders.php?action=new" class="btn btn-primary btn-sm mt-2"><i class="fas fa-plus me-1"></i>New Order</a>
                        </div>
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once 'footer.php'; ?>