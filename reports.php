<?php
$page_title = 'Reports';
require_once 'header.php';

$period = $_GET['period'] ?? 'today';
$report_type = $_GET['type'] ?? 'sales';

switch($period) {
    case 'today': $start = date('Y-m-d'); $end = date('Y-m-d'); break;
    case 'week': $start = date('Y-m-d', strtotime('-7 days')); $end = date('Y-m-d'); break;
    case 'month': $start = date('Y-m-01'); $end = date('Y-m-d'); break;
    case 'year': $start = date('Y-01-01'); $end = date('Y-m-d'); break;
    default: $start = date('Y-m-d'); $end = date('Y-m-d');
}

$chart_labels = [];
$chart_data = [];

$weekly_sales = [];
try {
    $sales_data = $conn->query("SELECT DATE(created_at) as date, COUNT(*) as orders, SUM(grand_total) as revenue FROM orders WHERE DATE(created_at) BETWEEN '$start' AND '$end' AND payment_status='Paid' GROUP BY DATE(created_at) ORDER BY date");
    if ($sales_data && is_object($sales_data)) {
        while($row = $sales_data->fetch_assoc()) {
            $chart_labels[] = date('M d', strtotime($row['date']));
            $chart_data[] = $row['revenue'] ?? 0;
        }
    }
} catch (Exception $e) {}

$top_items = null;
try {
    $top_items = $conn->query("SELECT m.food_name, SUM(oi.qty) as qty, SUM(oi.total) as revenue FROM order_items oi JOIN menu m ON oi.menu_id = m.id JOIN orders o ON oi.order_id = o.id WHERE DATE(o.created_at) BETWEEN '$start' AND '$end' AND o.payment_status='Paid' GROUP BY oi.menu_id ORDER BY qty DESC LIMIT 10");
} catch (Exception $e) {}

$pay_labels = [];
$pay_data = [];
try {
    $payment_methods = $conn->query("SELECT payment_method, COUNT(*) as count, SUM(grand_total) as total FROM orders WHERE DATE(created_at) BETWEEN '$start' AND '$end' AND payment_status='Paid' GROUP BY payment_method");
    if ($payment_methods && is_object($payment_methods)) {
        while($row = $payment_methods->fetch_assoc()) {
            $pay_labels[] = $row['payment_method'];
            $pay_data[] = $row['total'] ?? 0;
        }
    }
} catch (Exception $e) {}

$summary = ['total_orders' => 0, 'total_revenue' => 0, 'avg_order' => 0];
try {
    $summary_result = $conn->query("SELECT COUNT(*) as total_orders, COALESCE(SUM(grand_total),0) as total_revenue, COALESCE(AVG(grand_total),0) as avg_order FROM orders WHERE DATE(created_at) BETWEEN '$start' AND '$end' AND payment_status='Paid'");
    if ($summary_result && $row = $summary_result->fetch_assoc()) { $summary = $row; }
} catch (Exception $e) {}
?>

<div class="card mb-4 fade-in-up">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0"><i class="fas fa-chart-line text-primary me-2"></i>Reports</h5>
        <div class="d-flex gap-2">
            <select class="form-select form-select-sm" onchange="location.href='reports.php?type=<?php echo $report_type; ?>&period='+this.value" style="width:120px;">
                <option value="today" <?php echo $period=='today'?'selected':''; ?>>Today</option>
                <option value="week" <?php echo $period=='week'?'selected':''; ?>>This Week</option>
                <option value="month" <?php echo $period=='month'?'selected':''; ?>>This Month</option>
                <option value="year" <?php echo $period=='year'?'selected':''; ?>>This Year</option>
            </select>
        </div>
    </div>
</div>

<div class="row g-4 mb-4 stagger-children">
    <div class="col-md-4">
        <div class="card stat-card primary">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div><h6 class="text-muted text-uppercase mb-1 small fw-bold">Orders</h6><h3 class="mb-0 fw-bold"><?php echo $summary['total_orders'] ?? 0; ?></h3></div>
                <div class="stat-icon primary"><i class="fas fa-receipt"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card success">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div><h6 class="text-muted text-uppercase mb-1 small fw-bold">Revenue</h6><h3 class="mb-0 fw-bold"><?php echo format_currency($summary['total_revenue'] ?? 0); ?></h3></div>
                <div class="stat-icon success"><i class="fas fa-dollar-sign"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card info">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div><h6 class="text-muted text-uppercase mb-1 small fw-bold">Avg Order</h6><h3 class="mb-0 fw-bold"><?php echo format_currency($summary['avg_order'] ?? 0); ?></h3></div>
                <div class="stat-icon info"><i class="fas fa-chart-bar"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card fade-in-up">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-chart-bar text-primary me-2"></i>Sales Trend</h5></div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="reportChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card fade-in-up">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-credit-card text-success me-2"></i>Payment Methods</h5></div>
            <div class="card-body">
                <div class="chart-container" style="height:250px;">
                    <canvas id="paymentChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4 fade-in-up">
    <div class="card-header"><h5 class="mb-0"><i class="fas fa-fire text-danger me-2"></i>Top Selling Items</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>#</th><th>Item</th><th>Quantity Sold</th><th>Revenue</th></tr></thead>
                <tbody>
                    <?php $rank=1; if ($top_items && is_object($top_items)): while($item = $top_items->fetch_assoc()): ?>
                    <tr class="fade-in"><td><?php echo $rank++; ?></td><td><strong><?php echo htmlspecialchars($item['food_name']); ?></strong></td><td><span class="badge badge-soft-primary"><?php echo $item['qty']; ?></span></td><td><strong><?php echo format_currency($item['revenue']); ?></strong></td></tr>
                    <?php endwhile; endif; ?>
                    <?php if(!$top_items || (is_object($top_items) && $top_items->num_rows == 0)): ?>
                    <tr><td colspan="4" class="text-center py-5">
                        <div class="empty-state">
                            <div class="empty-state-icon"><i class="fas fa-chart-line"></i></div>
                            <h5>No sales data for this period</h5>
                        </div>
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$chart_labels_json = json_encode($chart_labels);
$chart_data_json = json_encode($chart_data);
$pay_labels_json = json_encode($pay_labels);
$pay_data_json = json_encode($pay_data);

$extra_js = "<script>
    new Chart(document.getElementById('reportChart'), {
        type: 'bar',
        data: { labels: " . $chart_labels_json . ", datasets: [{ label: 'Revenue ($)', data: " . $chart_data_json . ", backgroundColor: '#4e73df', borderRadius: 6, barThickness: 30 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { backgroundColor: '#2d3748', padding: 12, cornerRadius: 8, callbacks: { label: function(c) { return '$' + c.parsed.y.toFixed(2); } } } }, scales: { y: { beginAtZero: true, grid: { borderDash: [4,4] }, ticks: { callback: function(v) { return '$' + v; } } }, x: { grid: { display: false } } } }
    });
    new Chart(document.getElementById('paymentChart'), {
        type: 'doughnut',
        data: { labels: " . $pay_labels_json . ", datasets: [{ data: " . $pay_data_json . ", backgroundColor: ['#4e73df','#1cc88a','#f6c23e','#36b9cc','#e74a3b','#858796'], borderWidth: 0, hoverOffset: 4 }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '65%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15, font: { size: 11 } } } } }
    });
</script>";

require_once 'footer.php';
?>