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
    echo "Error, " . htmlspecialchars($_SESSION['role']) . "! You don't have access to this page.";
    exit();
}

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

// Define variables and initialize with empty values
$serial_number = $date_of_manufacture = $manufacturer = $capacity = $vendor_code = $remark = "";
$serial_number_err = "";

// Get the category from the query string
$category = isset($_GET['category']) ? $_GET['category'] : '';

// Fetch logged-in user's company_id from users table
$logged_in_user = $_SESSION['username']; // Replace with the actual session variable for username
$company_id = null;

$sql = "SELECT company_id FROM users WHERE username = ?";
if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, "s", $logged_in_user);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    $company_id = $row['company_id'];
    mysqli_stmt_close($stmt);
}

// Ensure company_id is valid
if (!$company_id) {
    echo "Error: Could not determine company ID for logged-in user.";
    exit();
}
// Check for session-stored values for company_name, capacity, and vendor_code
if (isset($_SESSION['company_name'])) {
    $manufacturer = $_SESSION['company_name'];
}

if (isset($_SESSION['capacity'])) {
    $capacity = $_SESSION['capacity'];
}

if (isset($_SESSION['vendor_code'])) {
    $vendor_code = $_SESSION['vendor_code'];
}

if (isset($_SESSION['remark'])) {
    $remark = $_SESSION['remark'];
}


// Initialize success and error messages
$success_messages = [];
$error_messages = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $input_serial_numbers = trim($_POST["serial_number"]);
    
    if (empty($input_serial_numbers)) {
        $serial_number_err = "Please enter serial numbers.";
    } else {
        $serial_numbers = strpos($input_serial_numbers, '|') !== false 
            ? explode('|', $input_serial_numbers) 
            : [$input_serial_numbers]; // Convert single entry into an array

        // Filter and trim serial numbers
        $serial_numbers = array_map('trim', $serial_numbers);
        $serial_numbers = array_filter($serial_numbers);

        // Skip the first serial number in case of multiple entries
        if (count($serial_numbers) > 1) {
            $serial_numbers = array_slice($serial_numbers, 1);
        }

        foreach ($serial_numbers as $serial_number) {
            // Check if the serial number already exists
            $sql = "SELECT id FROM inventory WHERE serial_number = ? AND company_id = ?";
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, "si", $serial_number, $company_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_store_result($stmt);

                if (mysqli_stmt_num_rows($stmt) > 0) {
                    // Serial number exists
                    $error_messages[] = "Serial number {$serial_number} is already taken.";
                } else {
                    // Serial number is available, proceed to insert
                    $date_of_manufacture = $_POST['date_of_manufacture'] ?: null;
                    $manufacturer = $_POST['company_name'];
                    $capacity = $_POST['capacity'];
                    $vendor_code = $_POST['vendor_code'];
                    $remark = $_POST['remark'];

                    // Save session data
                    $_SESSION['company_name'] = $manufacturer;
                    $_SESSION['capacity'] = $capacity;
                    $_SESSION['vendor_code'] = $vendor_code;
                    $_SESSION['remark'] = $remark;

                    // Insert into the database
                    $sql_insert = "INSERT INTO inventory (serial_number, product_type, date_of_manufacture, company_name, capacity, vendor_code, remark, company_id)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

                    if ($stmt_insert = mysqli_prepare($link, $sql_insert)) {
                        mysqli_stmt_bind_param($stmt_insert, "sssssssi", $serial_number, $category, $date_of_manufacture, $manufacturer, $capacity, $vendor_code, $remark, $company_id);
                        
                        if (mysqli_stmt_execute($stmt_insert)) {
                            $success_messages[] = "Serial number {$serial_number} added successfully.";
                        } else {
                            $error_messages[] = "Error inserting serial number {$serial_number}.";
                        }
                        mysqli_stmt_close($stmt_insert);
                    }
                }
                mysqli_stmt_close($stmt);
            }
        }

        // Display success and error messages
        if (!empty($success_messages)) {
            $_SESSION['success_message'] = implode("<br>", $success_messages);
        }

        if (!empty($error_messages)) {
            $_SESSION['error_message'] = implode("<br>", $error_messages);
        }

        // Redirect to refresh the page
        header("Location: " . $_SERVER["PHP_SELF"] . "?category=" . urlencode($category));
        exit();
    }
       
    }
    
    // Handle AJAX request
if (isset($_POST['query'])) {
    $query = $_POST['query'];
    $stmt = $link->prepare("SELECT DISTINCT company_name FROM inventory WHERE company_name LIKE ? LIMIT 10");
    $stmt->bind_param("s", $likeQuery);
    $likeQuery = "%$query%";
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        echo '<div class="suggestion-item dropdown-item">' . htmlspecialchars($row['company_name']) . '</div>';
    }

    $stmt->close();
    exit;
}

    mysqli_close($link);

?>

<!DOCTYPE html>
<html lang="en">
<head>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-SSV6H8B2BK"></script>
 <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

    <!-- HTML5 QR/Barcode Scanner -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.4/html5-qrcode.min.js" crossorigin="anonymous"></script>

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: white;
            color: #333;
            padding-top: 50px;
            padding:10px;
            margin-top: 50px;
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

        .wrapper {
            width: 100%;
            margin-top: 50px;
            padding: 40px;
            
        }

        h2 {
            font-size: 28px;
            font-weight: 600;

            margin-bottom: 30px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 1.5rem;
            border-radius: 50px;
        }

        .input-group {
            display: flex;
            align-items: center;
            position: relative;
            border-radius: 50px;
        }

        .input-group input {
            border-radius: 50px;
            border: 1px solid #ccc;
            padding: 12px;
            width: 100%;
            font-size: 16px;
            color: #333;
            transition: all 0.3s ease;
            border-radius: 50px;
        }

        .input-group input:focus {
            border-color: #007bff;
            outline: none;
        }

        .input-group button {
            border: none;
            background-color: transparent;
            color: #007bff;
            font-size: 14px;
            cursor: pointer;
            padding: 0;
            margin-left: 10px;
        }

        .input-group button:hover {
            text-decoration: underline;
        }

        .invalid-feedback {
            display: block;
            color: red;
            font-size: 12px;
        }

        .btn {
            border-radius: 12px;
            padding: 12px 25px;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s ease-in-out;
            cursor: pointer;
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

        .btn-primary {
            background-color: #007bff;
            color: white;
            border: none;
        }

        .btn-primary:hover {
            background-color: #0056b3;
        }

        .btn-info {
            background-color: #24a2dd;
            color: white;
            border: none;
        }

        .btn-info:hover {
            background-color: #1b7ba0;
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
            border: none;
        }

        .btn-secondary:hover {
            background-color: #5a6368;
        }

        #reader {
            width: 100%;
            margin-top: 20px;
            padding: 15px;
            border: 1px dashed #ccc;
            text-align: center;
            border-radius: 10px;
            background-color: #f8f9fa;
            margin-bottom: 20px;
        }

        #reader h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 500;
            color: #666;
        }

        @media (max-width: 768px) {
            .wrapper {
                padding: 20px;
            }

            h2 {
                font-size: 24px;
            }

            .input-group {
                flex-direction: column;
            }

            .input-group input {
                margin-bottom: 10px;
            }
        }
        
         .dropdown-menu {
            border: 1px solid #ccc;
            border-radius: 4px;
            max-height: 200px;
            overflow-y: auto;
        }
        .suggestion-item {
            padding: 8px 12px;
            cursor: pointer;
        }
        .suggestion-item:hover {
            background-color: #f0f0f0;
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
    <h2>Add Product (<?php echo htmlspecialchars($category); ?>)</h2>

    <!-- Display success message if set -->
    <?php
    if (isset($_SESSION['success_message'])) {
        echo '<div class="alert alert-success">' . $_SESSION['success_message'] . '</div>';
        unset($_SESSION['success_message']);
    }
    ?>

   <form id="productForm" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>?category=<?php echo urlencode($category); ?>" method="post">
    <div class="form-group">
        <label>Serial Number</label>
        <input type="text" id="serial_number" name="serial_number" class="form-control <?php echo (!empty($serial_number_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $serial_number; ?>" required>
        <span class="invalid-feedback"><?php echo $serial_number_err; ?></span>
    </div>

    <!-- Scanner for QR/Barcode -->
    <div id="reader">Barcode Scanner</div>
    <button class="btn btn-info mt-2" type="button" onclick="startScanner()" style="width:295px;">Scan Barcode</button>

    <div class="form-group mt-3">
        <label>Date of Manufacture</label>
        <input type="date" name="date_of_manufacture" class="form-control" value="<?php echo $date_of_manufacture; ?>">
    </div>

    <div class="form-group" style="position: relative;">
            <label for="company_name">Manufacturer</label>
            <input type="text" id="company_name" name="company_name" class="form-control" value="<?php echo htmlspecialchars($manufacturer); ?>"  required>
            <div id="companySuggestions" class="dropdown-menu" style="display: none; position: absolute; z-index: 1000;"></div>
        </div>

<div class="form-group">
    <label>Capacity</label>
    <input type="text" name="capacity" class="form-control" value="<?php echo htmlspecialchars($capacity); ?>" required>
</div>


    <div class="form-group">
        <label>Vendor</label>
        <input type="text" name="vendor_code" class="form-control" value="<?php echo htmlspecialchars($vendor_code); ?>">
    </div>

<div class="form-group">
        <label>Remark</label>
        <input type="text" name="remark" class="form-control" value="<?php echo htmlspecialchars($remark); ?>">
    </div>

    <input type="submit" class="btn btn-primary" value="Submit" style="width:140px;">
    <a href="inventory" class="btn btn-secondary ml-2" style="width:140px;">Cancel</a>
</form>

</div>

<!-- QR/Barcode Scanner Script -->
<script>

    // Ensure the serial_number field is focused on page load
    window.onload = function () {
        document.getElementById("serial_number").focus();
    };


    let scanner;

function startScanner() {
    scanner = new Html5QrcodeScanner("reader", { fps: 15, qrbox: 250 });
    scanner.render(success, error);

    function success(result) {
        // Stop the scanner immediately after scanning
        scanner.clear();

        // Set the scanned result to the serial number field
        document.getElementById("serial_number").value = result;

        // Store the scanned result in localStorage
        localStorage.setItem("lastScan", result);

        // Automatically submit the form
        document.getElementById("productForm").submit();
    }

    function error(err) {
        console.error(err);
    }
}

// Check if there's a stored scan result after page reload
window.onload = function () {
    const lastScan = localStorage.getItem("lastScan");
    if (lastScan) {
        document.getElementById("serial_number").value = lastScan;
        localStorage.removeItem("lastScan"); // Clear stored result after using it
    }
    
    startScanner(); // Ensure scanner starts on page load
};


    // Automatically submit form when barcode is scanned using a physical scanner
    document.getElementById("serial_number").addEventListener("keydown", function (event) {
        // Check if the Enter key (keyCode 13) is pressed
        if (event.key === "Enter" || event.keyCode === 13) {
            
            document.getElementById("productForm").submit(); // Automatically submit the form
        }
    });
</script>
<script>
        $(document).ready(function () {
            $('#company_name').on('input', function () {
                let query = $(this).val();
                if (query.length > 1) { // Fetch suggestions when input length > 1
                    $.ajax({
                        url: '', // Current page
                        method: 'POST',
                        data: { query: query },
                        success: function (response) {
                            $('#companySuggestions').html(response).show();
                        }
                    });
                } else {
                    $('#companySuggestions').hide();
                }
            });

            // Hide suggestions when clicking outside
            $(document).click(function (e) {
                if (!$(e.target).closest('#companySuggestions, #company_name').length) {
                    $('#companySuggestions').hide();
                }
            });

            // Handle suggestion click
            $(document).on('click', '.suggestion-item', function () {
                let companyName = $(this).text();
                $('#company_name').val(companyName);
                $('#companySuggestions').hide();
            });
        });
    </script>
<script>
    window.onload = function () {
        // Select the input field with the ID "barcodeinput"
        const barcodeInput = document.getElementById('serial_number');
        if (barcodeInput) {
            barcodeInput.focus(); // Focus the input field
        }
    };
</script>
</body>
</html>
