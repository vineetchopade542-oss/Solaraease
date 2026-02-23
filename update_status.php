<?php
session_start(); // Start the session

// Check if the user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php"); // Redirect to login page if not logged in
    exit();
}

// Include config file
require_once "config.php";

// Initialize variables
$status = "";
$customer_id = "";
$customer_name = "";
$customer_phone = "";

// Check if customer_id is provided and status update form is submitted
if (isset($_GET['customer_id'])) {
    $customer_id = $_GET['customer_id'];

    // Fetch the current status, name, and phone for the customer
    $status_query = "SELECT installation_status, name, phone FROM customers WHERE id = ?";
    $stmt = mysqli_prepare($link, $status_query);
    mysqli_stmt_bind_param($stmt, 'i', $customer_id);
    mysqli_stmt_execute($stmt);
    $status_result = mysqli_stmt_get_result($stmt);
    $customer_data = mysqli_fetch_assoc($status_result);

    // Store the current values
    $current_status = $customer_data['installation_status'];
    $customer_name = $customer_data['name'];
    $customer_phone = $customer_data['phone'];

    // Check if the form was submitted to update the status
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Get the selected status from the form
        $status = $_POST['status'];

        // Update the status in the database
        $update_query = "UPDATE customers SET installation_status = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($link, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'si', $status, $customer_id);

        if (mysqli_stmt_execute($update_stmt)) {
            // Redirect back to the customer details page after update
            header("Location: order_detail.php?id=" . $customer_id);
            exit();
        } else {
            echo "Error updating record: " . mysqli_error($link);
        }

        // Close the statement
        mysqli_stmt_close($update_stmt);
    }

    // Close the statement
    mysqli_stmt_close($stmt);
} else {
    // If no customer id is provided, redirect to the customers list page
    header("Location: order_detail.php");
    exit();
}

// Close the database connection
mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="en">
<head>
     <link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jindal Renewables - Update Status</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f2f5;
            color: #333;
            padding: 10px;
        }

        .wrapper {
            width: 100%;
            margin: 0 auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 25px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        h4 {
            color: #007bff;
        }

        .form-group {
            margin-top: 20px;
        }

        .btn {
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 500;
            padding: 10px 20px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
    </style>
</head>
<body>
<div class="wrapper">
    <h4>Update Customer Status</h4>
    <p>Customer: <strong><?php echo htmlspecialchars($customer_name); ?></strong></p>
    <p>Phone: <strong><?php echo htmlspecialchars($customer_phone); ?></strong></p>
    <p>Current Status: <strong><?php echo htmlspecialchars($current_status); ?></strong></p>

    <form action="update_status.php?customer_id=<?php echo htmlspecialchars($customer_id); ?>" method="post">
        <div class="form-group">
            <label for="status">Select New Status</label>
            <select id="status" name="status" class="form-control">
                 <option value="Dispatched" <?php if ($current_status == "Dispatched") echo "selected"; ?>>Dispatched</option>
                <option value="Installation in Progress" <?php if ($current_status == "Installation in Progress") echo "selected"; ?>>Installation in Progress</option>
                <option value="Installation Complete" <?php if ($current_status == "Installation Complete") echo "selected"; ?>>Installation Complete</option>
                
            </select>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary" style="width:275px; margin-top:5px;">Update Status</button>
            <a href="order_detail.php?id=<?php echo htmlspecialchars($customer_id); ?>" class="btn btn-secondary" style="width:275px; margin-top:5px;">Cancel</a>
        </div>
    </form>
</div>
</body>
</html>
