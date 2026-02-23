<?php
// Include Razorpay's API
require('razorpay-php/Razorpay.php');
use Razorpay\Api\Api;

$keyId = 'rzp_test_1RUureG9wXWVtg'; // Replace with your Razorpay Key ID
$secretKey = 'o5U6rnfjo42Ky7RhZFOeRaJN'; // Replace with your Razorpay Secret Key

$api = new Api($keyId, $secretKey);

// You can create a basic API call that doesn’t define an order ID or amount upfront
// Razorpay will generate these for you in the next step during the payment flow.


?>
