
<?php

$host = "localhost";
$username = "root";
$password = "";
$database = "internconnect_db";

// Create database connection
$conn = new mysqli(
    $host,
    $username,
    $password,
    $database
);

// Check connection
if ($conn->connect_error) {
    throw new Exception(
        "Database connection failed."
    );
}

// Set character encoding
$conn->set_charset("utf8mb4");

?>
