
<?php
// delete_product.php

// Database connection code here
require 'config.php'; // Ensure you include your database connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['product_name'])) {
        $product_name = trim($_POST['product_name']); // Get and trim the product name

        // Prepare the delete statement using mysqli
        $stmt = $link->prepare("DELETE FROM new_products WHERE product_name = ?");
        
        // Bind the parameter (s means string)
        $stmt->bind_param('s', $product_name);

        // Execute the statement
        if ($stmt->execute()) {
            // Redirect or display success message
            header('Location: home.php'); // Change to your redirect page
            exit;
        } else {
            // Handle error
            echo "Error deleting product.";
        }

        // Close the statement
        $stmt->close();
    }
}

// Close the database connection if necessary
$link->close();
?>
