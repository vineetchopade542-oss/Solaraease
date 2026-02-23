<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SolarEase</title>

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
            overflow-x: hidden;
            position: relative;
        }

        /* Section Header Styling */
        .privacy-header {
            text-align: center;
            padding: 60px 20px 30px;
        }

        .privacy-header h1 {
            font-size: 2rem; /* Reduced font size */
            font-weight: 600;
            color: #1F2937;
        }

        .privacy-header p {
            font-size: 1rem; /* Reduced font size */
            color: #6B7280;
            margin-top: 10px;
        }

        /* Privacy Policy Content */
        .privacy-content {
            padding: 30px 20px;
            max-width: 900px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .privacy-content h2 {
            font-size: 1.2rem; /* Reduced font size */
            font-weight: 600;
            margin-bottom: 15px;
        }

        .privacy-content p {
            font-size: 0.95rem; /* Reduced font size */
            line-height: 1.5;
            margin-bottom: 15px;
            color: #6B7280;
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

    <!-- Privacy Policy Header -->
    <div class="privacy-header">
        <h1>Privacy Policy</h1>
        <p>Your privacy is important to us. This policy outlines how we collect, use, and protect your personal information.</p>
        <!-- Back Button -->
    <a href="index" class="back-btn" style="color:black;">
        <i class="fas fa-arrow-left"></i> Back to Home
    </a>
        
    </div>

    <!-- Privacy Policy Content Section -->
    <div class="privacy-content">
        <h2>1. Information We Collect</h2>
        <p>We collect personal information that you provide when signing up or contacting us, such as your name, email address, and any other information you share through our contact form.</p>

        <h2>2. How We Use Your Information</h2>
        <p>We use the information we collect to respond to your inquiries, provide customer support, and send relevant updates or marketing communications, if you have opted-in.</p>

        <h2>3. Data Protection</h2>
        <p>We implement appropriate security measures to protect your personal information from unauthorized access or disclosure. However, please note that no method of transmission over the internet is 100% secure.</p>

        <h2>4. Sharing Your Information</h2>
        <p>We do not sell or rent your personal information to third parties. We may share information with trusted service providers to assist in operating our website and business, but these parties are obligated to keep your information confidential.</p>

        <h2>5. Your Rights</h2>
        <p>You have the right to access, update, or delete your personal information. If you wish to exercise any of these rights, please contact us at the information provided below.</p>

        <h2>6. Changes to This Policy</h2>
        <p>We may update this privacy policy from time to time. Any changes will be posted on this page with an updated revision date. Please review this policy periodically to stay informed about how we are protecting your information.</p>

        <h2>7. Contact Us</h2>
        <p>If you have any questions about this privacy policy, please contact us at:</p>
        <p>Email: <a href="mailto:contact.solarease@gmail.com">contact.solarease@gmail.com</a></p>
       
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

    <!-- Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
