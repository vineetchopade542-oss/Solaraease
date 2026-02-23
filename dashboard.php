<?php
session_start(); // Start the session

// Define allowed roles for this page
$allowed_roles = ['admin']; // Adjust roles as needed

// Check if the user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php"); // Redirect to login page if not logged in
    exit();
}

// Check if the user's role is allowed
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
    echo "Error, " . htmlspecialchars($_SESSION['role']) . "! You don't have access to this page.";
    exit();
}

// Include the database configuration
require_once 'config.php';

// Fetch user_id from signup_users for the logged-in user's username
$user_id = null;
if (isset($_SESSION['username'])) {
    $sql = "SELECT id FROM signup_users WHERE username = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $_SESSION['username']);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_bind_result($stmt, $user_id);
            mysqli_stmt_fetch($stmt);
        }
        mysqli_stmt_close($stmt);
    }
    if (!$user_id) {
        die("Error: Unable to retrieve user ID.");
    }
}

// Initialize variables
$owner_name = $company_name = $company_phone = $phone_number = $company_address1 = $company_address2 = $company_city = $company_state = $gst_no = $logo = $email = "";
$bank_account_name = $bank_name = $bank_account_number = $bank_branch = $bank_IFSC = "";
$bank_IFSC = "";
$upi_id = "";
$success_message = $error_message = "";

// Handle form submission for updating company and bank details
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['submit_company_details'])) {
        // Sanitize and validate the input fields
        $owner_name = mysqli_real_escape_string($link, $_POST['owner_name']);
        $upi_id = mysqli_real_escape_string($link, $_POST['upi_id']);
        $company_name = mysqli_real_escape_string($link, $_POST['company_name']);
        $company_address1 = mysqli_real_escape_string($link, $_POST['company_address1']);
        $company_address2 = mysqli_real_escape_string($link, $_POST['company_address2']);
        $company_phone = mysqli_real_escape_string($link, $_POST['company_phone']);
        $phone_number = mysqli_real_escape_string($link, $_POST['phone_number']);
        $company_city = mysqli_real_escape_string($link, $_POST['company_city']);
        $company_state = mysqli_real_escape_string($link, $_POST['company_state']);
        $gst_no = mysqli_real_escape_string($link, $_POST['gst_no']);
        $bank_account_name = mysqli_real_escape_string($link, $_POST['bank_account_name']);
        $bank_name = mysqli_real_escape_string($link, $_POST['bank_name']);
        $bank_account_number = mysqli_real_escape_string($link, $_POST['bank_account_number']);
        $bank_branch = mysqli_real_escape_string($link, $_POST['bank_branch']);
        $bank_IFSC = mysqli_real_escape_string($link, $_POST['bank_IFSC']);
        
        // Handle file upload (logo)
        $logo_tmp = $_FILES['logo']['tmp_name'];
        $logo_name = $_FILES['logo']['name'];
        $target_dir = "media/";
        $new_logo_name = 'logo_' . time() . '_' . uniqid() . '.' . pathinfo($logo_name, PATHINFO_EXTENSION);
        $target_file = $target_dir . $new_logo_name;

        if (!empty($logo_tmp)) {
            $check = getimagesize($logo_tmp);
            if ($check !== false) {
                if (move_uploaded_file($logo_tmp, $target_file)) {
                    $sql = "UPDATE signup_users SET owner_name = ?, company_name = ?, company_address1 = ?, company_address2 = ?, company_phone = ?, phone_number = ?, company_city = ?, company_state = ?, gst_no = ?, logo = ?, bank_account_name = ?, bank_name = ?, bank_account_number = ?, bank_branch = ?, bank_IFSC = ?, upi_id = ? WHERE id = ?";
                    if ($stmt = mysqli_prepare($link, $sql)) {
                        mysqli_stmt_bind_param($stmt, "sssssssssssssssii", $owner_name, $company_name, $company_address1, $company_address2, $company_phone, $phone_number, $company_city, $company_state, $gst_no, $target_file, $bank_account_name, $bank_name, $bank_account_number, $bank_branch, $bank_IFSC, $upi_id, $user_id);
                        if (mysqli_stmt_execute($stmt)) {
                            $success_message = "Company and bank details updated successfully!";
                        } else {
                            $error_message = "Error: Could not execute the query.";
                        }
                        mysqli_stmt_close($stmt);
                    }
                } else {
                    $error_message = "Error uploading logo.";
                }
            } else {
                $error_message = "File is not an image.";
            }
        } else {
            $sql = "UPDATE signup_users SET company_name = ?,owner_name = ?, company_address1 = ?, company_address2 = ?, company_phone = ?, phone_number = ?, company_city = ?, company_state = ?, gst_no = ?, bank_account_name = ?, bank_name = ?, bank_account_number = ?, bank_branch = ?, bank_IFSC = ?, upi_id = ? WHERE id = ?";
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, "sssssssssssssssi", $company_name, $owner_name, $company_address1, $company_address2, $company_phone, $phone_number, $company_city, $company_state, $gst_no, $bank_account_name, $bank_name, $bank_account_number, $bank_branch, $bank_IFSC, $upi_id, $user_id);
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Company and bank details updated successfully!";
                } else {
                    $error_message = "Error: Could not execute the query.";
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

// Retrieve company and bank details
$sql = "SELECT username, company_name, owner_name, company_phone, phone_number, company_address1, company_address2, company_city, company_state, gst_no, logo, email, bank_account_name, bank_name, bank_account_number, bank_branch, bank_IFSC, upi_id FROM signup_users WHERE id = ?";
if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $username, $company_name, $owner_name, $company_phone, $phone_number, $company_address1, $company_address2, $company_city, $company_state, $gst_no, $logo, $email, $bank_account_name, $bank_name, $bank_account_number, $bank_branch, $bank_IFSC, $upi_id);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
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
    <link rel="icon" href="media/logo.png" type="image/png">
    <title>SolarEase </title>
     <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F9FAFB;
            color: #333;
            padding-top: 70px;
             display: flex;
            overflow: auto;
           
        }

        .wrapper {
            width: 100%;   
            margin: 40px;
            padding: 5px;
            
            border-radius: 25px;
            background: white,0.5; /* Semi-transparent grey */ /* Semi-transparent white background */
            backdrop-filter: blur(10px); /* Apply a blur effect */
            border-radius: 40px;
             display: flex;
            overflow: auto;
        }

        h2 {
            font-weight: 500;
            color: #007bff;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left; /* Align labels to the left */
        }

        .form-group input[type="text"], 
        .form-group input[type="email"], 
        .form-group input[type="file"] {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 5px;
            border: 1px solid #ccc;
            box-sizing: border-box;
        }

        .form-group input[type="file"] {
            padding: 5px;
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
            color: white;
        }

        .btn-primary:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
        }

        .company-details {
            margin-top: 20px;
        }

        .company-details div {
            margin-bottom: 15px;
        }

        label {
            font-weight: bold;
            display: block; /* Make label behave like a block element */
            margin-bottom: 5px; /* Add some space between label and input */
        }

        /* Style for displaying the logo */
        .logo-preview img {
            max-width: 300px;
            
        }

        .success-message, .error-message {
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
            text-align: center;
            font-size: 14px;
        }
        .success-message {
            background-color: #d4edda;
            color: #155724;
        }
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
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
        /* Left fixed vertical card */
        .left-panel {
            width: 30%;
            height: 100vh;
            padding: 10px;
            margin-top:80px;
            box-sizing: border-box;
            overflow-y: auto;
            text-align:center;
            
            
        }

        .vertical-card {
            width: 100%;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            border-radius: 25px;
        }

        /* Right panel with stacked cards */
        .right-panel {
            width: 65%;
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
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            border-radius: 25px;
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
    </style>

    <script>
        // Function to hide messages after 2 seconds
        document.addEventListener("DOMContentLoaded", function () {
            setTimeout(function () {
                const messages = document.querySelectorAll('.success-message, .error-message');
                messages.forEach(msg => msg.style.display = 'none');
            }, 2000); // 2000ms = 2 seconds
        });
    </script>
    
</head>

<body>
    <nav class="navbar navbar-expand-lg">
        <div class="container d-flex justify-content-between align-items-center">
            <!-- Navbar Brand (Logo) -->
            <a href="home">
            <div class="navbar-brand">
                <?php echo htmlspecialchars(strtoupper($company_name)); ?> 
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
    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
           <li class="nav-item">
                <a class="nav-link" href="home.php">Inventory</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="view_customers.php">B2C</a>
            </li>
            <li class="nav-item">
             <a class="nav-link" href="register.php">Manage Users</a>
            </li>
            <?php endif; ?>
        <li class="nav-item">
         <a class="nav-link" href="logout.php">Logout</a>
     </li>
    </div>

<div class="wrapper">
    <div class="left-panel">
     <!-- Display current logo if it exists -->
            <?php if (!empty($logo)): ?>
                <div class="logo-preview">
                    
                    <img src="<?php echo htmlspecialchars($logo); ?>" alt="Your Company Logo">
                </div>
                <?php echo htmlspecialchars($company_name); ?>
                <br>
                <br>
                <!-- Display subscription status message -->
        
                <div>
               

                </div>
            <?php endif; ?>
    </div>
    <div class="right-panel">
        <h2>Company Details</h2>

        <!-- Display success or error message -->
        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>
        

        <!-- Displaying Current Company Details -->
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" disabled><br>
            </div>

            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" ><br>
            </div>

            <div class="form-group">
                <label for="company_name">Buisness Name:</label>
                <input type="text" name="company_name" value="<?php echo htmlspecialchars($company_name); ?>" ><br>
            </div>

            <div class="form-group">
                <label for="owner_name">Owner Name:</label>
                <input type="text" name="owner_name" value="<?php echo htmlspecialchars($owner_name); ?>" ><br>
            </div>
            <div class="form-group">
                <label for="phone_number">Phone Number:</label>
                <input type="text" name="phone_number" value="<?php echo htmlspecialchars($phone_number); ?>" ><br>
            </div>
            <div class="form-group">
                <label for="company_address">Company Address:</label>
                <input type="text" name="company_address1" value="<?php echo htmlspecialchars($company_address1); ?>" placeholder="Address Line 1" >
            </div>
             <div class="form-group">
                <label for="company_address">Address Line 2:</label>
                <input type="text" name="company_address2" value="<?php echo htmlspecialchars($company_address2); ?>" placeholder="Address Line 2 ">
            </div>

            <div class="form-group">
                <label for="company_phone">Company Phone:</label>
                <input type="text" name="company_phone" value="<?php echo htmlspecialchars($company_phone); ?>" ><br>
            </div>

            

            <div class="form-group">
                <label for="company_city">City:</label>
                <input type="text" name="company_city" value="<?php echo htmlspecialchars($company_city); ?>"><br>
            </div>

            <div class="form-group">
                <label for="company_state">State:</label>
                <input type="text" name="company_state" value="<?php echo htmlspecialchars($company_state); ?>" ><br>
            </div>

            <div class="form-group">
                <label for="gst_no">GST No:</label>
                <input type="text" name="gst_no" value="<?php echo htmlspecialchars($gst_no); ?>" ><br>
            </div>
            <p>Banking Details</p>
            <div class="form-group">
    <label for="bank_account_name">BANK Account Name:</label>
    <input type="text" name="bank_account_name" id="bank_account_name" value="<?php echo htmlspecialchars($bank_account_name); ?>" >
</div>

<div class="form-group">
    <label for="bank_name">BANK Name:</label>
    <input type="text" name="bank_name" id="bank_name" value="<?php echo htmlspecialchars($bank_name); ?>" >
</div>

<div class="form-group">
    <label for="bank_account_number"> BANK Account Number:</label>
    <input type="text" name="bank_account_number" id="bank_account_number" value="<?php echo htmlspecialchars($bank_account_number); ?>" >
</div>

<div class="form-group">
    <label for="bank_IFSC"> BANK IFSC Code:</label>
    <input type="text" name="bank_IFSC" id="bank_IFSC" value="<?php echo htmlspecialchars($bank_IFSC); ?>" >
</div>

<div class="form-group">
    <label for="bank_branch"> BANK Branch Name:</label>
    <input type="text" name="bank_branch" id="bank_branch" value="<?php echo htmlspecialchars($bank_branch); ?>" >
</div>
<div class="form-group">
    <label for="upi_id"> BANK UPI ID:</label>
    <input type="text" name="upi_id" id="upi_id" value="<?php echo htmlspecialchars($upi_id); ?>" >
</div>

            <div class="form-group">
                <label for="logo">Logo (if any):</label>
                <input type="file" name="logo"><br>
            </div>

           

            <button type="submit" name="submit_company_details" class="btn btn-primary">Save Changes</button>
        </form>
    </div>
      </div>
</body>
</html>
