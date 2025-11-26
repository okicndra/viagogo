<?php
require_once 'config/database.php';
require_once 'config/session.php';

requireUserLogin();

$user_id = getCurrentUserId();
$conn = getDBConnection();

// Handle remove from cart (AJAX-friendly)
if (isset($_POST['action']) && $_POST['action'] === 'remove_item') {
    $cart_id = intval($_POST['cart_id'] ?? 0);
    if ($cart_id > 0) {
        $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $cart_id, $user_id);
        $stmt->execute();
        echo json_encode(['success' => true]);
        exit();
    }
}

// Handle update quantity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $cart_id => $quantity) {
        $cart_id = intval($cart_id);
        $quantity = max(1, intval($quantity));
        
        if ($quantity > 0) {
            $stmt = $conn->prepare("SELECT t.available_quantity FROM cart c 
                                    JOIN tickets t ON c.ticket_id = t.id 
                                    WHERE c.id = ? AND c.user_id = ?");
            $stmt->bind_param("ii", $cart_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $ticket = $result->fetch_assoc();
                $max_qty = min($quantity, $ticket['available_quantity']);
                
                $update_stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                $update_stmt->bind_param("iii", $max_qty, $cart_id, $user_id);
                $update_stmt->execute();
            }
        }
    }
    $_SESSION['success_message'] = 'Keranjang berhasil diperbarui!';
    header('Location: /viagogo/cart.php');
    exit();
}

// ✅ PERBAIKAN UTAMA: Tambahkan `e.category` di SELECT
$query = "SELECT c.id as cart_id, c.quantity, t.*, 
                 e.title as event_title, 
                 e.event_date, 
                 e.venue, 
                 e.city, 
                 e.image as event_image,
                 e.category  -- 🔑 DITAMBAHKAN DI SINI
          FROM cart c
          JOIN tickets t ON c.ticket_id = t.id
          JOIN events e ON t.event_id = e.id
          WHERE c.user_id = ? AND e.status = 'active' AND t.status = 'active'
          ORDER BY c.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$total = 0;
$items = [];
while ($row = $result->fetch_assoc()) {
    $subtotal = $row['price'] * $row['quantity'];
    $total += $subtotal;
    $items[] = $row;
}

$page_title = 'Keranjang • Viagogo';
include 'includes/header.php';
?>

<style>
.cart-container {
    padding: 1.5rem 0;
}

/* Empty State */
.empty-cart {
    text-align: center;
    padding: 3rem 1.5rem;
    max-width: 500px;
    margin: 0 auto;
}
.empty-cart svg {
    width: 180px;
    height: 180px;
    margin-bottom: 1.5rem;
}
.empty-cart h3 {
    font-weight: 700;
    color: #2d3748;
    margin-bottom: 0.75rem;
}
.empty-cart p {
    color: #718096;
    margin-bottom: 1.5rem;
}

/* Cart Items */
.cart-item {
    background: white;
    border-radius: 16px;
    padding: 1.5rem;
    margin-bottom: 1.25rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
    border: 1px solid #f1f5f9;
}
.cart-item:hover {
    box-shadow: 0 6px 16px rgba(0,0,0,0.08);
    border-color: #e2e8f0;
}

.cart-item-image {
    width: 80px;
    height: 80px;
    border-radius: 12px;
    object-fit: cover;
    background: #f1f5f9;
}
.cart-item-info h5 {
    font-weight: 700;
    font-size: 1.15rem;
    color: #2d3748;
    margin-bottom: 0.25rem;
}
.cart-item-meta {
    font-size: 0.875rem;
    color: #718096;
    margin-bottom: 0.75rem;
}
.badge-category {
    font-size: 0.75rem;
    padding: 0.25rem 0.75rem;
    border-radius: 50px;
}
.ticket-type {
    font-weight: 600;
    color: #4a5568;
}
.price {
    font-size: 1.15rem;
    font-weight: 700;
    color: #4f46e5;
}
.quantity-group {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.quantity-btn {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.2s;
}
.quantity-btn:hover {
    background: #e2e8f0;
}
.quantity-input {
    width: 50px;
    text-align: center;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 0.25rem;
}
.remove-btn {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #e53e3e;
    background: #fef2f2;
    border: none;
    cursor: pointer;
    transition: all 0.2s;
}
.remove-btn:hover {
    background: #fee2e2;
    transform: scale(1.05);
}

/* Summary Card */
.summary-card {
    background: white;
    border-radius: 16px;
    padding: 1.75rem;
    box-shadow: 0 6px 16px rgba(0,0,0,0.08);
    position: sticky;
    top: 20px;
    height: fit-content;
}
.summary-title {
    font-weight: 700;
    font-size: 1.25rem;
    color: #2d3748;
    margin-bottom: 1.25rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid #edf2f7;
}
.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.75rem;
    color: #4a5568;
}
.summary-total {
    font-size: 1.35rem;
    font-weight: 800;
    color: #2d3748;
    margin: 1rem 0;
}
.btn-checkout {
    background: linear-gradient(135deg, #4f46e5, #7e22ce);
    border: none;
    padding: 14px;
    font-weight: 700;
    font-size: 1.05rem;
    border-radius: 12px;
    width: 100%;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(126, 34, 206, 0.3);
}
.btn-checkout:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(126, 34, 206, 0.4);
}
.btn-secondary-modern {
    background: white;
    border: 1px solid #e2e8f0;
    color: #4a5568;
    padding: 12px;
    border-radius: 12px;
    font-weight: 600;
    width: 100%;
    transition: all 0.2s;
}
.btn-secondary-modern:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
}

@media (max-width: 991px) {
    .summary-card {
        position: static;
        margin-top: 2rem;
    }
}
@media (max-width: 767px) {
    .cart-item {
        padding: 1.25rem;
    }
    .cart-item-image {
        width: 70px;
        height: 70px;
    }
}
</style>

<div class="cart-container">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="fw-bold text-dark">
                <i class="bi bi-cart-check me-2 text-primary"></i> Keranjang Belanja
            </h1>
            <span class="badge bg-primary rounded-pill px-3 py-2">
                <i class="bi bi-ticket me-1"></i> <?php echo count($items); ?> Tiket
            </span>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="toast-container position-fixed bottom-0 end-0 p-3">
                <div class="toast show align-items-center text-bg-success border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <?php echo htmlspecialchars($_SESSION['success_message']); ?>
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" 
                                data-bs-dismiss="toast"></button>
                    </div>
                </div>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (count($items) > 0): ?>
            <div class="row g-4">
                <!-- Cart Items -->
                <div class="col-lg-8">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-semibold text-dark mb-0">Daftar Tiket</h5>
                        <small class="text-muted"><?php echo count($items); ?> item</small>
                    </div>

                    <?php foreach ($items as $item): 
                        $subtotal = $item['price'] * $item['quantity'];
                        // ✅ Fallback jika category kosong (meski seharusnya tidak terjadi lagi)
                        $category = htmlspecialchars($item['category'] ?? 'Event');
                    ?>
                        <div class="cart-item" id="item-<?php echo $item['cart_id']; ?>">
                            <div class="d-flex gap-3">
                                <!-- Image -->
                                <div class="flex-shrink-0">
                                    <?php if (!empty($item['event_image'])): ?>
                                        <img src="/viagogo/uploads/<?php echo htmlspecialchars($item['event_image']); ?>" 
                                             class="cart-item-image" 
                                             alt="<?php echo htmlspecialchars($item['event_title']); ?>"
                                             onerror="this.src='/viagogo/assets/img/placeholder-event.jpg';">
                                    <?php else: ?>
                                        <div class="cart-item-image bg-light d-flex align-items-center justify-content-center">
                                            <i class="bi bi-ticket-perforated text-muted" style="font-size: 1.5rem;"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Info -->
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5><?php echo htmlspecialchars($item['event_title']); ?></h5>
                                            <div class="cart-item-meta">
                                                <!-- ✅ Gunakan $category yang sudah di-escape -->
                                                <span class="badge badge-category bg-info text-white me-2">
                                                    <?php echo $category; ?>
                                                </span>
                                                <i class="bi bi-calendar-event me-1"></i>
                                                <?php echo date('d M Y', strtotime($item['event_date'])); ?>
                                            </div>
                                            <div class="cart-item-meta">
                                                <i class="bi bi-geo-alt me-1"></i>
                                                <?php echo htmlspecialchars($item['city']); ?>
                                            </div>
                                            <div class="mt-2">
                                                <span class="ticket-type"><?php echo htmlspecialchars($item['ticket_type']); ?></span>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div class="price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></div>
                                            <button type="button" 
                                                    class="remove-btn mt-2"
                                                    data-cart-id="<?php echo $item['cart_id']; ?>"
                                                    title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Quantity + Subtotal -->
                                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                                        <div class="quantity-group">
                                            <button class="quantity-btn minus" data-cart-id="<?php echo $item['cart_id']; ?>">−</button>
                                            <input type="number" 
                                                   class="quantity-input" 
                                                   value="<?php echo $item['quantity']; ?>" 
                                                   min="1" 
                                                   max="<?php echo $item['available_quantity']; ?>"
                                                   data-cart-id="<?php echo $item['cart_id']; ?>">
                                            <button class="quantity-btn plus" data-cart-id="<?php echo $item['cart_id']; ?>">+</button>
                                        </div>
                                        <div class="fw-bold">
                                            Rp <?php echo number_format($subtotal, 0, ',', '.'); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="d-flex gap-3 mt-4">
                        <a href="/viagogo/events.php" class="btn btn-secondary-modern">
                            <i class="bi bi-arrow-left me-1"></i> Lanjut Belanja
                        </a>
                        <button type="button" id="updateCartBtn" class="btn btn-outline-primary">
                            <i class="bi bi-arrow-clockwise me-1"></i> Update Keranjang
                        </button>
                    </div>
                </div>

                <!-- Summary -->
                <div class="col-lg-4">
                    <div class="summary-card">
                        <h3 class="summary-title">Ringkasan Pesanan</h3>
                        
                        <div class="summary-row">
                            <span>Total Tiket</span>
                            <span><?php echo count($items); ?> tiket</span>
                        </div>
                        <div class="summary-row">
                            <span>Harga Tiket</span>
                            <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Biaya Layanan</span>
                            <span class="text-success">Gratis</span>
                        </div>
                        
                        <div class="border-top my-3"></div>
                        
                        <div class="summary-row">
                            <span class="fw-bold">Total Bayar</span>
                            <span class="fw-bold summary-total">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                        </div>
                        
                        <a href="/viagogo/checkout.php" class="btn btn-checkout mt-4">
                            <i class="bi bi-credit-card me-2"></i> Lanjut ke Pembayaran
                        </a>
                        
                        <div class="text-center mt-4">
                            <small class="text-muted">
                                <i class="bi bi-shield-check me-1"></i> Pembayaran aman & terenkripsi
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-cart">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M3 3H6L7.11429 14.1429C7.37857 16.7857 7.51071 18.1071 8.17143 18.7679C8.83214 19.4286 10.1536 19.5607 12.7964 19.825H18C19.1046 19.825 20 18.9296 20 17.825V6.625C20 5.92138 19.7206 5.24653 19.2232 4.74915C18.7259 4.25176 18.051 3.97239 17.3474 3.97239H5.49107C4.78746 3.97239 4.11261 4.25176 3.61522 4.74915C3.11784 5.24653 2.83847 5.92138 2.83847 6.625L3 3Z" 
                          stroke="#a0aec0" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M8 21C8.55228 21 9 20.5523 9 20C9 19.4477 8.55228 19 8 19C7.44772 19 7 19.4477 7 20C7 20.5523 7.44772 21 8 21Z" 
                          fill="#cbd5e0"/>
                    <path d="M19 21C19.5523 21 20 20.5523 20 20C20 19.4477 19.5523 19 19 19C18.4477 19 18 19.4477 18 20C18 20.5523 18.4477 21 19 21Z" 
                          fill="#cbd5e0"/>
                </svg>
                <h3>Keranjang Anda Kosong</h3>
                <p>Belum ada tiket yang ditambahkan. Temukan event favorit Anda!</p>
                <a href="/viagogo/events.php" class="btn btn-primary px-4 py-2">
                    <i class="bi bi-search me-1"></i> Jelajahi Event
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Hidden Form for Updates -->
<form id="cartUpdateForm" method="POST" action="/viagogo/cart.php">
    <input type="hidden" name="update_cart" value="1">
    <?php foreach ($items as $item): ?>
        <input type="hidden" 
               name="quantity[<?php echo $item['cart_id']; ?>]" 
               class="quantity-field-<?php echo $item['cart_id']; ?>"
               value="<?php echo $item['quantity']; ?>">
    <?php endforeach; ?>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Quantity Stepper
    document.querySelectorAll('.quantity-btn').forEach(button => {
        button.addEventListener('click', function() {
            const cartId = this.dataset.cartId;
            const input = document.querySelector(`input[data-cart-id="${cartId}"]`);
            let value = parseInt(input.value);
            const max = parseInt(input.max);
            const min = 1;

            if (this.classList.contains('plus') && value < max) {
                input.value = value + 1;
            } else if (this.classList.contains('minus') && value > min) {
                input.value = value - 1;
            }

            // Update hidden field
            document.querySelector(`.quantity-field-${cartId}`).value = input.value;
        });
    });

    // Update hidden fields on direct input
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', function() {
            const cartId = this.dataset.cartId;
            let value = parseInt(this.value);
            const max = parseInt(this.max);
            const min = 1;
            value = Math.max(min, Math.min(max, value));
            this.value = value;
            document.querySelector(`.quantity-field-${cartId}`).value = value;
        });
    });

    // Update Cart Button
    document.getElementById('updateCartBtn')?.addEventListener('click', function() {
        document.getElementById('cartUpdateForm').submit();
    });

    // Remove Item
    document.querySelectorAll('.remove-btn').forEach(button => {
        button.addEventListener('click', function() {
            const cartId = this.dataset.cartId;
            if (confirm('Yakin ingin menghapus tiket ini dari keranjang?')) {
                fetch('/viagogo/cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=remove_item&cart_id=${cartId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById(`item-${cartId}`).style.opacity = '0';
                        setTimeout(() => {
                            document.getElementById(`item-${cartId}`).remove();
                            if (document.querySelectorAll('.cart-item').length === 0) {
                                location.reload();
                            }
                        }, 300);
                    }
                });
            }
        });
    });

    // Auto-hide toast
    setTimeout(() => {
        const toast = document.querySelector('.toast');
        if (toast) toast.classList.remove('show');
    }, 5000);
});
</script>

<?php
$stmt->close();
if ($conn instanceof mysqli) $conn->close();
?>

<?php include 'includes/footer.php'; ?>