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

// Check if booking ID is provided
if(!isset($_GET['booking_id']) || empty($_GET['booking_id'])) {
    $_SESSION['error'] = "Booking ID not provided!";
    header("Location: index.php");
    exit();
}

$booking_id = $_GET['booking_id'];

// Get booking details with customer and room information
$query = "SELECT 
            b.*,
            c.full_name as customer_name,
            c.email as customer_email,
            c.phone as customer_phone,
            c.address as customer_address,
            c.id_proof_type,
            c.id_proof_number,
            r.room_number,
            r.room_type,
            r.price_per_night,
            r.description as room_description,
            u.full_name as created_by_name
          FROM bookings b
          JOIN customers c ON b.customer_id = c.id
          JOIN rooms r ON b.room_id = r.id
          LEFT JOIN users u ON b.created_by = u.id
          WHERE b.id = :booking_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':booking_id', $booking_id);
$stmt->execute();

if($stmt->rowCount() == 0) {
    $_SESSION['error'] = "Booking not found!";
    header("Location: index.php");
    exit();
}

$booking = $stmt->fetch(PDO::FETCH_ASSOC);

// Get all payments for this booking
$payments_query = "SELECT * FROM payments 
                   WHERE booking_id = :booking_id 
                   AND status = 'completed'
                   ORDER BY payment_date DESC";
$stmt_payments = $db->prepare($payments_query);
$stmt_payments->bindParam(':booking_id', $booking_id);
$stmt_payments->execute();
$payments = $stmt_payments->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_paid = array_sum(array_column($payments, 'amount'));
$balance_due = $booking['total_amount'] - $total_paid;
$tax_amount = $booking['total_amount'] * 0.13; // 13% VAT
$grand_total = $booking['total_amount'] + $tax_amount;

// Check if invoice already exists
$invoice_query = "SELECT * FROM invoices WHERE booking_id = :booking_id";
$stmt_invoice = $db->prepare($invoice_query);
$stmt_invoice->bindParam(':booking_id', $booking_id);
$stmt_invoice->execute();
$existing_invoice = $stmt_invoice->fetch(PDO::FETCH_ASSOC);

// Generate invoice number if not exists
if(!$existing_invoice) {
    $invoice_number = generateInvoiceNumber();
    $invoice_date = date('Y-m-d');
    $due_date = date('Y-m-d', strtotime('+7 days'));
    
    $insert_query = "INSERT INTO invoices (invoice_number, booking_id, customer_id, issue_date, due_date, 
                     subtotal, tax, total_amount, paid_amount, status) 
                     VALUES (:invoice_number, :booking_id, :customer_id, :issue_date, :due_date, 
                     :subtotal, :tax, :total_amount, :paid_amount, :status)";
    
    $stmt_insert = $db->prepare($insert_query);
    $stmt_insert->bindParam(':invoice_number', $invoice_number);
    $stmt_insert->bindParam(':booking_id', $booking_id);
    $stmt_insert->bindParam(':customer_id', $booking['customer_id']);
    $stmt_insert->bindParam(':issue_date', $invoice_date);
    $stmt_insert->bindParam(':due_date', $due_date);
    $stmt_insert->bindParam(':subtotal', $booking['total_amount']);
    $stmt_insert->bindParam(':tax', $tax_amount);
    $stmt_insert->bindParam(':total_amount', $grand_total);
    $stmt_insert->bindParam(':paid_amount', $total_paid);
    $stmt_insert->bindParam(':status', $balance_due <= 0 ? 'paid' : 'pending');
    $stmt_insert->execute();
    
    // Get the newly created invoice
    $invoice_id = $db->lastInsertId();
    $invoice_query = "SELECT * FROM invoices WHERE id = :id";
    $stmt_invoice = $db->prepare($invoice_query);
    $stmt_invoice->bindParam(':id', $invoice_id);
    $stmt_invoice->execute();
    $invoice = $stmt_invoice->fetch(PDO::FETCH_ASSOC);
} else {
    $invoice = $existing_invoice;
    // Update invoice with latest payment info
    $update_query = "UPDATE invoices SET paid_amount = :paid_amount, status = :status WHERE id = :id";
    $stmt_update = $db->prepare($update_query);
    $stmt_update->bindParam(':paid_amount', $total_paid);
    $stmt_update->bindParam(':status', $balance_due <= 0 ? 'paid' : 'pending');
    $stmt_update->bindParam(':id', $invoice['id']);
    $stmt_update->execute();
}

// Get invoice details
$invoice_number = $invoice['invoice_number'];
$invoice_date = $invoice['issue_date'];
$due_date = $invoice['due_date'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - <?php echo $invoice_number; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #c49a6c;
            --secondary-color: #2c3e50;
            --accent-color: #e67e22;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
            padding: 20px;
        }
        
        .invoice-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .invoice-header {
            background: linear-gradient(135deg, var(--secondary-color), #1a1a2e);
            color: white;
            padding: 30px;
            position: relative;
        }
        
        .invoice-header h1 {
            margin: 0;
            font-size: 28px;
        }
        
        .invoice-header .invoice-number {
            position: absolute;
            top: 30px;
            right: 30px;
            text-align: right;
        }
        
        .invoice-header .invoice-number h4 {
            margin: 0;
            color: var(--primary-color);
        }
        
        .invoice-body {
            padding: 30px;
        }
        
        .company-info, .customer-info {
            margin-bottom: 30px;
        }
        
        .company-info h3, .customer-info h3 {
            color: var(--primary-color);
            margin-bottom: 15px;
            font-size: 18px;
            font-weight: bold;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 8px;
        }
        
        .info-label {
            width: 120px;
            font-weight: 600;
            color: #666;
        }
        
        .info-value {
            flex: 1;
            color: #333;
        }
        
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .invoice-table th {
            background: var(--secondary-color);
            color: white;
            padding: 12px;
            text-align: left;
        }
        
        .invoice-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        
        .invoice-table tfoot tr {
            border-top: 2px solid #eee;
        }
        
        .invoice-table tfoot td {
            font-weight: bold;
        }
        
        .payment-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: #f8f9fa;
        }
        
        .payment-table th {
            background: #e9ecef;
            padding: 10px;
            text-align: left;
        }
        
        .payment-table td {
            padding: 10px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }
        
        .status-paid {
            background: #28a745;
            color: white;
        }
        
        .status-pending {
            background: #ffc107;
            color: #333;
        }
        
        .status-overdue {
            background: #dc3545;
            color: white;
        }
        
        .total-amount {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .footer {
            background: #f8f9fa;
            padding: 20px 30px;
            text-align: center;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #eee;
        }
        
        .btn-print {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            border-radius: 50px;
            padding: 12px 24px;
            color: white;
            font-weight: bold;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            z-index: 1000;
        }
        
        .btn-print:hover {
            transform: translateY(-2px);
            color: white;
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
            
            .invoice-container {
                box-shadow: none;
                border-radius: 0;
            }
            
            .invoice-header {
                background: var(--secondary-color);
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .invoice-table th {
                background: var(--secondary-color);
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        
        @media (max-width: 768px) {
            .invoice-body {
                padding: 20px;
            }
            
            .info-row {
                flex-direction: column;
            }
            
            .info-label {
                width: 100%;
                margin-bottom: 5px;
            }
            
            .invoice-header .invoice-number {
                position: static;
                text-align: left;
                margin-top: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <div class="invoice-header">
            <div class="row">
                <div class="col-md-8">
                    <h1><i class="fas fa-hotel"></i> Hotel Management System</h1>
                    <p>Delta Version</p>
                    <p>Kailali Multiple Campus, Dhangadhi, Kailali</p>
                </div>
                <div class="col-md-4 invoice-number">
                    <h4>INVOICE</h4>
                    <p><strong>Invoice #:</strong> <?php echo $invoice_number; ?></p>
                    <p><strong>Date:</strong> <?php echo date('F d, Y', strtotime($invoice_date)); ?></p>
                    <p><strong>Due Date:</strong> <?php echo date('F d, Y', strtotime($due_date)); ?></p>
                </div>
            </div>
        </div>
        
        <div class="invoice-body">
            <div class="row">
                <div class="col-md-6 company-info">
                    <h3><i class="fas fa-building"></i> Hotel Information</h3>
                    <div class="info-row">
                        <div class="info-label">Hotel Name:</div>
                        <div class="info-value">Hotel Management System Delta</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Address:</div>
                        <div class="info-value">Dhangadhi, Kailali, Nepal</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Phone:</div>
                        <div class="info-value">+977-9851234567</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Email:</div>
                        <div class="info-value">info@hoteldelta.com</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">PAN/VAT:</div>
                        <div class="info-value">123456789</div>
                    </div>
                </div>
                
                <div class="col-md-6 customer-info">
                    <h3><i class="fas fa-user"></i> Customer Information</h3>
                    <div class="info-row">
                        <div class="info-label">Name:</div>
                        <div class="info-value"><?php echo htmlspecialchars($booking['customer_name']); ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Phone:</div>
                        <div class="info-value"><?php echo $booking['customer_phone']; ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Email:</div>
                        <div class="info-value"><?php echo $booking['customer_email'] ?: 'N/A'; ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Address:</div>
                        <div class="info-value"><?php echo $booking['customer_address'] ?: 'N/A'; ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">ID Proof:</div>
                        <div class="info-value"><?php echo $booking['id_proof_type'] ?: 'N/A'; ?>: <?php echo $booking['id_proof_number'] ?: 'N/A'; ?></div>
                    </div>
                </div>
            </div>
            
            <h3><i class="fas fa-receipt"></i> Booking Details</h3>
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Details</th>
                        <th>Amount (NPR)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Room Type</td>
                        <td><?php echo ucfirst($booking['room_type']); ?> Room - <?php echo $booking['room_number']; ?></td>
                        <td>-</td>
                    </tr>
                    <tr>
                        <td>Check In</td>
                        <td><?php echo date('F d, Y', strtotime($booking['check_in_date'])); ?></td>
                        <td>-</td>
                    </tr>
                    <tr>
                        <td>Check Out</td>
                        <td><?php echo date('F d, Y', strtotime($booking['check_out_date'])); ?></td>
                        <td>-</td>
                    </tr>
                    <tr>
                        <td>Number of Nights</td>
                        <td><?php echo $booking['total_nights']; ?> nights</td>
                        <td>-</td>
                    </tr>
                    <tr>
                        <td>Room Charges</td>
                        <td><?php echo $booking['room_number']; ?> @ NPR <?php echo number_format($booking['price_per_night'], 2); ?>/night</td>
                        <td>NPR <?php echo number_format($booking['total_amount'], 2); ?></td>
                    </tr>
                    <?php if(!empty($booking['special_requests'])): ?>
                    <tr>
                        <td>Special Requests</td>
                        <td colspan="2"><?php echo htmlspecialchars($booking['special_requests']); ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-align: right;"><strong>Subtotal:</strong></td>
                        <td>NPR <?php echo number_format($booking['total_amount'], 2); ?></td>
                    </tr>
                    <tr>
                        <td colspan="2" style="text-align: right;"><strong>VAT (13%):</strong></td>
                        <td>NPR <?php echo number_format($tax_amount, 2); ?></td>
                    </tr>
                    <tr style="background: #f8f9fa;">
                        <td colspan="2" style="text-align: right;"><strong>Total Amount:</strong></td>
                        <td class="total-amount">NPR <?php echo number_format($grand_total, 2); ?></td>
                    </tr>
                </tfoot>
            </table>
            
            <?php if(count($payments) > 0): ?>
            <h3><i class="fas fa-credit-card"></i> Payment History</h3>
            <table class="payment-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Transaction ID</th>
                        <th>Payment Method</th>
                        <th>Amount (NPR)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($payments as $payment): ?>
                    <tr>
                        <td><?php echo date('M d, Y H:i', strtotime($payment['payment_date'])); ?></td>
                        <td><?php echo $payment['transaction_id'] ?: 'N/A'; ?></td>
                        <td><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></td>
                        <td>NPR <?php echo number_format($payment['amount'], 2); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $payment['status']; ?>">
                                <?php echo ucfirst($payment['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #e9ecef;">
                        <td colspan="3" style="text-align: right;"><strong>Total Paid:</strong></td>
                        <td colspan="2"><strong>NPR <?php echo number_format($total_paid, 2); ?></strong></td>
                    </tr>
                    <tr>
                        <td colspan="3" style="text-align: right;"><strong>Balance Due:</strong></td>
                        <td colspan="2">
                            <strong class="<?php echo $balance_due > 0 ? 'text-danger' : 'text-success'; ?>">
                                NPR <?php echo number_format($balance_due, 2); ?>
                            </strong>
                        </td>
                    </tr>
                </tfoot>
            </table>
            <?php endif; ?>
            
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Payment Status:</strong> 
                        <?php if($balance_due <= 0): ?>
                            <span class="status-badge status-paid">FULLY PAID</span>
                        <?php else: ?>
                            <span class="status-badge status-pending">PENDING PAYMENT - NPR <?php echo number_format($balance_due, 2); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="terms-conditions">
                        <h5><i class="fas fa-file-contract"></i> Terms & Conditions</h5>
                        <ul class="small text-muted">
                            <li>Check-in time: 12:00 PM | Check-out time: 11:00 AM</li>
                            <li>Early check-in and late check-out subject to availability</li>
                            <li>Government taxes and service charges as applicable</li>
                            <li>This is a computer-generated invoice and requires no signature</li>
                            <li>For any queries, please contact the hotel reception</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <p>Thank you for choosing Hotel Management System Delta. We hope you enjoyed your stay!</p>
            <p>This is a system-generated invoice. For official use only.</p>
            <p>Generated on: <?php echo date('F d, Y H:i:s'); ?></p>
        </div>
    </div>
    
    <button class="btn-print no-print" onclick="window.print()">
        <i class="fas fa-print"></i> Print / Save as PDF
    </button>
    
    <script>
        // Auto-trigger print dialog (optional - uncomment if needed)
        // window.print();
    </script>
</body>
</html>