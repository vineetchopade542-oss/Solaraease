<?php
// Include the Razorpay configuration
require_once('razorpay-config.php');
require_once('config.php'); // Include the database connection

// Start session to check if the user is logged in
session_start();

// Check if the user is logged in
if (!isset($_SESSION['username'])) {
    // Redirect to login page if not logged in
    header('Location: login.php');
    exit();
}

// Fetch user details from the database
$username = $_SESSION['username'];
$query = "SELECT company_name, phone_number, email, end_date, status FROM signup_users WHERE username = ?";
$stmt = $link->prepare($query);
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($company_name, $company_phone, $email, $end_date, $subscription_status);
$stmt->fetch();
$stmt->close();

  // Prepare and execute the SQL query to fetch the status and end_date
$sql = "SELECT status, end_date FROM signup_users WHERE username = ?";
$stmt = $link->prepare($sql);
$stmt->bind_param('s', $username); // Bind the username parameter (only one 's' for a single string)
$stmt->execute();

// Bind the result to the $status and $end_date variables
$stmt->bind_result($status, $end_date);

// Fetch the results
$stmt->fetch();

// Close the statement
$stmt->close();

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
    <meta charset="UTF-8">
    <link rel="icon" href="media/logo.png" type="image/png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SolarEase </title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F9FAFB;
            color: #333;
            
            height: 100%;
            display: flex;
            overflow: auto;
            margin-top:110px;
            margin-bottom:110px;
        }
        .wrapper {
            width: 40%;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 25px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
            
        }
        h2 {
            font-weight: 500;
            
        }
        .input-field {
            margin-bottom: 20px;
        }
        .input-field label {
            font-weight: bold;
        }
        .input-field input,
        .input-field select {
            width: 100%;
            padding: 10px;
            font-size: 16px;
            border-radius: 10px;
            border: 1px solid #ccc;
        }
        .btn {
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 500;
            padding: 10px 20px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .payment-button:hover {
            background-color: #0056b3;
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
        }

        .mobile-menu a {
            display: block;
            margin: 10px 0;
            color: black;
        }

        .countdown-timer-container {
            position: fixed;
            top: 95px; /* Adjust based on your navbar height */
            left: 78%;
            transform: translateX(-50%);
            background-color: #F9FAFB;
            padding: 10px 20px;
            border: 1px solid #ffd966;
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            z-index: 999; /* Ensure it appears above other content */
            font-size: 0.8rem;
            font-weight: bold;
            text-align: center;
            color: #333;
        }

        #timeRemaining {
            color: #ff6f61; /* Highlighted color for the countdown */
        }


    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg">
        <div class="container d-flex justify-content-between align-items-center">
            <!-- Navbar Brand (Logo) -->
            <a href="home">
            <div class="navbar-brand">
                <?php echo htmlspecialchars(strtoupper($company_name)); ?> 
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
                <?php endif; ?>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                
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

    <?php
if ($status === 'active' && !empty($end_date)) {
    $remaining_time = strtotime($end_date) - time();

    if ($remaining_time > 0 && $remaining_time <= 3 * 24 * 60 * 60) {
?>
        <div class="countdown-timer-container">
            <div class="countdown-timer" id="countdown">
                Your subscription ends in: <span id="timeRemaining"></span>
            </div>
        </div>
        <script>
            let totalSeconds = <?php echo max(0, $remaining_time); ?>;
            const countdownElement = document.getElementById('timeRemaining');

            function updateCountdown() {
                if (totalSeconds <= 0) {
                    document.querySelector('.countdown-timer-container').style.display = 'none'; // Hide message if expired
                    clearInterval(timer);
                    return;
                }

                const days = Math.floor(totalSeconds / (3600 * 24));
                const hours = Math.floor((totalSeconds % (3600 * 24)) / 3600);
                const minutes = Math.floor((totalSeconds % 3600) / 60);
                const seconds = totalSeconds % 60;

                countdownElement.innerText = `${days}d ${hours}h ${minutes}m ${seconds}s`;
                totalSeconds--;
            }

            const timer = setInterval(updateCountdown, 1000);
            updateCountdown();
        </script>
<?php
    }
}
?>




    <div class="wrapper">
        <h2 style="text-align:center;">Manage Subscription</h2>
        <br>
    <div style="text-align: center;">
    <?php
    if (!empty($status) && $status === 'active' && !empty($end_date)) {
        $current_date = date('Y-m-d');
        $formatted_end_date = date('d-m-Y', strtotime($end_date));

        if ($end_date >= $current_date) {
            echo '<p style="color: green;">Your subscription is valid up to ' . htmlspecialchars($formatted_end_date, ENT_QUOTES, 'UTF-8') . '</p>';
        } else {
            echo '<p style="color: red;">Your subscription has ended on ' . htmlspecialchars($formatted_end_date, ENT_QUOTES, 'UTF-8') . '</p>';
        }
    } else {
        echo '<p style="color: red;">You don\'t have any active subscription.</p>';
    }
    ?>
</div>



        

        <!-- Display user information in read-only text boxes -->
        <div class="customer-info">
            <div class="input-field">
                <label for="companyName">Company Name:</label>
                <input type="text" id="companyName" value="<?php echo htmlspecialchars($company_name); ?>" readonly><br><br>
            </div>

            <div class="input-field">
                <label for="companyPhone">Company Phone:</label>
                <input type="text" id="companyPhone" value="<?php echo htmlspecialchars($company_phone); ?>" readonly><br><br>
            </div>

            <div class="input-field">
                <label for="email">Email:</label>
                <input type="email" id="email" value="<?php echo htmlspecialchars($email); ?>" readonly><br><br>
            </div>
        </div>

        <!-- Dropdown to choose payment plan -->
        <div class="input-field">
            <label for="paymentPlan">Select Payment Plan:</label>
            <select id="paymentPlan">
                <?php if (empty($end_date)): ?>
                <option value="1" data-amount="49">1st Month only @ 49 INR</option>
                <?php endif; ?>

                <option value="1" data-amount="800">1 Month - 800 INR</option>
                <option value="3" data-amount="2200">3 Months - 2200 INR</option>
                <option value="6" data-amount="4200">6 Months - 4200 INR</option>
                <option value="12" data-amount="8000">12 Months - 8000 INR</option>
            </select><br><br>
        </div>
        <div style="text-align:center;">
        <!-- Display the payment button -->
        <p>By clicking "Pay Now," you agree to our <a href="payment_terms"> Payment terms </a>.</p>
        <button class="btn btn-primary" id="payButton" style="width:135px;" >Pay Now</button>
        <a href="dashboard.php" class="btn btn-secondary" style="width:135px;">Cancel</a>
        

    </div>

    <script type="text/javascript">
        document.getElementById('payButton').onclick = function() {
            // Get the selected payment plan option
            var paymentPlan = document.getElementById('paymentPlan');
            var selectedOption = paymentPlan.options[paymentPlan.selectedIndex];
            var paymentAmount = selectedOption.getAttribute('data-amount');  // Get the associated amount

            // Define Razorpay payment options
            var razorpayOptions = {
                key: '', // Your Razorpay Key ID
                amount: paymentAmount * 100,  // Convert amount to paise (multiply by 100)
                currency: 'INR',
                name: 'SolarEase ',
                image: 'media/logo.png',  // Path to your company logo
                description: 'Payment for ' + selectedOption.text,  // Description including selected plan
                handler: function(response) {
                    alert("Payment successful! Payment ID: " + response.razorpay_payment_id);

                    // Send the payment information to the server to update the database
                    var xhr = new XMLHttpRequest();
                    xhr.open('POST', 'update_payement_status.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                    xhr.onreadystatechange = function() {
                        if (xhr.readyState == 4 && xhr.status == 200) {
                            // Optionally, handle server response
                            console.log(xhr.responseText);
                            window.location.href = "payment_success.php";
                        }
                    };

                    // Prepare the data to send
                    var formData = 'payment_plan=' + selectedOption.value + '&username=' + encodeURIComponent('<?php echo $username; ?>');
                    xhr.send(formData);
                },
                prefill: {
                    name: '<?php echo htmlspecialchars($company_name); ?>', // Logged-in user's name
                    email: '<?php echo htmlspecialchars($email); ?>', // Logged-in user's email
                    contact: '<?php echo htmlspecialchars($company_phone); ?>' // Logged-in user's contact number
                },
                notes: {
                    name: '<?php echo htmlspecialchars($company_name); ?>',
                    email: '<?php echo htmlspecialchars($email); ?>',
                    contact: '<?php echo htmlspecialchars($company_phone); ?>',
                    plan: selectedOption.text  // Store selected plan in notes
                },
                theme: {
                    color: '#F37254'
                }
            };

            // Create an instance of Razorpay and open the payment window
            var rzp = new Razorpay(razorpayOptions);
            rzp.open();
        }
    </script>
</body>
</html>
