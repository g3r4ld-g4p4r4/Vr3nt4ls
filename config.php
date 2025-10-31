<?php
$servername = "127.0.0.1";
$username = "root"; // Change if different
$password = ""; // Change if different
$dbname = "callcenter";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>