<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}

include_once '../../config/database.php';

$database = new Database();
$db = $database->getConnection();

if(!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$room_id = $_GET['id'];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $query = "UPDATE rooms SET room_number=:room_number, room_type=:room_type, floor=:floor, 
              capacity=:capacity, price_per_night=:price_per_night, description=:description, 
              amenities=:amenities WHERE id=:id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':room_number', $_POST['room_number']);
    $stmt->bindParam(':room_type', $_POST['room_type']);
    $stmt->bindParam(':floor', $_POST['floor']);
    $stmt->bindParam(':capacity', $_POST['capacity']);
    $stmt->bindParam(':price_per_night', $_POST['price_per_night']);
    $stmt->bindParam(':description', $_POST['description']);
    $stmt->bindParam(':amenities', $_POST['amenities']);
    $stmt->bindParam(':id', $room_id);
    
    if($stmt->execute()) {
        $_SESSION['success'] = "Room updated successfully!";
        header("Location: index.php");
        exit();
    }
}

// Get room details
$query = "SELECT * FROM rooms WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $room_id);
$stmt->execute();
$room = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$room) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Room - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4>Edit Room</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label>Room Number</label>
                                <input type="text" name="room_number" class="form-control" value="<?php echo htmlspecialchars($room['room_number']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label>Room Type</label>
                                <select name="room_type" class="form-control" required>
                                    <option value="standard" <?php echo $room['room_type'] == 'standard' ? 'selected' : ''; ?>>Standard</option>
                                    <option value="deluxe" <?php echo $room['room_type'] == 'deluxe' ? 'selected' : ''; ?>>Deluxe</option>
                                    <option value="suite" <?php echo $room['room_type'] == 'suite' ? 'selected' : ''; ?>>Suite</option>
                                    <option value="presidential" <?php echo $room['room_type'] == 'presidential' ? 'selected' : ''; ?>>Presidential</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label>Floor</label>
                                <input type="number" name="floor" class="form-control" value="<?php echo $room['floor']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label>Capacity</label>
                                <input type="number" name="capacity" class="form-control" value="<?php echo $room['capacity']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label>Price per Night (NPR)</label>
                                <input type="number" name="price_per_night" class="form-control" step="0.01" value="<?php echo $room['price_per_night']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label>Description</label>
                                <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($room['description']); ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label>Amenities</label>
                                <textarea name="amenities" class="form-control" rows="2"><?php echo htmlspecialchars($room['amenities']); ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Update Room</button>
                            <a href="index.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>