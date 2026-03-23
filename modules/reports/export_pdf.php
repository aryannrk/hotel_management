<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

// This is a simplified PDF export using HTML2PDF library
// For production, consider using TCPDF, FPDF, or Dompdf

$report_type = $_GET['type'] ?? 'booking';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

include_once '../../config/database.php';
include_once '../../includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// Get data based on report type
if($report_type == 'booking') {
    $query = "SELECT 
                b.*,
                c.full_name as customer_name,
                c.phone,
                r.room_number,
                r.room_type,
                r.price_per_night
              FROM bookings b
              JOIN customers c ON b.customer_id = c.id
              JOIN rooms r ON b.room_id = r.id
              WHERE b.booking_date BETWEEN :date_from AND :date_to
              ORDER BY b.booking_date DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':date_from', $date_from);
    $stmt->bindParam(':date_to', $date_to . ' 23:59:59');
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $title = "Booking Report";
    
} elseif($report_type == 'revenue') {
    $query = "SELECT 
                DATE(payment_date) as date,
                COUNT(*) as transactions,
                SUM(amount) as total_revenue,
                SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash_revenue,
                SUM(CASE WHEN payment_method = 'card' THEN amount ELSE 0 END) as card_revenue
              FROM payments 
              WHERE status = 'completed' 
                AND DATE(payment_date) BETWEEN :date_from AND :date_to
              GROUP BY DATE(payment_date)
              ORDER BY date DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':date_from', $date_from);
    $stmt->bindParam(':date_to', $date_to);
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $title = "Revenue Report";
    
} elseif($report_type == 'occupancy') {
    $query = "SELECT 
                r.room_number,
                r.room_type,
                COUNT(b.id) as total_bookings,
                SUM(CASE WHEN b.booking_status = 'checked_in' THEN 1 ELSE 0 END) as current_occupied
              FROM rooms r
              LEFT JOIN bookings b ON r.id = b.room_id 
                AND b.check_in_date <= :date_to 
                AND b.check_out_date >= :date_from
              GROUP BY r.id
              ORDER BY r.room_number";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':date_from', $date_from);
    $stmt->bindParam(':date_to', $date_to);
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $title = "Occupancy Report";
}

// Set headers for PDF download
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: inline; filename="report.pdf"');

// Simple HTML to PDF using browser print
// For actual PDF generation, use a library like TCPDF
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $title; ?> - Hotel Management System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #c49a6c;
        }
        .header h1 {
            color: #c49a6c;
            margin: 0;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .report-info {
            margin-bottom: 20px;
            padding: 10px;
            background: #f5f5f5;
            border-radius: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #c49a6c;
            color: white;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #666;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }
        @media print {
            body {
                margin: 0;
                padding: 10px;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Hotel Management System - Delta</h1>
        <h2><?php echo $title; ?></h2>
        <p>Period: <?php echo date('F d, Y', strtotime($date_from)); ?> - <?php echo date('F d, Y', strtotime($date_to)); ?></p>
        <p>Generated on: <?php echo date('F d, Y H:i:s'); ?></p>
    </div>
    
    <div class="report-info no-print">
        <p><strong>Note:</strong> This is a system-generated report. For official use only.</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <?php if($report_type == 'booking'): ?>
                    <th>Booking #</th>
                    <th>Customer</th>
                    <th>Room</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Amount</th>
                    <th>Status</th>
                <?php elseif($report_type == 'revenue'): ?>
                    <th>Date</th>
                    <th>Transactions</th>
                    <th>Cash Revenue</th>
                    <th>Card Revenue</th>
                    <th>Total Revenue</th>
                <?php elseif($report_type == 'occupancy'): ?>
                    <th>Room #</th>
                    <th>Room Type</th>
                    <th>Total Bookings</th>
                    <th>Current Status</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if(count($data) > 0): ?>
                <?php foreach($data as $row): ?>
                <tr>
                    <?php if($report_type == 'booking'): ?>
                        <td><?php echo $row['booking_number']; ?></td>
                        <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                        <td><?php echo $row['room_number']; ?></td>
                        <td><?php echo date('M d, Y', strtotime($row['check_in_date'])); ?></td>
                        <td><?php echo date('M d, Y', strtotime($row['check_out_date'])); ?></td>
                        <td>NPR <?php echo number_format($row['total_amount'], 2); ?></td>
                        <td><?php echo ucfirst(str_replace('_', ' ', $row['booking_status'])); ?></td>
                    <?php elseif($report_type == 'revenue'): ?>
                        <td><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                        <td><?php echo $row['transactions']; ?></td>
                        <td>NPR <?php echo number_format($row['cash_revenue'], 2); ?></td>
                        <td>NPR <?php echo number_format($row['card_revenue'], 2); ?></td>
                        <td>NPR <?php echo number_format($row['total_revenue'], 2); ?></td>
                    <?php elseif($report_type == 'occupancy'): ?>
                        <td><?php echo $row['room_number']; ?></td>
                        <td><?php echo ucfirst($row['room_type']); ?></td>
                        <td><?php echo $row['total_bookings']; ?></td>
                        <td><?php echo $row['current_occupied'] > 0 ? 'Occupied' : 'Available'; ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center">No data found for the selected period.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div class="footer">
        <p>Hotel Management System - Delta Version | Department of Computer Science and Technology</p>
        <p>Kailali Multiple Campus, Dhangadhi, Kailali</p>
    </div>
    
    <div class="no-print" style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #c49a6c; color: white; border: none; border-radius: 5px; cursor: pointer;">
            Print / Save as PDF
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; margin-left: 10px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer;">
            Close
        </button>
    </div>
    
    <script>
        // Auto-trigger print dialog (optional)
        // window.print();
    </script>
</body>
</html>