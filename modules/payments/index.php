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

// Handle filter and search
$where_conditions = [];
$params = [];

// Date filter
if(isset($_GET['date_from']) && !empty($_GET['date_from'])) {
    $where_conditions[] = "DATE(p.payment_date) >= :date_from";
    $params[':date_from'] = $_GET['date_from'];
}

if(isset($_GET['date_to']) && !empty($_GET['date_to'])) {
    $where_conditions[] = "DATE(p.payment_date) <= :date_to";
    $params[':date_to'] = $_GET['date_to'];
}

// Payment method filter
if(isset($_GET['method']) && !empty($_GET['method'])) {
    $where_conditions[] = "p.payment_method = :method";
    $params[':method'] = $_GET['method'];
}

// Status filter
if(isset($_GET['status']) && !empty($_GET['status'])) {
    $where_conditions[] = "p.status = :status";
    $params[':status'] = $_GET['status'];
}

// Search by booking number or customer name
if(isset($_GET['search']) && !empty($_GET['search'])) {
    $where_conditions[] = "(b.booking_number LIKE :search OR c.full_name LIKE :search)";
    $params[':search'] = '%' . $_GET['search'] . '%';
}

$where_sql = count($where_conditions) > 0 ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get all payments with details
$query = "SELECT p.*, b.booking_number, b.total_amount as booking_total, 
          c.full_name as customer_name, c.phone, r.room_number
          FROM payments p 
          JOIN bookings b ON p.booking_id = b.id 
          JOIN customers c ON b.customer_id = c.id 
          JOIN rooms r ON b.room_id = r.id 
          $where_sql
          ORDER BY p.payment_date DESC";

$stmt = $db->prepare($query);
foreach($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get summary statistics
$summary_query = "SELECT 
                    COUNT(*) as total_transactions,
                    SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_revenue,
                    SUM(CASE WHEN payment_method = 'cash' AND status = 'completed' THEN amount ELSE 0 END) as cash_revenue,
                    SUM(CASE WHEN payment_method = 'card' AND status = 'completed' THEN amount ELSE 0 END) as card_revenue,
                    SUM(CASE WHEN payment_method = 'online' AND status = 'completed' THEN amount ELSE 0 END) as online_revenue,
                    SUM(CASE WHEN payment_method = 'bank_transfer' AND status = 'completed' THEN amount ELSE 0 END) as bank_revenue
                  FROM payments 
                  WHERE status = 'completed'";
$stmt = $db->prepare($summary_query);
$stmt->execute();
$summary = $stmt->fetch(PDO::FETCH_ASSOC);

// Get payment methods for filter
$methods_query = "SELECT DISTINCT payment_method FROM payments";
$stmt = $db->prepare($methods_query);
$stmt->execute();
$payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statuses for filter
$statuses = ['pending', 'completed', 'failed'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #c49a6c;
            --secondary-color: #2c3e50;
            --accent-color: #e67e22;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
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
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
            margin-bottom: 20px;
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
            overflow-x: auto;
        }
        
        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            color: white;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            color: white;
        }
        
        .payment-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-completed { background: #28a745; color: white; }
        .status-pending { background: #ffc107; color: #333; }
        .status-failed { background: #dc3545; color: white; }
        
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
                    <a class="nav-link" href="../customers/index.php">
                        <i class="fas fa-users"></i> Customers
                    </a>
                    <a class="nav-link active" href="index.php">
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Payment Management</h2>
                    <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                        <i class="fas fa-plus"></i> Record Payment
                    </button>
                </div>
                
                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="stat-number"><?php echo $summary['total_transactions'] ?? 0; ?></div>
                                    <div>Total Transactions</div>
                                </div>
                                <i class="fas fa-receipt stat-icon"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="stat-number">NPR <?php echo number_format($summary['total_revenue'] ?? 0, 2); ?></div>
                                    <div>Total Revenue</div>
                                </div>
                                <i class="fas fa-dollar-sign stat-icon"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="stat-number">NPR <?php echo number_format($summary['cash_revenue'] ?? 0, 2); ?></div>
                                    <div>Cash Revenue</div>
                                </div>
                                <i class="fas fa-money-bill-wave stat-icon"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="stat-number">NPR <?php echo number_format($summary['card_revenue'] ?? 0, 2); ?></div>
                                    <div>Card Revenue</div>
                                </div>
                                <i class="fas fa-credit-card stat-icon"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filter Section -->
                <div class="filter-section">
                    <h5><i class="fas fa-filter"></i> Filter Payments</h5>
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-3">
                            <label>Date From</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo $_GET['date_from'] ?? ''; ?>">
                        </div>
                        <div class="col-md-3">
                            <label>Date To</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo $_GET['date_to'] ?? ''; ?>">
                        </div>
                        <div class="col-md-2">
                            <label>Payment Method</label>
                            <select name="method" class="form-control">
                                <option value="">All</option>
                                <?php foreach($payment_methods as $method): ?>
                                <option value="<?php echo $method['payment_method']; ?>" 
                                    <?php echo (isset($_GET['method']) && $_GET['method'] == $method['payment_method']) ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($method['payment_method']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="">All</option>
                                <?php foreach($statuses as $status): ?>
                                <option value="<?php echo $status; ?>" 
                                    <?php echo (isset($_GET['status']) && $_GET['status'] == $status) ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($status); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label>Search</label>
                            <input type="text" name="search" class="form-control" placeholder="Booking # or Customer" 
                                   value="<?php echo $_GET['search'] ?? ''; ?>">
                        </div>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Apply Filters
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-sync"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Payments Table -->
                <div class="table-container">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Transaction ID</th>
                                    <th>Booking #</th>
                                    <th>Customer</th>
                                    <th>Room</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                    <?php if(count($payments) > 0): ?>
                                        <?php foreach($payments as $payment): ?>
                                        <tr>
                                            <td>
                                                <?php echo htmlspecialchars($payment['transaction_id'] ?: 'N/A'); ?>
                                                <br>
                                                <small class="text-muted">#<?php echo $payment['id']; ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($payment['booking_number']); ?></strong>
                                                <br>
                                                <small>Total: NPR <?php echo number_format($payment['booking_total'], 2); ?></small>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($payment['customer_name']); ?>
                                                <br>
                                                <small><?php echo $payment['phone']; ?></small>
                                            </td>
                                            <td><?php echo $payment['room_number']; ?></td>
                                            <td><?php echo date('M d, Y H:i', strtotime($payment['payment_date'])); ?></td>
                                            <td>
                                                <strong>NPR <?php echo number_format($payment['amount'], 2); ?></strong>
                                            </td>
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
                                                <span class="payment-status status-<?php echo $payment['status']; ?>">
                                                    <?php echo ucfirst($payment['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-info" onclick="viewPayment(<?php echo $payment['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-primary" onclick="printReceipt(<?php echo $payment['id']; ?>)">
                                                    <i class="fas fa-print"></i>
                                                </button>
                                                <?php if($payment['status'] == 'pending'): ?>
                                                <button class="btn btn-sm btn-success" onclick="markAsCompleted(<?php echo $payment['id']; ?>)">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center">No payments found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Payment Modal -->
    <div class="modal fade" id="addPaymentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Record New Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="add_payment.php" method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Booking Number *</label>
                                    <select name="booking_id" class="form-control" id="bookingSelect" required onchange="getBookingDetails()">
                                        <option value="">Select Booking</option>
                                        <?php
                                        // Get bookings with pending payments
                                        $booking_query = "SELECT b.*, c.full_name, r.room_number, r.price_per_night 
                                                        FROM bookings b 
                                                        JOIN customers c ON b.customer_id = c.id 
                                                        JOIN rooms r ON b.room_id = r.id 
                                                        WHERE b.booking_status IN ('confirmed', 'checked_in')
                                                        ORDER BY b.booking_date DESC";
                                        $booking_stmt = $db->prepare($booking_query);
                                        $booking_stmt->execute();
                                        $bookings = $booking_stmt->fetchAll(PDO::FETCH_ASSOC);
                                        foreach($bookings as $booking):
                                        ?>
                                        <option value="<?php echo $booking['id']; ?>" 
                                                data-total="<?php echo $booking['total_amount']; ?>"
                                                data-customer="<?php echo htmlspecialchars($booking['full_name']); ?>"
                                                data-room="<?php echo $booking['room_number']; ?>">
                                            <?php echo $booking['booking_number']; ?> - <?php echo htmlspecialchars($booking['full_name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Transaction ID</label>
                                    <input type="text" name="transaction_id" class="form-control" placeholder="Optional">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Customer Name</label>
                                    <input type="text" id="customerName" class="form-control" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Room Number</label>
                                    <input type="text" id="roomNumber" class="form-control" readonly>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label>Total Amount (NPR)</label>
                                    <input type="text" id="totalAmount" class="form-control" readonly>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label>Payment Amount *</label>
                                    <input type="number" name="amount" class="form-control" id="paymentAmount" step="0.01" required onchange="calculateBalance()">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group mb-3">
                                    <label>Balance Due</label>
                                    <input type="text" id="balanceDue" class="form-control" readonly>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Payment Method *</label>
                                    <select name="payment_method" class="form-control" required>
                                        <option value="cash">Cash</option>
                                        <option value="card">Card</option>
                                        <option value="online">Online</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="completed">Completed</option>
                                        <option value="pending">Pending</option>
                                        <option value="failed">Failed</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Notes</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Additional notes..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Record Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- View Payment Modal -->
    <div class="modal fade" id="viewPaymentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-eye"></i> Payment Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="paymentDetails">
                    <!-- Payment details will be loaded here -->
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function getBookingDetails() {
            var select = document.getElementById('bookingSelect');
            var selectedOption = select.options[select.selectedIndex];
            
            if(select.value) {
                document.getElementById('customerName').value = selectedOption.getAttribute('data-customer');
                document.getElementById('roomNumber').value = selectedOption.getAttribute('data-room');
                var totalAmount = parseFloat(selectedOption.getAttribute('data-total'));
                document.getElementById('totalAmount').value = 'NPR ' + totalAmount.toFixed(2);
                document.getElementById('paymentAmount').max = totalAmount;
                calculateBalance();
            } else {
                document.getElementById('customerName').value = '';
                document.getElementById('roomNumber').value = '';
                document.getElementById('totalAmount').value = '';
                document.getElementById('balanceDue').value = '';
            }
        }
        
        function calculateBalance() {
            var select = document.getElementById('bookingSelect');
            var selectedOption = select.options[select.selectedIndex];
            var totalAmount = parseFloat(selectedOption.getAttribute('data-total'));
            var paymentAmount = parseFloat(document.getElementById('paymentAmount').value) || 0;
            var balance = totalAmount - paymentAmount;
            document.getElementById('balanceDue').value = 'NPR ' + balance.toFixed(2);
            
            if(balance < 0) {
                document.getElementById('paymentAmount').setCustomValidity('Payment amount cannot exceed total amount!');
            } else {
                document.getElementById('paymentAmount').setCustomValidity('');
            }
        }
        
        function viewPayment(id) {
            $.ajax({
                url: 'view_payment.php',
                method: 'GET',
                data: {id: id},
                success: function(response) {
                    $('#paymentDetails').html(response);
                    $('#viewPaymentModal').modal('show');
                }
            });
        }
        
        function printReceipt(id) {
            window.open('print_receipt.php?id=' + id, '_blank', 'width=800,height=600');
        }
        
        function markAsCompleted(id) {
            if(confirm('Mark this payment as completed?')) {
                $.ajax({
                    url: 'update_payment_status.php',
                    method: 'POST',
                    data: {id: id, status: 'completed'},
                    success: function(response) {
                        location.reload();
                    }
                });
            }
        }
    </script>
</body>
</html>