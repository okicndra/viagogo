<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Hanya terima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = '❌ Metode tidak diizinkan.';
    $redirect = $_SERVER['HTTP_REFERER'] ?? '/viagogo/events.php';
    header('Location: ' . $redirect);
    exit();
}

// Pastikan user sudah login (double-check)
if (!isUserLoggedIn()) {
    $_SESSION['error_message'] = '🔐 Anda harus login terlebih dahulu untuk menambah tiket.';
    $redirect = '/viagogo/login.php';
    if (!empty($_SERVER['HTTP_REFERER'])) {
        $redirect .= '?redirect=' . urlencode($_SERVER['HTTP_REFERER']);
    }
    header('Location: ' . $redirect);
    exit();
}

// Ambil & validasi input
$ticket_id = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT) ?: 0;
$quantity  = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?: 1;
$event_id  = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT) ?: 0; // opsional, untuk logging

$user_id = getCurrentUserId();

// Validasi dasar
if ($ticket_id <= 0 || $quantity <= 0) {
    $_SESSION['error_message'] = '⚠️ Data tiket tidak valid. Silakan coba lagi.';
    $redirect = $_SERVER['HTTP_REFERER'] ?? '/viagogo/events.php';
    header('Location: ' . $redirect);
    exit();
}

if ($quantity > 20) {
    $_SESSION['error_message'] = '📦 Maksimal pembelian per tiket adalah 20. Hubungi admin untuk pembelian lebih banyak.';
    $redirect = $_SERVER['HTTP_REFERER'] ?? '/viagogo/events.php';
    header('Location: ' . $redirect);
    exit();
}

$conn = getDBConnection();

try {
    // 🔍 Cek tiket & event (termasuk event title untuk pesan sukses)
    $stmt = $conn->prepare("
        SELECT 
            t.id, t.ticket_type, t.price, t.available_quantity,
            e.title as event_title, e.status as event_status
        FROM tickets t
        INNER JOIN events e ON t.event_id = e.id
        WHERE t.id = ? AND t.status = 'active' AND e.status = 'active'
    ");
    $stmt->bind_param("i", $ticket_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $_SESSION['error_message'] = '🎫 Tiket tidak ditemukan atau sudah tidak tersedia.';
        $redirect = $_SERVER['HTTP_REFERER'] ?? '/viagogo/events.php';
        header('Location: ' . $redirect);
        exit();
    }

    $ticket = $result->fetch_assoc();

    // 🚫 Cek stok mencukupi
    if ($quantity > $ticket['available_quantity']) {
        $pesan = $ticket['available_quantity'] > 0
            ? "📉 Stok tersisa hanya <strong>{$ticket['available_quantity']}</strong> tiket {$ticket['ticket_type']} untuk event \"{$ticket['event_title']}\"."
            : "🎫 Tiket {$ticket['ticket_type']} untuk event \"{$ticket['event_title']}\" sudah habis.";
        $_SESSION['error_message'] = $pesan;
        $redirect = $_SERVER['HTTP_REFERER'] ?? '/viagogo/events.php';
        header('Location: ' . $redirect);
        exit();
    }

    // 🔁 Cek apakah sudah ada di keranjang
    $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND ticket_id = ?");
    $stmt->bind_param("ii", $user_id, $ticket_id);
    $stmt->execute();
    $cart_result = $stmt->get_result();

    if ($cart_result->num_rows > 0) {
        // ✏️ Update quantity
        $cart_item = $cart_result->fetch_assoc();
        $new_quantity = $cart_item['quantity'] + $quantity;

        if ($new_quantity > $ticket['available_quantity']) {
            $_SESSION['error_message'] = 
                "🔢 Total jumlah di keranjang melebihi stok. Maksimal tambahan: " . 
                ($ticket['available_quantity'] - $cart_item['quantity']) . " tiket.";
            $redirect = $_SERVER['HTTP_REFERER'] ?? '/viagogo/cart.php';
            header('Location: ' . $redirect);
            exit();
        }

        $update_stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $update_stmt->bind_param("ii", $new_quantity, $cart_item['id']);
        $update_stmt->execute();

        $_SESSION['success_message'] = 
            "🔄 <strong>{$quantity} tiket {$ticket['ticket_type']}</strong> berhasil ditambahkan ke keranjang.<br>" .
            "Total sekarang: <strong>{$new_quantity}</strong> tiket.";
    } else {
        // ➕ Insert baru
        $insert_stmt = $conn->prepare("INSERT INTO cart (user_id, ticket_id, quantity) VALUES (?, ?, ?)");
        $insert_stmt->bind_param("iii", $user_id, $ticket_id, $quantity);
        $insert_stmt->execute();

        $_SESSION['success_message'] = 
            "✅ <strong>{$quantity} tiket {$ticket['ticket_type']}</strong> untuk event " .
            "<strong>\"{$ticket['event_title']}\"</strong> berhasil ditambahkan ke keranjang!";
    }

} catch (Exception $e) {
    error_log("Add to cart error: " . $e->getMessage());
    $_SESSION['error_message'] = '🛠️ Terjadi gangguan sistem. Tim kami sudah diberi tahu. Silakan coba lagi.';
} finally {
    if ($conn instanceof mysqli) {
        $conn->close();
    }
}

// Redirect ke halaman sebelumnya (event_detail atau cart)
$redirect = $_SERVER['HTTP_REFERER'] ?? '/viagogo/cart.php';
header('Location: ' . $redirect);
exit();