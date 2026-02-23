<?php
require_once 'config.php';
session_start(); // Start the session to access session variables

if (isset($_SESSION['username']) && isset($_GET['search'])) {
    $username = $_SESSION['username']; // Get the logged-in user's username from the session

    // Fetch company_id from the users table for the logged-in user's username
    $company_id_query = "SELECT company_id FROM users WHERE username = ?";
    if ($stmt = mysqli_prepare($link, $company_id_query)) {
        mysqli_stmt_bind_param($stmt, 's', $username); // Bind the username
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $company_id);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
    }

    if (!isset($company_id)) {
        echo json_encode([]); // Return empty array if company_id is not found
        exit();
    }

    // Fetch product names and quantities from new_products where company_id matches and product_name matches the search term
    $search_term = $_GET['search'];
    $product_query = "SELECT product_name, quantity FROM new_products WHERE company_id = ? AND product_name LIKE CONCAT('%', ?, '%')";
    if ($stmt = mysqli_prepare($link, $product_query)) {
        mysqli_stmt_bind_param($stmt, 'is', $company_id, $search_term); // Bind company_id and search term
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $products = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $products[] = [
                'product_name' => $row['product_name'],
                'quantity' => $row['quantity']
            ];
        }

        echo json_encode($products); // Return JSON-encoded product names with quantities
    } else {
        echo json_encode([]); // Return empty array if query fails
    }
} else {
    echo json_encode([]); // Return empty array if no search term is set or user is not logged in
}
?>
