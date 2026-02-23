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

// Check if serial number is provided
if (isset($_GET["serial"]) && !empty(trim($_GET["serial"]))) {
    $serial = trim($_GET["serial"]);

    // Fetch product details
    $sql = "SELECT * FROM products WHERE serial_number = ?";
    
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $serial);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            // Product details found
            $product_type = htmlspecialchars($row['product_type']);
            $serial_number = htmlspecialchars($row['serial_number']);
            $purchase_date = htmlspecialchars($row['purchase_date']);
            $manufacturer_name = htmlspecialchars($row['manufacturer_name']);
            $manufacturer_phone = htmlspecialchars($row['manufacturer_phone']);
            $manufacturer_location = htmlspecialchars($row['manufacturer_location']);

            // Fetch other fields as needed
        } else {
            // No product found
            $error_msg = "No product found with this serial number.";
        }
        
        mysqli_stmt_close($stmt);
    }
} else {
    $error_msg = "No serial number provided.";
}

// Close connection
mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-SSV6H8B2BK"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-SSV6H8B2BK');
</script>
<link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
    <title>SolarEase | Solar CRM</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .wrapper {
            width: 80%;
            margin: 0 auto;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        h2 {
            margin-bottom: 20px;
        }
        .no-data {
            color: red;
            margin-top: 20px;
        }
        .search-form {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            margin-bottom: 20px;
        }
        .search-form input {
            width: 300px;
            margin-right: 10px;
        }
        .search-form .btn-info {
            padding: 5px 10px;
        }
        .actions-btns {
            margin-top: 20px;
            display: flex;
            justify-content: flex-start;
        }
        .actions-btns a {
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="wrapper">
    
    <br>
        <h2>Product Details</h2>
        
        <?php if (isset($error_msg)): ?>
            <div class="alert alert-danger"><?php echo $error_msg; ?></div>
        <?php else: ?>
            <ul>
                <li><strong>Product Type:</strong> <?php echo $product_type; ?></li>
                <li><strong>Serial Number:</strong> <?php echo $serial_number; ?></li>
                <li><strong>Purchase date:</strong> <?php echo $purchase_date; ?></li>
                <li><strong>Manufacturer name:</strong> <?php echo $manufacturer_name; ?></li>
                <li><strong>Manufacturer phone:</strong> <?php echo $manufacturer_phone; ?></li>
                <li><strong>Manufacturer location:</strong> <?php echo $manufacturer_location; ?></li>
                <!-- Add more product details here -->
            </ul>
        <?php endif; ?>
        
        <a href="view_orders.php" class="btn btn-secondary">Back to Orders</a>
    </div>
</body>
</html>
