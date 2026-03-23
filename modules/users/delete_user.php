<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}

include_once '../../config/database.php';
include_once '../../includes/functions.php';

$database = new Database();
$db = $database->getConnection();

if(isset($_GET['id'])) {
    $user_id = $_GET['id'];
    
    // Prevent admin from deleting themselves
    if($user_id == $_SESSION['user_id']) {
        $_SESSION['error'] = "You cannot delete your own account!";
        header("Location: index.php");
        exit();
    }
    
    // Get user details for logging
    $query = "SELECT username FROM users WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($user) {
        $query = "DELETE FROM users WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $user_id);
        
        if($stmt->execute()) {
            logActivity($db, $_SESSION['user_id'], 'Delete User', "Deleted user: {$user['username']}");
            $_SESSION['success'] = "User deleted successfully!";
        } else {
            $_SESSION['error'] = "Error deleting user!";
        }
    } else {
        $_SESSION['error'] = "User not found!";
    }
}

header("Location: index.php");
exit();
?>