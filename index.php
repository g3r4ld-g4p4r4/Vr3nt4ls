<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "call_center_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create tables if not exists
$tables = [
    "CREATE TABLE IF NOT EXISTS debtors (
        DebtorID INT(11) AUTO_INCREMENT PRIMARY KEY,
        DebtorName VARCHAR(255) NOT NULL,
        DebtorSurname VARCHAR(255) NOT NULL,
        DateOfBirth DATE,
        DebtorIdentityNumber VARCHAR(20),
        DebtorCellNumber VARCHAR(20),
        AlternativeNumber VARCHAR(20),
        CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS contractdetails (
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
        CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS address (
        AddressID INT(11) AUTO_INCREMENT PRIMARY KEY,
        DebtorID INT(11) NOT NULL,
        AddressLine1 VARCHAR(255),
        AddressLine2 VARCHAR(255),
        City VARCHAR(100),
        Province VARCHAR(100),
        PostalCode VARCHAR(20),
        AddressType VARCHAR(50),
        CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS employment (
        EmploymentID INT(11) AUTO_INCREMENT PRIMARY KEY,
        DebtorID INT(11) NOT NULL,
        EmployerName VARCHAR(255),
        JobTitle VARCHAR(255),
        EmployerAddress VARCHAR(255),
        EmployerContact VARCHAR(20),
        MonthlyIncome DECIMAL(10,2),
        EmploymentDate DATE,
        CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS bankingdetails (
        BankingID INT(11) AUTO_INCREMENT PRIMARY KEY,
        DebtorID INT(11) NOT NULL,
        BankName VARCHAR(255),
        AccountType VARCHAR(100),
        BankBranch VARCHAR(255),
        AccountNumber VARCHAR(50),
        CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )"
];

foreach ($tables as $table) {
    if (!$conn->query($table)) {
        // Continue execution even if table creation fails
        error_log("Table creation failed: " . $conn->error);
    }
}

// Initialize variables
$error = '';
$edit_data = null;
$edit_type = '';
$current_tab = 'debtors';

// Get current tab from URL
if (isset($_GET['tab']) && !empty($_GET['tab'])) {
    $current_tab = $_GET['tab'];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_debtor'])) {
        handleDebtorSave($conn);
    } elseif (isset($_POST['save_contract'])) {
        handleContractSave($conn);
    } elseif (isset($_POST['save_address'])) {
        handleAddressSave($conn);
    } elseif (isset($_POST['save_employment'])) {
        handleEmploymentSave($conn);
    } elseif (isset($_POST['save_banking'])) {
        handleBankingSave($conn);
    }
}

// Handle delete operations
if (isset($_GET['delete']) && isset($_GET['type'])) {
    handleDelete($conn);
}

// Handle edit operations
if (isset($_GET['edit']) && isset($_GET['type'])) {
    handleEdit($conn);
}

// Function to handle debtor save
function handleDebtorSave($conn) {
    global $error;
    
    $debtor_id = isset($_POST['debtor_id']) ? intval($_POST['debtor_id']) : 0;
    $debtor_name = isset($_POST['debtor_name']) ? mysqli_real_escape_string($conn, $_POST['debtor_name']) : '';
    $debtor_surname = isset($_POST['debtor_surname']) ? mysqli_real_escape_string($conn, $_POST['debtor_surname']) : '';
    $date_of_birth = isset($_POST['date_of_birth']) ? $_POST['date_of_birth'] : '';
    $id_number = isset($_POST['id_number']) ? mysqli_real_escape_string($conn, $_POST['id_number']) : '';
    $cell_number = isset($_POST['cell_number']) ? mysqli_real_escape_string($conn, $_POST['cell_number']) : '';
    $alt_number = isset($_POST['alt_number']) ? mysqli_real_escape_string($conn, $_POST['alt_number']) : '';

    if (empty($debtor_name) || empty($debtor_surname)) {
        $error = "Debtor name and surname are required";
        return;
    }

    if ($debtor_id > 0) {
        $sql = "UPDATE debtors SET 
                DebtorName = '$debtor_name',
                DebtorSurname = '$debtor_surname',
                DateOfBirth = " . ($date_of_birth ? "'$date_of_birth'" : "NULL") . ",
                DebtorIdentityNumber = '$id_number',
                DebtorCellNumber = '$cell_number',
                AlternativeNumber = '$alt_number'
                WHERE DebtorID = $debtor_id";
    } else {
        $sql = "INSERT INTO debtors (DebtorName, DebtorSurname, DateOfBirth, DebtorIdentityNumber, DebtorCellNumber, AlternativeNumber) 
                VALUES ('$debtor_name', '$debtor_surname', " . ($date_of_birth ? "'$date_of_birth'" : "NULL") . ", '$id_number', '$cell_number', '$alt_number')";
    }

    executeQuery($conn, $sql, 'debtors', 'Debtor');
}

// Function to handle contract save
function handleContractSave($conn) {
    global $error;
    
    $contract_id = isset($_POST['contract_id']) ? intval($_POST['contract_id']) : 0;
    $debtor_id = isset($_POST['debtor_id']) ? intval($_POST['debtor_id']) : 0;
    $initiation_fee = isset($_POST['initiation_fee']) ? floatval($_POST['initiation_fee']) : 0;
    $monthly_installments = isset($_POST['monthly_installments']) ? floatval($_POST['monthly_installments']) : 0;
    $total_length = isset($_POST['total_length']) ? intval($_POST['total_length']) : 0;
    $vehicle_rented = isset($_POST['vehicle_rented']) ? mysqli_real_escape_string($conn, $_POST['vehicle_rented']) : '';
    $vehicle_model = isset($_POST['vehicle_model']) ? mysqli_real_escape_string($conn, $_POST['vehicle_model']) : '';
    $vehicle_make = isset($_POST['vehicle_make']) ? mysqli_real_escape_string($conn, $_POST['vehicle_make']) : '';
    $reg_number = isset($_POST['reg_number']) ? mysqli_real_escape_string($conn, $_POST['reg_number']) : '';

    if ($debtor_id <= 0) {
        $error = "Please select a debtor";
        return;
    }

    if ($contract_id > 0) {
        $sql = "UPDATE contractdetails SET 
                DebtorID = '$debtor_id',
                InitiationFee = '$initiation_fee',
                MonthlyInstallments = '$monthly_installments',
                TotalContractPaymentLength = '$total_length',
                VehicleRented = '$vehicle_rented',
                VehicleModel = '$vehicle_model',
                VehicleMake = '$vehicle_make',
                VehicleRegistrationNumber = '$reg_number'
                WHERE ContractID = $contract_id";
    } else {
        $sql = "INSERT INTO contractdetails (DebtorID, InitiationFee, MonthlyInstallments, TotalContractPaymentLength, VehicleRented, VehicleModel, VehicleMake, VehicleRegistrationNumber) 
                VALUES ('$debtor_id', '$initiation_fee', '$monthly_installments', '$total_length', '$vehicle_rented', '$vehicle_model', '$vehicle_make', '$reg_number')";
    }

    executeQuery($conn, $sql, 'contracts', 'Contract');
}

// Function to handle address save
function handleAddressSave($conn) {
    global $error;
    
    $address_id = isset($_POST['address_id']) ? intval($_POST['address_id']) : 0;
    $debtor_id = isset($_POST['debtor_id']) ? intval($_POST['debtor_id']) : 0;
    $address_line1 = isset($_POST['address_line1']) ? mysqli_real_escape_string($conn, $_POST['address_line1']) : '';
    $address_line2 = isset($_POST['address_line2']) ? mysqli_real_escape_string($conn, $_POST['address_line2']) : '';
    $city = isset($_POST['city']) ? mysqli_real_escape_string($conn, $_POST['city']) : '';
    $province = isset($_POST['province']) ? mysqli_real_escape_string($conn, $_POST['province']) : '';
    $postal_code = isset($_POST['postal_code']) ? mysqli_real_escape_string($conn, $_POST['postal_code']) : '';
    $address_type = isset($_POST['address_type']) ? mysqli_real_escape_string($conn, $_POST['address_type']) : '';

    if ($debtor_id <= 0) {
        $error = "Please select a debtor";
        return;
    }

    if (empty($address_line1) || empty($city) || empty($province)) {
        $error = "Address line 1, city and province are required";
        return;
    }

    if ($address_id > 0) {
        $sql = "UPDATE address SET 
                DebtorID = '$debtor_id',
                AddressLine1 = '$address_line1',
                AddressLine2 = '$address_line2',
                City = '$city',
                Province = '$province',
                PostalCode = '$postal_code',
                AddressType = '$address_type'
                WHERE AddressID = $address_id";
    } else {
        $sql = "INSERT INTO address (DebtorID, AddressLine1, AddressLine2, City, Province, PostalCode, AddressType) 
                VALUES ('$debtor_id', '$address_line1', '$address_line2', '$city', '$province', '$postal_code', '$address_type')";
    }

    executeQuery($conn, $sql, 'address', 'Address');
}

// Function to handle employment save
function handleEmploymentSave($conn) {
    global $error;
    
    $employment_id = isset($_POST['employment_id']) ? intval($_POST['employment_id']) : 0;
    $debtor_id = isset($_POST['debtor_id']) ? intval($_POST['debtor_id']) : 0;
    $employer_name = isset($_POST['employer_name']) ? mysqli_real_escape_string($conn, $_POST['employer_name']) : '';
    $job_title = isset($_POST['job_title']) ? mysqli_real_escape_string($conn, $_POST['job_title']) : '';
    $employer_address = isset($_POST['employer_address']) ? mysqli_real_escape_string($conn, $_POST['employer_address']) : '';
    $employer_contact = isset($_POST['employer_contact']) ? mysqli_real_escape_string($conn, $_POST['employer_contact']) : '';
    $monthly_income = isset($_POST['monthly_income']) ? floatval($_POST['monthly_income']) : 0;
    $employment_date = isset($_POST['employment_date']) ? $_POST['employment_date'] : '';

    if ($debtor_id <= 0) {
        $error = "Please select a debtor";
        return;
    }

    if (empty($employer_name) || empty($job_title)) {
        $error = "Employer name and job title are required";
        return;
    }

    if ($employment_id > 0) {
        $sql = "UPDATE employment SET 
                DebtorID = '$debtor_id',
                EmployerName = '$employer_name',
                JobTitle = '$job_title',
                EmployerAddress = '$employer_address',
                EmployerContact = '$employer_contact',
                MonthlyIncome = '$monthly_income',
                EmploymentDate = " . ($employment_date ? "'$employment_date'" : "NULL") . "
                WHERE EmploymentID = $employment_id";
    } else {
        $sql = "INSERT INTO employment (DebtorID, EmployerName, JobTitle, EmployerAddress, EmployerContact, MonthlyIncome, EmploymentDate) 
                VALUES ('$debtor_id', '$employer_name', '$job_title', '$employer_address', '$employer_contact', '$monthly_income', " . ($employment_date ? "'$employment_date'" : "NULL") . ")";
    }

    executeQuery($conn, $sql, 'employment', 'Employment details');
}

// Function to handle banking save
function handleBankingSave($conn) {
    global $error;
    
    $banking_id = isset($_POST['banking_id']) ? intval($_POST['banking_id']) : 0;
    $debtor_id = isset($_POST['debtor_id']) ? intval($_POST['debtor_id']) : 0;
    $bank_name = isset($_POST['bank_name']) ? mysqli_real_escape_string($conn, $_POST['bank_name']) : '';
    $account_type = isset($_POST['account_type']) ? mysqli_real_escape_string($conn, $_POST['account_type']) : '';
    $bank_branch = isset($_POST['bank_branch']) ? mysqli_real_escape_string($conn, $_POST['bank_branch']) : '';
    $account_number = isset($_POST['account_number']) ? mysqli_real_escape_string($conn, $_POST['account_number']) : '';

    if ($debtor_id <= 0) {
        $error = "Please select a debtor";
        return;
    }

    if (empty($bank_name) || empty($account_number)) {
        $error = "Bank name and account number are required";
        return;
    }

    if ($banking_id > 0) {
        $sql = "UPDATE bankingdetails SET 
                DebtorID = '$debtor_id',
                BankName = '$bank_name',
                AccountType = '$account_type',
                BankBranch = '$bank_branch',
                AccountNumber = '$account_number'
                WHERE BankingID = $banking_id";
    } else {
        $sql = "INSERT INTO bankingdetails (DebtorID, BankName, AccountType, BankBranch, AccountNumber) 
                VALUES ('$debtor_id', '$bank_name', '$account_type', '$bank_branch', '$account_number')";
    }

    executeQuery($conn, $sql, 'banking', 'Banking details');
}

// Function to execute queries and handle redirects
function executeQuery($conn, $sql, $tab, $itemName) {
    global $error;
    
    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?tab=$tab&message=" . urlencode("$itemName saved successfully"));
        exit();
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Function to handle delete operations
function handleDelete($conn) {
    global $error;
    
    $id = intval($_GET['delete']);
    $type = $_GET['type'];
    
    $tables_map = [
        'debtor' => 'debtors',
        'contract' => 'contractdetails',
        'address' => 'address',
        'employment' => 'employment',
        'banking' => 'bankingdetails'
    ];
    
    if (isset($tables_map[$type])) {
        $table = $tables_map[$type];
        $id_field = ucfirst($type) . 'ID';
        
        $sql = "DELETE FROM $table WHERE $id_field = $id";
        
        if ($conn->query($sql) === TRUE) {
            header("Location: index.php?tab={$type}s&message=" . urlencode(ucfirst($type) . " deleted successfully"));
            exit();
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

// Function to handle edit operations
function handleEdit($conn) {
    global $edit_data, $edit_type, $current_tab;
    
    $id = intval($_GET['edit']);
    $type = $_GET['type'];
    $edit_type = $type;
    
    $tables_map = [
        'debtor' => 'debtors',
        'contract' => 'contractdetails',
        'address' => 'address',
        'employment' => 'employment',
        'banking' => 'bankingdetails'
    ];
    
    if (isset($tables_map[$type])) {
        $table = $tables_map[$type];
        $id_field = ucfirst($type) . 'ID';
        
        $sql = "SELECT * FROM $table WHERE $id_field = $id";
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            $edit_data = $result->fetch_assoc();
            $current_tab = $type . 's';
        }
    }
}

// Get debtors for dropdowns
$debtors_result = $conn->query("SELECT DebtorID, DebtorName, DebtorSurname FROM debtors ORDER BY DebtorName");

// Get statistics for dashboard
$debtors_count = getCount($conn, 'debtors');
$contracts_count = getCount($conn, 'contractdetails');
$banking_count = getCount($conn, 'bankingdetails');
$address_count = getCount($conn, 'address');

function getCount($conn, $table) {
    $result = $conn->query("SELECT COUNT(*) as total FROM $table");
    return $result ? $result->fetch_assoc()['total'] : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Call Center Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0;
            padding: 20px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .container { 
            max-width: 1400px; 
            margin: 0 auto; 
            background: white; 
            padding: 30px; 
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .header { 
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white; 
            padding: 30px; 
            border-radius: 12px; 
            margin-bottom: 30px; 
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            font-weight: 300;
        }
        
        .btn { 
            padding: 12px 25px; 
            margin: 8px; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            text-decoration: none; 
            display: inline-block; 
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .btn-primary { background: #3498db; color: white; }
        .btn-success { background: #27ae60; color: white; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-warning { background: #f39c12; color: white; }
        .btn-info { background: #17a2b8; color: white; }
        
        .navigation {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 25px 0; 
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        th, td { 
            padding: 15px 20px; 
            text-align: left; 
            border-bottom: 1px solid #e0e0e0; 
        }
        
        th { 
            background: #34495e;
            color: white; 
            font-weight: 600;
        }
        
        tr:hover { 
            background-color: #f8f9fa; 
        }
        
        .form-group { 
            margin: 20px 0; 
        }
        
        label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600; 
            color: #2c3e50;
        }
        
        input, select, textarea { 
            width: 100%; 
            padding: 12px 15px; 
            border: 2px solid #e0e0e0; 
            border-radius: 8px; 
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .card { 
            border: none;
            border-radius: 12px; 
            padding: 25px; 
            margin: 20px 0; 
            background: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .message { 
            padding: 15px 20px; 
            margin: 20px 0; 
            border-radius: 8px; 
            font-weight: 500;
        }
        
        .success { 
            background: #d4edda;
            color: #155724; 
            border-left: 4px solid #28a745;
        }
        
        .error { 
            background: #f8d7da;
            color: #721c24; 
            border-left: 4px solid #dc3545;
        }
        
        .tab-content {
            display: none;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 20px;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .action-buttons .btn {
            padding: 8px 15px;
            font-size: 0.85em;
        }
        
        .section-title {
            color: #2c3e50;
            margin-bottom: 25px;
            font-size: 1.8em;
            font-weight: 300;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #667eea;
            color: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: 300;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9em;
            opacity: 0.9;
        }
        
        .active-tab {
            background: #2c3e50 !important;
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Call Center Management System</h1>
            <p>Complete Management Solution for Debtors, Contracts, Banking & More</p>
        </div>

        <!-- Display Messages -->
        <?php if (isset($_GET['message'])): ?>
            <div class="message success">
                ✅ <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="message error">
                ❌ <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Navigation Tabs -->
        <div class="navigation">
            <button class="btn btn-primary <?php echo $current_tab == 'debtors' ? 'active-tab' : ''; ?>" onclick="showTab('debtors')">👥 Debtors</button>
            <button class="btn btn-primary <?php echo $current_tab == 'contracts' ? 'active-tab' : ''; ?>" onclick="showTab('contracts')">📄 Contracts</button>
            <button class="btn btn-primary <?php echo $current_tab == 'banking' ? 'active-tab' : ''; ?>" onclick="showTab('banking')">🏦 Banking</button>
            <button class="btn btn-primary <?php echo $current_tab == 'address' ? 'active-tab' : ''; ?>" onclick="showTab('address')">📍 Address</button>
            <button class="btn btn-primary <?php echo $current_tab == 'employment' ? 'active-tab' : ''; ?>" onclick="showTab('employment')">💼 Employment</button>
        </div>

        <!-- Quick Stats -->
        <div class="stats-container">
            <div class="stat-card" style="background: #667eea;">
                <div class="stat-number"><?php echo $debtors_count; ?></div>
                <div class="stat-label">Total Debtors</div>
            </div>
            <div class="stat-card" style="background: #f093fb;">
                <div class="stat-number"><?php echo $contracts_count; ?></div>
                <div class="stat-label">Active Contracts</div>
            </div>
            <div class="stat-card" style="background: #4facfe;">
                <div class="stat-number"><?php echo $banking_count; ?></div>
                <div class="stat-label">Bank Accounts</div>
            </div>
            <div class="stat-card" style="background: #43e97b;">
                <div class="stat-number"><?php echo $address_count; ?></div>
                <div class="stat-label">Address Records</div>
            </div>
        </div>

        <!-- DEBTORS SECTION -->
        <div id="debtors" class="tab-content" style="display: <?php echo $current_tab == 'debtors' ? 'block' : 'none'; ?>;">
            <h2 class="section-title">👥 Debtors Management</h2>
            <button class="btn btn-success" onclick="showForm('debtorForm')">➕ Add New Debtor</button>

            <div id="debtorForm" style="display: <?php echo ($edit_type == 'debtor') ? 'block' : 'none'; ?>;" class="card">
                <h3><?php echo ($edit_type == 'debtor') ? '✏️ Edit Debtor' : '👤 Add New Debtor'; ?></h3>
                <form action="index.php" method="POST">
                    <input type="hidden" name="debtor_id" value="<?php echo ($edit_type == 'debtor') ? $edit_data['DebtorID'] : ''; ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>👤 First Name:</label>
                            <input type="text" name="debtor_name" value="<?php echo ($edit_type == 'debtor') ? htmlspecialchars($edit_data['DebtorName']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>👤 Last Name:</label>
                            <input type="text" name="debtor_surname" value="<?php echo ($edit_type == 'debtor') ? htmlspecialchars($edit_data['DebtorSurname']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>🎂 Date of Birth:</label>
                            <input type="date" name="date_of_birth" value="<?php echo ($edit_type == 'debtor') ? $edit_data['DateOfBirth'] : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>🆔 ID Number:</label>
                            <input type="text" name="id_number" value="<?php echo ($edit_type == 'debtor') ? htmlspecialchars($edit_data['DebtorIdentityNumber']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>📱 Cell Number:</label>
                            <input type="text" name="cell_number" value="<?php echo ($edit_type == 'debtor') ? htmlspecialchars($edit_data['DebtorCellNumber']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>📞 Alternative Number:</label>
                            <input type="text" name="alt_number" value="<?php echo ($edit_type == 'debtor') ? htmlspecialchars($edit_data['AlternativeNumber']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-top: 25px;">
                        <button type="submit" name="save_debtor" class="btn btn-success">💾 Save Debtor</button>
                        <button type="button" class="btn btn-danger" onclick="hideForm('debtorForm')">❌ Cancel</button>
                    </div>
                </form>
            </div>

            <!-- Debtors Table -->
            <div class="card">
                <h3>📊 Debtors List</h3>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Surname</th>
                            <th>ID Number</th>
                            <th>Cell Number</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $result = $conn->query("SELECT * FROM debtors ORDER BY DebtorID DESC");
                        if ($result && $result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                echo "<tr>
                                    <td><strong>#{$row['DebtorID']}</strong></td>
                                    <td>" . htmlspecialchars($row['DebtorName']) . "</td>
                                    <td>" . htmlspecialchars($row['DebtorSurname']) . "</td>
                                    <td>" . htmlspecialchars($row['DebtorIdentityNumber']) . "</td>
                                    <td>" . htmlspecialchars($row['DebtorCellNumber']) . "</td>
                                    <td>
                                        <div class='action-buttons'>
                                            <a href='index.php?tab=debtors&edit={$row['DebtorID']}&type=debtor' class='btn btn-warning'>✏️ Edit</a>
                                            <a href='index.php?tab=debtors&delete={$row['DebtorID']}&type=debtor' class='btn btn-danger' onclick='return confirm(\"Delete debtor #{$row['DebtorID']}?\")'>🗑️ Delete</a>
                                        </div>
                                    </td>
                                </tr>";
                            }
                        } else {
                            echo "<tr>
                                <td colspan='6' style='text-align: center; padding: 40px; color: #666;'>
                                    <div style='font-size: 3em; margin-bottom: 10px;'>📝</div>
                                    <h3>No Debtors Found</h3>
                                    <p>Click the 'Add New Debtor' button to get started</p>
                                </td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- CONTRACTS SECTION -->
        <div id="contracts" class="tab-content" style="display: <?php echo $current_tab == 'contracts' ? 'block' : 'none'; ?>;">
            <h2 class="section-title">📄 Contracts Management</h2>
            <button class="btn btn-success" onclick="showForm('contractForm')">➕ Add New Contract</button>

            <div id="contractForm" style="display: <?php echo ($edit_type == 'contract') ? 'block' : 'none'; ?>;" class="card">
                <h3><?php echo ($edit_type == 'contract') ? '✏️ Edit Contract' : '📄 Add New Contract'; ?></h3>
                <form action="index.php" method="POST">
                    <input type="hidden" name="contract_id" value="<?php echo ($edit_type == 'contract') ? $edit_data['ContractID'] : ''; ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>👤 Debtor:</label>
                            <select name="debtor_id" required>
                                <option value="">Select Debtor</option>
                                <?php
                                if ($debtors_result && $debtors_result->num_rows > 0) {
                                    while($debtor = $debtors_result->fetch_assoc()) {
                                        $selected = ($edit_type == 'contract' && $edit_data['DebtorID'] == $debtor['DebtorID']) ? 'selected' : '';
                                        echo "<option value='{$debtor['DebtorID']}' $selected>{$debtor['DebtorName']} {$debtor['DebtorSurname']}</option>";
                                    }
                                    $debtors_result->data_seek(0);
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>💰 Initiation Fee:</label>
                            <input type="number" step="0.01" name="initiation_fee" value="<?php echo ($edit_type == 'contract') ? $edit_data['InitiationFee'] : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>💵 Monthly Installments:</label>
                            <input type="number" step="0.01" name="monthly_installments" value="<?php echo ($edit_type == 'contract') ? $edit_data['MonthlyInstallments'] : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>📅 Contract Length (months):</label>
                            <input type="number" name="total_length" value="<?php echo ($edit_type == 'contract') ? $edit_data['TotalContractPaymentLength'] : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>🚗 Vehicle Rented:</label>
                            <input type="text" name="vehicle_rented" value="<?php echo ($edit_type == 'contract') ? htmlspecialchars($edit_data['VehicleRented']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>🚙 Vehicle Model:</label>
                            <input type="text" name="vehicle_model" value="<?php echo ($edit_type == 'contract') ? htmlspecialchars($edit_data['VehicleModel']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>🏭 Vehicle Make:</label>
                            <input type="text" name="vehicle_make" value="<?php echo ($edit_type == 'contract') ? htmlspecialchars($edit_data['VehicleMake']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>🔢 Registration Number:</label>
                            <input type="text" name="reg_number" value="<?php echo ($edit_type == 'contract') ? htmlspecialchars($edit_data['VehicleRegistrationNumber']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-top: 25px;">
                        <button type="submit" name="save_contract" class="btn btn-success">💾 Save Contract</button>
                        <button type="button" class="btn btn-danger" onclick="hideForm('contractForm')">❌ Cancel</button>
                    </div>
                </form>
            </div>

            <!-- Contracts Table -->
            <div class="card">
                <h3>📋 Contracts List</h3>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Debtor</th>
                            <th>Vehicle</th>
                            <th>Monthly Payment</th>
                            <th>Start Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $result = $conn->query("SELECT c.*, d.DebtorName, d.DebtorSurname FROM contractdetails c LEFT JOIN debtors d ON c.DebtorID = d.DebtorID ORDER BY c.ContractID DESC");
                        if ($result && $result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                echo "<tr>
                                    <td><strong>#{$row['ContractID']}</strong></td>
                                    <td>{$row['DebtorName']} {$row['DebtorSurname']}</td>
                                    <td>" . htmlspecialchars($row['VehicleMake']) . " " . htmlspecialchars($row['VehicleModel']) . "</td>
                                    <td>R " . number_format($row['MonthlyInstallments'], 2) . "</td>
                                    <td>" . ($row['ContractStartDate'] ? $row['ContractStartDate'] : 'N/A') . "</td>
                                    <td>
                                        <div class='action-buttons'>
                                            <a href='index.php?tab=contracts&edit={$row['ContractID']}&type=contract' class='btn btn-warning'>✏️ Edit</a>
                                            <a href='index.php?tab=contracts&delete={$row['ContractID']}&type=contract' class='btn btn-danger' onclick='return confirm(\"Delete contract #{$row['ContractID']}?\")'>🗑️ Delete</a>
                                        </div>
                                    </td>
                                </tr>";
                            }
                        } else {
                            echo "<tr>
                                <td colspan='6' style='text-align: center; padding: 40px; color: #666;'>
                                    <div style='font-size: 3em; margin-bottom: 10px;'>📄</div>
                                    <h3>No Contracts Found</h3>
                                    <p>Click the 'Add New Contract' button to get started</p>
                                </td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- BANKING SECTION -->
        <div id="banking" class="tab-content" style="display: <?php echo $current_tab == 'banking' ? 'block' : 'none'; ?>;">
            <h2 class="section-title">🏦 Banking Details Management</h2>
            <button class="btn btn-success" onclick="showForm('bankingForm')">➕ Add Banking Details</button>

            <div id="bankingForm" style="display: <?php echo ($edit_type == 'banking') ? 'block' : 'none'; ?>;" class="card">
                <h3><?php echo ($edit_type == 'banking') ? '✏️ Edit Banking Details' : '🏦 Add Banking Details'; ?></h3>
                <form action="index.php" method="POST">
                    <input type="hidden" name="banking_id" value="<?php echo ($edit_type == 'banking') ? $edit_data['BankingID'] : ''; ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>👤 Debtor:</label>
                            <select name="debtor_id" required>
                                <option value="">Select Debtor</option>
                                <?php
                                if ($debtors_result && $debtors_result->num_rows > 0) {
                                    while($debtor = $debtors_result->fetch_assoc()) {
                                        $selected = ($edit_type == 'banking' && $edit_data['DebtorID'] == $debtor['DebtorID']) ? 'selected' : '';
                                        echo "<option value='{$debtor['DebtorID']}' $selected>{$debtor['DebtorName']} {$debtor['DebtorSurname']}</option>";
                                    }
                                    $debtors_result->data_seek(0);
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>🏦 Bank Name:</label>
                            <input type="text" name="bank_name" value="<?php echo ($edit_type == 'banking') ? htmlspecialchars($edit_data['BankName']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>💳 Account Type:</label>
                            <select name="account_type" required>
                                <option value="">Select Account Type</option>
                                <option value="Savings" <?php echo ($edit_type == 'banking' && $edit_data['AccountType'] == 'Savings') ? 'selected' : ''; ?>>Savings</option>
                                <option value="Cheque" <?php echo ($edit_type == 'banking' && $edit_data['AccountType'] == 'Cheque') ? 'selected' : ''; ?>>Cheque</option>
                                <option value="Current" <?php echo ($edit_type == 'banking' && $edit_data['AccountType'] == 'Current') ? 'selected' : ''; ?>>Current</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>🏢 Bank Branch:</label>
                            <input type="text" name="bank_branch" value="<?php echo ($edit_type == 'banking') ? htmlspecialchars($edit_data['BankBranch']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>🔢 Account Number:</label>
                            <input type="text" name="account_number" value="<?php echo ($edit_type == 'banking') ? htmlspecialchars($edit_data['AccountNumber']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-top: 25px;">
                        <button type="submit" name="save_banking" class="btn btn-success">💾 Save Banking Details</button>
                        <button type="button" class="btn btn-danger" onclick="hideForm('bankingForm')">❌ Cancel</button>
                    </div>
                </form>
            </div>

            <!-- Banking Table -->
            <div class="card">
                <h3>🏦 Banking Details List</h3>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Debtor</th>
                            <th>Bank Name</th>
                            <th>Account Type</th>
                            <th>Account Number</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $result = $conn->query("SELECT b.*, d.DebtorName, d.DebtorSurname FROM bankingdetails b LEFT JOIN debtors d ON b.DebtorID = d.DebtorID ORDER BY b.BankingID DESC");
                        if ($result && $result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                echo "<tr>
                                    <td><strong>#{$row['BankingID']}</strong></td>
                                    <td>{$row['DebtorName']} {$row['DebtorSurname']}</td>
                                    <td>" . htmlspecialchars($row['BankName']) . "</td>
                                    <td>{$row['AccountType']}</td>
                                    <td>" . htmlspecialchars($row['AccountNumber']) . "</td>
                                    <td>
                                        <div class='action-buttons'>
                                            <a href='index.php?tab=banking&edit={$row['BankingID']}&type=banking' class='btn btn-warning'>✏️ Edit</a>
                                            <a href='index.php?tab=banking&delete={$row['BankingID']}&type=banking' class='btn btn-danger' onclick='return confirm(\"Delete banking details #{$row['BankingID']}?\")'>🗑️ Delete</a>
                                        </div>
                                    </td>
                                </tr>";
                            }
                        } else {
                            echo "<tr>
                                <td colspan='6' style='text-align: center; padding: 40px; color: #666;'>
                                    <div style='font-size: 3em; margin-bottom: 10px;'>🏦</div>
                                    <h3>No Banking Details Found</h3>
                                    <p>Click the 'Add Banking Details' button to get started</p>
                                </td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ADDRESS SECTION -->
        <div id="address" class="tab-content" style="display: <?php echo $current_tab == 'address' ? 'block' : 'none'; ?>;">
            <h2 class="section-title">📍 Address Management</h2>
            <button class="btn btn-success" onclick="showForm('addressForm')">➕ Add Address</button>

            <div id="addressForm" style="display: <?php echo ($edit_type == 'address') ? 'block' : 'none'; ?>;" class="card">
                <h3><?php echo ($edit_type == 'address') ? '✏️ Edit Address' : '📍 Add Address'; ?></h3>
                <form action="index.php" method="POST">
                    <input type="hidden" name="address_id" value="<?php echo ($edit_type == 'address') ? $edit_data['AddressID'] : ''; ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>👤 Debtor:</label>
                            <select name="debtor_id" required>
                                <option value="">Select Debtor</option>
                                <?php
                                if ($debtors_result && $debtors_result->num_rows > 0) {
                                    while($debtor = $debtors_result->fetch_assoc()) {
                                        $selected = ($edit_type == 'address' && $edit_data['DebtorID'] == $debtor['DebtorID']) ? 'selected' : '';
                                        echo "<option value='{$debtor['DebtorID']}' $selected>{$debtor['DebtorName']} {$debtor['DebtorSurname']}</option>";
                                    }
                                    $debtors_result->data_seek(0);
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>🏠 Address Type:</label>
                            <select name="address_type" required>
                                <option value="">Select Type</option>
                                <option value="Residential" <?php echo ($edit_type == 'address' && $edit_data['AddressType'] == 'Residential') ? 'selected' : ''; ?>>Residential</option>
                                <option value="Postal" <?php echo ($edit_type == 'address' && $edit_data['AddressType'] == 'Postal') ? 'selected' : ''; ?>>Postal</option>
                                <option value="Work" <?php echo ($edit_type == 'address' && $edit_data['AddressType'] == 'Work') ? 'selected' : ''; ?>>Work</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>📮 Address Line 1:</label>
                            <input type="text" name="address_line1" value="<?php echo ($edit_type == 'address') ? htmlspecialchars($edit_data['AddressLine1']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>📮 Address Line 2:</label>
                            <input type="text" name="address_line2" value="<?php echo ($edit_type == 'address') ? htmlspecialchars($edit_data['AddressLine2']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>🏙️ City:</label>
                            <input type="text" name="city" value="<?php echo ($edit_type == 'address') ? htmlspecialchars($edit_data['City']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>🗺️ Province:</label>
                            <input type="text" name="province" value="<?php echo ($edit_type == 'address') ? htmlspecialchars($edit_data['Province']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>📮 Postal Code:</label>
                            <input type="text" name="postal_code" value="<?php echo ($edit_type == 'address') ? htmlspecialchars($edit_data['PostalCode']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-top: 25px;">
                        <button type="submit" name="save_address" class="btn btn-success">💾 Save Address</button>
                        <button type="button" class="btn btn-danger" onclick="hideForm('addressForm')">❌ Cancel</button>
                    </div>
                </form>
            </div>

            <!-- Address Table -->
            <div class="card">
                <h3>📍 Address List</h3>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Debtor</th>
                            <th>Address Type</th>
                            <th>City</th>
                            <th>Province</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $result = $conn->query("SELECT a.*, d.DebtorName, d.DebtorSurname FROM address a LEFT JOIN debtors d ON a.DebtorID = d.DebtorID ORDER BY a.AddressID DESC");
                        if ($result && $result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                echo "<tr>
                                    <td><strong>#{$row['AddressID']}</strong></td>
                                    <td>{$row['DebtorName']} {$row['DebtorSurname']}</td>
                                    <td>{$row['AddressType']}</td>
                                    <td>" . htmlspecialchars($row['City']) . "</td>
                                    <td>" . htmlspecialchars($row['Province']) . "</td>
                                    <td>
                                        <div class='action-buttons'>
                                            <a href='index.php?tab=address&edit={$row['AddressID']}&type=address' class='btn btn-warning'>✏️ Edit</a>
                                            <a href='index.php?tab=address&delete={$row['AddressID']}&type=address' class='btn btn-danger' onclick='return confirm(\"Delete address #{$row['AddressID']}?\")'>🗑️ Delete</a>
                                        </div>
                                    </td>
                                </tr>";
                            }
                        } else {
                            echo "<tr>
                                <td colspan='6' style='text-align: center; padding: 40px; color: #666;'>
                                    <div style='font-size: 3em; margin-bottom: 10px;'>📍</div>
                                    <h3>No Addresses Found</h3>
                                    <p>Click the 'Add Address' button to get started</p>
                                </td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- EMPLOYMENT SECTION -->
        <div id="employment" class="tab-content" style="display: <?php echo $current_tab == 'employment' ? 'block' : 'none'; ?>;">
            <h2 class="section-title">💼 Employment Details Management</h2>
            <button class="btn btn-success" onclick="showForm('employmentForm')">➕ Add Employment Details</button>

            <div id="employmentForm" style="display: <?php echo ($edit_type == 'employment') ? 'block' : 'none'; ?>;" class="card">
                <h3><?php echo ($edit_type == 'employment') ? '✏️ Edit Employment Details' : '💼 Add Employment Details'; ?></h3>
                <form action="index.php" method="POST">
                    <input type="hidden" name="employment_id" value="<?php echo ($edit_type == 'employment') ? $edit_data['EmploymentID'] : ''; ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>👤 Debtor:</label>
                            <select name="debtor_id" required>
                                <option value="">Select Debtor</option>
                                <?php
                                if ($debtors_result && $debtors_result->num_rows > 0) {
                                    while($debtor = $debtors_result->fetch_assoc()) {
                                        $selected = ($edit_type == 'employment' && $edit_data['DebtorID'] == $debtor['DebtorID']) ? 'selected' : '';
                                        echo "<option value='{$debtor['DebtorID']}' $selected>{$debtor['DebtorName']} {$debtor['DebtorSurname']}</option>";
                                    }
                                    $debtors_result->data_seek(0);
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>🏢 Employer Name:</label>
                            <input type="text" name="employer_name" value="<?php echo ($edit_type == 'employment') ? htmlspecialchars($edit_data['EmployerName']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>💼 Job Title:</label>
                            <input type="text" name="job_title" value="<?php echo ($edit_type == 'employment') ? htmlspecialchars($edit_data['JobTitle']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>💰 Monthly Income:</label>
                            <input type="number" step="0.01" name="monthly_income" value="<?php echo ($edit_type == 'employment') ? $edit_data['MonthlyIncome'] : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>🏢 Employer Address:</label>
                            <input type="text" name="employer_address" value="<?php echo ($edit_type == 'employment') ? htmlspecialchars($edit_data['EmployerAddress']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>📞 Employer Contact:</label>
                            <input type="text" name="employer_contact" value="<?php echo ($edit_type == 'employment') ? htmlspecialchars($edit_data['EmployerContact']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>📅 Employment Date:</label>
                            <input type="date" name="employment_date" value="<?php echo ($edit_type == 'employment') ? $edit_data['EmploymentDate'] : ''; ?>">
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-top: 25px;">
                        <button type="submit" name="save_employment" class="btn btn-success">💾 Save Employment Details</button>
                        <button type="button" class="btn btn-danger" onclick="hideForm('employmentForm')">❌ Cancel</button>
                    </div>
                </form>
            </div>

            <!-- Employment Table -->
            <div class="card">
                <h3>💼 Employment Details List</h3>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Debtor</th>
                            <th>Employer</th>
                            <th>Job Title</th>
                            <th>Monthly Income</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $result = $conn->query("SELECT e.*, d.DebtorName, d.DebtorSurname FROM employment e LEFT JOIN debtors d ON e.DebtorID = d.DebtorID ORDER BY e.EmploymentID DESC");
                        if ($result && $result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                echo "<tr>
                                    <td><strong>#{$row['EmploymentID']}</strong></td>
                                    <td>{$row['DebtorName']} {$row['DebtorSurname']}</td>
                                    <td>" . htmlspecialchars($row['EmployerName']) . "</td>
                                    <td>" . htmlspecialchars($row['JobTitle']) . "</td>
                                    <td>R " . number_format($row['MonthlyIncome'], 2) . "</td>
                                    <td>
                                        <div class='action-buttons'>
                                            <a href='index.php?tab=employment&edit={$row['EmploymentID']}&type=employment' class='btn btn-warning'>✏️ Edit</a>
                                            <a href='index.php?tab=employment&delete={$row['EmploymentID']}&type=employment' class='btn btn-danger' onclick='return confirm(\"Delete employment details #{$row['EmploymentID']}?\")'>🗑️ Delete</a>
                                        </div>
                                    </td>
                                </tr>";
                            }
                        } else {
                            echo "<tr>
                                <td colspan='6' style='text-align: center; padding: 40px; color: #666;'>
                                    <div style='font-size: 3em; margin-bottom: 10px;'>💼</div>
                                    <h3>No Employment Details Found</h3>
                                    <p>Click the 'Add Employment Details' button to get started</p>
                                </td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Hide all tabs
            var tabs = document.getElementsByClassName('tab-content');
            for (var i = 0; i < tabs.length; i++) {
                tabs[i].style.display = 'none';
            }
            // Show selected tab
            document.getElementById(tabName).style.display = 'block';
            
            // Update URL without reloading
            history.replaceState(null, null, '?tab=' + tabName);
            
            // Update active tab styling
            var buttons = document.querySelectorAll('.navigation .btn');
            buttons.forEach(function(btn) {
                btn.classList.remove('active-tab');
            });
            event.target.classList.add('active-tab');
        }

        function showForm(formId) {
            document.getElementById(formId).style.display = 'block';
        }

        function hideForm(formId) {
            document.getElementById(formId).style.display = 'none';
            // Remove edit parameters from URL
            var currentTab = '<?php echo $current_tab; ?>';
            window.history.replaceState({}, document.title, window.location.pathname + '?tab=' + currentTab);
        }

        // Set active tab on page load
        document.addEventListener('DOMContentLoaded', function() {
            showTab('<?php echo $current_tab; ?>');
        });
    </script>
</body>
</html>
<?php
$conn->close();
?>