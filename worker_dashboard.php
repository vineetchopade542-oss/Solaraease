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


// Include the database connection
require_once 'config.php'; // Ensure this includes your database connection

// Initialize variables for search
$search_query = '';

// Get the logged-in user's username
$username = $_SESSION['username']; // Assuming username is stored in session

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the search input
    $search_query = trim($_POST["search_query"]);
}

// Prepare the SQL query to show orders where the user is assigned by username
$sql = "SELECT c.id, c.name, c.phone, c.city, c.consumer_no, c.installation_status, c.google_location
        FROM customers c
        WHERE (c.fabricator = ? OR c.electrician = ?) 
        AND c.installation_status IN ('Pending','Dispatched', 'Installation in Progress') 
        AND EXISTS (SELECT 1 FROM orders o WHERE o.customer_id = c.id)";


// Add search condition if the search query is provided
if (!empty($search_query)) {
    $sql .= " AND (c.name LIKE ? OR c.phone LIKE ? OR c.consumer_no LIKE ?)";
}

// Prepare and execute the SQL query for the customer data
if ($stmt = mysqli_prepare($link, $sql)) {
    // Bind parameters
    if (!empty($search_query)) {
        $search_query = "%$search_query%";
        mysqli_stmt_bind_param($stmt, 'ssss', $username, $search_query, $search_query, $search_query);
    } else {
        $stmt = $link->prepare($sql);
        $stmt->bind_param("ss", $username, $username); // Bind the username for both fabricator and electrician checks
        $stmt->execute();

    }

    // Execute the statement
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    die("ERROR: Could not execute $sql. " . mysqli_error($link));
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
    <title>SolarEase | Solar CRM</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F9FAFB;
            color: #333;
            padding: 10px;
            padding-top:110px;
            
        }

        .wrapper {
            width: 100%;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 25px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        h4 {
            font-weight: 500;
            color: #007bff;
        }

        .card {
            margin-bottom: 20px;
            border-radius: 10px;
            border-radius: 25px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            
            background-color: #007bff;
            color: white;
            font-weight: bold;
            font-size: 1.1rem;
           
            border-radius: 25px;
            
        }

        .card-body {
            padding: 20px;
            border-radius: 25px;
        }

        .btn{
            border-radius: 12px;
            width:100%;
        }

        .btn-view-more {
            color: white;
            
            background-color: #007bff;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 25px;
        }

        .btn-view-more:hover {
            color: white;
        }

        .search-form {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            margin-bottom: 20px;
        }

        .search-form input {
            width: 300px;
            margin-right: 10px;
        }

        .btn-info {
            background-color: #007bff;
            color: white;
        }

        .logout-btn {
            background-color: #dc3545; 
            color: white;
            border: none;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 16px;
            border-radius: 25px;
            transition: background-color 0.3s ease;
        }

        .logout-btn:hover {
            background-color: #c82333;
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
            color: white;
            
        }

        .navbar-nav .nav-link {
            color: white;
            font-size: 1rem;
            font-weight: 400;
            margin-left: 10px;
            transition: background-color 0.3s ease;
            padding: 8px 20px;
            border-radius: 20px; /* Rounded nav links */
        }

        .nav-link:hover {
            background-color: rgba(255,255,255,0.2);
            color: white !important;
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
        .flex-container {
    display: flex;
    justify-content: space-between; /* Adjusts space between items */
    
}

.item {
    margin: 10px; /* Optional: Adds spacing around items */
    padding: 20px; /* Optional: Adds padding inside items */
    background-color: lightblue; /* Optional: Background color for visibility */
}

    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg" >
    <div class="container d-flex justify-content-between align-items-center">
        <!-- Navbar Brand (Logo and Company Name) -->
        <a href="">
            <div class="navbar-brand">
                <!-- Logo for Mobile -->
                <img src="media/logo.png" alt="Company Logo" class="d-lg" style="width: 40px; height: auto;">
                
            </div>
        </a>
        
        <!-- Navbar Links for Larger Screens -->
        <ul class="navbar-nav ml-auto d-none d-lg-flex">
            
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link" href="register.php">Manage Users</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">Manage Account</a>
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
                <a class="nav-link" href="view_customers.php">Customers</a>
            </li>
            <li class="nav-item">
             <a class="nav-link" href="register.php">Manage Users</a>
            </li>
            
            <?php endif; ?>
        <li class="nav-item">
         <a class="nav-link" href="logout.php">Logout</a>
     </li>
    </div>

    <div class="wrapper" >
        <div class="flex-container">
        <div>
        <h5>Welcome, <?php echo $_SESSION['username']; ?>👋</h5>
        </div>
        <div>
        
        </div>
        </div>
        <br><br>

        <h5>View Orders</h5>
        

        

        <!-- Display Data in Cards -->
        <div class="row">
            <?php
            // Fetch and display each row as a card
            if (mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<div class="col-md-4" style="margin-top:10px;">';
                    
                    
                    echo '<div class="wrapper">';
                    echo '<p><strong>Name:</strong> ' . htmlspecialchars($row['name']) . '</p>';
                    echo '<p><strong>📞</strong> <a href="tel:' . htmlspecialchars($row['phone']) . '">' . htmlspecialchars($row['phone']) . '</a></p>';
                    echo '<p><strong>City:</strong> ' . htmlspecialchars($row['city']) . '</p>';
                    // Extract latitude and longitude from the URL
                    $google_location = $row['google_location'];
                    $lat_lon = '';

                    if (preg_match('/q=([-0-9.]+,[-0-9.]+)/', $google_location, $matches)) {
                        $lat_lon = $matches[1]; // Extracted latitude and longitude
                    }

                    // Display the cleaned-up link
                    if ($lat_lon) {
                        echo '<p><strong>Location:</strong> <a href="https://www.google.com/maps?q=' . $lat_lon . '" target="_blank" rel="noopener noreferrer">' . htmlspecialchars($lat_lon) . '</a></p>';
                    } else {
                        echo '<p><strong>Location:</strong> Invalid location</p>';
                    }
                    echo '<p><strong>Status:</strong> ' . htmlspecialchars($row['installation_status']) . '</p>';
                    echo '<a href="order_detail_worker.php?id=' . urlencode($row['id']) . '" class="btn btn-primary" >View More</a>';
                    echo '</div>'; // Close card-body
                    
                    echo '</div>'; // Close column
                }
            } else {
                echo "<p>No data found</p>";
            }
            ?>
            
        </div>
        
    </div>

    <?php
    // Close the database connection
    mysqli_close($link);
    ?>
<script>
    const hamburger = document.querySelector('.hamburger');
    const mobileMenu = document.getElementById('mobile-menu');

    hamburger.addEventListener('click', () => {
        mobileMenu.style.display = mobileMenu.style.display === 'block' ? 'none' : 'block';
    });
</script>

</body>
</html>
