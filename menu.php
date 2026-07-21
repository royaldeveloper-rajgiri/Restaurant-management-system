<?php
$page_title = 'Menu Management';
require_once 'header.php';

$action = $_GET['action'] ?? 'list';
$message = $_GET['msg'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_category'])) {
        $name = sanitize($conn, $_POST['cat_name'] ?? '');
        $desc = sanitize($conn, $_POST['cat_description'] ?? '');
        if (!empty($name)) {
            $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            if ($stmt) { $stmt->bind_param("ss", $name, $desc); $stmt->execute(); }
        }
        header("Location: menu.php?msg=cat_added");
        exit;
    }
    if (isset($_POST['add_item'])) {
        $cat_id = intval($_POST['category_id'] ?? 0);
        $name = sanitize($conn, $_POST['food_name'] ?? '');
        $desc = sanitize($conn, $_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $cost = floatval($_POST['cost_price'] ?? 0);
        $prep = intval($_POST['prep_time'] ?? 15);
        $status = $_POST['status'] ?? 'Available';
        if ($cat_id > 0 && !empty($name) && $price > 0) {
            $stmt = $conn->prepare("INSERT INTO menu (category_id, food_name, description, price, cost_price, prep_time, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) { $stmt->bind_param("issddis", $cat_id, $name, $desc, $price, $cost, $prep, $status); $stmt->execute(); }
        }
        header("Location: menu.php?msg=item_added");
        exit;
    }
    if (isset($_POST['edit_item'])) {
        $id = intval($_POST['item_id'] ?? 0);
        $cat_id = intval($_POST['category_id'] ?? 0);
        $name = sanitize($conn, $_POST['food_name'] ?? '');
        $desc = sanitize($conn, $_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $cost = floatval($_POST['cost_price'] ?? 0);
        $prep = intval($_POST['prep_time'] ?? 15);
        $status = $_POST['status'] ?? 'Available';
        if ($id > 0 && $cat_id > 0 && !empty($name)) {
            $stmt = $conn->prepare("UPDATE menu SET category_id=?, food_name=?, description=?, price=?, cost_price=?, prep_time=?, status=? WHERE id=?");
            if ($stmt) { $stmt->bind_param("issddisi", $cat_id, $name, $desc, $price, $cost, $prep, $status, $id); $stmt->execute(); }
        }
        header("Location: menu.php?msg=item_updated");
        exit;
    }
}

if (isset($_GET['delete_item'])) { $id = intval($_GET['delete_item']); $conn->query("DELETE FROM menu WHERE id = $id"); header("Location: menu.php?msg=item_deleted"); exit; }
if (isset($_GET['delete_cat'])) { $id = intval($_GET['delete_cat']); $conn->query("DELETE FROM categories WHERE id = $id"); header("Location: menu.php?msg=cat_deleted"); exit; }

$categories = $conn->query("SELECT * FROM categories ORDER BY name");
if (!$categories) $categories = [];
$cat_list = $conn->query("SELECT * FROM categories ORDER BY name");
if (!$cat_list) $cat_list = [];

$filter_cat = $_GET['category'] ?? '';
$filter_status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT m.*, c.name as category_name FROM menu m JOIN categories c ON m.category_id = c.id WHERE 1=1";
if ($filter_cat) $sql .= " AND m.category_id = " . intval($filter_cat);
if ($filter_status) $sql .= " AND m.status = '" . sanitize($conn, $filter_status) . "'";
if ($search) $sql .= " AND (m.food_name LIKE '%" . sanitize($conn, $search) . "%' OR m.description LIKE '%" . sanitize($conn, $search) . "%')";
$sql .= " ORDER BY m.id DESC";
$menu_items = $conn->query($sql);
if (!$menu_items) $menu_items = [];

$edit_item = null;
if (isset($_GET['edit_item'])) {
    $edit_id = intval($_GET['edit_item']);
    $edit_result = $conn->query("SELECT * FROM menu WHERE id = $edit_id");
    if ($edit_result && $edit_result->num_rows > 0) { $edit_item = $edit_result->fetch_assoc(); }
}
?>

<?php if ($message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php $msgs = ['cat_added'=>'Category added!', 'item_added'=>'Menu item added!', 'item_updated'=>'Menu item updated!', 'item_deleted'=>'Menu item deleted!', 'cat_deleted'=>'Category deleted!']; echo $msgs[$message] ?? 'Done!'; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4 fade-in-up">
    <div class="col-lg-3">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Categories</h5>
                <button class="btn btn-sm btn-primary btn-icon" data-bs-toggle="modal" data-bs-target="#addCategoryModal"><i class="fas fa-plus"></i></button>
            </div>
            <div class="list-group list-group-flush">
                <a href="menu.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?php echo !$filter_cat ? 'active' : ''; ?>">
                    All Items
                    <span class="badge bg-primary rounded-pill"><?php echo is_object($menu_items) ? $menu_items->num_rows : 0; ?></span>
                </a>
                <?php if ($categories && is_object($categories)): while($cat = $categories->fetch_assoc()): 
                    $count_result = $conn->query("SELECT COUNT(*) as count FROM menu WHERE category_id = " . $cat['id']);
                    $count = ($count_result && $row = $count_result->fetch_assoc()) ? $row['count'] : 0;
                ?>
                <a href="menu.php?category=<?php echo $cat['id']; ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?php echo $filter_cat == $cat['id'] ? 'active' : ''; ?>">
                    <span><i class="fas <?php echo $cat['icon'] ?? 'fa-utensils'; ?> me-2 text-muted"></i><?php echo htmlspecialchars($cat['name']); ?></span>
                    <span class="badge bg-secondary rounded-pill"><?php echo $count; ?></span>
                </a>
                <?php endwhile; endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0">Menu Items</h5>
                <div class="d-flex gap-2">
                    <div class="search-box">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="form-control form-control-sm table-search" placeholder="Search items..." style="width:200px;" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <select class="form-select form-select-sm" onchange="location.href='menu.php?<?php echo $filter_cat ? 'category=' . $filter_cat . '&' : ''; ?>status='+this.value" style="width:130px;">
                        <option value="">All Status</option>
                        <option value="Available" <?php echo $filter_status == 'Available' ? 'selected' : ''; ?>>Available</option>
                        <option value="Unavailable" <?php echo $filter_status == 'Unavailable' ? 'selected' : ''; ?>>Unavailable</option>
                        <option value="Out of Stock" <?php echo $filter_status == 'Out of Stock' ? 'selected' : ''; ?>>Out of Stock</option>
                    </select>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                        <i class="fas fa-plus me-1"></i>Add Item
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr><th>ID</th><th>Item</th><th>Category</th><th>Price</th><th>Cost</th><th>Margin</th><th>Status</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($menu_items && is_object($menu_items)): while($item = $menu_items->fetch_assoc()): 
                                $margin = $item['price'] > 0 ? round((($item['price'] - $item['cost_price']) / $item['price']) * 100, 1) : 0;
                            ?>
                            <tr class="fade-in">
                                <td>#<?php echo $item['id']; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary bg-gradient rounded d-flex align-items-center justify-content-center me-3" style="width:50px;height:50px;color:#fff;font-size:1.2rem;">
                                            <i class="fas fa-utensils"></i>
                                        </div>
                                        <div>
                                            <strong><?php echo htmlspecialchars($item['food_name']); ?></strong>
                                            <small class="d-block text-muted text-truncate" style="max-width:200px;"><?php echo htmlspecialchars($item['description'] ?? ''); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge-soft-secondary"><?php echo htmlspecialchars($item['category_name']); ?></span></td>
                                <td><strong><?php echo format_currency($item['price']); ?></strong></td>
                                <td class="text-muted"><?php echo format_currency($item['cost_price']); ?></td>
                                <td><span class="badge badge-soft-success"><?php echo $margin; ?>%</span></td>
                                <td>
                                    <span class="badge <?php echo get_status_badge_class($item['status']); ?>">
                                        <?php echo $item['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="menu.php?edit_item=<?php echo $item['id']; ?>" class="btn btn-sm btn-info text-white btn-icon"><i class="fas fa-edit"></i></a>
                                    <a href="menu.php?delete_item=<?php echo $item['id']; ?>" class="btn btn-sm btn-danger btn-icon btn-delete"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                            <?php endwhile; endif; ?>
                            <?php if(!$menu_items || (is_object($menu_items) && $menu_items->num_rows == 0)): ?>
                            <tr><td colspan="8" class="text-center py-5">
                                <div class="empty-state">
                                    <div class="empty-state-icon"><i class="fas fa-utensils"></i></div>
                                    <h5>No menu items found</h5>
                                    <p>Add your first menu item to get started.</p>
                                </div>
                            </td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-folder-plus me-2 text-primary"></i>Add Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Category Name</label><input type="text" name="cat_name" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Description</label><textarea name="cat_description" class="form-control" rows="3"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add/Edit Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo $edit_item ? '<i class="fas fa-edit me-2 text-primary"></i>Edit' : '<i class="fas fa-plus me-2 text-primary"></i>Add'; ?> Menu Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if($edit_item): ?><input type="hidden" name="item_id" value="<?php echo $edit_item['id']; ?>"><?php endif; ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select Category</option>
                                <?php if ($cat_list && is_object($cat_list)): 
                                    $cat_list->data_seek(0);
                                    while($cat = $cat_list->fetch_assoc()): 
                                ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo ($edit_item && $edit_item['category_id'] == $cat['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endwhile; endif; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3"><label class="form-label">Item Name</label><input type="text" name="food_name" class="form-control" required value="<?php echo $edit_item ? htmlspecialchars($edit_item['food_name']) : ''; ?>"></div>
                    </div>
                    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"><?php echo $edit_item ? htmlspecialchars($edit_item['description'] ?? '') : ''; ?></textarea></div>
                    <div class="row">
                        <div class="col-md-3 mb-3"><label class="form-label">Price ($)</label><input type="number" step="0.01" name="price" class="form-control" required value="<?php echo $edit_item ? $edit_item['price'] : ''; ?>"></div>
                        <div class="col-md-3 mb-3"><label class="form-label">Cost ($)</label><input type="number" step="0.01" name="cost_price" class="form-control" value="<?php echo $edit_item ? $edit_item['cost_price'] : '0'; ?>"></div>
                        <div class="col-md-3 mb-3"><label class="form-label">Prep Time (min)</label><input type="number" name="prep_time" class="form-control" value="<?php echo $edit_item ? $edit_item['prep_time'] : '15'; ?>"></div>
                        <div class="col-md-3 mb-3"><label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="Available" <?php echo ($edit_item && $edit_item['status'] == 'Available') ? 'selected' : ''; ?>>Available</option>
                                <option value="Unavailable" <?php echo ($edit_item && $edit_item['status'] == 'Unavailable') ? 'selected' : ''; ?>>Unavailable</option>
                                <option value="Out of Stock" <?php echo ($edit_item && $edit_item['status'] == 'Out of Stock') ? 'selected' : ''; ?>>Out of Stock</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="<?php echo $edit_item ? 'edit_item' : 'add_item'; ?>" class="btn btn-primary"><?php echo $edit_item ? 'Update' : 'Add'; ?> Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if($edit_item): ?><script>new bootstrap.Modal(document.getElementById('addItemModal')).show();</script><?php endif; ?>

<?php require_once 'footer.php'; ?>