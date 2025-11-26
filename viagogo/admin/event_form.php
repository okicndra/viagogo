<?php
require_once '../config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$conn = getDBConnection();
$event_id = $_GET['id'] ?? 0;
$event = null;
$error = '';
$success = '';

if ($event_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $event = $result->fetch_assoc();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $category = $_POST['category'] ?? '';
    $venue = $_POST['venue'] ?? '';
    $city = $_POST['city'] ?? '';
    $event_date = $_POST['event_date'] ?? '';
    $status = $_POST['status'] ?? 'active';
    
    if (empty($title) || empty($venue) || empty($city) || empty($event_date)) {
        $error = 'Silakan isi semua field yang wajib!';
    } else {
        $admin_id = getCurrentUserId();
        
        // Handle image upload
        $image = $event['image'] ?? '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            // Use absolute path for upload directory
            $upload_dir = __DIR__ . '/../uploads/';
            
            // Create directory if it doesn't exist
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Validate file
            $file_name = $_FILES['image']['name'];
            $file_tmp = $_FILES['image']['tmp_name'];
            $file_size = $_FILES['image']['size'];
            $file_error = $_FILES['image']['error'];
            
            // Check for upload errors
            if ($file_error === UPLOAD_ERR_OK) {
                // Get file extension
                $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                // Validate extension
                if (in_array($file_extension, $allowed_extensions)) {
                    // Validate file size (max 5MB)
                    $max_size = 5 * 1024 * 1024; // 5MB
                    if ($file_size <= $max_size) {
                        // Generate unique filename
                        $new_filename = 'event_' . time() . '_' . uniqid() . '.' . $file_extension;
                        $upload_path = $upload_dir . $new_filename;
                        
                        // Move uploaded file
                        if (move_uploaded_file($file_tmp, $upload_path)) {
                            // Delete old image if exists
                            if (!empty($image) && file_exists($upload_dir . $image)) {
                                @unlink($upload_dir . $image);
                            }
                            $image = $new_filename;
                        } else {
                            $error = 'Gagal mengupload gambar!';
                        }
                    } else {
                        $error = 'Ukuran file terlalu besar! Maksimal 5MB.';
                    }
                } else {
                    $error = 'Format file tidak didukung! Hanya JPG, PNG, GIF, dan WEBP yang diizinkan.';
                }
            } else {
                $error = 'Terjadi kesalahan saat upload gambar!';
            }
        } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            // Handle other upload errors
            $upload_errors = [
                UPLOAD_ERR_INI_SIZE => 'File melebihi ukuran maksimal yang diizinkan server.',
                UPLOAD_ERR_FORM_SIZE => 'File melebihi ukuran maksimal form.',
                UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian.',
                UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan.',
                UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk.',
                UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP.'
            ];
            $error = $upload_errors[$_FILES['image']['error']] ?? 'Terjadi kesalahan saat upload gambar!';
        }
        
        if ($event_id > 0) {
            // Update
            $stmt = $conn->prepare("UPDATE events SET title = ?, description = ?, category = ?, venue = ?, city = ?, event_date = ?, status = ?, image = ? WHERE id = ?");
            $stmt->bind_param("ssssssssi", $title, $description, $category, $venue, $city, $event_date, $status, $image, $event_id);
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO events (title, description, category, venue, city, event_date, status, image, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssi", $title, $description, $category, $venue, $city, $event_date, $status, $image, $admin_id);
        }
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = $event_id > 0 ? 'Event berhasil diperbarui!' : 'Event berhasil ditambahkan!';
            header('Location: /viagogo/admin/events.php');
            exit();
        } else {
            $error = 'Terjadi kesalahan!';
        }
    }
}

$page_title = $event_id > 0 ? 'Edit Event' : 'Tambah Event';
?>

<div class="col-md-9 ms-sm-auto col-lg-10 admin-content">
    <h2 class="mb-4">
        <i class="bi bi-<?php echo $event_id > 0 ? 'pencil' : 'plus-circle'; ?>"></i> 
        <?php echo $event_id > 0 ? 'Edit Event' : 'Tambah Event'; ?>
    </h2>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label for="title" class="form-label">Judul Event <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo htmlspecialchars($event['title'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="description" name="description" rows="5"><?php echo htmlspecialchars($event['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category" class="form-label">Kategori</label>
                                    <input type="text" class="form-control" id="category" name="category" 
                                           value="<?php echo htmlspecialchars($event['category'] ?? ''); ?>" 
                                           placeholder="Contoh: Music, Sports, etc.">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="active" <?php echo ($event['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo ($event['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                        <option value="sold_out" <?php echo ($event['status'] ?? '') === 'sold_out' ? 'selected' : ''; ?>>Sold Out</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="venue" class="form-label">Venue <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="venue" name="venue" 
                                   value="<?php echo htmlspecialchars($event['venue'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="city" class="form-label">Kota <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="city" name="city" 
                                           value="<?php echo htmlspecialchars($event['city'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="event_date" class="form-label">Tanggal & Waktu <span class="text-danger">*</span></label>
                                    <input type="datetime-local" class="form-control" id="event_date" name="event_date" 
                                           value="<?php echo $event ? date('Y-m-d\TH:i', strtotime($event['event_date'])) : ''; ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="image" class="form-label">Gambar Event</label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" onchange="previewImage(this)">
                            <small class="text-muted">Format: JPG, PNG, GIF, WEBP. Maksimal 5MB</small>
                            
                            <?php if ($event && !empty($event['image'])): ?>
                                <div class="mt-2" id="current-image">
                                    <p class="text-muted small mb-2">Gambar saat ini:</p>
                                    <img src="/viagogo/uploads/<?php echo htmlspecialchars($event['image']); ?>" 
                                         class="img-thumbnail" 
                                         style="max-width: 200px; max-height: 200px; object-fit: cover;"
                                         alt="Current image"
                                         onerror="this.style.display='none'; document.getElementById('current-image').innerHTML='<p class=\'text-danger small\'>Gambar tidak ditemukan</p>'">
                                    <p class="text-muted small mt-1"><?php echo htmlspecialchars($event['image']); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mt-2" id="image-preview" style="display: none;">
                                <p class="text-muted small mb-2">Preview gambar baru:</p>
                                <img id="preview-img" class="img-thumbnail" style="max-width: 200px; max-height: 200px; object-fit: cover;" alt="Preview">
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="/viagogo/admin/events.php" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('image-preview');
    const previewImg = document.getElementById('preview-img');
    const currentImage = document.getElementById('current-image');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.style.display = 'block';
            if (currentImage) {
                currentImage.style.display = 'none';
            }
        };
        
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.display = 'none';
        if (currentImage) {
            currentImage.style.display = 'block';
        }
    }
}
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

