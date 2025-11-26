<?php
require_once '../config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$conn = getDBConnection();

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $payment_method = $_POST['payment_method'] ?? '';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if ($payment_method === 'E-Wallet') {
            $ewallet_type = $_POST['ewallet_type'] ?? '';
            $ewallet_number = $_POST['ewallet_number'] ?? '';
            
            if (!empty($ewallet_type) && !empty($ewallet_number)) {
                $stmt = $conn->prepare("INSERT INTO payment_settings (payment_method, ewallet_type, ewallet_number, is_active) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("sssi", $payment_method, $ewallet_type, $ewallet_number, $is_active);
                if ($stmt->execute()) {
                    $success = 'E-Wallet berhasil ditambahkan!';
                } else {
                    $error = 'Gagal menambahkan E-Wallet!';
                }
            } else {
                $error = 'Silakan lengkapi semua field!';
            }
        } elseif ($payment_method === 'Bank Transfer') {
            $bank_name = $_POST['bank_name'] ?? '';
            $bank_number = $_POST['bank_number'] ?? '';
            $bank_account_name = $_POST['bank_account_name'] ?? '';
            
            if (!empty($bank_name) && !empty($bank_number) && !empty($bank_account_name)) {
                $stmt = $conn->prepare("INSERT INTO payment_settings (payment_method, bank_name, bank_number, bank_account_name, is_active) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssi", $payment_method, $bank_name, $bank_number, $bank_account_name, $is_active);
                if ($stmt->execute()) {
                    $success = 'Bank berhasil ditambahkan!';
                } else {
                    $error = 'Gagal menambahkan Bank!';
                }
            } else {
                $error = 'Silakan lengkapi semua field!';
            }
        } elseif ($payment_method === 'Credit Card') {
            $card_number = $_POST['card_number'] ?? '';
            
            if (!empty($card_number)) {
                $stmt = $conn->prepare("INSERT INTO payment_settings (payment_method, card_number, is_active) VALUES (?, ?, ?)");
                $stmt->bind_param("ssi", $payment_method, $card_number, $is_active);
                if ($stmt->execute()) {
                    $success = 'Credit Card berhasil ditambahkan!';
                } else {
                    $error = 'Gagal menambahkan Credit Card!';
                }
            } else {
                $error = 'Silakan masukkan nomor kartu!';
            }
        }
    } elseif ($action === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $stmt = $conn->prepare("UPDATE payment_settings SET is_active = ? WHERE id = ?");
        $stmt->bind_param("ii", $is_active, $id);
        if ($stmt->execute()) {
            $success = 'Pengaturan berhasil diperbarui!';
        } else {
            $error = 'Gagal memperbarui pengaturan!';
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        
        $stmt = $conn->prepare("DELETE FROM payment_settings WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $success = 'Pengaturan berhasil dihapus!';
        } else {
            $error = 'Gagal menghapus pengaturan!';
        }
    }
}

// Get all payment settings
$ewallets = $conn->query("SELECT * FROM payment_settings WHERE payment_method = 'E-Wallet' ORDER BY ewallet_type");
$banks = $conn->query("SELECT * FROM payment_settings WHERE payment_method = 'Bank Transfer' ORDER BY bank_name");
$credit_cards = $conn->query("SELECT * FROM payment_settings WHERE payment_method = 'Credit Card'");

$page_title = 'Pengaturan Pembayaran';
?>

<div class="col-md-9 ms-sm-auto col-lg-10 admin-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-credit-card-2-front"></i> Pengaturan Pembayaran</h2>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <!-- E-Wallet Settings -->
    <div class="card mb-4">
        <div class="card-header">
            <h5><i class="bi bi-wallet2"></i> E-Wallet</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive mb-3">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Jenis</th>
                            <th>Nomor</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($ewallets->num_rows > 0): ?>
                            <?php while ($ewallet = $ewallets->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($ewallet['ewallet_type']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($ewallet['ewallet_number']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $ewallet['is_active'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $ewallet['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="id" value="<?php echo $ewallet['id']; ?>">
                                            <input type="hidden" name="is_active" value="<?php echo $ewallet['is_active'] ? '0' : '1'; ?>">
                                            <button type="submit" class="btn btn-sm btn-<?php echo $ewallet['is_active'] ? 'warning' : 'success'; ?>">
                                                <?php echo $ewallet['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pengaturan ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $ewallet['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted">Belum ada E-Wallet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <button type="button" class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#addEwallet">
                <i class="bi bi-plus-circle"></i> Tambah E-Wallet
            </button>
            
            <div class="collapse mt-3" id="addEwallet">
                <div class="card card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="payment_method" value="E-Wallet">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Jenis E-Wallet</label>
                                    <select class="form-select" name="ewallet_type" required>
                                        <option value="GoPay">GoPay</option>
                                        <option value="DANA">DANA</option>
                                        <option value="OVO">OVO</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Nomor E-Wallet</label>
                                    <input type="text" class="form-control" name="ewallet_number" required placeholder="081234567890">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" name="is_active" checked>
                                        <label class="form-check-label">Aktif</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bank Transfer Settings -->
    <div class="card mb-4">
        <div class="card-header">
            <h5><i class="bi bi-bank"></i> Bank Transfer</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive mb-3">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Bank</th>
                            <th>Nomor Rekening</th>
                            <th>Atas Nama</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($banks->num_rows > 0): ?>
                            <?php while ($bank = $banks->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($bank['bank_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($bank['bank_number']); ?></td>
                                    <td><?php echo htmlspecialchars($bank['bank_account_name']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $bank['is_active'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $bank['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="id" value="<?php echo $bank['id']; ?>">
                                            <input type="hidden" name="is_active" value="<?php echo $bank['is_active'] ? '0' : '1'; ?>">
                                            <button type="submit" class="btn btn-sm btn-<?php echo $bank['is_active'] ? 'warning' : 'success'; ?>">
                                                <?php echo $bank['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pengaturan ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $bank['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">Belum ada Bank</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <button type="button" class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#addBank">
                <i class="bi bi-plus-circle"></i> Tambah Bank
            </button>
            
            <div class="collapse mt-3" id="addBank">
                <div class="card card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="payment_method" value="Bank Transfer">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Nama Bank</label>
                                    <input type="text" class="form-control" name="bank_name" required placeholder="BCA">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Nomor Rekening</label>
                                    <input type="text" class="form-control" name="bank_number" required placeholder="1234567890">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Atas Nama</label>
                                    <input type="text" class="form-control" name="bank_account_name" required placeholder="PT Viagogo Indonesia">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" checked>
                                <label class="form-check-label">Aktif</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Credit Card Settings -->
    <div class="card mb-4">
        <div class="card-header">
            <h5><i class="bi bi-credit-card"></i> Credit Card</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive mb-3">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Nomor Kartu</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($credit_cards->num_rows > 0): ?>
                            <?php while ($card = $credit_cards->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($card['card_number']); ?></strong></td>
                                    <td>
                                        <span class="badge bg-<?php echo $card['is_active'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $card['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="id" value="<?php echo $card['id']; ?>">
                                            <input type="hidden" name="is_active" value="<?php echo $card['is_active'] ? '0' : '1'; ?>">
                                            <button type="submit" class="btn btn-sm btn-<?php echo $card['is_active'] ? 'warning' : 'success'; ?>">
                                                <?php echo $card['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pengaturan ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $card['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted">Belum ada Credit Card</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <button type="button" class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#addCreditCard">
                <i class="bi bi-plus-circle"></i> Tambah Credit Card
            </button>
            
            <div class="collapse mt-3" id="addCreditCard">
                <div class="card card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="payment_method" value="Credit Card">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nomor Kartu</label>
                                    <input type="text" class="form-control" name="card_number" required placeholder="1234-5678-9012-3456">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" name="is_active" checked>
                                        <label class="form-check-label">Aktif</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success">Simpan</button>
                    </form>
                </div>
            </div>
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

