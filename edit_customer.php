<?php
session_start(); // Start the session

// Define allowed roles for this page (e.g., 'admin' and 'manager')
$allowed_roles = ['admin', 'manager', 'employee']; // Adjust roles as needed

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
$query = "SELECT company_id FROM users WHERE username = ?";
if ($stmt = mysqli_prepare($link, $query)) {
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result->num_rows > 0) {
        $company_id = $result->fetch_assoc()['company_id'];
    } else {
        // If no company_id is found, redirect to login or an error page
        header("Location: login.php");
        exit();
    }
    mysqli_stmt_close($stmt);
}

// Fetch company name from the signup_users table using company_id
$company_name_query = "SELECT company_name FROM signup_users WHERE id = '$company_id'";
$company_name_result = $link->query($company_name_query);
$company_name = "";
if ($company_name_result->num_rows > 0) {
    $company_name = $company_name_result->fetch_assoc()['company_name'];
}

// Initialize variables
$name = $phone = $alt_phone = $consumer_no = $required_capacity = $city = $address = $email = $google_location = $old_meter_reading = "";
$phone_err = $consumer_no_err = "";

// Check if the id parameter is set
if (isset($_GET["id"]) && !empty($_GET["id"])) {
    $id = trim($_GET["id"]);

     // Prepare a select statement to fetch customer details
    $sql = "SELECT * FROM customers WHERE id = ? AND company_id = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $id, $company_id); // Bind both customer ID and logged-in user's company_id
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        // Check if the customer exists and belongs to the same company
        if (mysqli_num_rows($result) == 1) {
            $customer = mysqli_fetch_assoc($result);
            $name = $customer['name'];
            $phone = $customer['phone'];
            $alt_phone = $customer['alt_phone'];
            $consumer_no = $customer['consumer_no'];
            $required_capacity = $customer['required_capacity'];
            $city = $customer['city'];
            $address = $customer['address'];
            $email = $customer['email'];
            $google_location = $customer['google_location'];
            $old_meter_reading = $customer['old_meter_reading']; // Fetch old meter reading
        } else {
            echo "Customer not found or you do not have access to this customer.";
            exit;
        }
        mysqli_stmt_close($stmt);
    }
} else {
    echo "Invalid request.";
    exit();
}



// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate name
    $name = trim($_POST["name"]);

    // Validate phone: must be digits only
    $phone = trim($_POST["phone"]);
    if (!ctype_digit($phone)) {
        $phone_err = "Please enter a valid phone number with digits only.";
    }

    // Validate alt_phone: must be digits only
    $alt_phone = trim($_POST["alt_phone"]);
    if (!empty($alt_phone) && !ctype_digit($alt_phone)) {
        $phone_err = "Please enter a valid alternate phone number with digits only.";
    }

    // Validate consumer number
    $consumer_no = trim($_POST["consumer_no"]);

    

    

    // Validate other fields
    $required_capacity = trim($_POST["required_capacity"]);
    $city = trim($_POST["city"]);
    $address = trim($_POST["address"]);
    $email = trim($_POST["email"]);
    $google_location = trim($_POST["google_location"]);
    $old_meter_reading = trim($_POST["old_meter_reading"]);

    // Check input errors before updating the customer database
    if (empty($phone_err) && empty($consumer_no_err)) {
        // Prepare an update statement
        $sql = "UPDATE customers SET name=?, phone=?, alt_phone=?, consumer_no=?, required_capacity=?, city=?, address=?, email=?, google_location=?, old_meter_reading=? WHERE id=?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "ssssssssssi", $name, $phone, $alt_phone, $consumer_no, $required_capacity, $city, $address, $email, $google_location, $old_meter_reading, $id);
            
            // Attempt to execute the prepared statement
            if (mysqli_stmt_execute($stmt)) {
                // Redirect to the view customers page after successful update
                header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . urlencode($id));
                exit();

            } else {
                echo "Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        }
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
    <title>SolarEase | Solar CRM</title>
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
            padding-top: 110px;
        }

        /* Wrapper card */
        .wrapper {
            width: 95%;   
            margin: 0 auto;
            padding: 30px;
           
        }
        h2 {
            margin-bottom: 20px;
            
        }
        .error {
            color: red;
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
        <div>
        <h2>Edit Customer</h2>
         
        </div>

        <!-- Display phone and consumer number error messages -->
        <?php if (!empty($phone_err)): ?>
            <p class="error"><?php echo $phone_err; ?></p>
        <?php endif; ?>
        <?php if (!empty($consumer_no_err)): ?>
            <p class="error"><?php echo $consumer_no_err; ?></p>
        <?php endif; ?>

        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $id; ?>" method="post">
            <div class="form-group">
                <label>Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($name); ?>" required>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($phone); ?>" pattern="\d*" title="Please enter digits only" required>
            </div>
            <div class="form-group">
                <label>Alternate Phone Number</label>
                <input type="text" name="alt_phone" class="form-control" value="<?php echo htmlspecialchars($alt_phone); ?>" pattern="\d*" title="Please enter digits only">
            </div>
            <div class="form-group">
                <label>Consumer Number</label>
                <input type="text" name="consumer_no" class="form-control" value="<?php echo htmlspecialchars($consumer_no); ?>" >
            </div>
            <div class="form-group">
                <label>Required Capacity</label>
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
                <label>Google Location</label>
                <input type="text" name="google_location" class="form-control" value="<?php echo htmlspecialchars($google_location); ?>">
            </div>
            <div class="form-group">
                <label>Old Meter Reading</label>
                <input type="text" name="old_meter_reading" class="form-control" value="<?php echo htmlspecialchars($old_meter_reading); ?>">
            </div>


            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Update" style="width:135px;">
                <a href="javascript:history.back()" class="btn btn-secondary" style="width: 135px;">Back</a>

                
                
            </div>
            <div class="form-group">
                
                <a href="delete_customer.php?id=<?php echo $customer['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this customer?');" style="width:275px;" >
                                    Delete Customer
                                </a>
                
            </div>
        </form>
    </div>
</body>
</html>
