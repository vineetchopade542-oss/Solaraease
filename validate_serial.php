<?php
// Include config file
require_once "config.php";

// Check if a serial number is sent via POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $serial = trim($_POST["serial"]);

    // Check if the serial number exists in the products table
    $sql = "SELECT id FROM products WHERE serial_number = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $serial);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        // If the serial number is found
        if (mysqli_stmt_num_rows($stmt) > 0) {
            echo "valid";
        } else {
            echo "invalid";
        }

        mysqli_stmt_close($stmt);
    }
}

// Close connection
mysqli_close($link);
?>
