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

// Fetch company_id from the users table based on the logged-in user's username
$username = $_SESSION['username']; // Assuming the username is stored in session
$query = "SELECT company_id FROM users WHERE username = '$username'";
$result = $link->query($query);

if ($result->num_rows > 0) {
    $company_id = $result->fetch_assoc()['company_id'];
} else {
    // If no company_id is found, redirect to login or an error page
    header("Location: login.php");
    exit();
}

// Fetch company name from the signup_users table using company_id
$company_name_query = "SELECT company_name FROM signup_users WHERE id = '$company_id'";
$company_name_result = $link->query($company_name_query);
$company_name = "";
if ($company_name_result->num_rows > 0) {
    $company_name = $company_name_result->fetch_assoc()['company_name'];
}

// Fetch customer details based on customer id
if (isset($_GET['id'])) {
    $customer_id = $_GET['id'];
    
    // Fetch customer details
    $customer_query = "SELECT * FROM customers WHERE id = ?";
    $stmt = mysqli_prepare($link, $customer_query);
    mysqli_stmt_bind_param($stmt, 'i', $customer_id);
    mysqli_stmt_execute($stmt);
    $customer_result = mysqli_stmt_get_result($stmt);
    $customer_data = mysqli_fetch_assoc($customer_result);

    // Check if the company_id exists for this customer
    if (isset($customer_data['company_id']) && !empty($customer_data['company_id'])) {
        // The company_id exists, continue with further processing
        $company_id = $customer_data['company_id'];
    } else {
        // The company_id does not exist or is empty
        echo "Error: Company ID not found for this customer.";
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
    $order_query = "SELECT o.product_serial, o.order_date, p.product_type, p.company_name, p.capacity, p.vendor_code
                    FROM orders o 
                    JOIN products p ON o.product_serial = p.serial_number
                    WHERE o.customer_id = ? ";
    $order_stmt = mysqli_prepare($link, $order_query);
    mysqli_stmt_bind_param($order_stmt, 'i', $customer_id);
    mysqli_stmt_execute($order_stmt);
    $order_result = mysqli_stmt_get_result($order_stmt);

    // Fetch data from new_products_sale (only product_name and quantity)
    $new_products_query = "SELECT product_name, quantity FROM new_product_sale WHERE customer_id = ?";
    $new_products_stmt = mysqli_prepare($link, $new_products_query);
    mysqli_stmt_bind_param($new_products_stmt, 'i', $customer_id);
    mysqli_stmt_execute($new_products_stmt);
    $new_products_result = mysqli_stmt_get_result($new_products_stmt);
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

// Fetch fabricators from the same company_id as the customer
$fabricators = $link->prepare("SELECT username FROM users WHERE company_id = ? AND role = 'fabricator'");
$fabricators->bind_param("i", $company_id);
$fabricators->execute();
$fabricators_result = $fabricators->get_result();

// Fetch electricians from the same company_id as the customer
$electricians = $link->prepare("SELECT username FROM users WHERE company_id = ? AND role = 'electrician'");
$electricians->bind_param("i", $company_id);
$electricians->execute();
$electricians_result = $electricians->get_result();

// Assume $customer_id contains the ID of the customer for whom we're fetching data.
$customerQuery = $link->prepare("SELECT fabricator, electrician FROM customers WHERE id = ?");
$customerQuery->bind_param("i", $customer_id);
$customerQuery->execute();
$customerQuery->bind_result($customer_fabricator, $customer_electrician);
$customerQuery->fetch();
$customerQuery->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fabricator = $_POST['fabricator'] ?? null;
    $electrician = $_POST['electrician'] ?? null;

    $sql = "UPDATE customers SET fabricator = ?, electrician = ? WHERE id = ?";
    $stmt = $link->prepare($sql);
    $stmt->bind_param("ssi", $fabricator, $electrician, $customer_id);
    if ($stmt->execute()) {
        // Redirect to the same page to refresh it
        header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . $customer_id);
        exit();
    }
}

// Store the current values
$current_status = $customer_data['application_status'];
$customer_name = $customer_data['name'];
$customer_phone = $customer_data['phone'];

// Check if the form was submitted to update the status
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the selected status from the form
    $status = $_POST['status'];

    // Update the status in the database
    $update_query = "UPDATE customers SET application_status = ? WHERE id = ?";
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
// Fetch the end_date of the company from signup_users
$end_date = ""; // Default value
if ($company_id) {
    $sql = "SELECT end_date FROM signup_users WHERE id = ?";
    $stmt = $link->prepare($sql);
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $company = $result->fetch_assoc();
    $end_date = $company['end_date']; // Update the end_date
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
     <link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SolarEase </title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
   
    
    <style>

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F9FAFB;
            color: #333;
            padding-top: 110px;
            padding: 30px;
            height: 100%;
            
            
            display: flex;
            overflow: auto;
        }

        /* Wrapper card */
        .wrapper {
            width: 95%;   
            margin: 0 auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 25px;
            
        }
        .wrapper1 {
            width: 100%;
            margin: 0 auto;
            padding: 30px;
            
        }

        h2 {
            font-weight: 500;
            
        }

        .table {
           text-align: center;
        }

        .table th, .table td {
           
            vertical-align: middle;
        }

        .btn {
            border-radius: 12px;
            font-size: 14px;
            font-weight: 500;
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
        .suggestions-list {
            border: 1px solid #ccc;
            max-height: 150px;
            overflow-y: auto;
            display: none; /* Hidden by default */
            position: absolute; /* Positioning for dropdown effect */
            z-index: 1000; /* Ensure it appears above other elements */
            background: white;
            width: calc(100% - 1rem); /* Align with input width */
        }
        .suggestion-item {
            padding: 8px;
            cursor: pointer;
        }
        .suggestion-item:hover {
            background-color: #f0f0f0; /* Highlight on hover */
        }
    /* Left fixed vertical card */
        .left-panel {
            width: 35%;
            height: 100vh;
            padding: 10px;
            margin-top:80px;
            box-sizing: border-box;
            overflow-y: auto;
            
            
        }

        .vertical-card {
            width: 100%;
            padding: 20px;
            
        }

        /* Right panel with stacked cards */
        .right-panel {
            width: 75%;
            height: 100vh;
            padding: 10px;
            margin-top:80px;
            margin-bottom: 20px;
            box-sizing: border-box;
            overflow-y: auto; /* Enables scrolling for cards */
        }

        .horizontal-card {
            width: 100%;
            margin-bottom: 20px;
            padding: 20px;
            
            box-sizing: border-box;
        }

        /* Adjust last card margin to avoid extra space at the bottom */
        .horizontal-card:last-child {
            margin-bottom: 0;
        }
        .customer-info {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin: 20px;
            font-family: 'Poppins', sans-serif;
        }

        .info-item {
            font-size: 16px;
        }

        .info-item strong {
            margin-right: 10px;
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
        .pending {
            border-color: #f39c12;
        } /* Orange */
        .approved { 
            border-color: #27ae60; 
        } /* Green */
        .rejected { 
            border-color: #e74c3c; 
        } /* Red */
        .in-progress { 
            border-color: #3498db; 
        } /* Blue */
        /* Floating Navbar with Enhanced Styling */
        /* Floating Navbar with Enhanced Styling */
        .navbar {
            background: hsla(0, 0%, 93%, 0.72); /* Semi-transparent grey */ /* Semi-transparent white background */
            backdrop-filter: blur(10px); /* Apply a blur effect */
            border-radius: 40px;
            padding: 15px 30px;
            position:fixed;
            top: 20px; /* Floating effect */
            left: 50%;
            transform: translateX(-50%);
            width: 95%;
            z-index: 1000;
        }


        .navbar-brand {
            font-size: 1.4rem;
            font-weight: bold;
            color: black;
            
        }

        .navbar-nav .nav-link {
            color: black;
            font-size: 1rem;
            font-weight: 400;
            margin-left: 10px;
            transition: background-color 0.5s ease;
            padding: 8px 25px;
            border-radius: 20px; /* Rounded nav links */
        }

        .nav-link:hover {
            background-color: rgba(0, 0, 0, 0.8); /* Semi-transparent black */
            color: white !important; /* White text */
        }
        .hamburger {
            display: none;
            font-size: 1.8rem;
            color: white;
        }

        .mobile-menu {
            display: none;
            background-color: white;
            text-color: black;
            padding: 20px;
            text-align: center;
        }

        .mobile-menu a {
            display: block;
            margin: 10px 0;
            color: black;
        }

       
        .floating-menu {
            position: fixed;
            top: 50%;
            right: 20px;
            transform: translateY(-50%);
            display: flex;
            flex-direction: column;
            background-color: rgba(0, 0, 0, 0.7);
            border-radius: 25px;
            padding: 10px;
            z-index: 1000;
            transition: transform 0.3s ease;
        }

        .menu-button {
            display: flex;
            align-items: center;
            margin: 5px 0;
            padding: 10px 15px;
            color: #fff;
            text-decoration: none;
            background-color: #007BFF;
            border-radius: 4px;
            transition: background-color 0.3s ease;
        }

        .menu-button i {
            margin-right: 8px;
        }

        .menu-button:hover {
            background-color: #0056b3;
        }

        /* Toggle Button Styles */
        .toggle-button {
            position: fixed;
            right: 20px;
            z-index: 1001;
            background-color: #007BFF;
            color: #fff;
            border: none;
            width: 50px;
            height: 50px; /* Fixed size */
            border-radius: 50%; /* Makes buttons circular */
            cursor: pointer;
            font-size: 20px; /* Adjust font size as needed */
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-button:hover {
            background-color: #0056b3;
        }

        /* Positioning Toggle Buttons */
        .toggle-button-invoice {
            top: 90%;
        }

        .toggle-button-download {
            top: 90%; /* Positioned below the first toggle button */
        }


        .hidden {
            display: none;
        }
        /* Mobile View Adjustments */
@media (max-width: 768px) {
    /* Show only the left panel */
    .left-panel {
        width: 100%;
        height: auto; /* Adjust height dynamically */
        margin-top: 60px;
        overflow: visible; /* Allow full content to be visible */
    }
    .navbar-nav {
                display: none;
            }

            .hamburger {
                display: block;
            }
    /* Hide the right panel */
    .right-panel {
        display: none;
    }

    /* Adjust padding for mobile view */
    .vertical-card {
        padding: 15px;
        width:100%;
    }

    

    

    
}

    </style>
</head>
<body> 
<!-- Toggle Buttons for Each Menu -->
  <button id="menu-toggle-invoice" class="toggle-button toggle-button-invoice" style="width:60px; height:60px;" <?php 
      // Check if end_date is null or before the current date
      if (empty($end_date) || strtotime($end_date) < time()) {
          echo 'disabled style="pointer-events: none; opacity: 0.6;"';
      } 
   ?> >
    <i class="fas fa-file-invoice" ></i>
  </button>


  <!-- Second Floating Menu (Download Links) -->
  <div id="floating-menu-invoice" class="floating-menu hidden" style="top: 60%; right: 20px;">
   <a href="generatequotation.php?id=<?php echo htmlspecialchars($customer_data['id']); ?>" class="btn btn-primary"style="margin-top:5px; width:150px;" target="_blank">Quotation</a>
    <a href="generateinvoice.php?id=<?php echo htmlspecialchars($customer_data['id']); ?>" class="btn btn-primary"style="margin-top:5px; width:150px;" target="_blank">Invoice</a>
    <a href="download_order.php?id=<?php echo htmlspecialchars($customer_data['id']); ?>" class="btn btn-primary"style="margin-top:5px; width:150px;" target="_blank">Delivery Note</a>
    <a href="handover.php?id=<?php echo htmlspecialchars($customer_data['id']); ?>" class="btn btn-primary"style="margin-top:5px; width:150px;" target="_blank">Project Handover</a>
    <a href="generatepdf.php?id=<?php echo urlencode($customer_data['id']); ?>" class="btn btn-primary"style="margin-top:5px; width:150px;" target="_blank">Agreement</a>
    <a href="model_agreement.php?id=<?php echo urlencode($customer_data['id']); ?>" class="btn btn-primary"style="margin-top:5px; width:150px;" target="_blank">Model Agreement</a>
   <a href="undertaking.php?id=<?php echo urlencode($customer_data['id']); ?>" class="btn btn-primary"style="margin-top:5px; width:150px;" target="_blank">Undertaking</a>
  </div>










 <nav class="navbar navbar-expand-lg">
    <div class="container d-flex justify-content-between align-items-center">
        <!-- Navbar Brand (Logo and Company Name) -->
        <a href="home">
            <div class="navbar-brand">
                <!-- Logo for Mobile -->
                <img src="media/logo.png" alt="Company Logo" class="d-lg-none" style="width: 40px; height: auto;">
                <!-- Company Name for Larger Screens -->
                <span class="d-none d-lg-inline"><?php echo htmlspecialchars(strtoupper($company_name)); ?></span>
            </div>
        </a>
        <!-- Navbar Links for Larger Screens -->
        <ul class="navbar-nav ml-auto d-none d-lg-flex">
            <li class="nav-item">
                <a class="nav-link" href="inventory">Inventory</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="view_customers">B2C</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="view_retailers">B2B</a>
            </li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link" href="users">Users</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="dashboard">Account</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="payments">Plans</a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link" href="logout.php">Logout</a>
            </li>
        </ul>

        <!-- Hamburger Icon for Mobile -->
        <div class="hamburger d-lg-none">
            <i class="fas fa-bars"></i>
        </div>
    </div>
</nav>


  



    <!-- Left Panel with Vertical Card -->
    <div class="left-panel">
 <!-- Mobile Menu -->
    <div class="mobile-menu d-lg-none" id="mobile-menu">
        <a class="nav-link" href="inventory">Inventory</a>
        <a class="nav-link" href="view_customers">Customers</a>
        <a class="nav-link" href="view_retailers">Vendors</a>
        <a class="nav-link" href="logout.php">Logout</a>
    </div>
    
        <div class="card vertical-card" style="margin-top:15px;">
            <h2 class="card-title">Customer Details</h2>
           
            <div class="customer-info">
    <div class="info-item">
        <strong>Name:</strong> <?php echo htmlspecialchars($customer_data['name']); ?>
    </div>
  <div class="info-item">
    <strong>Phone:</strong> 
    <!-- Clickable phone number for calling -->
    <a href="tel:<?php echo htmlspecialchars($customer_data['phone']); ?>" style="text-decoration: none; color: inherit;">
        <?php echo htmlspecialchars($customer_data['phone']); ?>
    </a>
    <!-- WhatsApp Icon -->
    <a href="https://wa.me/<?php echo htmlspecialchars($customer_data['phone']); ?>" target="_blank" style="margin-left: 10px; text-decoration: none;">
        <img src="https://upload.wikimedia.org/wikipedia/commons/6/6b/WhatsApp.svg" alt="WhatsApp" style="width: 20px; height: 20px;">
    </a>
</div>


    <div class="info-item">
        <strong>Alternate Phone:</strong> <?php echo !empty($customer_data['alt_phone']) ? htmlspecialchars($customer_data['alt_phone']) : 'N.A'; ?>
    </div>
    <div class="info-item">
        <strong>City:</strong> <?php echo htmlspecialchars($customer_data['city']); ?>
    </div>
    <div class="info-item">
        <strong>Consumer Number:</strong> <?php echo htmlspecialchars($customer_data['consumer_no']); ?>
    </div>
    <div class="info-item">
        <strong>Plant Capacity:</strong> <?php echo htmlspecialchars($customer_data['required_capacity']); ?> Kw
    </div>
    <div class="info-item">
        <strong>Email:</strong>
        <?php if (!empty($customer_data['email'])): ?>
            <a href="mailto:<?php echo htmlspecialchars($customer_data['email']); ?>">
                <?php echo htmlspecialchars($customer_data['email']); ?>
            </a>
        <?php else: ?>
            N.A
        <?php endif; ?>
    </div>
    <div class="info-item">
        <strong>Address:</strong> <?php echo htmlspecialchars($customer_data['address']); ?>
    </div>
    <div class="info-item">
        <strong>Google Location:</strong>
        <?php if (!empty($customer_data['google_location'])): ?>
            <a href="<?php echo htmlspecialchars($customer_data['google_location']); ?>" target="_blank">
                <?php echo htmlspecialchars($customer_data['google_location']); ?>
            </a>
        <?php else: ?>
            N.A
        <?php endif; ?>
    </div>
    <div class="info-item">
    <strong>Customer Photo:</strong>
    <?php if (!empty($customer_data['photo_path'])): ?>
        <div>
            <!-- View Photo -->
            <a href="<?php echo htmlspecialchars($customer_data['photo_path']); ?>" target="_blank">
                <button class="btn btn-info">View Photo</button>
            </a>

            <!-- Download Photo -->
            <a href="<?php echo htmlspecialchars($customer_data['photo_path']); ?>" 
               download="<?php echo htmlspecialchars($customer_data['name']); ?>_photo">
                <button class="btn btn-success">Download Photo</button>
            </a>
        </div>
    <?php else: ?>
        N.A
    <?php endif; ?>
</div>

</div>
<br>

             <a href="edit_customer.php?id=<?php echo htmlspecialchars($customer_data['id']); ?>" class="btn btn-warning btn-sm" style="width: 100%; height: 40px; padding: 0; text-align: center; line-height: 40px;">Edit Customer</a>
        </div>
        <br>
        
        <div class="card vertical-card d-lg-none" style="margin-top:15px;">
          
            
            <table>
            <tr>
            <td style="width:10%;"><strong>Status:</strong></td>
                <td style="width:40%;">
            <form action="update_status_customer.php?customer_id=<?php echo htmlspecialchars($customer_id); ?>" method="post" id="statusForm1">
    <select id="status" name="status" class="form-control" onchange="this.form.submit()">
    <option value="Enquiry" <?php if ($current_status == "Enquiry") echo "selected"; ?>>Enquiry</option>
    <option value="Site Visit Done" <?php if ($current_status == "Site Visit Done") echo "selected"; ?>>Site Visit Done</option>
    <option value="Quotation Raised" <?php if ($current_status == "Quotation Raised") echo "selected"; ?>>Quotation Raised</option>
    <option value="Advance Paid" <?php if ($current_status == "Advance Paid") echo "selected"; ?>>Advance Paid</option>
        <option value="Pending" <?php if ($current_status == "Pending") echo "selected"; ?>>Pending</option>
        <option value="Application in Process" <?php if ($current_status == "Application in Process") echo "selected"; ?>>Application in Process</option>
        <option value="Application Approved" <?php if ($current_status == "Application Approved") echo "selected"; ?>>Application Approved</option>
        <option value="Send to Billing" <?php if ($current_status == "Send to Billing") echo "selected"; ?>>Send to Billing</option>
    </select>
</form>

             </td>
        
            
            
            </tr>
    
    
            </table>
            

          </div>
          
          <br>

        <div class="card vertical-card">
        <a href="add_orders.php?id=<?php echo htmlspecialchars($customer_data['id']); ?>" class="btn btn-primary">Add Order</a>   
        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addProductModal" style="margin-top:5px;">Add Other Product</button>
        
        <!-- Add Product Modal -->
    <div class="modal fade" id="addProductModal" tabindex="-1" role="dialog" aria-labelledby="addProductModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addProductModalLabel">Add New Product</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="addProductForm">
                    <div class="form-group">
                        <label for="product_name">Product Name</label>
                        <input type="text" class="form-control" id="product_name" required autocomplete="off">
                        <div id="suggestions" class="suggestions-list"></div> <!-- Suggestions list -->
                    </div>
                    <div class="form-group">
                        <label for="quantity">Quantity</label>
                        <input type="number" class="form-control" id="quantity" required>
                    </div>
                    <input type="hidden" name="customer_id" value="<?php echo htmlspecialchars($customer_data['id']); ?>">
                    <button type="submit" class="btn btn-primary">Submit</button>
                </form>
            </div>
        
        </div>
        
        </div>
        </div>
        </div>
        
        

        </div>
        </div>


        </div>
    

   
    
     <div class="right-panel">
        <!-- Sample Horizontal Card 1 -->
        <div class="card horizontal-card" style="margin-top:15px;">
          <h2 class="card-title">Status</h2>
            
            <table>
            <tr>
            <td style="width:10%;"><strong>Status:</strong></td>
                <td style="width:40%;">
            <form action="update_status_customer.php?customer_id=<?php echo htmlspecialchars($customer_id); ?>" method="post" id="statusForm1">
    <select id="status" name="status" class="form-control" onchange="this.form.submit()">
    <option value="Enquiry" <?php if ($current_status == "Enquiry") echo "selected"; ?>>Enquiry</option>
    <option value="Site Visit Done" <?php if ($current_status == "Site Visit Done") echo "selected"; ?>>Site Visit Done</option>
    <option value="Quotation Raised" <?php if ($current_status == "Quotation Raised") echo "selected"; ?>>Quotation Raised</option>
    <option value="Advance Paid" <?php if ($current_status == "Advance Paid") echo "selected"; ?>>Advance Paid</option>
        <option value="Pending" <?php if ($current_status == "Pending") echo "selected"; ?>>Pending</option>
        <option value="Application in Process" <?php if ($current_status == "Application in Process") echo "selected"; ?>>Application in Process</option>
        <option value="Application Approved" <?php if ($current_status == "Application Approved") echo "selected"; ?>>Application Approved</option>
        <option value="Send to Billing" <?php if ($current_status == "Send to Billing") echo "selected"; ?>>Send to Billing</option>
    </select>
</form>

             </td>
        
            <td style="width:10%;"><strong>Installation:</strong></td>
            <td style="width:40%;">
            
            <form action="update_status_worker.php?customer_id=<?php echo htmlspecialchars($customer_id); ?>" method="post">
            <div class="form-group" style="padding-top:12px">
                <select id="status" name="status" class="form-control" onchange="document.getElementById('submitButton').click()" >
                    <option value="Pending" <?php if ($customer_data['installation_status'] == "Pending") echo "selected"; ?>>Pending</option>
                    <option value="Dispatched" <?php if ($customer_data['installation_status'] == "Dispatched") echo "selected"; ?>>Dispatched</option>
                    <option value="Installation in Progress" <?php if ($customer_data['installation_status'] == "Installation in Progress") echo "selected"; ?>>Installation in Progress</option>
                    <option value="Installation Complete" <?php if ($customer_data['installation_status'] == "Installation Complete") echo "selected"; ?>>Installation Complete</option>
                </select>
            </div>
            <div class="form-group" style="display: none;">
                <button type="submit" id="submitButton" name="update_status" class="btn btn-primary">Update Status</button>
            </div>
            </form>

            </td>
            
            </tr>
    
    
            </table>
            

          </div>

        <div class="card horizontal-card" style="margin-top:15px;">
          <h2 class="card-title">Task</h2>  
        
        <form method="POST" action="save_status.php" id="statusForm">
    <input type="hidden" name="customer_id" value="<?= $customer_id ?>">
   <table border="1" cellpadding="10">
    <thead>
        <tr>
            <th>Task</th>
            <th>Remark</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Site Visit</td>
            <td>
                <select name="site_visit" onchange="document.getElementById('statusForm').submit();">
                    <option value="Pending" <?= $status['site_visit'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Done" <?= $status['site_visit'] == 'Done' ? 'selected' : '' ?>>Done</option>
                </select>
            </td>
        </tr>
        <tr>
            <td>Quotation Raised</td>
            <td>
                <select name="quotation_raised" onchange="document.getElementById('statusForm').submit();">
                    <option value="Pending" <?= $status['quotation_raised'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Done" <?= $status['quotation_raised'] == 'Done' ? 'selected' : '' ?>>Done</option>
                </select>
            </td>
        </tr>
        <tr>
            <td>Advance Payment</td>
            <td>
                <select name="advance_payment" onchange="document.getElementById('statusForm').submit();">
                    <option value="Pending" <?= $status['advance_payment'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Received" <?= $status['advance_payment'] == 'Received' ? 'selected' : '' ?>>Received</option>
                </select>
            </td>
        </tr>
        <tr>
            <td>Name Change (If Applicable)</td>
            <td>
                <select name="name_change" onchange="document.getElementById('statusForm').submit();">
                    <option value="N.A" <?= $status['name_change'] == 'N.A' ? 'selected' : '' ?>>Not Applicable</option>
                    <option value="Applied" <?= $status['name_change'] == 'Applied' ? 'selected' : '' ?>>Applied</option>
                    <option value="Approved" <?= $status['name_change'] == 'Approved' ? 'selected' : '' ?>>Approved</option>
                </select>
            </td>
        </tr>
        <tr>
            <td>Address Change (If Applicable)</td>
            <td>
                <select name="address_change" onchange="document.getElementById('statusForm').submit();">
                    <option value="N.A" <?= $status['address_change'] == 'N.A' ? 'selected' : '' ?>>Not Applicable</option>
                    <option value="Applied" <?= $status['address_change'] == 'Applied' ? 'selected' : '' ?>>Applied</option>
                    <option value="Approved" <?= $status['address_change'] == 'Approved' ? 'selected' : '' ?>>Approved</option>
                </select>
            </td>
        </tr>
        <tr>
            <td>Load Change (If Applicable)</td>
            <td>
                <select name="load_change" onchange="document.getElementById('statusForm').submit();">
                    <option value="N.A" <?= $status['load_change'] == 'N.A' ? 'selected' : '' ?>>Not Applicable</option>
                    <option value="Applied" <?= $status['load_change'] == 'Applied' ? 'selected' : '' ?>>Applied</option>
                    <option value="Approved" <?= $status['load_change'] == 'Approved' ? 'selected' : '' ?>>Approved</option>
                </select>
            </td>
        </tr>
        <tr>
            <td>MSEB Application</td>
            <td>
                <select name="mseb_application" onchange="document.getElementById('statusForm').submit();">
                    <option value="Pending" <?= $status['mseb_application'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Applied" <?= $status['mseb_application'] == 'Applied' ? 'selected' : '' ?>>Applied</option>
                    <option value="Approved" <?= $status['mseb_application'] == 'Approved' ? 'selected' : '' ?>>Approved</option>
                </select>
            </td>
        </tr>
        <tr>
            <td>National Portal Application</td>
            <td>
                <select name="national_portal" onchange="document.getElementById('statusForm').submit();">
                    <option value="Pending" <?= $status['national_portal'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Applied" <?= $status['national_portal'] == 'Applied' ? 'selected' : '' ?>>Applied</option>
                    <option value="Approved" <?= $status['national_portal'] == 'Approved' ? 'selected' : '' ?>>Approved</option>
                </select>
            </td>
        </tr>
        <tr>
            <td>Structure Raised</td>
            <td>
                <select name="structure_raised" onchange="document.getElementById('statusForm').submit();">
                    <option value="Pending" <?= $status['structure_raised'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="In progress" <?= $status['structure_raised'] == 'In progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Done" <?= $status['structure_raised'] == 'Done' ? 'selected' : '' ?>>Done</option>
                </select>
            </td>
        </tr>
        <tr>
            <td>Panel Installation</td>
            <td>
                <select name="panel_installation" onchange="document.getElementById('statusForm').submit();">
                    <option value="Pending" <?= $status['panel_installation'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="In progress" <?= $status['panel_installation'] == 'In progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Installed" <?= $status['panel_installation'] == 'Installed' ? 'selected' : '' ?>>Installed</option>
                </select>
            </td>
        </tr>
        <tr>
            <td>Inverter Installation</td>
            <td>
                <select name="inverter_installation" onchange="document.getElementById('statusForm').submit();">
                    <option value="Pending" <?= $status['inverter_installation'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="In progress" <?= $status['inverter_installation'] == 'In progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Installed" <?= $status['inverter_installation'] == 'Installed' ? 'selected' : '' ?>>Installed</option>
                </select>
            </td>
        </tr>
        <tr>
            <td>Meter Installation</td>
            <td>
                <select name="meter_installation" onchange="document.getElementById('statusForm').submit();">
                    <option value="Pending" <?= $status['meter_installation'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="In progress" <?= $status['meter_installation'] == 'In progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Installed" <?= $status['meter_installation'] == 'Installed' ? 'selected' : '' ?>>Installed</option>
                </select>
            </td>
        </tr>
    </tbody>
</table>

</form>


    </div>
    <div class="card horizontal-card">
            <h2 class="card-title">Assign To</h2>
        <form id="userSelectionForm" method="POST" action="">
    <table>
        <tr>
            <td><strong>Fabricator:</strong></td>
            <td>
                <select name="fabricator" onchange="document.getElementById('userSelectionForm').submit();">
                    <option value="">None</option>
                    <?php while ($row = $fabricators_result->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($row['username']) ?>" <?= $row['username'] == $customer_fabricator ? 'selected' : '' ?>>
                            <?= htmlspecialchars($row['username']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </td>
            <td><strong>Electrician:</strong></td>
            <td>
                <select name="electrician" onchange="document.getElementById('userSelectionForm').submit();">
                    <option value="">None</option>
                    <?php while ($row = $electricians_result->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($row['username']) ?>" <?= $row['username'] == $customer_electrician ? 'selected' : '' ?>>
                            <?= htmlspecialchars($row['username']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </td>
        </tr>
    </table>
</form>





    </div>



        <div class="card horizontal-card">
            <h2 class="card-title">Order Details</h2>
    <?php if (mysqli_num_rows($order_result) > 0): ?>
        <table class="table table-bordered orders-table">
            <thead>
                <tr>
                    <th>Product Serial</th>
                    <th>Order Date</th>
                    <th>Product Type</th>
                    <th>Manufacturer</th>
                    <th>Capacity</th>
                    <th>Vendor</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($order_row = mysqli_fetch_assoc($order_result)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($order_row['product_serial']); ?></td>
                        <td><?php echo htmlspecialchars($order_row['order_date']); ?></td>
                        <td><?php echo htmlspecialchars($order_row['product_type']); ?></td>
                        <td><?php echo htmlspecialchars($order_row['company_name']); ?></td>
                        <td><?php echo htmlspecialchars($order_row['capacity']); ?></td> 
                        <td><?php echo htmlspecialchars($order_row['vendor_code']); ?></td> 
                        <td>
                            <form action="delete_order.php" method="post" onsubmit="return confirm('Are you sure you want to remove this order?');">
                                <input type="hidden" name="serial" value="<?php echo htmlspecialchars($order_row['product_serial']); ?>">
                                <input type="hidden" name="customer_id" value="<?php echo htmlspecialchars($customer_data['id']); ?>">
                                <button type="submit" class="btn btn-danger" style="height:35px; width:100px; border-radius:25px;">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <br>

    <?php else: ?>
        <p>No orders found for this customer.</p>
    <?php endif; ?>
           

    <?php if (mysqli_num_rows($new_products_result) > 0): ?>
        </div>
        <div class="card horizontal-card">
            
    <h5 class="card-title">Other Products</h5>
    <table class="table table-bordered orders-table">
        <thead>
            <tr>
                <th>Product Name</th>
                <th>Quantity</th>
                <th>Action</th> <!-- New column for actions -->
            </tr>
        </thead>
        <tbody>
            <?php while ($new_product_row = mysqli_fetch_assoc($new_products_result)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($new_product_row['product_name']); ?></td>
                    <td><?php echo htmlspecialchars($new_product_row['quantity']); ?></td>
                    <td>
                        
                        <!-- Delete Button -->
                        <form action="delete_product.php" method="post" style="display:inline;">
                            <input type="hidden" name="customer_id" value="<?php echo htmlspecialchars($customer_id); ?>">
                            <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($new_product_row['product_name']); ?>">
                            <button type="submit" class="btn btn-danger" style="height:35px; width:100px; border-radius:25px;">Remove</button>
                        </form>
                    </td>
                </tr>

                

            <?php endwhile; ?>
         </tbody>
        </table>
     
    <?php endif; ?>
       </div>    

    
      
        


    </div> <!-- right panel end  -->
    

    

    <script>
    $(document).ready(function () {
        // Load products when the modal is shown
        $('#addProductModal').on('show.bs.modal', function () {
            $('#suggestions').hide(); // Hide suggestions when modal is shown
            $('#product_name').val(''); // Clear product name input
            fetchExistingProducts(); // Fetch existing products
        });

        // Function to fetch existing product names from new_products
        function fetchExistingProducts() {
            var customerId = $('input[name="customer_id"]').val(); // Get customer ID
            $.ajax({
                url: 'fetch_existing_products.php', // PHP file to fetch existing products
                type: 'GET',
                data: { customer_id: customerId }, // Pass customer ID
                success: function (data) {
                    const products = JSON.parse(data);
                    const suggestionsList = $('#suggestions');
                    suggestionsList.empty(); // Clear previous options

                    if (products.length > 0) {
                        products.forEach(product => {
                            const item = $('<div class="suggestion-item"></div>').text(`${product.product_name} (${product.quantity})`);
                            item.on('click', function () {
                                $('#product_name').val(product.product_name); // Set the product name
                                suggestionsList.hide(); // Hide suggestions after selection
                            });
                            suggestionsList.append(item);
                        });
                        suggestionsList.show(); // Show the suggestions list
                    } else {
                        suggestionsList.hide(); // Hide if no products found
                    }
                },
                error: function (xhr, status, error) {
                    console.error('Error fetching existing products:', error);
                }
            });
        }

        // Handle form submission
        $('#addProductForm').on('submit', function (e) {
            e.preventDefault(); // Prevent the form from submitting normally

            var productName = $('#product_name').val();
            var quantity = $('#quantity').val();
            var customerId = $('input[name="customer_id"]').val();

            $.ajax({
                url: 'check_product.php', // PHP file to check product existence
                type: 'POST',
                data: {
                    product_name: productName,
                    quantity: quantity,
                    customer_id: customerId
                },
                success: function (response) {
                    var res = JSON.parse(response);
                    if (res.success) {
                        alert("Product added successfully!");
                        $('#addProductModal').modal('hide');
                        location.reload(); // Reload the page to show updated orders
                    } else {
                        alert("Error: " + res.message);
                    }
                },
                error: function (xhr, status, error) {
                    console.error(xhr.responseText); // Log error to console
                    alert("An error occurred. Please try again.");
                }
            });
        });

        // Fetch products based on input
        $('#product_name').on('input', function () {
            var searchTerm = $(this).val();
            if (searchTerm.length >= 2) { // Check if input length is at least 2 characters
                fetchProducts(searchTerm);
            } else {
                $('#suggestions').hide(); // Hide suggestions if less than 2 characters
            }
        });

        // Function to fetch products
        function fetchProducts(searchTerm = '') {
            $.ajax({
                url: 'search_products.php', // The PHP file to fetch products
                type: 'GET',
                data: { search: searchTerm }, // Pass the search term
                success: function (data) {
                    const products = JSON.parse(data);
                    const suggestionsList = $('#suggestions');
                    suggestionsList.empty(); // Clear previous options

                    if (products.length > 0) {
                        products.forEach(product => {
                            const item = $('<div class="suggestion-item"></div>').text(`${product.product_name} (${product.quantity})`);
                            item.on('click', function () {
                                $('#product_name').val(product.product_name); // Set the product name
                                suggestionsList.hide(); // Hide suggestions after selection
                            });
                            suggestionsList.append(item);
                        });
                        suggestionsList.show(); // Show the suggestions list
                    } else {
                        suggestionsList.hide(); // Hide if no products found
                    }
                },
                error: function (xhr, status, error) {
                    console.error('Error fetching products:', error);
                }
            });
        }

        // Hide suggestions when clicking outside
        $(document).on('click', function (e) {
            if (!$(e.target).closest('#product_name').length) {
                $('#suggestions').hide(); // Hide suggestions if clicked outside
            }
        });
    });
</script>

<script>
    function toggleMenu(menuId) {
      var menu = document.getElementById(menuId);
      menu.classList.toggle('hidden');
      
      // Auto-hide the menu after 10 seconds
      setTimeout(function() {
        menu.classList.add('hidden');
      }, 5000); // 10 seconds in milliseconds
    }

    document.getElementById('menu-toggle-invoice').addEventListener('click', function() {
      toggleMenu('floating-menu-invoice');
    });

    document.getElementById('menu-toggle-download').addEventListener('click', function() {
      toggleMenu('floating-menu-download');
    });
  </script>
  </script>


    <script>
    const hamburger = document.querySelector('.hamburger');
    const mobileMenu = document.getElementById('mobile-menu');

    hamburger.addEventListener('click', () => {
        mobileMenu.style.display = mobileMenu.style.display === 'block' ? 'none' : 'block';
    });
</script>
</body>
</html>
