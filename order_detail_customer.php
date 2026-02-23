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

// Fetch customer details based on customer id
if (isset($_GET['id'])) {
    $customer_id = $_GET['id'];
    
    // Fetch customer details, including alt_phone and google_location
    $customer_query = "SELECT id, name, phone, alt_phone, city, consumer_no, email, address, google_location, application_status, photo_path,old_meter_reading FROM customers WHERE id = ?"; // Updated query to fetch alt_phone and google_location
    $stmt = mysqli_prepare($link, $customer_query);
    mysqli_stmt_bind_param($stmt, 'i', $customer_id);
    mysqli_stmt_execute($stmt);
    $customer_result = mysqli_stmt_get_result($stmt);
    $customer_data = mysqli_fetch_assoc($customer_result);

    // Fetch Installation Status updates
    $installation_query = "SELECT * FROM installation_status WHERE customer_id = ?";
    $installation_stmt = mysqli_prepare($link, $installation_query);
    mysqli_stmt_bind_param($installation_stmt, 'i', $customer_id);
    mysqli_stmt_execute($installation_stmt);
    $installation_result = mysqli_stmt_get_result($installation_stmt);
    $installation_data = mysqli_fetch_assoc($installation_result);

    // Fetch order details for the customer
    $order_query = "SELECT o.product_serial, o.order_date, p.product_type, p.company_name
                    FROM orders o
                    JOIN products p ON o.product_serial = p.serial_number
                    WHERE o.customer_id = ?";
    $order_stmt = mysqli_prepare($link, $order_query);
    mysqli_stmt_bind_param($order_stmt, 'i', $customer_id);
    mysqli_stmt_execute($order_stmt);
    $order_result = mysqli_stmt_get_result($order_stmt);
} else {
    // If no customer id is provided, redirect to customers list page
    header("Location: view_customers.php");
    exit();
}

// Fetch Application Status updates
$application_query = "SELECT * FROM application_status WHERE customer_id = ?";
$application_stmt = mysqli_prepare($link, $application_query);
mysqli_stmt_bind_param($application_stmt, 'i', $customer_id);
mysqli_stmt_execute($application_stmt);
$application_result = mysqli_stmt_get_result($application_stmt);
$application_data = mysqli_fetch_assoc($application_result);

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

        .table {
            margin-top: 20px;
        }

        .table th, .table td {
            text-align: center;
            vertical-align: middle;
        }

        .btn {
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 500;
            padding: 10px 20px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .customer-details {
            margin-bottom: 20px;
        }
        .customer-details td {
            padding: 10px;
        }
        .orders-table {
            width: 100%;
            margin-top: 20px;
        }
    </style>
</head>
<body>
<div class="wrapper">
    <h2>Customer and Order Details</h2>
    <br>
    <h4>Customer Details</h4>
    
    <?php if ($customer_data): ?>
    <div class="customer-details">
        <table class="table table-bordered">
            <tr>
                <td>Name</td>
                <td><?php echo htmlspecialchars($customer_data['name']); ?></td>
            </tr>
            <tr>
                <td>Phone</td>
                <td><?php echo htmlspecialchars($customer_data['phone']); ?></td>
            </tr>
            <tr>
                <td>Alternate Phone</td>
                <td><?php echo htmlspecialchars($customer_data['alt_phone']); ?></td>
            </tr>
            <tr>
                <td>City</td>
                <td><?php echo htmlspecialchars($customer_data['city']); ?></td>
            </tr>
            <tr>
                <td>Consumer Number</td>
                <td><?php echo htmlspecialchars($customer_data['consumer_no']); ?></td>
            </tr>
            <tr>
                <td>Email</td>
                <td><?php echo htmlspecialchars($customer_data['email']); ?></td>
            </tr>
            <tr>
                <td>Address</td>
                <td><?php echo htmlspecialchars($customer_data['address']); ?></td>
            </tr>
            <tr>
                <td>Google Location</td>
                <td>
                 <?php if (!empty($customer_data['google_location'])): ?>
                 <?php echo htmlspecialchars($customer_data['google_location']); ?>
                 <br>
                 <a href="<?php echo htmlspecialchars($customer_data['google_location']); ?>" target="_blank">View on Google Maps</a>
                 
                 
                 <?php else: ?>
                  Location not available
                  <?php endif; ?>
            </td>

            
</tr>
<tr>
                <td>Customer Photo</td>
                <td >
                    <?php if (!empty($customer_data['photo_path'])): ?>
                        <div class="image-container">
                            <a href="<?php echo htmlspecialchars($customer_data['photo_path']); ?>" download>Download Photo</a>
                        </div>
                    <?php else: ?>
                        No photo available.
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
            <td>Old Meter Reading</td>
             <td> 
             <?php echo htmlspecialchars($customer_data['old_meter_reading']); ?>
             </td>
            </tr>

        </table>
    </div>
    <br>

    <h4>Status</h4>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Application Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?php echo htmlspecialchars($customer_data['application_status']); ?></td>
                <td>
                    <a href="update_status_customer.php?customer_id=<?php echo htmlspecialchars($customer_data['id']); ?>" class="btn btn-primary">Update Status</a>
                </td>
            </tr>
        </tbody>
    </table>
<?php if ($customer_data['application_status'] === 'Application in Process'): ?>
    
    <h4>Application Progress</h4>
    
<form action="update_application.php" method="post">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Task</th>
                <th>Completed</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Application Printed</td>
                <td>
                    <input type="checkbox" name="application_printed" value="1" 
                    <?php if (isset($application_data['application_printed']) && $application_data['application_printed'] == 1) echo 'checked'; ?>>
                </td>
            </tr>
            <tr>
                <td>Applied on National Portal</td>
                <td>
                    <input type="checkbox" name="applied_national_portal" value="1" 
                    <?php if (isset($application_data['applied_national_portal']) && $application_data['applied_national_portal'] == 1) echo 'checked'; ?>>
                </td>
            </tr>
            <tr>
                <td>PM Surya Approved</td>
                <td>
                    <input type="checkbox" name="pm_surya_approved" value="1" 
                    <?php if (isset($application_data['pm_surya_approved']) && $application_data['pm_surya_approved'] == 1) echo 'checked'; ?>>
                </td>
            </tr>
            <tr>
                <td>MSEB Application</td>
                <td>
                    <input type="checkbox" name="mseb_application" value="1" 
                    <?php if (isset($application_data['mseb_application']) && $application_data['mseb_application'] == 1) echo 'checked'; ?>>
                </td>
            </tr>
            <tr>
                <td>Send to Billing</td>
                <td>
                    <input type="checkbox" name="send_to_billing" value="1" 
                    <?php if (isset($application_data['send_to_billing']) && $application_data['send_to_billing'] == 1) echo 'checked'; ?>>
                </td>
            </tr>
        </tbody>
    </table>
    <input type="hidden" name="customer_id" value="<?php echo htmlspecialchars($customer_data['id']); ?>">
    <button type="submit" class="btn btn-primary">Update Application</button>
    <br>
    <br>
</form>

<?php endif; ?>





    <h4>Orders for this Customer</h4>
    <?php if (mysqli_num_rows($order_result) > 0): ?>
        <table class="table table-bordered orders-table">
            <thead>
                <tr>
                    <th>Product Serial</th>
                    <th>Order Date</th>
                    <th>Product Type</th>
                    <th>Manufacturer</th>
                    
                </tr>
            </thead>
            <tbody>
                <?php while ($order_row = mysqli_fetch_assoc($order_result)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($order_row['product_serial']); ?></td>
                        <td><?php echo htmlspecialchars($order_row['order_date']); ?></td>
                        <td><?php echo htmlspecialchars($order_row['product_type']); ?></td>
                        <td><?php echo htmlspecialchars($order_row['company_name']); ?></td>
                        
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        

    <?php else: ?>
        <p>No orders found for this customer.</p>
    <?php endif; ?>

    <?php else: ?>
        <p>Customer not found.</p>
    <?php endif; ?>

    <br>
    <a href="view_customers.php" class="btn btn-secondary" style="width:200px;">Back to customers</a>
</div>
</body>
</html>

<?php
// Close the database connection
mysqli_stmt_close($stmt);
mysqli_stmt_close($order_stmt);
mysqli_stmt_close($installation_stmt);
mysqli_close($link);
?>
