<?php
$current_page = basename($_SERVER['PHP_SELF']);
$base_path = str_repeat('../', substr_count(dirname($_SERVER['PHP_SELF']), '/'));
?>
<div class="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-hotel"></i> HMS Delta</h3>
    </div>
    <div class="sidebar-user">
        <div class="user-avatar">
            <i class="fas fa-user-circle"></i>
        </div>
        <div class="user-info">
            <h6><?php echo htmlspecialchars($_SESSION['full_name']); ?></h6>
            <small><?php echo ucfirst($_SESSION['role']); ?></small>
        </div>
    </div>
    <nav class="sidebar-nav">
        <a href="<?php echo $base_path; ?>dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="<?php echo $base_path; ?>modules/rooms/index.php" class="nav-item <?php echo strpos($current_page, 'rooms') !== false ? 'active' : ''; ?>">
            <i class="fas fa-bed"></i> Rooms
        </a>
        <a href="<?php echo $base_path; ?>modules/bookings/index.php" class="nav-item <?php echo strpos($current_page, 'bookings') !== false ? 'active' : ''; ?>">
            <i class="fas fa-calendar-check"></i> Bookings
        </a>
        <a href="<?php echo $base_path; ?>modules/customers/index.php" class="nav-item <?php echo strpos($current_page, 'customers') !== false ? 'active' : ''; ?>">
            <i class="fas fa-users"></i> Customers
        </a>
        <a href="<?php echo $base_path; ?>modules/payments/index.php" class="nav-item <?php echo strpos($current_page, 'payments') !== false ? 'active' : ''; ?>">
            <i class="fas fa-credit-card"></i> Payments
        </a>
        <a href="<?php echo $base_path; ?>modules/reports/index.php" class="nav-item <?php echo strpos($current_page, 'reports') !== false ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i> Reports
        </a>
        <?php if($_SESSION['role'] == 'admin'): ?>
        <a href="<?php echo $base_path; ?>modules/users/index.php" class="nav-item <?php echo strpos($current_page, 'users') !== false ? 'active' : ''; ?>">
            <i class="fas fa-user-cog"></i> Users
        </a>
        <?php endif; ?>
        <div class="nav-divider"></div>
        <a href="<?php echo $base_path; ?>logout.php" class="nav-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</div>