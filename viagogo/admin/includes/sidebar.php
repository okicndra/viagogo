<nav class="col-md-3 col-lg-2 admin-sidebar">
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" 
               href="/viagogo/admin/index.php">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'events.php' ? 'active' : ''; ?>" 
               href="/viagogo/admin/events.php">
                <i class="bi bi-calendar-event"></i> Kelola Event
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'tickets.php' ? 'active' : ''; ?>" 
               href="/viagogo/admin/tickets.php">
                <i class="bi bi-ticket-perforated"></i> Kelola Tiket
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'transactions.php' ? 'active' : ''; ?>" 
               href="/viagogo/admin/transactions.php">
                <i class="bi bi-receipt"></i> Transaksi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>" 
               href="/viagogo/admin/reports.php">
                <i class="bi bi-graph-up"></i> Laporan
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'payment_settings.php' ? 'active' : ''; ?>" 
               href="/viagogo/admin/payment_settings.php">
                <i class="bi bi-credit-card-2-front"></i> Pengaturan Pembayaran
            </a>
        </li>
    </ul>
</nav>

