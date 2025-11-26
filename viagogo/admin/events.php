<?php
require_once '../config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$conn = getDBConnection();

// Handle delete
if (isset($_GET['delete']) && $_GET['delete'] > 0) {
    $event_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM events WHERE id = ?");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $_SESSION['success_message'] = 'Event berhasil dihapus!';
    header('Location: /viagogo/admin/events.php');
    exit();
}

// Get all events
$events = $conn->query("SELECT e.*, a.full_name as created_by_name 
                        FROM events e 
                        LEFT JOIN admins a ON e.created_by = a.id 
                        ORDER BY e.created_at DESC");

$page_title = 'Kelola Event';
?>

<div class="col-md-9 ms-sm-auto col-lg-10 admin-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-calendar-event"></i> Kelola Event</h2>
        <a href="/viagogo/admin/event_form.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Tambah Event
        </a>
    </div>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></div>
    <?php endif; ?>
    
    <?php if ($events->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Gambar</th>
                        <th>Judul</th>
                        <th>Kategori</th>
                        <th>Lokasi</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($event = $events->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $event['id']; ?></td>
                            <td>
                                <?php if (!empty($event['image'])): ?>
                                    <img src="/viagogo/uploads/<?php echo htmlspecialchars($event['image']); ?>" 
                                         class="img-thumbnail" 
                                         style="width: 80px; height: 80px; object-fit: cover;"
                                         alt="<?php echo htmlspecialchars($event['title']); ?>"
                                         onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'80\' height=\'80\'%3E%3Crect width=\'80\' height=\'80\' fill=\'%23ddd\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\' fill=\'%23999\'%3ENo Image%3C/text%3E%3C/svg%3E'">
                                <?php else: ?>
                                    <div class="bg-secondary d-flex align-items-center justify-content-center text-white" 
                                         style="width: 80px; height: 80px;">
                                        <i class="bi bi-image"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($event['title']); ?></td>
                            <td><span class="badge bg-info"><?php echo htmlspecialchars($event['category']); ?></span></td>
                            <td><?php echo htmlspecialchars($event['venue'] . ', ' . $event['city']); ?></td>
                            <td><?php echo date('d M Y H:i', strtotime($event['event_date'])); ?></td>
                            <td>
                                <?php
                                $status_class = [
                                    'active' => 'success',
                                    'inactive' => 'secondary',
                                    'sold_out' => 'danger'
                                ];
                                $class = $status_class[$event['status']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?php echo $class; ?>">
                                    <?php echo ucfirst($event['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="/viagogo/admin/event_form.php?id=<?php echo $event['id']; ?>" 
                                   class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="/viagogo/admin/events.php?delete=<?php echo $event['id']; ?>" 
                                   class="btn btn-sm btn-danger btn-delete"
                                   onclick="return confirm('Hapus event ini?')">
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
            <i class="bi bi-info-circle"></i> Belum ada event. <a href="/viagogo/admin/event_form.php">Tambah event pertama</a>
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

