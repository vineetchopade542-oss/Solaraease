<?php
session_start(); // Start the session
include 'config.php';

// Check if a retailer ID is provided in the URL
if (isset($_GET['id'])) {
    $retailer_id = $_GET['id'];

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


    // Fetch retailer details
    $query = "SELECT * FROM retailers WHERE retailer_id = ?";
    $stmt = $link->prepare($query);
    $stmt->bind_param("i", $retailer_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $retailer = $result->fetch_assoc();
    } else {
        die("Error: Retailer not found.");
    }
    $stmt->close();
} else {
    die("Error: No retailer ID provided.");
}

// Handle form submission for editing retailer details
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update'])) {
    $company_name = $_POST['company_name'];
    $address = $_POST['address'];
    $phone = $_POST['phone'];
    $contact_person_name = $_POST['contact_person_name'];
    $city = $_POST['city'];

    $update_query = "UPDATE retailers SET company_name = ?, address = ?, phone = ?, contact_person_name = ?, city = ? WHERE retailer_id = ?";
    $stmt = $link->prepare($update_query);
    $stmt->bind_param("sssssi", $company_name, $address, $phone, $contact_person_name, $city, $retailer_id);

    if ($stmt->execute()) {
        echo "<div class='success'>Retailer details updated successfully.</div>";
    } else {
        echo "<div class='error'>Error updating retailer: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

// Handle deletion of retailer
if (isset($_POST['delete'])) {
    $delete_query = "DELETE FROM retailers WHERE retailer_id = ?";
    $stmt = $link->prepare($delete_query);
    $stmt->bind_param("i", $retailer_id);

    if ($stmt->execute()) {
        echo "<div class='success'>Retailer deleted successfully.</div>";
        header("Location: view_retailers.php"); // Redirect to the retailers list page
        exit();
    } else {
        echo "<div class='error'>Error deleting retailer: " . $stmt->error . "</div>";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Vendor</title>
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
    <h2>Edit Retailer</h2>
    <form method="POST" action="">
        <label for="company_name">Company Name:</label>
        <input type="text" class="form-control" id="company_name" name="company_name" value="<?php echo htmlspecialchars($retailer['company_name']); ?>" required><br>

        <label for="city">City:</label>
        <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($retailer['city']); ?>" required><br>

        <label for="address">Address:</label>
        <textarea class="form-control" id="address" name="address" required><?php echo htmlspecialchars($retailer['address']); ?></textarea><br>

        <label for="contact_person_name">Contact Person Name:</label>
        <input type="text" class="form-control" id="contact_person_name" name="contact_person_name" value="<?php echo htmlspecialchars($retailer['contact_person_name']); ?>"><br>

        <label for="phone">Phone:</label>
        <input type="text" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($retailer['phone']); ?>" required><br>

        <button type="submit" name="update" class="btn btn-primary">Update </button>
        <button type="submit" name="delete" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this retailer?');">Delete </button>
        <a href="view_retailers.php" class="btn btn-secondary">Back</a>
    </form>
</div>

</body>
</html>
