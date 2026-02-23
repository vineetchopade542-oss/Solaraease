<?php
// Start session to use the logged-in user's username
session_start();



// Include database configuration
require_once('config.php');

$username = $_SESSION['username'];

// Fetch the end_date for the logged-in user
$sql = "SELECT end_date   FROM signup_users WHERE username = ?";
$stmt = $link->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) 
    $row = $result->fetch_assoc();
    $end_date = $row['end_date'];
    
// Redirect to the dashboard after 5 seconds
header("refresh:10;url=payments");
    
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
    <title>SolarEase | Solar CRM</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <script src="https://run.confettipage.com/here.js" data-confetticode="U2FsdGVkX19+GD49/Cgw6AQgl/+pWwrWkgVPG/wn6ZX99fOF8TdZxxFD7b2dw3dO1UuDxj3W4QCoBMs8IZcx3ggFsWzbKYeUTeMgwqwrvZKr4iUkHbFqFvKCJ4AcSAAiRJ2h/DikYq6M1VAzZNn06T0m6Hj9EYLPD98LM8ar4i6JR/u6ID4qD9sEAiidsCUdkvfSMucWdBNGEJqmvEIevYMfMPSEqWIRdN74jp2khXyjJXw8Rns/Q6Soi1Y9nLZm0Its/y67e9AUXW0R4tdOSuhSITlGKAt5a2tsDFucsCm2rDsD0IDvpf2uxTIRVlTatYlX4xsCQqZTiOXoxHB0Z5MaTiSiZfO54o9MbFIZYatBxX/lITiQE6ouwS5VnGjfC9S7016A/CpXZI3oL4blqqnoHwgXXrFvN+BZzmAzkXFctKRMbO3Ti7BToJ448cjUDkJH7P3gK/3aHb1QiDBy8ouI1vSjedksHh6wUVrDTvRq4OEr3iq+52GeQSH/DjSGMt84Zaf6Kv2TQRGQ00r9SmBCs2saQiYCMJMpuN3n958LYOfpuE7Pn8Zoyw9HDjows1ymdR1QioO5/aLJTABCZZXpvxzJkU+dRXwhj8tz6XAT+ptR/Gi9W6T08+9HBlXncbhzFRPsGG75szy02xaaUcB9h4bPKbTh0wN9SAKmmuc="></script>   <style>
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #F5F5F5;
            color: black;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            overflow: hidden;
        }

        .container {
            text-align: center;
        }

        .success-message {
            font-size: 3rem;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }

        .subtext {
            font-size: 1.5rem;
            margin-top: 10px;
            font-weight: 300;
        }

        .redirect-message {
            margin-top: 20px;
            font-size: 1rem;
            opacity: 0.8;
        }

        .checkmark {
            font-size: 6rem;
            margin-bottom: 20px;
        }

        .checkmark span {
            display: inline-block;
            animation: bounce 1s infinite alternate;
        }

        @keyframes bounce {
            from {
                transform: translateY(0);
            }
            to {
                transform: translateY(-10px);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="checkmark">
            <span>✔️</span>
        </div>
        <div class="success-message">
            Payment Successful!
        </div>
        <div class="subtext">
            Your subscription is valid up to <strong><?php echo  date('d-m-Y', strtotime($end_date)); ?></strong>.
        </div>
        <div class="redirect-message">
    Redirecting to your dashboard in <strong><span id="countdown">5</span> seconds</strong>...
</div>

<script>
    let countdown = 10; // Countdown starting number
    const countdownElement = document.getElementById("countdown");

    // Update the countdown every second
    const interval = setInterval(() => {
        countdown -= 1;
        countdownElement.textContent = countdown;

        // Stop the countdown when it reaches zero
        if (countdown <= 0) {
            clearInterval(interval);
        }
    }, 1000);
</script>
    </div>
</body>
</html>
