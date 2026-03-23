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

// Get available rooms
$query = "SELECT * FROM rooms WHERE status = 'available' ORDER BY room_number";
$stmt = $db->prepare($query);
$stmt->execute();
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get customers for dropdown
$query = "SELECT * FROM customers ORDER BY full_name";
$stmt = $db->prepare($query);
$stmt->execute();
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selected_room = null;
$room_price = 0;

if(isset($_POST['check_availability'])) {
    $room_id = $_POST['room_id'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    
    if(isRoomAvailable($db, $room_id, $check_in, $check_out)) {
        $query = "SELECT * FROM rooms WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $room_id);
        $stmt->execute();
        $selected_room = $stmt->fetch(PDO::FETCH_ASSOC);
        $room_price = $selected_room['price_per_night'];
        $nights = calculateTotalNights($check_in, $check_out);
        $total_amount = $nights * $room_price;
        
        $_SESSION['temp_booking'] = [
            'room_id' => $room_id,
            'check_in' => $check_in,
            'check_out' => $check_out,
            'nights' => $nights,
            'total_amount' => $total_amount
        ];
    } else {
        $error = "Room is not available for selected dates!";
    }
}

if(isset($_POST['confirm_booking'])) {
    $customer_id = $_POST['customer_id'];
    $room_id = $_SESSION['temp_booking']['room_id'];
    $check_in = $_SESSION['temp_booking']['check_in'];
    $check_out = $_SESSION['temp_booking']['check_out'];
    $nights = $_SESSION['temp_booking']['nights'];
    $total_amount = $_SESSION['temp_booking']['total_amount'];
    $booking_number = generateBookingNumber();
    
    $query = "INSERT INTO bookings (booking_number, customer_id, room_id, check_in_date, check_out_date, 
              total_nights, total_amount, created_by) 
              VALUES (:booking_number, :customer_id, :room_id, :check_in, :check_out, :nights, :total_amount, :created_by)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':booking_number', $booking_number);
    $stmt->bindParam(':customer_id', $customer_id);
    $stmt->bindParam(':room_id', $room_id);
    $stmt->bindParam(':check_in', $check_in);
    $stmt->bindParam(':check_out', $check_out);
    $stmt->bindParam(':nights', $nights);
    $stmt->bindParam(':total_amount', $total_amount);
    $stmt->bindParam(':created_by', $_SESSION['user_id']);
    
    if($stmt->execute()) {
        // Update room status to reserved
        $query = "UPDATE rooms SET status = 'reserved' WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $room_id);
        $stmt->execute();
        
        unset($_SESSION['temp_booking']);
        $_SESSION['success'] = "Booking created successfully! Booking #: $booking_number";
        header("Location: index.php");
        exit();
    } else {
        $error = "Error creating booking!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Booking - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
        }
        .container {
            max-width: 800px;
            margin-top: 50px;
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, #c49a6c, #e67e22);
            border: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">New Booking</h4>
            </div>
            <div class="card-body">
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if(!isset($_SESSION['temp_booking'])): ?>
                <form method="POST">
                    <div class="mb-3">
                        <label>Select Room</label>
                        <select name="room_id" class="form-control" required>
                            <option value="">Choose a room...</option>
                            <?php foreach($rooms as $room): ?>
                            <option value="<?php echo $room['id']; ?>">
                                Room <?php echo $room['room_number']; ?> - <?php echo ucfirst($room['room_type']); ?> 
                                (NPR <?php echo number_format($room['price_per_night'], 2); ?>/night)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Check In Date</label>
                            <input type="date" name="check_in" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Check Out Date</label>
                            <input type="date" name="check_out" class="form-control" required>
                        </div>
                    </div>
                    <button type="submit" name="check_availability" class="btn btn-primary">Check Availability</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </form>
                <?php else: ?>
                <div class="alert alert-info">
                    <strong>Room Selected:</strong> Room <?php echo $selected_room['room_number']; ?> - <?php echo ucfirst($selected_room['room_type']); ?><br>
                    <strong>Check In:</strong> <?php echo $_SESSION['temp_booking']['check_in']; ?><br>
                    <strong>Check Out:</strong> <?php echo $_SESSION['temp_booking']['check_out']; ?><br>
                    <strong>Nights:</strong> <?php echo $_SESSION['temp_booking']['nights']; ?><br>
                    <strong>Total Amount:</strong> NPR <?php echo number_format($_SESSION['temp_booking']['total_amount'], 2); ?>
                </div>
                
                <form method="POST">
                    <div class="mb-3">
                        <label>Select Customer</label>
                        <select name="customer_id" class="form-control" required>
                            <option value="">Choose existing customer...</option>
                            <?php foreach($customers as $customer): ?>
                            <option value="<?php echo $customer['id']; ?>">
                                <?php echo htmlspecialchars($customer['full_name']); ?> - <?php echo $customer['phone']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <hr>
                        <a href="../customers/add_customer.php" class="btn btn-sm btn-success">Add New Customer</a>
                    </div>
                    <button type="submit" name="confirm_booking" class="btn btn-primary">Confirm Booking</button>
                    <a href="new_booking.php" class="btn btn-secondary">Start Over</a>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>