<?php
require_once 'config/database.php';
require_once 'config/session.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!empty($username) && !empty($password)) {
        $conn = getDBConnection();
        
        // Check user
        $stmt = $conn->prepare("SELECT id, username, email, password, full_name FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            // Plain text password comparison (⚠️ For demo only – use password_hash() in production!)
            if ($password === $user['password']) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_type'] = 'user';
                $_SESSION['full_name'] = $user['full_name'];
                
                // Redirect to intended page, or home
                $redirect = $_GET['redirect'] ?? '/viagogo/index.php';
                header('Location: ' . $redirect);
                exit();
            } else {
                $error = 'Password yang Anda masukkan salah.';
            }
        } else {
            $error = 'Akun tidak ditemukan. Periksa username/email Anda.';
        }
        
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->close();
        }
    } else {
        $error = 'Silakan isi username/email dan password.';
    }
}

$page_title = 'Login • Viagogo';
include 'includes/header.php';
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
        box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        overflow: hidden;
        max-width: 480px;
        width: 100%;
        margin: 0 auto;
    }

    .login-header {
        background: linear-gradient(135deg, #4f46e5 0%, #7e22ce 100%);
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
        border-color: #7e22ce;
        box-shadow: 0 0 0 3px rgba(126, 34, 206, 0.15);
    }

    .btn-login {
        background: linear-gradient(135deg, #4f46e5, #7e22ce);
        border: none;
        padding: 14px;
        font-weight: 600;
        font-size: 1.05rem;
        border-radius: 12px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(126, 34, 206, 0.3);
    }

    .btn-login:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(126, 34, 206, 0.4);
    }

    .divider {
        display: flex;
        align-items: center;
        margin: 1.5rem 0;
    }

    .divider::before,
    .divider::after {
        content: '';
        flex: 1;
        border-bottom: 1px solid #e2e8f0;
    }

    .divider span {
        padding: 0 1rem;
        color: #a0aec0;
        font-size: 0.875rem;
    }

    .social-btn {
        display: flex;
        gap: 12px;
        margin-bottom: 1.5rem;
    }

    .social-btn button {
        flex: 1;
        height: 52px;
        border-radius: 12px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border: 1px solid #e2e8f0;
        background: white;
        transition: all 0.2s;
    }

    .social-btn button:hover {
        border-color: #cbd5e0;
        background: #f8fafc;
    }

    .social-btn .google { color: #db4437; }
    .social-btn .apple { color: #000; }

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
        color: #7e22ce;
        font-weight: 600;
        text-decoration: none;
    }

    .login-footer a:hover {
        text-decoration: underline;
    }

    /* Responsive */
    @media (max-width: 576px) {
        .login-body {
            padding: 2rem 1.5rem;
        }
        .login-header {
            padding: 2rem 1.5rem;
        }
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
</style>

<div class="login-container">
    <div class="card login-card">
        <!-- Header -->
        <div class="login-header">
            <h2><i class="bi bi-ticket-perforated me-2"></i> Viagogo</h2>
            <p>Masuk untuk memesan tiket event favorit Anda</p>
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
                        <i class="bi bi-person-circle"></i>
                        <input type="text" 
                               class="form-control" 
                               id="username" 
                               name="username" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                               placeholder="contoh: johndoe atau johndoe@email.com"
                               required
                               autocomplete="username">
                    </div>
                </div>

                <div class="input-group">
                    <label for="password">Password</label>
                    <div class="input-with-icon">
                        <i class="bi bi-lock-fill"></i>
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
                    <i class="bi bi-box-arrow-in-right me-2"></i> Masuk ke Akun Anda
                </button>
            </form>

            <!-- Social Login (Placeholder - bisa dikembangkan) -->
            <!--
            <div class="divider">
                <span>ATAU</span>
            </div>

            <div class="social-btn">
                <button type="button" class="google">
                    <i class="bi bi-google"></i> Google
                </button>
                <button type="button" class="apple">
                    <i class="bi bi-apple"></i> Apple
                </button>
            </div>
            -->

            <!-- Footer Links -->
            <div class="login-footer">
                <p>Belum punya akun? <a href="/viagogo/register.php">Daftar sekarang</a></p>
                <p class="mt-2">
                    <a href="/viagogo/admin/login.php">
                        <i class="bi bi-shield-lock me-1"></i> Login sebagai Admin
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>