<?php
require_once '../config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$conn = getDBConnection();

// Handle delete
if (isset($_GET['delete']) && $_GET['delete'] > 0) {
    $ticket_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM tickets WHERE id = ?");
    $stmt->bind_param("i", $ticket_id);
    $stmt->execute();
    $_SESSION['success_message'] = 'Tiket berhasil dihapus!';
    header('Location: /viagogo/admin/tickets.php');
    exit();
}

// Get all tickets
$tickets = $conn->query("SELECT t.*, e.title as event_title 
                         FROM tickets t 
                         JOIN events e ON t.event_id = e.id 
                         ORDER BY t.created_at DESC");

$page_title = 'Kelola Tiket';
?>

<div class="col-md-9 ms-sm-auto col-lg-10 admin-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-ticket-perforated"></i> Kelola Tiket</h2>
        <a href="/viagogo/admin/ticket_form.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Tambah Tiket
        </a>
    </div>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></div>
    <?php endif; ?>
    
    <?php if ($tickets->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Event</th>
                        <th>Tipe Tiket</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Tersedia</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($ticket = $tickets->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $ticket['id']; ?></td>
                            <td><?php echo htmlspecialchars($ticket['event_title']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['ticket_type']); ?></td>
                            <td>Rp <?php echo number_format($ticket['price'], 0, ',', '.'); ?></td>
                            <td><?php echo $ticket['quantity']; ?></td>
                            <td><?php echo $ticket['available_quantity']; ?></td>
                            <td>
                                <span class="badge bg-<?php echo $ticket['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($ticket['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="/viagogo/admin/ticket_form.php?id=<?php echo $ticket['id']; ?>" 
                                   class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="/viagogo/admin/tickets.php?delete=<?php echo $ticket['id']; ?>" 
                                   class="btn btn-sm btn-danger btn-delete"
                                   onclick="return confirm('Hapus tiket ini?')">
                                    <i class="bi bi-trash"></i> Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i> Belum ada tiket. <a href="/viagogo/admin/ticket_form.php">Tambah tiket pertama</a>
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

