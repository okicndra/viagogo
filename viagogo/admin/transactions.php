<?php
require_once '../config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$conn = getDBConnection();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $transaction_id = intval($_POST['transaction_id']);
    $new_status = $_POST['status'] ?? '';
    
    if (in_array($new_status, ['pending', 'paid', 'cancelled', 'completed'])) {
        $stmt = $conn->prepare("UPDATE transactions SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $transaction_id);
        $stmt->execute();
        $_SESSION['success_message'] = 'Status transaksi berhasil diperbarui!';
        header('Location: /viagogo/admin/transactions.php');
        exit();
    }
}

// Filter
$status_filter = $_GET['status'] ?? '';

$query = "SELECT t.*, u.full_name, u.email 
          FROM transactions t 
          JOIN users u ON t.user_id = u.id";
          
if (!empty($status_filter)) {
    $query .= " WHERE t.status = ?";
    $query .= " ORDER BY t.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $status_filter);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $query .= " ORDER BY t.created_at DESC";
    $result = $conn->query($query);
}

$page_title = 'Transaksi';
?>

<div class="col-md-9 ms-sm-auto col-lg-10 admin-content">
    <h2 class="mb-4"><i class="bi bi-receipt"></i> Transaksi</h2>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></div>
    <?php endif; ?>
    
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Filter Status</label>
                    <select class="form-select" name="status" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>
            </form>
        </div>
    </div>
    
    <?php if ($result->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pembeli</th>
                        <th>Email</th>
                        <th>Total</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($transaction = $result->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($transaction['transaction_code']); ?></strong></td>
                            <td><?php echo htmlspecialchars($transaction['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($transaction['email']); ?></td>
                            <td>Rp <?php echo number_format($transaction['total_amount'], 0, ',', '.'); ?></td>
                            <td><?php echo htmlspecialchars($transaction['payment_method'] ?? '-'); ?></td>
                            <td>
                                <form method="POST" action="" class="d-inline">
                                    <input type="hidden" name="transaction_id" value="<?php echo $transaction['id']; ?>">
                                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="pending" <?php echo $transaction['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="paid" <?php echo $transaction['status'] === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                        <option value="cancelled" <?php echo $transaction['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        <option value="completed" <?php echo $transaction['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </td>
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
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i> Tidak ada transaksi.
        </div>
    <?php endif; ?>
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

