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

// Check if customer ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Customer ID not provided!";
    header("Location: index.php");
    exit();
}

$customer_id = $_GET['id'];

// Get customer details
$query = "SELECT * FROM customers WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $customer_id);
$stmt->execute();

if($stmt->rowCount() == 0) {
    $_SESSION['error'] = "Customer not found!";
    header("Location: index.php");
    exit();
}

$customer = $stmt->fetch(PDO::FETCH_ASSOC);

// Get customer's booking history
$query = "SELECT b.*, r.room_number, r.room_type, r.price_per_night 
          FROM bookings b 
          JOIN rooms r ON b.room_id = r.id 
          WHERE b.customer_id = :customer_id 
          ORDER BY b.booking_date DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':customer_id', $customer_id);
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get payment history
$query = "SELECT p.*, b.booking_number, b.total_amount 
          FROM payments p 
          JOIN bookings b ON p.booking_id = b.id 
          WHERE b.customer_id = :customer_id 
          ORDER BY p.payment_date DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':customer_id', $customer_id);
$stmt->execute();
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total spent
$total_spent = 0;
foreach($payments as $payment) {
    $total_spent += $payment['amount'];
}

// Get total bookings count
$total_bookings = count($bookings);
$completed_bookings = 0;
$cancelled_bookings = 0;

foreach($bookings as $booking) {
    if($booking['booking_status'] == 'checked_out') {
        $completed_bookings++;
    } elseif($booking['booking_status'] == 'cancelled') {
        $cancelled_bookings++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Details - Hotel Management System</title>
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
            transition: all 0.3s;
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }
        
        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
        }
        
        .main-content {
            margin-left: 260px;
            padding: 20px;
        }
        
        .profile-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        
        .profile-avatar i {
            font-size: 60px;
            color: white;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 40px;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .info-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .info-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-color);
        }
        
        .info-row {
            display: flex;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .info-label {
            width: 150px;
            font-weight: 600;
            color: #666;
        }
        
        .info-value {
            flex: 1;
            color: #333;
        }
        
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            overflow-x: auto;
        }
        
        .btn-back {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            color: white;
            margin-bottom: 20px;
        }
        
        .btn-back:hover {
            transform: translateY(-2px);
            color: white;
        }
        
        .badge-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1000;
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="p-4">
                    <h4 class="text-center"><i class="fas fa-hotel"></i> HMS Delta</h4>
                    <hr class="bg-light">
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link" href="../../dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link" href="../rooms/index.php">
                        <i class="fas fa-bed"></i> Rooms
                    </a>
                    <a class="nav-link" href="../bookings/index.php">
                        <i class="fas fa-calendar-check"></i> Bookings
                    </a>
                    <a class="nav-link active" href="index.php">
                        <i class="fas fa-users"></i> Customers
                    </a>
                    <a class="nav-link" href="../payments/index.php">
                        <i class="fas fa-credit-card"></i> Payments
                    </a>
                    <a class="nav-link" href="../reports/index.php">
                        <i class="fas fa-chart-line"></i> Reports
                    </a>
                    <?php if($_SESSION['role'] == 'admin'): ?>
                    <a class="nav-link" href="../users/index.php">
                        <i class="fas fa-user-cog"></i> Users
                    </a>
                    <?php endif; ?>
                    <a class="nav-link" href="../../logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 ms-auto main-content">
                <button class="btn btn-back" onclick="window.location.href='index.php'">
                    <i class="fas fa-arrow-left"></i> Back to Customers
                </button>
                
                <!-- Profile Header -->
                <div class="profile-header text-center">
                    <div class="profile-avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <h2><?php echo htmlspecialchars($customer['full_name']); ?></h2>
                    <p class="text-muted">Customer since: <?php echo date('F d, Y', strtotime($customer['created_at'])); ?></p>
                </div>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div class="stat-number"><?php echo $total_bookings; ?></div>
                            <div>Total Bookings</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-number"><?php echo $completed_bookings; ?></div>
                            <div>Completed Stays</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-times-circle"></i>
                            </div>
                            <div class="stat-number"><?php echo $cancelled_bookings; ?></div>
                            <div>Cancelled Bookings</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                            <div class="stat-number">NPR <?php echo number_format($total_spent, 2); ?></div>
                            <div>Total Spent</div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Personal Information -->
                    <div class="col-md-6">
                        <div class="info-card">
                            <div class="info-title">
                                <i class="fas fa-user"></i> Personal Information
                            </div>
                            <div class="info-row">
                                <div class="info-label">Full Name:</div>
                                <div class="info-value"><?php echo htmlspecialchars($customer['full_name']); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">Email:</div>
                                <div class="info-value">
                                    <?php echo $customer['email'] ? htmlspecialchars($customer['email']) : '<span class="text-muted">Not provided</span>'; ?>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">Phone Number:</div>
                                <div class="info-value"><?php echo htmlspecialchars($customer['phone']); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">Address:</div>
                                <div class="info-value">
                                    <?php echo $customer['address'] ? htmlspecialchars($customer['address']) : '<span class="text-muted">Not provided</span>'; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Identification Information -->
                    <div class="col-md-6">
                        <div class="info-card">
                            <div class="info-title">
                                <i class="fas fa-id-card"></i> Identification
                            </div>
                            <div class="info-row">
                                <div class="info-label">ID Type:</div>
                                <div class="info-value">
                                    <?php echo $customer['id_proof_type'] ? htmlspecialchars($customer['id_proof_type']) : '<span class="text-muted">Not provided</span>'; ?>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">ID Number:</div>
                                <div class="info-value">
                                    <?php echo $customer['id_proof_number'] ? htmlspecialchars($customer['id_proof_number']) : '<span class="text-muted">Not provided</span>'; ?>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">Member Since:</div>
                                <div class="info-value"><?php echo date('F d, Y', strtotime($customer['created_at'])); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Booking History -->
                <div class="table-container mt-4">
                    <div class="info-title">
                        <i class="fas fa-history"></i> Booking History
                    </div>
                    <?php if(count($bookings) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Booking #</th>
                                    <th>Room</th>
                                    <th>Check In</th>
                                    <th>Check Out</th>
                                    <th>Nights</th>
                                    <th>Total Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($bookings as $booking): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($booking['booking_number']); ?></td>
                                    <td>
                                        <?php echo $booking['room_number']; ?><br>
                                        <small class="text-muted"><?php echo ucfirst($booking['room_type']); ?></small>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></td>
                                    <td><?php echo $booking['total_nights']; ?></td>
                                    <td>NPR <?php echo number_format($booking['total_amount'], 2); ?></td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        switch($booking['booking_status']) {
                                            case 'confirmed':
                                                $status_class = 'warning';
                                                break;
                                            case 'checked_in':
                                                $status_class = 'success';
                                                break;
                                            case 'checked_out':
                                                $status_class = 'info';
                                                break;
                                            case 'cancelled':
                                                $status_class = 'danger';
                                                break;
                                            default:
                                                $status_class = 'secondary';
                                        }
                                        ?>
                                        <span class="badge bg-<?php echo $status_class; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $booking['booking_status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="../bookings/view_booking.php?id=<?php echo $booking['id']; ?>" 
                                           class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No booking history found for this customer.
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Payment History -->
                <div class="table-container mt-4">
                    <div class="info-title">
                        <i class="fas fa-credit-card"></i> Payment History
                    </div>
                    <?php if(count($payments) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Transaction ID</th>
                                    <th>Booking #</th>
                                    <th>Payment Date</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($payments as $payment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($payment['transaction_id'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($payment['booking_number']); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($payment['payment_date'])); ?></td>
                                    <td>NPR <?php echo number_format($payment['amount'], 2); ?></td>
                                    <td>
                                        <?php
                                        $method_icon = '';
                                        switch($payment['payment_method']) {
                                            case 'cash':
                                                $method_icon = 'fas fa-money-bill-wave';
                                                break;
                                            case 'card':
                                                $method_icon = 'fas fa-credit-card';
                                                break;
                                            case 'online':
                                                $method_icon = 'fas fa-globe';
                                                break;
                                            case 'bank_transfer':
                                                $method_icon = 'fas fa-university';
                                                break;
                                        }
                                        ?>
                                        <i class="<?php echo $method_icon; ?>"></i>
                                        <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $payment['status'] == 'completed' ? 'success' : 'danger'; ?>">
                                            <?php echo ucfirst($payment['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No payment history found for this customer.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile menu toggle
        $('#menuToggle').click(function() {
            $('.sidebar').toggleClass('active');
        });
        
        // Print customer details
        function printCustomerDetails() {
            window.print();
        }
        
        // Export customer data
        function exportCustomerData() {
            window.location.href = 'export_customer.php?id=<?php echo $customer_id; ?>';
        }
        
        // Send email to customer
        function sendEmail() {
            const email = '<?php echo $customer['email']; ?>';
            if(email) {
                window.location.href = 'mailto:' + email;
            } else {
                alert('No email address available for this customer.');
            }
        }
        
        // Call customer
        function callCustomer() {
            const phone = '<?php echo $customer['phone']; ?>';
            if(phone) {
                window.location.href = 'tel:' + phone;
            } else {
                alert('No phone number available for this customer.');
            }
        }
    </script>
</body>
</html>