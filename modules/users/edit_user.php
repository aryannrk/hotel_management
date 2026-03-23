<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}

include_once '../../config/database.php';
include_once '../../includes/functions.php';

$database = new Database();
$db = $database->getConnection();

if($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['id'])) {
    $user_id = $_GET['id'];
    
    $query = "SELECT * FROM users WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$user) {
        echo "<div class='alert alert-danger'>User not found!</div>";
        exit();
    }
    ?>
    <form action="edit_user.php" method="POST">
        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
        <div class="modal-body">
            <div class="form-group mb-3">
                <label>Username *</label>
                <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" required>
            </div>
            <div class="form-group mb-3">
                <label>Full Name *</label>
                <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
            </div>
            <div class="form-group mb-3">
                <label>Email</label>
                <input type="email" name="email" class="form-control" value="<?php echo $user['email']; ?>">
            </div>
            <div class="form-group mb-3">
                <label>New Password (leave blank to keep current)</label>
                <input type="password" name="password" class="form-control">
            </div>
            <div class="form-group mb-3">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control">
            </div>
            <div class="form-group mb-3">
                <label>Role *</label>
                <select name="role" class="form-control" required>
                    <option value="receptionist" <?php echo $user['role'] == 'receptionist' ? 'selected' : ''; ?>>Receptionist</option>
                    <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Administrator</option>
                </select>
            </div>
            <div class="form-group mb-3">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="active" <?php echo $user['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $user['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Update User</button>
        </div>
    </form>
    <?php
} elseif($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_POST['user_id'];
    $username = trim($_POST['username']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $status = $_POST['status'];
    
    $errors = [];
    
    if(empty($username)) $errors[] = "Username is required";
    if(empty($full_name)) $errors[] = "Full name is required";
    
    // Check if username already exists (excluding current user)
    $query = "SELECT id FROM users WHERE username = :username AND id != :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        $errors[] = "Username already exists";
    }
    
    // Check if email already exists
    if(!empty($email)) {
        $query = "SELECT id FROM users WHERE email = :email AND id != :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $errors[] = "Email already exists";
        }
    }
    
    // Validate password if provided
    if(!empty($password)) {
        if(strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters";
        }
        if($password !== $confirm_password) {
            $errors[] = "Passwords do not match";
        }
    }
    
    if(count($errors) > 0) {
        $_SESSION['error'] = implode("<br>", $errors);
        header("Location: index.php");
        exit();
    }
    
    // Update user
    if(!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $query = "UPDATE users SET username = :username, full_name = :full_name, email = :email, 
                  password = :password, role = :role, status = :status WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':password', $hashed_password);
    } else {
        $query = "UPDATE users SET username = :username, full_name = :full_name, email = :email, 
                  role = :role, status = :status WHERE id = :id";
        $stmt = $db->prepare($query);
    }
    
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':full_name', $full_name);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':role', $role);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':id', $user_id);
    
    if($stmt->execute()) {
        logActivity($db, $_SESSION['user_id'], 'Edit User', "Edited user: $username");
        $_SESSION['success'] = "User updated successfully!";
    } else {
        $_SESSION['error'] = "Error updating user!";
    }
    
    header("Location: index.php");
    exit();
}
?>