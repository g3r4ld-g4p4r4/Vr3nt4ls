<?php
// Database connection
$conn = new mysqli("localhost", "username", "password", "database_name");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create contracts table if not exists
$table_check = "CREATE TABLE IF NOT EXISTS contractdetails (
    ContractID INT(11) AUTO_INCREMENT PRIMARY KEY,
    DebtorID INT(11) NOT NULL,
    InitiationFee DECIMAL(10,2),
    MonthlyInstallments DECIMAL(10,2),
    TotalContractPaymentLength INT(11),
    VehicleRented VARCHAR(255),
    VehicleModel VARCHAR(255),
    VehicleMake VARCHAR(255),
    VehicleRegistrationNumber VARCHAR(50),
    ContractStartDate DATE,
    ContractLengthMonths INT(11),
    ContractEndDate DATE,
    VehicleReturnType VARCHAR(100),
    VehicleReturnDate DATE,
    RecoveryPersonCompany VARCHAR(255),
    RecoveryContactNumber VARCHAR(20),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (DebtorID) REFERENCES debtors(DebtorID) ON DELETE CASCADE
)";

if ($conn->query($table_check) === FALSE) {
    die("Error creating table: " . $conn->error);
}

// CRUD Operations for Contracts

// CREATE & UPDATE Contract
if (isset($_POST['save_contract'])) {
    $contract_id = $_POST['contract_id'];
    $debtor_id = $_POST['debtor_id'];
    $initiation_fee = $_POST['initiation_fee'];
    $monthly_installments = $_POST['monthly_installments'];
    $total_length = $_POST['total_length'];
    $vehicle_rented = $_POST['vehicle_rented'];
    $vehicle_model = $_POST['vehicle_model'];
    $vehicle_make = $_POST['vehicle_make'];
    $reg_number = $_POST['reg_number'];
    $start_date = $_POST['start_date'];
    $contract_months = $_POST['contract_months'];
    $end_date = $_POST['end_date'];
    $return_type = $_POST['return_type'];
    $return_date = $_POST['return_date'];
    $recovery_company = $_POST['recovery_company'];
    $recovery_contact = $_POST['recovery_contact'];

    // Validate required fields
    if (empty($debtor_id) || empty($vehicle_rented)) {
        header("Location: index.php?tab=contracts&error=Debtor ID and Vehicle Rented are required");
        exit();
    }

    // Sanitize input data
    $debtor_id = mysqli_real_escape_string($conn, $debtor_id);
    $initiation_fee = mysqli_real_escape_string($conn, $initiation_fee);
    $monthly_installments = mysqli_real_escape_string($conn, $monthly_installments);
    $total_length = mysqli_real_escape_string($conn, $total_length);
    $vehicle_rented = mysqli_real_escape_string($conn, $vehicle_rented);
    $vehicle_model = mysqli_real_escape_string($conn, $vehicle_model);
    $vehicle_make = mysqli_real_escape_string($conn, $vehicle_make);
    $reg_number = mysqli_real_escape_string($conn, $reg_number);
    $start_date = mysqli_real_escape_string($conn, $start_date);
    $contract_months = mysqli_real_escape_string($conn, $contract_months);
    $end_date = mysqli_real_escape_string($conn, $end_date);
    $return_type = mysqli_real_escape_string($conn, $return_type);
    $return_date = mysqli_real_escape_string($conn, $return_date);
    $recovery_company = mysqli_real_escape_string($conn, $recovery_company);
    $recovery_contact = mysqli_real_escape_string($conn, $recovery_contact);

    if ($contract_id) {
        // UPDATE operation
        $sql = "UPDATE contractdetails SET 
                DebtorID = '$debtor_id',
                InitiationFee = '$initiation_fee',
                MonthlyInstallments = '$monthly_installments',
                TotalContractPaymentLength = '$total_length',
                VehicleRented = '$vehicle_rented',
                VehicleModel = '$vehicle_model',
                VehicleMake = '$vehicle_make',
                VehicleRegistrationNumber = '$reg_number',
                ContractStartDate = '$start_date',
                ContractLengthMonths = '$contract_months',
                ContractEndDate = '$end_date',
                VehicleReturnType = '$return_type',
                VehicleReturnDate = '$return_date',
                RecoveryPersonCompany = '$recovery_company',
                RecoveryContactNumber = '$recovery_contact'
                WHERE ContractID = $contract_id";
    } else {
        // CREATE operation
        $sql = "INSERT INTO contractdetails (
                DebtorID, InitiationFee, MonthlyInstallments, TotalContractPaymentLength,
                VehicleRented, VehicleModel, VehicleMake, VehicleRegistrationNumber,
                ContractStartDate, ContractLengthMonths, ContractEndDate,
                VehicleReturnType, VehicleReturnDate, RecoveryPersonCompany, RecoveryContactNumber
                ) VALUES (
                '$debtor_id', '$initiation_fee', '$monthly_installments', '$total_length',
                '$vehicle_rented', '$vehicle_model', '$vehicle_make', '$reg_number',
                '$start_date', '$contract_months', '$end_date',
                '$return_type', '$return_date', '$recovery_company', '$recovery_contact'
                )";
    }

    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?tab=contracts&message=Contract saved successfully");
        exit();
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

// READ Contract for editing
if (isset($_GET['edit_contract'])) {
    $contract_id = $_GET['edit_contract'];
    $sql = "SELECT * FROM contractdetails WHERE ContractID = $contract_id";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $contract_data = $result->fetch_assoc();
        // This data would typically be used to populate the form
    }
}

// DELETE Contract
if (isset($_GET['delete_contract'])) {
    $contract_id = $_GET['delete_contract'];
    
    $sql = "DELETE FROM contractdetails WHERE ContractID = $contract_id";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?tab=contracts&message=Contract deleted successfully");
        exit();
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

// COPY Contract
if (isset($_GET['copy_contract'])) {
    $contract_id = $_GET['copy_contract'];
    
    // Fetch original record
    $sql = "SELECT * FROM contractdetails WHERE ContractID = $contract_id";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // Insert as new record
        $sql = "INSERT INTO contractdetails (
                DebtorID, InitiationFee, MonthlyInstallments, TotalContractPaymentLength,
                VehicleRented, VehicleModel, VehicleMake, VehicleRegistrationNumber,
                ContractStartDate, ContractLengthMonths, ContractEndDate,
                VehicleReturnType, VehicleReturnDate, RecoveryPersonCompany, RecoveryContactNumber
                ) VALUES (
                '" . $row['DebtorID'] . "', 
                '" . $row['InitiationFee'] . "', 
                '" . $row['MonthlyInstallments'] . "', 
                '" . $row['TotalContractPaymentLength'] . "',
                '" . $row['VehicleRented'] . "', 
                '" . $row['VehicleModel'] . "', 
                '" . $row['VehicleMake'] . "', 
                '" . $row['VehicleRegistrationNumber'] . "',
                '" . $row['ContractStartDate'] . "', 
                '" . $row['ContractLengthMonths'] . "', 
                '" . $row['ContractEndDate'] . "',
                '" . $row['VehicleReturnType'] . "', 
                '" . $row['VehicleReturnDate'] . "', 
                '" . $row['RecoveryPersonCompany'] . "', 
                '" . $row['RecoveryContactNumber'] . "'
                )";
        
        if ($conn->query($sql) === TRUE) {
            header("Location: index.php?tab=contracts&message=Contract copied successfully");
            exit();
        } else {
            echo "Error: " . $sql . "<br>" . $conn->error;
        }
    }
}

// READ All Contracts
if (isset($_GET['get_all_contracts'])) {
    $sql = "SELECT c.*, d.DebtorName, d.DebtorSurname 
            FROM contractdetails c 
            LEFT JOIN debtors d ON c.DebtorID = d.DebtorID 
            ORDER BY c.ContractID DESC";
    $result = $conn->query($sql);
    
    $contracts_list = array();
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $contracts_list[] = $row;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($contracts_list);
    exit();
}

// Handle edit parameter for form population
$edit_contract_data = null;
if (isset($_GET['edit_contract'])) {
    $contract_id = $_GET['edit_contract'];
    $sql = "SELECT * FROM contractdetails WHERE ContractID = $contract_id";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $edit_contract_data = $result->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Call Center Management System - Contracts</title>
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
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Call Center Management System</h1>
            <p>Contract Management</p>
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
            <a href="index.php?tab=banking" class="btn btn-primary">Banking Details</a>
        </div>

        <!-- Contracts Section -->
        <div id="contracts">
            <h2>Contracts Management</h2>
            <button class="btn btn-success" onclick="showContractForm()">Add New Contract</button>

            <!-- Contract Form -->
            <div id="contractForm" style="display: <?php echo $edit_contract_data ? 'block' : 'none'; ?>;" class="card">
                <h3><?php echo $edit_contract_data ? 'Edit Contract' : 'Add New Contract'; ?></h3>
                <form action="contracts.php" method="POST">
                    <input type="hidden" name="contract_id" id="contract_id" value="<?php echo $edit_contract_data ? $edit_contract_data['ContractID'] : ''; ?>">
                    
                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label>Debtor ID:</label>
                                <input type="number" name="debtor_id" id="debtor_id" value="<?php echo $edit_contract_data ? $edit_contract_data['DebtorID'] : ''; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Initiation Fee:</label>
                                <input type="number" step="0.01" name="initiation_fee" id="initiation_fee" value="<?php echo $edit_contract_data ? $edit_contract_data['InitiationFee'] : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Monthly Installments:</label>
                                <input type="number" step="0.01" name="monthly_installments" id="monthly_installments" value="<?php echo $edit_contract_data ? $edit_contract_data['MonthlyInstallments'] : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Total Contract Length (months):</label>
                                <input type="number" name="total_length" id="total_length" value="<?php echo $edit_contract_data ? $edit_contract_data['TotalContractPaymentLength'] : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-col">
                            <div class="form-group">
                                <label>Vehicle Rented:</label>
                                <input type="text" name="vehicle_rented" id="vehicle_rented" value="<?php echo $edit_contract_data ? $edit_contract_data['VehicleRented'] : ''; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Vehicle Model:</label>
                                <input type="text" name="vehicle_model" id="vehicle_model" value="<?php echo $edit_contract_data ? $edit_contract_data['VehicleModel'] : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Vehicle Make:</label>
                                <input type="text" name="vehicle_make" id="vehicle_make" value="<?php echo $edit_contract_data ? $edit_contract_data['VehicleMake'] : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Registration Number:</label>
                                <input type="text" name="reg_number" id="reg_number" value="<?php echo $edit_contract_data ? $edit_contract_data['VehicleRegistrationNumber'] : ''; ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label>Contract Start Date:</label>
                                <input type="date" name="start_date" id="start_date" value="<?php echo $edit_contract_data ? $edit_contract_data['ContractStartDate'] : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Contract Months:</label>
                                <input type="number" name="contract_months" id="contract_months" value="<?php echo $edit_contract_data ? $edit_contract_data['ContractLengthMonths'] : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Contract End Date:</label>
                                <input type="date" name="end_date" id="end_date" value="<?php echo $edit_contract_data ? $edit_contract_data['ContractEndDate'] : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-col">
                            <div class="form-group">
                                <label>Vehicle Return Type:</label>
                                <select name="return_type" id="return_type">
                                    <option value="">Select Return Type</option>
                                    <option value="Returned" <?php echo ($edit_contract_data && $edit_contract_data['VehicleReturnType'] == 'Returned') ? 'selected' : ''; ?>>Returned</option>
                                    <option value="Repossessed" <?php echo ($edit_contract_data && $edit_contract_data['VehicleReturnType'] == 'Repossessed') ? 'selected' : ''; ?>>Repossessed</option>
                                    <option value="Stolen" <?php echo ($edit_contract_data && $edit_contract_data['VehicleReturnType'] == 'Stolen') ? 'selected' : ''; ?>>Stolen</option>
                                    <option value="Active" <?php echo ($edit_contract_data && $edit_contract_data['VehicleReturnType'] == 'Active') ? 'selected' : ''; ?>>Active</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Vehicle Return Date:</label>
                                <input type="date" name="return_date" id="return_date" value="<?php echo $edit_contract_data ? $edit_contract_data['VehicleReturnDate'] : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Recovery Company:</label>
                                <input type="text" name="recovery_company" id="recovery_company" value="<?php echo $edit_contract_data ? $edit_contract_data['RecoveryPersonCompany'] : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Recovery Contact:</label>
                                <input type="text" name="recovery_contact" id="recovery_contact" value="<?php echo $edit_contract_data ? $edit_contract_data['RecoveryContactNumber'] : ''; ?>">
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="save_contract" class="btn btn-success">Save Contract</button>
                    <button type="button" class="btn btn-danger" onclick="hideContractForm()">Cancel</button>
                </form>
            </div>

            <!-- Contracts Table -->
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Debtor ID</th>
                        <th>Vehicle</th>
                        <th>Registration</th>
                        <th>Start Date</th>
                        <th>Monthly Payment</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT c.*, d.DebtorName, d.DebtorSurname 
                            FROM contractdetails c 
                            LEFT JOIN debtors d ON c.DebtorID = d.DebtorID 
                            ORDER BY c.ContractID DESC";
                    $result = $conn->query($sql);
                    
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            echo "<tr>
                                <td>{$row['ContractID']}</td>
                                <td>{$row['DebtorID']} - {$row['DebtorName']} {$row['DebtorSurname']}</td>
                                <td>{$row['VehicleMake']} {$row['VehicleModel']}</td>
                                <td>{$row['VehicleRegistrationNumber']}</td>
                                <td>{$row['ContractStartDate']}</td>
                                <td>R " . number_format($row['MonthlyInstallments'], 2) . "</td>
                                <td>{$row['VehicleReturnType']}</td>
                                <td>
                                    <a href='contracts.php?edit_contract={$row['ContractID']}' class='btn btn-warning'>Edit</a>
                                    <a href='contracts.php?delete_contract={$row['ContractID']}' class='btn btn-danger' onclick='return confirm(\"Are you sure you want to delete this contract?\")'>Delete</a>
                                    <a href='contracts.php?copy_contract={$row['ContractID']}' class='btn btn-primary'>Copy</a>
                                </td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='8' style='text-align: center;'>No contracts found</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function showContractForm() {
            document.getElementById('contractForm').style.display = 'block';
            // Clear form if not in edit mode
            if (!<?php echo $edit_contract_data ? 'true' : 'false'; ?>) {
                document.getElementById('contract_id').value = '';
                document.getElementById('debtor_id').value = '';
                document.getElementById('initiation_fee').value = '';
                document.getElementById('monthly_installments').value = '';
                document.getElementById('total_length').value = '';
                document.getElementById('vehicle_rented').value = '';
                document.getElementById('vehicle_model').value = '';
                document.getElementById('vehicle_make').value = '';
                document.getElementById('reg_number').value = '';
                document.getElementById('start_date').value = '';
                document.getElementById('contract_months').value = '';
                document.getElementById('end_date').value = '';
                document.getElementById('return_type').value = '';
                document.getElementById('return_date').value = '';
                document.getElementById('recovery_company').value = '';
                document.getElementById('recovery_contact').value = '';
            }
        }

        function hideContractForm() {
            document.getElementById('contractForm').style.display = 'none';
            // Clear URL parameters
            window.history.replaceState({}, document.title, window.location.pathname);
        }

        // Auto-show form if editing
        <?php if ($edit_contract_data): ?>
        document.getElementById('contractForm').style.display = 'block';
        <?php endif; ?>
    </script>
</body>
</html>
<?php
$conn->close();
?>