<?php
$page_title = 'Billing';
require_once 'header.php';

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id > 0) {
    $order = null;
    $order_result = $conn->query("SELECT o.*, c.name as customer_name, c.mobile as customer_mobile, c.email as customer_email, c.address as customer_address, t.table_no 
        FROM orders o 
        LEFT JOIN customers c ON o.customer_id = c.id 
        LEFT JOIN restaurant_tables t ON o.table_id = t.id 
        WHERE o.id = $order_id");
    if ($order_result && $order_result->num_rows > 0) {
        $order = $order_result->fetch_assoc();
    }

    $items = $conn->query("SELECT oi.*, m.food_name, m.description FROM order_items oi JOIN menu m ON oi.menu_id = m.id WHERE oi.order_id = $order_id");

    // Get payments
    $payments = $conn->query("SELECT * FROM payments WHERE order_id = $order_id ORDER BY created_at DESC");
    $total_paid = 0;
    if ($payments && is_object($payments)) {
        $payments->data_seek(0);
        while($p = $payments->fetch_assoc()) {
            if ($p['status'] == 'Success') $total_paid += $p['amount'];
        }
        $payments->data_seek(0);
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_payment'])) {
        $method = $_POST['payment_method'] ?? 'Cash';
        $amount = floatval($_POST['amount'] ?? 0);
        $transaction_id = trim($_POST['transaction_id'] ?? '');

        $stmt = $conn->prepare("INSERT INTO payments (order_id, amount, payment_method, transaction_id, status, processed_by) VALUES (?, ?, ?, ?, 'Success', ?)");
        if ($stmt) {
            $stmt->bind_param("idssi", $order_id, $amount, $method, $transaction_id, $admin_id);
            $stmt->execute();
        }

        // Check if fully paid
        $new_total = $total_paid + $amount;
        $grand_total = $order['grand_total'] ?? 0;

        if ($new_total >= $grand_total) {
            $conn->query("UPDATE orders SET payment_status='Paid', payment_method='$method', status='Completed', amount_paid=$new_total WHERE id=$order_id");
        } else {
            $conn->query("UPDATE orders SET payment_status='Partial', amount_paid=$new_total, amount_due=" . ($grand_total - $new_total) . " WHERE id=$order_id");
        }

        if ($order && $order['table_id']) {
            $conn->query("UPDATE restaurant_tables SET status='Cleaning' WHERE id=" . intval($order['table_id']));
        }

        log_activity($conn, $admin_id, 'Process Payment', 'order', $order_id, "Payment of $" . number_format($amount, 2) . " via $method");
        header("Location: billing.php?order_id=$order_id&msg=paid");
        exit;
    }
}
?>

<?php if (isset($_GET['msg']) && $_GET['msg'] == 'paid'): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i>Payment recorded successfully!
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($order_id > 0 && $order): ?>
<div class="row justify-content-center fade-in-up">
    <div class="col-lg-8">
        <div class="invoice-box" id="invoice">
            <div class="invoice-header d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="fw-bold text-primary"><i class="fas fa-utensils me-2"></i>RestoManager</h3>
                    <p class="text-muted mb-0">Restaurant Management System</p>
                    <small class="text-muted">123 Restaurant Street, Food City</small><br>
                    <small class="text-muted">+1 (555) 123-4567</small>
                </div>
                <div class="text-end">
                    <h4 class="fw-bold">INVOICE</h4>
                    <p class="text-muted mb-0"><?php echo $order['order_no'] ?? '#' . str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></p>
                    <p class="text-muted mb-0"><?php echo format_datetime($order['created_at']); ?></p>
                    <span class="badge <?php echo get_status_badge_class($order['payment_status']); ?> mt-2">
                        <?php echo $order['payment_status']; ?>
                    </span>
                </div>
            </div>

            <div class="row mb-4 mt-4">
                <div class="col-md-6">
                    <h6 class="fw-bold text-muted text-uppercase small">Bill To</h6>
                    <p class="mb-1"><strong><?php echo htmlspecialchars($order['customer_name'] ?? 'Walk-in Customer'); ?></strong></p>
                    <?php if($order['customer_mobile']): ?><p class="text-muted mb-0 small"><i class="fas fa-phone me-1"></i><?php echo $order['customer_mobile']; ?></p><?php endif; ?>
                    <?php if($order['customer_email']): ?><p class="text-muted mb-0 small"><i class="fas fa-envelope me-1"></i><?php echo $order['customer_email']; ?></p><?php endif; ?>
                    <?php if($order['customer_address']): ?><p class="text-muted mb-0 small"><i class="fas fa-map-marker-alt me-1"></i><?php echo $order['customer_address']; ?></p><?php endif; ?>
                </div>
                <div class="col-md-6 text-end">
                    <h6 class="fw-bold text-muted text-uppercase small">Order Info</h6>
                    <p class="mb-1">Type: <strong><?php echo $order['order_type']; ?></strong></p>
                    <?php if($order['table_no']): ?><p class="mb-0">Table: <strong><?php echo $order['table_no']; ?></strong></p><?php endif; ?>
                    <p class="mb-0 small text-muted">Served by: <?php echo htmlspecialchars($admin_name); ?></p>
                </div>
            </div>

            <table class="table table-bordered">
                <thead class="bg-light">
                    <tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr>
                </thead>
                <tbody>
                    <?php if ($items && is_object($items)): while($item = $items->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($item['food_name']); ?></strong>
                            <?php if($item['description']): ?><br><small class="text-muted"><?php echo htmlspecialchars($item['description']); ?></small><?php endif; ?>
                        </td>
                        <td class="text-center"><?php echo $item['qty']; ?></td>
                        <td class="text-end"><?php echo format_currency($item['price']); ?></td>
                        <td class="text-end"><strong><?php echo format_currency($item['total']); ?></strong></td>
                    </tr>
                    <?php endwhile; endif; ?>
                </tbody>
                <tfoot>
                    <tr><td colspan="3" class="text-end"><strong>Subtotal:</strong></td><td class="text-end"><strong><?php echo format_currency($order['subtotal'] ?? 0); ?></strong></td></tr>
                    <tr><td colspan="3" class="text-end"><strong>Tax (10%):</strong></td><td class="text-end"><strong><?php echo format_currency($order['tax'] ?? 0); ?></strong></td></tr>
                    <?php if(($order['discount'] ?? 0) > 0): ?>
                    <tr><td colspan="3" class="text-end"><strong>Discount:</strong></td><td class="text-end text-success"><strong>-<?php echo format_currency($order['discount']); ?></strong></td></tr>
                    <?php endif; ?>
                    <tr class="bg-light"><td colspan="3" class="text-end h5"><strong>Grand Total:</strong></td><td class="text-end h5 text-primary"><strong><?php echo format_currency($order['grand_total'] ?? 0); ?></strong></td></tr>
                    <?php if($total_paid > 0): ?>
                    <tr><td colspan="3" class="text-end"><strong>Amount Paid:</strong></td><td class="text-end text-success"><strong><?php echo format_currency($total_paid); ?></strong></td></tr>
                    <?php endif; ?>
                    <?php if(($order['amount_due'] ?? 0) > 0): ?>
                    <tr><td colspan="3" class="text-end"><strong>Amount Due:</strong></td><td class="text-end text-danger"><strong><?php echo format_currency($order['amount_due']); ?></strong></td></tr>
                    <?php endif; ?>
                </tfoot>
            </table>

            <?php if($order['notes']): ?>
            <div class="alert alert-light border mt-3">
                <small class="text-muted"><i class="fas fa-sticky-note me-1"></i><strong>Notes:</strong> <?php echo htmlspecialchars($order['notes']); ?></small>
            </div>
            <?php endif; ?>

            <?php if($order['payment_status'] != 'Paid'): ?>
            <div class="card bg-light mt-4 border-0">
                <div class="card-body">
                    <h6 class="fw-bold mb-3"><i class="fas fa-credit-card me-2 text-primary"></i>Process Payment</h6>
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Payment Method</label>
                                <select name="payment_method" class="form-select" required>
                                    <option value="Cash">Cash</option>
                                    <option value="Card">Card</option>
                                    <option value="UPI">UPI</option>
                                    <option value="Wallet">Wallet</option>
                                    <option value="Online">Online</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Amount Received</label>
                                <input type="number" step="0.01" name="amount" class="form-control" value="<?php echo $order['amount_due'] ?? $order['grand_total'] ?? 0; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Transaction ID (optional)</label>
                                <input type="text" name="transaction_id" class="form-control" placeholder="For Card/UPI">
                            </div>
                        </div>
                        <button type="submit" name="process_payment" class="btn btn-success btn-lg mt-3 w-100">
                            <i class="fas fa-check-circle me-2"></i>Confirm Payment
                        </button>
                    </form>
                </div>
            </div>
            <?php else: ?>
            <div class="alert alert-success text-center mt-4">
                <i class="fas fa-check-circle me-2 fa-lg"></i><strong>Paid</strong> via <?php echo $order['payment_method']; ?> on <?php echo format_datetime($order['updated_at']); ?>
            </div>
            <?php endif; ?>

            <div class="text-center mt-4 no-print">
                <button class="btn btn-primary btn-print me-2"><i class="fas fa-print me-2"></i>Print Invoice</button>
                <a href="orders.php" class="btn btn-outline-secondary me-2"><i class="fas fa-arrow-left me-2"></i>Back to Orders</a>
                <?php if($order['payment_status'] == 'Paid'): ?>
                <a href="orders.php?action=new" class="btn btn-success"><i class="fas fa-plus me-2"></i>New Order</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="card fade-in-up">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>Billing</h5>
    </div>
    <div class="card-body">
        <p class="text-muted">Select an order to view invoice:</p>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php 
                    $recent = $conn->query("SELECT o.*, c.name as customer_name FROM orders o LEFT JOIN customers c ON o.customer_id = c.id ORDER BY o.id DESC LIMIT 20");
                    if ($recent && is_object($recent)): while($o = $recent->fetch_assoc()): 
                    ?>
                    <tr class="fade-in">
                        <td><strong><?php echo $o['order_no'] ?? '#' . str_pad($o['id'], 4, '0', STR_PAD_LEFT); ?></strong></td>
                        <td><?php echo htmlspecialchars($o['customer_name'] ?? 'Walk-in'); ?></td>
                        <td><strong><?php echo format_currency($o['grand_total'] ?? 0); ?></strong></td>
                        <td><span class="badge <?php echo get_status_badge_class($o['payment_status']);">"><?php echo $o['payment_status']; ?></span></td>
                        <td><a href="billing.php?order_id=<?php echo $o['id']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-eye me-1"></i>View</a></td>
                    </tr>
                    <?php endwhile; endif; ?>
                    <?php if(!$recent || (is_object($recent) && $recent->num_rows == 0)): ?>
                    <tr><td colspan="5" class="text-center py-5">
                        <div class="empty-state">
                            <div class="empty-state-icon"><i class="fas fa-file-invoice"></i></div>
                            <h5>No orders found</h5>
                            <p>Create an order first to generate an invoice.</p>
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