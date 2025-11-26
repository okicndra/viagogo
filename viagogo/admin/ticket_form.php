<?php
require_once '../config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$conn = getDBConnection();
$ticket_id = $_GET['id'] ?? 0;
$ticket = null;
$error = '';

if ($ticket_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM tickets WHERE id = ?");
    $stmt->bind_param("i", $ticket_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $ticket = $result->fetch_assoc();
    }
}

// Get events for dropdown
$events = $conn->query("SELECT id, title FROM events WHERE status = 'active' ORDER BY title");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_id = $_POST['event_id'] ?? 0;
    $ticket_type = $_POST['ticket_type'] ?? '';
    $price = $_POST['price'] ?? 0;
    $quantity = $_POST['quantity'] ?? 0;
    $description = $_POST['description'] ?? '';
    $status = $_POST['status'] ?? 'active';
    
    if (empty($event_id) || empty($ticket_type) || $price <= 0 || $quantity <= 0) {
        $error = 'Silakan isi semua field yang wajib dengan benar!';
    } else {
        if ($ticket_id > 0) {
            // Update
            $available_quantity = $ticket['available_quantity'];
            $old_quantity = $ticket['quantity'];
            
            // Adjust available quantity if total quantity changed
            if ($quantity != $old_quantity) {
                $difference = $quantity - $old_quantity;
                $available_quantity = max(0, $available_quantity + $difference);
            }
            
            $stmt = $conn->prepare("UPDATE tickets SET event_id = ?, ticket_type = ?, price = ?, quantity = ?, available_quantity = ?, description = ?, status = ? WHERE id = ?");
            $stmt->bind_param("isdiissi", $event_id, $ticket_type, $price, $quantity, $available_quantity, $description, $status, $ticket_id);
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO tickets (event_id, ticket_type, price, quantity, available_quantity, description, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $available_quantity = $quantity;
            $stmt->bind_param("isdiiss", $event_id, $ticket_type, $price, $quantity, $available_quantity, $description, $status);
        }
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = $ticket_id > 0 ? 'Tiket berhasil diperbarui!' : 'Tiket berhasil ditambahkan!';
            header('Location: /viagogo/admin/tickets.php');
            exit();
        } else {
            $error = 'Terjadi kesalahan!';
        }
    }
}

$page_title = $ticket_id > 0 ? 'Edit Tiket' : 'Tambah Tiket';
?>

<div class="col-md-9 ms-sm-auto col-lg-10 admin-content">
    <h2 class="mb-4">
        <i class="bi bi-<?php echo $ticket_id > 0 ? 'pencil' : 'plus-circle'; ?>"></i> 
        <?php echo $ticket_id > 0 ? 'Edit Tiket' : 'Tambah Tiket'; ?>
    </h2>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="event_id" class="form-label">Event <span class="text-danger">*</span></label>
                            <select class="form-select" id="event_id" name="event_id" required>
                                <option value="">-- Pilih Event --</option>
                                <?php while ($event = $events->fetch_assoc()): ?>
                                    <option value="<?php echo $event['id']; ?>" 
                                            <?php echo ($ticket['event_id'] ?? '') == $event['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($event['title']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="ticket_type" class="form-label">Tipe Tiket <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="ticket_type" name="ticket_type" 
                                   value="<?php echo htmlspecialchars($ticket['ticket_type'] ?? ''); ?>" 
                                   placeholder="Contoh: VIP, Regular, Economy" required>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="price" class="form-label">Harga <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="price" name="price" 
                                   value="<?php echo $ticket['price'] ?? ''; ?>" 
                                   min="0" step="1000" required>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="quantity" class="form-label">Jumlah Stok <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="quantity" name="quantity" 
                                   value="<?php echo $ticket['quantity'] ?? ''; ?>" 
                                   min="1" required>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active" <?php echo ($ticket['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($ticket['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Deskripsi</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($ticket['description'] ?? ''); ?></textarea>
                </div>
                
                <?php if ($ticket_id > 0): ?>
                    <div class="alert alert-info">
                        <strong>Stok Tersedia:</strong> <?php echo $ticket['available_quantity']; ?> tiket
                    </div>
                <?php endif; ?>
                
                <div class="d-flex justify-content-between">
                    <a href="/viagogo/admin/tickets.php" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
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

