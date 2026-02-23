<?php
// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $name = htmlspecialchars($_POST['name']);
    $email = htmlspecialchars($_POST['email']);
    $message = htmlspecialchars($_POST['message']);
    
    // Your email (replace with your email address)
    $to = "contact.solarease@gmail.com"; // Email to which the contact form messages are sent

    // Subject of the email
    $subject = "New Message from $name";

    // Construct the email body
    $body = "You have received a new message from $name ($email):\n\n$message";

    // Headers for the email
    $headers = "From: $email\r\n";  // Use the email entered by the user as "From"
    $headers .= "Reply-To: $email\r\n";     // Replies go to the customer's email
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    // Send email
    if (mail($to, $subject, $body, $headers)) {
        $successMessage = "Message sent successfully.";
    } else {
        $errorMessage = "Message sending failed.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SolarEase </title>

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
        .contact-header {
            text-align: center;
            padding: 80px 20px 40px;
        }

        .contact-header h1 {
            font-size: 2.5rem;
            font-weight: 600;
            color: #1F2937;
        }

        .contact-header p {
            font-size: 1.2rem;
            color: #6B7280;
            margin-top: 10px;
        }

        .form-container {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    text-align: center;
}

form {
    width: 100%;
    max-width: 600px; /* Adjust the max-width as needed */
    padding: 20px;
    
    
    
}


        .contact-form h3 {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .form-group label {
            font-weight: 500;
            color: #1F2937;
        }

        .form-control {
            border: 1px solid #E5E7EB;
            border-radius: 8px;
            padding: 10px 15px;
            font-size: 1rem;
        }

        .btn-custom {
            background-color: #3B82F6;
            color: #FFFFFF;
            padding: 12px 28px;
            border-radius: 8px;
            font-size: 1.1rem;
            transition: background-color 0.3s ease, transform 0.3s ease;
        }

        .btn-custom:hover {
            background-color: #2563EB;
            transform: scale(1.05);
        }

        .contact-form iframe {
            border-radius: 12px;
            border: none;
            width: 100%;
            height: 300px;
        }

        /* Contact Details Section */
        .contact-details {
            padding: 40px 20px;
            text-align: center;
        }

        .contact-details h3 {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .contact-details p {
            font-size: 1.1rem;
            color: #6B7280;
            margin-bottom: 10px;
        }

        .contact-details i {
            color: #3B82F6;
            margin-right: 10px;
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

        /* Centering the form */
        .contact-form {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: #f4f4f4;
        }

        .container {
            display: flex;
            justify-content: center;
            width: 100%;
        }

        .col-md-6 {
            width: 100%;
            max-width: 600px;
            padding: 30px;
            box-sizing: border-box;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .form-group {
            margin-bottom: 20px;
        }

        input, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        button {
            width: 100%;
            padding: 10px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>

    <!-- Contact Header -->
    <div class="contact-header">
        <h1>Contact Us</h1>
        <p>We are here to assist you with your renewable energy needs.</p>
        <!-- Back Button -->
    <a href="index" class="back-btn" style="color:black;">
        <i class="fas fa-arrow-left"></i> Back to Home
    </a>
    </div>

    <!-- Contact Form Section -->
    <div class="contact-form">
        <div class="container">
            <!-- Contact Form -->
            <div class="col-md-6">
                <h3>Send Us a Message</h3>
                <form action="" method="POST">
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="Your Full Name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="Your Email Address" required>
                    </div>
                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" rows="5" class="form-control" placeholder="Your Message" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-custom">Send Message</button>
                </form>

                <?php
                // Display success or error message
                if (isset($successMessage)) {
                    echo "<div class='alert alert-success mt-3'>$successMessage</div>";
                }
                if (isset($errorMessage)) {
                    echo "<div class='alert alert-danger mt-3'>$errorMessage</div>";
                }
                ?>
            </div>
        </div>
    </div>

    <!-- Contact Details Section -->
    <div class="contact-details">
        <h3>Contact Details</h3>
        
        <p><i class="fas fa-envelope"></i> <a href="mailto:contact.solarease@gmail.com">contact.solarease@gmail.com</a></p>
        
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
