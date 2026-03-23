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

if(!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$booking_id = $_GET['id'];

$query = "SELECT b.*, c.full_name, c.phone, c.email, c.address, c.id_proof_type, c.id_proof_number,
          r.room_number, r.room_type, r.floor, r.capacity, r.price_per_night, r.description
          FROM bookings b 
          JOIN customers c ON b.customer_id = c.id 
          JOIN rooms r ON b.room_id = r.id 
          WHERE b.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $booking_id);
$stmt->execute();
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$booking) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Booking - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4>Booking Details - <?php echo $booking['booking_number']; ?></h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5>Customer Information</h5>
                        <table class="table table-bordered">
                            <tr><th>Name</th><td><?php echo htmlspecialchars($booking['full_name']); ?></td></tr>
                            <tr><th>Phone</th><td><?php echo $booking['phone']; ?></td></tr>
                            <tr><th>Email</th><td><?php echo $booking['email']; ?></td></tr>
                            <tr><th>Address</th><td><?php echo $booking['address']; ?></td></tr>
                            <tr><th>ID Proof</th><td><?php echo $booking['id_proof_type'] . ': ' . $booking['id_proof_number']; ?></td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h5>Room Information</h5>
                        <table class="table table-bordered">
                            <tr><th>Room Number</th><td><?php echo $booking['room_number']; ?></td></tr>
                            <tr><th>Room Type</th><td><?php echo ucfirst($booking['room_type']); ?></td></tr>
                            <tr><th>Floor</th><td><?php echo $booking['floor']; ?></td></tr>
                            <tr><th>Capacity</th><td><?php echo $booking['capacity']; ?> persons</td></tr>
                            <tr><th>Price/Night</th><td>NPR <?php echo number_format($booking['price_per_night'], 2); ?></td></tr>
                        </table>
                    </div>
                </div>
                
                <h5>Booking Information</h5>
                <table class="table table-bordered">
                    <tr><th>Booking Number</th><td><?php echo $booking['booking_number']; ?></td></tr>
                    <tr><th>Check In Date</th><td><?php echo $booking['check_in_date']; ?></td></tr>
                    <tr><th>Check Out Date</th><td><?php echo $booking['check_out_date']; ?></td></tr>
                    <tr><th>Total Nights</th><td><?php echo $booking['total_nights']; ?></td></tr>
                    <tr><th>Total Amount</th><td>NPR <?php echo number_format($booking['total_amount'], 2); ?></td></tr>
                    <tr><th>Status</th><td><?php echo getBookingStatusBadge($booking['booking_status']); ?></td></tr>
                    <tr><th>Booking Date</th><td><?php echo $booking['booking_date']; ?></td></tr>
                </table>
                
                <a href="index.php" class="btn btn-secondary">Back to Bookings</a>
                <a href="../payments/add_payment.php?booking_id=<?php echo $booking['id']; ?>" class="btn btn-success">Add Payment</a>
                <button onclick="window.print()" class="btn btn-info">Print</button>
            </div>
        </div>
    </div>
</body>
</html>