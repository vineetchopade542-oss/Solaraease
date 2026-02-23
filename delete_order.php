<?php
session_start(); // Start the session

// Define allowed roles for this page (e.g., 'admin' and 'manager')
$allowed_roles = ['admin', 'manager']; // Adjust roles as needed

// Check if the user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php"); // Redirect to login page if not logged in
    exit();
}

// Check if the user's role is set in session and if it matches one of the allowed roles
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
    echo "Error, " . htmlspecialchars($_SESSION['role']) . "! You Dont have access to this page.";
    exit();
}


?>

<?php


// Include config file
require_once "config.php";

// Check if the serial number and customer_id are provided via POST
if (isset($_POST['serial']) && isset($_POST['customer_id'])) {
    $serial = $_POST['serial'];
    $customer_id = $_POST['customer_id'];

    // Start a transaction to ensure all queries succeed or fail together
    mysqli_begin_transaction($link);

    try {
        // Prepare a DELETE query to remove the order from the orders table
        $delete_order_query = "DELETE FROM orders WHERE product_serial = ? AND customer_id = ?";
        if ($stmt = mysqli_prepare($link, $delete_order_query)) {
            mysqli_stmt_bind_param($stmt, "si", $serial, $customer_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } else {
            throw new Exception("Error deleting the order.");
        }

        // Fetch the product details from the products table
        $fetch_product_query = "SELECT company_id, date_of_manufacture, serial_number, company_name, capacity, product_type, inward_date,vendor_code FROM products WHERE serial_number = ?";
        if ($stmt = mysqli_prepare($link, $fetch_product_query)) {
            mysqli_stmt_bind_param($stmt, "s", $serial);
            mysqli_stmt_execute($stmt);
            $product_result = mysqli_stmt_get_result($stmt);
            $product_data = mysqli_fetch_assoc($product_result);
            mysqli_stmt_close($stmt);

            if ($product_data) {
                // Insert the product into the inventory table
                $insert_inventory_query = "INSERT INTO inventory (company_id, date_of_manufacture, serial_number, company_name, capacity, product_type, inward_date,vendor_code) 
                                           VALUES (?, ?, ?, ?, ?, ?,?,?)";
                if ($stmt = mysqli_prepare($link, $insert_inventory_query)) {
                    mysqli_stmt_bind_param($stmt, "ssssssss", $product_data['company_id'],  $product_data['date_of_manufacture'], 
                    
                    $product_data['serial_number'], 
                                                      $product_data['company_name'], $product_data['capacity'], 
                                                      $product_data['product_type'], $product_data['inward_date'],$product_data['vendor_code']);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                } else {
                    throw new Exception("Error inserting into inventory.");
                }

                // Remove the product from the products table
                $delete_product_query = "DELETE FROM products WHERE serial_number = ?";
                if ($stmt = mysqli_prepare($link, $delete_product_query)) {
                    mysqli_stmt_bind_param($stmt, "s", $serial);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                } else {
                    throw new Exception("Error deleting the product.");
                }
            } else {
                throw new Exception("Product not found.");
            }
        } else {
            throw new Exception("Error fetching product details.");
        }

        // If all queries succeeded, commit the transaction
        mysqli_commit($link);

        // Redirect back to the customer details page with the updated orders list
        header("Location: order_detail.php?id=" . $customer_id);
        exit();

    } catch (Exception $e) {
        // If any query failed, rollback the transaction
        mysqli_rollback($link);
        echo "Failed to remove order and update inventory: " . $e->getMessage();
    }
}

// Close the database connection
mysqli_close($link);
?>
