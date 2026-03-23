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
$room_type = $_GET['room_type'] ?? '';

// Build query conditions
$conditions = [];
$params = [':date_from' => $date_from, ':date_to' => $date_to];

if(!empty($room_type)) {
    $conditions[] = "r.room_type = :room_type";
    $params[':room_type'] = $room_type;
}

$where_clause = !empty($conditions) ? "AND " . implode(" AND ", $conditions) : "";

// Get occupancy data
$query = "SELECT 
            r.id,
            r.room_number,
            r.room_type,
            r.capacity,
            r.price_per_night,
            COUNT(DISTINCT b.id) as total_bookings,
            SUM(CASE WHEN b.booking_status = 'checked_in' THEN 1 ELSE 0 END) as current_occupied,
            SUM(CASE WHEN b.booking_status IN ('checked_in', 'confirmed') 
                 AND b.check_in_date <= :date_to AND b.check_out_date >= :date_from THEN 1 ELSE 0 END) as booked_days,
            SUM(CASE WHEN b.booking_status = 'checked_out' THEN 1 ELSE 0 END) as total_checkouts,
            SUM(b.total_amount) as total_revenue
          FROM rooms r
          LEFT JOIN bookings b ON r.id = b.room_id 
            AND b.booking_status IN ('confirmed', 'checked_in', 'checked_out')
            AND b.check_in_date <= :date_to 
            AND b.check_out_date >= :date_from
          WHERE 1=1 $where_clause
          GROUP BY r.id
          ORDER BY r.room_number";

$stmt = $db->prepare($query);
foreach($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$occupancy_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total days in period
$start = new DateTime($date_from);
$end = new DateTime($date_to);
$total_days = $end->diff($start)->days + 1;

// Calculate overall statistics
$total_rooms = count($occupancy_data);
$occupied_rooms = count(array_filter($occupancy_data, function($room) { return $room['current_occupied'] > 0; }));
$total_revenue = array_sum(array_column($occupancy_data, 'total_revenue'));
$total_bookings = array_sum(array_column($occupancy_data, 'total_bookings'));

// Calculate occupancy rate
$total_room_days = $total_rooms * $total_days;
$occupied_room_days = array_sum(array_column($occupancy_data, 'booked_days'));
$occupancy_rate = $total_room_days > 0 ? ($occupied_room_days / $total_room_days) * 100 : 0;

// Get room type breakdown
$room_type_query = "SELECT 
                      r.room_type,
                      COUNT(r.id) as total_rooms,
                      SUM(CASE WHEN b.booking_status = 'checked_in' THEN 1 ELSE 0 END) as occupied,
                      SUM(CASE WHEN b.booking_status IN ('confirmed', 'checked_in') 
                           AND b.check_in_date <= :date_to AND b.check_out_date >= :date_from THEN 1 ELSE 0 END) as booked_days
                    FROM rooms r
                    LEFT JOIN bookings b ON r.id = b.room_id 
                      AND b.check_in_date <= :date_to 
                      AND b.check_out_date >= :date_from
                    GROUP BY r.room_type";
$stmt_room = $db->prepare($room_type_query);
$stmt_room->bindParam(':date_from', $date_from);
$stmt_room->bindParam(':date_to', $date_to);
$stmt_room->execute();
$room_type_breakdown = $stmt_room->fetchAll(PDO::FETCH_ASSOC);

// Get daily occupancy
$daily_query = "SELECT 
                  date_list.date,
                  COUNT(DISTINCT CASE WHEN b.booking_status IN ('confirmed', 'checked_in') 
                       AND b.check_in_date <= date_list.date 
                       AND b.check_out_date >= date_list.date THEN r.id END) as occupied_rooms,
                  COUNT(DISTINCT r.id) as total_rooms
                FROM (
                    SELECT DATE_ADD(:date_from, INTERVAL seq DAY) as date
                    FROM (
                        SELECT @row := @row + 1 as seq
                        FROM (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t1,
                             (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t2,
                             (SELECT @row := -1) r
                        LIMIT 365
                    ) numbers
                    WHERE DATE_ADD(:date_from, INTERVAL seq DAY) <= :date_to
                ) date_list
                CROSS JOIN rooms r
                LEFT JOIN bookings b ON r.id = b.room_id 
                  AND b.booking_status IN ('confirmed', 'checked_in')
                  AND b.check_in_date <= date_list.date 
                  AND b.check_out_date >= date_list.date
                GROUP BY date_list.date
                ORDER BY date_list.date";

$stmt_daily = $db->prepare($daily_query);
$stmt_daily->bindParam(':date_from', $date_from);
$stmt_daily->bindParam(':date_to', $date_to);
$stmt_daily->execute();
$daily_occupancy = $stmt_daily->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Occupancy Report - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Same styles as previous reports */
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
        
        .occupancy-bar {
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            height: 8px;
        }
        
        .occupancy-fill {
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
            height: 100%;
            border-radius: 10px;
            transition: width 0.5s;
        }
        
        @media print {
            .sidebar, .filter-section, .btn-export, .no-print {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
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
            <!-- Sidebar (same as previous) -->
            <div class="col-md-2 p-0 sidebar">
                <div class="p-4">
                    <h4 class="text-center"><i class="fas fa-hotel"></i> HMS Delta</h4>
                    <hr class="bg-light">
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link" href="../../dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    <a class="nav-link" href="../rooms/index.php"><i class="fas fa-bed"></i> Rooms</a>
                    <a class="nav-link" href="../bookings/index.php"><i class="fas fa-calendar-check"></i> Bookings</a>
                    <a class="nav-link" href="../customers/index.php"><i class="fas fa-users"></i> Customers</a>
                    <a class="nav-link" href="../payments/index.php"><i class="fas fa-credit-card"></i> Payments</a>
                    <a class="nav-link active" href="index.php"><i class="fas fa-chart-line"></i> Reports</a>
                    <?php if($_SESSION['role'] == 'admin'): ?>
                    <a class="nav-link" href="../users/index.php"><i class="fas fa-user-cog"></i> Users</a>
                    <?php endif; ?>
                    <a class="nav-link" href="../../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 ms-auto main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-building"></i> Occupancy Report</h2>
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
                        <div class="col-md-3">
                            <label>Date From</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                        </div>
                        <div class="col-md-3">
                            <label>Date To</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                        </div>
                        <div class="col-md-3">
                            <label>Room Type</label>
                            <select name="room_type" class="form-control">
                                <option value="">All</option>
                                <option value="standard" <?php echo $room_type == 'standard' ? 'selected' : ''; ?>>Standard</option>
                                <option value="deluxe" <?php echo $room_type == 'deluxe' ? 'selected' : ''; ?>>Deluxe</option>
                                <option value="suite" <?php echo $room_type == 'suite' ? 'selected' : ''; ?>>Suite</option>
                                <option value="presidential" <?php echo $room_type == 'presidential' ? 'selected' : ''; ?>>Presidential</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-primary form-control">
                                <i class="fas fa-chart-line"></i> Generate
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
                                    <div class="stat-number"><?php echo $total_rooms; ?></div>
                                    <div>Total Rooms</div>
                                </div>
                                <i class="fas fa-bed fa-3x text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number"><?php echo $occupied_rooms; ?></div>
                                    <div>Currently Occupied</div>
                                </div>
                                <i class="fas fa-user-check fa-3x text-success"></i>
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
                                <i class="fas fa-chart-line fa-3x text-info"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number"><?php echo $total_bookings; ?></div>
                                    <div>Total Bookings</div>
                                </div>
                                <i class="fas fa-calendar-check fa-3x text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Occupancy Gauge -->
                <div class="chart-container">
                    <h5><i class="fas fa-chart-simple"></i> Overall Occupancy Rate</h5>
                    <div class="occupancy-bar mb-3">
                        <div class="occupancy-fill" style="width: <?php echo $occupancy_rate; ?>%"></div>
                    </div>
                    <div class="text-center">
                        <h3><?php echo round($occupancy_rate, 1); ?>%</h3>
                        <p class="text-muted">of rooms occupied during the selected period</p>
                    </div>
                </div>
                
                <!-- Daily Occupancy Chart -->
                <div class="chart-container">
                    <h5><i class="fas fa-chart-line"></i> Daily Occupancy Trend</h5>
                    <canvas id="occupancyChart" height="100"></canvas>
                </div>
                
                <!-- Room Type Breakdown -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h5><i class="fas fa-chart-pie"></i> Room Type Distribution</h5>
                            <canvas id="roomTypeChart" height="250"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h5><i class="fas fa-chart-bar"></i> Occupancy by Room Type</h5>
                            <canvas id="occupancyByTypeChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Room Details Table -->
                <div class="table-container">
                    <h5><i class="fas fa-table"></i> Room Occupancy Details</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Room #</th>
                                    <th>Type</th>
                                    <th>Capacity</th>
                                    <th>Price/Night</th>
                                    <th>Total Bookings</th>
                                    <th>Booked Days</th>
                                    <th>Occupancy Rate</th>
                                    <th>Current Status</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($occupancy_data as $room): 
                                    $room_occupancy_rate = $total_days > 0 ? ($room['booked_days'] / $total_days) * 100 : 0;
                                ?>
                                <tr>
                                    <td><strong><?php echo $room['room_number']; ?></strong></td>
                                    <td><?php echo ucfirst($room['room_type']); ?></td>
                                    <td><?php echo $room['capacity']; ?></td>
                                    <td>NPR <?php echo number_format($room['price_per_night'], 2); ?></td>
                                    <td><?php echo $room['total_bookings']; ?></td>
                                    <td><?php echo $room['booked_days']; ?> / <?php echo $total_days; ?> days</td>
                                    <td>
                                        <div class="occupancy-bar" style="width: 100px;">
                                            <div class="occupancy-fill" style="width: <?php echo $room_occupancy_rate; ?>%"></div>
                                        </div>
                                        <small><?php echo round($room_occupancy_rate, 1); ?>%</small>
                                    </td>
                                    <td>
                                        <?php if($room['current_occupied'] > 0): ?>
                                            <span class="badge bg-danger">Occupied</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Available</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>NPR <?php echo number_format($room['total_revenue'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-secondary">
                                <tr class="fw-bold">
                                    <td colspan="4">TOTAL / AVERAGE</td>
                                    <td><?php echo $total_bookings; ?></td>
                                    <td><?php echo $occupied_room_days; ?> / <?php echo $total_room_days; ?> days</td>
                                    <td><?php echo round($occupancy_rate, 1); ?>%</td>
                                    <td></td>
                                    <td>NPR <?php echo number_format($total_revenue, 2); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Daily Occupancy Chart
        const occupancyCtx = document.getElementById('occupancyChart').getContext('2d');
        const dates = <?php echo json_encode(array_column($daily_occupancy, 'date')); ?>;
        const occupiedCounts = <?php echo json_encode(array_column($daily_occupancy, 'occupied_rooms')); ?>;
        const totalRooms = <?php echo $total_rooms; ?>;
        
        new Chart(occupancyCtx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'Occupied Rooms',
                        data: occupiedCounts,
                        borderColor: '#c49a6c',
                        backgroundColor: 'rgba(196, 154, 108, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Total Rooms',
                        data: Array(dates.length).fill(totalRooms),
                        borderColor: '#6c757d',
                        borderDash: [5, 5],
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.raw;
                            }
                        }
                    }
                }
            }
        });
        
        // Room Type Distribution Chart
        const roomTypeCtx = document.getElementById('roomTypeChart').getContext('2d');
        const roomTypes = <?php echo json_encode(array_column($room_type_breakdown, 'room_type')); ?>;
        const roomCounts = <?php echo json_encode(array_column($room_type_breakdown, 'total_rooms')); ?>;
        
        new Chart(roomTypeCtx, {
            type: 'pie',
            data: {
                labels: roomTypes.map(type => type.charAt(0).toUpperCase() + type.slice(1)),
                datasets: [{
                    data: roomCounts,
                    backgroundColor: ['#c49a6c', '#e67e22', '#f39c12', '#d35400'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
        
        // Occupancy by Room Type Chart
        const occupancyByTypeCtx = document.getElementById('occupancyByTypeChart').getContext('2d');
        const typeOccupancyRates = <?php 
            $rates = [];
            foreach($room_type_breakdown as $type) {
                $type_total_days = $type['total_rooms'] * $total_days;
                $type_occupied_days = $type['booked_days'];
                $rates[] = $type_total_days > 0 ? ($type_occupied_days / $type_total_days) * 100 : 0;
            }
            echo json_encode($rates);
        ?>;
        
        new Chart(occupancyByTypeCtx, {
            type: 'bar',
            data: {
                labels: roomTypes.map(type => type.charAt(0).toUpperCase() + type.slice(1)),
                datasets: [{
                    label: 'Occupancy Rate (%)',
                    data: typeOccupancyRates,
                    backgroundColor: '#c49a6c',
                    borderRadius: 10
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: { display: true, text: 'Occupancy Rate (%)' }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.raw.toFixed(1) + '%';
                            }
                        }
                    }
                }
            }
        });
        
        function exportToExcel() {
            window.location.href = 'export_occupancy_excel.php?' + window.location.search.substring(1);
        }
    </script>
</body>
</html>