<?php
$page_title = 'Dashboard';
require_once 'header.php';

// Initialize stats
$stats = [
    'today_orders' => 0,
    'today_revenue' => 0,
    'total_orders' => 0,
    'total_revenue' => 0,
    'total_customers' => 0,
    'total_tables' => 0,
    'occupied_tables' => 0,
    'low_stock' => 0,
    'total_staff' => 0,
    'today_avg_order' => 0,
    'pending_orders' => 0
];

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

// Safely get statistics
$queries = [
    'today_orders' => "SELECT COUNT(*) as count, COALESCE(SUM(grand_total),0) as total, COALESCE(AVG(grand_total),0) as avg FROM orders WHERE DATE(created_at) = '$today'",
    'yesterday_orders' => "SELECT COUNT(*) as count, COALESCE(SUM(grand_total),0) as total FROM orders WHERE DATE(created_at) = '$yesterday'",
    'total_orders' => "SELECT COUNT(*) as count FROM orders",
    'total_revenue' => "SELECT COALESCE(SUM(grand_total),0) as total FROM orders WHERE payment_status = 'Paid'",
    'total_customers' => "SELECT COUNT(*) as count FROM customers",
    'total_tables' => "SELECT COUNT(*) as count FROM restaurant_tables",
    'occupied_tables' => "SELECT COUNT(*) as count FROM restaurant_tables WHERE status = 'Occupied'",
    'low_stock' => "SELECT COUNT(*) as count FROM inventory WHERE status IN ('Low Stock','Out of Stock')",
    'total_staff' => "SELECT COUNT(*) as count FROM staff WHERE status = 'Active'",
    'pending_orders' => "SELECT COUNT(*) as count FROM orders WHERE status IN ('Pending','Preparing')"
];

foreach ($queries as $key => $sql) {
    try {
        $result = $conn->query($sql);
        if ($result && $row = $result->fetch_assoc()) {
            if ($key == 'today_orders') {
                $stats['today_orders'] = $row['count'] ?? 0;
                $stats['today_revenue'] = $row['total'] ?? 0;
                $stats['today_avg_order'] = $row['avg'] ?? 0;
            } elseif ($key == 'yesterday_orders') {
                $stats['yesterday_orders'] = $row['count'] ?? 0;
                $stats['yesterday_revenue'] = $row['total'] ?? 0;
            } else {
                $stats[$key] = $row['count'] ?? $row['total'] ?? 0;
            }
        }
    } catch (Exception $e) {}
}

// Calculate trends
$order_trend = $stats['yesterday_orders'] > 0 
    ? round((($stats['today_orders'] - $stats['yesterday_orders']) / $stats['yesterday_orders']) * 100, 1) 
    : 0;
$revenue_trend = $stats['yesterday_revenue'] > 0 
    ? round((($stats['today_revenue'] - $stats['yesterday_revenue']) / $stats['yesterday_revenue']) * 100, 1) 
    : 0;

// Recent Orders
$recent_orders = null;
try {
    $recent_orders = $conn->query("SELECT o.*, c.name as customer_name, t.table_no 
        FROM orders o 
        LEFT JOIN customers c ON o.customer_id = c.id 
        LEFT JOIN restaurant_tables t ON o.table_id = t.id 
        ORDER BY o.created_at DESC LIMIT 8");
} catch (Exception $e) { $recent_orders = null; }

// Top Selling Items
$top_items = null;
try {
    $top_items = $conn->query("SELECT m.food_name, SUM(oi.qty) as total_qty, SUM(oi.total) as total_revenue
        FROM order_items oi
        JOIN menu m ON oi.menu_id = m.id
        GROUP BY oi.menu_id
        ORDER BY total_qty DESC LIMIT 5");
} catch (Exception $e) { $top_items = null; }

// Weekly Sales Data
$weekly_sales = [];
$chart_labels = [];
$chart_data = [];
try {
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $day_name = date('D', strtotime($date));
        $result = $conn->query("SELECT COALESCE(SUM(grand_total),0) as total FROM orders WHERE DATE(created_at) = '$date' AND payment_status = 'Paid'");
        if ($result && $row = $result->fetch_assoc()) {
            $weekly_sales[$day_name] = $row['total'];
        }
    }
    $chart_labels = array_keys($weekly_sales);
    $chart_data = array_values($weekly_sales);
} catch (Exception $e) {
    $chart_labels = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
    $chart_data = [0,0,0,0,0,0,0];
}

// Order Status Distribution
$status_counts = [];
try {
    $status_result = $conn->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
    if ($status_result) {
        while ($row = $status_result->fetch_assoc()) {
            $status_counts[$row['status']] = $row['count'];
        }
    }
} catch (Exception $e) {
    $status_counts = ['Pending' => 0, 'Completed' => 0];
}

$status_labels = array_keys($status_counts);
$status_values = array_values($status_counts);

// Quick Actions
$quick_actions = [
    ['orders.php?action=new', 'fas fa-plus', 'New Order', 'primary'],
    ['customers.php', 'fas fa-user-plus', 'Add Customer', 'success'],
    ['tables.php', 'fas fa-chair', 'Manage Tables', 'info'],
    ['menu.php', 'fas fa-utensils', 'Add Menu Item', 'warning'],
    ['inventory.php', 'fas fa-boxes', 'Inventory', 'danger'],
    ['reports.php', 'fas fa-chart-line', 'Reports', 'secondary'],
];
?>

<!-- Quick Actions -->
<div class="row g-3 mb-4 stagger-children">
    <?php foreach ($quick_actions as $action): ?>
    <div class="col-6 col-md-4 col-lg-2">
        <a href="<?php echo $action[0]; ?>" class="quick-action text-decoration-none">
            <i class="fas <?php echo $action[1]; ?> text-<?php echo $action[3]; ?>"></i>
            <span><?php echo $action[2]; ?></span>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4 stagger-children">
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card primary">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted text-uppercase mb-1 small fw-bold">Today's Orders</h6>
                    <h3 class="mb-0 fw-bold"><?php echo number_format($stats['today_orders']); ?></h3>
                    <small class="text-muted">Revenue: <?php echo format_currency($stats['today_revenue']); ?></small>
                    <?php if ($order_trend != 0): ?>
                    <div class="mt-1">
                        <span class="stat-trend <?php echo $order_trend >= 0 ? 'up' : 'down'; ?>">
                            <i class="fas fa-<?php echo $order_trend >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                            <?php echo abs($order_trend); ?>%
                        </span>
                        <small class="text-muted">vs yesterday</small>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="stat-icon primary">
                    <i class="fas fa-receipt"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card success">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted text-uppercase mb-1 small fw-bold">Total Revenue</h6>
                    <h3 class="mb-0 fw-bold"><?php echo format_currency($stats['total_revenue']); ?></h3>
                    <small class="text-muted">All time earnings</small>
                    <?php if ($revenue_trend != 0): ?>
                    <div class="mt-1">
                        <span class="stat-trend <?php echo $revenue_trend >= 0 ? 'up' : 'down'; ?>">
                            <i class="fas fa-<?php echo $revenue_trend >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                            <?php echo abs($revenue_trend); ?>%
                        </span>
                        <small class="text-muted">vs yesterday</small>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="stat-icon success">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card info">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted text-uppercase mb-1 small fw-bold">Total Customers</h6>
                    <h3 class="mb-0 fw-bold"><?php echo number_format($stats['total_customers']); ?></h3>
                    <small class="text-muted">Registered customers</small>
                </div>
                <div class="stat-icon info">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card warning">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="text-muted text-uppercase mb-1 small fw-bold">Tables</h6>
                    <h3 class="mb-0 fw-bold"><?php echo $stats['occupied_tables']; ?>/<?php echo $stats['total_tables']; ?></h3>
                    <small class="text-muted">Occupied / Total</small>
                    <div class="mt-1">
                        <span class="badge badge-soft-<?php echo $stats['pending_orders'] > 0 ? 'warning' : 'success'; ?>">
                            <?php echo $stats['pending_orders']; ?> pending orders
                        </span>
                    </div>
                </div>
                <div class="stat-icon warning">
                    <i class="fas fa-chair"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Sales Chart -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-chart-bar text-primary me-2"></i>Weekly Sales</h5>
                <a href="reports.php" class="btn btn-sm btn-outline-primary">View Reports</a>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <!-- Order Status & Quick Stats -->
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-pie-chart text-success me-2"></i>Order Status</h5>
            </div>
            <div class="card-body">
                <div class="chart-container" style="height:220px;">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted"><i class="fas fa-exclamation-triangle text-warning me-2"></i>Low Stock Items</span>
                    <span class="badge bg-warning text-dark"><?php echo $stats['low_stock']; ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted"><i class="fas fa-user-check text-info me-2"></i>Active Staff</span>
                    <span class="badge bg-info"><?php echo $stats['total_staff']; ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Orders -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-clock text-info me-2"></i>Recent Orders</h5>
                <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Table</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>
                            <?php while($order = $recent_orders->fetch_assoc()): ?>
                            <tr class="fade-in">
                                <td><strong>#<?php echo str_pad($order['id'], 4, '0', STR_PAD_LEFT); ?></strong></td>
                                <td><?php echo htmlspecialchars($order['customer_name'] ?? 'Walk-in'); ?></td>
                                <td><?php echo $order['table_no'] ?? 'N/A'; ?></td>
                                <td><strong><?php echo format_currency($order['grand_total'] ?? 0); ?></strong></td>
                                <td>
                                    <span class="badge <?php echo get_status_badge_class($order['status']); ?>">
                                        <?php echo $order['status']; ?>
                                    </span>
                                </td>
                                <td class="text-muted small"><?php echo format_datetime($order['created_at'], 'h:i A'); ?></td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">No orders yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <!-- Top Selling Items -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-fire text-danger me-2"></i>Top Selling Items</h5>
            </div>
            <div class="card-body">
                <?php if ($top_items && $top_items->num_rows > 0): ?>
                <?php while($item = $top_items->fetch_assoc()): ?>
                <div class="d-flex align-items-center mb-3 pb-3 border-bottom fade-in">
                    <div class="flex-shrink-0">
                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" style="width:45px;height:45px;">
                            <i class="fas fa-utensils text-primary"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-1"><?php echo htmlspecialchars($item['food_name']); ?></h6>
                        <small class="text-muted"><?php echo $item['total_qty']; ?> sold · <?php echo format_currency($item['total_revenue']); ?></small>
                    </div>
                    <div class="flex-shrink-0">
                        <span class="badge badge-soft-primary"><?php echo $item['total_qty']; ?></span>
                    </div>
                </div>
                <?php endwhile; ?>
                <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h5>No sales data yet</h5>
                    <p>Orders will appear here once customers start ordering.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$chart_labels_json = json_encode($chart_labels);
$chart_data_json = json_encode($chart_data);
$status_labels_json = json_encode($status_labels);
$status_values_json = json_encode($status_values);

$extra_js = "<script>
    // Sales Chart
    const salesCtx = document.getElementById('salesChart');
    if (salesCtx) {
        new Chart(salesCtx.getContext('2d'), {
            type: 'line',
            data: {
                labels: " . $chart_labels_json . ",
                datasets: [{
                    label: 'Revenue ($)',
                    data: " . $chart_data_json . ",
                    borderColor: '#4e73df',
                    backgroundColor: 'rgba(78, 115, 223, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 5,
                    pointBackgroundColor: '#4e73df',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { 
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#2d3748',
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return '$' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        grid: { borderDash: [4, 4], color: '#eaecf4' },
                        ticks: {
                            callback: function(value) {
                                return '$' + value;
                            }
                        }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // Status Chart
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        new Chart(statusCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: " . $status_labels_json . ",
                datasets: [{
                    data: " . $status_values_json . ",
                    backgroundColor: ['#f6c23e', '#36b9cc', '#4e73df', '#1cc88a', '#e74a3b', '#858796'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: { 
                    legend: { 
                        position: 'bottom', 
                        labels: { 
                            boxWidth: 12,
                            padding: 15,
                            font: { size: 11 }
                        } 
                    }
                }
            }
        });
    }
</script>";

require_once 'footer.php';
?>