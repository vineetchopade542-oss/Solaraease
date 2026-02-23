<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the phpqrcode library
require_once 'phpqrcode/qrlib.php';

// Check if UPI ID is provided
if (isset($_GET['upi_id']) && !empty($_GET['upi_id'])) {
    $upi_id = $_GET['upi_id'];

    // Define the media folder path
    $media_folder = 'media/';
    if (!is_dir($media_folder)) {
        mkdir($media_folder, 0755, true); // Create the folder if it doesn't exist
    }

    // Define the file name for the QR code
    $qr_file_name = $media_folder . 'qr_' . md5($upi_id) . '.png';

    // Check if the QR code already exists
    if (!file_exists($qr_file_name)) {
        // Generate and save the QR code
        QRcode::png($upi_id, $qr_file_name, QR_ECLEVEL_L, 10);
    }

    // Output the existing or newly generated QR code
    header('Content-Type: image/png');
    readfile($qr_file_name);
    exit();
} else {
    // Handle missing UPI ID
    echo "Error: UPI ID not provided.";
    exit();
}
