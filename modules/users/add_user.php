<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

// Check if user has admin privileges (optional - you can allow receptionists to delete too)
// if($_SESSION['role'] != 'admin') {
//     $_SESSION['error'] = "You don't have permission to delete customers!";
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

$customer_id = $_GET['id'];

// Get customer details for logging and confirmation
$query = "SELECT full_name, phone, email FROM customers WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $customer_id);
$stmt->execute();

if($stmt->rowCount() == 0) {
    $_SESSION['error'] = "Customer not found!";
    header("Location: index.php");
    exit();
}

$customer = $stmt->fetch(PDO::FETCH_ASSOC);
$customer_name = $customer['full_name'];

// Check if customer has any active bookings (not checked_out or cancelled)
$query = "SELECT COUNT(*) as active_bookings FROM bookings 
          WHERE customer_id = :customer_id 
          AND booking_status NOT IN ('checked_out', 'cancelled')";
$stmt = $db->prepare($query);
$stmt->bindParam(':customer_id', $customer_id);
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

$active_bookings = $result['active_bookings'];

// If form is submitted for confirmation
if(isset($_POST['confirm_delete']) && $_POST['confirm_delete'] == 'yes') {
    
    // Check again for active bookings before deletion
    $query = "SELECT COUNT(*) as active_bookings FROM bookings 
              WHERE customer_id = :customer_id 
              AND booking_status NOT IN ('checked_out', 'cancelled')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':customer_id', $customer_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($result['active_bookings'] > 0) {
        $_SESSION['error'] = "Cannot delete customer with active bookings! Please cancel or complete all bookings first.";
        header("Location: index.php");
        exit();
    }
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // First, handle related records (optional - based on your business logic)
        
        // Option 1: Delete all related bookings (if you want to delete everything)
        $query = "DELETE FROM bookings WHERE customer_id = :customer_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->execute();
        
        // Option 2: Or just update bookings to mark customer as deleted (safer)
        // $query = "UPDATE bookings SET customer_deleted = 1 WHERE customer_id = :customer_id";
        // $stmt = $db->prepare($query);
        // $stmt->bindParam(':customer_id', $customer_id);
        // $stmt->execute();
        
        // Delete related payments (if you want to maintain referential integrity)
        $query = "DELETE FROM payments WHERE booking_id IN (SELECT id FROM bookings WHERE customer_id = :customer_id)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->execute();
        
        // Delete related invoices
        $query = "DELETE FROM invoices WHERE customer_id = :customer_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->execute();
        
        // Finally, delete the customer
        $query = "DELETE FROM customers WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $customer_id);
        $stmt->execute();
        
        // Commit transaction
        $db->commit();
        
        // Log the deletion activity
        logActivity($db, $_SESSION['user_id'], 'Delete Customer', 
                   "Deleted customer: $customer_name (ID: $customer_id)");
        
        $_SESSION['success'] = "Customer '$customer_name' has been successfully deleted!";
        header("Location: index.php");
        exit();
        
    } catch(Exception $e) {
        // Rollback transaction on error
        $db->rollBack();
        $_SESSION['error'] = "Error deleting customer: " . $e->getMessage();
        header("Location: index.php");
        exit();
    }
}

// If cancellation is requested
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
            max-width: 600px;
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
        }
        
        .delete-header h2 {
            margin: 0;
            font-weight: 600;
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
        
        .customer-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .customer-info h5 {
            color: var(--secondary-color);
            margin-bottom: 15px;
        }
        
        .info-row {
            display: flex;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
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
        
        .active-bookings {
            background: #f8d7da;
            border-left: 4px solid var(--danger-color);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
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
            transition: transform 0.3s;
            flex: 1;
        }
        
        .btn-delete:hover {
            transform: translateY(-2px);
            color: white;
        }
        
        .btn-cancel {
            background: #6c757d;
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
            flex: 1;
            text-decoration: none;
            text-align: center;
        }
        
        .btn-cancel:hover {
            transform: translateY(-2px);
            color: white;
            background: #5a6268;
        }
        
        .list-group-item {
            padding: 10px 15px;
        }
        
        @media (max-width: 768px) {
            .delete-container {
                margin: 20px;
            }
            
            .btn-group {
                flex-direction: column;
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
                    <div class="active-bookings">
                        <i class="fas fa-calendar-alt"></i>
                        <strong>Warning!</strong> This customer has <strong><?php echo $active_bookings; ?></strong> active booking(s).
                        <br><br>
                        Please cancel or complete all bookings before deleting this customer.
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
                            <li>All booking history</li>
                            <li>Payment records</li>
                            <li>Invoice history</li>
                        </ul>
                    </div>
                    
                    <div class="customer-info">
                        <h5><i class="fas fa-user"></i> Customer Information</h5>
                        <div class="info-row">
                            <div class="info-label">Name:</div>
                            <div class="info-value"><?php echo htmlspecialchars($customer['full_name']); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Phone:</div>
                            <div class="info-value"><?php echo htmlspecialchars($customer['phone']); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Email:</div>
                            <div class="info-value"><?php echo $customer['email'] ? htmlspecialchars($customer['email']) : 'Not provided'; ?></div>
                        </div>
                    </div>
                    
                    <form method="POST" action="delete_customer.php?id=<?php echo $customer_id; ?>" 
                          onsubmit="return confirmDelete()">
                        <input type="hidden" name="confirm_delete" value="yes">
                        
                        <div class="alert alert-danger" id="confirmMessage" style="display: none;">
                            <i class="fas fa-exclamation-circle"></i>
                            Please type <strong>"DELETE"</strong> to confirm deletion.
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Type <strong class="text-danger">DELETE</strong> to confirm:</label>
                            <input type="text" id="confirmText" class="form-control" 
                                   placeholder="Type DELETE here" autocomplete="off">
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
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#confirmText').on('keyup', function() {
                var inputText = $(this).val();
                if(inputText === 'DELETE') {
                    $('#deleteBtn').prop('disabled', false);
                    $('#confirmMessage').hide();
                } else {
                    $('#deleteBtn').prop('disabled', true);
                    if(inputText.length > 0) {
                        $('#confirmMessage').show();
                    } else {
                        $('#confirmMessage').hide();
                    }
                }
            });
        });
        
        function confirmDelete() {
            var confirmText = $('#confirmText').val();
            if(confirmText !== 'DELETE') {
                alert('Please type "DELETE" to confirm deletion.');
                return false;
            }
            return confirm('Are you absolutely sure you want to permanently delete this customer?\n\nThis action cannot be undone!');
        }
    </script>
</body>
</html>