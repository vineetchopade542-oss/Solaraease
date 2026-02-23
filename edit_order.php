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
// Include config file
require_once "config.php";

// Initialize variables
$success_msg = "";
$error_msg = "";
$order = null;

// Check if the order ID is provided
if (isset($_GET['id'])) {
    $order_id = $_GET['id'];

    // Fetch the order details
    $sql = "SELECT * FROM orders WHERE id = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($result->num_rows > 0) {
            $order = $result->fetch_assoc();
        } else {
            $error_msg = "Order not found.";
        }
        mysqli_stmt_close($stmt);
    }

    // Check if the form is submitted
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Collect form data
        $customer_id = $order['customer_id'];
        $solar_panel_serial = $_POST['solar_panel_serial'] ?? null;
        $inverter_serial = $_POST['inverter_serial'] ?? null;
        $meter_serial = $_POST['meter_serial'] ?? null;
        $order_date = $_POST['order_date'];
        $order_time = $_POST['order_time'];

        // Update the order
        $sql = "UPDATE orders SET solar_panel_serial = ?, inverter_serial = ?, meter_serial = ?, order_date = ?, order_time = ? WHERE id = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "sssssi", $solar_panel_serial, $inverter_serial, $meter_serial, $order_date, $order_time, $order_id);
            if (mysqli_stmt_execute($stmt)) {
                $success_msg = "Order updated successfully!";
            } else {
                $error_msg = "Error updating order.";
            }
            mysqli_stmt_close($stmt);
        }
    }
} else {
    $error_msg = "No order ID provided.";
}

// Close connection
mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Order</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <h2>Edit Order</h2>

        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <?php if ($order): ?>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . "?id=" . $order_id); ?>" method="post">
                <div class="form-group">
                    <label for="solar_panel_serial">Solar Panel Serial Number</label>
                    <input type="text" name="solar_panel_serial" id="solar_panel_serial" class="form-control" value="<?php echo $order['solar_panel_serial']; ?>">
                </div>
                <div class="form-group">
                    <label for="inverter_serial">Inverter Serial Number</label>
                    <input type="text" name="inverter_serial" id="inverter_serial" class="form-control" value="<?php echo $order['inverter_serial']; ?>">
                </div>
                <div class="form-group">
                    <label for="meter_serial">Meter Serial Number</label>
                    <input type="text" name="meter_serial" id="meter_serial" class="form-control" value="<?php echo $order['meter_serial']; ?>">
                </div>
                <div class="form-group">
                    <label for="order_date">Order Date</label>
                    <input type="date" name="order_date" class="form-control" value="<?php echo $order['order_date']; ?>" required>
                </div>
                <div class="form-group">
                    <label for="order_time">Order Time</label>
                    <input type="time" name="order_time" class="form-control" value="<?php echo $order['order_time']; ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Update Order</button>
                <a href="view_orders.php" class="btn btn-secondary">Cancel</a>
            </form>
        <?php else: ?>
            <p>No order found to edit.</p>
        <?php endif; ?>
    </div>
</body>
</html>
