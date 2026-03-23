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
$report_type = $_GET['report_type'] ?? 'daily';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? date('m');

$revenue_data = [];
$summary = [];

if($report_type == 'daily') {
    // Daily revenue report
    $query = "SELECT 
                DATE(payment_date) as date,
                COUNT(*) as transactions,
                SUM(amount) as total_revenue,
                SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash_revenue,
                SUM(CASE WHEN payment_method = 'card' THEN amount ELSE 0 END) as card_revenue,
                SUM(CASE WHEN payment_method = 'online' THEN amount ELSE 0 END) as online_revenue,
                SUM(CASE WHEN payment_method = 'bank_transfer' THEN amount ELSE 0 END) as bank_revenue
              FROM payments 
              WHERE status = 'completed' 
                AND DATE(payment_date) BETWEEN :date_from AND :date_to
              GROUP BY DATE(payment_date)
              ORDER BY date DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':date_from', $date_from);
    $stmt->bindParam(':date_to', $date_to);
    $stmt->execute();
    $revenue_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get summary
    $summary_query = "SELECT 
                        COUNT(*) as total_transactions,
                        SUM(amount) as total_revenue,
                        AVG(amount) as avg_transaction,
                        SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash_revenue,
                        SUM(CASE WHEN payment_method = 'card' THEN amount ELSE 0 END) as card_revenue,
                        SUM(CASE WHEN payment_method = 'online' THEN amount ELSE 0 END) as online_revenue,
                        SUM(CASE WHEN payment_method = 'bank_transfer' THEN amount ELSE 0 END) as bank_revenue
                      FROM payments 
                      WHERE status = 'completed' 
                        AND DATE(payment_date) BETWEEN :date_from AND :date_to";
    $stmt_summary = $db->prepare($summary_query);
    $stmt_summary->bindParam(':date_from', $date_from);
    $stmt_summary->bindParam(':date_to', $date_to);
    $stmt_summary->execute();
    $summary = $stmt_summary->fetch(PDO::FETCH_ASSOC);
    
} elseif($report_type == 'monthly') {
    // Monthly revenue report
    $query = "SELECT 
                YEAR(payment_date) as year,
                MONTH(payment_date) as month,
                DATE_FORMAT(payment_date, '%Y-%m') as month_year,
                COUNT(*) as transactions,
                SUM(amount) as total_revenue,
                SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash_revenue,
                SUM(CASE WHEN payment_method = 'card' THEN amount ELSE 0 END) as card_revenue,
                SUM(CASE WHEN payment_method = 'online' THEN amount ELSE 0 END) as online_revenue,
                SUM(CASE WHEN payment_method = 'bank_transfer' THEN amount ELSE 0 END) as bank_revenue
              FROM payments 
              WHERE status = 'completed' 
                AND YEAR(payment_date) = :year
              GROUP BY YEAR(payment_date), MONTH(payment_date)
              ORDER BY year DESC, month DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':year', $year);
    $stmt->execute();
    $revenue_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get summary
    $summary_query = "SELECT 
                        COUNT(*) as total_transactions,
                        SUM(amount) as total_revenue,
                        AVG(amount) as avg_transaction,
                        SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash_revenue,
                        SUM(CASE WHEN payment_method = 'card' THEN amount ELSE 0 END) as card_revenue,
                        SUM(CASE WHEN payment_method = 'online' THEN amount ELSE 0 END) as online_revenue,
                        SUM(CASE WHEN payment_method = 'bank_transfer' THEN amount ELSE 0 END) as bank_revenue
                      FROM payments 
                      WHERE status = 'completed' 
                        AND YEAR(payment_date) = :year";
    $stmt_summary = $db->prepare($summary_query);
    $stmt_summary->bindParam(':year', $year);
    $stmt_summary->execute();
    $summary = $stmt_summary->fetch(PDO::FETCH_ASSOC);
    
} elseif($report_type == 'yearly') {
    // Yearly revenue report
    $query = "SELECT 
                YEAR(payment_date) as year,
                COUNT(*) as transactions,
                SUM(amount) as total_revenue,
                SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash_revenue,
                SUM(CASE WHEN payment_method = 'card' THEN amount ELSE 0 END) as card_revenue,
                SUM(CASE WHEN payment_method = 'online' THEN amount ELSE 0 END) as online_revenue,
                SUM(CASE WHEN payment_method = 'bank_transfer' THEN amount ELSE 0 END) as bank_revenue
              FROM payments 
              WHERE status = 'completed'
              GROUP BY YEAR(payment_date)
              ORDER BY year DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $revenue_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get summary
    $summary_query = "SELECT 
                        COUNT(*) as total_transactions,
                        SUM(amount) as total_revenue,
                        AVG(amount) as avg_transaction,
                        SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash_revenue,
                        SUM(CASE WHEN payment_method = 'card' THEN amount ELSE 0 END) as card_revenue,
                        SUM(CASE WHEN payment_method = 'online' THEN amount ELSE 0 END) as online_revenue,
                        SUM(CASE WHEN payment_method = 'bank_transfer' THEN amount ELSE 0 END) as bank_revenue
                      FROM payments 
                      WHERE status = 'completed'";
    $stmt_summary = $db->prepare($summary_query);
    $stmt_summary->execute();
    $summary = $stmt_summary->fetch(PDO::FETCH_ASSOC);
}

// Get available years for filter
$years_query = "SELECT DISTINCT YEAR(payment_date) as year FROM payments ORDER BY year DESC";
$stmt_years = $db->prepare($years_query);
$stmt_years->execute();
$available_years = $stmt_years->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revenue Report - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Same styles as booking_report.php */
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
            <!-- Sidebar (same as booking_report.php) -->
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
                    <h2><i class="fas fa-dollar-sign"></i> Revenue Report</h2>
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
                            <label>Report Type</label>
                            <select name="report_type" class="form-control" onchange="this.form.submit()">
                                <option value="daily" <?php echo $report_type == 'daily' ? 'selected' : ''; ?>>Daily</option>
                                <option value="monthly" <?php echo $report_type == 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                                <option value="yearly" <?php echo $report_type == 'yearly' ? 'selected' : ''; ?>>Yearly</option>
                            </select>
                        </div>
                        
                        <?php if($report_type == 'daily'): ?>
                        <div class="col-md-3">
                            <label>Date From</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                        </div>
                        <div class="col-md-3">
                            <label>Date To</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                        </div>
                        <?php elseif($report_type == 'monthly'): ?>
                        <div class="col-md-3">
                            <label>Year</label>
                            <select name="year" class="form-control">
                                <?php foreach($available_years as $y): ?>
                                <option value="<?php echo $y['year']; ?>" <?php echo $year == $y['year'] ? 'selected' : ''; ?>>
                                    <?php echo $y['year']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        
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
                                    <div class="stat-number">NPR <?php echo number_format($summary['total_revenue'] ?? 0, 2); ?></div>
                                    <div>Total Revenue</div>
                                </div>
                                <i class="fas fa-dollar-sign fa-3x text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number"><?php echo $summary['total_transactions'] ?? 0; ?></div>
                                    <div>Transactions</div>
                                </div>
                                <i class="fas fa-receipt fa-3x text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number">NPR <?php echo number_format($summary['avg_transaction'] ?? 0, 2); ?></div>
                                    <div>Average Transaction</div>
                                </div>
                                <i class="fas fa-chart-line fa-3x text-info"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="stat-number">NPR <?php echo number_format($summary['cash_revenue'] ?? 0, 2); ?></div>
                                    <div>Cash Revenue</div>
                                </div>
                                <i class="fas fa-money-bill-wave fa-3x text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Revenue Chart -->
                <div class="chart-container">
                    <h5><i class="fas fa-chart-line"></i> Revenue Trend</h5>
                    <canvas id="revenueChart" height="100"></canvas>
                </div>
                
                <!-- Payment Methods Chart -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h5><i class="fas fa-chart-pie"></i> Payment Methods Distribution</h5>
                            <canvas id="paymentChart" height="250"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h5><i class="fas fa-chart-bar"></i> Revenue by Period</h5>
                            <canvas id="periodChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Revenue Table -->
                <div class="table-container">
                    <h5><i class="fas fa-table"></i> Revenue Details</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Period</th>
                                    <th>Transactions</th>
                                    <th>Cash</th>
                                    <th>Card</th>
                                    <th>Online</th>
                                    <th>Bank Transfer</th>
                                    <th>Total Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($revenue_data) > 0): ?>
                                    <?php foreach($revenue_data as $data): ?>
                                    <tr>
                                        <td>
                                            <strong>
                                                <?php 
                                                if($report_type == 'daily') {
                                                    echo date('M d, Y', strtotime($data['date']));
                                                } elseif($report_type == 'monthly') {
                                                    echo date('F Y', mktime(0, 0, 0, $data['month'], 1, $data['year']));
                                                } else {
                                                    echo $data['year'];
                                                }
                                                ?>
                                            </strong>
                                        </td>
                                        <td><?php echo $data['transactions']; ?></td>
                                        <td>NPR <?php echo number_format($data['cash_revenue'], 2); ?></td>
                                        <td>NPR <?php echo number_format($data['card_revenue'], 2); ?></td>
                                        <td>NPR <?php echo number_format($data['online_revenue'], 2); ?></td>
                                        <td>NPR <?php echo number_format($data['bank_revenue'], 2); ?></td>
                                        <td class="fw-bold">NPR <?php echo number_format($data['total_revenue'], 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center">No revenue data found for the selected criteria.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                            <tfoot class="table-secondary">
                                <tr class="fw-bold">
                                    <td>TOTAL</td>
                                    <td><?php echo array_sum(array_column($revenue_data, 'transactions')); ?></td>
                                    <td>NPR <?php echo number_format(array_sum(array_column($revenue_data, 'cash_revenue')), 2); ?></td>
                                    <td>NPR <?php echo number_format(array_sum(array_column($revenue_data, 'card_revenue')), 2); ?></td>
                                    <td>NPR <?php echo number_format(array_sum(array_column($revenue_data, 'online_revenue')), 2); ?></td>
                                    <td>NPR <?php echo number_format(array_sum(array_column($revenue_data, 'bank_revenue')), 2); ?></td>
                                    <td>NPR <?php echo number_format(array_sum(array_column($revenue_data, 'total_revenue')), 2); ?></td>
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
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const periods = <?php 
            if($report_type == 'daily') {
                echo json_encode(array_column(array_reverse($revenue_data), 'date'));
            } elseif($report_type == 'monthly') {
                echo json_encode(array_column(array_reverse($revenue_data), 'month_year'));
            } else {
                echo json_encode(array_column(array_reverse($revenue_data), 'year'));
            }
        ?>;
        const revenues = <?php echo json_encode(array_column(array_reverse($revenue_data), 'total_revenue')); ?>;
        
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: periods,
                datasets: [{
                    label: 'Revenue (NPR)',
                    data: revenues,
                    borderColor: '#c49a6c',
                    backgroundColor: 'rgba(196, 154, 108, 0.1)',
                    tension: 0.4,
                    fill: true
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
        
        // Payment Methods Chart
        const paymentCtx = document.getElementById('paymentChart').getContext('2d');
        new Chart(paymentCtx, {
            type: 'pie',
            data: {
                labels: ['Cash', 'Card', 'Online', 'Bank Transfer'],
                datasets: [{
                    data: [
                        <?php echo $summary['cash_revenue'] ?? 0; ?>,
                        <?php echo $summary['card_revenue'] ?? 0; ?>,
                        <?php echo $summary['online_revenue'] ?? 0; ?>,
                        <?php echo $summary['bank_revenue'] ?? 0; ?>
                    ],
                    backgroundColor: ['#28a745', '#17a2b8', '#ffc107', '#6c757d'],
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
                                const total = <?php echo $summary['total_revenue'] ?? 0; ?>;
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return `NPR ${value.toFixed(2)} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        
        // Period Chart
        const periodCtx = document.getElementById('periodChart').getContext('2d');
        new Chart(periodCtx, {
            type: 'bar',
            data: {
                labels: periods,
                datasets: [{
                    label: 'Revenue (NPR)',
                    data: revenues,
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
        
        function exportToExcel() {
            window.location.href = 'export_revenue_excel.php?' + window.location.search.substring(1);
        }
    </script>
</body>
</html>