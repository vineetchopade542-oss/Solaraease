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

// Include config file
require_once "config.php";

// Initialize variables
$success_msg = "";
$error_msg = "";

// Bulk deletion logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['selected_ids'])) {
    $selected_ids = $_POST['selected_ids'];
    $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
    $sql = "DELETE FROM inventory WHERE id IN ($placeholders)";

    if ($stmt = mysqli_prepare($link, $sql)) {
        // Dynamically bind the array of selected IDs
        mysqli_stmt_bind_param($stmt, str_repeat('i', count($selected_ids)), ...$selected_ids);

        // Attempt to execute the prepared statement
        if (mysqli_stmt_execute($stmt)) {
            $success_msg = "Selected products deleted successfully!";
              header("Location: " . $_SERVER['HTTP_REFERER']);
    
        } else {
            $error_msg = "Error deleting selected products. Please try again later.";
        }
        mysqli_stmt_close($stmt);
    }
} elseif (isset($_GET['id']) && !empty(trim($_GET['id']))) {
    // Individual item deletion logic
    $product_id = trim($_GET['id']);

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $sql = "DELETE FROM inventory WHERE id = ?";
        
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $product_id);
            if (mysqli_stmt_execute($stmt)) {
                $success_msg = "Product deleted successfully!";
                 header("Location: " . $_SERVER['HTTP_REFERER']);
                exit;
            } else {
                $error_msg = "Error deleting product. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        }
    }
} else {
    $error_msg = "No product ID provided.";
}

// Ensure the connection is only closed once
if (isset($link) && $link) {
    mysqli_close($link);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
    <title>Jindal Renewables - Delete Product</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <h2>Delete Product</h2>

        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
            <a href="inventory.php" class="btn btn-secondary">Back to Products</a>
        <?php elseif (!empty($error_msg)): ?>
            <div class="alert alert-danger"><?php echo $error_msg; ?></div>
            <a href="inventory.php" class="btn btn-secondary">Back to Products</a>
        <?php elseif (isset($product_id)): ?>
            <!-- Confirmation Form for Individual Deletion -->
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . "?id=" . $product_id); ?>" method="post">
                <div class="alert alert-warning">
                    Are you sure you want to delete this product?
                </div>
                <button type="submit" class="btn btn-danger">Yes, Delete</button>
                <a href="inventory.php" class="btn btn-secondary">Cancel</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
