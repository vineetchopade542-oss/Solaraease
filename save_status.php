<?php
// Include the config.php file for the database connection
include('config.php');  // This will include the existing config file you provided

// Get customer_id and updated status from POST data
$customer_id = $_POST['customer_id'];

// Prepare columns to insert based on which dropdown was submitted
$columns = [
    'site_visit', 'quotation_raised', 'advance_payment', 'name_change', 
    'address_change', 'load_change', 'mseb_application', 'national_portal', 
    'structure_raised', 'panel_installation', 'inverter_installation', 'meter_installation'
];

// Initialize an array to store columns and values for the insert
$insertColumns = [];
$insertValues = [];
$types = 'i'; // 'i' for the customer_id (integer)

// Always include customer_id in the insert query
$insertColumns[] = 'customer_id';
$insertValues[] = $customer_id;

// Check each task and prepare the insert columns, values if they exist in POST data
foreach ($columns as $column) {
    if (isset($_POST[$column])) {
        $insertColumns[] = $column;
        $insertValues[] = $_POST[$column];
        $types .= 's'; // Assuming all columns are string type, update if necessary
    }
}

// First, check if the record for the given customer_id already exists
$checkQuery = "SELECT customer_id FROM status WHERE customer_id = ?";
if ($stmt = $link->prepare($checkQuery)) {
    $stmt->bind_param('i', $customer_id); // Bind the customer_id for checking
    $stmt->execute();
    $stmt->store_result();

    // If a record exists, delete it
    if ($stmt->num_rows > 0) {
        // Delete the old record
        $deleteQuery = "DELETE FROM status WHERE customer_id = ?";
        if ($deleteStmt = $link->prepare($deleteQuery)) {
            $deleteStmt->bind_param('i', $customer_id); // Bind the customer_id to delete
            $deleteStmt->execute();
            $deleteStmt->close();
        } else {
            echo "Error preparing delete statement: " . $link->error;
        }
    }
    $stmt->close();

    // Now insert the new record (whether it was deleted or not)
    $insertQuery = "INSERT INTO status (" . implode(', ', $insertColumns) . ") 
                    VALUES (" . implode(', ', array_fill(0, count($insertValues), '?')) . ")";

    // Prepare the insert statement
    if ($insertStmt = $link->prepare($insertQuery)) {
        // Ensure types match the parameters passed
        $insertStmt->bind_param($types, ...$insertValues); // Bind the parameters for the query
        $insertStmt->execute();
        $insertStmt->close();
    } else {
        echo "Error preparing insert statement: " . $link->error;
    }
}

// Redirect to test.php with customer_id as a URL parameter after successful insert
$user_role = $_SESSION['user_role'];


// Check the user role and redirect accordingly
if ($user_role === 'admin' || $user_role === 'manager') {
    header("Location: order_detail.php?id=" . urlencode($customer_id));
} elseif ($user_role === 'fabricator' || $user_role === 'electrician') {
    header("Location: order_detail_worker.php?id=" . urlencode($customer_id));
} else {
    // Optional: redirect to an error page or unauthorized access page
    header("Location: order_detail.php?id=" . urlencode($customer_id));
}
exit; // Stop further script execution to ensure the redirect happens
?>

