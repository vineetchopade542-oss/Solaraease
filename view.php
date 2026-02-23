<?php
session_start(); // Start the session

// Define allowed roles for this page (e.g., 'admin' and 'manager')
$allowed_roles = ['admin', 'manager']; // Adjust roles as needed

// Check if the user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login"); // Redirect to login page if not logged in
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


// Initialize variables
$category = isset($_GET['category']) ? $_GET['category'] : '';
$selected_company = isset($_GET['company_name']) ? $_GET['company_name'] : '';
$search_serial = isset($_GET['serial_number']) ? $_GET['serial_number'] : '';

// Fetch logged-in user's company_id from the users table
$logged_in_user = $_SESSION['username']; // Replace with the actual session variable for username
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

$sql_company_id = "SELECT company_id FROM users WHERE username = ?";
if ($stmt_company_id = mysqli_prepare($link, $sql_company_id)) {
    mysqli_stmt_bind_param($stmt_company_id, "s", $logged_in_user);
    mysqli_stmt_execute($stmt_company_id);
    $result_company_id = mysqli_stmt_get_result($stmt_company_id);
    $row_company_id = mysqli_fetch_assoc($result_company_id);
    $company_id = $row_company_id['company_id'];
    mysqli_stmt_close($stmt_company_id);
}

// Ensure company_id is valid
if (!$company_id) {
    echo "Error: Could not determine company ID for the logged-in user.";
    exit();
}

// Build the SQL query
$sql = "SELECT * FROM inventory WHERE product_type = ? AND company_id = ? ";
$params = [$category, $company_id];

// Modify the query to filter by company name if provided
if (!empty($selected_company)) {
    $sql .= " AND company_name = ?";
    $params[] = $selected_company;
}

// Modify the query to search by serial number if provided
if (!empty($search_serial)) {
    $sql .= " AND serial_number LIKE ?"; // Changed from = to LIKE for partial matching
    $params[] = '%' . $search_serial . '%'; // Add wildcards for partial matching
}

$sql .= " ORDER BY id DESC"; // Change 'id' to 'created_at' if available

// Prepare the statement
if ($stmt = mysqli_prepare($link, $sql)) {
    $types = str_repeat('s', count($params)); // Create the types string for bind_param
    mysqli_stmt_bind_param($stmt, $types, ...$params);

    // Execute the statement
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        $product_count = mysqli_num_rows($result); // Get the number of products for the category
    } else {
        echo "Error fetching products.";
        exit();
    }
}

// Fetch all distinct companies (manufacturers) and count their products for the dropdown
$companies = [];
$sql_companies = "SELECT company_name, COUNT(*) as product_count 
                  FROM inventory 
                  WHERE product_type = ? AND company_id = ? AND company_name IS NOT NULL AND company_name != '' 
                  GROUP BY company_name HAVING product_count > 0"; // Exclude manufacturers with zero products

if ($stmt_companies = mysqli_prepare($link, $sql_companies)) {
    mysqli_stmt_bind_param($stmt_companies, "si", $category, $company_id);

    // Execute the statement
    if (mysqli_stmt_execute($stmt_companies)) {
        $result_companies = mysqli_stmt_get_result($stmt_companies);
        while ($row = mysqli_fetch_assoc($result_companies)) {
            $companies[] = $row;
        }
    }
    mysqli_stmt_close($stmt_companies);
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
     <link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solarease</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://cdn.lordicon.com/lordicon.js"></script>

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
            font-weight: 500;
            
        }
         table {
        font-size: auto; /* Ensure text adjusts for smaller screens */
    }

    th, td {
        text-align: center; /* Center-align content for a cleaner look */
        vertical-align: middle;
    }
    .table-container {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch; /* For smooth scrolling on iOS */
}
    @media (max-width: 768px) {
        table {
            font-size: 0.9rem; /* Slightly smaller text on mobile */
        }
    }

        .btn {
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 500;
            padding: 10px 20px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        /* Outlined Button */
        .outline-btn {
            background-color: transparent;
            color: #000;
            border: 2px solid rgba(0, 0, 0, 0.1);
        }

        .outline-btn:hover {
            background-color: rgba(0, 0, 0, 0.05); /* Subtle hover effect */
        }

        .outline-btn .arrow {
            margin-left: 8px; /* Space between text and arrow */
            font-size: 12px; /* Slightly larger arrow */
        }
        .form-group {
            margin-bottom: 20px;
        }
        .filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: space-between;
        }
        .btn-group {
            display: flex;
            gap: 10px;
        }
        
        .no-data {
            font-style: italic;
            margin-top: 20px;
            color: #6c757d;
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

        <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="m-0">View Products - <?php echo ucfirst($category); ?></h2>
    <a href="add_products.php?category=<?php echo urlencode($category); ?>" class="btn btn-success btn-sm" style="width:180px;">Add <?php echo ucfirst($category); ?></a>
</div>

        

 <!-- Filter Form -->
<form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="get" id="filterForm">
    <input type="hidden" name="category" value="<?php echo $category; ?>">

    <!-- Filter Row for Manufacturer and Serial Number -->
    <div class="filter-row d-flex align-items-center gap-2">
        <!-- Company/Manufacturer Filter -->
        <div class="form-group mb-0 flex-grow-1">
            <label>Select Manufacturer</label>
            <select name="company_name" class="form-control" onchange="this.form.submit()">
                <option value="">All Manufacturers</option>
                <?php foreach ($companies as $company): ?>
                    <option value="<?php echo $company['company_name']; ?>" <?php echo ($company['company_name'] === $selected_company) ? 'selected' : ''; ?>>
                        <?php echo $company['company_name'] . " (" . $company['product_count'] . ")"; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Serial Number Search with Search Icon -->
        <div class="form-group mb-0 flex-grow-1">
            <label>Search by Serial Number</label>
            <div class="input-group">
                <input type="text" name="serial_number" class="form-control" value="<?php echo $search_serial; ?>" placeholder="Search Serial Number" id="searchInput">
                <div class="input-group-append">
                    <span class="input-group-text" id="searchIcon" style="cursor: pointer;">
                        <i class="fas fa-search"></i>
                    </span>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
    // Add event listener to search icon to submit the form when clicked
    document.getElementById("searchIcon").addEventListener("click", function() {
        document.getElementById("filterForm").submit();
    });

    // Optionally, you can add an event listener to submit when Enter key is pressed
    document.getElementById("searchInput").addEventListener("keypress", function(event) {
        if (event.key === "Enter") {
            document.getElementById("filterForm").submit();
        }
    });
</script>



      
        <div class="table-container">
    <form action="delete.php" method="post" id="deleteForm">
        <!-- Display Products -->
        <?php if ($product_count > 0): ?>
        <button type="submit" class="btn btn-danger mt-3" id="deleteButton" onclick="return confirmDelete()">Delete Selected (0)</button>

        <script>
        function confirmDelete() {
            return confirm("Are you sure you want to delete the selected items?");
        }

        document.addEventListener("DOMContentLoaded", function () {
            let selectAll = document.getElementById("selectAll");
            let checkboxes = document.querySelectorAll(".selectItem");
            let deleteButton = document.getElementById("deleteButton");

            function updateButtonText() {
                let selectedCount = document.querySelectorAll(".selectItem:checked").length;
                deleteButton.textContent = `Delete Selected (${selectedCount})`;
            }

            selectAll.addEventListener("change", function () {
                checkboxes.forEach(checkbox => checkbox.checked = selectAll.checked);
                updateButtonText();
            });

            checkboxes.forEach(checkbox => {
                checkbox.addEventListener("change", updateButtonText);
            });
        });
        </script>

        <table class="table table-bordered" style="margin-top:10px;">
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll"></th>
                    <th>Serial Number</th>
                    <th>Date of Manufacture</th>
                    <th>Manufacturer Name</th>
                    <th>Capacity (KW)</th>
                    <th>Inward Date</th>
                    <th>Vendor</th>
                    <th>Remark</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><input type="checkbox" name="selected_ids[]" value="<?php echo $row['id']; ?>" class="selectItem"></td>
                    <td><?php echo $row['serial_number']; ?></td>
                    <td><?php echo $row['date_of_manufacture']; ?></td>
                    <td><?php echo $row['company_name']; ?></td>
                    <td><?php echo $row['capacity']; ?></td>
                    <td><?php echo $row['inward_date']; ?></td>
                    <td><?php echo $row['vendor_code']; ?></td>
                    <td><?php echo $row['remark']; ?></td>
                    <td>
                        <a href="update.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm" style="width: 80px; height: 40px; padding: 0; text-align: center; line-height: 40px;  margin-top:5px;">Edit</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <?php else: ?>
        <p class="no-data">No products found for the selected category.</p>
        <?php endif; ?>
    </form>
</div>

</div>    
</body>
<script>
    const hamburger = document.querySelector('.hamburger');
    const mobileMenu = document.getElementById('mobile-menu');

    hamburger.addEventListener('click', () => {
        mobileMenu.style.display = mobileMenu.style.display === 'block' ? 'none' : 'block';
    });

    // JavaScript to handle "Select All" functionality
    document.getElementById('selectAll').addEventListener('click', function() {
        const checkboxes = document.querySelectorAll('.selectItem');
        checkboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
    });
</script>

</html>

<?php
// Close connection
mysqli_close($link);
?>
