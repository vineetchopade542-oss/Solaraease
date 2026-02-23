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
    echo "Error, " . htmlspecialchars($_SESSION['role']) . "! You don't have access to this page.";
    exit();
}

require_once "config.php";

// Fetch the logged-in user's company_id using their username
if (isset($_SESSION['username'])) {
    $username = $_SESSION['username'];

    $company_query = "SELECT company_id FROM users WHERE username = ?";
    $company_stmt = mysqli_prepare($link, $company_query);
    mysqli_stmt_bind_param($company_stmt, 's', $username);
    mysqli_stmt_execute($company_stmt);
    mysqli_stmt_bind_result($company_stmt, $company_id);
    mysqli_stmt_fetch($company_stmt);
    mysqli_stmt_close($company_stmt);

    // If no company_id is found, handle the error
    if (!isset($company_id)) {
        echo json_encode(['success' => false, 'message' => 'Failed to fetch company ID.']);
        exit();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = $_POST['customer_id'];
    $product_name = $_POST['product_name'];

    // First, retrieve the current quantity from new_product_sale
    $quantity_query = "SELECT quantity FROM new_product_sale WHERE customer_id = ? AND product_name = ? AND company_id = ?";
    $quantity_stmt = mysqli_prepare($link, $quantity_query);
    mysqli_stmt_bind_param($quantity_stmt, 'isi', $customer_id, $product_name, $company_id);
    mysqli_stmt_execute($quantity_stmt);
    mysqli_stmt_bind_result($quantity_stmt, $sold_quantity);
    mysqli_stmt_fetch($quantity_stmt);
    mysqli_stmt_close($quantity_stmt);

    // Delete the product from new_product_sale
    $delete_query = "DELETE FROM new_product_sale WHERE customer_id = ? AND product_name = ? AND company_id = ?";
    $stmt = mysqli_prepare($link, $delete_query);
    mysqli_stmt_bind_param($stmt, 'isi', $customer_id, $product_name, $company_id);

    if (mysqli_stmt_execute($stmt)) {
        // Update the quantity in new_products
        if ($sold_quantity) { // Check if there was a sold quantity
            $update_query = "UPDATE new_products SET quantity = quantity + ? WHERE product_name = ? AND company_id = ?";
            $update_stmt = mysqli_prepare($link, $update_query);
            mysqli_stmt_bind_param($update_stmt, 'isi', $sold_quantity, $product_name, $company_id);
            mysqli_stmt_execute($update_stmt);
            mysqli_stmt_close($update_stmt);
        }

        // Redirect back with a success message and customer ID
        header("Location: order_detail.php?id=" . urlencode($customer_id) . "&message=" . urlencode("Product deleted successfully and quantity updated."));
        exit();
    } else {
        // Handle the error (you can also log it)
        echo json_encode(['success' => false, 'message' => 'Failed to delete product.']);
        exit(); // Make sure to exit to prevent further code execution
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

?>
