<?php
// Include the database connection
require_once('config.php'); 

// Check if the required data is passed
if (isset($_POST['payment_plan']) && isset($_POST['username'])) {
    $payment_plan = $_POST['payment_plan'];  // Payment plan selected (1, 3, 6, 12)
    $username = $_POST['username'];  // Logged-in username

    // Calculate the current date and the new end date based on the plan
    $start_date = date('Y-m-d H:i:s');  // Current date and time
    $end_date = date('Y-m-d H:i:s', strtotime("+$payment_plan months"));  // Add months based on selected plan

    // Set the status as 'active'
    $status = 'active';

    // Prepare the SQL query to check the current end_date
    $check_query = "SELECT end_date FROM signup_users WHERE username = ?";
    $check_stmt = $link->prepare($check_query);
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_stmt->store_result();
    $check_stmt->bind_result($current_end_date);
    
    if ($check_stmt->fetch()) {
        // Compare the current end_date with the new end_date
        if (strtotime($current_end_date) > strtotime($start_date)) {
            // If the current end_date is later than the current date, update the new end_date based on it
            $new_end_date = date('Y-m-d H:i:s', strtotime("+$payment_plan months", strtotime($current_end_date)));
        } else {
            // Otherwise, use the calculated new end_date
            $new_end_date = $end_date;
        }

        // Prepare the SQL query to update the user's subscription details
        $update_query = "UPDATE signup_users SET start_date = ?, end_date = ?, status = ? WHERE username = ?";
        $update_stmt = $link->prepare($update_query);
        $update_stmt->bind_param("ssss", $start_date, $new_end_date, $status, $username);
        
        // Execute the query and check if the update was successful
        if ($update_stmt->execute()) {
            echo "Subscription updated successfully.";
        } else {
            echo "Error updating subscription.";
        }

        $update_stmt->close();
    } else {
        echo "User not found.";
    }

    $check_stmt->close();
} else {
    echo "Required data not provided.";
}
?>
