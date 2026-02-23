<?php
session_start(); // Start the session

// Define allowed roles for this page (e.g., 'admin' and 'manager')
$allowed_roles = ['administrator']; // Adjust roles as needed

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

// Initialize variable
$signup_users = [];

// Base SQL query to select all records from signup_users
$sql = "SELECT * FROM signup_users";

// Execute the query
$result = $link->query($sql);

// Check if the query was successful and fetch all records
if ($result->num_rows > 0) {
    // Fetch the records into the $signup_users array
    while ($row = $result->fetch_assoc()) {
        $signup_users[] = $row;
    }
} else {
    echo "No records found in signup_users.";
}



// Close the connection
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
    <title>SolarEase </title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
   
    <style>
         body {
            font-family: 'Poppins', sans-serif;
            background-color: #F9FAFB;
            color: #333;
            margin-top: 110px;
            
        }

        .wrapper {
            width: 95%;
            margin: 40px auto;
            padding: 30px;
           
            
        }
        h2 {
            font-weight: 500;
            
        }
        .no-data {
            color: red;
            margin-top: 20px;
            font-weight: 500;
        }
        .form-group input {
            flex: 1;
            padding: 10px;
            border-radius: 6px;
            border: 1px solid #ccc;
            font-size: 14px;
        }
        .btn-info {
            background-color: #007bff;
            border: none;
        }
        
        .checkbox-group label {
            margin-right: 20px;
        }
        footer {
            color: Black;
            position: fixed;
            width: 100%;
            bottom: 0;
            text-align: center;
            font-size: 0.9rem;
        }
        footer a {
            color: white;
            text-decoration: underline;
        }
        footer a:hover {
            color: #00c6ff;
        }
        .btn {
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 500;
            padding: 8px 12px;
            transition: background-color 0.3s ease, transform 0.2s ease;
            margin: 0 5px;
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
        
       .card-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); /* Responsive grid */
    gap: 15px; /* Even spacing between cards */
    padding: 0; /* Remove padding from the container */
    margin: 0; /* Remove unintended margins */
}

.card-link {
    text-decoration: none;
    color: inherit;
    margin: 0; /* Ensure no margin on individual card links */
    padding: 0; /* Ensure no padding on individual card links */
    display: block; /* Make the link occupy full card size */
}

.card {
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 15px;
    margin:0;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    height: 250px; /* Fixed height for all cards */
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.card:hover {
    transform: scale(1.02);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
}

.card-body {
    text-align: left;
    flex-grow: 1;
}

.card-title {
    font-size: 18px;
    font-weight: bold;
    margin-bottom: 10px;
}

.card-text {
    margin-bottom: 8px;
    font-size: 14px;
}

@media (max-width: 768px) {
    .card-container {
        justify-content: center; /* Center the cards on smaller screens */
    }
}

@media (min-width: 768px) and (max-width: 1200px) {
    .card-link {
        max-width: calc(50% - 15px); /* Two cards per row on medium screens */
    }
}
/* Base table styling */
.table {
    width: 100%;
    border-collapse: collapse;
    margin: 20px 0;
    font-size: 14px;
    text-align: center;
}

/* Responsive font sizes */
.table th, .table td {
    padding: 10px;
    font-size: calc(10px + 0.5vw);
}

/* Borders */
.table th, .table td {
    border: 1px solid #ddd;
}

.table th {
    background-color: #f4f4f4;
    font-weight: bold;
}

/* Links styling */
.table-link {
    text-decoration: none;
    color: #007bff;
}

.table-link:hover {
    text-decoration: underline;
}

/* Responsive wrapper for horizontal scrolling on smaller screens */
.table-responsive {
    overflow-x: auto;
}

/* Styling for no data message */
.no-data {
    text-align: center;
    font-size: calc(14px + 0.5vw);
    color: #666;
    margin: 20px 0;
}

/* Media queries for further adjustments */
@media screen and (max-width: 600px) {
    .table th, .table td {
        font-size: calc(10px + 1vw);
        padding: 5px;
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
                <img src="media/logo.png" alt="Company Logo" class="d-lg" style="width: 40px; height: auto; ">
                <!-- Company Name for Larger Screens -->
                <span class="d-none d-lg-inline" style="padding-left:20px;">SolarEase </span>
            </div>
        </a>
        <ul class="navbar-nav ml-auto">
          
            <li class="nav-item">
                <a class="nav-link" href="logout">Logout</a>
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
        
        
        <a class="nav-link" href="logout.php">Logout</a>
    </div>

    <div class="wrapper">
    

    <h2>Users</h2>

    

    



  <div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>Company Name</th>
                <th>City</th>
                <th>Owner Name</th>
                <th>Phone Number</th>
                <th>Created At</th>
                <th>Remark</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $row_number = 1; // Initialize row counter
            foreach ($signup_users as $user): 
                // Get the current date
                $current_date = date('Y-m-d');
                // Check if end_date is available and compare with current date
                if (empty($user['end_date'])) {
                    $end_date_display = 'Inactive';
                    $end_date_class = 'text-danger'; // Red color for inactive
                } elseif ($user['end_date'] < $current_date) {
                    $end_date_display = $user['end_date'];
                    $end_date_class = 'text-danger'; // Red color for past end date
                } else {
                    $end_date_display = $user['end_date'];
                    $end_date_class = 'text-success'; // Green color for future end date
                }
            ?>
                <tr>
                    <td><?php echo $row_number++; ?></td>
                    <td><?php echo htmlspecialchars($user['company_name']); ?></td>
                    <td><?php echo htmlspecialchars($user['company_city']); ?></td>
                    <td><?php echo htmlspecialchars($user['owner_name']); ?></td>
                    <td><?php echo htmlspecialchars($user['phone_number']); ?></td>
                    <td><?php echo htmlspecialchars($user['created_at']); ?></td>
                    <td class="<?php echo $end_date_class; ?>"><?php echo $end_date_display; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>



</div>

<!-- Bootstrap and jQuery scripts -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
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
    const hamburger = document.querySelector('.hamburger');
    const mobileMenu = document.getElementById('mobile-menu');

    hamburger.addEventListener('click', () => {
        mobileMenu.style.display = mobileMenu.style.display === 'block' ? 'none' : 'block';
    });
</script>

</body>
</html>
