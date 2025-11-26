<?php
require_once '../config/database.php';
require_once '../config/session.php';
requireAdminLogin();

$conn = getDBConnection();

// Statistics
$stats = [
    'events' => 0,
    'tickets' => 0,
    'transactions' => 0,
    'revenue' => 0,
    'users' => 0
];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM events WHERE status = 'active'");
$stmt->execute();
$stats['events'] = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM tickets WHERE status = 'active'");
$stmt->execute();
$stats['tickets'] = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM transactions");
$stmt->execute();
$stats['transactions'] = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);

$stmt = $conn->prepare("SELECT SUM(total_amount) as total FROM transactions WHERE status IN ('paid', 'completed')");
$stmt->execute();
$stats['revenue'] = (float)($stmt->get_result()->fetch_assoc()['total'] ?? 0);

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users");
$stmt->execute();
$stats['users'] = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);

// Recent transactions
$stmt = $conn->prepare("
    SELECT t.*, u.full_name, u.email, e.title as event_title
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    JOIN transaction_items ti ON t.id = ti.transaction_id
    JOIN tickets tk ON ti.ticket_id = tk.id
    JOIN events e ON tk.event_id = e.id
    WHERE e.status = 'active'
    ORDER BY t.created_at DESC
    LIMIT 5
");
$stmt->execute();
$recent_transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Top events by revenue
$stmt = $conn->prepare("
    SELECT e.title, SUM(ti.subtotal) as revenue, COUNT(ti.id) as tickets_sold
    FROM events e
    JOIN tickets t ON e.id = t.event_id
    JOIN transaction_items ti ON t.id = ti.ticket_id
    WHERE e.status = 'active'
    GROUP BY e.id
    ORDER BY revenue DESC
    LIMIT 5
");
$stmt->execute();
$top_events = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Sample activity log
$activities = [
    ['user' => 'Admin Super', 'action' => 'menambahkan event', 'target' => 'Java Jazz Festival 2025', 'time' => '2 jam lalu'],
    ['user' => 'Admin Finance', 'action' => 'memverifikasi pembayaran', 'target' => '#TX-8812AB', 'time' => '4 jam lalu'],
    ['user' => 'Admin Support', 'action' => 'membatalkan transaksi', 'target' => '#TX-8801XY', 'time' => '1 hari lalu'],
    ['user' => 'Sistem', 'action' => 'backup database harian', 'target' => 'berhasil', 'time' => '6 jam lalu'],
];

$page_title = 'Dashboard • Viagogo Admin';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<style>
:root {
    --primary: #4f46e5;
    --primary-light: #7e22ce;
    --success: #10b981;
    --warning: #f59e0b;
    --danger: #ef4444;
    --gray-100: #f8fafc;
    --gray-200: #e2e8f0;
    --gray-700: #334155;
    --gray-800: #1e293b;
}

/* Dark Mode */
[data-theme="dark"] {
    --gray-100: #1e293b;
    --gray-200: #334155;
    --gray-700: #e2e8f0;
    --gray-800: #f1f5f9;
    background-color: #0f172a !important;
    color: #e2e8f0;
}

.admin-content {
    background: var(--gray-100);
    min-height: 100vh;
    padding: 1.5rem 1rem;
    transition: background-color 0.3s ease;
}

/* Animated Gradient Background */
@keyframes gradientBG {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

.stats-card {
    background: linear-gradient(135deg, #ffffff 0%, #f9fafb 100%);
    border-radius: 24px;
    padding: 2rem;
    box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
    position: relative;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border: 1px solid var(--gray-200);
}
[data-theme="dark"] .stats-card {
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    border-color: #334155;
}

.stats-card::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(79, 70, 229, 0.1) 0%, transparent 70%);
    transform: rotate(30deg);
    z-index: 0;
}
.stats-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px -10px rgba(79, 70, 229, 0.25);
}

.stats-content {
    position: relative;
    z-index: 1;
}
.stats-icon {
    width: 64px;
    height: 64px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1.25rem;
    font-size: 1.75rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
.icon-events { background: rgba(79, 70, 229, 0.15); color: #4f46e5; }
.icon-tickets { background: rgba(16, 185, 129, 0.15); color: #10b981; }
.icon-transactions { background: rgba(245, 158, 11, 0.15); color: #f59e0b; }
.icon-revenue { background: rgba(59, 130, 246, 0.15); color: #3b82f6; }
.icon-users { background: rgba(139, 92, 246, 0.15); color: #8b5cf6; }

.stats-title {
    font-size: 0.95rem;
    color: #64748b;
    font-weight: 600;
    margin-bottom: 0.5rem;
}
[data-theme="dark"] .stats-title { color: #94a3b8; }

.stats-value {
    font-size: 2.25rem;
    font-weight: 800;
    color: var(--gray-800);
    margin-bottom: 0.5rem;
    line-height: 1.2;
}
[data-theme="dark"] .stats-value { color: #f1f5f9; }

.stats-trend {
    display: flex;
    align-items: center;
    gap: 0.3rem;
    font-weight: 600;
}
.trend-up { color: #16a34a; }
.trend-down { color: #ef4444; }

/* Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

/* Header */
.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1rem;
}
.dashboard-title h1 {
    font-weight: 800;
    font-size: 1.8rem;
    color: var(--gray-800);
}
[data-theme="dark"] .dashboard-title h1 { color: #f1f5f9; }
.theme-toggle {
    background: var(--gray-200);
    width: 52px;
    height: 26px;
    border-radius: 50px;
    position: relative;
    cursor: pointer;
    display: flex;
    align-items: center;
    padding: 2px;
    transition: all 0.3s ease;
}
.theme-toggle::before {
    content: '';
    position: absolute;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: white;
    transition: all 0.3s ease;
}
[data-theme="dark"] .theme-toggle { background: #334155; }
[data-theme="dark"] .theme-toggle::before { transform: translateX(26px); background: #f1f5f9; }

/* Chart */
.chart-card {
    background: white;
    border-radius: 24px;
    padding: 2rem;
    box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
    border: 1px solid var(--gray-200);
}
[data-theme="dark"] .chart-card {
    background: #1e293b;
    border-color: #334155;
}

/* Recent Transactions */
.recent-card,
.activity-card {
    background: white;
    border-radius: 24px;
    padding: 2rem;
    box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
    border: 1px solid var(--gray-200);
    height: 100%;
}
[data-theme="dark"] .recent-card,
[data-theme="dark"] .activity-card {
    background: #1e293b;
    border-color: #334155;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}
.card-title {
    font-weight: 700;
    font-size: 1.35rem;
    color: var(--gray-800);
}
[data-theme="dark"] .card-title { color: #f1f5f9; }
.view-link {
    color: #7e22ce;
    text-decoration: none;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.3rem;
}
.view-link:hover { text-decoration: underline; }

/* Transaction Item */
.transaction-item {
    display: grid;
    grid-template-columns: 36px 1fr auto;
    gap: 1rem;
    padding: 1.25rem 0;
    border-bottom: 1px solid var(--gray-200);
}
[data-theme="dark"] .transaction-item { border-color: #334155; }
.transaction-item:last-child { border-bottom: none; }
.avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #7e22ce;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 0.85rem;
    flex-shrink: 0;
}
.transaction-main {
    overflow: hidden;
}
.transaction-name {
    font-weight: 600;
    color: var(--gray-800);
    margin-bottom: 0.25rem;
}
[data-theme="dark"] .transaction-name { color: #e2e8f0; }
.transaction-event {
    font-size: 0.85rem;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
[data-theme="dark"] .transaction-event { color: #94a3b8; }
.transaction-amount {
    font-weight: 700;
    color: var(--gray-800);
    text-align: right;
}
[data-theme="dark"] .transaction-amount { color: #f1f5f9; }

/* Mini Bar Chart */
.mini-bar {
    height: 6px;
    background: #e2e8f0;
    border-radius: 3px;
    margin-top: 0.5rem;
    overflow: hidden;
}
[data-theme="dark"] .mini-bar { background: #334155; }
.mini-fill {
    height: 100%;
    background: linear-gradient(90deg, #4f46e5, #7e22ce);
    border-radius: 3px;
}

/* Activity Timeline */
.timeline-item {
    display: flex;
    gap: 1rem;
    padding: 1rem 0;
    position: relative;
}
.timeline-item:not(:last-child)::before {
    content: '';
    position: absolute;
    left: 18px;
    top: 32px;
    bottom: -12px;
    width: 2px;
    background: var(--gray-200);
}
[data-theme="dark"] .timeline-item:not(:last-child)::before { background: #334155; }
.timeline-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #4f46e5;
    margin-top: 10px;
}
.timeline-content h6 {
    font-weight: 600;
    color: var(--gray-800);
    margin-bottom: 0.25rem;
}
[data-theme="dark"] .timeline-content h6 { color: #e2e8f0; }
.timeline-content p {
    font-size: 0.85rem;
    color: #64748b;
    margin: 0;
}
[data-theme="dark"] .timeline-content p { color: #94a3b8; }
.timeline-time {
    font-size: 0.75rem;
    color: #94a3b8;
}
[data-theme="dark"] .timeline-time { color: #64748b; }

/* Floating Action Button */
.fab {
    position: fixed;
    bottom: 2rem;
    right: 2rem;
    width: 56px;
    height: 56px;
    border-radius: 50%;
    background: linear-gradient(135deg, #4f46e5, #7e22ce);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 6px 20px rgba(79, 70, 229, 0.4);
    font-size: 1.25rem;
    cursor: pointer;
    z-index: 1000;
    transition: all 0.3s ease;
}
.fab:hover {
    transform: scale(1.1) rotate(90deg);
    box-shadow: 0 8px 25px rgba(79, 70, 229, 0.6);
}

/* Map Placeholder */
.map-placeholder {
    background: linear-gradient(45deg, #f1f5f9, #e2e8f0);
    border-radius: 20px;
    height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #64748b;
    font-weight: 500;
}
[data-theme="dark"] .map-placeholder {
    background: linear-gradient(45deg, #0f172a, #1e293b);
    color: #94a3b8;
}

/* Responsive */
@media (max-width: 991px) {
    .dashboard-header {
        flex-direction: column;
        align-items: flex-start;
    }
}
@media (max-width: 767px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    .fab {
        bottom: 1.5rem;
        right: 1.5rem;
    }
}
</style>

<div class="col-md-9 ms-sm-auto col-lg-10 admin-content">
    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="dashboard-title">
            <h1><i class="bi bi-speedometer2 me-3 text-primary"></i> Dashboard Admin</h1>
            <p class="text-muted mb-0">Selamat datang kembali, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
        </div>
        <div class="theme-toggle" id="themeToggle" title="Ganti tema">
            <i class="bi bi-sun-fill"></i>
            <i class="bi bi-moon-fill"></i>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stats-card">
            <div class="stats-content">
                <div class="stats-icon icon-events">
                    <i class="bi bi-calendar-event"></i>
                </div>
                <div class="stats-title">TOTAL EVENT</div>
                <div class="stats-value" id="stat-events"><?php echo number_format($stats['events']); ?></div>
                <div class="stats-trend trend-up">
                    <i class="bi bi-arrow-up"></i> 12% ↑
                </div>
            </div>
        </div>
        
        <div class="stats-card">
            <div class="stats-content">
                <div class="stats-icon icon-tickets">
                    <i class="bi bi-ticket-perforated"></i>
                </div>
                <div class="stats-title">TIKET TERJUAL</div>
                <div class="stats-value" id="stat-tickets"><?php echo number_format($stats['tickets']); ?></div>
                <div class="stats-trend trend-up">
                    <i class="bi bi-arrow-up"></i> 8% ↑
                </div>
            </div>
        </div>
        
        <div class="stats-card">
            <div class="stats-content">
                <div class="stats-icon icon-transactions">
                    <i class="bi bi-receipt"></i>
                </div>
                <div class="stats-title">TRANSAKSI</div>
                <div class="stats-value" id="stat-transactions"><?php echo number_format($stats['transactions']); ?></div>
                <div class="stats-trend trend-up">
                    <i class="bi bi-arrow-up"></i> 5% ↑
                </div>
            </div>
        </div>
        
        <div class="stats-card">
            <div class="stats-content">
                <div class="stats-icon icon-revenue">
                    <i class="bi bi-currency-dollar"></i>
                </div>
                <div class="stats-title">PENDAPATAN</div>
                <div class="stats-value text-success" id="stat-revenue">
                    Rp <?php echo number_format($stats['revenue'], 0, ',', '.'); ?>
                </div>
                <div class="stats-trend trend-up">
                    <i class="bi bi-arrow-up"></i> 15% ↑
                </div>
            </div>
        </div>
        
        <div class="stats-card">
            <div class="stats-content">
                <div class="stats-icon icon-users">
                    <i class="bi bi-people"></i>
                </div>
                <div class="stats-title">TOTAL USER</div>
                <div class="stats-value" id="stat-users"><?php echo number_format($stats['users']); ?></div>
                <div class="stats-trend trend-up">
                    <i class="bi bi-arrow-up"></i> 20% ↑
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Column -->
        <div class="col-xl-8">
            <!-- Revenue Chart -->
            <div class="chart-card mb-4">
                <div class="card-header">
                    <h2 class="card-title">Pendapatan & Pertumbuhan</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-outline-secondary">7 Hari</button>
                        <button class="btn btn-sm btn-outline-secondary">30 Hari</button>
                        <button class="btn btn-sm btn-primary">Export</button>
                    </div>
                </div>
                <div class="d-flex justify-content-center">
                    <div class="map-placeholder">
                        <i class="bi bi-geo-alt me-2"></i> Peta Lokasi Event Populer (Coming Soon)
                    </div>
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="recent-card">
                <div class="card-header">
                    <h2 class="card-title">Transaksi Terbaru</h2>
                    <a href="/viagogo/admin/transactions.php" class="view-link">
                        Lihat Semua <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
                
                <div class="list-group list-group-flush">
                    <?php if (!empty($recent_transactions)): ?>
                        <?php foreach (array_slice($recent_transactions, 0, 5) as $txn): 
                            $initial = strtoupper(substr($txn['full_name'], 0, 1));
                            $status_class = match($txn['status']) {
                                'completed' => 'text-success',
                                'paid' => 'text-info',
                                'pending' => 'text-warning',
                                'cancelled' => 'text-danger',
                                default => 'text-secondary'
                            };
                        ?>
                            <div class="transaction-item">
                                <div class="avatar"><?php echo $initial; ?></div>
                                <div class="transaction-main">
                                    <div class="transaction-name"><?php echo htmlspecialchars($txn['full_name']); ?></div>
                                    <div class="transaction-event"><?php echo htmlspecialchars($txn['event_title']); ?></div>
                                    <div class="mini-bar">
                                        <div class="mini-fill" style="width: <?php echo rand(40,100); ?>%;"></div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="transaction-amount <?php echo $status_class; ?>">
                                        Rp <?php echo number_format($txn['total_amount'], 0, ',', '.'); ?>
                                    </div>
                                    <small class="text-muted"><?php echo date('d M', strtotime($txn['created_at'])); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-receipt-x fs-1 text-muted mb-3 d-block"></i>
                            <p class="text-muted">Belum ada transaksi baru.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-xl-4">
            <!-- Top Events -->
            <div class="recent-card mb-4">
                <div class="card-header">
                    <h2 class="card-title">Event Terlaris</h2>
                </div>
                <div class="list-group list-group-flush">
                    <?php if (!empty($top_events)): ?>
                        <?php foreach ($top_events as $i => $event): 
                            $percent = min(100, ($event['revenue'] / ($top_events[0]['revenue'] ?: 1)) * 100);
                        ?>
                            <div class="transaction-item">
                                <div class="avatar bg-primary"><?php echo $i+1; ?></div>
                                <div class="transaction-main">
                                    <div class="transaction-name"><?php echo htmlspecialchars(substr($event['title'], 0, 25) . (strlen($event['title']) > 25 ? '...' : '')); ?></div>
                                    <small class="text-muted"><?php echo number_format($event['tickets_sold']); ?> tiket terjual</small>
                                    <div class="mini-bar">
                                        <div class="mini-fill" style="width: <?php echo $percent; ?>%;"></div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="transaction-amount text-success">
                                        Rp <?php echo number_format($event['revenue'], 0, ',', '.'); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-3 text-center">
                            <p class="text-muted mb-0">Belum ada data penjualan.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Activity Log -->
            <div class="activity-card">
                <div class="card-header">
                    <h2 class="card-title">Aktivitas Terbaru</h2>
                </div>
                <div class="list-group list-group-flush">
                    <?php foreach ($activities as $act): ?>
                        <div class="timeline-item">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <h6><?php echo htmlspecialchars($act['user']); ?></h6>
                                <p>
                                    <?php echo htmlspecialchars($act['action']); ?> 
                                    <strong><?php echo htmlspecialchars($act['target']); ?></strong>
                                </p>
                                <small class="timeline-time"><?php echo $act['time']; ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Floating Action Button -->
<a href="/viagogo/admin/events/create.php" class="fab" title="Tambah Event Baru">
    <i class="bi bi-plus-lg"></i>
</a>

<!-- CountUp.js -->
<script src="https://cdn.jsdelivr.net/npm/countup.js@2.0.8/dist/countUp.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Theme Toggle
    const themeToggle = document.getElementById('themeToggle');
    const currentTheme = localStorage.getItem('theme') || 'light';
    
    if (currentTheme === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
        themeToggle.innerHTML = '<i class="bi bi-sun-fill text-yellow-300"></i>';
    }

    themeToggle.addEventListener('click', function() {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        document.documentElement.setAttribute('data-theme', isDark ? 'light' : 'dark');
        localStorage.setItem('theme', isDark ? 'light' : 'dark');
        
        themeToggle.innerHTML = isDark 
            ? '<i class="bi bi-moon-fill text-indigo-300"></i>' 
            : '<i class="bi bi-sun-fill text-yellow-300"></i>';
    });

    // Animated Counters
    const animateCounter = (elementId, endVal) => {
        const element = document.getElementById(elementId);
        if (element) {
            const countUp = new CountUp(elementId, endVal, {
                duration: 2,
                separator: '.',
                decimal: ',',
                prefix: elementId === 'stat-revenue' ? 'Rp ' : ''
            });
            const observer = new IntersectionObserver((entries) => {
                if (entries[0].isIntersecting) {
                    countUp.start();
                    observer.disconnect();
                }
            }, { threshold: 0.1 });
            observer.observe(element);
        }
    };

    // Animate stats
    animateCounter('stat-events', <?php echo $stats['events']; ?>);
    animateCounter('stat-tickets', <?php echo $stats['tickets']; ?>);
    animateCounter('stat-transactions', <?php echo $stats['transactions']; ?>);
    animateCounter('stat-revenue', <?php echo $stats['revenue']; ?>);
    animateCounter('stat-users', <?php echo $stats['users']; ?>);
});
</script>

<?php
if ($conn instanceof mysqli) $conn->close();
?>

<?php require_once 'includes/footer.php'; ?>