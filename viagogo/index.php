<?php
require_once 'config/database.php';
require_once 'config/session.php';

$conn = getDBConnection();

// Fetch featured events
$query = "SELECT e.*, a.full_name as created_by_name 
          FROM events e 
          LEFT JOIN admins a ON e.created_by = a.id 
          WHERE e.status = 'active' 
          ORDER BY e.event_date ASC 
          LIMIT 6";

$result = $conn->query($query);

if (!$result) {
    error_log("Query error in index.php: " . $conn->error);
    $result = false;
}

$page_title = 'Beranda - Viagogo';
include 'includes/header.php';
?>

<style>
    /* Modern Hero Section */
    .hero-gradient {
        background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
        border-radius: 16px;
        box-shadow: 0 8px 30px rgba(37, 117, 252, 0.4);
        position: relative;
        overflow: hidden;
    }
    .hero-gradient::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
        transform: rotate(30deg);
    }

    /* Event Card Styling */
    .event-card {
        transition: all 0.35s ease;
        border: none;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 6px 16px rgba(0,0,0,0.08);
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .event-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 24px rgba(0,0,0,0.15);
    }
    .event-image {
        height: 180px;
        object-fit: cover;
        width: 100%;
        transition: transform 0.4s ease;
    }
    .event-card:hover .event-image {
        transform: scale(1.05);
    }
    .card-body {
        padding: 1.25rem;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }
    .card-title {
        font-weight: 700;
        font-size: 1.25rem;
        color: #2d3748;
        margin-bottom: 0.5rem;
    }
    .event-meta {
        font-size: 0.9rem;
        color: #718096;
        margin-bottom: 0.25rem;
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }
    .category-badge {
        position: absolute;
        top: 12px;
        right: 12px;
        background: rgba(255,255,255,0.9);
        border-radius: 20px;
        padding: 4px 12px;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .btn-detail {
        margin-top: auto;
        font-weight: 600;
        padding: 0.5rem 1rem;
        border-radius: 8px;
    }

    /* No Events State */
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: #718096;
    }
    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: #cbd5e0;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .hero-gradient {
            border-radius: 12px;
        }
        .event-image {
            height: 150px;
        }
    }
</style>

<!-- Hero Section -->
<section class="container-fluid mt-4 mb-5">
    <div class="hero-gradient text-white text-center py-5 px-3">
        <div class="container">
            <h1 class="display-5 fw-bold mb-3">
                <i class="bi bi-ticket-perforated me-2"></i> Selamat Datang di <span class="text-white">Viagogo</span>
            </h1>
            <p class="lead mb-4 opacity-90">
                Platform terpercaya untuk membeli tiket event favorit Anda — konser, festival, olahraga & lebih!
            </p>
            <div class="d-inline-flex gap-3 flex-wrap justify-content-center">
                <a href="/viagogo/events.php" class="btn btn-light btn-lg px-4 fw-semibold shadow">
                    <i class="bi bi-search me-1"></i> Jelajahi Event
                </a>
                <a href="/viagogo/sell.php" class="btn btn-outline-light btn-lg px-4 fw-semibold">
                    <i class="bi bi-upload me-1"></i> Jual Tiket
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Featured Events -->
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark">
            <i class="bi bi-star-fill text-warning me-2"></i> Event Unggulan
        </h2>
        <a href="/viagogo/events.php" class="text-primary fw-medium text-decoration-none d-flex align-items-center">
            Lihat Semua <i class="bi bi-chevron-right ms-1"></i>
        </a>
    </div>

    <?php if ($result && $result->num_rows > 0): ?>
        <div class="row g-4">
            <?php while ($event = $result->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card event-card">
                        <div class="position-relative">
                            <?php if (!empty($event['image'])): ?>
                                <img src="/viagogo/uploads/<?php echo htmlspecialchars($event['image']); ?>" 
                                     class="event-image" 
                                     alt="<?php echo htmlspecialchars($event['title']); ?>"
                                     onerror="this.onerror=null; this.src='/viagogo/assets/img/placeholder-event.jpg';">
                            <?php else: ?>
                                <div class="event-image bg-light d-flex align-items-center justify-content-center text-muted">
                                    <i class="bi bi-music-note-list" style="font-size: 3rem;"></i>
                                </div>
                            <?php endif; ?>

                            <!-- Category Badge -->
                            <span class="category-badge bg-white text-dark">
                                <?php echo htmlspecialchars($event['category']); ?>
                            </span>
                        </div>

                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h5>

                            <div class="event-meta">
                                <i class="bi bi-calendar-event"></i>
                                <span>
                                    <?php echo date('d M Y', strtotime($event['event_date'])); ?>
                                </span>
                            </div>
                            <div class="event-meta">
                                <i class="bi bi-clock"></i>
                                <span>
                                    <?php echo date('H:i', strtotime($event['event_date'])); ?> WIB
                                </span>
                            </div>
                            <div class="event-meta">
                                <i class="bi bi-geo-alt"></i>
                                <span><?php echo htmlspecialchars($event['city']); ?></span>
                            </div>

                            <a href="/viagogo/event_detail.php?id=<?php echo $event['id']; ?>" 
                               class="btn btn-primary btn-detail w-100 mt-3">
                                <i class="bi bi-ticket-detailed me-1"></i> Lihat Detail & Beli
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state rounded-3 bg-light p-4">
            <i class="bi bi-calendar-x text-muted"></i>
            <h4 class="mb-2">Belum Ada Event Aktif</h4>
            <p class="mb-0">Event baru akan segera hadir. Pantau terus halaman ini!</p>
        </div>
    <?php endif; ?>
</div>

<!-- Optional: CTA Section -->
<section class="container-fluid mt-5">
    <div class="bg-light rounded-4 p-5 text-center">
        <div class="container">
            <h3 class="fw-bold mb-3">Ingin Jual Tiket?</h3>
            <p class="text-muted mb-4">Jual tiket event Anda dengan cepat, aman, dan tanpa ribet.</p>
            <a href="/viagogo/sell.php" class="btn btn-outline-primary btn-lg px-5 fw-semibold">
                <i class="bi bi-cash-coin me-2"></i> Mulai Jual Sekarang
            </a>
        </div>
    </div>
</section>

<?php
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<!-- Ensure Bootstrap Icons is loaded in header -->
<!-- If not yet: <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"> -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/viagogo/assets/js/script.js"></script>

<?php include 'includes/footer.php'; ?>