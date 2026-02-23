<?php
session_start(); // Start the session

// Check if the user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php"); // Redirect to login page if not logged in
    exit();
}

// Include config file
require_once "config.php";

// Initialize variables
$status = "";
$customer_id = "";
$customer_name = "";
$customer_phone = "";

// Check if customer_id is provided and status update form is submitted
if (isset($_GET['customer_id'])) {
    $customer_id = $_GET['customer_id'];

    // Fetch the current status, name, and phone for the customer
    $status_query = "SELECT installation_status, name, phone FROM customers WHERE id = ?";
    $stmt = mysqli_prepare($link, $status_query);
    mysqli_stmt_bind_param($stmt, 'i', $customer_id);
    mysqli_stmt_execute($stmt);
    $status_result = mysqli_stmt_get_result($stmt);
    $customer_data = mysqli_fetch_assoc($status_result);

    // Store the current values
    $current_status = $customer_data['installation_status'];
    $customer_name = $customer_data['name'];
    $customer_phone = $customer_data['phone'];

    // Check if the form was submitted to update the status
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Get the selected status from the form
        $status = $_POST['status'];

        // Update the status in the database
        $update_query = "UPDATE customers SET installation_status = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($link, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'si', $status, $customer_id);

        if (mysqli_stmt_execute($update_stmt)) {
            // Redirect back to the customer details page after update
            header("Location: order_detail.php?id=" . $customer_id);
            exit();
        } else {
            echo "Error updating record: " . mysqli_error($link);
        }

        // Close the statement
        mysqli_stmt_close($update_stmt);
    }

    // Close the statement
    mysqli_stmt_close($stmt);
} else {
    // If no customer id is provided, redirect to the customers list page
    header("Location: order_detail.php");
    exit();
}

// Close the database connection
mysqli_close($link);
?>
