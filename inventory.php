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

$sql = "SELECT company_id FROM users WHERE username = ?";
if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, "s", $logged_in_user);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    $company_id = $row['company_id'];
    mysqli_stmt_close($stmt);
}

// Ensure we have a valid company_id
if (!$company_id) {
    echo "Error: Could not determine company ID for logged-in user.";
    exit();
}


// Fetch product categories and their item counts for the user's company
$categories = ['Solar Panels', 'Inverters', 'Net Meter', 'Generation Meter'];
$product_counts = [];

foreach ($categories as $category) {
    $sql = "SELECT COUNT(*) as count FROM inventory WHERE product_type = ? AND company_id = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "si", $category, $company_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        $product_counts[$category] = $row['count'];
    }
}

// Handle form submission for adding a new product
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_product'])) {
    $product_name = $_POST['product_name'];
    $quantity = $_POST['quantity'];

    // Check if the product already exists
    $sql = "SELECT quantity FROM new_products WHERE product_name = ? AND company_id = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "si", $product_name, $company_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);

        if ($row) {
            // If the product exists, update the quantity
            $new_quantity = $row['quantity'] + $quantity;
            $update_sql = "UPDATE new_products SET quantity = ? WHERE product_name = ? AND company_id = ?";
            if ($update_stmt = mysqli_prepare($link, $update_sql)) {
                mysqli_stmt_bind_param($update_stmt, "isi", $new_quantity, $product_name, $company_id);
                mysqli_stmt_execute($update_stmt);
                mysqli_stmt_close($update_stmt);
            }
        } else {
            // If the product does not exist, insert a new entry
            $insert_sql = "INSERT INTO new_products (product_name, quantity, company_id) VALUES (?, ?, ?)";
            if ($insert_stmt = mysqli_prepare($link, $insert_sql)) {
                mysqli_stmt_bind_param($insert_stmt, "sii", $product_name, $quantity, $company_id);
                mysqli_stmt_execute($insert_stmt);
                mysqli_stmt_close($insert_stmt);
            }
        }
        mysqli_stmt_close($stmt);
    }

    // Redirect to the same page to prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Fetch unique products from the new_products table with their total quantities for the user's company
$new_products = [];
$sql = "SELECT product_name, SUM(quantity) AS total_quantity FROM new_products WHERE company_id = ? GROUP BY product_name";
if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $company_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $new_products[] = $row;
    }
    mysqli_stmt_close($stmt);
} else {
    echo "Error: Could not execute query: " . mysqli_error($link);
}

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
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <script src="https://cdn.lordicon.com/lordicon.js"></script>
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
            padding: 20px;
            
            border-radius: 40px;
            
        }

        h2 {
            font-weight: 500;
        }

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


        .card-deck {
            margin-top: 20px;
        }
        
        .card {
            border-radius: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-bottom: 20px;
        }

        .card-body {
            text-align: center;
        }

        .card-title {
            font-size: 1.2rem;
            font-weight: bold;
        }

        .btn {
            border-radius: 12px;
            width:auto;
            padding:10px;
        }

        .add-product-btn {
            margin-top: 20px;
        }
         table {
        
    }

    th, td {
        text-align: center; /* Center-align content for a cleaner look */
        vertical-align: middle;
    }

    @media (max-width: 768px) {
        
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
        <h2>Product Categories</h2>
    <br>    

       
    <!-- Display Categories in a Responsive Table -->
    <h4>Categories</h4>
    <table class="table table-bordered table-responsive-sm table-hover">
        <thead class="thead-light">
            <tr>
                <th>Category</th>
                <th>Items Count</th>
                
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $category): ?>
                <tr>
                    <td><a href="view.php?category=<?php echo urlencode($category); ?>"><?php echo htmlspecialchars($category); ?></a></td>
                    <td><?php echo isset($product_counts[$category]) ? htmlspecialchars($product_counts[$category]) : '0'; ?></td>
                    
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Display Other Products in a Responsive Table -->
<button class="btn btn-success mb-3" data-toggle="modal" data-target="#addProductModal">Add New Product</button>
<?php if (!empty($new_products)): ?>
    <h4>Other Products</h4>
    
    <table class="table table-bordered table-responsive-sm table-hover">
        <thead class="thead-light">
            <tr>
                <th>Product Name</th>
                <th>Total Quantity</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($new_products as $product): ?>
                <tr>
                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                    <td>
                        <form action="update_quantity.php" method="POST" style="display:inline;" class="quantity-form">
                        <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['product_name']); ?>">
                        <input type="hidden" name="company_id" value="<?php echo htmlspecialchars($company_id); ?>"> <!-- Pass company_id here -->
                        
                        <input type="number" name="total_quantity" class="form-control" style="width: 100px; display: inline-block;" value="<?php echo htmlspecialchars($product['total_quantity']); ?>" required>
                        
                        <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Are you sure you want to update this quantity?');">Update</button>
                    </form>

                    </td>
                    <td>
                        <form action="delete_other.php" method="POST" style="display:inline;">
                            <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['product_name']); ?>">
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this product?');">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>



    <!-- Add Product Modal -->
    <div class="modal fade" id="addProductModal" tabindex="-1" role="dialog" aria-labelledby="addProductModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addProductModalLabel">Add Other Product</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="product_name">Product Name</label>
                            <input type="text" name="product_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="quantity">Quantity</label>
                            <input type="number" name="quantity" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" name="submit_product" class="btn btn-primary">Add Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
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
