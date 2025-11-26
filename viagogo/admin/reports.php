<?php
require_once '../config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$conn = getDBConnection();

// Get filter parameters
$period = $_GET['period'] ?? 'monthly'; // daily, monthly
$month = $_GET['month'] ?? date('Y-m');
$date = $_GET['date'] ?? date('Y-m-d');

// Get transaction statistics
$stats = [];

// Total revenue
$revenue_query = "SELECT SUM(total_amount) as total FROM transactions WHERE status IN ('paid', 'completed')";
$revenue_result = $conn->query($revenue_query);
$stats['total_revenue'] = $revenue_result->fetch_assoc()['total'] ?? 0;

// Total transactions
$trans_query = "SELECT COUNT(*) as total FROM transactions WHERE status IN ('paid', 'completed')";
$trans_result = $conn->query($trans_query);
$stats['total_transactions'] = $trans_result->fetch_assoc()['total'] ?? 0;

// Get chart data
$chart_data = [];
$chart_labels = [];
$chart_values = [];

if ($period === 'daily') {
    // Daily data for selected month
    $query = "SELECT DATE(created_at) as date, SUM(total_amount) as total 
              FROM transactions 
              WHERE status IN ('paid', 'completed') 
              AND DATE_FORMAT(created_at, '%Y-%m') = ?
              GROUP BY DATE(created_at)
              ORDER BY date ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $month);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $chart_labels[] = date('d M', strtotime($row['date']));
        $chart_values[] = floatval($row['total']);
    }
} else {
    // Monthly data for last 12 months
    $query = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(total_amount) as total 
              FROM transactions 
              WHERE status IN ('paid', 'completed') 
              AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
              GROUP BY DATE_FORMAT(created_at, '%Y-%m')
              ORDER BY month ASC";
    $result = $conn->query($query);
    
    while ($row = $result->fetch_assoc()) {
        $chart_labels[] = date('M Y', strtotime($row['month'] . '-01'));
        $chart_values[] = floatval($row['total']);
    }
}

// Get recent transactions
$recent_query = "SELECT t.*, u.full_name, u.email 
                 FROM transactions t 
                 JOIN users u ON t.user_id = u.id 
                 WHERE t.status IN ('paid', 'completed')
                 ORDER BY t.created_at DESC 
                 LIMIT 10";
$recent_result = $conn->query($recent_query);

$page_title = 'Laporan Transaksi';
?>

<div class="col-md-9 ms-sm-auto col-lg-10 admin-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-graph-up"></i> Laporan Transaksi</h2>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="stats-card">
                <h6>Total Pendapatan</h6>
                <div class="stats-number">Rp <?php echo number_format($stats['total_revenue'], 0, ',', '.'); ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="stats-card success">
                <h6>Total Transaksi</h6>
                <div class="stats-number"><?php echo number_format($stats['total_transactions'], 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>
    
    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Periode</label>
                    <select class="form-select" name="period" id="period" onchange="this.form.submit()">
                        <option value="monthly" <?php echo $period === 'monthly' ? 'selected' : ''; ?>>Bulanan</option>
                        <option value="daily" <?php echo $period === 'daily' ? 'selected' : ''; ?>>Harian</option>
                    </select>
                </div>
                <?php if ($period === 'daily'): ?>
                <div class="col-md-4">
                    <label class="form-label">Bulan</label>
                    <input type="month" class="form-control" name="month" value="<?php echo htmlspecialchars($month); ?>" onchange="this.form.submit()">
                </div>
                <?php endif; ?>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary mt-4">Filter</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Chart -->
    <div class="card mb-4">
        <div class="card-header">
            <h5>Grafik Pendapatan <?php echo $period === 'daily' ? 'Harian' : 'Bulanan'; ?></h5>
        </div>
        <div class="card-body">
            <canvas id="revenueChart" height="80"></canvas>
        </div>
    </div>
    
    <!-- Recent Transactions -->
    <div class="card">
        <div class="card-header">
            <h5>Transaksi Terbaru</h5>
        </div>
        <div class="card-body">
            <?php if ($recent_result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Pembeli</th>
                                <th>Total</th>
                                <th>Metode</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($transaction = $recent_result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($transaction['transaction_code']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($transaction['full_name']); ?></td>
                                    <td>Rp <?php echo number_format($transaction['total_amount'], 0, ',', '.'); ?></td>
                                    <td><?php echo htmlspecialchars($transaction['payment_method'] ?? '-'); ?></td>
                                    <td><?php echo date('d M Y H:i', strtotime($transaction['created_at'])); ?></td>
                                    <td>
                                        <a href="/viagogo/admin/transaction_detail.php?id=<?php echo $transaction['id']; ?>" 
                                           class="btn btn-sm btn-primary">
                                            <i class="bi bi-eye"></i> Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted">Belum ada transaksi.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
const ctx = document.getElementById('revenueChart').getContext('2d');
const revenueChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($chart_labels); ?>,
        datasets: [{
            label: 'Pendapatan (Rp)',
            data: <?php echo json_encode($chart_values); ?>,
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return 'Pendapatan: Rp ' + context.parsed.y.toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});
</script>

<?php
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>
</body>
</html>

