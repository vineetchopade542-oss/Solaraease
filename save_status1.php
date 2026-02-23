<?php
// Include the config.php file for the database connection
include('config.php');  // This will include the existing config file you provided

// Get customer_id and updated status from POST data
$customer_id = $_POST['customer_id'];

// Prepare columns to check for changes
$columns = [
    'site_visit', 'quotation_raised', 'advance_payment', 'name_change', 
    'address_change', 'load_change', 'mseb_application', 'national_portal', 
    'structure_raised', 'panel_installation', 'inverter_installation', 'meter_installation'
];

// Initialize arrays for columns and values
$updateColumns = [];
$updateValues = [];
$types = 'i'; // 'i' for customer_id (integer)

// Always include customer_id in the update query
$updateColumns[] = 'customer_id';
$updateValues[] = $customer_id;

// Check each task and prepare the update columns, values if they exist in POST data and have changed
foreach ($columns as $column) {
    if (isset($_POST[$column])) {
        $updateColumns[] = $column;
        $updateValues[] = $_POST[$column];
        $types .= 's'; // Assuming all columns are string type, update if necessary
    }
}

// Check if the record for the given customer_id already exists
$checkQuery = "SELECT customer_id FROM status WHERE customer_id = ?";
if ($stmt = $link->prepare($checkQuery)) {
    $stmt->bind_param('i', $customer_id); // Bind the customer_id for checking
    $stmt->execute();
    $stmt->store_result();

    // If a record exists, update the changed values
    if ($stmt->num_rows > 0) {
        // Prepare the update query for only the changed columns
        $updateSet = [];
        $updateParams = [];

        // Loop through each column to build the update query
        foreach ($columns as $index => $column) {
            if (isset($_POST[$column])) {
                $updateSet[] = "$column = ?";
                $updateParams[] = $_POST[$column];
            }
        }

        // If there are any updates, create the update statement
        if (count($updateSet) > 0) {
            $updateQuery = "UPDATE status SET " . implode(', ', $updateSet) . " WHERE customer_id = ?";
            if ($updateStmt = $link->prepare($updateQuery)) {
                // Bind the parameters for the query
                $updateParams[] = $customer_id;  // Append customer_id as the last parameter
                $updateStmt->bind_param(str_repeat('s', count($updateParams) - 1) . 'i', ...$updateParams); // Bind types
                $updateStmt->execute();
                $updateStmt->close();
            } else {
                echo "Error preparing update statement: " . $link->error;
            }
        }
    } else {
        // If no record exists, insert a new one (same as your original code)
        $insertQuery = "INSERT INTO status (" . implode(', ', $updateColumns) . ") 
                        VALUES (" . implode(', ', array_fill(0, count($updateValues), '?')) . ")";
        
        if ($insertStmt = $link->prepare($insertQuery)) {
            $insertStmt->bind_param($types, ...$updateValues); // Bind the parameters for the query
            $insertStmt->execute();
            $insertStmt->close();
        } else {
            echo "Error preparing insert statement: " . $link->error;
        }
    }
    $stmt->close();
}

// Redirect to the appropriate page after successful update
$user_role = $_SESSION['user_role'];

// Check the user role and redirect accordingly
if ($user_role === 'admin' || $user_role === 'manager') {
    header("Location: order_detail.php?id=" . urlencode($customer_id));
} elseif ($user_role === 'fabricator' || $user_role === 'electrician') {
    header("Location: order_detail_worker.php?id=" . urlencode($customer_id));
} else {
    // Optional: redirect to an error page or unauthorized access page
    header("Location: order_detail_worker.php?id=" . urlencode($customer_id));
}
exit; // Stop further script execution to ensure the redirect happens
?>
