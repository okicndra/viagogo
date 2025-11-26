<?php
require_once 'config/database.php';
require_once 'config/session.php';

$event_id = $_GET['id'] ?? 0;

if (!$event_id || !is_numeric($event_id)) {
    $_SESSION['error_message'] = 'Event tidak ditemukan.';
    header('Location: /viagogo/events.php');
    exit();
}

$conn = getDBConnection();

// Get event details
$stmt = $conn->prepare("SELECT e.*, a.full_name as created_by_name 
                        FROM events e 
                        LEFT JOIN admins a ON e.created_by = a.id 
                        WHERE e.id = ? AND e.status = 'active'");
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error_message'] = 'Event tidak ditemukan atau sudah tidak aktif.';
    header('Location: /viagogo/events.php');
    exit();
}

$event = $result->fetch_assoc();

// Get tickets for this event
$tickets_stmt = $conn->prepare("SELECT * FROM tickets WHERE event_id = ? AND status = 'active' ORDER BY price ASC");
$tickets_stmt->bind_param("i", $event_id);
$tickets_stmt->execute();
$tickets_result = $tickets_stmt->get_result();

$page_title = htmlspecialchars($event['title']);
include 'includes/header.php';
?>

<style>
    /* Detail Page Specific Styling */
    .event-header {
        background: linear-gradient(135deg, #4f46e5 0%, #7e22ce 100%);
        color: white;
        border-radius: 16px;
        overflow: hidden;
        margin-bottom: 2rem;
        box-shadow: 0 10px 25px rgba(126, 34, 206, 0.3);
    }
    .event-header-img {
        height: 300px;
        object-fit: cover;
        width: 100%;
    }
    .event-header-content {
        padding: 2rem;
    }
    .event-category-badge {
        background: rgba(255,255,255,0.2);
        padding: 0.35rem 1rem;
        border-radius: 50px;
        font-size: 0.85rem;
        font-weight: 600;
        letter-spacing: 0.5px;
    }

    /* Ticket Cards */
    .ticket-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.5rem;
        transition: all 0.3s ease;
        background: #fff;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .ticket-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        border-color: #cbd5e1;
    }
    .ticket-type {
        font-size: 1.25rem;
        font-weight: 700;
        color: #2d3748;
    }
    .ticket-price {
        font-size: 1.5rem;
        font-weight: 800;
        color: #4f46e5;
        margin: 0.5rem 0;
    }
    .ticket-desc {
        color: #718096;
        font-size: 0.9rem;
        margin-bottom: 1rem;
    }
    .ticket-stock {
        font-size: 0.9rem;
        margin-bottom: 1.25rem;
        color: #4a5568;
    }
    .stock-low {
        color: #e53e3e;
        font-weight: 600;
    }

    /* Quantity Input */
    .quantity-group {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 1.25rem;
    }
    .quantity-btn {
        width: 36px;
        height: 36px;
        font-weight: bold;
        background: #f7fafc;
        border: 1px solid #e2e8f0;
        cursor: pointer;
        border-radius: 6px;
    }
    .quantity-input {
        width: 60px;
        text-align: center;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 0.35rem;
    }

    /* Toast */
    .toast-container {
        position: fixed;
        bottom: 1rem;
        right: 1rem;
        z-index: 9999;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .event-header-img {
            height: 200px;
        }
        .event-header-content {
            padding: 1.5rem;
        }
    }
</style>

<!-- Toast Container (for messages) -->
<div class="toast-container"></div>

<!-- Event Header Banner -->
<section class="container">
    <div class="event-header">
        <?php if (!empty($event['image'])): ?>
            <img src="/viagogo/uploads/<?php echo htmlspecialchars($event['image']); ?>" 
                 class="event-header-img" 
                 alt="<?php echo htmlspecialchars($event['title']); ?>"
                 onerror="this.onerror=null; this.src='/viagogo/assets/img/placeholder-event.jpg';">
        <?php else: ?>
            <div class="event-header-img bg-light d-flex align-items-center justify-content-center">
                <i class="bi bi-ticket-perforated text-white-50" style="font-size: 5rem;"></i>
            </div>
        <?php endif; ?>

        <div class="event-header-content">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <span class="event-category-badge">
                        <?php echo htmlspecialchars($event['category']); ?>
                    </span>
                </div>
                <span class="badge bg-light text-dark">
                    <i class="bi bi-calendar-event me-1"></i>
                    <?php echo date('d M Y', strtotime($event['event_date'])); ?>
                </span>
            </div>

            <h1 class="fw-bold mb-2" style="font-size: 2rem;"><?php echo htmlspecialchars($event['title']); ?></h1>
            
            <div class="d-flex align-items-center gap-2 text-white-90">
                <i class="bi bi-geo-alt-fill me-1"></i>
                <span><?php echo htmlspecialchars($event['venue']); ?>, <?php echo htmlspecialchars($event['city']); ?></span>
            </div>
        </div>
    </div>
</section>

<!-- Event Info & Tickets -->
<div class="container">
    <div class="row g-4">
        <!-- Event Description -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
                <h3 class="fw-bold mb-4">
                    <i class="bi bi-info-circle me-2 text-primary"></i> Informasi Event
                </h3>

                <div class="mb-4">
                    <h5 class="fw-semibold text-dark mb-2">📆 Tanggal & Waktu</h5>
                    <p class="fs-5 mb-1">
                        <i class="bi bi-calendar-event me-2"></i>
                        <?php echo date('l, d F Y', strtotime($event['event_date'])); ?>
                    </p>
                    <p class="text-muted">
                        <i class="bi bi-clock me-2"></i>
                        Pukul <?php echo date('H:i', strtotime($event['event_date'])); ?> WIB
                    </p>
                </div>

                <div class="mb-4">
                    <h5 class="fw-semibold text-dark mb-2">📍 Lokasi</h5>
                    <p class="fs-5 mb-1">
                        <i class="bi bi-building me-2"></i>
                        <?php echo htmlspecialchars($event['venue']); ?>
                    </p>
                    <p class="text-muted mb-0">
                        <i class="bi bi-geo-alt me-2"></i>
                        <?php echo htmlspecialchars($event['city']); ?>
                    </p>
                </div>

                <?php if (!empty($event['description'])): ?>
                    <div>
                        <h5 class="fw-semibold text-dark mb-2">📝 Deskripsi</h5>
                        <div class="fs-6 text-muted">
                            <?php echo nl2br(htmlspecialchars($event['description'])); ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Ticket Section -->
        <div class="col-lg-5">
            <div class="sticky-top" style="top: 20px;">
                <div class="card border-0 shadow-sm rounded-3 p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="fw-bold mb-0">
                            <i class="bi bi-ticket-detailed me-2 text-success"></i> Tiket Tersedia
                        </h3>
                        <span class="badge bg-secondary">
                            <?php echo $tickets_result->num_rows; ?> jenis
                        </span>
                    </div>

                    <?php if ($tickets_result->num_rows > 0): ?>
                        <div class="row g-3">
                            <?php while ($ticket = $tickets_result->fetch_assoc()): ?>
                                <div class="col-12">
                                    <div class="ticket-card">
                                        <div>
                                            <div class="ticket-type">
                                                <?php echo htmlspecialchars($ticket['ticket_type']); ?>
                                            </div>
                                            <div class="ticket-price">
                                                Rp <?php echo number_format($ticket['price'], 0, ',', '.'); ?>
                                            </div>
                                            <?php if (!empty($ticket['description'])): ?>
                                                <p class="ticket-desc mb-2">
                                                    <?php echo htmlspecialchars($ticket['description']); ?>
                                                </p>
                                            <?php endif; ?>

                                            <div class="ticket-stock">
                                                <i class="bi bi-ticket me-1"></i>
                                                <strong>Stok:</strong>
                                                <span class="<?php echo $ticket['available_quantity'] <= 5 ? 'stock-low' : ''; ?>">
                                                    <?php echo $ticket['available_quantity']; ?> tiket
                                                </span>
                                            </div>
                                        </div>

                                        <?php if ($ticket['available_quantity'] > 0): ?>
                                            <div class="mt-auto">
                                                <?php if (isUserLoggedIn()): ?>
                                                    <form method="POST" action="/viagogo/add_to_cart.php" class="mt-3">
                                                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                                        <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                                        <div class="quantity-group">
                                                            <button type="button" class="quantity-btn minus" 
                                                                    onclick="changeQuantity(this, -1)">−</button>
                                                            <input type="number" 
                                                                   name="quantity" 
                                                                   value="1" 
                                                                   min="1" 
                                                                   max="<?php echo $ticket['available_quantity']; ?>"
                                                                   class="quantity-input text-center"
                                                                   onchange="validateQuantity(this)">
                                                            <button type="button" class="quantity-btn plus" 
                                                                    onclick="changeQuantity(this, 1)">+</button>
                                                        </div>
                                                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mt-2">
                                                            <i class="bi bi-cart-plus me-2"></i> Tambah ke Keranjang
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <a href="/viagogo/login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                                                       class="btn btn-outline-primary w-100 py-2 fw-semibold mt-3">
                                                        <i class="bi bi-box-arrow-in-right me-2"></i> Login untuk Beli
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <button class="btn btn-outline-secondary w-100 py-2 mt-3" disabled>
                                                <i class="bi bi-x-circle me-2"></i> Tiket Habis
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-ticket-x fs-1 text-muted mb-3 d-block"></i>
                            <p class="text-muted">Tidak ada tiket tersedia untuk event ini.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Mobile CTA -->
                <div class="d-lg-none mt-4">
                    <div class="bg-white rounded-3 p-3 shadow-sm d-flex justify-content-between align-items-center">
                        <div>
                            <div class="h5 mb-0 text-primary fw-bold">
                                Rp <?php 
                                    $tickets_result->data_seek(0);
                                    $first = $tickets_result->fetch_assoc();
                                    echo $first ? number_format($first['price'], 0, ',', '.') : '—';
                                ?>
                            </div>
                            <small class="text-muted">Mulai dari</small>
                        </div>
                        <?php if ($tickets_result->num_rows > 0 && isUserLoggedIn()): ?>
                            <button class="btn btn-primary px-4" 
                                    onclick="document.querySelector('.ticket-card form').submit()">
                                <i class="bi bi-cart me-1"></i> Beli Tiket
                            </button>
                        <?php elseif ($tickets_result->num_rows > 0): ?>
                            <a href="/viagogo/login.php" class="btn btn-primary px-4">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Login
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function changeQuantity(button, delta) {
    const input = button.closest('.ticket-card').querySelector('input[name="quantity"]');
    let value = parseInt(input.value) || 1;
    const max = parseInt(input.max);
    const min = 1;
    value = Math.max(min, Math.min(max, value + delta));
    input.value = value;
}

function validateQuantity(input) {
    let value = parseInt(input.value) || 1;
    const max = parseInt(input.max);
    const min = 1;
    input.value = Math.max(min, Math.min(max, value));
}

// Show toast if session message exists
document.addEventListener('DOMContentLoaded', function() {
    <?php if (isset($_SESSION['success_message'])): ?>
        showToast('success', '<?php echo addslashes($_SESSION['success_message']); ?>');
        <?php unset($_SESSION['success_message']); ?>
    <?php elseif (isset($_SESSION['error_message'])): ?>
        showToast('danger', '<?php echo addslashes($_SESSION['error_message']); ?>');
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
});

function showToast(type, message) {
    const toastContainer = document.querySelector('.toast-container');
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-bg-${type} border-0 show`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}-fill me-2"></i>
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    // Auto hide after 5s
    setTimeout(() => {
        const bsToast = bootstrap.Toast.getInstance(toast) || new bootstrap.Toast(toast);
        bsToast.hide();
        toast.addEventListener('hidden.bs.toast', () => toast.remove());
    }, 5000);
}
</script>

<?php
$stmt->close();
$tickets_stmt->close();
if ($conn instanceof mysqli) $conn->close();
?>

<?php include 'includes/footer.php'; ?>