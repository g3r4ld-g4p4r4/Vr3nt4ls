<?php
include 'config.php';

// Add/Edit Debtor
if (isset($_POST['save_debtor'])) {
    $debtor_id = $_POST['debtor_id'];
    $name = $_POST['debtor_name'];
    $surname = $_POST['debtor_surname'];
    $dob = $_POST['date_of_birth'];
    $id_number = $_POST['id_number'];
    $cell = $_POST['cell_number'];
    $alt_cell = $_POST['alt_number'];

    if ($debtor_id) {
        // Update existing debtor
        $sql = "UPDATE debtors SET 
                DebtorName = '$name', 
                DebtorSurname = '$name', 
                DateOfBirth = '$dob', 
                DebtorIdentityNumber = '$id_number', 
                DebtorCellNumber = '$cell', 
                DebtorAlternativeNumber = '$alt_cell' 
                WHERE DebtorID = $debtor_id";
    } else {
        // Insert new debtor
        $sql = "INSERT INTO debtors (DebtorName, DebtorSurname, DateOfBirth, DebtorIdentityNumber, DebtorCellNumber, DebtorAlternativeNumber) 
                VALUES ('$name', '$surname', '$dob', '$id_number', '$cell', '$alt_cell')";
    }

    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?message=Debtor saved successfully");
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

// Delete Debtor
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $sql = "DELETE FROM debtors WHERE DebtorID = $id";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?message=Debtor deleted successfully");
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

// Edit Debtor - Load data
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $result = $conn->query("SELECT * FROM debtors WHERE DebtorID = $id");
    $debtor = $result->fetch_assoc();
    
    // Redirect to form with data (you would typically use sessions or form pre-filling)
    header("Location: index.php?edit=$id");
}

// Copy Debtor
if (isset($_GET['copy'])) {
    $id = $_GET['copy'];
    $result = $conn->query("SELECT * FROM debtors WHERE DebtorID = $id");
    $debtor = $result->fetch_assoc();
    
    // Insert as new record without the ID
    $sql = "INSERT INTO debtors (DebtorName, DebtorSurname, DateOfBirth, DebtorIdentityNumber, DebtorCellNumber, DebtorAlternativeNumber) 
            VALUES ('{$debtor['DebtorName']}', '{$debtor['DebtorSurname']}', '{$debtor['DateOfBirth']}', '{$debtor['DebtorIdentityNumber']}', '{$debtor['DebtorCellNumber']}', '{$debtor['DebtorAlternativeNumber']}')";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?message=Debtor copied successfully");
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

$conn->close();
?>