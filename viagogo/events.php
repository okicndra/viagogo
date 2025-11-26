<?php
require_once 'config/database.php';
require_once 'config/session.php';

$conn = getDBConnection();

// Filter parameters
$category = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT e.*, a.full_name as created_by_name 
          FROM events e 
          LEFT JOIN admins a ON e.created_by = a.id 
          WHERE e.status = 'active'";
$params = [];
$types = '';

if (!empty($category)) {
    $query .= " AND e.category = ?";
    $params[] = $category;
    $types .= 's';
}

if (!empty($search)) {
    $query .= " AND (e.title LIKE ? OR e.description LIKE ? OR e.venue LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

$query .= " ORDER BY e.event_date ASC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get categories for filter
$categories_query = "SELECT DISTINCT category FROM events WHERE status = 'active' ORDER BY category";
$categories_result = $conn->query($categories_query);

$page_title = 'Semua Event • Viagogo';
include 'includes/header.php';
?>

<style>
    /* Filter Sidebar */
    .filter-card {
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.05);
        border: none;
        overflow: hidden;
    }
    .filter-header {
        background: linear-gradient(135deg, #4f46e5 0%, #7e22ce 100%);
        color: white;
        padding: 1.25rem;
    }
    .filter-body {
        padding: 1.5rem;
    }

    /* Event Cards */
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
        transform: translateY(-6px);
        box-shadow: 0 12px 24px rgba(0,0,0,0.12);
    }
    .event-image {
        height: 180px;
        object-fit: cover;
        width: 100%;
        transition: transform 0.4s ease;
    }
    .event-card:hover .event-image {
        transform: scale(1.03);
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
        border-radius: 50px;
        padding: 4px 14px;
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }
    .btn-detail {
        margin-top: auto;
        font-weight: 600;
        padding: 0.5rem 1rem;
        border-radius: 8px;
    }

    /* Mobile Filter Accordion */
    .mobile-filter-btn {
        background: linear-gradient(135deg, #4f46e5, #7e22ce);
        color: white;
        border: none;
        border-radius: 12px;
        padding: 1rem;
        font-weight: 600;
        box-shadow: 0 4px 12px rgba(126, 34, 206, 0.3);
    }
    .mobile-filter-content {
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        overflow: hidden;
        margin-top: 1rem;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: #718096;
    }
    .empty-state i {
        font-size: 3.5rem;
        margin-bottom: 1rem;
        color: #cbd5e0;
    }

    @media (max-width: 767px) {
        .desktop-filter {
            display: none;
        }
        .mobile-filter {
            display: block;
        }
    }
    @media (min-width: 768px) {
        .mobile-filter {
            display: none;
        }
    }
</style>

<!-- Header Section -->
<section class="container-fluid mt-4 mb-4">
    <div class="bg-white rounded-4 p-5 text-center shadow-sm">
        <h1 class="fw-bold text-dark mb-3">
            <i class="bi bi-calendar-event me-2 text-primary"></i> Semua Event
        </h1>
        <p class="text-muted lead">
            Temukan event favorit Anda — konser, festival, seminar, olahraga & lainnya
        </p>
    </div>
</section>

<div class="container">
    <div class="row g-4">
        <!-- Desktop Sidebar -->
        <div class="col-lg-3 desktop-filter">
            <div class="filter-card">
                <div class="filter-header">
                    <h5 class="mb-0"><i class="bi bi-sliders me-2"></i> Filter Event</h5>
                </div>
                <div class="filter-body">
                    <form method="GET" action="">
                        <div class="mb-4">
                            <label for="search" class="form-label fw-medium">Cari Event</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Judul, lokasi, deskripsi...">
                        </div>
                        
                        <div class="mb-4">
                            <label for="category" class="form-label fw-medium">Kategori</label>
                            <select class="form-select" id="category" name="category">
                                <option value="">Semua Kategori</option>
                                <?php 
                                // Reset result pointer (since it was used in while loop earlier)
                                $categories_result->data_seek(0);
                                while ($cat = $categories_result->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                            <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['category']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-funnel me-2"></i> Terapkan Filter
                            </button>
                            <a href="/viagogo/events.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-clockwise me-2"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Mobile Filter -->
        <div class="col-12 mobile-filter">
            <button class="mobile-filter-btn w-100 d-flex justify-content-between align-items-center" 
                    type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapse">
                <span><i class="bi bi-funnel me-2"></i> Filter Event</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="collapse mobile-filter-content" id="filterCollapse">
                <div class="p-3 bg-white">
                    <form method="GET" action="">
                        <div class="mb-3">
                            <input type="text" class="form-control" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Cari event...">
                        </div>
                        <div class="mb-3">
                            <select class="form-select" name="category">
                                <option value="">Semua Kategori</option>
                                <?php 
                                $categories_result->data_seek(0);
                                while ($cat = $categories_result->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                            <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['category']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                Terapkan
                            </button>
                            <a href="/viagogo/events.php" class="btn btn-outline-secondary">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Event Grid -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold text-dark">
                    <i class="bi bi-ticket-perforated me-2 text-primary"></i> Event Tersedia
                    <small class="text-muted ms-2">(<?php echo $result->num_rows; ?>)</small>
                </h2>
                <?php if ($search || $category): ?>
                    <span class="badge bg-info">
                        Filter aktif
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($result->num_rows > 0): ?>
                <div class="row g-4">
                    <?php while ($event = $result->fetch_assoc()): ?>
                        <div class="col-md-6 col-xl-4">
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

                                    <span class="category-badge">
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

                                    <p class="text-muted mt-2" style="font-size: 0.9rem;">
                                        <?php echo substr(strip_tags($event['description']), 0, 80) . (strlen($event['description']) > 80 ? '...' : ''); ?>
                                    </p>

                                    <a href="/viagogo/event_detail.php?id=<?php echo $event['id']; ?>" 
                                       class="btn btn-outline-primary btn-detail w-100 mt-2">
                                        <i class="bi bi-eye me-1"></i> Lihat Detail
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state rounded-3 bg-light">
                    <i class="bi bi-search text-muted"></i>
                    <h4 class="mb-2">Tidak ada event yang sesuai</h4>
                    <p class="mb-3">Coba ubah kata kunci pencarian atau reset filter.</p>
                    <a href="/viagogo/events.php" class="btn btn-primary">
                        <i class="bi bi-arrow-clockwise me-1"></i> Lihat Semua Event
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$stmt->close();
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/viagogo/assets/js/script.js"></script>

<?php include 'includes/footer.php'; ?>