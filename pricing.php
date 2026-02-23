<!DOCTYPE html>
<html lang="en">
<head>
<link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SolarEase</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <style>
        /* Global Styles */
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            
            color: #333;
            background-color: #F9FAFB;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 60px 20px;
        }

        /* Header Styling */
        .pricing-header {
            text-align: center;
            margin-bottom: 50px;
        }
        .pricing-header h1 {
            font-size: 2.8rem;
            font-weight: bold;
            color: #333;
        }
        .pricing-header p {
            font-size: 1.2rem;
            color: #6c757d;
        }

        /* Pricing Cards */
        .row {
            display: flex;
            flex-wrap: wrap;
        }
        .pricing-card {
            flex: 1 1 calc(25% - 20px); /* Four cards evenly spaced */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            margin: 10px;
            padding: 30px;
            background: #fff;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border: 2px solid #ddd; /* Add border */
            border-radius: 12px;
            box-sizing: border-box;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .pricing-card h3 {
            font-size: 1.3rem;
            font-weight: bold;
            color: #333;
        }
        .pricing-card .price {
            font-size: 1.6rem;
            font-weight: bold;
            color: #3b82f6;
            margin: 15px 0;
        }
        .pricing-card ul {
            list-style: none;
            padding: 0;
            flex-grow: 1;
        }
        .pricing-card ul li {
            font-size: 1rem;
            color: #555;
            padding: 8px 0;
        }
        .highlighted-plan {
            border: 2px solid #3b82f6; /* Highlighted border */
            background: linear-gradient(135deg, #f3f8ff, #f0f7ff);
        }

        /* Button Styles */
        .btn-primary {
            background: linear-gradient(135deg, #6c63ff, #3b82f6);
            color: #fff;
            padding: 12px 25px;
            border-radius: 25px;
            transition: background-color 0.3s;
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
        }

        /* Responsive Layout */
        @media (max-width: 768px) {
            .pricing-card {
                margin-bottom: 30px;
                flex: 1 1 100%; /* Stack cards vertically */
            }
        }
        /* Footer */
        .footer {
            background: #1F2937;
            color: #9CA3AF;
            padding: 30px 20px;
            text-align: center;
            font-size: 0.85rem; /* Reduced font size */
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

<div class="container">
    <!-- Header -->
    <div class="pricing-header">
        <h1>Choose Your Plan</h1>
        <p>Select the perfect solution to power your renewable energy management needs.</p>
        <!-- Back Button -->
    <a href="index" class="back-btn" style="color:black;">
        <i class="fas fa-arrow-left"></i> Back to Home
    </a>
    </div>

    <!-- Pricing Cards -->
    <div class="row">
        <!-- 1-Month Plan -->
        <div class="pricing-card">
            <h3>1-Month Plan</h3>
            <p class="price">₹800</p>
            <ul>
                <li>All Advanced Features</li>
                <li>Enhanced Tools</li>
                <li>Quick Setup</li>
            </ul>
            <a href="signup.php" class="btn btn-primary">Get Started</a>
        </div>

        <!-- 3-Month Plan -->
        <div class="pricing-card">
            <h3>3-Month Plan</h3>
            <p class="price">₹2,200 <span>(Save ₹200)</span></p>
            <ul>
                <li>All Advanced Features</li>
                <li>Enhanced Tools</li>
                <li>Quick Setup</li>
            </ul>
            <a href="signup.php" class="btn btn-primary">Get Started</a>
        </div>

        <!-- 6-Month Plan -->
        <div class="pricing-card highlighted-plan">
            <h3>6-Month Plan</h3>
            <p class="price">₹4,200 <span>(Save ₹600)</span></p>
            <ul>
                <li>All Advanced Features</li>
                
                <li>Enhanced Tools</li>
                <li>Quick Setup</li>
            </ul>
            <a href="signup.php" class="btn btn-primary">Get Started</a>
        </div>

        <!-- Yearly Plan -->
        <div class="pricing-card">
            <h3>Yearly Plan</h3>
            <p class="price">₹8,000 <span>(Save ₹1,600)</span></p>
            <ul>
                <li>All Advanced Features</li>
                <li>Enhanced Tools</li>
                <li>Quick Setup</li>
            </ul>
            <a href="signup.php" class="btn btn-primary">Get Started</a>
        </div>
    </div>
</div>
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
</body>
</html>
