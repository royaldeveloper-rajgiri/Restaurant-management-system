<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'db.php';

$admin_id = $_SESSION['admin_id'] ?? 0;
$admin_name = $_SESSION['admin_name'] ?? 'User';
$admin_email = $_SESSION['admin_email'] ?? '';
$admin_role = $_SESSION['admin_role'] ?? 'Admin';

// Get admin avatar initials
$initials = '';
$parts = explode(' ', $admin_name);
foreach ($parts as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
}
$initials = substr($initials, 0, 2);

// Get system settings
$settings = ['restaurant_name' => 'RestoManager'];
$settings_result = $conn->query("SELECT * FROM system_settings LIMIT 1");
if ($settings_result && $settings_result->num_rows > 0) {
    $settings = $settings_result->fetch_assoc();
}

// Get pending notifications count
$pending_orders = 0;
$low_stock = 0;
try {
    $pending_result = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status IN ('Pending','Preparing')");
    if ($pending_result && $row = $pending_result->fetch_assoc()) {
        $pending_orders = $row['count'];
    }
    $stock_result = $conn->query("SELECT COUNT(*) as count FROM inventory WHERE status IN ('Low Stock','Out of Stock')");
    if ($stock_result && $row = $stock_result->fetch_assoc()) {
        $low_stock = $row['count'];
    }
} catch (Exception $e) {}

// Current page for active menu
$current_page = basename($_SERVER['PHP_SELF'], '.php');

// Menu items
$menu_items = [
    ['dashboard', 'fas fa-tachometer-alt', 'Dashboard'],
    ['orders', 'fas fa-receipt', 'Orders'],
    ['kitchen', 'fas fa-fire', 'Kitchen', $pending_orders],
    ['tables', 'fas fa-chair', 'Tables'],
    ['billing', 'fas fa-file-invoice-dollar', 'Billing'],
    ['customers', 'fas fa-users', 'Customers'],
    ['menu', 'fas fa-utensils', 'Menu'],
    ['inventory', 'fas fa-boxes', 'Inventory', $low_stock],
    ['staff', 'fas fa-user-tie', 'Staff'],
    ['reports', 'fas fa-chart-line', 'Reports'],
    ['settings', 'fas fa-cog', 'Settings'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#4e73df">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title><?php echo htmlspecialchars($page_title ?? 'Dashboard'); ?> - <?php echo htmlspecialchars($settings['restaurant_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- Mobile Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <i class="fas fa-utensils"></i>
        </div>
        <div class="sidebar-brand-text">
            <h5><?php echo htmlspecialchars($settings['restaurant_name']); ?></h5>
            <small>Restaurant Manager</small>
        </div>
    </div>

    <div class="sidebar-user">
        <div class="sidebar-user-avatar"><?php echo htmlspecialchars($initials); ?></div>
        <div class="sidebar-user-info">
            <h6><?php echo htmlspecialchars($admin_name); ?></h6>
            <small><?php echo htmlspecialchars($admin_role); ?></small>
        </div>
    </div>

    <nav class="sidebar-menu">
        <div class="sidebar-menu-label">Main Menu</div>
        <?php foreach ($menu_items as $item): 
            $page = $item[0];
            $icon = $item[1];
            $label = $item[2];
            $badge = $item[3] ?? 0;
            $is_active = ($current_page == $page) ? 'active' : '';
        ?>
        <a href="<?php echo $page; ?>.php" class="sidebar-link <?php echo $is_active; ?>">
            <i class="<?php echo $icon; ?>"></i>
            <span><?php echo $label; ?></span>
            <?php if ($badge > 0): ?>
            <span class="badge-count"><?php echo $badge; ?></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="logout.php" class="btn-logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>

<!-- Main Content -->
<div class="main-content">
    <!-- Top Header -->
    <header class="top-header">
        <div class="header-left">
            <button class="header-btn d-xl-none" onclick="toggleSidebar()" aria-label="Toggle Menu">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="header-title"><?php echo htmlspecialchars($page_title ?? 'Dashboard'); ?></h1>
        </div>
        <div class="header-right">
            <a href="orders.php?action=new" class="header-btn custom-tooltip" data-tooltip="New Order" aria-label="New Order">
                <i class="fas fa-plus"></i>
            </a>
            <a href="kitchen.php" class="header-btn custom-tooltip" data-tooltip="Kitchen" aria-label="Kitchen">
                <i class="fas fa-fire"></i>
                <?php if ($pending_orders > 0): ?>
                <span class="notification-dot"></span>
                <?php endif; ?>
            </a>
            <div class="dropdown">
                <button class="header-avatar" data-bs-toggle="dropdown" aria-label="User Menu">
                    <?php echo htmlspecialchars($initials); ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-header">
                        <strong><?php echo htmlspecialchars($admin_name); ?></strong>
                        <small class="d-block text-muted"><?php echo htmlspecialchars($admin_email); ?></small>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="settings.php"><i class="fas fa-user me-2"></i> Profile</a></li>
                    <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i> Settings</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </header>

    <!-- Page Content -->
    <div class="page-content">
