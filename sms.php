<?php
require __DIR__ . '/twilio/src/Twilio/autoload.php';
// Include Twilio base and client classes
require_once 'twilio/src/Twilio/Http/Client.php';
require_once 'twilio/src/Twilio/Http/CurlClient.php';
require_once 'twilio/src/Twilio/Rest/Client.php';

// Add the namespace for the Twilio Client
use Twilio\Rest\Client;

// Twilio credentials from your Twilio Console
$account_sid = 'AC8e840ece3c7a44df21db744377aab179';
$auth_token = '981cead47625b70bbfbfed54223711ba';
$twilio_phone_number = '+12132141795';

// Customer's phone number
$customer_phone_number = '+919850259921';

// Message to be sent
$message_body = "Hello! Your order has been updated. Please check your dashboard for details.";

// Initialize the Twilio Client
$client = new Client($account_sid, $auth_token);

try {
    // Send the SMS
    $message = $client->messages->create(
        $customer_phone_number, // To phone number
        [
            'from' => $twilio_phone_number, // From Twilio number
            'body' => $message_body         // Message content
        ]
    );

    echo "Message sent successfully to $customer_phone_number with SID: " . $message->sid;
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
