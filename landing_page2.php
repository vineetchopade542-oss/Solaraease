<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jindal Renewable Solutions</title>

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

        /* Hero Section */
        .hero {
            padding: 120px 20px;
            text-align: center;
            color: #1F2937;
            max-width: 800px;
            margin: 0 auto;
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
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            flex: 1;
        }

        .feature-card:hover {
            transform: translateY(-5px);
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

    </style>
</head>

<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand" href="#">Jindal Renewable Solutions</a>
        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <a class="nav-link" href="payments.php">Pricing</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="login.php">Login</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#">Sign Up</a>
            </li>
        </ul>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero">
    <h1>Empowering Renewable Energy Solutions</h1>
    <p>Jindal Renewable Solutions brings you cutting-edge tools to manage your renewable energy projects and streamline your inventory with ease.</p>
    <a href="payments.php" class="btn btn-primary">Get Started</a>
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

<!-- Footer -->
<footer class="footer">
    <p>&copy; <?php echo date("Y"); ?> Jindal Renewable Solutions. All Rights Reserved.</p>
    <p><a href="#">Privacy Policy</a> | <a href="#">Contact Us</a></p>
</footer>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

</body>

</html>
