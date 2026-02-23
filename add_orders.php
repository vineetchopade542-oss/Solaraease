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

if (isset($_GET['id'])) {
    $customer_id = $_GET['id'];

    // Optionally, validate the customer_id (ensure it's a numeric value)
    if (!is_numeric($customer_id)) {
        // Handle invalid customer_id (redirect or show error)
        header('Location: error_page.php');
        exit;
    }

    // Fetch the customer details from the database using the customer_id
    require_once "config.php"; // Ensure DB connection is available
    $sql = "SELECT id, name, phone FROM customers WHERE id = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $customer_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            $customer_name = $row['name'];
            $customer_phone = $row['phone'];
        } else {
            echo "Customer not found.";
            exit;
        }
        mysqli_stmt_close($stmt);
    }

} 

?>

<?php


// Include config file
require_once "config.php";

// Initialize variables
$success_msg = "";
$error_msg = "";
$customers = [];
$serial_number_err = "";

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

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $customer_id = trim($_POST['customer_id']); // Get the customer ID from the hidden field
    $serial_numbers_input = $_POST['serial_numbers'] ?? []; // Fetch product serial numbers
    $success_serials = []; // To track successfully added serial numbers
    $failed_serials = [];  // To track invalid or failed serial numbers

    if (empty($customer_id)) {
        $_SESSION['error_msg'] = "Customer not found.";
    } else {
        foreach ($serial_numbers_input as $serial_input) {
            $serial_input = trim($serial_input);

            // Handle serial numbers
            $serials_to_process = [];
            if (strpos($serial_input, '|') !== false) {
                // Split serial numbers by the pipe '|'
                $serials_to_process = explode('|', $serial_input);
                array_shift($serials_to_process); // Remove the first serial number (as specified)
            } else {
                $serials_to_process = [$serial_input]; // No separator, process as a single serial number
            }

            foreach ($serials_to_process as $serial_number) {
                $serial_number = trim($serial_number);

                if (!empty($serial_number)) {
                    // Validate against `orders` table
                    $order_check_sql = "SELECT id FROM orders WHERE product_serial = ? AND company_id = ?";
                    if ($stmt = mysqli_prepare($link, $order_check_sql)) {
                        mysqli_stmt_bind_param($stmt, "si", $serial_number, $company_id);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_store_result($stmt);

                        if (mysqli_stmt_num_rows($stmt) > 0) {
                            $failed_serials[] = $serial_number;
                            
                        } else {
                            // Validate against `inventory` table
                            $inventory_check_sql = "SELECT * FROM inventory WHERE serial_number = ? AND company_id = ?";
                            if ($inv_stmt = mysqli_prepare($link, $inventory_check_sql)) {
                                mysqli_stmt_bind_param($inv_stmt, "si", $serial_number, $company_id);
                                mysqli_stmt_execute($inv_stmt);
                                $result = mysqli_stmt_get_result($inv_stmt);

                                if ($row = mysqli_fetch_assoc($result)) {
                                    // Insert into `products` table
                                    $insert_product_sql = "INSERT INTO products (company_id, date_of_manufacture, serial_number, company_name, capacity, product_type, inward_date, vendor_code) 
                                                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                                    if ($product_stmt = mysqli_prepare($link, $insert_product_sql)) {
                                        mysqli_stmt_bind_param($product_stmt, "ssssssss", 
                                            $row['company_id'], 
                                            $row['date_of_manufacture'], 
                                            $row['serial_number'], 
                                            $row['company_name'], 
                                            $row['capacity'], 
                                            $row['product_type'], 
                                            $row['inward_date'], 
                                            $row['vendor_code']
                                        );
                                        mysqli_stmt_execute($product_stmt);
                                        mysqli_stmt_close($product_stmt);
                                    }

                                    // Remove from `inventory`
                                    $delete_inventory_sql = "DELETE FROM inventory WHERE serial_number = ? AND company_id = ?";
                                    if ($delete_stmt = mysqli_prepare($link, $delete_inventory_sql)) {
                                        mysqli_stmt_bind_param($delete_stmt, "si", $serial_number, $company_id);
                                        mysqli_stmt_execute($delete_stmt);
                                        mysqli_stmt_close($delete_stmt);
                                    }

                                     // Insert the order into the orders table
                                    $order_sql = "INSERT INTO orders (customer_id, product_serial, company_id) VALUES (?, ?,?)";
                                    if ($order_stmt = mysqli_prepare($link, $order_sql)) {
                                        mysqli_stmt_bind_param($order_stmt, "isi", $customer_id, $serial_number,$company_id);
                                        mysqli_stmt_execute($order_stmt);
                                        mysqli_stmt_close($order_stmt);
                                    }

                                    $success_serials[] = $serial_number;
                                    // Success or error messages
        if (!empty($success_serials)) {
            $_SESSION['success_msg'] = "Successfully added serial numbers: " . implode(', ', $success_serials);
        }
                                } else {
                                    $failed_serials[] = $serial_number;
                                    $_SESSION['error_msg'] = "Serial Number $serial_number not found in inventory.";
                                }
                                mysqli_stmt_close($inv_stmt);
                            }
                        }
                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }

        // Success or error messages
        if (!empty($success_serials)) {
            $_SESSION['success_msg'] = "Successfully added serial numbers: " . implode(', ', $success_serials);
        }

        
    }

    // Redirect to the same page after processing
    header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . urlencode($customer_id));
    exit;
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SolarEase | Solar CRM</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.4/html5-qrcode.min.js" crossorigin="anonymous"></script>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F9FAFB;
            color: #333;
            padding-top: 10px;
            margin-left:10px;
        }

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
            margin-top: 80px;
        }

        .mobile-menu a {
            display: block;
            margin: 10px 0;
            color: black;
            text-align: center;
            
        }

        /* Responsive Styling */
        @media (max-width: 768px) {
            .navbar-nav {
                display: none;
            }

            .hamburger {
                display: block;
            }
        }

        .wrapper {
            width: 95%;   
            margin-top: 88px;
            padding: 30px;
            
        }

        h2 {
            font-size: 28px;
            font-weight: 600;
            
            margin-bottom: 30px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .input-group {
            display: flex;
            align-items: center;
            position: relative;
        }

        .input-group input {
            border-radius: 8px;
            border: 1px solid #ccc;
            padding: 12px;
            width: 100%;
            font-size: 16px;
            color: #333;
            transition: all 0.3s ease;
        }

        .input-group input:focus {
            border-color: #007bff;
            outline: none;
        }

        .input-group button {
            border: none;
            background-color: transparent;
            color: #007bff;
            font-size: 14px;
            cursor: pointer;
            padding: 0;
            margin-left: 10px;
        }

        .input-group button:hover {
            text-decoration: underline;
        }

        .invalid-feedback {
            display: block;
            color: red;
            font-size: 12px;
        }

        .btn {
            border-radius: 12px;
            padding: 12px 25px;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .btn-primary {
            background-color: #007bff;
            
            color: white;
            border: none;
        }

        .btn-primary:hover {
            background-color: #0056b3;
        }

        .btn-info {
            background-color: #24a2dd;
            color: white;
            border: none;
        }

        .btn-info:hover {
            background-color: #1b7ba0;
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
            border: none;
        }

        .btn-secondary:hover {
            background-color: #5a6368;
        }

        #reader {
            width: 295px;
            height: auto;
            margin-top: 20px;
            padding: 15px;
            border: 1px dashed #ccc;
            text-align: center;
            border-radius: 10px;
            background-color: #f8f9fa;
            margin-bottom: 20px;
        }

        #reader h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 500;
            color: #666;
        }

        @media (max-width: 768px) {
            .wrapper {
                padding: 20px;
            }

            h2 {
                font-size: 24px;
            }

            .input-group {
                flex-direction: column;
            }

            .input-group input {
                margin-bottom: 10px;
            }
        }

        

        /* Responsive Styling */
        @media (max-width: 768px) {
            .navbar-nav {
                display: none;
            }

            .hamburger {
                display: block;
            }
        }
    </style>
</head>
<body>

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
    
    
    <!-- Mobile Menu -->
    <div class="mobile-menu d-lg-none" id="mobile-menu">
        <a class="nav-link" href="inventory">Inventory</a>
        <a class="nav-link" href="view_customers">B2C</a>
        <a class="nav-link" href="view_retailers">B2B</a>
        
        <a class="nav-link" href="logout.php">Logout</a>
    </div>

    
    <div class="wrapper">
        <h2>Add Order</h2>

     
        <!-- Display success or error messages -->
        <?php if (isset($_SESSION['success_msg'])): ?>
            <p class="alert alert-success"><?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?></p>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_msg'])): ?>
            <p class="alert alert-danger"><?php echo $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?></p>
        <?php endif; ?>

       

        <form  id="orderForm" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" id="order-form">

            <div class="form-group">
                
            <div class="customer-details">
              <p><strong>Name:</strong> <?php echo htmlspecialchars($customer_name); ?></p>
              <p><strong>Phone:</strong> <?php echo htmlspecialchars($customer_phone); ?></p>
            </div>
            </div>

            <input type="hidden" name="customer_id" id="customer_id" value="<?php echo $customer_id; ?>"> <!-- Hidden field to store customer ID -->
        
            <!-- Add more serial numbers dynamically -->
<div id="serial-list">
    <h5>Serial Numbers</h5>
    <!-- Serial number input field -->
    <input id="barcodeinput" type="text" name="serial_numbers[]" class="form-control" placeholder="Enter Serial Number">
    <div class="form-group">
        <!-- Additional content goes here -->
    </div>
</div>

            
            
            <!-- QR/Barcode Scanner -->
            <div id="reader">Barcode Scanner</div>
            <button class="btn btn-info mt-2" type="button" id="scanButton" style = "width:295px;">Scan Barcode</button>
            
            <br>
            <br>

            
            <div>
            
            <input type="submit" class="btn btn-primary" style = "width:48%; margin-top:10px;"" value="Add Order">
            
            
            <a href="view_customers.php" class="btn btn-secondary" style = "width:48%; margin-top:10px;" >Back</a>
            </div>
            
            
        </form>
    </div>

     <script>
      document.addEventListener("DOMContentLoaded", function () {
    let scannerInitialized = false;
    let html5QrCodeScanner;

    function startScanner() {
        const readerElement = document.getElementById('reader');

        if (!scannerInitialized) {
            readerElement.style.display = 'block'; // Show the scanner
            html5QrCodeScanner = new Html5QrcodeScanner(
                "reader", { fps: 30, qrbox: 250 }
            );

            html5QrCodeScanner.render(onScanSuccess, onScanError);
            scannerInitialized = true;
        }
    }

    function closeScanner() {
        if (scannerInitialized) {
            setTimeout(() => {
                html5QrCodeScanner.clear();
                document.getElementById('reader').style.display = 'none';
                scannerInitialized = false;
            }, 200); // Close scanner after 2 seconds
        }
    }

    function onScanSuccess(decodedText) {
        const serialInputs = document.querySelectorAll('[name="serial_numbers[]"]');
        for (let input of serialInputs) {
            if (!input.value) {
                input.value = decodedText;
                break;
            }
        }

        closeScanner(); // Close scanner after reading data
        document.getElementById("orderForm").submit(); // Auto-submit form
    }

    function onScanError(error) {
        console.warn(`Error scanning: ${error}`);
    }

    // Start scanner on page load
    startScanner();

    // Allow starting the scanner manually
    document.getElementById('scanButton').addEventListener('click', startScanner);
});


        // AJAX request for customer search
        document.getElementById('customer_search').addEventListener('keyup', function() {
            const query = this.value;
            if (query.length >= 2) { // Only search if more than 2 characters
                const xhr = new XMLHttpRequest();
                xhr.open("GET", `search_customer.php?query=${encodeURIComponent(query)}`, true);
                xhr.onload = function() {
                    if (xhr.status === 200) {
                        const customers = JSON.parse(xhr.responseText);
                        let suggestions = '';
                        customers.forEach(function(customer) {
                            suggestions += `<div class="suggestion-item" data-id="${customer.id}">${customer.name} (${customer.phone})</div>`;
                        });
                        document.getElementById('customer_list').innerHTML = suggestions;

                        // Add click event to each suggestion
                        document.querySelectorAll('.suggestion-item').forEach(function(item) {
                            item.addEventListener('click', function() {
                                document.getElementById('customer_search').value = this.textContent;
                                document.getElementById('customer_id').value = this.getAttribute('data-id');
                                document.getElementById('customer_list').innerHTML = ''; // Clear suggestions
                            });
                        });
                    }
                };
                xhr.send();
            } else {
                document.getElementById('customer_list').innerHTML = ''; // Clear suggestions if query is too short
            }
        });

        // Remove serial number fields
        document.querySelectorAll('.remove-product').forEach(function(element) {
            element.addEventListener('click', function() {
                this.parentElement.remove();
            });
        });

         // Automatically submit form when barcode is scanned using a physical scanner
    document.getElementById("serial_number").addEventListener("keydown", function (event) {
        // Check if the Enter key (keyCode 13) is pressed
        if (event.key === "Enter" || event.keyCode === 13) {
            event.preventDefault(); // Prevent the default form submission behavior
            document.getElementById("orderForm").submit(); // Automatically submit the form
        }
    });

   


    </script>
    <script>
    window.onload = function () {
        // Select the input field with the ID "barcodeinput"
        const barcodeInput = document.getElementById('barcodeinput');
        if (barcodeInput) {
            barcodeInput.focus(); // Focus the input field
        }
    };
</script>

</body>
</html>