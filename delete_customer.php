<?php
session_start(); // Start the session

// Define allowed roles for this page (e.g., 'admin' and 'manager')
$allowed_roles = ['admin', 'manager', 'employee']; // Adjust roles as needed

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

// Check if the id parameter is set
if (isset($_GET["id"]) && !empty($_GET["id"])) {
    $id = trim($_GET["id"]);

    // Prepare a delete statement
    $sql = "DELETE FROM customers WHERE id = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $id);
        
        // Assuming session is started and role is stored in $_SESSION['role']
        if (mysqli_stmt_execute($stmt)) {
            // Check the logged-in user's role
            if (isset($_SESSION['role']) && $_SESSION['role'] == 'employee') {
                // Redirect to the employee-specific view customers page
                header("Location: view_customers_employee.php");
            } else {
                // Redirect to the general view customers page
                header("Location: view_customers.php");
            }
            exit();
        } else {
            echo "Something went wrong. Please try again later.";
        }

        mysqli_stmt_close($stmt);
    }
}

// Close connection
mysqli_close($link);
?>
