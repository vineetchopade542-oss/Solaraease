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


?>

<?php

// Include config file
require_once "config.php";

// Initialize variables
$customers = [];
$search_query = '';
$selected_statuses = [];
$selected_application_statuses = [];
$selected_installation_statuses = [];

// Get the logged-in user's company_id
$logged_in_user = $_SESSION['username']; // Assuming the username is stored in the session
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

// Initialize selected statuses
$selected_application_statuses = [];

// Check for specific redirection link
if (isset($_GET['source']) && $_GET['source'] === 'enquiry') {
    // Set "Enquiry" as the default selected status
    $selected_application_statuses[] = 'Enquiry';
    
    
}
// Check for specific redirection link
if (isset($_GET['source']) && $_GET['source'] === 'sitevisit') {
    // Set "Enquiry" as the default selected status
    $selected_application_statuses[] = 'Site Visit Done';
    
    
}
// Check for specific redirection link
if (isset($_GET['source']) && $_GET['source'] === 'quotation') {
    // Set "Enquiry" as the default selected status
    $selected_application_statuses[] = 'Quotation Raised';
    
    
}
// Check for specific redirection link
if (isset($_GET['source']) && $_GET['source'] === 'ongoing') {
    // Set "Enquiry" as the default selected status
    $selected_application_statuses[] = 'Application in Process';
    $selected_application_statuses[] = 'Application Approved';
    
    
    
}
// Check for specific redirection link
if (isset($_GET['source']) && $_GET['source'] === 'customers') {
    // Set "Enquiry" as the default selected status
    $selected_application_statuses[] = 'Application in Process';
    $selected_application_statuses[] = 'Application Approved';
     $selected_application_statuses[] = 'Send to Billing';
    
    
    
}
// Check for specific redirection link
if (isset($_GET['source']) && $_GET['source'] === 'completed') {
    // Set "Enquiry" as the default selected status
    
    $selected_application_statuses[] = 'Send to Billing';
    
    
}

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the search input
    $search_query = trim($_POST["search_query"]);

    // Get the selected statuses from the form
    if (!empty($_POST['status_application'])) {
        $selected_application_statuses = $_POST['status_application'];
    }

    if (!empty($_POST['status_installation'])) {
        $selected_installation_statuses = $_POST['status_installation'];
    }
}

// Base SQL query
$sql = "SELECT * FROM customers WHERE company_id = ?";

// Parameters and types initialization
$params = [];
$types = 's'; // First parameter is company_id

// Add company_id to params
$params[] = &$company_id;

// Add WHERE clause for search query
if (!empty($search_query)) {
    $sql .= " AND (name LIKE ? OR consumer_no LIKE ? OR phone LIKE ?)";
    $search_query = "%$search_query%"; // Add wildcards for LIKE operator
    $types .= 'sss'; // Three parameters for LIKE
    $params[] = &$search_query;
    $params[] = &$search_query;
    $params[] = &$search_query;
}

// Add conditions for `application_status`
if (!empty($selected_application_statuses)) {
    $placeholders = implode(',', array_fill(0, count($selected_application_statuses), '?'));
    $sql .= " AND application_status IN ($placeholders)";
    $types .= str_repeat('s', count($selected_application_statuses));
    foreach ($selected_application_statuses as $status) {
        $params[] = $status; // No reference needed here
    }
}

// Add conditions for `installation_status`
if (!empty($selected_installation_statuses)) {
    $placeholders = implode(',', array_fill(0, count($selected_installation_statuses), '?'));
    $sql .= " AND installation_status IN ($placeholders)";
    $types .= str_repeat('s', count($selected_installation_statuses));
    foreach ($selected_installation_statuses as $status) {
        $params[] = $status; // No reference needed here
    }
}

// Finalize SQL query
$sql .= " ORDER BY id DESC";

// Prepare and execute the SQL query
if ($stmt = mysqli_prepare($link, $sql)) {
    // Bind parameters dynamically
    mysqli_stmt_bind_param($stmt, $types, ...$params);

    // Execute the statement
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // Fetch all customers
    $customers = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $customers[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Initialize status counts
$status_counts = [
    "Pending" => 0,
    "Application in Process" => 0,
    "Application Approved" => 0,
    "Send to Billing" => 0,
    "Installation in Progress" => 0,
    "Installation Complete" => 0,
    "Enquiry" => 0,
    "Dispatched" => 0
];

// Count customers by application_status
$count_query = "SELECT application_status, COUNT(*) AS count FROM customers WHERE application_status IN ( 'Application in Process', 'Application Approved', 'Send to Billing', 'Installation in Progress', 'Installation Complete', 'Enquiry', 'Dispatched','Site Visit Done','Quotation Raised','pending') AND company_id = ? GROUP BY application_status";

if ($count_stmt = mysqli_prepare($link, $count_query)) {
    mysqli_stmt_bind_param($count_stmt, 's', $company_id); // Bind company_id
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);

    while ($row = mysqli_fetch_assoc($count_result)) {
        $app_status_counts[$row['application_status']] = $row['count'];
    }
    mysqli_stmt_close($count_stmt);
}

// Count customers by installation_status (if needed)
$installation_statuses = [ "Pending", "Installation in Progress", "Installation Complete", "Dispatched"]; // You can adjust as needed
foreach ($installation_statuses as $status) {
    $count_query = "SELECT COUNT(*) AS count FROM customers WHERE installation_status = ? AND company_id = ?";
    if ($count_stmt = mysqli_prepare($link, $count_query)) {
        mysqli_stmt_bind_param($count_stmt, 'ss', $status, $company_id); // Bind both status and company_id
        mysqli_stmt_execute($count_stmt);
        $count_result = mysqli_stmt_get_result($count_stmt);
        $row = mysqli_fetch_assoc($count_result);
        // Add to status counts (to avoid overwriting)
        if (isset($status_counts[$status])) {
            $status_counts[$status] += $row['count'];
        } else {
            $status_counts[$status] = $row['count'];
        }
        mysqli_stmt_close($count_stmt);
    }
}

// Initialize selected statuses
$selected_statuses = [];

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Store selected statuses in session
    $_SESSION['selected_statuses'] = $_POST['status'] ?? [];
}

// Retrieve selected statuses from session
if (isset($_SESSION['selected_statuses'])) {
    $selected_statuses = $_SESSION['selected_statuses'];
}

// Fetch the end_date of the company from signup_users
$end_date = ""; // Default value
if ($company_id) {
    $sql = "SELECT end_date FROM signup_users WHERE id = ?";
    $stmt = $link->prepare($sql);
    $stmt->bind_param("i", $company_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $company = $result->fetch_assoc();
    $end_date = $company['end_date']; // Update the end_date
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
    font-size: 10px;
    text-align: center;
}

/* Responsive font sizes */
.table th, .table td {
    padding: 5px;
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
    

    <h2>Customers</h2>

    <div>
    <a href="add_customer" 
   class="btn btn-primary" 
   <?php 
      // Check if end_date is null or before the current date
      if (empty($end_date) || strtotime($end_date) < time()) {
          echo 'disabled style="pointer-events: none; opacity: 0.6;"';
      } 
   ?>>
   Add Customer
</a>

    <br>
    <br>
</div>


   <!-- Search Form -->
<form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" >
    
    
    <!-- Checkbox Group for Application Status Filter -->
    <div class="form-group checkbox-group" style="font-size:14px;" >
        <label for="status_application">Leads / Sales</label><br>
       <label>
    <input type="checkbox" name="status_application[]" value="Enquiry" 
        <?php if (in_array("Enquiry", $selected_application_statuses)) echo "checked"; ?>>
    Enquiry (<?php echo $app_status_counts['Enquiry'] ?? 0; ?>)
</label>
   <label><input type="checkbox" name="status_application[]" value="Site Visit Done" <?php if (in_array("Site Visit Done", $selected_application_statuses)) echo "checked"; ?>> Site Visit Done (<?php echo $app_status_counts['Site Visit Done'] ?? 0; ?>)</label>
        <label><input type="checkbox" name="status_application[]" value="Quotation Raised" <?php if (in_array("Quotation Raised", $selected_application_statuses)) echo "checked"; ?>>Quotation Raised (<?php echo $app_status_counts['Quotation Raised'] ?? 0; ?>)</label>
         <label><input type="checkbox" name="status_application[]" value="Pending" <?php if (in_array("Pending", $selected_application_statuses)) echo "checked"; ?>> Pending (<?php echo $app_status_counts['Pending'] ?? 0; ?>)</label>
     
    </div>

    <!-- Checkbox Group for Installation Status Filter -->
    <div class="form-group checkbox-group" style="font-size:14px;">
        <label for="status_installation">Application / Installation Status:</label><br>
        <label><input type="checkbox" name="status_application[]" value="Application in Process" <?php if (in_array("Application in Process", $selected_application_statuses)) echo "checked"; ?>> Application in Process (<?php echo $app_status_counts['Application in Process'] ?? 0; ?>)</label>
        <label><input type="checkbox" name="status_application[]" value="Application Approved" <?php if (in_array("Application Approved", $selected_application_statuses)) echo "checked"; ?>> Application Approved (<?php echo $app_status_counts['Application Approved'] ?? 0; ?>)</label>
        <label><input type="checkbox" name="status_application[]" value="Send to Billing" <?php if (in_array("Send to Billing", $selected_application_statuses)) echo "checked"; ?>> Send to Billing (<?php echo $app_status_counts['Send to Billing'] ?? 0; ?>)</label>

        <label><input type="checkbox" name="status_installation[]" value="Pending" <?php if (in_array("Pending",  $selected_installation_statuses)) echo "checked"; ?>> Installation Pending (<?php echo $status_counts['Pending'] ?? 0; ?>)</label>
        <label><input type="checkbox" name="status_installation[]" value="Dispatched" <?php if (in_array("Dispatched", $selected_installation_statuses)) echo "checked"; ?>> Dispatched (<?php echo $status_counts['Dispatched'] ?? 0; ?>)</label>
        <label><input type="checkbox" name="status_installation[]" value="Installation in Progress" <?php if (in_array("Installation in Progress", $selected_installation_statuses)) echo "checked"; ?>> Installation in Progress (<?php echo $status_counts['Installation in Progress'] ?? 0; ?>)</label>
        <label><input type="checkbox" name="status_installation[]" value="Installation Complete" <?php if (in_array("Installation Complete", $selected_installation_statuses)) echo "checked"; ?>> Installation Complete (<?php echo $status_counts['Installation Complete'] ?? 0; ?>)</label>
            </div>
        
    <div>
    
    <div class="form-group">
        <label for="search_query" class="sr-only">Search by Name, Phone, or Consumer Number</label>
        <input type="text" name="search_query" class="form-control" placeholder="Search by Name, Phone, or Consumer Number" value="<?php echo htmlspecialchars($search_query); ?>">
    </div>
    
        <input type="submit" class="btn btn-primary" value="Search">
    </div>
</form>


   <?php if (empty($customers)): ?>
    <p class="no-data">No data present.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Consumer No</th>
                    <th>Status</th>
                    <th>Installation Status</th>
                    <th>Salesperson</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td>
                            <a href="order_detail?id=<?php echo $customer['id']; ?>" class="table-link">
                                <?php echo htmlspecialchars($customer['name']); ?>
                            </a>
                        </td>
                        <td>
                        <a href="tel:<?php echo htmlspecialchars($customer['phone']); ?>">
                           <?php echo htmlspecialchars($customer['phone']); ?>
                        </a>
                          </td>

                        <td><?php echo htmlspecialchars($customer['consumer_no']); ?></td>
                        <td style="background-color: 
                        <?php 
                            echo ($customer['application_status'] === 'Pending') ? '#FF0000' : 
                                 (in_array($customer['application_status'], ['Enquiry', 'Quotation Raised', 'Site Visit Done']) ? 'yellow' : 'lightgreen'); 
                        ?>;">
                        <?php echo htmlspecialchars($customer['application_status']); ?>
                        </td>


                        <td><?php echo htmlspecialchars($customer['installation_status']); ?></td>
                        <td><?php echo htmlspecialchars($customer['salesperson']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>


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
