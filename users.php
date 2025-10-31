<?php
// Database connection
$conn = new mysqli("localhost", "username", "password", "database_name");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create users table if not exists
$table_check = "CREATE TABLE IF NOT EXISTS users (
    UserID INT(11) AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(255) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    UserTypeID INT(11) NOT NULL,
    IDNumber VARCHAR(20),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($conn->query($table_check) === FALSE) {
    die("Error creating table: " . $conn->error);
}

// Create user_types table if not exists
$user_types_table = "CREATE TABLE IF NOT EXISTS user_types (
    UserTypeID INT(11) AUTO_INCREMENT PRIMARY KEY,
    UserTypeName VARCHAR(255) NOT NULL,
    Description TEXT,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($user_types_table) === FALSE) {
    die("Error creating user_types table: " . $conn->error);
}

// Insert default user types if not exists
$default_types = "INSERT IGNORE INTO user_types (UserTypeID, UserTypeName, Description) VALUES
    (1, 'Administrator', 'Full system access'),
    (2, 'Manager', 'Management level access'),
    (3, 'Agent', 'Standard user access')";

$conn->query($default_types);

// CRUD Operations for Users

// CREATE & UPDATE User
if (isset($_POST['save_user'])) {
    $user_id = $_POST['user_id'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $user_type_id = $_POST['user_type_id'];
    $id_number = $_POST['id_number'];

    // Validate required fields
    if (empty($username) || empty($user_type_id)) {
        header("Location: index.php?tab=users&error=Username and User Type are required");
        exit();
    }

    // Sanitize input data
    $username = mysqli_real_escape_string($conn, $username);
    $user_type_id = mysqli_real_escape_string($conn, $user_type_id);
    $id_number = mysqli_real_escape_string($conn, $id_number);

    if ($user_id) {
        // UPDATE operation
        if (!empty($password)) {
            // Update with new password
            $password_hash = md5($password);
            $sql = "UPDATE users SET 
                    Username = '$username',
                    Password = '$password_hash',
                    UserTypeID = '$user_type_id',
                    IDNumber = '$id_number'
                    WHERE UserID = $user_id";
        } else {
            // Update without changing password
            $sql = "UPDATE users SET 
                    Username = '$username',
                    UserTypeID = '$user_type_id',
                    IDNumber = '$id_number'
                    WHERE UserID = $user_id";
        }
    } else {
        // CREATE operation
        if (empty($password)) {
            header("Location: index.php?tab=users&error=Password is required for new users");
            exit();
        }
        $password_hash = md5($password);
        $sql = "INSERT INTO users (Username, Password, UserTypeID, IDNumber) 
                VALUES ('$username', '$password_hash', '$user_type_id', '$id_number')";
    }

    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?tab=users&message=User saved successfully");
        exit();
    } else {
        if ($conn->errno == 1062) {
            header("Location: index.php?tab=users&error=Username already exists");
            exit();
        } else {
            echo "Error: " . $sql . "<br>" . $conn->error;
        }
    }
}

// READ User for editing
if (isset($_GET['edit_user'])) {
    $user_id = $_GET['edit_user'];
    $sql = "SELECT u.*, ut.UserTypeName 
            FROM users u 
            LEFT JOIN user_types ut ON u.UserTypeID = ut.UserTypeID 
            WHERE u.UserID = $user_id";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
    }
}

// DELETE User
if (isset($_GET['delete_user'])) {
    $user_id = $_GET['delete_user'];
    
    // Prevent deleting your own account
    session_start();
    if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $user_id) {
        header("Location: index.php?tab=users&error=Cannot delete your own account");
        exit();
    }
    
    $sql = "DELETE FROM users WHERE UserID = $user_id";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?tab=users&message=User deleted successfully");
        exit();
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

// COPY User
if (isset($_GET['copy_user'])) {
    $user_id = $_GET['copy_user'];
    
    // Fetch original record
    $sql = "SELECT * FROM users WHERE UserID = $user_id";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // Generate unique username
        $new_username = $row['Username'] . '_copy';
        $counter = 1;
        while ($conn->query("SELECT UserID FROM users WHERE Username = '$new_username'")->num_rows > 0) {
            $new_username = $row['Username'] . '_copy' . $counter;
            $counter++;
        }
        
        // Insert as new record with copied data but new username
        $sql = "INSERT INTO users (Username, Password, UserTypeID, IDNumber) 
                VALUES ('$new_username', 
                        '" . $row['Password'] . "', 
                        '" . $row['UserTypeID'] . "', 
                        '" . $row['IDNumber'] . "')";
        
        if ($conn->query($sql) === TRUE) {
            header("Location: index.php?tab=users&message=User copied successfully");
            exit();
        } else {
            echo "Error: " . $sql . "<br>" . $conn->error;
        }
    }
}

// READ All Users
if (isset($_GET['get_all_users'])) {
    $sql = "SELECT u.*, ut.UserTypeName 
            FROM users u 
            LEFT JOIN user_types ut ON u.UserTypeID = ut.UserTypeID 
            ORDER BY u.UserID DESC";
    $result = $conn->query($sql);
    
    $users_list = array();
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $users_list[] = $row;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($users_list);
    exit();
}

// Handle edit parameter for form population
$edit_user_data = null;
if (isset($_GET['edit_user'])) {
    $user_id = $_GET['edit_user'];
    $sql = "SELECT u.*, ut.UserTypeName 
            FROM users u 
            LEFT JOIN user_types ut ON u.UserTypeID = ut.UserTypeID 
            WHERE u.UserID = $user_id";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $edit_user_data = $result->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Call Center Management System - Users</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f4f4f4; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .header { background: #2c3e50; color: white; padding: 20px; border-radius: 5px; margin-bottom: 20px; }
        .btn { padding: 10px 15px; margin: 5px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-primary { background: #3498db; color: white; }
        .btn-success { background: #27ae60; color: white; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-warning { background: #f39c12; color: white; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #34495e; color: white; }
        tr:hover { background-color: #f5f5f5; }
        .form-group { margin: 10px 0; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .card { border: 1px solid #ddd; border-radius: 5px; padding: 15px; margin: 10px 0; }
        .form-row { display: flex; gap: 15px; }
        .form-col { flex: 1; }
        .message { padding: 10px; margin: 10px 0; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .password-note { font-size: 12px; color: #666; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Call Center Management System</h1>
            <p>User Management</p>
        </div>

        <!-- Display Messages -->
        <?php if (isset($_GET['message'])): ?>
            <div class="message success">
                <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="message error">
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Navigation -->
        <div style="margin-bottom: 20px;">
            <a href="index.php?tab=debtors" class="btn btn-primary">Debtors</a>
            <a href="index.php?tab=contracts" class="btn btn-primary">Contracts</a>
            <a href="index.php?tab=users" class="btn btn-primary">Users</a>
            <a href="index.php?tab=banking" class="btn btn-primary">Banking Details</a>
        </div>

        <!-- Users Section -->
        <div id="users">
            <h2>User Management</h2>
            <button class="btn btn-success" onclick="showUserForm()">Add New User</button>

            <!-- User Form -->
            <div id="userForm" style="display: <?php echo $edit_user_data ? 'block' : 'none'; ?>;" class="card">
                <h3><?php echo $edit_user_data ? 'Edit User' : 'Add New User'; ?></h3>
                <form action="users.php" method="POST">
                    <input type="hidden" name="user_id" id="user_id" value="<?php echo $edit_user_data ? $edit_user_data['UserID'] : ''; ?>">
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label>Username:</label>
                                <input type="text" name="username" id="username" value="<?php echo $edit_user_data ? $edit_user_data['Username'] : ''; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Password:</label>
                                <input type="password" name="password" id="password" <?php echo $edit_user_data ? '' : 'required'; ?>>
                                <div class="password-note">
                                    <?php echo $edit_user_data ? 'Leave blank to keep current password' : 'Password is required for new users'; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-col">
                            <div class="form-group">
                                <label>User Type:</label>
                                <select name="user_type_id" id="user_type_id" required>
                                    <option value="">Select User Type</option>
                                    <?php
                                    $user_types = $conn->query("SELECT * FROM user_types ORDER BY UserTypeID");
                                    while($type = $user_types->fetch_assoc()) {
                                        $selected = ($edit_user_data && $edit_user_data['UserTypeID'] == $type['UserTypeID']) ? 'selected' : '';
                                        echo "<option value='{$type['UserTypeID']}' $selected>{$type['UserTypeName']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>ID Number:</label>
                                <input type="text" name="id_number" id="id_number" value="<?php echo $edit_user_data ? $edit_user_data['IDNumber'] : ''; ?>">
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="save_user" class="btn btn-success">Save User</button>
                    <button type="button" class="btn btn-danger" onclick="hideUserForm()">Cancel</button>
                </form>
            </div>

            <!-- Users Table -->
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>User Type</th>
                        <th>ID Number</th>
                        <th>Created Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT u.*, ut.UserTypeName 
                            FROM users u 
                            LEFT JOIN user_types ut ON u.UserTypeID = ut.UserTypeID 
                            ORDER BY u.UserID DESC";
                    $result = $conn->query($sql);
                    
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            echo "<tr>
                                <td>{$row['UserID']}</td>
                                <td>{$row['Username']}</td>
                                <td>{$row['UserTypeName']}</td>
                                <td>{$row['IDNumber']}</td>
                                <td>" . date('Y-m-d', strtotime($row['CreatedAt'])) . "</td>
                                <td>
                                    <a href='users.php?edit_user={$row['UserID']}' class='btn btn-warning'>Edit</a>
                                    <a href='users.php?delete_user={$row['UserID']}' class='btn btn-danger' onclick='return confirm(\"Are you sure you want to delete this user?\")'>Delete</a>
                                    <a href='users.php?copy_user={$row['UserID']}' class='btn btn-primary'>Copy</a>
                                </td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='6' style='text-align: center;'>No users found</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function showUserForm() {
            document.getElementById('userForm').style.display = 'block';
            // Clear form if not in edit mode
            if (!<?php echo $edit_user_data ? 'true' : 'false'; ?>) {
                document.getElementById('user_id').value = '';
                document.getElementById('username').value = '';
                document.getElementById('password').value = '';
                document.getElementById('user_type_id').value = '';
                document.getElementById('id_number').value = '';
            }
        }

        function hideUserForm() {
            document.getElementById('userForm').style.display = 'none';
            // Clear URL parameters
            window.history.replaceState({}, document.title, window.location.pathname);
        }

        // Auto-show form if editing
        <?php if ($edit_user_data): ?>
        document.getElementById('userForm').style.display = 'block';
        <?php endif; ?>

        // Password field validation
        document.addEventListener('DOMContentLoaded', function() {
            const passwordField = document.getElementById('password');
            const userForm = document.getElementById('userForm');
            
            if (userForm) {
                userForm.addEventListener('submit', function(e) {
                    const userId = document.getElementById('user_id').value;
                    const password = passwordField.value;
                    
                    // For new users, password is required
                    if (!userId && !password) {
                        e.preventDefault();
                        alert('Password is required for new users');
                        passwordField.focus();
                    }
                });
            }
        });
    </script>
</body>
</html>
<?php
$conn->close();
?>