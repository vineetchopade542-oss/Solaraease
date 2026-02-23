<?php
session_start(); // Start the session

// Check if the user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php"); // Redirect to login page if not logged in
    exit();
}

// Include config file
require_once "config.php";

// Check if the necessary data is received from the form
if (isset($_POST['customer_id'], $_POST['status_type'], $_POST['new_status'])) {
    $customer_id = $_POST['customer_id'];
    $status_type = $_POST['status_type'];
    $new_status = $_POST['new_status'];

    // Update the status in the database
    if ($status_type == 'application') {
        $update_query = "UPDATE customers SET application_status = ? WHERE id = ?";
    } elseif ($status_type == 'dispatch') {
        $update_query = "UPDATE customers SET dispatch_status = ? WHERE id = ?";
    } elseif ($status_type == 'installation') {
        $update_query = "UPDATE customers SET installation_status = ? WHERE id = ?";
    } else {
        // Invalid status type, redirect back to customers list
        header("Location: view_customers.php");
        exit();
    }

    // Prepare and execute the query
    $stmt = mysqli_prepare($link, $update_query);
    mysqli_stmt_bind_param($stmt, 'si', $new_status, $customer_id);

    if (mysqli_stmt_execute($stmt)) {
        // Redirect back to the customer details page after updating status
        header("Location: order_detail.php?id=" . $customer_id);
    } else {
        // Error occurred, display an error message
        echo "Error updating status. Please try again later.";
    }

    // Close the statement and the connection
    mysqli_stmt_close($stmt);
    mysqli_close($link);
} else {
    // If necessary fields are not set, redirect to the customers list page
    header("Location: order_detail.php");
    exit();
}
?>
