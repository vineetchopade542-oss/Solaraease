<?php
// Include Razorpay's API
require('razorpay-php/Razorpay.php');
use Razorpay\Api\Api;

$keyId = 'rzp_test_1RUureG9wXWVtg'; // Replace with your Razorpay Key ID
$secretKey = 'o5U6rnfjo42Ky7RhZFOeRaJN'; // Replace with your Razorpay Secret Key

$api = new Api($keyId, $secretKey);

// Get payment details from the client
$paymentId = $_POST['razorpay_payment_id'];
$orderId = $_POST['razorpay_order_id'];
$signature = $_POST['razorpay_signature'];

// Verify the payment signature
$attributes = array(
    'razorpay_order_id' => $orderId,
    'razorpay_payment_id' => $paymentId,
    'razorpay_signature' => $signature
);

try {
    $api->utility->verifyPaymentSignature($attributes);
    echo "Payment verified successfully!";
    // Process payment success (e.g., save payment details to the database)
} catch (Exception $e) {
    echo "Payment verification failed!";
    // Handle payment failure
}
?>
