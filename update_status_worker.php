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
$photo_path = null; // Initialize photo_path to null

// Check if customer_id is provided
if (isset($_GET['customer_id'])) {
    $customer_id = $_GET['customer_id'];

    // Fetch the current status, name, phone, and photo_path for the customer
    $status_query = "SELECT installation_status, name, phone, photo_path FROM customers WHERE id = ?";
    $stmt = mysqli_prepare($link, $status_query);
    mysqli_stmt_bind_param($stmt, 'i', $customer_id);
    mysqli_stmt_execute($stmt);
    $status_result = mysqli_stmt_get_result($stmt);
    $customer_data = mysqli_fetch_assoc($status_result);

    // Store the current values
    $current_status = $customer_data['installation_status'];
    $customer_name = $customer_data['name'];
    $customer_phone = $customer_data['phone'];
    $photo_path = $customer_data['photo_path']; // Retrieve the photo_path

    // Handle photo upload form submission
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['upload_photo'])) {
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $upload_dir = "media/"; // Directory to save uploaded photos
            $photo_name = basename($_FILES['photo']['name']);

            // Generate a unique file name using timestamp and original file extension
            $file_extension = pathinfo($photo_name, PATHINFO_EXTENSION);
            $timestamp = time(); // Current timestamp
            $new_photo_name = $timestamp . "." . $file_extension; // New file name

            $photo_path = $upload_dir . $new_photo_name;

            // Move uploaded file to the server with the new name
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path)) {
                // Update the photo_path in the database
                $update_photo_query = "UPDATE customers SET photo_path = ? WHERE id = ?";
                $photo_stmt = mysqli_prepare($link, $update_photo_query);
                mysqli_stmt_bind_param($photo_stmt, 'si', $photo_path, $customer_id);

                if (mysqli_stmt_execute($photo_stmt)) {
                    echo "Photo uploaded successfully!";
                } else {
                    echo "Error updating photo: " . mysqli_error($link);
                }
                mysqli_stmt_close($photo_stmt);
            } else {
                echo "Error uploading photo.";
            }
        }
    }

    // Handle status update form submission
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
        $status = $_POST['status'];

        // Update the status in the database
        $update_status_query = "UPDATE customers SET installation_status = ? WHERE id = ?";
        $status_stmt = mysqli_prepare($link, $update_status_query);
        mysqli_stmt_bind_param($status_stmt, 'si', $status, $customer_id);

        if (mysqli_stmt_execute($status_stmt)) {
            $previousPage = $_SERVER['HTTP_REFERER']; // Get the referring page URL
            header("Location: $previousPage"); // Redirect back to the previous page
            exit;
        } else {
            echo "Error updating status: " . mysqli_error($link);
        }
        mysqli_stmt_close($status_stmt);
    }

    // Close the statement
    mysqli_stmt_close($stmt);
} else {
    // If no customer id is provided, redirect to the customers list page
    header("Location: order_detail_worker.php");
    exit();
}

// Close the database connection
mysqli_close($link);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Customer Status</title>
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
    <h4>Update Customer Details</h4>
    <p>Customer: <strong><?php echo htmlspecialchars($customer_name); ?></strong></p>
    <p>Phone: <strong><?php echo htmlspecialchars($customer_phone); ?></strong></p>
    <p>Current Status: <strong><?php echo htmlspecialchars($current_status); ?></strong></p>

    <!-- Photo Upload Form -->
    <form action="update_status_worker.php?customer_id=<?php echo htmlspecialchars($customer_id); ?>" method="post" enctype="multipart/form-data">
        <h5>Upload Photo</h5>
        <div class="form-group">
            <label for="photo">Photo (Customer with PV Plant)</label>
            <input type="file" id="photo" name="photo" class="form-control" accept="image/*">
        </div>
        <div class="form-group">
            <button type="submit" name="upload_photo" class="btn btn-primary" style="width: 100%; margin-top: 5px;">Upload Photo</button>
        </div>
    </form>

    <!-- Status Update Form -->
    <form action="update_status_worker.php?customer_id=<?php echo htmlspecialchars($customer_id); ?>" method="post">
        <h5>Update Status</h5>
        <div class="form-group">
            <label for="status">Select New Status</label>
            <select id="status" name="status" class="form-control">
                <option value="Dispatched" <?php if ($current_status == "Dispatched") echo "selected"; ?>>Dispatched</option>
                <option value="Installation in Progress" <?php if ($current_status == "Installation in Progress") echo "selected"; ?>>Installation in Progress</option>
                <option value="Installation Complete" <?php if ($current_status == "Installation Complete") echo "selected"; ?> <?php if (empty($photo_path)) echo 'disabled'; ?>>Installation Complete</option>
            </select>
        </div>
        <div class="form-group">
            <button type="submit" name="update_status" class="btn btn-primary" style="width: 100%; margin-top: 5px;">Update Status</button>
        </div>
    </form>
    <a href="order_detail_worker.php?id=<?php echo htmlspecialchars($customer_id); ?>" class="btn btn-secondary" style="width: 100%; margin-top: 5px;">Cancel</a>
</div>

</body>
</html>
