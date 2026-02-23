<?php
session_start();
include 'config.php';

$error = ''; // Initialize error message

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $remember_me = isset($_POST['remember_me']);

    $username = $link->real_escape_string($username);

    // First, check in the 'users' table
    $sql = "SELECT * FROM users WHERE username = '$username'";
    $result = $link->query($sql);

    // If not found in the 'users' table, check the 'signup_users' table
    if ($result->num_rows == 0) {
        $sql = "SELECT * FROM signup_users WHERE username = '$username'";
        $result = $link->query($sql);
    }

    // If user is found
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            $_SESSION['loggedin'] = true;
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['user_id'] = isset($user['user_id']) ? $user['user_id'] : null;

            // Handle "Remember Me"
            if ($remember_me) {
                setcookie("username", $user['username'], time() + (86400 * 30), "/"); // Store username for 30 days
            }

            // Redirect based on role
            switch ($user['role']) {
                case 'admin':
                case 'manager':
                    header("Location: home");
                    break;

                case 'fabricator':
                case 'electrician':
                    header("Location: worker_dashboard");
                    break;

                case 'employee':
                    header("Location: view_customers_employee");
                    break;

                case 'administrator':
                    header("Location: admin_dashboard");
                    break;

                default:
                    header("Location: index");
                    break;
            }
            exit();
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "User does not exist!";
    }
}

// Auto-login if "Remember Me" cookie is set
if (isset($_COOKIE['username']) && !isset($_SESSION['loggedin'])) {
    $_SESSION['loggedin'] = true;
    $_SESSION['username'] = $_COOKIE['username'];
    header("Location: home");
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
            
            
             display: flex;
    flex-direction: column; /* Stack content vertically */
    min-height: 100vh; /* Ensure the body takes the full viewport height */
    margin-top: 50px; /* Reset margin to avoid unwanted spacing */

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
            .navbar-nav .nav-link {
        padding: 8px 15px; /* Adjust padding for links */
        font-size: 0.9rem;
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
        .navbar-logo {
    height: 40px; /* Default size */
    max-height: 100%; /* Prevents stretching */
}
        /* Footer */
        .footer {
            background: #1F2937;
            color: #9CA3AF;
            padding: 20px ;
            text-align: center;
            font-size: 0.9rem;
            
            
            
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

.error {
    color: red;
    font-weight: bold;
    padding: 10px;
}

 @media (max-width: 768px) {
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

    .hero {
        padding: 100px 15px; /* Reduce padding for smaller screens */
    }

    .hero h1 {
        font-size: 1.8rem; /* Reduce font size for smaller screens */
        white-space: normal; /* Allow text to wrap to the next line */
        line-height: 1.4; /* Add some spacing between lines */
        border-right: none; /* Remove the typing animation effect on smaller screens */
         border-right: none; /* Remove the cursor effect */
        animation: none; /* Disable animation */
    }

    .hero p {
        font-size: 1rem; /* Adjust font size */
    }

    .features {
        flex-direction: column; /* Stack feature cards vertically */
        gap: 10px; /* Reduce gap between cards */
        padding: 40px 15px;
    }

    .feature-card {
        padding: 20px; /* Reduce padding inside cards */
    }

    .footer {
        font-size: 0.8rem; /* Adjust footer font size */
        padding: 20px 15px;
    }
    
}





    </style>
</head>

<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <!-- Logo and Company Name -->
        <a class="navbar-brand d-flex align-items-center" href="index">
            <img src="media/logo.png" alt="Logo" class="navbar-logo d-none d-md-block" style="margin-right:10px;"> <!-- Visible on larger screens -->
            <span class=" d-none d-md-block">&nbsp SolarEase  </span> <!-- Visible on larger screens -->
            <img src="media/logo.png" alt="Logo" class="navbar-logo d-md-none" style="margin-left:10px;"> <!-- Visible on smaller screens -->
            <span class=" d-md-none">&nbsp &nbsp SolarEase </span> <!-- Visible on larger screens -->
            
        </a>
        
    </div>
</nav> 

<main>
<!-- Hero Section -->
<section class="hero">
<div class="feature-card">

   <div class="login-form">
   <br>
                <h2>Login</h2>
                 <?php


// Check if an error is set in the session
if (isset($error)) {
    // Display the error message
    echo "<div class='error'>{$error}</div>";

    // Unset the session variable to prevent showing the error again
    unset($error);
}
?>

                <form action="/login" method="POST">
    <label for="username">Username</label>
    <input type="text" id="username" name="username" required>

    <label for="password">Password</label>
    <input type="password" id="password" name="password" required>

     

    <button type="submit" class="btn-primary">Login</button>
    <a href="signup">Don't have an Account?</a>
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
<script>
    // Use JavaScript to hide the error message after 3 seconds
    setTimeout(() => {
        const errorMessage = document.getElementById('errorMessage');
        if (errorMessage) {
            errorMessage.style.display = 'none';
        }
    }, 3000); // 3000 milliseconds = 3 seconds
</script>
</body>

</html>
