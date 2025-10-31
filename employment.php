<?php
include 'config.php';

// Add/Edit Employment
if (isset($_POST['save_employment'])) {
    $employment_id = $_POST['employment_id'];
    $debtor_id = $_POST['debtor_id'];
    $employer_name = $_POST['employer_name'];
    $employer_contact = $_POST['employer_contact'];
    $employment_type = $_POST['employment_type'];
    $occupation = $_POST['occupation'];
    $salary_income = $_POST['salary_income'];
    $additional_income = $_POST['additional_income'];

    if ($employment_id) {
        // Update existing employment
        $sql = "UPDATE demployment SET 
                DebtorID = '$debtor_id',
                EmployerName = '$employer_name',
                EmployerContactNumber = '$employer_contact',
                TypeOfEmployment = '$employment_type',
                Occupation = '$occupation',
                SalaryIncome = '$salary_income',
                AdditionalIncome = '$additional_income'
                WHERE EmploymentID = $employment_id";
    } else {
        // Insert new employment
        $sql = "INSERT INTO demployment (DebtorID, EmployerName, EmployerContactNumber, TypeOfEmployment, Occupation, SalaryIncome, AdditionalIncome) 
                VALUES ('$debtor_id', '$employer_name', '$employer_contact', '$employment_type', '$occupation', '$salary_income', '$additional_income')";
    }

    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?message=Employment details saved successfully");
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

// Delete Employment
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $sql = "DELETE FROM demployment WHERE EmploymentID = $id";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?message=Employment details deleted successfully");
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

// Edit Employment - Load data
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $result = $conn->query("SELECT * FROM demployment WHERE EmploymentID = $id");
    $employment = $result->fetch_assoc();
    
    // Redirect to form with data
    header("Location: index.php?edit_employment=$id");
}

// Copy Employment
if (isset($_GET['copy'])) {
    $id = $_GET['copy'];
    $result = $conn->query("SELECT * FROM demployment WHERE EmploymentID = $id");
    $employment = $result->fetch_assoc();
    
    // Insert as new record without the ID
    $sql = "INSERT INTO demployment (DebtorID, EmployerName, EmployerContactNumber, TypeOfEmployment, Occupation, SalaryIncome, AdditionalIncome) 
            VALUES ('{$employment['DebtorID']}', '{$employment['EmployerName']}', '{$employment['EmployerContactNumber']}', '{$employment['TypeOfEmployment']}', '{$employment['Occupation']}', '{$employment['SalaryIncome']}', '{$employment['AdditionalIncome']}')";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?message=Employment details copied successfully");
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

$conn->close();
?>