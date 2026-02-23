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

// Check if customer_id is provided via POST
if (isset($_POST['customer_id'])) {
    $customer_id = $_POST['customer_id'];

    // Start a transaction to ensure all queries succeed or fail together
    mysqli_begin_transaction($link);

    try {
        // Fetch all product serial numbers for the given customer
        $fetch_order_query = "SELECT o.product_serial, p.date_of_manufacture, p.serial_number, p.company_name, p.capacity, p.product_type, p.inward_date
                              FROM orders o
                              JOIN products p ON o.product_serial = p.serial_number
                              WHERE o.customer_id = ?";
        if ($stmt = mysqli_prepare($link, $fetch_order_query)) {
            mysqli_stmt_bind_param($stmt, "i", $customer_id);
            mysqli_stmt_execute($stmt);
            $order_result = mysqli_stmt_get_result($stmt);

            // Move each product from orders to inventory
            while ($product_data = mysqli_fetch_assoc($order_result)) {
                // Insert into inventory
                $insert_inventory_query = "INSERT INTO inventory (date_of_manufacture, serial_number, company_name, capacity, product_type, inward_date)
                                           VALUES (?, ?, ?, ?, ?, ?)";
                if ($stmt_insert = mysqli_prepare($link, $insert_inventory_query)) {
                    mysqli_stmt_bind_param($stmt_insert, "ssssss", $product_data['date_of_manufacture'], $product_data['serial_number'], 
                                                        $product_data['company_name'], $product_data['capacity'], 
                                                        $product_data['product_type'], $product_data['inward_date']);
                    mysqli_stmt_execute($stmt_insert);
                    mysqli_stmt_close($stmt_insert);
                } else {
                    throw new Exception("Error inserting into inventory.");
                }

                // Remove the product from the products table
                $delete_product_query = "DELETE FROM products WHERE serial_number = ?";
                if ($stmt_delete = mysqli_prepare($link, $delete_product_query)) {
                    mysqli_stmt_bind_param($stmt_delete, "s", $product_data['serial_number']);
                    mysqli_stmt_execute($stmt_delete);
                    mysqli_stmt_close($stmt_delete);
                } else {
                    throw new Exception("Error deleting product from products.");
                }
            }
            mysqli_stmt_close($stmt);

            // Delete all orders for the customer from the orders table
            $delete_order_query = "DELETE FROM orders WHERE customer_id = ?";
            if ($stmt_delete_orders = mysqli_prepare($link, $delete_order_query)) {
                mysqli_stmt_bind_param($stmt_delete_orders, "i", $customer_id);
                mysqli_stmt_execute($stmt_delete_orders);
                mysqli_stmt_close($stmt_delete_orders);
            } else {
                throw new Exception("Error deleting orders.");
            }

            // Commit the transaction
            mysqli_commit($link);

            // Redirect back to the customer details page
            header("Location: view_orders.php?id=" . $customer_id);
            exit();

        } else {
            throw new Exception("Error fetching customer orders.");
        }

    } catch (Exception $e) {
        // Rollback the transaction in case of error
        mysqli_rollback($link);
        echo "Failed to delete all orders and update inventory: " . $e->getMessage();
    }
}

// Close the database connection
mysqli_close($link);
?>
