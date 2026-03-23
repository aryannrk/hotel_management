<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

include_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];

// Total rooms
$query = "SELECT COUNT(*) as total FROM rooms";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Available rooms
$query = "SELECT COUNT(*) as available FROM rooms WHERE status = 'available'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['available_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['available'];

// Occupied rooms
$query = "SELECT COUNT(*) as occupied FROM rooms WHERE status = 'occupied'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['occupied_rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['occupied'];

// Today's check-ins
$query = "SELECT COUNT(*) as today_checkins FROM bookings WHERE check_in_date = CURDATE() AND booking_status = 'confirmed'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['today_checkins'] = $stmt->fetch(PDO::FETCH_ASSOC)['today_checkins'];

// Today's check-outs
$query = "SELECT COUNT(*) as today_checkouts FROM bookings WHERE check_out_date = CURDATE() AND booking_status = 'checked_in'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['today_checkouts'] = $stmt->fetch(PDO::FETCH_ASSOC)['today_checkouts'];

// Total revenue this month
$query = "SELECT SUM(amount) as total FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE()) AND status = 'completed'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['monthly_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Recent bookings
$query = "SELECT b.*, c.full_name as customer_name, r.room_number, r.room_type 
          FROM bookings b 
          JOIN customers c ON b.customer_id = c.id 
          JOIN rooms r ON b.room_id = r.id 
          ORDER BY b.booking_date DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get monthly revenue data for chart
$query = "SELECT DATE_FORMAT(payment_date, '%Y-%m') as month, SUM(amount) as revenue 
          FROM payments 
          WHERE status = 'completed' 
          GROUP BY DATE_FORMAT(payment_date, '%Y-%m') 
          ORDER BY month DESC LIMIT 6";
$stmt = $db->prepare($query);
$stmt->execute();
$revenue_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$months = [];
$revenues = [];
foreach(array_reverse($revenue_data) as $data) {
    $months[] = date('M Y', strtotime($data['month'] . '-01'));
    $revenues[] = $data['revenue'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #c49a6c;
            --secondary-color: #2c3e50;
            --accent-color: #e67e22;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
        }
        
        .sidebar {
            background: linear-gradient(135deg, var(--secondary-color), #1a1a2e);
            min-height: 100vh;
            color: white;
            transition: all 0.3s;
            position: fixed;
            width: 260px;
            left: 0;
            top: 0;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h3 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .sidebar-header i {
            color: var(--primary-color);
        }
        
        .sidebar-user {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .user-avatar i {
            font-size: 60px;
            color: var(--primary-color);
        }
        
        .user-info h6 {
            margin: 10px 0 5px;
        }
        
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .sidebar-nav .nav-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
            margin: 5px 0;
        }
        
        .sidebar-nav .nav-item:hover,
        .sidebar-nav .nav-item.active {
            background: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }
        
        .sidebar-nav .nav-item i {
            width: 25px;
            margin-right: 10px;
        }
        
        .nav-divider {
            height: 1px;
            background: rgba(255,255,255,0.1);
            margin: 15px 20px;
        }
        
        .main-content {
            margin-left: 260px;
            padding: 20px;
        }
        
        .top-navbar {
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
            margin-bottom: 20px;
            cursor: pointer;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 40px;
            color: var(--primary-color);
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .table-custom {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table-custom thead {
            background: var(--secondary-color);
            color: white;
        }
        
        .table-custom th,
        .table-custom td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-top: 20px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .menu-toggle {
                display: block;
            }
        }
        
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--secondary-color);
        }
    </style>
</head>
<body>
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
            <a href="dashboard.php" class="nav-item active">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="modules/rooms/index.php" class="nav-item">
                <i class="fas fa-bed"></i> Rooms
            </a>
            <a href="modules/bookings/index.php" class="nav-item">
                <i class="fas fa-calendar-check"></i> Bookings
            </a>
            <a href="modules/customers/index.php" class="nav-item">
                <i class="fas fa-users"></i> Customers
            </a>
            <a href="modules/payments/index.php" class="nav-item">
                <i class="fas fa-credit-card"></i> Payments
            </a>
            <a href="modules/reports/index.php" class="nav-item">
                <i class="fas fa-chart-line"></i> Reports
            </a>
            <?php if($_SESSION['role'] == 'admin'): ?>
            <a href="modules/users/index.php" class="nav-item">
                <i class="fas fa-user-cog"></i> Users
            </a>
            <?php endif; ?>
            <div class="nav-divider"></div>
            <a href="logout.php" class="nav-item">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            <div>
                <span class="me-3">
                    <i class="fas fa-calendar-alt"></i> 
                    <?php echo date('F j, Y'); ?>
                </span>
            </div>
        </div>
        
        <h2 class="mb-4">Dashboard</h2>
        
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number"><?php echo $stats['total_rooms']; ?></div>
                            <div class="stat-label">Total Rooms</div>
                        </div>
                        <i class="fas fa-hotel stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number"><?php echo $stats['available_rooms']; ?></div>
                            <div class="stat-label">Available Rooms</div>
                        </div>
                        <i class="fas fa-check-circle stat-icon" style="color: #28a745;"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number"><?php echo $stats['occupied_rooms']; ?></div>
                            <div class="stat-label">Occupied Rooms</div>
                        </div>
                        <i class="fas fa-user-check stat-icon" style="color: #dc3545;"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number">NPR <?php echo number_format($stats['monthly_revenue'], 2); ?></div>
                            <div class="stat-label">Monthly Revenue</div>
                        </div>
                        <i class="fas fa-chart-line stat-icon" style="color: #ffc107;"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number"><?php echo $stats['today_checkins']; ?></div>
                            <div class="stat-label">Today's Check-ins</div>
                        </div>
                        <i class="fas fa-sign-in-alt stat-icon" style="color: #17a2b8;"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number"><?php echo $stats['today_checkouts']; ?></div>
                            <div class="stat-label">Today's Check-outs</div>
                        </div>
                        <i class="fas fa-sign-out-alt stat-icon" style="color: #e67e22;"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="chart-container">
            <h4 class="mb-3">Revenue Trend (Last 6 Months)</h4>
            <canvas id="revenueChart" height="100"></canvas>
        </div>
        
        <div class="table-container mt-4">
            <h4 class="mb-3">Recent Bookings</h4>
            <div class="table-responsive">
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>Booking #</th>
                            <th>Customer</th>
                            <th>Room</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_bookings as $booking): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($booking['booking_number']); ?></td>
                            <td><?php echo htmlspecialchars($booking['customer_name']); ?></td>
                            <td><?php echo $booking['room_number'] . ' (' . ucfirst($booking['room_type']) . ')'; ?></td>
                            <td><?php echo $booking['check_in_date']; ?></td>
                            <td><?php echo $booking['check_out_date']; ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $booking['booking_status'] == 'confirmed' ? 'warning' : 
                                        ($booking['booking_status'] == 'checked_in' ? 'success' : 
                                        ($booking['booking_status'] == 'checked_out' ? 'info' : 'secondary')); 
                                ?>">
                                    <?php echo ucfirst($booking['booking_status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $('#menuToggle').click(function() {
            $('.sidebar').toggleClass('active');
        });
        
        // Revenue Chart
        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($months); ?>,
                datasets: [{
                    label: 'Revenue (NPR)',
                    data: <?php echo json_encode($revenues); ?>,
                    borderColor: '#c49a6c',
                    backgroundColor: 'rgba(196, 154, 108, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });
    </script>
</body>
</html>