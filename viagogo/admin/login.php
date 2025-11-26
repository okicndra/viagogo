<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Redirect if already logged in as admin
if (isAdminLoggedIn()) {
    header('Location: /viagogo/admin/index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!empty($username) && !empty($password)) {
        $conn = getDBConnection();
        
        // Check admin
        $stmt = $conn->prepare("SELECT id, username, email, password, full_name FROM admins WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $admin = $result->fetch_assoc();
            
            // Plain text password comparison (⚠️ For demo only)
            if ($password === $admin['password']) {
                $_SESSION['user_id'] = $admin['id'];
                $_SESSION['username'] = $admin['username'];
                $_SESSION['user_type'] = 'admin';
                $_SESSION['full_name'] = $admin['full_name'];
                
                header('Location: /viagogo/admin/index.php');
                exit();
            } else {
                $error = 'Password yang Anda masukkan salah.';
            }
        } else {
            $error = 'Akun admin tidak ditemukan.';
        }
        
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
    } else {
        $error = 'Silakan isi username/email dan password.';
    }
}

$page_title = 'Admin Login • Viagogo';
include '../includes/header.php';
?>

<style>
    .login-container {
        min-height: 85vh;
        display: flex;
        align-items: center;
        padding: 1.5rem;
    }

    .login-card {
        border: none;
        border-radius: 20px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        overflow: hidden;
        max-width: 480px;
        width: 100%;
        margin: 0 auto;
    }

    .login-header {
        background: linear-gradient(135deg, #1e40af 0%, #4f46e5 100%);
        color: white;
        padding: 2.5rem 2rem;
        text-align: center;
    }

    .login-header h2 {
        font-weight: 700;
        font-size: 1.8rem;
        margin-bottom: 0.5rem;
    }

    .login-header p {
        opacity: 0.9;
        font-size: 1rem;
    }

    .login-body {
        padding: 2.5rem;
        background: white;
    }

    .input-group {
        position: relative;
        margin-bottom: 1.5rem;
    }

    .input-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: #2d3748;
    }

    .input-with-icon {
        position: relative;
    }

    .input-with-icon i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #a0aec0;
        pointer-events: none;
    }

    .form-control {
        padding-left: 2.75rem !important;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        height: 52px;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
    }

    .btn-login {
        background: linear-gradient(135deg, #1e40af, #4f46e5);
        border: none;
        padding: 14px;
        font-weight: 600;
        font-size: 1.05rem;
        border-radius: 12px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
    }

    .btn-login:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(79, 70, 229, 0.4);
    }

    .error-alert {
        background: #fee2e2;
        border: 1px solid #fecaca;
        color: #b91c1c;
        padding: 1rem;
        border-radius: 12px;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-weight: 500;
    }

    .error-alert i {
        font-size: 1.25rem;
    }

    .login-footer {
        text-align: center;
        margin-top: 1.5rem;
        color: #64748b;
        font-size: 0.95rem;
    }

    .login-footer a {
        color: #4f46e5;
        font-weight: 600;
        text-decoration: none;
    }

    .login-footer a:hover {
        text-decoration: underline;
    }

    /* Animation */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .login-card {
        animation: fadeInUp 0.6s ease-out;
    }

    @media (max-width: 576px) {
        .login-body {
            padding: 2rem 1.5rem;
        }
        .login-header {
            padding: 2rem 1.5rem;
        }
    }
</style>

<div class="login-container">
    <div class="card login-card">
        <!-- Header - Admin Theme (Blue Gradient) -->
        <div class="login-header">
            <h2><i class="bi bi-shield-lock me-2"></i> Admin Panel</h2>
            <p>Viagogo • Manajemen Event & Tiket</p>
        </div>

        <!-- Body -->
        <div class="login-body">
            <?php if ($error): ?>
                <div class="error-alert">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="input-group">
                    <label for="username">Username atau Email</label>
                    <div class="input-with-icon">
                        <i class="bi bi-person-badge-fill"></i>
                        <input type="text" 
                               class="form-control" 
                               id="username" 
                               name="username" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                               placeholder="contoh: admin atau admin@viagogo.com"
                               required
                               autofocus
                               autocomplete="username">
                    </div>
                </div>

                <div class="input-group">
                    <label for="password">Password</label>
                    <div class="input-with-icon">
                        <i class="bi bi-key-fill"></i>
                        <input type="password" 
                               class="form-control" 
                               id="password" 
                               name="password" 
                               placeholder="••••••••"
                               required
                               autocomplete="current-password">
                    </div>
                </div>

                <button type="submit" class="btn btn-login w-100">
                    <i class="bi bi-box-arrow-in-right me-2"></i> Masuk ke Admin Panel
                </button>
            </form>

            <!-- Footer Links -->
            <div class="login-footer">
                <p><a href="/viagogo/index.php"><i class="bi bi-house me-1"></i> Kembali ke Beranda</a></p>
                <p class="mt-2">
                    <a href="/viagogo/login.php">
                        <i class="bi bi-people me-1"></i> Login sebagai Pengguna
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>