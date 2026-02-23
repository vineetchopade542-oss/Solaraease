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

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define variables and initialize with empty values
$serial_number = $product_type = $date_of_manufacture = $company_name = $capacity = $inward_date = $vendor_code = $remark = "";
$id = 0;
$success_message = $error_message = "";

// Fetch logged-in user's company_id from the users table
$logged_in_user = $_SESSION['username']; // Adjust to the correct session variable for logged-in user
$company_id = null;

$sql_company_id = "SELECT company_id FROM users WHERE username = ?";
if ($stmt_company_id = mysqli_prepare($link, $sql_company_id)) {
    mysqli_stmt_bind_param($stmt_company_id, "s", $logged_in_user);
    mysqli_stmt_execute($stmt_company_id);
    $result_company_id = mysqli_stmt_get_result($stmt_company_id);
    $row_company_id = mysqli_fetch_assoc($result_company_id);
    $company_id = $row_company_id['company_id'];
    mysqli_stmt_close($stmt_company_id);
}

// Check if ID is set
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Prepare a select statement to fetch the product details
    $sql = "SELECT * FROM inventory WHERE id = ? AND company_id = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $id, $company_id); // Bind both product ID and company ID
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($row = mysqli_fetch_assoc($result)) {
            // Fetch product details
            $serial_number = $row["serial_number"];
            $product_type = $row["product_type"];
            $date_of_manufacture = $row["date_of_manufacture"];
            $company_name = $row["company_name"];
            $capacity = $row["capacity"];
            $inward_date = $row["inward_date"];
            $vendor_code = $row["vendor_code"];
            $remark = $row["remark"];
        } else {
            // If the product doesn't belong to the logged-in user's company
            echo "<div class='alert alert-danger'>You do not have access to this product.</div>";
            exit();
        }
    }
} else {
    header("location: view.php");
    exit();
}

// Update processing
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the original values for comparison
    $original_serial_number = $serial_number;
    $original_date_of_manufacture = $date_of_manufacture;
    $original_company_name = $company_name;
    $original_capacity = $capacity;
    $original_vendor_code = $vendor_code;
    $original_remark = $remark;

    // Set parameters from the form
    $serial_number = trim($_POST["serial_number"]);
    $date_of_manufacture = trim($_POST["date_of_manufacture"]); // This can be empty
    $company_name = trim($_POST["company_name"]);
    $capacity = trim($_POST["capacity"]);
    $vendor_code = trim($_POST["vendor_code"]);
    $remark = trim($_POST["remark"]);

    // Check if any value was updated
    if ($serial_number === $original_serial_number && $date_of_manufacture === $original_date_of_manufacture && 
        $company_name === $original_company_name && $capacity === $original_capacity && 
        $vendor_code === $original_vendor_code && $remark === $original_remark) {
        $error_message = "No values updated. Please modify some fields.";
    } else {
        // Prepare an update statement
        $sql = "UPDATE inventory SET serial_number=?, date_of_manufacture=?, company_name=?, capacity=?, vendor_code=?, remark=? WHERE id=? AND company_id=?";

        // If date_of_manufacture is empty, set it to NULL
        if (empty($date_of_manufacture)) {
            $date_of_manufacture = null; // Use null for an empty date
        }

        if ($stmt = mysqli_prepare($link, $sql)) {
            // Bind parameters with company_id check
            mysqli_stmt_bind_param($stmt, "ssssssii", $serial_number, $date_of_manufacture, $company_name, $capacity, $vendor_code, $remark, $id, $company_id);

            // Attempt to execute the prepared statement
            if (mysqli_stmt_execute($stmt)) {
                $success_message = "Product updated successfully!";
                // After 3 seconds, redirect to view page
                echo "<script>
                        setTimeout(function(){
                            window.location.href = 'view.php?category=" . urlencode($product_type) . "';
                        },0 );
                      </script>";
            } else {
                echo "<div class='alert alert-danger'>Something went wrong. Please try again later.</div>";
            }
        }
    }
}

// Close connection
mysqli_close($link);

?>



<!DOCTYPE html>
<html lang="en">
<head>
     <link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SolarEase</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f2f5;
            color: #333;
            padding: 10px;
        }

        /* Wrapper card */
        .wrapper {
            width: 100%;
            margin: 0 auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 25px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        h2 {
            font-weight: 500;
            color: #007bff;
        }
        
        .btn {
            margin-top: 10px;
        }
        .alert {
            margin-top: 10px;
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
        <h2>Update Product</h2>

        <!-- Display success or error message -->
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-warning"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $id; ?>" method="post">
            <div class="form-group">
                <label>Serial Number</label>
                <input type="text" name="serial_number" class="form-control" value="<?php echo $serial_number; ?>" required>
            </div>
            <div class="form-group">
                <label>Product Type</label>
                <input type="text" name="product_type" class="form-control" value="<?php echo $product_type; ?>" readonly>
            </div>
            <div class="form-group">
                <label>Date of Manufacture</label>
                <input type="date" name="date_of_manufacture" class="form-control" value="<?php echo $date_of_manufacture; ?>">
            </div>
            <div class="form-group">
                <label>Manufacturer Name</label>
                <input type="text" name="company_name" class="form-control" value="<?php echo $company_name; ?>">
            </div>
            <div class="form-group">
                <label>Capacity</label>
                <input type="text" name="capacity" class="form-control" value="<?php echo $capacity; ?>">
            </div>
            <div class="form-group">
                <label>Inward Date</label>
                <input type="text" name="inward_date" class="form-control" value="<?php echo $inward_date; ?>" readonly>
            </div>
            <div class="form-group">
                <label>Vendor Code</label>
                <input type="text" name="vendor_code" class="form-control" value="<?php echo $vendor_code; ?>">
            </div>
            <div class="form-group">
                <label>Remark</label>
                <input type="text" name="remark" class="form-control" value="<?php echo $remark; ?>" >
            </div>
            <input type="submit" class="btn btn-primary" value="Update" style="width:122px;">
            <a href="view.php?category=<?php echo urlencode($product_type); ?>" class="btn btn-secondary ml-2" style="width:121px;">Back</a>
        </form>
    </div>
</body>
</html>
