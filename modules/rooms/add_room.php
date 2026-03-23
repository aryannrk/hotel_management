<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}

include_once '../../config/database.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO rooms (room_number, room_type, floor, capacity, price_per_night, description, amenities) 
              VALUES (:room_number, :room_type, :floor, :capacity, :price_per_night, :description, :amenities)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':room_number', $_POST['room_number']);
    $stmt->bindParam(':room_type', $_POST['room_type']);
    $stmt->bindParam(':floor', $_POST['floor']);
    $stmt->bindParam(':capacity', $_POST['capacity']);
    $stmt->bindParam(':price_per_night', $_POST['price_per_night']);
    $stmt->bindParam(':description', $_POST['description']);
    $stmt->bindParam(':amenities', $_POST['amenities']);
    
    if($stmt->execute()) {
        $_SESSION['success'] = "Room added successfully!";
    } else {
        $_SESSION['error'] = "Error adding room!";
    }
    
    header("Location: index.php");
    exit();
}
?>