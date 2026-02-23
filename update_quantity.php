<?php
// Include database connection
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_name = $_POST['product_name'];
    $total_quantity = $_POST['total_quantity'];
    $form_company_id = $_POST['company_id'];  // Fetch the company_id from the form submission

    // Update the quantity in the database where product_name and company_id match
    $stmt = $link->prepare("UPDATE new_products SET quantity = ? WHERE product_name = ? AND company_id = ?");
    $stmt->bind_param("isi", $total_quantity, $product_name, $form_company_id); // Use $form_company_id directly

    if ($stmt->execute()) {
        // Check if HTTP_REFERER is set to redirect to the previous page
        if (isset($_SERVER['HTTP_REFERER'])) {
            header("Location: " . $_SERVER['HTTP_REFERER'] . "?success=Quantity updated successfully");
        } else {
            // Fallback if the referer is not available
            header("Location: inventory.php?success=Quantity updated successfully");
        }
        exit;
    } else {
        // Handle error and redirect with an error message
        if (isset($_SERVER['HTTP_REFERER'])) {
            header("Location: " . $_SERVER['HTTP_REFERER'] . "?error=Failed to update quantity");
        } else {
            // Fallback if the referer is not available
            header("Location: inventory.php?error=Failed to update quantity");
        }
        exit;
    }

    // Close prepared statements
    $stmt->close();
}
?>
