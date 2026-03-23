<?php
session_start();
if(!isset($_SESSION['user_id'])) {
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

$customer_id = $_GET['id'];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $query = "UPDATE customers SET full_name=:full_name, email=:email, phone=:phone, 
              address=:address, id_proof_type=:id_proof_type, id_proof_number=:id_proof_number 
              WHERE id=:id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':full_name', $_POST['full_name']);
    $stmt->bindParam(':email', $_POST['email']);
    $stmt->bindParam(':phone', $_POST['phone']);
    $stmt->bindParam(':address', $_POST['address']);
    $stmt->bindParam(':id_proof_type', $_POST['id_proof_type']);
    $stmt->bindParam(':id_proof_number', $_POST['id_proof_number']);
    $stmt->bindParam(':id', $customer_id);
    
    if($stmt->execute()) {
        $_SESSION['success'] = "Customer updated successfully!";
        header("Location: index.php");
        exit();
    }
}

// Get customer details
$query = "SELECT * FROM customers WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $customer_id);
$stmt->execute();
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$customer) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer - Hotel Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4>Edit Customer</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label>Full Name</label>
                                <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($customer['full_name']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" value="<?php echo $customer['email']; ?>">
                            </div>
                            <div class="mb-3">
                                <label>Phone</label>
                                <input type="text" name="phone" class="form-control" value="<?php echo $customer['phone']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label>Address</label>
                                <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($customer['address']); ?></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>ID Proof Type</label>
                                    <select name="id_proof_type" class="form-control">
                                        <option value="">Select</option>
                                        <option value="Citizenship" <?php echo $customer['id_proof_type'] == 'Citizenship' ? 'selected' : ''; ?>>Citizenship</option>
                                        <option value="Passport" <?php echo $customer['id_proof_type'] == 'Passport' ? 'selected' : ''; ?>>Passport</option>
                                        <option value="Driver License" <?php echo $customer['id_proof_type'] == 'Driver License' ? 'selected' : ''; ?>>Driver License</option>
                                        <option value="Voter ID" <?php echo $customer['id_proof_type'] == 'Voter ID' ? 'selected' : ''; ?>>Voter ID</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>ID Proof Number</label>
                                    <input type="text" name="id_proof_number" class="form-control" value="<?php echo $customer['id_proof_number']; ?>">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Update Customer</button>
                            <a href="index.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>