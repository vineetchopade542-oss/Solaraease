<?php
$servername = "localhost"; // Change if needed
$username = "user"; // MySQL username
$password = "user@solarease"; // MySQL password
$dbname = "solarease"; // Your database name

// Create connection
$link = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($link->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


?>
