<?php
$page_title = 'Inventory';
require_once 'header.php';

$msg = $_GET['msg'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_item'])) {
        $name = sanitize($conn, $_POST['item_name'] ?? '');
        $category = sanitize($conn, $_POST['category'] ?? '');
        $stock = intval($_POST['stock'] ?? 0);
        $min_stock = intval($_POST['min_stock'] ?? 10);
        $unit = sanitize($conn, $_POST['unit'] ?? 'pcs');
        $price = floatval($_POST['unit_price'] ?? 0);
        $supplier = sanitize($conn, $_POST['supplier'] ?? '');
        if (!empty($name)) {
            $stmt = $conn->prepare("INSERT INTO inventory (item_name, category, stock, min_stock, unit, unit_price, supplier) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) { $stmt->bind_param("ssiisds", $name, $category, $stock, $min_stock, $unit, $price, $supplier); $stmt->execute(); }
        }
        header("Location: inventory.php?msg=added"); exit;
    }
    if (isset($_POST['edit_item'])) {
        $id = intval($_POST['item_id'] ?? 0);
        $name = sanitize($conn, $_POST['item_name'] ?? '');
        $category = sanitize($conn, $_POST['category'] ?? '');
        $stock = intval($_POST['stock'] ?? 0);
        $min_stock = intval($_POST['min_stock'] ?? 10);
        $unit = sanitize($conn, $_POST['unit'] ?? 'pcs');
        $price = floatval($_POST['unit_price'] ?? 0);
        $supplier = sanitize($conn, $_POST['supplier'] ?? '');
        if ($id > 0 && !empty($name)) {
            $stmt = $conn->prepare("UPDATE inventory SET item_name=?, category=?, stock=?, min_stock=?, unit=?, unit_price=?, supplier=? WHERE id=?");
            if ($stmt) { $stmt->bind_param("ssiisdsi", $name, $category, $stock, $min_stock, $unit, $price, $supplier, $id); $stmt->execute(); }
        }
        header("Location: inventory.php?msg=updated"); exit;
    }
}

if (isset($_GET['delete'])) { $id = intval($_GET['delete']); $conn->query("DELETE FROM inventory WHERE id=$id"); header("Location: inventory.php?msg=deleted"); exit; }

// Auto-update status
$conn->query("UPDATE inventory SET status='Out of Stock' WHERE stock = 0");
$conn->query("UPDATE inventory SET status='Low Stock' WHERE stock > 0 AND stock <= min_stock");
$conn->query("UPDATE inventory SET status='In Stock' WHERE stock > min_stock");

$search = $_GET['search'] ?? '';
$filter_status = $_GET['status'] ?? '';

$sql = "SELECT * FROM inventory WHERE 1=1";
if ($search) $sql .= " AND item_name LIKE '%" . sanitize($conn, $search) . "%'";
if ($filter_status) $sql .= " AND status = '" . sanitize($conn, $filter_status) . "'";
$sql .= " ORDER BY item_name";
$items = $conn->query($sql);
if (!$items) $items = [];
?>

<?php if ($msg): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php $msgs = ['added'=>'Item added!', 'updated'=>'Item updated!', 'deleted'=>'Item deleted!']; echo $msgs[$msg] ?? 'Done!'; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card fade-in-up">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0"><i class="fas fa-boxes text-primary me-2"></i>Inventory</h5>
        <div class="d-flex gap-2">
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="form-control form-control-sm table-search" placeholder="Search items..." style="width:180px;">
            </div>
            <select class="form-select form-select-sm" onchange="location.href='inventory.php?status='+this.value" style="width:140px;">
                <option value="">All Status</option>
                <option value="In Stock" <?php echo $filter_status=='In Stock'?'selected':''; ?>>In Stock</option>
                <option value="Low Stock" <?php echo $filter_status=='Low Stock'?'selected':''; ?>>Low Stock</option>
                <option value="Out of Stock" <?php echo $filter_status=='Out of Stock'?'selected':''; ?>>Out of Stock</option>
            </select>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal"><i class="fas fa-plus me-1"></i>Add Item</button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Item</th><th>Category</th><th>Stock</th><th>Min Stock</th><th>Unit Price</th><th>Supplier</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if ($items && is_object($items)): while($item = $items->fetch_assoc()): ?>
                    <tr class="fade-in">
                        <td><strong><?php echo htmlspecialchars($item['item_name']); ?></strong></td>
                        <td><span class="badge badge-soft-secondary"><?php echo $item['category']; ?></span></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold"><?php echo $item['stock']; ?></span>
                                <small class="text-muted"><?php echo $item['unit']; ?></small>
                                <?php if($item['stock'] <= $item['min_stock'] && $item['stock'] > 0): ?>
                                <i class="fas fa-exclamation-triangle text-warning" title="Low Stock"></i>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><?php echo $item['min_stock']; ?></td>
                        <td><?php echo format_currency($item['unit_price']); ?></td>
                        <td><?php echo $item['supplier']; ?></td>
                        <td><span class="badge <?php echo get_status_badge_class($item['status']); ?>"><?php echo $item['status']; ?></span></td>
                        <td>
                            <button class="btn btn-sm btn-info text-white btn-icon" data-bs-toggle="modal" data-bs-target="#editItem<?php echo $item['id']; ?>"><i class="fas fa-edit"></i></button>
                            <a href="inventory.php?delete=<?php echo $item['id']; ?>" class="btn btn-sm btn-danger btn-icon btn-delete"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                    <?php if(!$items || (is_object($items) && $items->num_rows == 0)): ?>
                    <tr><td colspan="8" class="text-center py-5">
                        <div class="empty-state">
                            <div class="empty-state-icon"><i class="fas fa-boxes"></i></div>
                            <h5>No items found</h5>
                            <p>Add your first inventory item to get started.</p>
                        </div>
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2 text-primary"></i>Add Inventory Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Item Name</label><input type="text" name="item_name" class="form-control" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Category</label><input type="text" name="category" class="form-control" placeholder="e.g., Vegetables"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3"><label class="form-label">Stock</label><input type="number" name="stock" class="form-control" value="0" min="0"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">Min Stock</label><input type="number" name="min_stock" class="form-control" value="10" min="0"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">Unit</label><input type="text" name="unit" class="form-control" value="pcs"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Unit Price ($)</label><input type="number" step="0.01" name="unit_price" class="form-control" value="0"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Supplier</label><input type="text" name="supplier" class="form-control"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_item" class="btn btn-primary">Add Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
if ($items && is_object($items)) {
    $items->data_seek(0);
    while($item = $items->fetch_assoc()): 
?>
<div class="modal fade" id="editItem<?php echo $item['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2 text-primary"></i>Edit Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Item Name</label><input type="text" name="item_name" class="form-control" required value="<?php echo htmlspecialchars($item['item_name']);"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Category</label><input type="text" name="category" class="form-control" value="<?php echo $item['category']; ?>"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3"><label class="form-label">Stock</label><input type="number" name="stock" class="form-control" value="<?php echo $item['stock']; ?>" min="0"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">Min Stock</label><input type="number" name="min_stock" class="form-control" value="<?php echo $item['min_stock']; ?>" min="0"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">Unit</label><input type="text" name="unit" class="form-control" value="<?php echo $item['unit']; ?>"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Unit Price ($)</label><input type="number" step="0.01" name="unit_price" class="form-control" value="<?php echo $item['unit_price']; ?>"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Supplier</label><input type="text" name="supplier" class="form-control" value="<?php echo $item['supplier']; ?>"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_item" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endwhile; } ?>

<?php require_once 'footer.php'; ?>