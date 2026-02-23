<?php
// Include config file
require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $customer_name = trim($_POST['customer_name']);
    $customer_phone = trim($_POST['customer_phone']);

    // Validate if customer exists
    $sql = "SELECT id FROM customers WHERE name = ? AND phone = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "ss", $customer_name, $customer_phone);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $customer_id);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
    }

    // Return response
    if (empty($customer_id)) {
        echo "not_found";
    } else {
        echo "found";
    }
}

// Close connection
mysqli_close($link);
?>
