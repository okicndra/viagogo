<?php
require_once 'config/database.php';
require_once 'config/session.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
        $error = 'Silakan lengkapi semua field yang wajib.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif ($password !== $confirm_password) {
        $error = 'Password dan konfirmasi tidak cocok.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif (strlen($username) < 3) {
        $error = 'Username minimal 3 karakter.';
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Username atau email sudah terdaftar.';
        } else {
            // ⚠️ For demo only — use password_hash() in production
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $email, $password, $full_name, $phone);
            
            if ($stmt->execute()) {
                $success = 'success';
            } else {
                $error = 'Gagal menyimpan data. Silakan coba lagi.';
            }
        }
        if ($conn instanceof mysqli) $conn->close();
    }
}

$page_title = 'Daftar • Viagogo';
include 'includes/header.php';
?>

<style>
/* Animated Background Pattern */
.login-bg {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: -1;
    background: 
        radial-gradient(circle at 10% 20%, rgba(126, 34, 206, 0.03) 0%, transparent 20%),
        radial-gradient(circle at 90% 80%, rgba(79, 70, 229, 0.03) 0%, transparent 20%),
        radial-gradient(circle at 50% 50%, rgba(124, 58, 237, 0.02) 0%, transparent 30%);
}

/* Animated Gradient Header */
@keyframes gradientShift {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

.login-header {
    background: linear-gradient(135deg, #4f46e5, #7e22ce, #4f46e5);
    background-size: 200% 200%;
    animation: gradientShift 8s ease infinite;
    color: white;
    padding: 2.5rem 2rem;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.login-header::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
    transform: rotate(30deg);
}

.login-header h2 {
    font-weight: 800;
    font-size: 1.9rem;
    letter-spacing: -0.5px;
    margin-bottom: 0.25rem;
    position: relative;
}

.login-header p {
    opacity: 0.95;
    font-size: 1.05rem;
    font-weight: 400;
}

/* Social Proof */
.social-proof {
    background: rgba(255,255,255,0.15);
    border-radius: 50px;
    padding: 0.4rem 1.2rem;
    display: inline-block;
    font-size: 0.9rem;
    margin-top: 0.75rem;
}

/* Card */
.login-card {
    border: none;
    border-radius: 24px;
    box-shadow: 
        0 10px 25px -5px rgba(0,0,0,0.1),
        0 20px 40px -10px rgba(126, 34, 206, 0.15);
    overflow: hidden;
    max-width: 540px;
    width: 100%;
    margin: 0 auto;
    backdrop-filter: blur(10px);
    background: white;
}

.login-body {
    padding: 2.5rem;
}

/* Floating Label Input */
.floating-input {
    position: relative;
    margin-bottom: 1.75rem;
}

.floating-input label {
    position: absolute;
    top: 14px;
    left: 32px;
    color: #718096;
    font-size: 1rem;
    font-weight: 500;
    pointer-events: none;
    transition: all 0.25s ease;
    z-index: 1;
}

.floating-input input:focus ~ label,
.floating-input input:not(:placeholder-shown) ~ label {
    top: -12px;
    left: 30px;
    font-size: 0.85rem;
    font-weight: 600;
    color: #4f46e5;
    background: white;
    padding: 0 6px;
}

.floating-input input {
    width: 100%;
    padding: 16px 16px 16px 32px;
    border: 2px solid #e2e8f0;
    border-radius: 14px;
    font-size: 1rem;
    transition: all 0.3s ease;
    background: #fafbff;
}

.floating-input input:focus {
    border-color: #7e22ce;
    box-shadow: 0 0 0 4px rgba(126, 34, 206, 0.12);
    background: white;
}

.floating-input i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #a0aec0;
    font-size: 1.1rem;
    z-index: 2;
}

/* Password Strength */
.password-strength {
    height: 4px;
    background: #e2e8f0;
    border-radius: 2px;
    margin-top: 0.5rem;
    overflow: hidden;
}
.password-strength-bar {
    height: 100%;
    width: 0%;
    background: #e53e3e;
    border-radius: 2px;
    transition: width 0.3s ease, background 0.3s ease;
}
.strength-20 { background: #e53e3e; width: 20%; }
.strength-40 { background: #dd6b20; width: 40%; }
.strength-60 { background: #ca8a04; width: 60%; }
.strength-80 { background: #38a169; width: 80%; }
.strength-100 { background: #22c55e; width: 100%; }

/* Buttons */
.btn-register {
    background: linear-gradient(135deg, #4f46e5, #7e22ce);
    border: none;
    padding: 16px;
    font-weight: 700;
    font-size: 1.05rem;
    border-radius: 14px;
    transition: all 0.35s ease;
    box-shadow: 0 6px 16px rgba(126, 34, 206, 0.35);
    letter-spacing: 0.3px;
}

.btn-register:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(126, 34, 206, 0.45);
}

.btn-register:active {
    transform: translateY(-1px);
}

/* Alerts */
.alert-container {
    margin-bottom: 1.75rem;
}

.alert {
    border-radius: 14px;
    padding: 1.25rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    font-weight: 500;
}

.alert-danger {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
}

.alert-success {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #166534;
}

.alert i {
    font-size: 1.5rem;
    flex-shrink: 0;
}

/* Success Animation */
@keyframes checkZoom {
    0% { transform: scale(0); opacity: 0; }
    70% { transform: scale(1.2); }
    100% { transform: scale(1); opacity: 1; }
}

.success-icon {
    width: 72px;
    height: 72px;
    background: #dcfce7;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    animation: checkZoom 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
}

.success-icon i {
    font-size: 2.5rem;
    color: #16a34a;
}

/* Footer */
.login-footer {
    text-align: center;
    margin-top: 1.75rem;
    color: #64748b;
}

.login-footer a {
    color: #7e22ce;
    font-weight: 600;
    text-decoration: none;
    position: relative;
}

.login-footer a::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    right: 0;
    height: 1px;
    background: #7e22ce;
    transform: scaleX(0);
    transition: transform 0.3s ease;
}

.login-footer a:hover::after {
    transform: scaleX(1);
}

/* Responsive */
@media (max-width: 576px) {
    .login-body { padding: 2rem 1.5rem; }
    .login-header { padding: 2rem 1.5rem; }
    .login-header h2 { font-size: 1.6rem; }
    .btn-register { padding: 14px; }
}
</style>

<!-- Animated Background -->
<div class="login-bg"></div>

<div class="login-container min-vh-100 d-flex align-items-center py-4">
    <div class="login-card">
        <!-- Header -->
        <div class="login-header">
            <h2><i class="bi bi-ticket-perforated me-2"></i> Viagogo</h2>
            <p>Platform Tiket Event Terpercaya</p>
            <div class="social-proof">
                <i class="bi bi-people me-1"></i> 12.500+ Pengguna Aktif
            </div>
        </div>

        <!-- Body -->
        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert-container">
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="text-center mb-4">
                    <div class="success-icon">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                    <h4 class="text-success fw-bold">Akun Berhasil Dibuat!</h4>
                    <p class="text-muted">Silakan login untuk mulai menjelajahi event.</p>
                    <a href="/viagogo/login.php" class="btn btn-outline-primary px-4 py-2 mt-2">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Login Sekarang
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" action="" id="registerForm">
                    <!-- Full Name -->
                    <div class="floating-input">
                        <i class="bi bi-person-vcard"></i>
                        <input type="text" 
                               id="full_name" 
                               name="full_name" 
                               value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                               placeholder=" " 
                               required>
                        <label for="full_name">Nama Lengkap <span class="text-danger">*</span></label>
                    </div>

                    <!-- Username -->
                    <div class="floating-input">
                        <i class="bi bi-at"></i>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                               placeholder=" " 
                               minlength="3"
                               required>
                        <label for="username">Username <span class="text-danger">*</span></label>
                    </div>

                    <!-- Email -->
                    <div class="floating-input">
                        <i class="bi bi-envelope"></i>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                               placeholder=" " 
                               required>
                        <label for="email">Email <span class="text-danger">*</span></label>
                    </div>

                    <!-- Phone -->
                    <div class="floating-input">
                        <i class="bi bi-telephone"></i>
                        <input type="tel" 
                               id="phone" 
                               name="phone" 
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                               placeholder=" ">
                        <label for="phone">No. Telepon</label>
                    </div>

                    <!-- Password -->
                    <div class="floating-input">
                        <i class="bi bi-lock"></i>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               placeholder=" " 
                               minlength="6"
                               required>
                        <label for="password">Password <span class="text-danger">*</span></label>
                        <div class="password-strength">
                            <div class="password-strength-bar" id="strengthBar"></div>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div class="floating-input">
                        <i class="bi bi-lock-fill"></i>
                        <input type="password" 
                               id="confirm_password" 
                               name="confirm_password" 
                               placeholder=" " 
                               minlength="6"
                               required>
                        <label for="confirm_password">Konfirmasi Password <span class="text-danger">*</span></label>
                    </div>

                    <button type="submit" class="btn btn-register w-100">
                        <i class="bi bi-person-check-fill me-2"></i> Daftar Sekarang
                    </button>
                </form>
            <?php endif; ?>

            <!-- Footer -->
            <div class="login-footer mt-4">
                <p>Sudah punya akun? <a href="/viagogo/login.php">Masuk di sini</a></p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('password');
    const strengthBar = document.getElementById('strengthBar');

    if (passwordInput && strengthBar) {
        passwordInput.addEventListener('input', function() {
            const value = this.value;
            let strength = 0;

            if (value.length >= 6) strength += 20;
            if (/[a-z]/.test(value)) strength += 20;
            if (/[A-Z]/.test(value)) strength += 20;
            if (/[0-9]/.test(value)) strength += 20;
            if (/[^A-Za-z0-9]/.test(value)) strength += 20;

            strengthBar.className = 'password-strength-bar';
            if (strength >= 20) strengthBar.classList.add(`strength-${Math.min(100, strength)}`);
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>