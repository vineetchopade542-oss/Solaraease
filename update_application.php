<?php
session_start(); // Start the session

// Define allowed roles for this page (e.g., 'admin' and 'manager')
$allowed_roles = ['admin', 'manager']; // Adjust roles as needed

// Check if the user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php"); // Redirect to login page if not logged in
    exit();
}

// Check if the user's role is set in session and if it matches one of the allowed roles
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
    echo "Error, " . htmlspecialchars($_SESSION['role']) . "! You Dont have access to this page.";
    exit();
}


?>

<?php
// Include config file
require_once "config.php";

// Process the form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $customer_id = $_POST['customer_id'];
    $application_printed = isset($_POST['application_printed']) ? 1 : 0;
    $applied_national_portal = isset($_POST['applied_national_portal']) ? 1 : 0;
    $pm_surya_approved = isset($_POST['pm_surya_approved']) ? 1 : 0;
    $mseb_application = isset($_POST['mseb_application']) ? 1 : 0;
    $send_to_billing = isset($_POST['send_to_billing']) ? 1 : 0;

    // Check if application status for this customer already exists
    $check_query = "SELECT id FROM application_status WHERE customer_id = ?";
    $stmt = mysqli_prepare($link, $check_query);
    mysqli_stmt_bind_param($stmt, 'i', $customer_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        // If record exists, update it
        $update_query = "UPDATE application_status 
                         SET application_printed = ?, applied_national_portal = ?, pm_surya_approved = ?, mseb_application = ?, send_to_billing = ?, updated_at = NOW()
                         WHERE customer_id = ?";
        $update_stmt = mysqli_prepare($link, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'iiiiii', $application_printed, $applied_national_portal, $pm_surya_approved, $mseb_application, $send_to_billing, $customer_id);
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);
    } else {
        // If no record exists, insert a new one
        $insert_query = "INSERT INTO application_status (customer_id, application_printed, applied_national_portal, pm_surya_approved, mseb_application, send_to_billing)
                         VALUES (?, ?, ?, ?, ?, ?)";
        $insert_stmt = mysqli_prepare($link, $insert_query);
        mysqli_stmt_bind_param($insert_stmt, 'iiiiii', $customer_id, $application_printed, $applied_national_portal, $pm_surya_approved, $mseb_application, $send_to_billing);
        mysqli_stmt_execute($insert_stmt);
        mysqli_stmt_close($insert_stmt);
    }

    // Redirect back to customer details page
    header("Location: order_detail_customer.php?id=" . $customer_id);
    exit();
}

// Close the database connection
mysqli_stmt_close($stmt);
mysqli_close($link);
?>
