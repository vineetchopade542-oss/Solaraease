<?php
require_once "config.php";
session_start(); // Start the session to access logged-in user information

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_name = trim($_POST['product_name']); // Trim whitespace
    $quantity = $_POST['quantity'];
    $customer_id = $_POST['customer_id'];

    error_log("POST data: " . print_r($_POST, true)); // Log POST data
    error_log("Checking for product: " . $product_name); // Log for debugging

    // Fetch company_id for the logged-in user's username
    $username = $_SESSION['username'];
    $company_id_query = "SELECT company_id FROM users WHERE username = ?";
    $company_id = null;

    if ($stmt = mysqli_prepare($link, $company_id_query)) {
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $company_id);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
    }

    if (!$company_id) {
        echo json_encode(['success' => false, 'message' => 'Unable to fetch company ID.']);
        exit();
    }

    // Check if the product exists in new_products table and belongs to the same company
    $product_check_query = "SELECT * FROM new_products WHERE LOWER(product_name) = LOWER(?) AND company_id = ?";
    $stmt = mysqli_prepare($link, $product_check_query);
    mysqli_stmt_bind_param($stmt, 'si', $product_name, $company_id);
    mysqli_stmt_execute($stmt);
    $product_result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($product_result) > 0) {
        $product_data = mysqli_fetch_assoc($product_result);

        // Check if there's enough quantity available
        if ($product_data['quantity'] >= $quantity) {
            // Check if the product already exists in new_product_sale for the given customer and company
            $sale_check_query = "SELECT * FROM new_product_sale WHERE customer_id = ? AND product_name = ? AND company_id = ?";
            $sale_stmt = mysqli_prepare($link, $sale_check_query);
            mysqli_stmt_bind_param($sale_stmt, 'isi', $customer_id, $product_name, $company_id);
            mysqli_stmt_execute($sale_stmt);
            $sale_result = mysqli_stmt_get_result($sale_stmt);

            if (mysqli_num_rows($sale_result) > 0) {
                // If the product already exists, update the quantity
                $sale_data = mysqli_fetch_assoc($sale_result);
                $new_quantity = $sale_data['quantity'] + $quantity; // Update quantity by adding

                $update_sale_query = "UPDATE new_product_sale SET quantity = ? WHERE customer_id = ? AND product_name = ? AND company_id = ?";
                $update_sale_stmt = mysqli_prepare($link, $update_sale_query);
                mysqli_stmt_bind_param($update_sale_stmt, 'iisi', $new_quantity, $customer_id, $product_name, $company_id);

                if (mysqli_stmt_execute($update_sale_stmt)) {
                    // Update quantity in new_products
                    $new_product_quantity = $product_data['quantity'] - $quantity;
                    $update_query = "UPDATE new_products SET quantity = ? WHERE product_name = ? AND company_id = ?";
                    $update_stmt = mysqli_prepare($link, $update_query);
                    mysqli_stmt_bind_param($update_stmt, 'isi', $new_product_quantity, $product_name, $company_id);
                    mysqli_stmt_execute($update_stmt);

                    echo json_encode(['success' => true, 'message' => 'Quantity updated successfully.']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to update product quantity in sale.']);
                }
            } else {
                // If it does not exist, insert into new_product_sale
                $insert_query = "INSERT INTO new_product_sale (customer_id, product_name, quantity, company_id) VALUES (?, ?, ?, ?)";
                $insert_stmt = mysqli_prepare($link, $insert_query);
                mysqli_stmt_bind_param($insert_stmt, 'isii', $customer_id, $product_name, $quantity, $company_id);

                if (mysqli_stmt_execute($insert_stmt)) {
                    // Update quantity in new_products
                    $new_product_quantity = $product_data['quantity'] - $quantity;
                    $update_query = "UPDATE new_products SET quantity = ? WHERE product_name = ? AND company_id = ?";
                    $update_stmt = mysqli_prepare($link, $update_query);
                    mysqli_stmt_bind_param($update_stmt, 'isi', $new_product_quantity, $product_name, $company_id);
                    mysqli_stmt_execute($update_stmt);

                    echo json_encode(['success' => true, 'message' => 'Product added to sale successfully.']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to add product to sale.']);
                }
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Not enough quantity available.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Product does not exist in the inventory for this company.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
