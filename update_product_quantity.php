<?php
require_once "config.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = $_POST['customer_id'];
    $product_name = $_POST['product_name'];
    $new_quantity = $_POST['new_quantity'];

    // Update the quantity in new_product_sale
    $update_query = "UPDATE new_product_sale SET quantity = ? WHERE customer_id = ? AND product_name = ?";
    $stmt = mysqli_prepare($link, $update_query);
    mysqli_stmt_bind_param($stmt, 'iis', $new_quantity, $customer_id, $product_name);

    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['success' => true, 'message' => 'Quantity updated successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update quantity.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
