<?php
// Include PHPMailer files
require 'path/to/PHPMailer/src/Exception.php';
require 'path/to/PHPMailer/src/PHPMailer.php';
require 'path/to/PHPMailer/src/SMTP.php';



// Create an instance of PHPMailer
$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';             // Set the SMTP server
    $mail->SMTPAuth = true;                     // Enable SMTP authentication
    $mail->Username = 'contact.solarease@gmail.com'; // Your Gmail address
    $mail->Password = 'SolarEase@2024';      // Your Gmail app password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Enable TLS encryption
    $mail->Port = 465;                          // SMTP port

    // Sender and recipient settings
    $mail->setFrom('contact.solarease@gmail.com', 'SolarEase');
    $mail->addAddress('vineetchopade542@gmail.com', 'Vineet Chopade'); // Recipient email

    // Email content
    $mail->isHTML(true);                        // Enable HTML format
    $mail->Subject = 'Test Email from SolarEase';
    $mail->Body    = '<p>Hello Vineet,</p><p>This is a test email from SolarEase.</p>';
    $mail->AltBody = 'Hello Vineet, This is a test email from SolarEase.'; // Plain text for non-HTML clients

    // Send the email
    $mail->send();
    echo 'Message has been sent successfully';
} catch (Exception $e) {
    echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
}
?>
