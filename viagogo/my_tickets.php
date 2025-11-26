<?php
require_once 'config/database.php';
require_once 'config/session.php';

requireUserLogin();

$user_id = getCurrentUserId();
$conn = getDBConnection();

// Get user transactions WITH event details & tickets
$query = "SELECT 
            t.id as transaction_id,
            t.transaction_code,
            t.total_amount,
            t.payment_method,
            t.status,
            t.created_at,
            e.title as event_title,
            e.event_date,
            e.venue,
            e.city,
            e.image as event_image,
            ti.quantity,
            tk.ticket_type
          FROM transactions t
          INNER JOIN transaction_items ti ON t.id = ti.transaction_id
          INNER JOIN tickets tk ON ti.ticket_id = tk.id
          INNER JOIN events e ON tk.event_id = e.id
          WHERE t.user_id = ?
          ORDER BY t.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$transactions = [];
while ($row = $result->fetch_assoc()) {
    $tid = $row['transaction_id'];
    if (!isset($transactions[$tid])) {
        $transactions[$tid] = [
            'id' => $tid,
            'transaction_code' => $row['transaction_code'],
            'total_amount' => $row['total_amount'],
            'payment_method' => $row['payment_method'],
            'status' => $row['status'],
            'created_at' => $row['created_at'],
            'items' => []
        ];
    }
    $transactions[$tid]['items'][] = $row;
}

$page_title = 'Tiket Saya • Viagogo';
include 'includes/header.php';
?>

<style>
.tickets-container {
    padding: 1.5rem 0;
}

/* Empty State */
.empty-tickets {
    text-align: center;
    padding: 3.5rem 1.5rem;
    max-width: 520px;
    margin: 0 auto;
}
.empty-tickets svg {
    width: 200px;
    height: 200px;
    margin-bottom: 1.5rem;
}
.empty-tickets h3 {
    font-weight: 700;
    color: #2d3748;
    margin-bottom: 0.75rem;
}
.empty-tickets p {
    color: #718096;
    margin-bottom: 1.75rem;
    line-height: 1.6;
}

/* Transaction Card */
.transaction-card {
    background: white;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 6px 16px rgba(0,0,0,0.08);
    margin-bottom: 1.5rem;
    transition: all 0.3s ease;
    border: 1px solid #f1f5f9;
}
.transaction-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(0,0,0,0.12);
    border-color: #e2e8f0;
}

.transaction-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid #edf2f7;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.transaction-code {
    font-weight: 700;
    font-size: 0.95rem;
    color: #2d3748;
}
.transaction-date {
    font-size: 0.85rem;
    color: #718096;
}

.transaction-body {
    padding: 1.5rem;
}

.event-item {
    display: flex;
    gap: 1rem;
    margin-bottom: 1.25rem;
    padding-bottom: 1.25rem;
    border-bottom: 1px dashed #f1f5f9;
}
.event-item:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: none;
}
.event-image {
    width: 72px;
    height: 72px;
    border-radius: 12px;
    object-fit: cover;
    background: #f1f5f9;
    flex-shrink: 0;
}
.event-info h5 {
    font-weight: 700;
    font-size: 1.05rem;
    color: #2d3748;
    margin-bottom: 0.25rem;
}
.event-meta {
    font-size: 0.85rem;
    color: #718096;
    margin-bottom: 0.25rem;
}
.ticket-type {
    font-size: 0.875rem;
    font-weight: 600;
    color: #4a5568;
}
.quantity {
    background: #f8fafc;
    color: #4f46e5;
    padding: 0.15rem 0.5rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
}

.transaction-footer {
    padding: 1rem 1.5rem;
    background: #f8fafc;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.total-amount {
    font-size: 1.25rem;
    font-weight: 800;
    color: #2d3748;
}
.status-badge {
    padding: 0.4rem 1rem;
    border-radius: 50px;
    font-weight: 600;
    font-size: 0.85rem;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}
.status-badge i {
    font-size: 0.9rem;
}
.status-pending { background: #fef9c3; color: #92400e; }
.status-paid { background: #dbeafe; color: #1e40af; }
.status-cancelled { background: #fee2e2; color: #b91c1c; }
.status-completed { background: #dcfce7; color: #166534; }

.btn-detail {
    background: linear-gradient(135deg, #4f46e5, #7e22ce);
    border: none;
    padding: 0.55rem 1.25rem;
    font-weight: 600;
    border-radius: 10px;
    transition: all 0.3s ease;
    box-shadow: 0 3px 8px rgba(126, 34, 206, 0.25);
}
.btn-detail:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 12px rgba(126, 34, 206, 0.35);
}

/* Filter Bar */
.filter-bar {
    background: white;
    border-radius: 16px;
    padding: 1.25rem;
    margin-bottom: 1.75rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}
.filter-input {
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    padding: 0.65rem 1rem;
    font-size: 0.95rem;
}
.filter-select {
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    padding: 0.65rem;
    font-size: 0.95rem;
}

/* Responsive */
@media (max-width: 767px) {
    .transaction-header {
        flex-direction: column;
        gap: 0.5rem;
        text-align: center;
    }
    .transaction-footer {
        flex-direction: column;
        gap: 0.75rem;
        text-align: center;
    }
    .btn-detail {
        width: 100%;
    }
}
</style>

<div class="tickets-container">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="fw-bold text-dark">
                <i class="bi bi-ticket-perforated me-2 text-primary"></i> Tiket Saya
            </h1>
            <span class="badge bg-primary rounded-pill px-3 py-2">
                <i class="bi bi-receipt me-1"></i> <?php echo count($transactions); ?> Transaksi
            </span>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?php echo htmlspecialchars($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (count($transactions) > 0): ?>
            <!-- Filter Bar (Optional) -->
            <!--
            <div class="filter-bar">
                <div class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control filter-input" placeholder="Cari kode transaksi...">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select filter-select">
                            <option value="">Semua Status</option>
                            <option value="completed">Selesai</option>
                            <option value="paid">Dibayar</option>
                            <option value="pending">Menunggu</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>
                </div>
            </div>
            -->

            <!-- Transactions Grid -->
            <div class="row g-4">
                <?php foreach ($transactions as $trans): 
                    $status = $trans['status'];
                    $status_text = match($status) {
                        'pending' => 'Menunggu Pembayaran',
                        'paid' => 'Sudah Dibayar',
                        'cancelled' => 'Dibatalkan',
                        'completed' => 'Selesai',
                        default => ucfirst($status)
                    };
                    $status_icon = match($status) {
                        'pending' => 'bi-hourglass-split',
                        'paid' => 'bi-credit-card',
                        'cancelled' => 'bi-x-circle',
                        'completed' => 'bi-check-circle',
                        default => 'bi-info-circle'
                    };
                    $status_class = match($status) {
                        'pending' => 'status-pending',
                        'paid' => 'status-paid',
                        'cancelled' => 'status-cancelled',
                        'completed' => 'status-completed',
                        default => 'bg-secondary text-white'
                    };
                ?>
                    <div class="col-12">
                        <div class="transaction-card">
                            <!-- Header -->
                            <div class="transaction-header">
                                <div>
                                    <div class="transaction-code">
                                        #<?php echo htmlspecialchars($trans['transaction_code']); ?>
                                    </div>
                                    <div class="transaction-date">
                                        <i class="bi bi-calendar-event me-1"></i>
                                        <?php echo date('d M Y, H:i', strtotime($trans['created_at'])); ?>
                                    </div>
                                </div>
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <i class="<?php echo $status_icon; ?>"></i>
                                    <?php echo $status_text; ?>
                                </span>
                            </div>

                            <!-- Body: Event Items -->
                            <div class="transaction-body">
                                <?php foreach ($trans['items'] as $item): ?>
                                    <div class="event-item">
                                        <div class="event-image">
                                            <?php if (!empty($item['event_image'])): ?>
                                                <img src="/viagogo/uploads/<?php echo htmlspecialchars($item['event_image']); ?>" 
                                                     class="w-100 h-100" 
                                                     style="border-radius:12px; object-fit:cover;"
                                                     onerror="this.src='/viagogo/assets/img/placeholder-event.jpg';">
                                            <?php else: ?>
                                                <div class="w-100 h-100 bg-light rounded d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-ticket text-muted" style="font-size: 1.5rem;"></i>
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
                                                <span class="quantity ms-2">x<?php echo $item['quantity']; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Footer -->
                            <div class="transaction-footer">
                                <div class="total-amount">
                                    Rp <?php echo number_format($trans['total_amount'], 0, ',', '.'); ?>
                                </div>
                                <a href="/viagogo/transaction_detail.php?id=<?php echo $trans['id']; ?>" 
                                   class="btn btn-detail">
                                    <i class="bi bi-eye me-1"></i> Detail
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-tickets">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6 5V8.5C6 8.77614 5.77614 9 5.5 9H4.5C4.22386 9 4 8.77614 4 8.5V5C4 3.89543 4.89543 3 6 3H18C19.1046 3 20 3.89543 20 5V8.5C20 8.77614 19.7761 9 19.5 9H18.5C18.2239 9 18 8.77614 18 8.5V5H6Z" 
                          stroke="#a0aec0" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M6 11.5C6 11.2239 6.22386 11 6.5 11H17.5C17.7761 11 18 11.2239 18 11.5V19C18 20.1046 17.1046 21 16 21H8C6.89543 21 6 20.1046 6 19V11.5Z" 
                          stroke="#a0aec0" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M12 15V17" stroke="#a0aec0" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M12 13C12.5523 13 13 12.5523 13 12C13 11.4477 12.5523 11 12 11C11.4477 11 11 11.4477 11 12C11 12.5523 11.4477 13 12 13Z" 
                          fill="#cbd5e0"/>
                </svg>
                <h3>Belum Ada Tiket</h3>
                <p>Anda belum memiliki tiket aktif. Temukan event favorit Anda dan dapatkan pengalaman tak terlupakan!</p>
                <a href="/viagogo/events.php" class="btn btn-primary px-4 py-2">
                    <i class="bi bi-search me-1"></i> Jelajahi Event Sekarang
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$stmt->close();
if ($conn instanceof mysqli) $conn->close();
?>

<?php include 'includes/footer.php'; ?>