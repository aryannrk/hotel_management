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

// Get filter parameters
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$status = $_GET['status'] ?? '';
$room_type = $_GET['room_type'] ?? '';
$customer_name = $_GET['customer_name'] ?? '';

// Build query conditions
$conditions = ["b.booking_date BETWEEN :date_from AND :date_to"];
$params = [
    ':date_from' => $date_from,
    ':date_to' => $date_to . ' 23:59:59'
];

if(!empty($status)) {
    $conditions[] = "b.booking_status = :status";
    $params[':status'] = $status;
}

if(!empty($room_type)) {
    $conditions[] = "r.room_type = :room_type";
    $params[':room_type'] = $room_type;
}

if(!empty($customer_name)) {
    $conditions[] = "c.full_name LIKE :customer_name";
    $params[':customer_name'] = "%$customer_name%";
}

$where_clause = "WHERE " . implode(" AND ", $conditions);

// Get booking data
$query = "SELECT 
            b.*,
            c.full_name as customer_name,
            c.phone,
            c.email,
            r.room_number,
            r.room_type,
            r.price_per_night,
            u.full_name as created_by_name
          FROM bookings b
          JOIN customers c ON b.customer_id = c.id
          JOIN rooms r ON b.room_id = r.id
          LEFT JOIN users u ON b.created_by = u.id
          $where_clause
          ORDER BY b.booking_date DESC";

$stmt = $db->prepare($query);
foreach($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get summary statistics
$summary_query = "SELECT 
                    COUNT(*) as total_bookings,
                    SUM(CASE WHEN b.booking_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                    SUM(CASE WHEN b.booking_status = 'checked_in' THEN 1 ELSE 0 END) as checked_in,
                    SUM(CASE WHEN b.booking_status = 'checked_out' THEN 1 ELSE 0 END) as checked_out,
                    SUM(CASE WHEN b.booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                    SUM(b.total_amount) as total_revenue,
                    AVG(b.total_nights) as avg_stay,
                    SUM(b.total_amount) / COUNT(*) as avg_booking_value
                  FROM bookings b
                  $where_clause";
$stmt_summary = $db->prepare($summary_query);
foreach($params as $key => $value) {
    $stmt_summary->bindValue($key, $value);
}
$stmt_summary->execute();
$summary = $stmt_summary->fetch(PDO::FETCH_ASSOC);

// Get room type breakdown
$room_type_query = "SELECT 
                      r.room_type,
                      COUNT(b.id) as booking_count,
                      SUM(b.total_amount) as revenue,
                      AVG(b.total_nights) as avg_stay
                    FROM bookings b
                    JOIN rooms r ON b.room_id = r.id
                    $where_clause
                    GROUP BY r.room_type";
$stmt_room = $db->prepare($room_type_query);
foreach($params as $key => $value) {
    $stmt_room->bindValue($key, $value);
}
$stmt_room->execute();
$room_breakdown = $stmt_room->fetchAll(PDO::FETCH_ASSOC);

// Get daily breakdown
$daily_query = "SELECT 
                  DATE(b.booking_date) as date,
                  COUNT(*) as bookings,
                  SUM(b.total_amount) as revenue
                FROM bookings b
                $where_clause
                GROUP BY DATE(b.booking_date)
                ORDER BY date DESC";
$stmt_daily = $db->prepare($daily_query);
foreach($params as $key => $value) {
    $stmt_daily->bindValue($key, $value);
}
$stmt_daily->execute();
$daily_breakdown = $stmt_daily->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Report - Hotel Management System</title>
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
        
        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            overflow-x: auto;
        }
        
        .btn-export {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            color: white;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-confirmed { background: #ffc107; color: #333; }
        .status-checked_in { background: #28a745; color: white; }
        .status-checked_out { background: #17a2b8; color: white; }
        .status-cancelled { background: #dc3545; color: white; }
        
        @media print {
            .sidebar, .filter-section, .btn-export, .no-print {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            .stat-card, .chart-container, .table-container {
                break-inside: avoid;
                page-break-inside: avoid;
            }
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
                    <h2><i class="fas fa-calendar-check"></i> Booking Report</h2>
                    <div class="no-print">
                        <button class="btn btn-export me-2" onclick="window.print()">
                            <i class="fas fa-print"></i> Print
                        </button>
                        <button class="btn btn-export" onclick="exportToExcel()">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </button>
                    </div>
                </div>
                
                <!-- Filter Section -->
                <div class="filter-section no-print">
                    <h5><i class="fas fa-filter"></i> Filter Reports</h5>
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-2">
                            <label>Date From</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                        </div>
                        <div class="col-md-2">
                            <label>Date To</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                        </div>
                        <div class="col-md-2">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="">All</option>
                                <option value="confirmed" <?php echo $status == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="checked_in" <?php echo $status == 'checked_in' ? 'selected' : ''; ?>>Checked In</option>
                                <option value="checked_out" <?php echo $status == 'checked_out' ? 'selected' : ''; ?>>Checked Out</option>
                                <option value="cancelled" <?php echo $status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label>Room Type</label>
                            <select name="room_type" class="form-control">
                                <option value="">All</option>
                                <option value="standard" <?php echo $room_type == 'standard' ? 'selected' : ''; ?>>Standard</option>
                                <option value="deluxe" <?php echo $room_type == 'deluxe' ? 'selected' : ''; ?>>Deluxe</option>
                                <option value="suite" <?php echo $room_type == 'suite' ? 'selected' : ''; ?>>Suite</option>
                                <option value="presidential" <?php echo $room_type == 'presidential' ? 'selected' : ''; ?>>Presidential</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label>Customer Name</label>
                            <input type="text" name="customer_name" class="form-control" placeholder="Search customer" value="<?php echo htmlspecialchars($customer_name); ?>">
                        </div>
                        <div class="col-md-2">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-primary form-control">
                                <i class="fas fa-search"></i> Generate
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Summary Statistics -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number"><?php echo $summary['total_bookings'] ?? 0; ?></div>
                                    <div>Total Bookings</div>
                                </div>
                                <i class="fas fa-calendar-check fa-3x text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number"><?php echo $summary['confirmed'] ?? 0; ?></div>
                                    <div>Confirmed</div>
                                </div>
                                <i class="fas fa-check-circle fa-3x text-warning"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number"><?php echo $summary['checked_in'] ?? 0; ?></div>
                                    <div>Checked In</div>
                                </div>
                                <i class="fas fa-sign-in-alt fa-3x text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number">NPR <?php echo number_format($summary['total_revenue'] ?? 0, 2); ?></div>
                                    <div>Total Revenue</div>
                                </div>
                                <i class="fas fa-dollar-sign fa-3x text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number"><?php echo round($summary['avg_stay'] ?? 0, 1); ?></div>
                                    <div>Average Stay (Nights)</div>
                                </div>
                                <i class="fas fa-bed fa-3x text-secondary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number">NPR <?php echo number_format($summary['avg_booking_value'] ?? 0, 2); ?></div>
                                    <div>Average Booking Value</div>
                                </div>
                                <i class="fas fa-chart-line fa-3x text-danger"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number"><?php echo $summary['cancelled'] ?? 0; ?></div>
                                    <div>Cancelled</div>
                                </div>
                                <i class="fas fa-times-circle fa-3x text-danger"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Charts -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h5><i class="fas fa-chart-pie"></i> Booking Status Distribution</h5>
                            <canvas id="statusChart" height="250"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h5><i class="fas fa-chart-bar"></i> Room Type Performance</h5>
                            <canvas id="roomTypeChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Daily Breakdown -->
                <div class="chart-container">
                    <h5><i class="fas fa-chart-line"></i> Daily Booking Trend</h5>
                    <canvas id="dailyChart" height="100"></canvas>
                </div>
                
                <!-- Detailed Bookings Table -->
                <div class="table-container">
                    <h5><i class="fas fa-table"></i> Detailed Booking List</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Booking #</th>
                                    <th>Customer</th>
                                    <th>Room</th>
                                    <th>Check In</th>
                                    <th>Check Out</th>
                                    <th>Nights</th>
                                    <th>Total Amount</th>
                                    <th>Status</th>
                                    <th>Created By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($bookings) > 0): ?>
                                    <?php foreach($bookings as $booking): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($booking['booking_number']); ?></strong></td>
                                        <td>
                                            <?php echo htmlspecialchars($booking['customer_name']); ?><br>
                                            <small class="text-muted"><?php echo $booking['phone']; ?></small>
                                        </td>
                                        <td>
                                            <?php echo $booking['room_number']; ?><br>
                                            <small><?php echo ucfirst($booking['room_type']); ?></small>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></td>
                                        <td><?php echo $booking['total_nights']; ?></td>
                                        <td>NPR <?php echo number_format($booking['total_amount'], 2); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $booking['booking_status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $booking['booking_status'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $booking['created_by_name'] ?? 'System'; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center">No bookings found for the selected criteria.</td>
                                    </tr>
                                <?php endif; ?>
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
        // Status Distribution Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'pie',
            data: {
                labels: ['Confirmed', 'Checked In', 'Checked Out', 'Cancelled'],
                datasets: [{
                    data: [
                        <?php echo $summary['confirmed'] ?? 0; ?>,
                        <?php echo $summary['checked_in'] ?? 0; ?>,
                        <?php echo $summary['checked_out'] ?? 0; ?>,
                        <?php echo $summary['cancelled'] ?? 0; ?>
                    ],
                    backgroundColor: ['#ffc107', '#28a745', '#17a2b8', '#dc3545'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const value = context.raw;
                                const total = <?php echo $summary['total_bookings'] ?? 0; ?>;
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return `${context.label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        
        // Room Type Performance Chart
        const roomTypeCtx = document.getElementById('roomTypeChart').getContext('2d');
        const roomTypes = <?php echo json_encode(array_column($room_breakdown, 'room_type')); ?>;
        const roomBookings = <?php echo json_encode(array_column($room_breakdown, 'booking_count')); ?>;
        
        new Chart(roomTypeCtx, {
            type: 'bar',
            data: {
                labels: roomTypes.map(type => type.charAt(0).toUpperCase() + type.slice(1)),
                datasets: [{
                    label: 'Number of Bookings',
                    data: roomBookings,
                    backgroundColor: '#c49a6c',
                    borderRadius: 10
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' }
                }
            }
        });
        
        // Daily Trend Chart
        const dailyCtx = document.getElementById('dailyChart').getContext('2d');
        const dailyDates = <?php echo json_encode(array_column(array_reverse($daily_breakdown), 'date')); ?>;
        const dailyCounts = <?php echo json_encode(array_column(array_reverse($daily_breakdown), 'bookings')); ?>;
        const dailyRevenue = <?php echo json_encode(array_column(array_reverse($daily_breakdown), 'revenue')); ?>;
        
        new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: dailyDates,
                datasets: [
                    {
                        label: 'Number of Bookings',
                        data: dailyCounts,
                        borderColor: '#c49a6c',
                        backgroundColor: 'rgba(196, 154, 108, 0.1)',
                        yAxisID: 'y',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Revenue (NPR)',
                        data: dailyRevenue,
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        yAxisID: 'y1',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) label += ': ';
                                if (context.dataset.label === 'Revenue (NPR)') {
                                    label += 'NPR ' + context.raw.toFixed(2);
                                } else {
                                    label += context.raw;
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    y: { title: { display: true, text: 'Number of Bookings' } },
                    y1: { position: 'right', title: { display: true, text: 'Revenue (NPR)' } }
                }
            }
        });
        
        function exportToExcel() {
            window.location.href = 'export_booking_excel.php?' + window.location.search.substring(1);
        }
    </script>
</body>
</html>