<?php
session_start(); // Start the session to access logged-in user's details
include 'config.php';

// Assuming the logged-in user's username is stored in the session
$logged_in_username = $_SESSION['username'];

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

// Fetch company_id for the logged-in user
$query = "SELECT company_id FROM users WHERE username = ?";
$stmt = $link->prepare($query);
$stmt->bind_param("s", $logged_in_username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $logged_in_company_id = $row['company_id'];
} else {
    die("Error: Unable to fetch company ID for the logged-in user.");
}

$stmt->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $company_name = $_POST['company_name'];
    $address = $_POST['address'];
    $phone = $_POST['phone'];
    $contact_person_name = $_POST['contact_person_name'];
    $city = $_POST['city'];

    // Insert retailer with company_id
    $sql = "INSERT INTO retailers (company_name, address, phone, contact_person_name, city, company_id) 
            VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = $link->prepare($sql);
    $stmt->bind_param("sssssi", $company_name, $address, $phone, $contact_person_name, $city, $logged_in_company_id);

    if ($stmt->execute()) {
        echo "Retailer added successfully.";
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $link->close();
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
    
    <title>SolarEase | Solar CRM</title>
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
        <h2>Add Vendor</h2>
        <form method="POST" action="add_retailer.php">
    <label for="company_name">Company Name:</label>
    <input type="text"  class="form-control" id="company_name" name="company_name" required><br>

    <label for="city">City:</label>
    <input type="text" class="form-control" id="city" name="city" required><br>

    <label for="address">Address:</label>
    <textarea id="address"  class="form-control" name="address" required></textarea><br>

    

    <label for="contact_person_name">Contact Person Name:</label>
    <input type="text" class="form-control" id="contact_person_name" name="contact_person_name" ><br>

   <label for="phone">Phone:</label>
<input 
    type="tel" 
    class="form-control" 
    id="phone" 
    name="phone" 
    required 
    pattern="\d{10}" 
    maxlength="10" 
    title="Please enter exactly 10 digits.">
<br>

    

    <button type="submit" class="btn btn-primary">Add Vendor</button>
   <a class="btn btn-secondary" href="view_retailers">Back</a>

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


</body>

</html>