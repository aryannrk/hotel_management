<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

// Optional: Restrict deletion to admin only
// if($_SESSION['role'] != 'admin') {
//     $_SESSION['error'] = "Access denied! Only administrators can delete customers.";
//     header("Location: index.php");
//     exit();
// }

include_once '../../config/database.php';
include_once '../../includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// Check if customer ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Customer ID not provided!";
    header("Location: index.php");
    exit();
}

$customer_id = intval($_GET['id']);

// Get customer details for display and logging
$query = "SELECT full_name, phone, email, created_at FROM customers WHERE id = :id AND is_deleted = 0";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $customer_id);
$stmt->execute();

if($stmt->rowCount() == 0) {
    $_SESSION['error'] = "Customer not found or already deleted!";
    header("Location: index.php");
    exit();
}

$customer = $stmt->fetch(PDO::FETCH_ASSOC);
$customer_name = htmlspecialchars($customer['full_name']);
$customer_phone = $customer['phone'];
$customer_email = $customer['email'] ?: 'Not provided';

// Check if customer has active bookings (not checked_out or cancelled)
$query = "SELECT COUNT(*) as active_bookings, 
          GROUP_CONCAT(booking_number) as booking_numbers,
          SUM(total_amount) as total_amount
          FROM bookings 
          WHERE customer_id = :customer_id 
          AND booking_status NOT IN ('checked_out', 'cancelled')";
$stmt = $db->prepare($query);
$stmt->bindParam(':customer_id', $customer_id);
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

$active_bookings = $result['active_bookings'];
$booking_numbers = $result['booking_numbers'];
$total_amount = $result['total_amount'];

// Check for completed bookings (for warning)
$query = "SELECT COUNT(*) as completed_bookings FROM bookings 
          WHERE customer_id = :customer_id 
          AND booking_status IN ('checked_out')";
$stmt = $db->prepare($query);
$stmt->bindParam(':customer_id', $customer_id);
$stmt->execute();
$completed_result = $stmt->fetch(PDO::FETCH_ASSOC);
$completed_bookings = $completed_result['completed_bookings'];

// Check for cancelled bookings
$query = "SELECT COUNT(*) as cancelled_bookings FROM bookings 
          WHERE customer_id = :customer_id 
          AND booking_status = 'cancelled'";
$stmt = $db->prepare($query);
$stmt->bindParam(':customer_id', $customer_id);
$stmt->execute();
$cancelled_result = $stmt->fetch(PDO::FETCH_ASSOC);
$cancelled_bookings = $cancelled_result['cancelled_bookings'];

// Handle form submission
if(isset($_POST['confirm_delete']) && $_POST['confirm_delete'] == 'yes') {
    
    // Verify confirmation text
    $confirmation_text = isset($_POST['confirmation_text']) ? trim($_POST['confirmation_text']) : '';
    if($confirmation_text !== 'DELETE') {
        $_SESSION['error'] = "Please type 'DELETE' to confirm deletion.";
        header("Location: delete_customer.php?id=" . $customer_id);
        exit();
    }
    
    // Double-check active bookings before deletion
    $query = "SELECT COUNT(*) as active_bookings FROM bookings 
              WHERE customer_id = :customer_id 
              AND booking_status NOT IN ('checked_out', 'cancelled')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':customer_id', $customer_id);
    $stmt->execute();
    $final_check = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($final_check['active_bookings'] > 0) {
        $_SESSION['error'] = "Cannot delete customer with active bookings! Please cancel or complete all bookings first.";
        header("Location: index.php");
        exit();
    }
    
    // Start transaction for data integrity
    $db->beginTransaction();
    
    try {
        // Option 1: SOFT DELETE (Recommended) - Just mark as deleted
        $query = "UPDATE customers SET is_deleted = 1, deleted_at = NOW() WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $customer_id);
        
        if($stmt->execute()) {
            // Log the deletion activity
            logActivity($db, $_SESSION['user_id'], 'Delete Customer', 
                       "Soft deleted customer: $customer_name (ID: $customer_id)");
            
            $db->commit();
            $_SESSION['success'] = "Customer '$customer_name' has been deleted successfully!";
            header("Location: index.php");
            exit();
        } else {
            throw new Exception("Failed to delete customer");
        }
        
        /* 
        // Option 2: PERMANENT DELETE (Use with caution) - Uncomment if you want permanent deletion
        // Delete related payments first
        $query = "DELETE FROM payments WHERE booking_id IN (SELECT id FROM bookings WHERE customer_id = :customer_id)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->execute();
        
        // Delete related invoices
        $query = "DELETE FROM invoices WHERE customer_id = :customer_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->execute();
        
        // Delete bookings
        $query = "DELETE FROM bookings WHERE customer_id = :customer_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->execute();
        
        // Finally, delete the customer
        $query = "DELETE FROM customers WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $customer_id);
        $stmt->execute();
        
        $db->commit();
        $_SESSION['success'] = "Customer '$customer_name' has been permanently deleted!";
        header("Location: index.php");
        exit();
        */
        
    } catch(Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = "Error deleting customer: " . $e->getMessage();
        header("Location: index.php");
        exit();
    }
}

// Handle cancellation
if(isset($_GET['cancel'])) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Customer - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #c49a6c;
            --secondary-color: #2c3e50;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --success-color: #28a745;
            --info-color: #17a2b8;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .delete-container {
            max-width: 650px;
            width: 100%;
            animation: slideUp 0.5s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .delete-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .delete-header {
            background: linear-gradient(135deg, var(--danger-color), #c82333);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .delete-header i {
            font-size: 70px;
            margin-bottom: 20px;
            animation: shake 0.5s ease;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        
        .delete-header h2 {
            margin: 0;
            font-weight: 600;
        }
        
        .delete-header p {
            margin: 10px 0 0;
            opacity: 0.9;
        }
        
        .delete-body {
            padding: 30px;
        }
        
        .warning-box {
            background: #fff3cd;
            border-left: 4px solid var(--warning-color);
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
        }
        
        .danger-box {
            background: #f8d7da;
            border-left: 4px solid var(--danger-color);
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
        }
        
        .info-box {
            background: #d1ecf1;
            border-left: 4px solid var(--info-color);
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
        }
        
        .customer-info {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
        }
        
        .customer-info h5 {
            color: var(--secondary-color);
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .info-row {
            display: flex;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            width: 100px;
            font-weight: 600;
            color: #666;
        }
        
        .info-value {
            flex: 1;
            color: #333;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-item {
            background: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #dee2e6;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            margin: 5px 0;
        }
        
        .stat-label {
            font-size: 12px;
            color: #666;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn-delete {
            background: linear-gradient(135deg, var(--danger-color), #c82333);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
        }
        
        .btn-delete:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
        }
        
        .btn-delete:disabled {
            opacity: 0.5;
            cursor: not-allowed;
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
            flex: 1;
            text-decoration: none;
            text-align: center;
        }
        
        .btn-cancel:hover {
            transform: translateY(-2px);
            background: #5a6268;
            color: white;
        }
        
        .confirmation-input {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .confirmation-input label {
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
        }
        
        .confirmation-input input {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            letter-spacing: 2px;
        }
        
        .confirmation-input input:focus {
            border-color: var(--danger-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
        }
        
        .warning-text {
            color: var(--danger-color);
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .delete-container {
                margin: 20px;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .info-row {
                flex-direction: column;
            }
            
            .info-label {
                width: 100%;
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="delete-container">
        <div class="delete-card">
            <div class="delete-header">
                <i class="fas fa-exclamation-triangle"></i>
                <h2>Delete Customer</h2>
                <p>This action cannot be undone</p>
            </div>
            <div class="delete-body">
                <?php if($active_bookings > 0): ?>
                    <div class="danger-box">
                        <i class="fas fa-calendar-alt"></i>
                        <strong>Cannot Delete Customer!</strong>
                        <p class="mt-2 mb-0">This customer has <strong class="warning-text"><?php echo $active_bookings; ?> active booking(s)</strong>:</p>
                        <ul class="mt-2 mb-0">
                            <li>Booking Numbers: <?php echo $booking_numbers; ?></li>
                            <li>Total Amount: NPR <?php echo number_format($total_amount, 2); ?></li>
                        </ul>
                        <p class="mt-2 mb-0">Please cancel or complete all bookings before deleting this customer.</p>
                        <div class="mt-3">
                            <a href="view_customer.php?id=<?php echo $customer_id; ?>" class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i> View Bookings
                            </a>
                            <a href="index.php" class="btn btn-sm btn-secondary">
                                <i class="fas fa-arrow-left"></i> Go Back
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="warning-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>Warning!</strong> Deleting this customer will permanently remove:
                        <ul class="mt-2 mb-0">
                            <li>Customer personal information</li>
                            <li>All booking history (<?php echo $completed_bookings + $cancelled_bookings; ?> records)</li>
                            <li>Payment records</li>
                            <li>Invoice history</li>
                        </ul>
                    </div>
                    
                    <?php if($completed_bookings > 0 || $cancelled_bookings > 0): ?>
                    <div class="info-box">
                        <i class="fas fa-history"></i>
                        <strong>Customer History:</strong>
                        <ul class="mt-2 mb-0">
                            <?php if($completed_bookings > 0): ?>
                            <li><?php echo $completed_bookings; ?> completed stay(s)</li>
                            <?php endif; ?>
                            <?php if($cancelled_bookings > 0): ?>
                            <li><?php echo $cancelled_bookings; ?> cancelled booking(s)</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <div class="customer-info">
                        <h5><i class="fas fa-user-circle"></i> Customer Information</h5>
                        <div class="info-row">
                            <div class="info-label">Name:</div>
                            <div class="info-value"><?php echo $customer_name; ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Phone:</div>
                            <div class="info-value"><?php echo $customer_phone; ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Email:</div>
                            <div class="info-value"><?php echo $customer_email; ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Member Since:</div>
                            <div class="info-value"><?php echo date('F d, Y', strtotime($customer['created_at'])); ?></div>
                        </div>
                    </div>
                    
                    <div class="stats-grid">
                        <div class="stat-item">
                            <i class="fas fa-calendar-check fa-2x text-primary"></i>
                            <div class="stat-number"><?php echo $completed_bookings; ?></div>
                            <div class="stat-label">Completed Stays</div>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-times-circle fa-2x text-danger"></i>
                            <div class="stat-number"><?php echo $cancelled_bookings; ?></div>
                            <div class="stat-label">Cancelled Bookings</div>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-dollar-sign fa-2x text-success"></i>
                            <div class="stat-number">NPR <?php echo number_format($total_amount, 0); ?></div>
                            <div class="stat-label">Total Spent</div>
                        </div>
                    </div>
                    
                    <form method="POST" action="delete_customer.php?id=<?php echo $customer_id; ?>" 
                          onsubmit="return validateConfirmation()">
                        <input type="hidden" name="confirm_delete" value="yes">
                        
                        <div class="confirmation-input">
                            <label>
                                <i class="fas fa-exclamation-triangle text-danger"></i>
                                Type <strong class="text-danger">DELETE</strong> to confirm permanent deletion:
                            </label>
                            <input type="text" 
                                   id="confirmationText" 
                                   name="confirmation_text" 
                                   placeholder="Type DELETE here" 
                                   autocomplete="off"
                                   onkeyup="checkConfirmation()">
                            <small class="text-muted" id="confirmationHelp">
                                Please type exactly "DELETE" in uppercase
                            </small>
                        </div>
                        
                        <div class="btn-group">
                            <a href="index.php" class="btn-cancel">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" id="deleteBtn" class="btn-delete" disabled>
                                <i class="fas fa-trash-alt"></i> Permanently Delete
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        function checkConfirmation() {
            var inputText = document.getElementById('confirmationText').value;
            var deleteBtn = document.getElementById('deleteBtn');
            var helpText = document.getElementById('confirmationHelp');
            
            if(inputText === 'DELETE') {
                deleteBtn.disabled = false;
                helpText.innerHTML = '<i class="fas fa-check-circle text-success"></i> Confirmed. You can now delete this customer.';
                helpText.className = 'text-success';
            } else {
                deleteBtn.disabled = true;
                if(inputText.length > 0) {
                    helpText.innerHTML = '<i class="fas fa-times-circle text-danger"></i> Please type exactly "DELETE" to confirm.';
                    helpText.className = 'text-danger';
                } else {
                    helpText.innerHTML = 'Please type exactly "DELETE" in uppercase';
                    helpText.className = 'text-muted';
                }
            }
        }
        
        function validateConfirmation() {
            var confirmText = document.getElementById('confirmationText').value;
            if(confirmText !== 'DELETE') {
                alert('Please type "DELETE" to confirm deletion.');
                return false;
            }
            return confirm('⚠️ WARNING: This action is permanent and cannot be undone!\n\nAre you absolutely sure you want to permanently delete this customer?\n\nAll associated data including bookings, payments, and invoices will be permanently removed.');
        }
        
        // Auto-focus on confirmation input
        document.addEventListener('DOMContentLoaded', function() {
            var input = document.getElementById('confirmationText');
            if(input) {
                input.focus();
            }
        });
        
        // Prevent accidental form submission on Enter key without confirmation
        document.addEventListener('keypress', function(e) {
            if(e.key === 'Enter' && document.activeElement === document.getElementById('confirmationText')) {
                e.preventDefault();
                var deleteBtn = document.getElementById('deleteBtn');
                if(!deleteBtn.disabled) {
                    validateConfirmation() && document.querySelector('form').submit();
                }
            }
        });
    </script>
</body>
</html>