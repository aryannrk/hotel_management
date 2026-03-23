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

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $booking_id = $_POST['booking_id'];
    $amount = $_POST['amount'];
    $payment_method = $_POST['payment_method'];
    $status = $_POST['status'];
    $transaction_id = $_POST['transaction_id'] ?? null;
    $notes = $_POST['notes'] ?? null;
    
    // Validate amount
    $query = "SELECT total_amount FROM bookings WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $booking_id);
    $stmt->execute();
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($amount > $booking['total_amount']) {
        $_SESSION['error'] = "Payment amount cannot exceed total booking amount!";
        header("Location: index.php");
        exit();
    }
    
    // Generate transaction ID if not provided
    if(empty($transaction_id)) {
        $transaction_id = 'TXN' . date('Ymd') . rand(100000, 999999);
    }
    
    // Insert payment
    $query = "INSERT INTO payments (booking_id, amount, payment_method, transaction_id, status, notes) 
              VALUES (:booking_id, :amount, :payment_method, :transaction_id, :status, :notes)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':booking_id', $booking_id);
    $stmt->bindParam(':amount', $amount);
    $stmt->bindParam(':payment_method', $payment_method);
    $stmt->bindParam(':transaction_id', $transaction_id);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':notes', $notes);
    
    if($stmt->execute()) {
        // Update booking's advance payment
        $query = "UPDATE bookings SET advance_payment = advance_payment + :amount WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':amount', $amount);
        $stmt->bindParam(':id', $booking_id);
        $stmt->execute();
        
        // Generate invoice
        generateInvoice($db, $booking_id);
        
        logActivity($db, $_SESSION['user_id'], 'Record Payment', 
                   "Recorded payment of NPR $amount for booking ID: $booking_id");
        
        $_SESSION['success'] = "Payment recorded successfully!";
    } else {
        $_SESSION['error'] = "Error recording payment!";
    }
    
    header("Location: index.php");
    exit();
}

function generateInvoice($db, $booking_id) {
    // Get booking details
    $query = "SELECT b.*, c.full_name, c.email, c.phone, c.address, r.room_number, r.room_type 
              FROM bookings b 
              JOIN customers c ON b.customer_id = c.id 
              JOIN rooms r ON b.room_id = r.id 
              WHERE b.id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $booking_id);
    $stmt->execute();
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if invoice already exists
    $query = "SELECT id FROM invoices WHERE booking_id = :booking_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':booking_id', $booking_id);
    $stmt->execute();
    
    if($stmt->rowCount() == 0) {
        $invoice_number = generateInvoiceNumber();
        $subtotal = $booking['total_amount'];
        $tax = $subtotal * 0.13; // 13% VAT
        $total = $subtotal + $tax;
        
        $query = "INSERT INTO invoices (invoice_number, booking_id, customer_id, issue_date, subtotal, tax, total_amount) 
                  VALUES (:invoice_number, :booking_id, :customer_id, CURDATE(), :subtotal, :tax, :total)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':invoice_number', $invoice_number);
        $stmt->bindParam(':booking_id', $booking_id);
        $stmt->bindParam(':customer_id', $booking['customer_id']);
        $stmt->bindParam(':subtotal', $subtotal);
        $stmt->bindParam(':tax', $tax);
        $stmt->bindParam(':total', $total);
        $stmt->execute();
    }
}
?>