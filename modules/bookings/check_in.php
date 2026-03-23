<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

include_once '../../config/database.php';

if(isset($_GET['id'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $booking_id = $_GET['id'];
    
    // Update booking status
    $query = "UPDATE bookings SET booking_status = 'checked_in' WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $booking_id);
    $stmt->execute();
    
    // Get room_id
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
}

header("Location: index.php");
exit();
?>