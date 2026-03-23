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

// Check if booking ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Booking ID not provided!";
    header("Location: index.php");
    exit();
}

$booking_id = $_GET['id'];

// Get booking details
$query = "SELECT 
            b.*,
            c.id as customer_id,
            c.full_name as customer_name,
            c.phone as customer_phone,
            c.email as customer_email,
            c.address as customer_address,
            r.id as room_id,
            r.room_number,
            r.room_type,
            r.price_per_night,
            r.capacity as room_capacity
          FROM bookings b
          JOIN customers c ON b.customer_id = c.id
          JOIN rooms r ON b.room_id = r.id
          WHERE b.id = :booking_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':booking_id', $booking_id);
$stmt->execute();

if($stmt->rowCount() == 0) {
    $_SESSION['error'] = "Booking not found!";
    header("Location: index.php");
    exit();
}

$booking = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if booking can be edited (only confirmed bookings can be edited)
$editable_statuses = ['confirmed'];
if(!in_array($booking['booking_status'], $editable_statuses)) {
    $_SESSION['error'] = "This booking cannot be edited because it is already " . 
                         str_replace('_', ' ', $booking['booking_status']) . ".";
    header("Location: view_booking.php?id=" . $booking_id);
    exit();
}

// Get all available rooms (excluding current room and rooms booked for the dates)
$available_rooms_query = "SELECT r.* FROM rooms r 
                          WHERE r.status = 'available' 
                          AND r.id NOT IN (
                              SELECT room_id FROM bookings 
                              WHERE booking_status IN ('confirmed', 'checked_in')
                              AND id != :booking_id
                              AND (
                                  (check_in_date <= :check_out AND check_out_date >= :check_in)
                              )
                          )
                          ORDER BY r.room_number";

$stmt_rooms = $db->prepare($available_rooms_query);
$stmt_rooms->bindParam(':booking_id', $booking_id);
$stmt_rooms->bindParam(':check_in', $booking['check_in_date']);
$stmt_rooms->bindParam(':check_out', $booking['check_out_date']);
$stmt_rooms->execute();
$available_rooms = $stmt_rooms->fetchAll(PDO::FETCH_ASSOC);

// Get all customers for dropdown
$customers_query = "SELECT id, full_name, phone FROM customers WHERE is_deleted = 0 ORDER BY full_name";
$stmt_customers = $db->prepare($customers_query);
$stmt_customers->execute();
$customers = $stmt_customers->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_id = $_POST['customer_id'];
    $room_id = $_POST['room_id'];
    $check_in_date = $_POST['check_in_date'];
    $check_out_date = $_POST['check_out_date'];
    $special_requests = trim($_POST['special_requests']);
    
    // Validation
    $errors = [];
    
    // Check if dates are valid
    $today = date('Y-m-d');
    if($check_in_date < $today) {
        $errors[] = "Check-in date cannot be in the past!";
    }
    
    if($check_out_date <= $check_in_date) {
        $errors[] = "Check-out date must be after check-in date!";
    }
    
    // Calculate nights and total amount
    $total_nights = getDaysDifference($check_in_date, $check_out_date);
    if($total_nights <= 0) {
        $errors[] = "Invalid date range!";
    }
    
    // Get room price
    $room_query = "SELECT price_per_night FROM rooms WHERE id = :room_id";
    $stmt_room = $db->prepare($room_query);
    $stmt_room->bindParam(':room_id', $room_id);
    $stmt_room->execute();
    $room_data = $stmt_room->fetch(PDO::FETCH_ASSOC);
    $price_per_night = $room_data['price_per_night'];
    
    $total_amount = $total_nights * $price_per_night;
    
    // Check room availability for new dates (excluding current booking)
    $availability_query = "SELECT COUNT(*) as count FROM bookings 
                           WHERE room_id = :room_id 
                           AND id != :booking_id
                           AND booking_status IN ('confirmed', 'checked_in')
                           AND (
                               (check_in_date <= :check_out AND check_out_date >= :check_in)
                           )";
    $stmt_avail = $db->prepare($availability_query);
    $stmt_avail->bindParam(':room_id', $room_id);
    $stmt_avail->bindParam(':booking_id', $booking_id);
    $stmt_avail->bindParam(':check_in', $check_in_date);
    $stmt_avail->bindParam(':check_out', $check_out_date);
    $stmt_avail->execute();
    $availability = $stmt_avail->fetch(PDO::FETCH_ASSOC);
    
    if($availability['count'] > 0) {
        $errors[] = "Selected room is not available for the chosen dates!";
    }
    
    if(count($errors) == 0) {
        // Update booking
        $update_query = "UPDATE bookings SET 
                         customer_id = :customer_id,
                         room_id = :room_id,
                         check_in_date = :check_in_date,
                         check_out_date = :check_out_date,
                         total_nights = :total_nights,
                         total_amount = :total_amount,
                         special_requests = :special_requests,
                         updated_at = NOW()
                         WHERE id = :booking_id";
        
        $stmt_update = $db->prepare($update_query);
        $stmt_update->bindParam(':customer_id', $customer_id);
        $stmt_update->bindParam(':room_id', $room_id);
        $stmt_update->bindParam(':check_in_date', $check_in_date);
        $stmt_update->bindParam(':check_out_date', $check_out_date);
        $stmt_update->bindParam(':total_nights', $total_nights);
        $stmt_update->bindParam(':total_amount', $total_amount);
        $stmt_update->bindParam(':special_requests', $special_requests);
        $stmt_update->bindParam(':booking_id', $booking_id);
        
        if($stmt_update->execute()) {
            // Log activity
            logActivity($db, $_SESSION['user_id'], 'Edit Booking', 
                       "Edited booking: {$booking['booking_number']}");
            
            $_SESSION['success'] = "Booking updated successfully!";
            header("Location: view_booking.php?id=" . $booking_id);
            exit();
        } else {
            $errors[] = "Error updating booking!";
        }
    }
    
    if(count($errors) > 0) {
        $_SESSION['error'] = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Booking - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #c49a6c;
            --secondary-color: #2c3e50;
            --accent-color: #e67e22;
            --success-color: #28a745;
            --danger-color: #dc3545;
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
        
        .form-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            max-width: 900px;
            margin: 0 auto;
        }
        
        .form-header {
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary-color);
        }
        
        .form-header h2 {
            color: var(--secondary-color);
            margin: 0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(196,154,108,0.1);
        }
        
        .form-control[readonly] {
            background-color: #e9ecef;
            cursor: not-allowed;
        }
        
        .btn-save {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(196,154,108,0.3);
        }
        
        .btn-cancel {
            background: #6c757d;
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-cancel:hover {
            background: #5a6268;
            color: white;
        }
        
        .info-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-color);
        }
        
        .info-card h6 {
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .price-display {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .alert {
            border-radius: 10px;
            margin-bottom: 20px;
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
            .form-container {
                padding: 20px;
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
                    <a class="nav-link active" href="index.php">
                        <i class="fas fa-calendar-check"></i> Bookings
                    </a>
                    <a class="nav-link" href="../customers/index.php">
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
                <div class="form-container">
                    <div class="form-header">
                        <h2><i class="fas fa-edit"></i> Edit Booking</h2>
                        <p class="text-muted">Booking #: <?php echo $booking['booking_number']; ?></p>
                    </div>
                    
                    <?php if(isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php 
                            echo $_SESSION['error']; 
                            unset($_SESSION['error']);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <div class="info-card">
                        <h6><i class="fas fa-info-circle"></i> Current Information</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <small class="text-muted">Customer:</small><br>
                                <strong><?php echo htmlspecialchars($booking['customer_name']); ?></strong>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">Room:</small><br>
                                <strong><?php echo $booking['room_number']; ?> (<?php echo ucfirst($booking['room_type']); ?>)</strong>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">Current Amount:</small><br>
                                <strong class="price-display">NPR <?php echo number_format($booking['total_amount'], 2); ?></strong>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST" action="" id="bookingForm" onsubmit="return validateForm()">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-user"></i> Customer *</label>
                                    <select name="customer_id" class="form-control" required>
                                        <option value="">Select Customer</option>
                                        <?php foreach($customers as $customer): ?>
                                        <option value="<?php echo $customer['id']; ?>" 
                                                <?php echo $customer['id'] == $booking['customer_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($customer['full_name']); ?> - <?php echo $customer['phone']; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-bed"></i> Room *</label>
                                    <select name="room_id" class="form-control" id="roomSelect" required onchange="calculateTotal()">
                                        <option value="">Select Room</option>
                                        <option value="<?php echo $booking['room_id']; ?>" selected 
                                                data-price="<?php echo $booking['price_per_night']; ?>">
                                            <?php echo $booking['room_number']; ?> (<?php echo ucfirst($booking['room_type']); ?>) - 
                                            NPR <?php echo number_format($booking['price_per_night'], 2); ?>/night
                                        </option>
                                        <?php foreach($available_rooms as $room): ?>
                                        <?php if($room['id'] != $booking['room_id']): ?>
                                        <option value="<?php echo $room['id']; ?>" 
                                                data-price="<?php echo $room['price_per_night']; ?>">
                                            <?php echo $room['room_number']; ?> (<?php echo ucfirst($room['room_type']); ?>) - 
                                            NPR <?php echo number_format($room['price_per_night'], 2); ?>/night
                                        </option>
                                        <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Showing only available rooms for selected dates</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar-alt"></i> Check-in Date *</label>
                                    <input type="date" name="check_in_date" id="check_in_date" 
                                           class="form-control" required 
                                           value="<?php echo $booking['check_in_date']; ?>"
                                           min="<?php echo date('Y-m-d'); ?>"
                                           onchange="calculateTotal()">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar-alt"></i> Check-out Date *</label>
                                    <input type="date" name="check_out_date" id="check_out_date" 
                                           class="form-control" required 
                                           value="<?php echo $booking['check_out_date']; ?>"
                                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                           onchange="calculateTotal()">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-moon"></i> Total Nights</label>
                                    <input type="text" id="total_nights" class="form-control" readonly>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-dollar-sign"></i> Total Amount (NPR)</label>
                                    <input type="text" id="total_amount" class="form-control" readonly>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-comment"></i> Special Requests</label>
                            <textarea name="special_requests" class="form-control" rows="3" 
                                      placeholder="Any special requests or requirements?"><?php echo htmlspecialchars($booking['special_requests']); ?></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Note:</strong> Editing this booking will update the total amount based on the new dates and room selection. 
                            Any advance payments made will remain unchanged.
                        </div>
                        
                        <div class="form-group text-center">
                            <a href="view_booking.php?id=<?php echo $booking_id; ?>" class="btn-cancel me-2">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="btn-save">
                                <i class="fas fa-save"></i> Update Booking
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function calculateTotal() {
            var checkIn = document.getElementById('check_in_date').value;
            var checkOut = document.getElementById('check_out_date').value;
            var roomSelect = document.getElementById('roomSelect');
            var selectedOption = roomSelect.options[roomSelect.selectedIndex];
            var pricePerNight = selectedOption.getAttribute('data-price');
            
            if(checkIn && checkOut && pricePerNight) {
                var startDate = new Date(checkIn);
                var endDate = new Date(checkOut);
                var timeDiff = endDate - startDate;
                var nights = Math.ceil(timeDiff / (1000 * 3600 * 24));
                
                if(nights > 0) {
                    var total = nights * parseFloat(pricePerNight);
                    document.getElementById('total_nights').value = nights + ' nights';
                    document.getElementById('total_amount').value = 'NPR ' + total.toFixed(2);
                } else {
                    document.getElementById('total_nights').value = '';
                    document.getElementById('total_amount').value = '';
                }
            }
        }
        
        function validateForm() {
            var checkIn = document.getElementById('check_in_date').value;
            var checkOut = document.getElementById('check_out_date').value;
            var roomId = document.getElementById('roomSelect').value;
            var customerId = document.querySelector('select[name="customer_id"]').value;
            
            if(!customerId) {
                alert('Please select a customer!');
                return false;
            }
            
            if(!roomId) {
                alert('Please select a room!');
                return false;
            }
            
            if(!checkIn || !checkOut) {
                alert('Please select both check-in and check-out dates!');
                return false;
            }
            
            var startDate = new Date(checkIn);
            var endDate = new Date(checkOut);
            var today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if(startDate < today) {
                alert('Check-in date cannot be in the past!');
                return false;
            }
            
            if(endDate <= startDate) {
                alert('Check-out date must be after check-in date!');
                return false;
            }
            
            var nights = Math.ceil((endDate - startDate) / (1000 * 3600 * 24));
            if(nights <= 0) {
                alert('Invalid date range!');
                return false;
            }
            
            return confirm('Are you sure you want to update this booking?\n\n' +
                          'Booking #: <?php echo $booking['booking_number']; ?>\n' +
                          'Check-in: ' + checkIn + '\n' +
                          'Check-out: ' + checkOut + '\n' +
                          'Total Nights: ' + nights + '\n' +
                          'Total Amount: ' + document.getElementById('total_amount').value);
        }
        
        // Auto-calculate on page load
        document.addEventListener('DOMContentLoaded', function() {
            calculateTotal();
            
            // Add date constraints
            var checkIn = document.getElementById('check_in_date');
            var checkOut = document.getElementById('check_out_date');
            
            checkIn.addEventListener('change', function() {
                var minCheckOut = new Date(this.value);
                minCheckOut.setDate(minCheckOut.getDate() + 1);
                checkOut.min = minCheckOut.toISOString().split('T')[0];
                if(checkOut.value <= this.value) {
                    checkOut.value = minCheckOut.toISOString().split('T')[0];
                }
                calculateTotal();
            });
            
            checkOut.addEventListener('change', calculateTotal);
        });
    </script>
</body>
</html>