<?php
require_once 'config/database.php';
require_once 'config/session.php';

requireUserLogin();

$transaction_id = $_GET['id'] ?? 0;
$user_id = getCurrentUserId();

if (!$transaction_id || !is_numeric($transaction_id)) {
    $_SESSION['error_message'] = 'Transaksi tidak ditemukan.';
    header('Location: /viagogo/my_tickets.php');
    exit();
}

$conn = getDBConnection();

// Get transaction details WITH user info
$stmt = $conn->prepare("
    SELECT t.*, u.full_name, u.email, u.phone
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    WHERE t.id = ? AND t.user_id = ?
");
$stmt->bind_param("ii", $transaction_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error_message'] = 'Transaksi tidak ditemukan atau bukan milik Anda.';
    header('Location: /viagogo/my_tickets.php');
    exit();
}

$transaction = $result->fetch_assoc();

// Get transaction items WITH event images
$items_stmt = $conn->prepare("
    SELECT ti.*, t.ticket_type, t.description as ticket_desc, 
           e.title as event_title, e.event_date, e.venue, e.city, e.image as event_image
    FROM transaction_items ti
    JOIN tickets t ON ti.ticket_id = t.id
    JOIN events e ON t.event_id = e.id
    WHERE ti.transaction_id = ?
    ORDER BY e.event_date ASC
");
$items_stmt->bind_param("i", $transaction_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();

$items = [];
while ($row = $items_result->fetch_assoc()) {
    $items[] = $row;
}

$page_title = 'Detail Transaksi • ' . htmlspecialchars($transaction['transaction_code']);
include 'includes/header.php';
?>

<style>
.transaction-detail-container {
    padding: 1.5rem 0;
}

/* Status Timeline */
.timeline {
    display: flex;
    justify-content: space-between;
    position: relative;
    margin: 1.5rem 0 2rem;
}
.timeline::before {
    content: '';
    position: absolute;
    top: 20px;
    left: 0;
    right: 0;
    height: 2px;
    background: #e2e8f0;
    z-index: 1;
}
.timeline-step {
    text-align: center;
    position: relative;
    z-index: 2;
    flex: 1;
}
.step-dot {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #e2e8f0;
    margin: 0 auto 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: #718096;
    border: 3px solid white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.step-label {
    font-size: 0.85rem;
    color: #718096;
    font-weight: 500;
}
.step-dot.active {
    background: #4f46e5;
    color: white;
}
.step-dot.completed {
    background: #22c55e;
    color: white;
}
.step-label.active {
    color: #4f46e5;
    font-weight: 600;
}
.step-label.completed {
    color: #16a34a;
    font-weight: 600;
}

/* Digital Ticket */
.digital-ticket {
    background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
    border-radius: 16px;
    padding: 1.75rem;
    color: white;
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}
.digital-ticket::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%);
    transform: rotate(30deg);
}
.ticket-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.25rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}
.ticket-logo {
    font-size: 1.25rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.ticket-code {
    font-family: monospace;
    font-size: 0.9rem;
    background: rgba(255,255,255,0.1);
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
}
.ticket-body {
    text-align: center;
    margin-bottom: 1.5rem;
}
.ticket-event {
    font-size: 1.5rem;
    font-weight: 800;
    margin-bottom: 0.25rem;
    line-height: 1.3;
}
.ticket-date {
    font-size: 1.1rem;
    opacity: 0.9;
    margin-bottom: 0.5rem;
}
.ticket-venue {
    font-size: 0.95rem;
    opacity: 0.8;
}
.ticket-footer {
    display: flex;
    justify-content: space-between;
    padding-top: 1rem;
    border-top: 1px solid rgba(255,255,255,0.1);
    font-size: 0.9rem;
}
.ticket-qrcode {
    width: 90px;
    height: 90px;
    background: rgba(0,0,0,0.2);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    font-size: 0.75rem;
    color: rgba(255,255,255,0.6);
}
.ticket-badge {
    position: absolute;
    top: 16px;
    right: 16px;
    background: #4f46e5;
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.8rem;
    box-shadow: 0 2px 6px rgba(79, 70, 229, 0.3);
}

/* Info Cards */
.info-card {
    border-radius: 16px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    border: none;
    margin-bottom: 1.5rem;
}
.info-card-header {
    background: linear-gradient(135deg, #4f46e5 0%, #7e22ce 100%);
    color: white;
    padding: 1rem 1.5rem;
    border-radius: 16px 16px 0 0;
    font-weight: 600;
}
.info-card-body {
    padding: 1.5rem;
}

/* Event Items */
.event-item {
    display: flex;
    gap: 1rem;
    padding: 1.25rem 0;
    border-bottom: 1px solid #f1f5f9;
}
.event-item:last-child {
    border-bottom: none;
}
.event-image {
    width: 80px;
    height: 80px;
    border-radius: 12px;
    object-fit: cover;
    background: #f1f5f9;
    flex-shrink: 0;
}
.event-info h5 {
    font-weight: 700;
    font-size: 1.1rem;
    color: #2d3748;
    margin-bottom: 0.25rem;
}
.event-meta {
    font-size: 0.85rem;
    color: #718096;
    margin-bottom: 0.5rem;
}
.ticket-type {
    font-weight: 600;
    color: #4f46e5;
}

/* Action Buttons */
.action-btns {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}
.btn-print {
    background: white;
    color: #4a5568;
    border: 1px solid #e2e8f0;
    padding: 0.6rem 1.2rem;
    border-radius: 10px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.2s;
}
.btn-print:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
    transform: translateY(-1px);
}

/* Responsive */
@media (max-width: 767px) {
    .ticket-body { padding: 0 0.5rem; }
    .ticket-event { font-size: 1.3rem; }
    .timeline { flex-direction: column; gap: 1rem; }
    .timeline::before { display: none; }
    .action-btns { flex-direction: column; }
    .btn-print { width: 100%; }
}
</style>

<div class="transaction-detail-container">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="fw-bold text-dark">
                    <i class="bi bi-receipt-cutoff me-2 text-primary"></i> Detail Transaksi
                </h1>
                <p class="text-muted mb-0">#<?php echo htmlspecialchars($transaction['transaction_code']); ?></p>
            </div>
            <a href="/viagogo/my_tickets.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-circle-fill me-2"></i>
                <?php echo htmlspecialchars($_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Status Timeline -->
        <?php 
        $status = $transaction['status'];
        $steps = [
            'pending' => ['label' => 'Menunggu Pembayaran', 'active' => $status === 'pending'],
            'paid' => ['label' => 'Dibayar', 'active' => in_array($status, ['paid', 'completed'])],
            'completed' => ['label' => 'Selesai', 'active' => $status === 'completed'],
        ];
        ?>
        <div class="timeline">
            <?php $i = 1; foreach ($steps as $key => $step): 
                $is_active = $step['active'];
                $is_completed = $status === 'completed' || ($status === 'paid' && $key !== 'completed');
            ?>
                <div class="timeline-step">
                    <div class="step-dot <?php echo $is_completed ? 'completed' : ($is_active ? 'active' : ''); ?>">
                        <?php echo $is_completed ? '✓' : $i; ?>
                    </div>
                    <div class="step-label <?php echo $is_completed ? 'completed' : ($is_active ? 'active' : ''); ?>">
                        <?php echo $step['label']; ?>
                    </div>
                </div>
            <?php $i++; endforeach; ?>
        </div>

        <div class="row g-4">
            <!-- Digital Ticket (Left) -->
            <div class="col-lg-7">
                <?php foreach ($items as $item): 
                    // Ambil hanya 1 tiket untuk preview (jika multi tiket, bisa loop)
                    break;
                endforeach; ?>
                
                <div class="digital-ticket">
                    <div class="ticket-badge">
                        <?php echo htmlspecialchars($items[0]['ticket_type'] ?? 'Tiket'); ?>
                    </div>
                    <div class="ticket-header">
                        <div class="ticket-logo">
                            <i class="bi bi-ticket-perforated"></i> Viagogo
                        </div>
                        <div class="ticket-code">
                            <?php echo substr($transaction['transaction_code'], 0, 8); ?>
                        </div>
                    </div>
                    
                    <div class="ticket-body">
                        <div class="ticket-qrcode">
                            [QR CODE]<br>
                            Scan di Gate
                        </div>
                        <h2 class="ticket-event">
                            <?php echo htmlspecialchars($items[0]['event_title'] ?? $transaction['transaction_code']); ?>
                        </h2>
                        <div class="ticket-date">
                            <i class="bi bi-calendar-event me-1"></i>
                            <?php echo $items ? date('l, d F Y', strtotime($items[0]['event_date'])) : '—'; ?>
                        </div>
                        <div class="ticket-venue">
                            <i class="bi bi-geo-alt me-1"></i>
                            <?php echo $items ? htmlspecialchars($items[0]['venue']) : '—'; ?>
                        </div>
                    </div>
                    
                    <div class="ticket-footer">
                        <div>
                            <div>Pemilik</div>
                            <div><?php echo htmlspecialchars($transaction['full_name']); ?></div>
                        </div>
                        <div class="text-end">
                            <div>Harga</div>
                            <div>Rp <?php echo $items ? number_format($items[0]['price'], 0, ',', '.') : '0'; ?></div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-btns mt-3">
                    <button class="btn-print" onclick="window.print()">
                        <i class="bi bi-printer"></i> Cetak Tiket
                    </button>
                    <a href="/viagogo/my_tickets.php" class="btn btn-outline-primary">
                        <i class="bi bi-ticket-perforated me-1"></i> Lihat Semua Tiket
                    </a>
                </div>
            </div>

            <!-- Info & Items (Right) -->
            <div class="col-lg-5">
                <!-- Transaction Info -->
                <div class="info-card">
                    <div class="info-card-header">
                        <i class="bi bi-info-circle me-2"></i> Informasi Transaksi
                    </div>
                    <div class="info-card-body">
                        <div class="mb-3">
                            <div class="text-muted small">Kode Transaksi</div>
                            <div class="fw-bold">#<?php echo htmlspecialchars($transaction['transaction_code']); ?></div>
                        </div>
                        <div class="mb-3">
                            <div class="text-muted small">Tanggal & Waktu</div>
                            <div>
                                <i class="bi bi-calendar-event me-1"></i>
                                <?php echo date('d M Y', strtotime($transaction['created_at'])); ?><br>
                                <i class="bi bi-clock me-1"></i>
                                <?php echo date('H:i', strtotime($transaction['created_at'])); ?> WIB
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="text-muted small">Status</div>
                            <?php
                            $status_badge = [
                                'pending' => ['text' => 'Menunggu Pembayaran', 'class' => 'warning'],
                                'paid' => ['text' => 'Sudah Dibayar', 'class' => 'info'],
                                'cancelled' => ['text' => 'Dibatalkan', 'class' => 'danger'],
                                'completed' => ['text' => 'Selesai', 'class' => 'success'],
                            ];
                            $badge = $status_badge[$status] ?? ['text' => 'Tidak Diketahui', 'class' => 'secondary'];
                            ?>
                            <span class="badge bg-<?php echo $badge['class']; ?> px-3 py-2">
                                <?php echo $badge['text']; ?>
                            </span>
                        </div>
                        <div class="mb-3">
                            <div class="text-muted small">Metode Pembayaran</div>
                            <div><?php echo htmlspecialchars($transaction['payment_method'] ?? '—'); ?></div>
                        </div>
                        <div>
                            <div class="text-muted small">Total Bayar</div>
                            <div class="h4 text-success fw-bold">
                                Rp <?php echo number_format($transaction['total_amount'], 0, ',', '.'); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Buyer Info -->
                <div class="info-card">
                    <div class="info-card-header">
                        <i class="bi bi-person me-2"></i> Informasi Pembeli
                    </div>
                    <div class="info-card-body">
                        <div class="mb-2">
                            <strong><?php echo htmlspecialchars($transaction['full_name']); ?></strong>
                        </div>
                        <div class="text-muted small">
                            <i class="bi bi-envelope me-1"></i> <?php echo htmlspecialchars($transaction['email']); ?><br>
                            <i class="bi bi-telephone me-1"></i> <?php echo htmlspecialchars($transaction['phone'] ?? '—'); ?>
                        </div>
                    </div>
                </div>

                <!-- Ticket Items -->
                <?php if (!empty($items)): ?>
                    <div class="info-card">
                        <div class="info-card-header">
                            <i class="bi bi-ticket-detailed me-2"></i> Detail Tiket
                        </div>
                        <div class="info-card-body">
                            <?php foreach ($items as $item): ?>
                                <div class="event-item">
                                    <div class="event-image">
                                        <?php if (!empty($item['event_image'])): ?>
                                            <img src="/viagogo/uploads/<?php echo htmlspecialchars($item['event_image']); ?>" 
                                                 class="w-100 h-100" 
                                                 style="border-radius:12px; object-fit:cover;"
                                                 onerror="this.src='/viagogo/assets/img/placeholder-event.jpg';">
                                        <?php else: ?>
                                            <div class="w-100 h-100 bg-light rounded d-flex align-items-center justify-content-center">
                                                <i class="bi bi-music-note text-muted" style="font-size: 1.5rem;"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="event-info">
                                        <h5><?php echo htmlspecialchars($item['event_title']); ?></h5>
                                        <div class="event-meta">
                                            <i class="bi bi-calendar-event me-1"></i>
                                            <?php echo date('d M Y', strtotime($item['event_date'])); ?>
                                        </div>
                                        <div class="event-meta">
                                            <i class="bi bi-geo-alt me-1"></i>
                                            <?php echo htmlspecialchars($item['city']); ?>
                                        </div>
                                        <div class="mt-2">
                                            <span class="ticket-type"><?php echo htmlspecialchars($item['ticket_type']); ?></span>
                                            <span class="badge bg-primary ms-2">x<?php echo $item['quantity']; ?></span>
                                        </div>
                                        <div class="mt-2 fw-bold">
                                            Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Print Styles -->
<style media="print">
    .header, .footer, .btn-print, .action-btns, .timeline {
        display: none !important;
    }
    .digital-ticket {
        box-shadow: none !important;
        margin: 0 !important;
        page-break-inside: avoid;
    }
    body {
        background: white !important;
    }
</style>

<script>
// Optional: Add print enhancement
document.addEventListener('DOMContentLoaded', function() {
    window.addEventListener('beforeprint', function() {
        document.body.classList.add('printing');
    });
    window.addEventListener('afterprint', function() {
        document.body.classList.remove('printing');
    });
});
</script>

<?php
$stmt->close();
$items_stmt->close();
if ($conn instanceof mysqli) $conn->close();
?>

<?php include 'includes/footer.php'; ?>