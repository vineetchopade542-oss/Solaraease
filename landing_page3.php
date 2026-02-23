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
            margin-top: 110px;
            overflow-x: hidden;
            color: #333;
            transition: background-color 1s ease, color 1s ease;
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
            font-weight: bold;
            color: black;
        }

        .navbar-nav .nav-link {
            color: black;
            padding: 8px 25px;
            border-radius: 20px;
        }

        .nav-link:hover {
            background-color: rgba(0, 0, 0, 0.8);
            color: white !important;
        }

        /* Sun Animation Background */
        .sun-animation {
            position: fixed;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100vw;
            height: 100vh;
            overflow: hidden;
            z-index: -2;
            background: radial-gradient(circle at top, #FFD700, #FFA500, #FF8C00);
            animation: dayNightCycle 15s infinite alternate;
        }

        /* Main Sun Element */
        .sun {
            position: absolute;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, #FFD700, #FFA500);
            border-radius: 50%;
            top: 10%;
            left: 50%;
            transform: translateX(-50%);
            animation: sunMovement 15s infinite alternate;
        }

        /* Sun Animation Keyframes */
        @keyframes dayNightCycle {
            0% { background-color: #FFD700; color: #333; }
            50% { background-color: #FF8C00; color: #222; }
            100% { background-color: #1a1a2e; color: #F9FAFB; }
        }

        @keyframes sunMovement {
            0% { top: 100%; left:0; bottom:0; opacity: 1; }
            50% { top: 50%; opacity: 0.8; }
            100% { top: 100%; left:100%; right:0; bottom:0; opacity: 0.5; }
        }

        /* Solar Panel Glow Effect */
        .solar-panel-glow {
            display: none;
            position: absolute;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(255, 215, 0, 0.5), rgba(255, 215, 0, 0.1));
            opacity: 0.8;
            animation: panelGlow 3s infinite alternate ease-in-out;
        }

        @keyframes panelGlow {
            0% { opacity: 0.7; }
            100% { opacity: 0.9; }
        }

        /* Hero Section */
        .hero {
            padding: 150px 20px;
            text-align: center;
            color: inherit;
            max-width: 800px;
            margin: 0 auto;
            position: relative;
            z-index: 10;
            transition: color 1s ease;
        }

        .hero h1 {
            font-size: 3rem;
            font-weight: 700;
        }

        .hero p {
            font-size: 1.25rem;
            margin: 20px 0 40px;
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

<!-- Sun Animation Background -->
<div class="sun-animation">
    <div class="sun"></div>
</div>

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

<script>
    // JavaScript to trigger solar panel glow at night
    document.addEventListener("DOMContentLoaded", function() {
        const sun = document.querySelector(".sun");
        const solarGlow = document.createElement("div");
        solarGlow.classList.add("solar-panel-glow");

        // Append glow effect to body
        document.body.appendChild(solarGlow);

        // Toggle glow effect based on sun's position
        sun.addEventListener("animationiteration", function() {
            if (sun.style.top === "90%") {
                solarGlow.style.display = "block";
            } else {
                solarGlow.style.display = "none";
            }
        });
    });
</script>

</body>
</html>
