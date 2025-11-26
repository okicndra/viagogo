<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Viagogo - Jual Beli Tiket Online'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/viagogo/assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="/viagogo/index.php">
                <i class="bi bi-ticket-perforated"></i> Viagogo
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/viagogo/index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/viagogo/events.php">Event</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isUserLoggedIn()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/viagogo/cart.php">
                                <i class="bi bi-cart"></i> Keranjang
                                <?php
                                require_once __DIR__ . '/../config/database.php';
                                $cart_conn = getDBConnection();
                                $user_id = getCurrentUserId();
                                $cart_count = 0;
                                if ($user_id) {
                                    $stmt = $cart_conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
                                    $stmt->bind_param("i", $user_id);
                                    $stmt->execute();
                                    $cart_result = $stmt->get_result();
                                    $cart_row = $cart_result->fetch_assoc();
                                    $cart_count = $cart_row['total'] ?? 0;
                                    $cart_result->free();
                                }
                                if ($cart_count > 0) {
                                    echo '<span class="badge bg-danger">' . $cart_count . '</span>';
                                }
                                $cart_conn->close();
                                ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/viagogo/my_tickets.php">Tiket Saya</a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="/viagogo/logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/viagogo/login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/viagogo/register.php">Daftar</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <main class="container my-4" style="min-height: calc(100vh - 200px);">

