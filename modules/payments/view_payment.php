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

// Check if payment ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    echo '<div class="alert alert-danger">Payment ID not provided!</div>';
    exit();
}

$payment_id = $_GET['id'];

// Get payment details with booking and customer information
$query = "SELECT 
            p.*,
            b.booking_number,
            b.check_in_date,
            b.check_out_date,
            b.total_nights,
            b.total_amount as booking_total,
            b.booking_status,
            c.id as customer_id,
            c.full_name as customer_name,
            c.email as customer_email,
            c.phone as customer_phone,
            c.address as customer_address,
            r.room_number,
            r.room_type,
            r.price_per_night,
            u.full_name as recorded_by_name
          FROM payments p
          JOIN bookings b ON p.booking_id = b.id
          JOIN customers c ON b.customer_id = c.id
          JOIN rooms r ON b.room_id = r.id
          LEFT JOIN users u ON b.created_by = u.id
          WHERE p.id = :payment_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':payment_id', $payment_id);
$stmt->execute();

if($stmt->rowCount() == 0) {
    echo '<div class="alert alert-danger">Payment not found!</div>';
    exit();
}

$payment = $stmt->fetch(PDO::FETCH_ASSOC);

// Get all payments for this booking
$all_payments_query = "SELECT * FROM payments 
                       WHERE booking_id = :booking_id 
                       AND status = 'completed'
                       ORDER BY payment_date DESC";
$stmt_all = $db->prepare($all_payments_query);
$stmt_all->bindParam(':booking_id', $payment['booking_id']);
$stmt_all->execute();
$all_payments = $stmt_all->fetchAll(PDO::FETCH_ASSOC);

$total_paid = array_sum(array_column($all_payments, 'amount'));
$balance_due = $payment['booking_total'] - $total_paid;

// Get invoice if exists
$invoice_query = "SELECT * FROM invoices WHERE booking_id = :booking_id";
$stmt_invoice = $db->prepare($invoice_query);
$stmt_invoice->bindParam(':booking_id', $payment['booking_id']);
$stmt_invoice->execute();
$invoice = $stmt_invoice->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Details - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #c49a6c;
            --secondary-color: #2c3e50;
            --accent-color: #e67e22;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
        }
        
        .payment-container {
            max-width: 900px;
            margin: 30px auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .payment-header {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .payment-header i {
            font-size: 60px;
            margin-bottom: 15px;
        }
        
        .payment-header h2 {
            margin: 0;
            font-size: 28px;
        }
        
        .payment-body {
            padding: 30px;
        }
        
        .info-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 12px;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .info-label {
            width: 150px;
            font-weight: 600;
            color: #666;
        }
        
        .info-value {
            flex: 1;
            color: #333;
        }
        
        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
            display: inline-block;
        }
        
        .status-completed {
            background: #28a745;
            color: white;
        }
        
        .status-pending {
            background: #ffc107;
            color: #333;
        }
        
        .status-failed {
            background: #dc3545;
            color: white;
        }
        
        .payment-method-icon {
            font-size: 24px;
            margin-right: 10px;
        }
        
        .amount-large {
            font-size: 32px;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .btn-print {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            color: white;
            margin-right: 10px;
        }
        
        .btn-print:hover {
            transform: translateY(-2px);
            color: white;
        }
        
        .payment-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .payment-table th {
            background: var(--secondary-color);
            color: white;
            padding: 12px;
            text-align: left;
        }
        
        .payment-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            
            .btn-print, .no-print {
                display: none !important;
            }
            
            .payment-container {
                box-shadow: none;
                margin: 0;
            }
            
            .payment-header {
                background: var(--primary-color);
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        
        @media (max-width: 768px) {
            .payment-body {
                padding: 20px;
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
    <div class="payment-container">
        <div class="payment-header">
            <i class="fas fa-credit-card"></i>
            <h2>Payment Details</h2>
            <p>Transaction Information</p>
        </div>
        
        <div class="payment-body">
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="info-card">
                        <h5><i class="fas fa-info-circle"></i> Payment Information</h5>
                        <div class="info-row">
                            <div class="info-label">Payment ID:</div>
                            <div class="info-value">#<?php echo $payment['id']; ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Transaction ID:</div>
                            <div class="info-value">
                                <?php echo $payment['transaction_id'] ?: '<span class="text-muted">N/A</span>'; ?>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Payment Date:</div>
                            <div class="info-value"><?php echo date('F d, Y H:i:s', strtotime($payment['payment_date'])); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Payment Method:</div>
                            <div class="info-value">
                                <?php
                                $method_icon = '';
                                switch($payment['payment_method']) {
                                    case 'cash':
                                        $method_icon = 'fas fa-money-bill-wave';
                                        break;
                                    case 'card':
                                        $method_icon = 'fas fa-credit-card';
                                        break;
                                    case 'online':
                                        $method_icon = 'fas fa-globe';
                                        break;
                                    case 'bank_transfer':
                                        $method_icon = 'fas fa-university';
                                        break;
                                }
                                ?>
                                <i class="<?php echo $method_icon; ?> payment-method-icon"></i>
                                <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Amount:</div>
                            <div class="info-value">
                                <span class="amount-large">NPR <?php echo number_format($payment['amount'], 2); ?></span>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Status:</div>
                            <div class="info-value">
                                <span class="status-badge status-<?php echo $payment['status']; ?>">
                                    <?php echo ucfirst($payment['status']); ?>
                                </span>
                            </div>
                        </div>
                        <?php if(!empty($payment['notes'])): ?>
                        <div class="info-row">
                            <div class="info-label">Notes:</div>
                            <div class="info-value"><?php echo htmlspecialchars($payment['notes']); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="info-card">
                        <h5><i class="fas fa-hotel"></i> Booking Information</h5>
                        <div class="info-row">
                            <div class="info-label">Booking Number:</div>
                            <div class="info-value">
                                <strong><?php echo $payment['booking_number']; ?></strong>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Room:</div>
                            <div class="info-value">
                                <?php echo $payment['room_number']; ?> (<?php echo ucfirst($payment['room_type']); ?>)
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Check In:</div>
                            <div class="info-value"><?php echo date('M d, Y', strtotime($payment['check_in_date'])); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Check Out:</div>
                            <div class="info-value"><?php echo date('M d, Y', strtotime($payment['check_out_date'])); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Nights:</div>
                            <div class="info-value"><?php echo $payment['total_nights']; ?> nights</div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Total Amount:</div>
                            <div class="info-value">NPR <?php echo number_format($payment['booking_total'], 2); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Booking Status:</div>
                            <div class="info-value">
                                <span class="badge bg-<?php 
                                    echo $payment['booking_status'] == 'confirmed' ? 'warning' : 
                                        ($payment['booking_status'] == 'checked_in' ? 'success' : 
                                        ($payment['booking_status'] == 'checked_out' ? 'info' : 'danger')); 
                                ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $payment['booking_status'])); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="info-card">
                        <h5><i class="fas fa-user"></i> Customer Information</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">Name:</div>
                                    <div class="info-value"><?php echo htmlspecialchars($payment['customer_name']); ?></div>
                                </div>
                                <div class="info-row">
                                    <div class="info-label">Phone:</div>
                                    <div class="info-value"><?php echo $payment['customer_phone']; ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">Email:</div>
                                    <div class="info-value"><?php echo $payment['customer_email'] ?: 'N/A'; ?></div>
                                </div>
                                <div class="info-row">
                                    <div class="info-label">Address:</div>
                                    <div class="info-value"><?php echo $payment['customer_address'] ?: 'N/A'; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if(count($all_payments) > 1): ?>
            <div class="info-card">
                <h5><i class="fas fa-history"></i> All Payments for this Booking</h5>
                <table class="payment-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Transaction ID</th>
                            <th>Payment Method</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($all_payments as $p): ?>
                        <tr <?php echo $p['id'] == $payment_id ? 'style="background: #fff3cd;"' : ''; ?>>
                            <td><?php echo date('M d, Y H:i', strtotime($p['payment_date'])); ?></td>
                            <td><?php echo $p['transaction_id'] ?: 'N/A'; ?></td>
                            <td><?php echo ucfirst(str_replace('_', ' ', $p['payment_method'])); ?></td>
                            <td>NPR <?php echo number_format($p['amount'], 2); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $p['status']; ?>">
                                    <?php echo ucfirst($p['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #e9ecef;">
                            <td colspan="3"><strong>Total Paid:</strong></td>
                            <td colspan="2"><strong>NPR <?php echo number_format($total_paid, 2); ?></strong></td>
                        </tr>
                        <tr>
                            <td colspan="3"><strong>Balance Due:</strong></td>
                            <td colspan="2">
                                <strong class="<?php echo $balance_due > 0 ? 'text-danger' : 'text-success'; ?>">
                                    NPR <?php echo number_format($balance_due, 2); ?>
                                </strong>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <?php endif; ?>
            
            <?php if($invoice): ?>
            <div class="info-card">
                <h5><i class="fas fa-file-invoice"></i> Invoice Information</h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-row">
                            <div class="info-label">Invoice Number:</div>
                            <div class="info-value">
                                <strong><?php echo $invoice['invoice_number']; ?></strong>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Issue Date:</div>
                            <div class="info-value"><?php echo date('F d, Y', strtotime($invoice['issue_date'])); ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-row">
                            <div class="info-label">Due Date:</div>
                            <div class="info-value"><?php echo date('F d, Y', strtotime($invoice['due_date'])); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Invoice Status:</div>
                            <div class="info-value">
                                <span class="status-badge status-<?php echo $invoice['status']; ?>">
                                    <?php echo ucfirst($invoice['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="generate_invoice.php?booking_id=<?php echo $payment['booking_id']; ?>" 
                       class="btn btn-sm btn-primary" target="_blank">
                        <i class="fas fa-eye"></i> View Full Invoice
                    </a>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="info-card">
                <h5><i class="fas fa-clipboard-list"></i> Recorded By</h5>
                <div class="info-row">
                    <div class="info-label">User:</div>
                    <div class="info-value"><?php echo $payment['recorded_by_name'] ?: 'System'; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Date Recorded:</div>
                    <div class="info-value"><?php echo date('F d, Y H:i:s', strtotime($payment['payment_date'])); ?></div>
                </div>
            </div>
            
            <div class="text-center mt-4 no-print">
                <button class="btn btn-print" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Receipt
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Payments
                </a>
                <?php if($payment['status'] == 'completed'): ?>
                <a href="generate_invoice.php?booking_id=<?php echo $payment['booking_id']; ?>" 
                   class="btn btn-info" target="_blank">
                    <i class="fas fa-file-invoice"></i> View Invoice
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-trigger print if requested
        <?php if(isset($_GET['print']) && $_GET['print'] == 'true'): ?>
        window.print();
        <?php endif; ?>
    </script>
</body>
</html>