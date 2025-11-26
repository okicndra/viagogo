<?php
require_once 'config/database.php';
require_once 'config/session.php';

requireUserLogin();

$user_id = getCurrentUserId();
$conn = getDBConnection();

// Get cart items
$query = "SELECT c.id as cart_id, c.quantity, t.*, e.title as event_title
          FROM cart c
          JOIN tickets t ON c.ticket_id = t.id
          JOIN events e ON t.event_id = e.id
          WHERE c.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: /viagogo/cart.php');
    exit();
}

// Get user info
$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

$total = 0;
$cart_items = [];

while ($item = $result->fetch_assoc()) {
    $subtotal = $item['price'] * $item['quantity'];
    $total += $subtotal;
    $cart_items[] = $item;
}

// Get payment settings from admin
$ewallet_query = "SELECT * FROM payment_settings WHERE payment_method = 'E-Wallet' AND is_active = 1 ORDER BY ewallet_type";
$ewallet_result = $conn->query($ewallet_query);
$ewallet_settings = [];
if ($ewallet_result) {
    while ($row = $ewallet_result->fetch_assoc()) {
        $ewallet_settings[] = $row;
    }
}

$bank_query = "SELECT * FROM payment_settings WHERE payment_method = 'Bank Transfer' AND is_active = 1 ORDER BY bank_name";
$bank_result = $conn->query($bank_query);
$bank_settings = [];
if ($bank_result) {
    while ($row = $bank_result->fetch_assoc()) {
        $bank_settings[] = $row;
    }
}

$creditcard_query = "SELECT * FROM payment_settings WHERE payment_method = 'Credit Card' AND is_active = 1 LIMIT 1";
$creditcard_result = $conn->query($creditcard_query);
$creditcard_data = $creditcard_result ? $creditcard_result->fetch_assoc() : null;

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $payment_details = '';
    $cash_name = '';
    $cash_phone = '';
    $cash_address = '';
    $error = ''; // Initialize error variable
    
    // Get payment details based on method (from admin settings)
    if ($payment_method === 'E-Wallet') {
        $selected_ewallet_id = intval($_POST['ewallet_id'] ?? 0);
        if ($selected_ewallet_id > 0) {
            $stmt = $conn->prepare("SELECT * FROM payment_settings WHERE id = ? AND payment_method = 'E-Wallet' AND is_active = 1");
            $stmt->bind_param("i", $selected_ewallet_id);
            $stmt->execute();
            $ewallet_result = $stmt->get_result();
            if ($ewallet_result->num_rows > 0) {
                $ewallet = $ewallet_result->fetch_assoc();
                $payment_details = json_encode([
                    'type' => $ewallet['ewallet_type'],
                    'number' => $ewallet['ewallet_number']
                ]);
            } else {
                $error = 'E-Wallet yang dipilih tidak valid!';
            }
        } else {
            $error = 'Silakan pilih E-Wallet!';
        }
    } elseif ($payment_method === 'Bank Transfer') {
        $selected_bank_id = intval($_POST['bank_id'] ?? 0);
        if ($selected_bank_id > 0) {
            $stmt = $conn->prepare("SELECT * FROM payment_settings WHERE id = ? AND payment_method = 'Bank Transfer' AND is_active = 1");
            $stmt->bind_param("i", $selected_bank_id);
            $stmt->execute();
            $bank_result = $stmt->get_result();
            if ($bank_result->num_rows > 0) {
                $bank = $bank_result->fetch_assoc();
                $payment_details = json_encode([
                    'bank' => $bank['bank_name'],
                    'number' => $bank['bank_number'],
                    'account_name' => $bank['bank_account_name']
                ]);
            } else {
                $error = 'Bank yang dipilih tidak valid!';
            }
        } else {
            $error = 'Silakan pilih Bank!';
        }
    } elseif ($payment_method === 'Credit Card') {
        if ($creditcard_data) {
            $payment_details = json_encode([
                'card_number' => $creditcard_data['card_number']
            ]);
        } else {
            $error = 'Credit Card tidak tersedia!';
        }
    } elseif ($payment_method === 'Cash') {
        $cash_name = $_POST['cash_name'] ?? '';
        $cash_phone = $_POST['cash_phone'] ?? '';
        $cash_address = $_POST['cash_address'] ?? '';
        if (empty($cash_name) || empty($cash_phone) || empty($cash_address)) {
            $error = 'Silakan lengkapi nama, nomor telepon, dan alamat untuk pembayaran cash!';
        }
    }
    
    if (!empty($payment_method) && empty($error)) {
        // Generate transaction code
        $transaction_code = 'TXN' . date('YmdHis') . rand(1000, 9999);
        
        // Create transaction
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, transaction_code, total_amount, payment_method, payment_details, cash_name, cash_phone, cash_address, notes, status) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("issssssss", $user_id, $transaction_code, $total, $payment_method, $payment_details, $cash_name, $cash_phone, $cash_address, $notes);
        $stmt->execute();
        $transaction_id = $conn->insert_id;
        
        // Create transaction items and update ticket quantities
        foreach ($cart_items as $item) {
            $subtotal = $item['price'] * $item['quantity'];
            
            // Insert transaction item
            $stmt = $conn->prepare("INSERT INTO transaction_items (transaction_id, ticket_id, quantity, price, subtotal) 
                                    VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiidd", $transaction_id, $item['id'], $item['quantity'], $item['price'], $subtotal);
            $stmt->execute();
            
            // Update available quantity
            $stmt = $conn->prepare("UPDATE tickets SET available_quantity = available_quantity - ? WHERE id = ?");
            $stmt->bind_param("ii", $item['quantity'], $item['id']);
            $stmt->execute();
        }
        
        // Clear cart
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        $_SESSION['success_message'] = 'Pesanan berhasil dibuat! Kode transaksi: ' . $transaction_code;
        header('Location: /viagogo/my_tickets.php');
        exit();
    } else {
        $error = 'Silakan pilih metode pembayaran!';
    }
}

$page_title = 'Checkout';
include 'includes/header.php';
?>

<h2 class="mb-4"><i class="bi bi-credit-card"></i> Checkout</h2>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5>Detail Pesanan</h5>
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
                            <?php foreach ($cart_items as $item): 
                                $subtotal = $item['price'] * $item['quantity'];
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['event_title']); ?></td>
                                    <td><?php echo htmlspecialchars($item['ticket_type']); ?></td>
                                    <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" class="text-end"><strong>Total:</strong></td>
                                <td><strong>Rp <?php echo number_format($total, 0, ',', '.'); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5>Informasi Pembeli</h5>
            </div>
            <div class="card-body">
                <p><strong>Nama:</strong> <?php echo htmlspecialchars($user['full_name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                <p><strong>Telepon:</strong> <?php echo htmlspecialchars($user['phone'] ?? '-'); ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5>Metode Pembayaran</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" id="checkoutForm">
                    <div class="mb-3">
                        <label class="form-label">Pilih Metode Pembayaran <span class="text-danger">*</span></label>
                        <select class="form-select" name="payment_method" id="payment_method" required onchange="showPaymentDetails()">
                            <option value="">-- Pilih --</option>
                            <?php if (count($ewallet_settings) > 0): ?>
                                <option value="E-Wallet">E-Wallet (OVO/GoPay/DANA)</option>
                            <?php endif; ?>
                            <?php if (count($bank_settings) > 0): ?>
                                <option value="Bank Transfer">Bank Transfer</option>
                            <?php endif; ?>
                            <?php if ($creditcard_data): ?>
                                <option value="Credit Card">Credit Card</option>
                            <?php endif; ?>
                            <option value="Cash">Cash (Bayar di Tempat)</option>
                        </select>
                    </div>
                    
                    <!-- E-Wallet Details -->
                    <div id="ewallet_details" style="display: none;">
                        <div class="mb-3">
                            <label class="form-label">Pilih E-Wallet <span class="text-danger">*</span></label>
                            <select class="form-select" name="ewallet_id" id="ewallet_id" onchange="updateEwalletInfo()">
                                <option value="">-- Pilih E-Wallet --</option>
                                <?php foreach ($ewallet_settings as $ewallet): ?>
                                    <option value="<?php echo $ewallet['id']; ?>" 
                                            data-ewallet-type="<?php echo htmlspecialchars($ewallet['ewallet_type']); ?>"
                                            data-ewallet-number="<?php echo htmlspecialchars($ewallet['ewallet_number']); ?>">
                                        <?php echo htmlspecialchars($ewallet['ewallet_type']); ?> - <?php echo htmlspecialchars($ewallet['ewallet_number']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="alert alert-warning sticky-transfer-info" id="ewallet_transfer_info" style="display: none; position: sticky !important; top: 20px !important; z-index: 9 !important; background-color: #fff3cd !important; border: 2px solid #ffc107 !important; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15) !important;">
                            <strong><i class="bi bi-info-circle"></i> Transfer ke:</strong><br>
                            <div id="ewallet_info" style="font-size: 1.1rem; margin-top: 10px;"></div>
                        </div>
                    </div>
                    
                    <!-- Bank Transfer Details -->
                    <div id="bank_details" style="display: none;">
                        <div class="mb-3">
                            <label class="form-label">Pilih Bank <span class="text-danger">*</span></label>
                            <select class="form-select" name="bank_id" id="bank_id" onchange="showBankInfo()">
                                <option value="">-- Pilih Bank --</option>
                                <?php foreach ($bank_settings as $bank): ?>
                                    <option value="<?php echo $bank['id']; ?>" 
                                            data-bank-name="<?php echo htmlspecialchars($bank['bank_name']); ?>"
                                            data-bank-number="<?php echo htmlspecialchars($bank['bank_number']); ?>"
                                            data-account-name="<?php echo htmlspecialchars($bank['bank_account_name']); ?>">
                                        <?php echo htmlspecialchars($bank['bank_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="alert alert-info sticky-transfer-info" id="bank_transfer_info" style="display: none; position: sticky !important; top: 20px !important; z-index: 9 !important; background-color: #d1ecf1 !important; border: 2px solid #0dcaf0 !important; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15) !important;">
                            <strong><i class="bi bi-info-circle"></i> Transfer ke:</strong><br>
                            <div id="bank_info"></div>
                        </div>
                    </div>
                    
                    <!-- Credit Card Details -->
                    <div id="creditcard_details" style="display: none;">
                        <?php if ($creditcard_data): ?>
                            <div class="alert alert-info">
                                <strong>Nomor Kartu Kredit:</strong><br>
                                <h5><?php echo htmlspecialchars($creditcard_data['card_number']); ?></h5>
                                <small class="text-muted">Gunakan nomor kartu kredit di atas untuk pembayaran</small>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Cash Details -->
                    <div id="cash_details" style="display: none;">
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="cash_name" id="cash_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" placeholder="Nama lengkap">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nomor Telepon <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="cash_phone" id="cash_phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="081234567890">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="cash_address" id="cash_address" rows="3" placeholder="Alamat lengkap untuk pengiriman"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Catatan (Opsional)</label>
                        <textarea class="form-control" name="notes" rows="3" placeholder="Catatan tambahan..."></textarea>
                    </div>
                    
                    <div class="alert alert-info sticky-total" id="total-payment-box" style="position: sticky; top: 20px; z-index: 10; background-color: #d1ecf1 !important; border: 2px solid #0dcaf0 !important; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15) !important; display: block !important;">
                        <strong>Total Pembayaran:</strong><br>
                        <h4 class="text-primary mb-0" id="total-payment">Rp <?php echo number_format($total, 0, ',', '.'); ?></h4>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100" id="confirmBtn">Konfirmasi Pesanan</button>
                    <a href="/viagogo/cart.php" class="btn btn-secondary w-100 mt-2">Kembali ke Keranjang</a>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function showPaymentDetails() {
    const method = document.getElementById('payment_method').value;
    
    // Hide all details
    document.getElementById('ewallet_details').style.display = 'none';
    document.getElementById('bank_details').style.display = 'none';
    document.getElementById('creditcard_details').style.display = 'none';
    document.getElementById('cash_details').style.display = 'none';
    
    // Hide all transfer info
    const ewalletTransferInfo = document.getElementById('ewallet_transfer_info');
    const bankTransferInfo = document.getElementById('bank_transfer_info');
    if (ewalletTransferInfo) ewalletTransferInfo.style.display = 'none';
    if (bankTransferInfo) bankTransferInfo.style.display = 'none';
    
    // Show selected method details
    if (method === 'E-Wallet') {
        document.getElementById('ewallet_details').style.display = 'block';
        // Check if ewallet is already selected
        const ewalletSelect = document.getElementById('ewallet_id');
        if (ewalletSelect && ewalletSelect.value) {
            updateEwalletInfo();
        }
    } else if (method === 'Bank Transfer') {
        document.getElementById('bank_details').style.display = 'block';
        // Check if bank is already selected
        const bankSelect = document.getElementById('bank_id');
        if (bankSelect && bankSelect.value) {
            showBankInfo();
        }
    } else if (method === 'Credit Card') {
        document.getElementById('creditcard_details').style.display = 'block';
    } else if (method === 'Cash') {
        document.getElementById('cash_details').style.display = 'block';
    }
}

function updateEwalletInfo() {
    const ewalletSelect = document.getElementById('ewallet_id');
    const ewalletInfo = document.getElementById('ewallet_info');
    const ewalletTransferInfo = document.getElementById('ewallet_transfer_info');
    
    if (!ewalletSelect || !ewalletInfo || !ewalletTransferInfo) return;
    
    if (ewalletSelect.value) {
        const selectedOption = ewalletSelect.options[ewalletSelect.selectedIndex];
        const ewalletType = selectedOption.getAttribute('data-ewallet-type');
        const ewalletNumber = selectedOption.getAttribute('data-ewallet-number');
        
        if (ewalletType && ewalletNumber) {
            ewalletInfo.innerHTML = `<strong>${ewalletType}:</strong><br><span style="font-size: 1.3rem; font-weight: bold; color: #0d6efd;">${ewalletNumber}</span>`;
            ewalletTransferInfo.style.display = 'block';
            ewalletTransferInfo.style.position = 'sticky';
            ewalletTransferInfo.style.top = '20px';
            ewalletTransferInfo.style.zIndex = '9';
        } else {
            // Fallback to text parsing
            const text = selectedOption.text;
            const parts = text.split(' - ');
            if (parts.length === 2) {
                ewalletInfo.innerHTML = `<strong>${parts[0]}:</strong><br><span style="font-size: 1.3rem; font-weight: bold; color: #0d6efd;">${parts[1]}</span>`;
                ewalletTransferInfo.style.display = 'block';
                ewalletTransferInfo.style.position = 'sticky';
                ewalletTransferInfo.style.top = '20px';
                ewalletTransferInfo.style.zIndex = '9';
            }
        }
    } else {
        ewalletInfo.innerHTML = 'Pilih E-Wallet untuk melihat nomor';
        ewalletTransferInfo.style.display = 'none';
    }
}

function showBankInfo() {
    const bankSelect = document.getElementById('bank_id');
    const bankInfo = document.getElementById('bank_info');
    const bankTransferInfo = document.getElementById('bank_transfer_info');
    
    if (!bankSelect || !bankInfo || !bankTransferInfo) return;
    
    if (bankSelect.value) {
        const selectedOption = bankSelect.options[bankSelect.selectedIndex];
        const bankName = selectedOption.getAttribute('data-bank-name');
        const bankNumber = selectedOption.getAttribute('data-bank-number');
        const accountName = selectedOption.getAttribute('data-account-name');
        
        bankInfo.innerHTML = `
            <strong>Bank:</strong> ${bankName}<br>
            <strong>Nomor Rekening:</strong> <span style="font-size: 1.2rem; font-weight: bold; color: #0d6efd;">${bankNumber}</span><br>
            <strong>Atas Nama:</strong> ${accountName}
        `;
        bankTransferInfo.style.display = 'block';
        bankTransferInfo.style.position = 'sticky';
        bankTransferInfo.style.top = '20px';
        bankTransferInfo.style.zIndex = '9';
    } else {
        bankInfo.innerHTML = 'Pilih Bank untuk melihat informasi rekening';
        bankTransferInfo.style.display = 'none';
    }
}

// Function to validate form before submit
function validateForm() {
    const paymentMethod = document.getElementById('payment_method').value;
    if (!paymentMethod) {
        alert('Silakan pilih metode pembayaran!');
        return false;
    }
    
    // Validate E-Wallet selection
    if (paymentMethod === 'E-Wallet') {
        const ewalletId = document.getElementById('ewallet_id').value;
        if (!ewalletId) {
            alert('Silakan pilih E-Wallet!');
            return false;
        }
    }
    
    // Validate Bank Transfer selection
    if (paymentMethod === 'Bank Transfer') {
        const bankId = document.getElementById('bank_id').value;
        if (!bankId) {
            alert('Silakan pilih Bank!');
            return false;
        }
    }
    
    // Validate Cash details
    if (paymentMethod === 'Cash') {
        const cashName = document.getElementById('cash_name').value.trim();
        const cashPhone = document.getElementById('cash_phone').value.trim();
        const cashAddress = document.getElementById('cash_address').value.trim();
        if (!cashName || !cashPhone || !cashAddress) {
            alert('Silakan lengkapi nama, nomor telepon, dan alamat untuk pembayaran cash!');
            return false;
        }
    }
    
    return true;
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize E-Wallet select listener
    const ewalletSelect = document.getElementById('ewallet_id');
    if (ewalletSelect) {
        ewalletSelect.addEventListener('change', updateEwalletInfo);
    }
    
    // Initialize Bank select listener
    const bankSelect = document.getElementById('bank_id');
    if (bankSelect) {
        bankSelect.addEventListener('change', showBankInfo);
    }
    
    // Ensure total payment is always visible
    const totalPaymentBox = document.getElementById('total-payment-box');
    if (totalPaymentBox) {
        totalPaymentBox.style.display = 'block';
        totalPaymentBox.style.position = 'sticky';
        totalPaymentBox.style.top = '20px';
        totalPaymentBox.style.zIndex = '10';
    }
    
    // Ensure transfer info is sticky when visible
    const stickyTransferInfos = document.querySelectorAll('.sticky-transfer-info');
    stickyTransferInfos.forEach(function(element) {
        element.style.position = 'sticky';
        element.style.top = '20px';
        element.style.zIndex = '9';
    });
    
    // Form submission handler
    const checkoutForm = document.getElementById('checkoutForm');
    const confirmBtn = document.getElementById('confirmBtn');
    
    if (checkoutForm && confirmBtn) {
        checkoutForm.addEventListener('submit', function(e) {
            // Validate form
            if (!validateForm()) {
                e.preventDefault();
                return false;
            }
            
            // Show loading state
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
            
            // Allow form to submit
            return true;
        });
    }
    
    // Make sure payment method change triggers display
    const paymentMethodSelect = document.getElementById('payment_method');
    if (paymentMethodSelect) {
        paymentMethodSelect.addEventListener('change', showPaymentDetails);
        // Trigger once on load if already selected
        if (paymentMethodSelect.value) {
            showPaymentDetails();
        }
    }
    
    // Force display total payment immediately
    setTimeout(function() {
        const totalBox = document.getElementById('total-payment-box');
        if (totalBox) {
            totalBox.style.display = 'block';
            totalBox.style.visibility = 'visible';
        }
    }, 100);
});
</script>

<?php
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/viagogo/assets/js/script.js"></script>
</body>
</html>

