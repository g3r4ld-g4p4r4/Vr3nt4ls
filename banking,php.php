<?php
include 'config.php';

if (isset($_POST['save_banking'])) {
    $banking_id = $_POST['banking_id'];
    $debtor_id = $_POST['debtor_id'];
    $bank_name = $_POST['bank_name'];
    $account_type = $_POST['account_type'];
    $bank_branch = $_POST['bank_branch'];
    $account_number = $_POST['account_number'];

    if ($banking_id) {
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

    if ($conn->query($sql) === TRUE) {
        header("Location: index.php?tab=banking&message=Banking details saved");
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

// Similar delete, edit, copy functions for banking details

$conn->close();
?>