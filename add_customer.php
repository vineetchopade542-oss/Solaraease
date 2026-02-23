<?php
session_start(); // Start the session

// Define allowed roles for this page (e.g., 'admin' and 'manager')
$allowed_roles = ['admin', 'manager','employee']; // Adjust roles as needed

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

// Fetch the logged-in user's company_id from the users table

$logged_in_user = $_SESSION['username']; // Replace with the correct session variable
$company_id = null;
$query = "SELECT company_id FROM users WHERE username = '$logged_in_user'";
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

// Define variables and initialize with empty values
$name = $phone = $alt_phone = $consumer_no = $required_capacity = $city = $address = $email = $google_location = $old_meter_reading = "";
$phone_err = $alt_phone_err = $consumer_no_err = $success_msg = ""; // Error messages

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate name
    $name = trim($_POST["name"]);

    // Validate phone: must be digits only
    $phone = trim($_POST["phone"]);
    if (!ctype_digit($phone)) {
        $phone_err = "Please enter a valid phone number with digits only.";
    } 
    

    // Validate alternate phone: digits only (optional)
    $alt_phone = trim($_POST["alt_phone"]);
    if (!empty($alt_phone) && !ctype_digit($alt_phone)) {
        $alt_phone_err = "Please enter a valid alternate phone number with digits only.";
    }

    

    // Validate required capacity
    $required_capacity = trim($_POST["required_capacity"]);

    // Validate city
    $city = trim($_POST["city"]);

    // Validate address
    $address = trim($_POST["address"]);

    // Validate email (optional)
    $email = trim($_POST["email"]); // No need to enforce a check here since it's optional

    // Validate Google Maps Location (optional)
    $google_location = trim($_POST["google_location"]); // Optional field

    // Validate Old Meter Reading (optional)
    $old_meter_reading = trim($_POST["old_meter_reading"]); // Optional field

    // Get the logged-in user's company_id from the users table
    
    $logged_in_user = $_SESSION['username']; // Assuming username is stored in session
    $company_id = null;

    // Fetch company_id from the users table
    $sql_company_id = "SELECT company_id FROM users WHERE username = ?";
    if ($stmt_company_id = mysqli_prepare($link, $sql_company_id)) {
        mysqli_stmt_bind_param($stmt_company_id, "s", $logged_in_user);
        mysqli_stmt_execute($stmt_company_id);
        $result_company_id = mysqli_stmt_get_result($stmt_company_id);
        $row_company_id = mysqli_fetch_assoc($result_company_id);
        $company_id = $row_company_id['company_id'];
        mysqli_stmt_close($stmt_company_id);
    }

    // Check input errors before inserting into the customer database
    if (empty($phone_err) && empty($consumer_no_err) && empty($alt_phone_err)) {
        // Prepare an insert statement for customers
        $sql = "INSERT INTO customers (name, phone, alt_phone, consumer_no, required_capacity, city, address, email, google_location, old_meter_reading, company_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        if ($stmt = mysqli_prepare($link, $sql)) {
            // If email or google_location is empty, store NULL in the database
            $email_param = empty($email) ? NULL : $email;
            $google_location_param = empty($google_location) ? NULL : $google_location;
            $old_meter_reading_param = empty($old_meter_reading) ? NULL : $old_meter_reading;

            mysqli_stmt_bind_param($stmt, "ssssssssssi", $name, $phone, $alt_phone, $consumer_no, $required_capacity, $city, $address, $email_param, $google_location_param, $old_meter_reading_param, $company_id);
            
            // Attempt to execute the prepared statement
            if (mysqli_stmt_execute($stmt)) {
                // Set success message
                $success_msg = "Customer added successfully!";
                sleep(2);
                header("Location: view_customers");
                exit;
                
                // Optionally, clear form fields after success
                $name = $phone = $alt_phone = $consumer_no = $required_capacity = $city = $address = $email = $google_location = $old_meter_reading = "";
            } else {
                echo "Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        }
    }
$status = "inactive"; // Default to inactive

// Fetch the status for the company_id from signup_users table
$sql_status = "SELECT status FROM signup_users WHERE id = ?";
if ($stmt_status = mysqli_prepare($link, $sql_status)) {
    mysqli_stmt_bind_param($stmt_status, "i", $company_id); // Use company_id as the ID in signup_users
    mysqli_stmt_execute($stmt_status);
    $result_status = mysqli_stmt_get_result($stmt_status);
    $row_status = mysqli_fetch_assoc($result_status);
    if ($row_status) {
        $status = $row_status['status'];
    }
    mysqli_stmt_close($stmt_status);
}

    // Close connection
    mysqli_close($link);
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
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f2f5;
            color: #333;
            padding: 10px;
            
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

        /* Wrapper card */
        .wrapper {
            width: 100%;
            margin-top: 88px;
            padding: 30px;
            background-color: #fff;
            border-radius: 25px;
           
        }

        h2 {
            font-weight: 500;
            
        }
        .error {
            color: red;
            margin-top: 10px;
        }
        .success {
            color: green;
            margin-top: 20px;
        }
        
        .form-control {
            font-size: 16px;
            padding: 12px 15px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        .btn {
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 500;
            padding: 10px 20px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .btn-primary {
            background-color: #007bff;
            border: none;
            padding: 12px 20px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .btn-secondary, .btn-info {
            padding: 12px 20px;
            font-size: 16px;
            font-weight: 500;
            text-transform: uppercase;
        }
        .button-container {
            display: flex;
            margin:10px;
            
            margin-top: 20px;
        }
        .fade-out {
            opacity: 1;
            transition: opacity 0.5s ease-in-out;
        }
        .hidden {
            opacity: 0;
        }
        .action-buttons a {
            text-decoration: none;
            color: white;
            padding: 10px 20px;
            margin: 0 10px;
            border-radius: 5px;
            font-weight: bold;
        }
        
        .btn-info {
            background-color: #1E90FF;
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
        <h2>Add Customer</h2>
        <span style="color: red;">*</span> Indicates Required Fields.
        <br>
        <br>
        <!-- Display phone, consumer number, and alternate phone error messages -->
        <?php if (!empty($phone_err)): ?>
            <p class="error"><?php echo $phone_err; ?></p>
        <?php endif; ?>
        <?php if (!empty($consumer_no_err)): ?>
            <p class="error"><?php echo $consumer_no_err; ?></p>
        <?php endif; ?>
        <?php if (!empty($alt_phone_err)): ?>
            <p class="error"><?php echo $alt_phone_err; ?></p>
        <?php endif; ?>

        <!-- Display success message -->
        <?php if (!empty($success_msg)): ?>
            <p id="successMsg" class="success fade-out"><?php echo $success_msg; ?></p>
        <?php endif; ?>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Name <span style="color: red;">*</span></label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($name); ?>" required>
            </div>
           <div class="form-group">
                <label>Phone Number <span style="color: red;">*</span></label>
                <input 
                    type="tel" 
                    name="phone" 
                    class="form-control" 
                    value="<?php echo htmlspecialchars($phone); ?>" 
                    required 
                    pattern="\d{10}" 
                    maxlength="10" 
                    title="Please enter exactly 10 digits.">
            </div>

            <div class="form-group">
                <label>Alternate Phone Number (Optional)</label>
                <input type="text" name="alt_phone" class="form-control" value="<?php echo htmlspecialchars($alt_phone); ?>">
            </div>
            <div class="form-group">
                <label>Consumer Number</label>
                <input type="text" name="consumer_no" class="form-control" value="<?php echo htmlspecialchars($consumer_no); ?>" >
            </div>
            <div class="form-group">
                <label>Required Capacity </label>
                <input type="text" name="required_capacity" class="form-control" value="<?php echo htmlspecialchars($required_capacity); ?>" >
            </div>
            <div class="form-group">
                <label>City</label>
                <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($city); ?>" >
            </div>
            <div class="form-group">
                <label>Address</label>
                <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($address); ?>" >
            </div>
            <div class="form-group">
                <label>Email (Optional)</label>
                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>">
            </div>
            <div class="form-group">
    <label>Google Maps Location (Optional)</label>
    <div class="input-group">
        <input type="text" name="google_location" id="google_location" class="form-control" 
               value="<?php echo htmlspecialchars($google_location); ?>" 
               placeholder="Paste Google Maps link here">
        <button type="button" id="fetchLocationBtn" >Fetch Location</button>
    </div>
</div>
            <div class="form-group">
                <label>Old Meter Reading (Optional)</label>
                <input type="text" name="old_meter_reading" class="form-control" value="<?php echo htmlspecialchars($old_meter_reading); ?>">
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Submit" style="width:135px;">
                <a href="view_customers" class="btn btn-secondary" style="width:135px;">Cancel</a>
                
            </div>
            
            
        </form>
    </div>

    <script>
        // Automatically hide the success message after 2 seconds
        window.onload = function() {
            const successMsg = document.getElementById("successMsg");
            if (successMsg) {
                setTimeout(function() {
                    successMsg.classList.add("hidden");
                }, 2000); // 2 seconds
            }
        };
    </script>
<script>
    // Status fetched from PHP
    const companyStatus = "<?php echo $status; ?>";

    // Get references to the submit button and status message
    const submitBtn = document.getElementById("submitBtn");
    const statusMessage = document.getElementById("statusMessage");

    // Check the status and update the UI
    if (companyStatus === "active") {
        submitBtn.disabled = false; // Enable the submit button
        statusMessage.textContent = ""; // Clear any status message
    } else {
        submitBtn.disabled = true; // Disable the submit button
        statusMessage.textContent = "Your company is currently inactive. Please contact support to activate.";
    }
</script>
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
                switch (error.code) {
                    case error.PERMISSION_DENIED:
                        alert("Permission denied. Please allow location access.");
                        break;
                    case error.POSITION_UNAVAILABLE:
                        alert("Location information is unavailable.");
                        break;
                    case error.TIMEOUT:
                        alert("The request to get location timed out.");
                        break;
                    default:
                        alert("An unknown error occurred.");
                        break;
                }
            });
        } else {
            alert("Geolocation is not supported by this browser.");
        }
    });
</script>
</body>

</html>
