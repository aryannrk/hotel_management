<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

include_once '../../config/database.php';
include_once '../../includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// Handle check-in/check-out actions
if(isset($_GET['checkin'])) {
    $booking_id = $_GET['checkin'];
    
    // Update booking status
    $query = "UPDATE bookings SET booking_status = 'checked_in' WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $booking_id);
    $stmt->execute();
    
    // Get room_id from booking
    $query = "SELECT room_id FROM bookings WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $booking_id);
    $stmt->execute();
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Update room status
    $query = "UPDATE rooms SET status = 'occupied' WHERE id = :room_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':room_id', $booking['room_id']);
    $stmt->execute();
    
    $_SESSION['success'] = "Check-in successful!";
    header("Location: index.php");
    exit();
}
elseif(isset($_GET['checkout'])) {
    $booking_id = $_GET['checkout'];
    
    // Update booking status
    $query = "UPDATE bookings SET booking_status = 'checked_out' WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $booking_id);
    $stmt->execute();
    
    // Get room_id from booking
    $query = "SELECT room_id FROM bookings WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $booking_id);
    $stmt->execute();
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Update room status
    $query = "UPDATE rooms SET status = 'available' WHERE id = :room_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':room_id', $booking['room_id']);
    $stmt->execute();
    
    $_SESSION['success'] = "Check-out successful!";
    header("Location: index.php");
    exit();
}
elseif(isset($_GET['cancel'])) {
    $booking_id = $_GET['cancel'];
    
    // Update booking status
    $query = "UPDATE bookings SET booking_status = 'cancelled' WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $booking_id);
    $stmt->execute();
    
    // Get room_id from booking
    $query = "SELECT room_id FROM bookings WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $booking_id);
    $stmt->execute();
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Update room status
    $query = "UPDATE rooms SET status = 'available' WHERE id = :room_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':room_id', $booking['room_id']);
    $stmt->execute();
    
    $_SESSION['success'] = "Booking cancelled!";
    header("Location: index.php");
    exit();
}

// Get all bookings
$query = "SELECT b.*, c.full_name, c.phone, c.email, r.room_number, r.room_type, r.price_per_night 
          FROM bookings b 
          JOIN customers c ON b.customer_id = c.id 
          JOIN rooms r ON b.room_id = r.id 
          ORDER BY b.booking_date DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #c49a6c;
            --secondary-color: #2c3e50;
            --accent-color: #e67e22;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
        }
        
        .sidebar {
            background: linear-gradient(135deg, var(--secondary-color), #1a1a2e);
            min-height: 100vh;
            color: white;
            position: fixed;
            width: 260px;
            left: 0;
            top: 0;
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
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
        }
        
        .sidebar-nav .nav-item:hover,
        .sidebar-nav .nav-item.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        .sidebar-nav .nav-item i {
            width: 25px;
            margin-right: 10px;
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
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            color: white;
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
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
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
            <a href="../../dashboard.php" class="nav-item">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="../rooms/index.php" class="nav-item">
                <i class="fas fa-bed"></i> Rooms
            </a>
            <a href="index.php" class="nav-item active">
                <i class="fas fa-calendar-check"></i> Bookings
            </a>
            <a href="../customers/index.php" class="nav-item">
                <i class="fas fa-users"></i> Customers
            </a>
            <a href="../payments/index.php" class="nav-item">
                <i class="fas fa-credit-card"></i> Payments
            </a>
            <a href="../reports/index.php" class="nav-item">
                <i class="fas fa-chart-line"></i> Reports
            </a>
            <?php if($_SESSION['role'] == 'admin'): ?>
            <a href="../users/index.php" class="nav-item">
                <i class="fas fa-user-cog"></i> Users
            </a>
            <?php endif; ?>
            <div class="nav-divider" style="height:1px; background:rgba(255,255,255,0.1); margin:15px 20px;"></div>
            <a href="../../logout.php" class="nav-item">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="top-navbar">
            <h4 class="mb-0">Booking Management</h4>
            <a href="new_booking.php" class="btn btn-primary-custom">
                <i class="fas fa-plus"></i> New Booking
            </a>
        </div>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="table-container">
            <div class="table-responsive">
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>Booking #</th>
                            <th>Customer</th>
                            <th>Room</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Nights</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($bookings as $booking): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($booking['booking_number']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($booking['full_name']); ?><br>
                                <small><?php echo $booking['phone']; ?></small>
                            </td>
                            <td>
                                <?php echo $booking['room_number']; ?><br>
                                <small><?php echo ucfirst($booking['room_type']); ?></small>
                            </td>
                            <td><?php echo $booking['check_in_date']; ?></td>
                            <td><?php echo $booking['check_out_date']; ?></td>
                            <td><?php echo $booking['total_nights']; ?></td>
                            <td>NPR <?php echo number_format($booking['total_amount'], 2); ?></td>
                            <td>
                                <?php echo getBookingStatusBadge($booking['booking_status']); ?>
                            </td>
                            <td>
                                <?php if($booking['booking_status'] == 'confirmed'): ?>
                                <a href="?checkin=<?php echo $booking['id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Confirm check-in?')">
                                    <i class="fas fa-sign-in-alt"></i> Check In
                                </a>
                                <?php elseif($booking['booking_status'] == 'checked_in'): ?>
                                <a href="?checkout=<?php echo $booking['id']; ?>" class="btn btn-sm btn-info" onclick="return confirm('Confirm check-out?')">
                                    <i class="fas fa-sign-out-alt"></i> Check Out
                                </a>
                                <?php endif; ?>
                                <?php if($booking['booking_status'] != 'cancelled' && $booking['booking_status'] != 'checked_out'): ?>
                                <a href="?cancel=<?php echo $booking['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this booking?')">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                                <?php endif; ?>
                                <a href="view_booking.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-secondary">
                                    <i class="fas fa-eye"></i> View
                                </a>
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
</body>
</html>