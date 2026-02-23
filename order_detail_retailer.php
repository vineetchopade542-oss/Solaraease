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

// Fetch company_id from the users table based on the logged-in user's username
$username = $_SESSION['username']; // Assuming the username is stored in session
$query = "SELECT company_id FROM users WHERE username = '$username'";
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

// Fetch customer details based on customer id
$customer_data = [];
$order_data = [];
if (isset($_GET['id'])) {
    $customer_id = $_GET['id'];
    
    // Fetch customer details
    $customer_query = "SELECT * FROM retailers WHERE retailer_id = ?";
    $stmt = mysqli_prepare($link, $customer_query);
    mysqli_stmt_bind_param($stmt, 'i', $customer_id);
    mysqli_stmt_execute($stmt);
    $customer_result = mysqli_stmt_get_result($stmt);
    $customer_data = mysqli_fetch_assoc($customer_result);

  
    // Fetch summarized order details
$order_query = "SELECT o.order_date, p.product_type, p.company_name AS manufacturer_name, p.capacity, COUNT(o.product_serial) AS quantity
                FROM orders o
                JOIN products p ON o.product_serial = p.serial_number
                WHERE o.retailer_id = ?
                GROUP BY o.order_date, p.product_type, p.company_name, p.capacity";
$order_stmt = mysqli_prepare($link, $order_query);
mysqli_stmt_bind_param($order_stmt, 'i', $customer_id);
mysqli_stmt_execute($order_stmt);
$order_result = mysqli_stmt_get_result($order_stmt);

$order_data = [];
while ($row = mysqli_fetch_assoc($order_result)) {
    $order_data[$row['order_date']][] = $row; // Group orders by date
}

// Fetch detailed orders for "Show More" functionality
$detailed_order_query = "SELECT o.order_date, o.product_serial, p.product_type, p.company_name, p.capacity, p.vendor_code
                         FROM orders o
                         JOIN products p ON o.product_serial = p.serial_number
                         WHERE o.retailer_id = ?";
$detailed_order_stmt = mysqli_prepare($link, $detailed_order_query);
mysqli_stmt_bind_param($detailed_order_stmt, 'i', $customer_id);
mysqli_stmt_execute($detailed_order_stmt);
$detailed_order_result = mysqli_stmt_get_result($detailed_order_stmt);

$detailed_order_data = [];
while ($row = mysqli_fetch_assoc($detailed_order_result)) {
    $detailed_order_data[$row['order_date']][] = $row; // Group detailed orders by date
}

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

.center-button {
    text-align: center; /* Centers the content horizontally */
    vertical-align: middle; /* Centers the content vertically */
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
     <div>
     <h4>Vendor Details</h4>
     <div class="info-item">
        <strong>Company Name:</strong> <?php echo htmlspecialchars($customer_data['company_name']); ?>
    </div>
    <div class="info-item">
        <strong>Phone:</strong> <?php echo htmlspecialchars($customer_data['phone']); ?>
    </div>
    <div class="info-item">
        <strong>City:</strong> <?php echo htmlspecialchars($customer_data['city']); ?>
    </div>
    <div class="info-item">
        <strong>Address:</strong> <?php echo htmlspecialchars($customer_data['address']); ?>
    </div>
    <br>
    <a href="add_orders_1?id=<?php echo htmlspecialchars($customer_data['retailer_id']); ?>"  class="btn btn-primary"> Add Order</a>
    <br>
    <br>
    
     </div>
   
<div class="table-responsive">
    <h4>Order Details</h4>
    
    <!-- Search by Date Form -->
    <form method="POST" action="">
        <div class="form-group">
            <label for="search_date">Search by Date:</label>
            <input type="date" id="search_date" name="search_date" class="form-control" 
                   value="<?php echo isset($_POST['search_date']) ? htmlspecialchars($_POST['search_date']) : ''; ?>">
        </div>
        <button type="submit" class="btn btn-primary">Search</button>
        <button type="submit" name="reset" class="btn btn-secondary">Reset</button>
    </form>
    <br>

    <?php 
    // Check if a search date is provided via POST
    $search_date = isset($_POST['search_date']) && !isset($_POST['reset']) ? $_POST['search_date'] : '';

    // Filter order data based on the provided date
    $filtered_data = [];
    if ($search_date !== '') {
        if (isset($order_data[$search_date])) {
            $filtered_data[$search_date] = $order_data[$search_date];
        }
    } else {
        $filtered_data = $order_data; // No filtering if search_date is empty or reset is clicked
    }
    ?>

    <?php if (!empty($filtered_data)): ?>
        <table class="table">
            <!-- Table Header -->
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product Type</th>
                    <th>Manufacturer Name</th>
                    <th>Capacity</th>
                    <th>Quantity</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php 
            // Sort filtered data by date in descending order
            krsort($filtered_data);

            $rowspans = [];
            foreach ($filtered_data as $order_date => $orders) {
                foreach ($orders as $order) {
                    if (!isset($rowspans[$order_date])) {
                        $rowspans[$order_date] = 0;
                    }
                    $rowspans[$order_date]++;
                }
            }

            $displayedDates = [];
            foreach ($filtered_data as $order_date => $orders): 
                foreach ($orders as $order): 
            ?>
                <tr>
                    <td><?php echo htmlspecialchars($order_date); ?></td>
                    <td><?php echo htmlspecialchars($order['product_type']); ?></td>
                    <td><?php echo htmlspecialchars($order['manufacturer_name']); ?></td>
                    <td><?php echo htmlspecialchars($order['capacity']); ?></td>
                    <td><?php echo htmlspecialchars($order['quantity']); ?></td>
                    <?php if (!in_array($order_date, $displayedDates)): ?>
                        <td rowspan="<?php echo $rowspans[$order_date]; ?>" style="vertical-align: middle;">
                            <a href="download_order_retailer?id=<?php echo $customer_data['retailer_id']; ?>&date=<?php echo urlencode($order_date); ?>" 
   class="btn btn-success" 
   onclick="openNewTab(this.href); return false;">
   Details
</a>

<script>
function openNewTab(url) {
    window.open(url, '_blank', 'noopener,noreferrer');
}
</script>
   </td>
                        <?php $displayedDates[] = $order_date; ?>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No orders found for the selected date.</p>
    <?php endif; ?>
</div>



        
</div>

</div>

<!-- Bootstrap and jQuery scripts -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>


    <script>
    const hamburger = document.querySelector('.hamburger');
    const mobileMenu = document.getElementById('mobile-menu');

    hamburger.addEventListener('click', () => {
        mobileMenu.style.display = mobileMenu.style.display === 'block' ? 'none' : 'block';
    });
</script>


</body>
</html>
