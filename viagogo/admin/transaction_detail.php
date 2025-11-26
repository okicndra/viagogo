<?php
require_once '../config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$conn = getDBConnection();
$transaction_id = $_GET['id'] ?? 0;

if (!$transaction_id) {
    header('Location: /viagogo/admin/transactions.php');
    exit();
}

// Get transaction details
$stmt = $conn->prepare("SELECT t.*, u.* FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
$stmt->bind_param("i", $transaction_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: /viagogo/admin/transactions.php');
    exit();
}

$transaction = $result->fetch_assoc();

// Get transaction items
$items_stmt = $conn->prepare("SELECT ti.*, t.ticket_type, e.title as event_title, e.event_date, e.venue, e.city
                              FROM transaction_items ti
                              JOIN tickets t ON ti.ticket_id = t.id
                              JOIN events e ON t.event_id = e.id
                              WHERE ti.transaction_id = ?");
$items_stmt->bind_param("i", $transaction_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();

$page_title = 'Detail Transaksi';
?>

<div class="col-md-9 ms-sm-auto col-lg-10 admin-content">
    <h2 class="mb-4"><i class="bi bi-receipt"></i> Detail Transaksi</h2>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Informasi Transaksi</h5>
                </div>
                <div class="card-body">
                    <table class="table">
                        <tr>
                            <th width="200">Kode Transaksi</th>
                            <td><strong><?php echo htmlspecialchars($transaction['transaction_code']); ?></strong></td>
                        </tr>
                        <tr>
                            <th>Tanggal</th>
                            <td><?php echo date('d M Y H:i', strtotime($transaction['created_at'])); ?></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td>
                                <?php
                                $status_class = [
                                    'pending' => 'warning',
                                    'paid' => 'info',
                                    'cancelled' => 'danger',
                                    'completed' => 'success'
                                ];
                                $class = $status_class[$transaction['status']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?php echo $class; ?>">
                                    <?php echo ucfirst($transaction['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>Metode Pembayaran</th>
                            <td><?php echo htmlspecialchars($transaction['payment_method'] ?? '-'); ?></td>
                        </tr>
                        <tr>
                            <th>Total</th>
                            <td><strong class="text-success">Rp <?php echo number_format($transaction['total_amount'], 0, ',', '.'); ?></strong></td>
                        </tr>
                        <?php if ($transaction['notes']): ?>
                        <tr>
                            <th>Catatan</th>
                            <td><?php echo nl2br(htmlspecialchars($transaction['notes'])); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5>Detail Tiket</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>Tipe Tiket</th>
                                    <th>Harga</th>
                                    <th>Jumlah</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($item = $items_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($item['event_title']); ?></strong><br>
                                            <small class="text-muted">
                                                <?php echo date('d M Y H:i', strtotime($item['event_date'])); ?><br>
                                                <?php echo htmlspecialchars($item['venue'] . ', ' . $item['city']); ?>
                                            </small>
                                        </td>
                                        <td><?php echo htmlspecialchars($item['ticket_type']); ?></td>
                                        <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Informasi Pembeli</h5>
                </div>
                <div class="card-body">
                    <p><strong>Nama:</strong> <?php echo htmlspecialchars($transaction['full_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($transaction['email']); ?></p>
                    <p><strong>Telepon:</strong> <?php echo htmlspecialchars($transaction['phone'] ?? '-'); ?></p>
                    <p><strong>Alamat:</strong> <?php echo htmlspecialchars($transaction['address'] ?? '-'); ?></p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5>Update Status</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="/viagogo/admin/transactions.php">
                        <input type="hidden" name="transaction_id" value="<?php echo $transaction['id']; ?>">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="pending" <?php echo $transaction['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="paid" <?php echo $transaction['status'] === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="cancelled" <?php echo $transaction['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                <option value="completed" <?php echo $transaction['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                        </div>
                        <button type="submit" name="update_status" class="btn btn-primary w-100">Update Status</button>
                    </form>
                </div>
            </div>
            
            <a href="/viagogo/admin/transactions.php" class="btn btn-secondary w-100">Kembali</a>
        </div>
    </div>
</div>

<?php
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/viagogo/assets/js/script.js"></script>
</body>
</html>

