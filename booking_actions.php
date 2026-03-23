<?php
session_start();
include_once 'config/database.php';

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

if($_POST['action'] == 'checkin') {
    $booking_id = $_POST['booking_id'];
    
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
    
    // Update room status to occupied
    $query = "UPDATE rooms SET status = 'occupied' WHERE id = :room_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':room_id', $booking['room_id']);
    $stmt->execute();
    
    echo json_encode(['success' => true]);
}
elseif($_POST['action'] == 'checkout') {
    $booking_id = $_POST['booking_id'];
    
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
    
    // Update room status to available
    $query = "UPDATE rooms SET status = 'available' WHERE id = :room_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':room_id', $booking['room_id']);
    $stmt->execute();
    
    echo json_encode(['success' => true]);
}
elseif($_POST['action'] == 'cancel') {
    $booking_id = $_POST['booking_id'];
    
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
    
    // Update room status to available
    $query = "UPDATE rooms SET status = 'available' WHERE id = :room_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':room_id', $booking['room_id']);
    $stmt->execute();
    
    echo json_encode(['success' => true]);
}
?>