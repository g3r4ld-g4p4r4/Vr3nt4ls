<?php
include 'config.php';

// Add/Edit Address
if (isset($_POST['save_address'])) {
    $address_id = $_POST['address_id'];
    $debtor_id = $_POST['debtor_id'];
    $physical_address = $_POST['physical_address'];
    $suburb = $_POST['suburb'];
    $city = $_POST['city'];
    $province = $_POST['province'];
    $country = $_POST['country'];

    if ($address_id) {
        // Update existing address
        $sql = "UPDATE daddress SET 
                DebtorID = '$debtor_id',
                DebtorPhysicalAddress = '$physical_address',
                Suburb = '$suburb',
                City = '$city',
                Province = '$province',
                Country = '$country'
                WHERE DebtorAddressID = $address_id";
    } else {
        // Insert new address
        $sql = "INSERT INTO daddress (DebtorID, DebtorPhysicalAddress, Suburb, City, Province, Country) 
                VALUES ('$debtor_id', '$physical_address', '$suburb', '$city', '$province', '$country')";
    }

    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?message=Address saved successfully");
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

// Delete Address
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $sql = "DELETE FROM daddress WHERE DebtorAddressID = $id";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?message=Address deleted successfully");
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

// Edit Address - Load data
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $result = $conn->query("SELECT * FROM daddress WHERE DebtorAddressID = $id");
    $address = $result->fetch_assoc();
    
    // Redirect to form with data
    header("Location: index.php?edit_address=$id");
}

// Copy Address
if (isset($_GET['copy'])) {
    $id = $_GET['copy'];
    $result = $conn->query("SELECT * FROM daddress WHERE DebtorAddressID = $id");
    $address = $result->fetch_assoc();
    
    // Insert as new record without the ID
    $sql = "INSERT INTO daddress (DebtorID, DebtorPhysicalAddress, Suburb, City, Province, Country) 
            VALUES ('{$address['DebtorID']}', '{$address['DebtorPhysicalAddress']}', '{$address['Suburb']}', '{$address['City']}', '{$address['Province']}', '{$address['Country']}')";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?message=Address copied successfully");
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

$conn->close();
?>