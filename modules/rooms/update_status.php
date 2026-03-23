<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

include_once '../../config/database.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "UPDATE rooms SET status = :status WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':status', $_POST['status']);
    $stmt->bindParam(':id', $_POST['room_id']);
    
    if($stmt->execute()) {
        $_SESSION['success'] = "Room status updated successfully!";
    } else {
        $_SESSION['error'] = "Error updating room status!";
    }
}

header("Location: index.php");
exit();
?>