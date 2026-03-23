<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

include_once '../../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle room actions
if(isset($_POST['action'])) {
    if($_POST['action'] == 'add') {
        $query = "INSERT INTO rooms (room_number, room_type, floor, capacity, price_per_night, description, amenities) 
                  VALUES (:room_number, :room_type, :floor, :capacity, :price_per_night, :description, :amenities)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':room_number', $_POST['room_number']);
        $stmt->bindParam(':room_type', $_POST['room_type']);
        $stmt->bindParam(':floor', $_POST['floor']);
        $stmt->bindParam(':capacity', $_POST['capacity']);
        $stmt->bindParam(':price_per_night', $_POST['price_per_night']);
        $stmt->bindParam(':description', $_POST['description']);
        $stmt->bindParam(':amenities', $_POST['amenities']);
        
        if($stmt->execute()) {
            $_SESSION['success'] = "Room added successfully!";
        } else {
            $_SESSION['error'] = "Error adding room!";
        }
    } elseif($_POST['action'] == 'update_status') {
        $query = "UPDATE rooms SET status = :status WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':status', $_POST['status']);
        $stmt->bindParam(':id', $_POST['room_id']);
        $stmt->execute();
        $_SESSION['success'] = "Room status updated!";
    }
    header("Location: index.php");
    exit();
}

// Delete room
if(isset($_GET['delete'])) {
    $query = "DELETE FROM rooms WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $_GET['delete']);
    if($stmt->execute()) {
        $_SESSION['success'] = "Room deleted successfully!";
    }
    header("Location: index.php");
    exit();
}

// Get all rooms
$query = "SELECT * FROM rooms ORDER BY room_number";
$stmt = $db->prepare($query);
$stmt->execute();
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rooms Management - Hotel Management System</title>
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
        }
        
        .sidebar {
            background: linear-gradient(135deg, var(--secondary-color), #1a1a2e);
            min-height: 100vh;
            color: white;
            position: fixed;
            width: 260px;
            left: 0;
            top: 0;
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-user {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .user-avatar i {
            font-size: 60px;
            color: var(--primary-color);
        }
        
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .sidebar-nav .nav-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar-nav .nav-item:hover,
        .sidebar-nav .nav-item.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        .sidebar-nav .nav-item i {
            width: 25px;
            margin-right: 10px;
        }
        
        .main-content {
            margin-left: 260px;
            padding: 20px;
        }
        
        .top-navbar {
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .room-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
            margin-bottom: 20px;
        }
        
        .room-card:hover {
            transform: translateY(-5px);
        }
        
        .room-image {
            height: 180px;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            position: relative;
        }
        
        .room-status {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-available { background: #28a745; color: white; }
        .status-occupied { background: #dc3545; color: white; }
        .status-maintenance { background: #ffc107; color: #333; }
        .status-reserved { background: #17a2b8; color: white; }
        
        .room-info {
            padding: 15px;
        }
        
        .room-price {
            font-size: 20px;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            color: white;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-hotel"></i> HMS Delta</h3>
        </div>
        <div class="sidebar-user">
            <div class="user-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="user-info">
                <h6><?php echo htmlspecialchars($_SESSION['full_name']); ?></h6>
                <small><?php echo ucfirst($_SESSION['role']); ?></small>
            </div>
        </div>
        <nav class="sidebar-nav">
            <a href="../../dashboard.php" class="nav-item">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="index.php" class="nav-item active">
                <i class="fas fa-bed"></i> Rooms
            </a>
            <a href="../bookings/index.php" class="nav-item">
                <i class="fas fa-calendar-check"></i> Bookings
            </a>
            <a href="../customers/index.php" class="nav-item">
                <i class="fas fa-users"></i> Customers
            </a>
            <a href="../payments/index.php" class="nav-item">
                <i class="fas fa-credit-card"></i> Payments
            </a>
            <a href="../reports/index.php" class="nav-item">
                <i class="fas fa-chart-line"></i> Reports
            </a>
            <?php if($_SESSION['role'] == 'admin'): ?>
            <a href="../users/index.php" class="nav-item">
                <i class="fas fa-user-cog"></i> Users
            </a>
            <?php endif; ?>
            <div class="nav-divider" style="height:1px; background:rgba(255,255,255,0.1); margin:15px 20px;"></div>
            <a href="../../logout.php" class="nav-item">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="top-navbar">
            <h4 class="mb-0">Rooms Management</h4>
            <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addRoomModal">
                <i class="fas fa-plus"></i> Add New Room
            </button>
        </div>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <?php foreach($rooms as $room): ?>
            <div class="col-md-4">
                <div class="room-card">
                    <div class="room-image">
                        <span class="room-status status-<?php echo $room['status']; ?>">
                            <?php echo ucfirst($room['status']); ?>
                        </span>
                    </div>
                    <div class="room-info">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h4 class="mb-0">Room <?php echo htmlspecialchars($room['room_number']); ?></h4>
                            <span class="badge bg-secondary"><?php echo ucfirst($room['room_type']); ?></span>
                        </div>
                        <p class="text-muted mb-2">
                            <i class="fas fa-users"></i> Capacity: <?php echo $room['capacity']; ?> persons<br>
                            <i class="fas fa-layer-group"></i> Floor: <?php echo $room['floor']; ?>
                        </p>
                        <div class="room-price mb-2">
                            NPR <?php echo number_format($room['price_per_night'], 2); ?><small class="text-muted">/night</small>
                        </div>
                        <p class="small text-muted"><?php echo htmlspecialchars($room['description']); ?></p>
                        <div class="mt-2">
                            <button class="btn btn-sm btn-warning" onclick="updateStatus(<?php echo $room['id']; ?>, '<?php echo $room['status']; ?>')">
                                <i class="fas fa-edit"></i> Update Status
                            </button>
                            <?php if($_SESSION['role'] == 'admin'): ?>
                            <a href="?delete=<?php echo $room['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this room?')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Add Room Modal -->
    <div class="modal fade" id="addRoomModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Room</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label>Room Number</label>
                            <input type="text" name="room_number" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Room Type</label>
                            <select name="room_type" class="form-control" required>
                                <option value="standard">Standard</option>
                                <option value="deluxe">Deluxe</option>
                                <option value="suite">Suite</option>
                                <option value="presidential">Presidential</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Floor</label>
                            <input type="number" name="floor" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Capacity</label>
                            <input type="number" name="capacity" class="form-control" value="2" required>
                        </div>
                        <div class="mb-3">
                            <label>Price per Night (NPR)</label>
                            <input type="number" name="price_per_night" class="form-control" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label>Amenities</label>
                            <textarea name="amenities" class="form-control" rows="2" placeholder="WiFi, TV, AC, etc."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Room</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Room Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="room_id" id="update_room_id">
                        <div class="mb-3">
                            <label>Status</label>
                            <select name="status" class="form-control" required>
                                <option value="available">Available</option>
                                <option value="occupied">Occupied</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="reserved">Reserved</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateStatus(roomId, currentStatus) {
            document.getElementById('update_room_id').value = roomId;
            var modal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
            modal.show();
        }
    </script>
</body>
</html>