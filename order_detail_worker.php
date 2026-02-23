<?php
session_start(); // Start the session

// Define allowed roles for this page (e.g., 'admin' and 'manager')
$allowed_roles = ['admin', 'manager','employee','fabricator','electrician']; // Adjust roles as needed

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

// Get the current logged-in worker's username (or user ID, if available)
$worker_username = $_SESSION['username']; // Assuming username is stored in session


  // Fetch customer details based on customer id
if (isset($_GET['id'])) {
    $customer_id = $_GET['id'];
    
    // Fetch customer details including google_location and old_meter_reading
    $customer_query = "SELECT id, name, phone, city, consumer_no, email, address, installation_status,application_status, google_location, old_meter_reading
                       FROM customers 
                       WHERE id = ? AND (fabricator = ? OR electrician = ?)";

    $stmt = mysqli_prepare($link, $customer_query);
    $stmt->bind_param("iss", $customer_id, $worker_username, $worker_username); // Bind customer_id and username for both fabricator and electrician checks
    $stmt->execute();
    
    $customer_result = mysqli_stmt_get_result($stmt);
    $customer_data = mysqli_fetch_assoc($customer_result);

    if (!$customer_data) {
        echo "<p>Access Denied. You are not assigned to this customer.</p>";
        exit();
    }


   if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // If the Google Location form is submitted
    if (isset($_POST['save_location']) && !empty($_POST['google_location'])) {
        $google_location = $_POST['google_location'];

        $update_query = "UPDATE customers SET google_location = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($link, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'si', $google_location, $customer_id);
        mysqli_stmt_execute($update_stmt);
    }
    
    // If the Old Meter Reading form is submitted
    if (isset($_POST['save_meter_reading']) && !empty($_POST['old_meter_reading'])) {
        $old_meter_reading = $_POST['old_meter_reading'];

        $update_query = "UPDATE customers SET old_meter_reading = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($link, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'si', $old_meter_reading, $customer_id);
        mysqli_stmt_execute($update_stmt);
    }

    // Refresh to show updated data
    header("Location: order_detail_worker.php?id=" . $customer_id);
    exit();
}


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
    
    exit();
}
// Retrieve the current status for each task from the database
$query = "SELECT * FROM status WHERE customer_id = ?";
$stmt = $link->prepare($query);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();

// Check if any row was returned
if ($result->num_rows > 0) {
    $status = $result->fetch_assoc();
} else {
    // No row found, set default values (or handle as needed)
    $status = [
        'site_visit' => 'pending',
        'quotation_raised' => 'pending',
        'advance_payment' => 'pending',
        'name_change' => 'not_applicable',
        'address_change' => 'not_applicable',
        'load_change' => 'not_applicable',
        'mseb_application' => 'pending',
        'national_portal' => 'pending',
        'structure_raised' => 'pending',
        'panel_installation' => 'pending',
        'inverter_installation' => 'pending',
        'meter_installation' => 'pending',
    ];
}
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Customer Details</title>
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
            padding: 20px;
            background-color: #fff;
            border-radius: 25px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        .wrapper1 {
            width: 100%;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 25px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        h2 {
            font-weight: 500;
            
        }
        .card {
            margin-bottom: 20px;
            border-radius: 15px;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
        }
        .btn {
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 500;
            padding: 10px 20px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .orders-table {
            width: 100%;
            margin-top: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        thead {
            background-color: #d3d3d3;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: left;
        }
        select {
            width: 100%; /* Set the width of the dropdown */
            text-align:center;
            padding: 2px; /* Add padding for better readability */
            font-size: 16px; /* Set the font size */
            border: 1px solid ; /* Green border */
            border-radius: 10px; /* Rounded corners */
            
            color: #333; /* Dark text color */
            appearance: none; /* Remove default arrow on some browsers */
            -webkit-appearance: none; /* For Safari */
            -moz-appearance: none; /* For Firefox */
        }
    </style>
</head>
<body>
<div class="wrapper1">
    <h2>Customer Details</h2>
    <br>
    
    
    <?php if ($customer_data): ?>
   
        <div class="wrapper">
            
            <p class="card-text"><strong>Name:</strong> <?php echo htmlspecialchars($customer_data['name']); ?></p>
            <p class="card-text"><strong>Phone:</strong> <?php echo htmlspecialchars($customer_data['phone']); ?></p>
            <p class="card-text"><strong>City:</strong> <?php echo htmlspecialchars($customer_data['city']); ?></p>
            <p class="card-text"><strong>Consumer Number:</strong> <?php echo htmlspecialchars($customer_data['consumer_no']); ?></p>
            
            <p class="card-text"><strong>Address:</strong> <?php echo htmlspecialchars($customer_data['address']); ?></p>
            <p class="card-text"><strong>Google Location:</strong> <?php echo htmlspecialchars($customer_data['google_location']); ?></p>
            <p class="card-text"><strong>Old Meter Reading:</strong> <?php echo htmlspecialchars($customer_data['old_meter_reading']); ?></p>
        </div>
        
    <br>
 
     
      <?php if (empty($customer_data['google_location']) || empty($customer_data['old_meter_reading'])): ?>
      
    <div class="wrapper">
    <h4>Add Missing Details</h4>
    
  <!-- Form for Google Location -->
<?php if (empty($customer_data['google_location'])): ?>
    <form action="" method="post" id="googleLocationForm">
        <div class="form-group">
            <label for="google_location">Google Location:</label>
            <input type="text" name="google_location" id="google_location" class="form-control" placeholder="Enter or fetch location">
        </div>
        <button type="button" id="fetchLocationBtn" class="btn btn-secondary" style="width:100%; margin-bottom: 10px;">Fetch Current Location</button>
        <button type="submit" name="save_location" class="btn btn-primary" style="width:100%;">Save Google Location</button>
    </form>
<?php endif; ?>
    <br>
    <!-- Form for Old Meter Reading -->
    <?php if (empty($customer_data['old_meter_reading'])): ?>
        <form action="" method="post">
            <div class="form-group">
                <label for="old_meter_reading">Old Meter Reading:</label>
                <input type="text" name="old_meter_reading" class="form-control" >
            </div>
            <button type="submit" name="save_meter_reading" class="btn btn-primary" style="width:100%;">Save Old Meter Reading</button>
        </form>
    <?php endif; ?>
    </div>
    
<?php endif; ?>
    

   <br>

    
    
    
        <div class="wrapper">
    <h5>Status:<span style="font-weight: normal; margin-left: 10px;"><?php echo htmlspecialchars($customer_data['installation_status']); ?></span>
    </h5>
    <a href="update_status_worker.php?customer_id=<?php echo htmlspecialchars($customer_data['id']); ?>" class="btn btn-primary" style="width:100%;">Update Status</a>
</div>

    

    <?php if ($customer_data['installation_status'] === 'Installation in Progress'): ?>
    
    <?php
$user_role = $_SESSION['role']; // 'fabricator' or 'electrician'
?>

<br>   

 <form method="POST" action="save_status1.php" id="statusForm">
    <input type="hidden" name="customer_id" value="<?= $customer_id ?>">
    
    <div style="display: flex; flex-wrap: wrap; gap: 20px;">
        <?php if ($user_role == 'fabricator' || $user_role == 'admin') { ?>
            <div class = "wrapper">
                <h5>Installation Progress</h5>
                <br>
                <p>Structure Raised</p>
                <select name="structure_raised" onchange="document.getElementById('statusForm').submit();" style="width: 100%;">
                   <option value="Pending" <?= $status['structure_raised'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="In progress" <?= $status['structure_raised'] == 'In progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Done" <?= $status['structure_raised'] == 'Done' ? 'selected' : '' ?>>Done</option>
               </select>
                <br><br>
                <p>Panel Installation</p>
                <select name="panel_installation" onchange="document.getElementById('statusForm').submit();" style="width: 100%;">
                    <option value="Pending" <?= $status['panel_installation'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="In progress" <?= $status['panel_installation'] == 'In progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Installed" <?= $status['panel_installation'] == 'Installed' ? 'selected' : '' ?>>Installed</option>
                   </select>
            </div>
            
            
        <?php } ?>

        <?php if ($user_role == 'electrician' || $user_role == 'admin') { ?>
            <div class = "wrapper">
             <h5>Installation Progress</h5>
                <br>
                <p>Inverter Installation</p>
                <select name="inverter_installation" onchange="document.getElementById('statusForm').submit();" style="width: 100%;">
                    <option value="Pending" <?= $status['inverter_installation'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="In progress" <?= $status['inverter_installation'] == 'In progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Installed" <?= $status['inverter_installation'] == 'Installed' ? 'selected' : '' ?>>Installed</option>
               </select>
                <br><br>
                <p>Meter Installation</p>
                <select name="meter_installation" onchange="document.getElementById('statusForm').submit();" style="width: 100%;">
                      <option value="Pending" <?= $status['meter_installation'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="In progress" <?= $status['meter_installation'] == 'In progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Installed" <?= $status['meter_installation'] == 'Installed' ? 'selected' : '' ?>>Installed</option>
                  </select>
           
            </div>
        <?php } ?>
    </div>
</form>






    
    <?php endif; ?>

   
    <?php endif; ?>

    <br>
    <a href="worker_dashboard.php" class="btn btn-secondary" style="width:100%;">Back to Orders</a>
</div>
</body>
<script>
    document.getElementById('fetchLocationBtn').addEventListener('click', function () {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function (position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const googleMapsUrl = `https://www.google.com/maps?q=${lat},${lng}`;
                
                // Populate the input field with the Google Maps URL
                document.getElementById('google_location').value = googleMapsUrl;
            }, function (error) {
                alert("Unable to fetch location. Please allow location access and try again.");
            });
        } else {
            alert("Geolocation is not supported by this browser.");
        }
    });
</script>
</html>

<?php
// Close the database connection
mysqli_stmt_close($stmt);
mysqli_stmt_close($order_stmt);
mysqli_stmt_close($installation_stmt);
mysqli_close($link);
?>
