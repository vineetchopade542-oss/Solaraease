<?php

// Include config file
require_once "config.php";

// Check if serial numbers and customer_id are provided via POST
if (isset($_POST['serial']) && isset($_POST['customer_id'])) {
    $serials = explode(',', $_POST['serial']); // Split comma-separated serial numbers into an array
    $customer_id = $_POST['customer_id'];

    // Start a transaction to ensure all queries succeed or fail together
    mysqli_begin_transaction($link);

    try {
        foreach ($serials as $serial) {
            $serial = trim($serial); // Trim whitespace from each serial number

            // Prepare a DELETE query to remove the order from the orders table
            $delete_order_query = "DELETE FROM orders WHERE product_serial = ?";
            if ($stmt = mysqli_prepare($link, $delete_order_query)) {
                mysqli_stmt_bind_param($stmt, "s", $serial);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } else {
                throw new Exception("Error deleting the order for serial number: $serial.");
            }

            // Fetch the product details from the products table
            $fetch_product_query = "SELECT company_id, date_of_manufacture, serial_number, company_name, capacity, product_type, inward_date, vendor_code FROM products WHERE serial_number = ?";
            if ($stmt = mysqli_prepare($link, $fetch_product_query)) {
                mysqli_stmt_bind_param($stmt, "s", $serial);
                mysqli_stmt_execute($stmt);
                $product_result = mysqli_stmt_get_result($stmt);
                $product_data = mysqli_fetch_assoc($product_result);
                mysqli_stmt_close($stmt);

                if ($product_data) {
                    // Insert the product into the inventory table
                    $insert_inventory_query = "INSERT INTO inventory (company_id, date_of_manufacture, serial_number, company_name, capacity, product_type, inward_date, vendor_code) 
                                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    if ($stmt = mysqli_prepare($link, $insert_inventory_query)) {
                        mysqli_stmt_bind_param(
                            $stmt,
                            "ssssssss",
                            $product_data['company_id'],
                            $product_data['date_of_manufacture'],
                            $product_data['serial_number'],
                            $product_data['company_name'],
                            $product_data['capacity'],
                            $product_data['product_type'],
                            $product_data['inward_date'],
                            $product_data['vendor_code']
                        );
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    } else {
                        throw new Exception("Error inserting into inventory for serial number: $serial.");
                    }

                    // Remove the product from the products table
                    $delete_product_query = "DELETE FROM products WHERE serial_number = ?";
                    if ($stmt = mysqli_prepare($link, $delete_product_query)) {
                        mysqli_stmt_bind_param($stmt, "s", $serial);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    } else {
                        throw new Exception("Error deleting the product for serial number: $serial.");
                    }
                } else {
                    throw new Exception("Product not found for serial number: $serial.");
                }
            } else {
                throw new Exception("Error fetching product details for serial number: $serial.");
            }
        }

        // If all queries succeeded, commit the transaction
        mysqli_commit($link);

        // Redirect back to the customer details page with the updated orders list
        header("Location: order_detail_retailer.php?id=" . $customer_id);
        exit(); // Ensure no further code is executed after the redirect

    } catch (Exception $e) {
        // If any query failed, rollback the transaction
        mysqli_rollback($link);
        echo "Failed to remove orders and update inventory: " . $e->getMessage();
    }
}

// Close the database connection
mysqli_close($link);
?>
