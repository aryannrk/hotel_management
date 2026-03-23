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

// Get default date range (current month)
$default_from = date('Y-m-01');
$default_to = date('Y-m-d');

$date_from = $_GET['date_from'] ?? $default_from;
$date_to = $_GET['date_to'] ?? $default_to;

// Get revenue data
$revenue_query = "SELECT 
                    DATE(payment_date) as date,
                    SUM(amount) as daily_revenue,
                    COUNT(*) as transaction_count,
                    SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash_revenue,
                    SUM(CASE WHEN payment_method = 'card' THEN amount ELSE 0 END) as card_revenue,
                    SUM(CASE WHEN payment_method = 'online' THEN amount ELSE 0 END) as online_revenue
                  FROM payments 
                  WHERE status = 'completed' 
                    AND DATE(payment_date) BETWEEN :date_from AND :date_to
                  GROUP BY DATE(payment_date)
                  ORDER BY date DESC";
$stmt = $db->prepare($revenue_query);
$stmt->bindParam(':date_from', $date_from);
$stmt->bindParam(':date_to', $date_to);
$stmt->execute();
$revenue_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get occupancy data
$occupancy_query = "SELECT 
                      r.id,
                      r.room_number,
                      r.room_type,
                      COUNT(b.id) as total_bookings,
                      SUM(CASE WHEN b.booking_status = 'checked_in' THEN 1 ELSE 0 END) as current_occupancy,
                      SUM(CASE WHEN b.booking_status IN ('checked_out') THEN 1 ELSE 0 END) as total_checkouts
                    FROM rooms r
                    LEFT JOIN bookings b ON r.id = b.room_id 
                      AND b.check_in_date <= :date_to 
                      AND b.check_out_date >= :date_from
                    GROUP BY r.id
                    ORDER BY r.room_number";
$stmt = $db->prepare($occupancy_query);
$stmt->bindParam(':date_from', $date_from);
$stmt->bindParam(':date_to', $date_to);
$stmt->execute();
$occupancy_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get booking summary
$booking_summary_query = "SELECT 
                            COUNT(*) as total_bookings,
                            SUM(CASE WHEN booking_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                            SUM(CASE WHEN booking_status = 'checked_in' THEN 1 ELSE 0 END) as checked_in,
                            SUM(CASE WHEN booking_status = 'checked_out' THEN 1 ELSE 0 END) as checked_out,
                            SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                            SUM(total_amount) as total_revenue
                          FROM bookings 
                          WHERE booking_date BETWEEN :date_from AND :date_to";
$stmt = $db->prepare($booking_summary_query);
$stmt->bindParam(':date_from', $date_from);
$stmt->bindParam(':date_to', $date_to);
$stmt->execute();
$booking_summary = $stmt->fetch(PDO::FETCH_ASSOC);

// Get top customers
$top_customers_query = "SELECT 
                          c.id,
                          c.full_name,
                          c.phone,
                          COUNT(b.id) as booking_count,
                          SUM(b.total_amount) as total_spent
                        FROM customers c
                        JOIN bookings b ON c.id = b.customer_id
                        WHERE b.booking_date BETWEEN :date_from AND :date_to
                        GROUP BY c.id
                        ORDER BY total_spent DESC
                        LIMIT 10";
$stmt = $db->prepare($top_customers_query);
$stmt->bindParam(':date_from', $date_from);
$stmt->bindParam(':date_to', $date_to);
$stmt->execute();
$top_customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get room type performance
$room_type_query = "SELECT 
                      r.room_type,
                      COUNT(b.id) as bookings,
                      SUM(b.total_amount) as revenue,
                      AVG(b.total_nights) as avg_stay
                    FROM rooms r
                    LEFT JOIN bookings b ON r.id = b.room_id
                      AND b.booking_date BETWEEN :date_from AND :date_to
                    GROUP BY r.room_type";
$stmt = $db->prepare($room_type_query);
$stmt->bindParam(':date_from', $date_from);
$stmt->bindParam(':date_to', $date_to);
$stmt->execute();
$room_type_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_revenue = array_sum(array_column($revenue_data, 'daily_revenue'));
$total_transactions = array_sum(array_column($revenue_data, 'transaction_count'));
$total_cash = array_sum(array_column($revenue_data, 'cash_revenue'));
$total_card = array_sum(array_column($revenue_data, 'card_revenue'));
$total_online = array_sum(array_column($revenue_data, 'online_revenue'));
$occupancy_rate = count(array_filter($occupancy_data, function($room) { return $room['current_occupancy'] > 0; })) / max(count($occupancy_data), 1) * 100;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #c49a6c;
            --secondary-color: #2c3e50;
            --accent-color: #e67e22;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
        }
        
        .sidebar {
            background: linear-gradient(135deg, var(--secondary-color), #1a1a2e);
            min-height: 100vh;
            color: white;
            position: fixed;
            width: 260px;
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 10px;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        .main-content {
            margin-left: 260px;
            padding: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .btn-export {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            color: white;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            .sidebar {
                transform: translateX(-100%);
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="p-4">
                    <h4 class="text-center"><i class="fas fa-hotel"></i> HMS Delta</h4>
                    <hr class="bg-light">
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link" href="../../dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link" href="../rooms/index.php">
                        <i class="fas fa-bed"></i> Rooms
                    </a>
                    <a class="nav-link" href="../bookings/index.php">
                        <i class="fas fa-calendar-check"></i> Bookings
                    </a>
                    <a class="nav-link" href="../customers/index.php">
                        <i class="fas fa-users"></i> Customers
                    </a>
                    <a class="nav-link" href="../payments/index.php">
                        <i class="fas fa-credit-card"></i> Payments
                    </a>
                    <a class="nav-link active" href="index.php">
                        <i class="fas fa-chart-line"></i> Reports
                    </a>
                    <?php if($_SESSION['role'] == 'admin'): ?>
                    <a class="nav-link" href="../users/index.php">
                        <i class="fas fa-user-cog"></i> Users
                    </a>
                    <?php endif; ?>
                    <a class="nav-link" href="../../logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 ms-auto main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Reports & Analytics</h2>
                    <div>
                        <button class="btn btn-export me-2" onclick="exportToPDF()">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </button>
                        <button class="btn btn-export" onclick="exportToExcel()">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </button>
                    </div>
                </div>
                
                <!-- Date Filter -->
                <div class="filter-section">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-4">
                            <label>Date From</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                        </div>
                        <div class="col-md-4">
                            <label>Date To</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                        </div>
                        <div class="col-md-4">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-primary form-control">
                                <i class="fas fa-chart-line"></i> Generate Report
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Summary Cards -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number">NPR <?php echo number_format($total_revenue, 2); ?></div>
                                    <div>Total Revenue</div>
                                </div>
                                <i class="fas fa-dollar-sign fa-3x text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number"><?php echo $booking_summary['total_bookings'] ?? 0; ?></div>
                                    <div>Total Bookings</div>
                                </div>
                                <i class="fas fa-calendar-check fa-3x text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number"><?php echo round($occupancy_rate, 1); ?>%</div>
                                    <div>Occupancy Rate</div>
                                </div>
                                <i class="fas fa-bed fa-3x text-info"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number"><?php echo $total_transactions; ?></div>
                                    <div>Transactions</div>
                                </div>
                                <i class="fas fa-credit-card fa-3x text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Revenue Chart -->
                <div class="chart-container">
                    <h5><i class="fas fa-chart-line"></i> Daily Revenue Trend</h5>
                    <canvas id="revenueChart" height="100"></canvas>
                </div>
                
                <!-- Payment Methods Chart -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h5><i class="fas fa-chart-pie"></i> Payment Methods</h5>
                            <canvas id="paymentChart" height="250"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h5><i class="fas fa-chart-bar"></i> Room Type Performance</h5>
                            <canvas id="roomTypeChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Top Customers -->
                <div class="chart-container">
                    <h5><i class="fas fa-trophy"></i> Top Customers</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Rank</th>
                                    <th>Customer Name</th>
                                    <th>Phone</th>
                                    <th>Bookings</th>
                                    <th>Total Spent</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $rank = 1; foreach($top_customers as $customer): ?>
                                <tr>
                                    <td><?php echo $rank++; ?></td>
                                    <td><?php echo htmlspecialchars($customer['full_name']); ?></td>
                                    <td><?php echo $customer['phone']; ?></td>
                                    <td><?php echo $customer['booking_count']; ?></td>
                                    <td>NPR <?php echo number_format($customer['total_spent'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Occupancy Details -->
                <div class="chart-container">
                    <h5><i class="fas fa-building"></i> Room Occupancy Details</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Room #</th>
                                    <th>Type</th>
                                    <th>Total Bookings</th>
                                    <th>Current Status</th>
                                    <th>Check-outs</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($occupancy_data as $room): ?>
                                <tr>
                                    <td><?php echo $room['room_number']; ?></td>
                                    <td><?php echo ucfirst($room['room_type']); ?></td>
                                    <td><?php echo $room['total_bookings']; ?></td>
                                    <td>
                                        <?php if($room['current_occupancy'] > 0): ?>
                                            <span class="badge bg-danger">Occupied</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Available</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $room['total_checkouts']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueDates = <?php echo json_encode(array_column(array_reverse($revenue_data), 'date')); ?>;
        const revenueAmounts = <?php echo json_encode(array_column(array_reverse($revenue_data), 'daily_revenue')); ?>;
        
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: revenueDates,
                datasets: [{
                    label: 'Daily Revenue (NPR)',
                    data: revenueAmounts,
                    borderColor: '#c49a6c',
                    backgroundColor: 'rgba(196, 154, 108, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'NPR ' + context.raw.toFixed(2);
                            }
                        }
                    }
                }
            }
        });
        
        // Payment Methods Chart
        const paymentCtx = document.getElementById('paymentChart').getContext('2d');
        new Chart(paymentCtx, {
            type: 'pie',
            data: {
                labels: ['Cash', 'Card', 'Online'],
                datasets: [{
                    data: [<?php echo $total_cash; ?>, <?php echo $total_card; ?>, <?php echo $total_online; ?>],
                    backgroundColor: ['#28a745', '#17a2b8', '#ffc107'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const value = context.raw;
                                const total = <?php echo $total_revenue; ?>;
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `NPR ${value.toFixed(2)} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        
        // Room Type Performance Chart
        const roomTypeCtx = document.getElementById('roomTypeChart').getContext('2d');
        const roomTypes = <?php echo json_encode(array_column($room_type_performance, 'room_type')); ?>;
        const roomRevenues = <?php echo json_encode(array_column($room_type_performance, 'revenue')); ?>;
        
        new Chart(roomTypeCtx, {
            type: 'bar',
            data: {
                labels: roomTypes.map(type => type.charAt(0).toUpperCase() + type.slice(1)),
                datasets: [{
                    label: 'Revenue by Room Type (NPR)',
                    data: roomRevenues,
                    backgroundColor: '#c49a6c',
                    borderRadius: 10
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'NPR ' + context.raw.toFixed(2);
                            }
                        }
                    }
                }
            }
        });
        
        function exportToPDF() {
            window.open('export_pdf.php?date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>', '_blank');
        }
        
        function exportToExcel() {
            window.location.href = 'export_excel.php?date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>';
        }
    </script>
</body>
</html>