<?php
session_start();
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $company_name = $_POST['company_name'];

    // Check if 'phone_number' is set in the POST request
    if (isset($_POST['phone_number'])) {
        $phone_number = $_POST['phone_number']; // Fetch phone number
    } else {
        echo "Phone number is not set.";
        exit(); // Stop execution if phone number is missing
    }

    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Hash password

    // Check if username, email, or phone number already exists in the database
    $sql_check = "SELECT * FROM signup_users WHERE username = ? OR email = ? OR phone_number = ?";
    $stmt_check = $link->prepare($sql_check);

    if (!$stmt_check) {
        echo "Error preparing statement: " . $link->error;
        exit();
    }

    $stmt_check->bind_param("sss", $username, $email, $phone_number);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        // Fetch the existing record only once
        $existing_record = $result_check->fetch_assoc();

        $existing_fields = [];

        // Check if username exists
        if ($existing_record['username'] == $username) {
            $existing_fields[] = "Username";
        }

        // Check if email exists
        if ($existing_record['email'] == $email) {
            $existing_fields[] = "Email";
        }

        // Check if phone number exists
        if ($existing_record['phone_number'] == $phone_number) {
            $existing_fields[] = "Phone Number";
        }

        // Format error message with the conflicting data fields
        $_SESSION['message'] = implode(", ", $existing_fields) . " already exists!";
        $_SESSION['message_type'] = "error";
    } else {
        // If no duplicate records, insert new data into the signup_users table
        $sql_insert = "INSERT INTO signup_users (username, company_name, phone_number, email, password) 
                       VALUES (?, ?, ?, ?, ?)";
        $stmt_insert = $link->prepare($sql_insert);

        if (!$stmt_insert) {
            echo "Error preparing statement: " . $link->error;
            exit();
        }

        $stmt_insert->bind_param("sssss", $username, $company_name, $phone_number, $email, $password);

        if ($stmt_insert->execute()) {
            // Get the user ID of the newly inserted user
            $user_id = $stmt_insert->insert_id; // This will give the ID of the newly inserted row

            // Insert the user details into the users table with role set as 'admin'
            $role = 'admin'; // Set the role as 'admin'
            $sql_insert_user = "INSERT INTO users (username, password, company_id, role) 
                                VALUES (?, ?, ?, ?)";
            $stmt_insert_user = $link->prepare($sql_insert_user);

            if (!$stmt_insert_user) {
                echo "Error preparing statement: " . $link->error;
                exit();
            }

            $stmt_insert_user->bind_param("ssis", $username, $password, $user_id, $role);

            if ($stmt_insert_user->execute()) {
                $_SESSION['message'] = "Account created successfully!";
                $_SESSION['message_type'] = "success"; // Message type (success or error)
            } else {
                $_SESSION['message'] = "Error: " . $stmt_insert_user->error;
                $_SESSION['message_type'] = "error";
            }

            $stmt_insert_user->close();
        } else {
            $_SESSION['message'] = "Error: " . $stmt_insert->error;
            $_SESSION['message_type'] = "error";
        }

        $stmt_insert->close();
    }

    $stmt_check->close();

    // Redirect back to the form page to display the message
    header("Location: signup.php"); // Replace with your actual form page
    exit();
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
    <title>SolarEase  </title>

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            color: #333;
            background-color: #F9FAFB;
            
            margin-top:50px;
             display: flex;
    flex-direction: column; /* Stack content vertically */
    min-height: 100vh; /* Ensure the body takes the full viewport height */
    

        /* Main Content Area */
        main {
            flex: 1; /* Push the footer to the bottom for short content */
    display: flex;
    width:100%;
    justify-content: center;
    align-items: center;
    
    box-sizing: border-box;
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
            width: 45%;
            z-index: 1000;
        }


        .navbar-brand {
            font-size: auto;
            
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
            .navbar {
        width: 90%; /* Reduce width for smaller screens */
        padding: 10px 15px;
    }

    .navbar-brand {
        font-size: auto; /* Adjust font size for brand */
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
        }

        /* Hero Section */
        .hero {
            padding: 30px 20px;
            text-align: center;
            color: #1F2937;
            max-width: 350px;
            margin: 0 auto;
            flex: 1; /* Allow hero to fill space */
            margin-top: 50px;
        }

        .hero h1 {
            font-size: 3rem;
            font-weight: 700;
        }

        .hero p {
            font-size: 1.25rem;
            color: #6B7280;
            margin: 20px 0 40px;
        }

        .btn-primary {
            background-color: #3B82F6;
            color: #FFFFFF;
            padding: 12px 28px;
            border-radius: 8px;
            font-size: 1.1rem;
            transition: background-color 0.3s ease;
        }

        .btn-primary:hover {
            background-color: #2563EB;
        }

        /* Features Section */
        .features {
            padding: 80px 20px;
            display: flex;
            justify-content: space-around;
            gap: 20px;
            max-width: 1200px;
            margin: 0 auto;
            text-align: center;
        }

        .feature-card {
            background: #FFFFFF;
            padding: 30px;
            border-radius: 25px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            flex: 1;
        }

        

        .feature-card i {
            font-size: 2.5rem;
            color: #3B82F6;
            margin-bottom: 20px;
        }

        .feature-card h3 {
            font-size: 1.5rem;
            color: #1F2937;
            font-weight: 600;
        }

        .feature-card p {
            color: #6B7280;
        }

        /* Footer */
        .footer {
            background: #1F2937;
            color: #9CA3AF;
            padding: 20px ;
            text-align: center;
            font-size: 0.9rem;
            
            
            
        }
        .navbar-logo {
    height: 40px; /* Default size */
    max-height: 100%; /* Prevents stretching */
}
        .footer a {
            color: #3B82F6;
            text-decoration: none;
            align-self: flex-end; /* Ensures footer aligns to the bottom */
        }

        .footer a:hover {
            color: #93C5FD;
        }
`       /* LOGIN FORM STYLES */
.login-form {
    max-width: 300px;
    margin:  auto;
    margin-top:  100px;
    background-color: #fff;
    padding: 30px;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    border-radius: 20px;
    display: flex;
    flex-direction: column;
    align-items: center;  /* Centering items inside the form */
    box-sizing: border-box;  /* Prevents overflow issues */
}

.login-form h2 {
    margin-bottom: 20px;
    text-align: center;
}

.login-form label {
    font-weight: bold;
    margin-bottom: 5px;
    display: block;
    width: 100%;
    text-align: left;
}

.login-form input[type="text"],
.login-form input[type="password"],
.login-form input[type="email"],
.login-form button {
    width: 100%;
    max-width: 100%; /* Ensures the elements don't extend beyond the container */
    padding: 10px;
    margin-bottom: 20px;
    border-radius: 5px;
    border: 1px solid #ccc;
    font-size: 1rem;
    box-sizing: border-box;  /* Prevents input fields and buttons from overflowing */
}

/* Specific styles for the button */

.error {
    color: red;
    font-weight: bold;
    padding: 10px;
.success {
    color: green;
    font-weight: bold;
    padding: 10px;

    </style>
</head>

<body>
<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <!-- Logo and Company Name -->
        <a class="navbar-brand d-flex align-items-center" href="index">
            <img src="media/logo.png" alt="Logo" class="navbar-logo d-none d-md-block" style="margin-right:10px;"> <!-- Visible on larger screens -->
            <span class=" d-none d-md-block">&nbsp &nbsp SolarEase  </span> <!-- Visible on larger screens -->
            <img src="media/logo.png" alt="Logo" class="navbar-logo d-md-none" style="margin-left:10px;"> <!-- Visible on smaller screens -->
            <span class=" d-md-none">&nbsp &nbsp SolarEase  </span> <!-- Visible on larger screens -->
            
        </a>
        
    </div>
</nav> 


<main>
<!-- Hero Section -->
<section class="hero">
<div class="feature-card">

   <div class="login-form">
   <br>
                <h2>Signup</h2>
                 <?php
    if (isset($_SESSION['message'])) {
        echo "<p class='{$_SESSION['message_type']}'>" . $_SESSION['message'] . "</p>";
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
    }
    ?>

               <form action="" method="POST">
        <label for="username">Username:</label>
        <input type="text" id="username" name="username" required>

        <label for="company_name">Company Name:</label>
        <input type="text" id="company_name" name="company_name" required>

        <label for="phone_number">Phone Number:</label>
        <input type="text" id="phone_number" name="phone_number" required>

        <label for="email">Email:</label>
        <input type="email" id="email" name="email" required>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required>
        <p style="font-size:14px;">by "Signing up", You agree to our  <a href="terms">Terms & Conditions</a></p>
        <button type="submit" class="btn-primary">Signup</button>
         <a href="login"> Already have an Account ?</a> 
    </form>
            </div>
    </div>
</section>
</main>

<!-- Footer -->
<footer class="footer">
    <p>&copy; <?php echo date("Y"); ?> SolarEase. All Rights Reserved.</p>
    <p>
        <a href="contact_us">Contact Us</a> &nbsp|&nbsp 
        <a href="privacy_policy">Privacy Policy</a> &nbsp|&nbsp 
        <a href="payment_terms">Payment Terms</a> &nbsp|&nbsp 
        <a href="terms">Terms & Conditions</a>
    </p>
</footer>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

</body>

</html>
