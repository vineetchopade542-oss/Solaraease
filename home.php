<?php
session_start(); // Start the session
include 'config.php';

// Define allowed roles for this page (e.g., 'admin' and 'manager')
$allowed_roles = ['admin', 'manager']; // Adjust roles as needed

// Check if the user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login"); // Redirect to login page if not logged in
    exit();
}

// Check if the user's role is set in session and if it matches one of the allowed roles
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: login"); // Redirect to login page
    exit();
}

// Check if the company_id is set in the session
if (!isset($_SESSION['company_id'])) {
    // Fetch company_id from the users table based on the logged-in user's username
    $username = $_SESSION['username']; // Assuming the username is stored in session
    $query = "SELECT company_id FROM users WHERE username = ?";
    $stmt = $link->prepare($query);
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['company_id'] = $result->fetch_assoc()['company_id'];
    } else {
        // If no company_id is found, redirect to login or an error page
        header("Location: login");
        exit();
    }
}

$company_id = $_SESSION['company_id'];

// Fetch company name and logo from the signup_users table using company_id
$query = "SELECT company_name, logo FROM signup_users WHERE id = ?";
$stmt = $link->prepare($query);
$stmt->bind_param('i', $company_id);
$stmt->execute();
$result = $stmt->get_result();

$company_name = "";
$company_logo = "";

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $company_name = $row['company_name'];
    $company_logo = $row['logo']; // Assuming 'logo' is the column storing the logo file path or URL
}

$lead_count = $link->query("
    SELECT COUNT(*) AS count 
    FROM customers 
    WHERE company_id = '$company_id' 
      AND application_status IN ('Enquiry', 'Site Visit Done', 'Quotation Raised')
")->fetch_assoc()['count'];

$lead_enquiry = $link->query("
    SELECT COUNT(*) AS count 
    FROM customers 
    WHERE company_id = '$company_id' 
      AND application_status IN ('Enquiry')
")->fetch_assoc()['count'];

$lead_sv = $link->query("
    SELECT COUNT(*) AS count 
    FROM customers 
    WHERE company_id = '$company_id' 
      AND application_status IN ('Site Visit Done')
")->fetch_assoc()['count'];

$lead_quote = $link->query("
    SELECT COUNT(*) AS count 
    FROM customers 
    WHERE company_id = '$company_id' 
      AND application_status IN ('Quotation Raised')
")->fetch_assoc()['count'];

$ongoing_count = $link->query("
    SELECT COUNT(*) AS count 
    FROM customers 
    WHERE company_id = '$company_id' 
      AND application_status IN ('Application in Process', 'Application Approved', 'Advance Paid')
")->fetch_assoc()['count'];

$complete_count = $link->query("
    SELECT COUNT(*) AS count 
    FROM customers 
    WHERE company_id = '$company_id' 
      AND application_status IN ('Send to Billing')
")->fetch_assoc()['count'];

$incomplete_count = $link->query("
    SELECT COUNT(*) AS count 
    FROM customers 
    WHERE company_id = '$company_id' 
      AND application_status IN ('Pending')
")->fetch_assoc()['count'];

$order_count = $link->query("
    SELECT COUNT(DISTINCT c.id) AS count
    FROM customers c
    JOIN orders o ON c.id = o.customer_id
    WHERE c.company_id = '$company_id'
")->fetch_assoc()['count'];

// Calculate the sale ratio and convert it into a percentage
$total_count = $lead_count + $ongoing_count + $complete_count + $incomplete_count ; // Calculate the total count
$total_ongoing = $ongoing_count + $complete_count;

if ($total_count > 0) {
    $sale_ratio = ($total_ongoing / $total_count) * 100; // Calculate ratio and convert to percentage
} else {
    $sale_ratio = 0; // Avoid division by zero
}

// Format the sale ratio to 2 decimal places
$sale_ratio = number_format($sale_ratio, 2);

// Fetch counts for each product type for the specific company_id
$solar_stock = $link->query("SELECT COUNT(*) AS count FROM inventory WHERE product_type = 'Solar Panels' AND company_id = '$company_id'")->fetch_assoc()['count'];
$inverter_stock = $link->query("SELECT COUNT(*) AS count FROM inventory WHERE product_type = 'Inverters' AND company_id = '$company_id'")->fetch_assoc()['count'];
$net_meter_stock = $link->query("SELECT COUNT(*) AS count FROM inventory WHERE product_type = 'Net Meter' AND company_id = '$company_id'")->fetch_assoc()['count'];
$gen_meter_stock = $link->query("SELECT COUNT(*) AS count FROM inventory WHERE product_type = 'Generation Meter' AND company_id = '$company_id'")->fetch_assoc()['count'];

// Fetch recent orders for the activity section for the specific company_id
$recent_orders = $link->query("
    SELECT order_id, customer_name, order_date, installation_status, application_status
    FROM (
        SELECT 
            orders.id AS order_id, 
            customers.name AS customer_name, 
            orders.order_date, 
            customers.installation_status,
            customers.application_status,
            ROW_NUMBER() OVER (PARTITION BY customers.id ORDER BY orders.order_date DESC) AS row_num
        FROM orders
        JOIN customers ON orders.customer_id = customers.id
        WHERE customers.company_id = '$company_id'
    ) AS recent_orders
    WHERE row_num = 1
    ORDER BY order_date DESC
    LIMIT 5
");

// Sales Today
$sales_today = $link->query("
    SELECT COUNT(*) AS count
    FROM products p
    JOIN orders o ON p.serial_number = o.product_serial
    WHERE p.company_id = '$company_id'
      AND DATE(o.order_date) = CURDATE()
")->fetch_assoc()['count'];

// Sales This Week
$sales_week = $link->query("
    SELECT COUNT(*) AS count
    FROM products p
    JOIN orders o ON p.serial_number = o.product_serial
    WHERE p.company_id = '$company_id'
      AND YEARWEEK(o.order_date, 1) = YEARWEEK(CURDATE(), 1)
")->fetch_assoc()['count'];

// Sales This Month
$sales_month = $link->query("
    SELECT COUNT(*) AS count
    FROM products p
    JOIN orders o ON p.serial_number = o.product_serial
    WHERE p.company_id = '$company_id'
      AND MONTH(o.order_date) = MONTH(CURDATE())
      AND YEAR(o.order_date) = YEAR(CURDATE())
")->fetch_assoc()['count'];

// Sales Last Month
$sales_prev_month = $link->query("
    SELECT COUNT(*) AS count
    FROM products p
    JOIN orders o ON p.serial_number = o.product_serial
    WHERE p.company_id = '$company_id'
      AND MONTH(o.order_date) = MONTH(CURDATE() - INTERVAL 1 MONTH)
      AND YEAR(o.order_date) = YEAR(CURDATE() - INTERVAL 1 MONTH)
")->fetch_assoc()['count'];

// Sales Year-to-Date (YTD)
$sales_ytd = $link->query("
    SELECT COUNT(*) AS count
    FROM products p
    JOIN orders o ON p.serial_number = o.product_serial
    WHERE p.company_id = '$company_id'
      AND YEAR(o.order_date) = YEAR(CURDATE())
")->fetch_assoc()['count'];

// Sales Last Year
$sales_last_year = $link->query("
    SELECT COUNT(*) AS count
    FROM products p
    JOIN orders o ON p.serial_number = o.product_serial
    WHERE p.company_id = '$company_id'
      AND YEAR(o.order_date) = YEAR(CURDATE() - INTERVAL 1 YEAR)
")->fetch_assoc()['count'];

// Total Sales to Date
$total_sales = $link->query("
    SELECT COUNT(*) AS count
    FROM products p
    JOIN orders o ON p.serial_number = o.product_serial
    WHERE p.company_id = '$company_id'
")->fetch_assoc()['count'];

function calculateGrowth($current, $previous) {
    // Ensure the values are valid numbers
    if (!is_numeric($current) || !is_numeric($previous)) {
        return 0; // Return 0 if values are invalid
    }

    // Handle cases where both current and previous sales are zero
    if ($current == 0 && $previous == 0) {
        return 0; // No growth when both are zero
    }

    // Handle cases where current sales are zero
    if ($current == 0) {
        return 0; // Display 0% instead of negative growth
    }

    // Handle cases where previous sales are zero
    if ($previous == 0) {
        return 0; // No meaningful growth comparison
    }

    // Calculate percentage growth and ensure no negative values
    $growth = (($current - $previous) / $previous) * 100;
    return $growth > 0 ? $growth : 0; // Return 0% if growth is negative
}


// Monthly Sales Data for Selected Year
$selected_year = isset($_GET['selected_year']) ? $_GET['selected_year'] : date('Y');
$monthly_sales = [];

for ($month = 1; $month <= 12; $month++) {
    $month_sales_query = $link->query("
        SELECT COUNT(*) AS count
        FROM products p
        JOIN orders o ON p.serial_number = o.product_serial
        WHERE p.company_id = '$company_id'
          AND YEAR(o.order_date) = '$selected_year'
          AND MONTH(o.order_date) = '$month'
    ");
    $sales_data = $month_sales_query->fetch_assoc();
    $monthly_sales[] = $sales_data['count'] ?? 0;
}

// Calculate Growth Rates
$month_on_month_growth = [];
$last_month_sales = 0;

// Calculate Growth Rates
$month_on_month_growth = [];
$last_month_sales = 0;

foreach ($monthly_sales as $index => $sales) {
    if ($index > 0) { // Skip the first month
        if ($sales == 0 && $last_month_sales == 0) {
            // Both current and previous month have no sales
            $month_on_month_growth[] = 0;
        } elseif ($sales == 0) {
            // Current month has no sales, regardless of previous month
            $month_on_month_growth[] = 0;
        } elseif ($last_month_sales == 0 && $sales > 0) {
            // Previous month had no sales, current month has sales
            $month_on_month_growth[] = 100; // Assume 100% growth
        } else {
            // Normal growth calculation
            $month_on_month_growth[] = calculateGrowth($sales, $last_month_sales);
        }
    }
    $last_month_sales = $sales; // Update for next iteration
}

$year_on_year_growth = calculateGrowth(array_sum($monthly_sales), $sales_last_year);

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

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F9FAFB;
            color: #333;            
        }

        .wrapper {
            width: 95%;
            margin: 10px auto;
            padding: 20px;
            
            border-radius: 40px;
            
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 20px;
            font-size: 16px;
            font-weight: bold;
            text-decoration: none;
            transition: all 0.3s ease-in-out;
        }

        /* Black Button */
        .black-btn {
            background-color: #000;
            color: #fff;
            border: none;
        }

        .black-btn:hover {
            background-color: #333; /* Slightly lighter black */
            color: #fff;
        }

        

        /* Optional: Responsive alignment */
        .buttons {
            justify-content: center;
            margin: 20px 0;
        }

        .no-data {
            color: red;
            margin-top: 20px;
        }

        p {
            font-family: 'Poppins', sans-serif;
            position: absolute;
            bottom: 10px;
            font-size: auto;
            color: #333;
            text-align: center;
            width: 100%;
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

        /* Dashboard Card Styling */
        .card {
            border: none;
            border-radius: 25px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }

        .card h2 {
            font-size: 1.5rem;
            margin-bottom: 20px;
        }

        

        .btn {
            border-radius: 25px;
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

        .container{
            width: 90%;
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

<!-- Main Content -->
<div class="wrapper">
<br>



<br>

<div class="wrapper">
    <!-- First Row (Dashboard Summary Section) -->
    <div class="row mt-5 justify-content-center">
        <!-- Total Customers Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-lg" style="background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); border-radius: 20px; height: 270px;">
                <div class="card-body d-flex flex-column justify-content-between" style="height: 100%;">
                    <h5 class="card-title text-warning fw-bold text-center"> Leads</h5>
                    
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="view_customers?source=enquiry" >Project Enquiries</a>
                            <span><?= $lead_enquiry; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="view_customers?source=sitevisit" >Site Visits</a>
                            <span><?= $lead_sv; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="view_customers?source=quotation" >Project Quotations</a>
                            <span><?= $lead_quote; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <a >Conversion Ratio </a>
                            <span><?= $sale_ratio; ?> % </span>
                        </li>
                        
                    </ul>
                    
                </div>
            </div>
        </div>

        <!-- Remaining Stock Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-lg" style="background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); border-radius: 20px; height: 270px;">
                <div class="card-body">
                    <h5 class="card-title text-success fw-bold text-center">Inventory</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="https://solarease.in/view.php?category=Solar+Panels">Solar Panels</a>
                            <span><?= $solar_stock; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="https://solarease.in/view.php?category=Inverters">Inverters</a>
                            <span><?= $inverter_stock; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="https://solarease.in/view.php?category=Net+Meter">Net Meters</a>
                            <span><?= $net_meter_stock; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="https://solarease.in/view.php?category=Generation+Meter">Generation Meters</a>
                            <span><?= $gen_meter_stock; ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Total Orders Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-lg" style="background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); border-radius: 20px; height: 270px;">
                <div class="card-body d-flex flex-column justify-content-between" style="height: 100%;">
                    <h5 class="card-title text-primary fw-bold text-center">Customers</h5>
                    
                    <ul class="list-group list-group-flush" style="vertical-align:center;">
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="view_customers?source=customers">Total Projects</a>
                            <span><?= $ongoing_count + $complete_count; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="view_customers?source=ongoing" >Ongoing Projects</a>
                            <span><?= $ongoing_count ; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="view_customers?source=completed" >Completed Projects</a>
                            <span><?= $complete_count; ?></span>
                        </li>
                        <br>
                        <br>
                        
                    </ul>
                    
                </div>
            </div>
        </div>
    </div>

    <!-- Second Row (Sales and Growth Analytics Section) -->
    <div class="row mt-5 justify-content-center ml-auto d-none d-lg-flex ">
        <!-- Sales Analytics Card -->
        <div class="col-lg-6 col-md-12 mb-4">
            <div class="card border-0 shadow-lg" style="background: #ffffff; border-radius: 25px; padding: 20px; min-height: 400px;">
                <div class="card-body">
                    <h5 class="card-title text-primary fw-bold text-center" style="font-size: 1.4rem;">Sales Analytics</h5>
                    <div class="chart-container" style="position: relative; height: 300px;">
                        <canvas id="salesBarChart"></canvas>
                    </div>
                    <div class="d-flex justify-content-between mt-3">
                        <div>
                            <h6 class="text-muted">Today's Sales:</h6>
                            <h5 class="text-dark"><?= $sales_today ?></h5>
                        </div>
                        <div>
                            <h6 class="text-muted">This Month:</h6>
                            <h5 class="text-dark"><?= $sales_month ?></h5>
                        </div>
                        <div>
                            <h6 class="text-muted">This Year:</h6>
                            <h5 class="text-dark"><?= $sales_ytd ?></h5>
                        </div>
                        <div>
                            <h6 class="text-muted">Total Sales-To-Date:</h6>
                            <h5 class="text-dark"><?= $total_sales ?></h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <!-- Growth Rates Card -->
        <div class="col-lg-6 col-md-12 mb-4">
            <div class="card border-0 shadow-lg" style="background: #ffffff; border-radius: 25px; padding: 20px; min-height: 400px;">
                <div class="card-body">
                    <h5 class="card-title text-success fw-bold text-center" style="font-size: 1.4rem;">Growth Rates</h5>
                    
                    <!-- Updated Year Picker -->
                    <form method="GET" action="" class="d-flex flex-column align-items-center mb-4">
                        <label for="yearSelector" class="fw-bold text-muted mb-2" style="font-size: 1rem;">Select Year</label>
                        <select id="yearSelector" name="selected_year" class="form-select" 
                            onchange="this.form.submit()" 
                            style="width: 150px; padding: 10px 15px; background: #f9f9f9; cursor: pointer;">
                            <?php
                            // Define the range of years (e.g., from 2020 to current year)
                            $start_year = 2020;
                            $current_year = date("Y"); // Get the current year

                            // Generate the years dynamically
                            for ($year = $start_year; $year <= $current_year; $year++) {
                                // Check if the year is selected based on GET parameter
                                $selected = (isset($_GET['selected_year']) && $_GET['selected_year'] == $year) ? 'selected' : '';
                                echo "<option value=\"$year\" $selected>$year</option>";
                            }
                            ?>
                        </select>
                    </form>

                    <!-- Line Chart Container -->
                    <div class="chart-container" style="position: relative; height: 300px;">
                        <canvas id="growthLineChart"></canvas>
                    </div>
                    
                    <div class="d-flex justify-content-between mt-3">
                        <div>
                            <h6 class="text-muted">Month-on-Month Growth:</h6>
                            <h5 class="text-dark"><?= round(end($month_on_month_growth), 2) ?>%</h5>
                        </div>
                        <div>
                            <h6 class="text-muted">Year-on-Year Growth:</h6>
                            <h5 class="text-dark"><?= round($year_on_year_growth, 2) ?>%</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>



    </div>

</div>


<!-- Bootstrap JS for dropdown and hamburger menu functionality -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

<script>
    const hamburger = document.querySelector('.hamburger');
    const mobileMenu = document.getElementById('mobile-menu');

    hamburger.addEventListener('click', () => {
        mobileMenu.style.display = mobileMenu.style.display === 'block' ? 'none' : 'block';
    });

    // Sales Analytics Chart (Bar Chart)
    const salesBarChart = new Chart(document.getElementById('salesBarChart'), {
        type: 'bar',
        data: {
            labels: ['Today', 'This Week', 'This Month', 'Previous Month'],
            datasets: [{
                label: 'Sales',
                data: [<?= $sales_today ?>, <?= $sales_week ?>, <?= $sales_month ?>, <?= $sales_prev_month ?>],
                backgroundColor: ['#007bff', '#28a745', '#ffc107', '#6c757d'],
                borderRadius: 8,
                barThickness: 35
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `Sales: ${context.raw}`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: 14
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        font: {
                            size: 14
                        }
                    }
                }
            }
        }
    });

    const growthLineChart = new Chart(document.getElementById('growthLineChart'), {
        type: 'line', // Change to line chart
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], // Months of the year
            datasets: [{
                label: 'Month-on-Month Growth (%)',
                data: [<?= implode(", ", $month_on_month_growth) ?>], // Month-on-month growth data
                borderColor: '#28a745', // Line color
                backgroundColor: 'rgba(40, 167, 69, 0.2)', // Line fill color (light green)
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.raw.toFixed(2) + '%'; // Show growth rate percentage in tooltip
                        }
                    }
                }
            },
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Months'
                    }
                },
                y: {
                    title: {
                        display: true,
                        text: 'Growth Rate (%)'
                    },
                    ticks: {
                        beginAtZero: true,
                        callback: function(value) { return value + '%'; } // Format Y-axis labels as percentage
                    }
                }
            }
        }
    });

</script>
</body>
</html>
