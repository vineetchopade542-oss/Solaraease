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
            margin-top: 110px;
            overflow-x: hidden;
            position: relative;
        }

        /* Navbar Styling */
        .navbar {
            background: hsla(0, 0%, 93%, 0.72);
            backdrop-filter: blur(10px);
            border-radius: 40px;
            padding: 15px 30px;
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            width: 50%;
            z-index: 1000;
        }

        .navbar-brand {
            
            color: black;
        }

       

        .navbar-nav .nav-link {
            color: black;
            font-size: 1rem;
            font-weight: 400;
            padding: 8px 25px;
            border-radius: 20px;
        }

        

        /* Background Animation Elements */
        .background-elements {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            z-index: -1;
            overflow: hidden;
            pointer-events: none;
        }

        .particle {
            position: absolute;
            border-radius: 50%;
            opacity: 0.8;
            animation: particle-float 10s infinite ease-in-out;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.6), rgba(59, 130, 246, 0.1));
        }

        /* Different sizes and positions */
        .particle:nth-child(1) { width: 80px; height: 80px; top: 15%; left: 10%; animation-duration: 12s; }
        .particle:nth-child(2) { width: 120px; height: 120px; top: 50%; left: 80%; animation-duration: 18s; }
        .particle:nth-child(3) { width: 100px; height: 100px; top: 75%; left: 20%; animation-duration: 16s; }
        .particle:nth-child(4) { width: 150px; height: 150px; top: 40%; left: 45%; animation-duration: 20s; }

        /* Animation Keyframes */
        @keyframes particle-float {
    0% { 
        transform: translate(0, 0) rotate(0deg); 
        opacity: 0.8; 
    }
    25% { 
        transform: translate(20px, -20px) rotate(90deg); 
        opacity: 0.6; 
    }
    50% { 
        transform: translate(50px, -50px) rotate(180deg); 
        opacity: 0.4; 
    }
    75% { 
        transform: translate(30px, 20px) rotate(270deg); 
        opacity: 0.6; 
    }
    100% { 
        transform: translate(0, 0) rotate(360deg); 
        opacity: 0.8; 
    }
}


        /* Hero Section with Typewriter Effect */
        .hero {
            padding: 150px 20px;
            text-align: center;
            color: #1F2937;
            max-width: 810px;
            margin: 0 auto;
            position: relative;
            z-index: 10;
        }

        .hero h1 {
            font-size: 3rem;
            font-weight: 700;
            animation: typing 3s steps(30, end), blink 0.7s step-end infinite alternate;
            overflow: hidden;
            white-space: nowrap;
            border-right: 4px solid #3B82F6;
        }

        .hero p {
            font-size: 1.25rem;
            color: #6B7280;
            margin: 20px 0 40px;
            opacity: 0;
            animation: fadeIn 2s ease-in-out forwards;
            animation-delay: 3s;
        }

        .btn-primary {
            background-color: #3B82F6;
            color: #FFFFFF;
            padding: 12px 28px;
            border-radius: 8px;
            font-size: 1.1rem;
            transition: background-color 0.3s ease, transform 0.3s ease;
        }

        .btn-primary:hover {
            background-color: #2563EB;
            transform: scale(1.05);
        }

        /* Typewriter Animation */
        @keyframes typing {
            from { width: 0; }
            to { width: 100%; }
        }
        @keyframes blink {
            50% { border-color: transparent; }
        }
        @keyframes fadeIn {
            to { opacity: 1; }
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
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            flex: 1;
        }

        .feature-card:hover {
            transform: translateY(-5px) scale(1.03);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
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
            padding: 30px 20px;
            text-align: center;
            font-size: 0.9rem;
        }

        .footer a {
            color: #3B82F6;
            text-decoration: none;
        }

        .footer a:hover {
            color: #93C5FD;
        }
        /* Adjust the logo size for small and large screens */
.navbar-logo {
    height: 40px; /* Default size */
    max-height: 100%; /* Prevents stretching */
}
        @media (max-width: 768px) {
    .navbar {
        width: 90%; /* Reduce width for smaller screens */
        padding: 10px 15px;
    }

    .navbar-brand {
        font-size: 1.2rem; /* Adjust font size for brand */
    }

    .navbar-nav .nav-link {
        padding: 8px 15px; /* Adjust padding for links */
        font-size: 0.9rem;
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
            <span class=" d-none d-md-block">&nbsp SolarEase </span> <!-- Visible on larger screens -->
            <img src="media/logo.png" alt="Logo" class="navbar-logo d-md-none" style="margin-left:10px;"> <!-- Visible on smaller screens -->
        </a>
        <ul class="navbar-nav ml-auto">
            <li class="nav-item d-none d-md-block">
                <a class="nav-link" href="pricing">Pricing</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="login">Login</a>
            </li>
        </ul>
    </div>
</nav>


<!-- Hero Section -->
<section class="hero">
    <h1>Empowering Renewable Energy Solutions</h1>
    <p>SolarEase brings you cutting-edge tool to manage your renewable energy projects and streamline your inventory with ease.</p>
    <a href="signup" class="btn btn-primary">Get Started</a>
</section>

<!-- Features Section -->
<section class="features">
    <div class="feature-card">
        <i class="fas fa-box-open"></i>
        <h3>Inventory Management</h3>
        <p>Efficiently manage and track your inventory in real-time.</p>
    </div>
    <div class="feature-card">
        <i class="fas fa-user-friends"></i>
        <h3>Customer Management</h3>
        <p>Organize customer data and streamline service operations.</p>
    </div>
    <div class="feature-card">
        <i class="fas fa-file-invoice-dollar"></i>
        <h3>Document Generation</h3>
        <p>Generate invoices and essential documents with ease.</p>
    </div>
</section>

<!-- Background Animations -->
<div class="background-elements">
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
</div>
<!-- Hero Section -->
<section class="hero">
    <h2 >Download  Application</h2>
      <a href="media/SolarEase.apk" download="SolarEase.apk" class="btn btn-success">
    <i class="fab fa-android" style="margin-right: 8px;"></i>
    Android
</a>


</section>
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
