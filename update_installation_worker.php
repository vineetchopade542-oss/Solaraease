<?php
// Include config file
require_once "config.php";

// Process the fabricator form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['fabricator_form'])) {
    $customer_id = $_POST['customer_id'];
    $structure_raised = isset($_POST['structure_raised']) ? 1 : 0;
    $panel_installed = isset($_POST['panel_installed']) ? 1 : 0;

    // Check if installation status for this customer already exists
    $check_query = "SELECT id FROM installation_status WHERE customer_id = ?";
    $stmt = mysqli_prepare($link, $check_query);
    mysqli_stmt_bind_param($stmt, 'i', $customer_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        // If record exists, update it
        $update_query = "UPDATE installation_status 
                         SET structure_raised = ?, panel_installed = ?, updated_at = NOW()
                         WHERE customer_id = ?";
        $update_stmt = mysqli_prepare($link, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'iii', $structure_raised, $panel_installed, $customer_id);
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);
    } else {
        // If no record exists, insert a new one
        $insert_query = "INSERT INTO installation_status (customer_id, structure_raised, panel_installed)
                         VALUES (?, ?, ?)";
        $insert_stmt = mysqli_prepare($link, $insert_query);
        mysqli_stmt_bind_param($insert_stmt, 'iii', $customer_id, $structure_raised, $panel_installed);
        mysqli_stmt_execute($insert_stmt);
        mysqli_stmt_close($insert_stmt);
    }

    // Redirect back to customer details page
    header("Location: order_detail_worker.php?id=" . $customer_id);
    exit();
}

// Process the electrician form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['electrician_form'])) {
    $customer_id = $_POST['customer_id'];
    $meter_installed = isset($_POST['meter_installed']) ? 1 : 0;
    $inverter_installed = isset($_POST['inverter_installed']) ? 1 : 0;

    // Check if installation status for this customer already exists
    $check_query = "SELECT id FROM installation_status WHERE customer_id = ?";
    $stmt = mysqli_prepare($link, $check_query);
    mysqli_stmt_bind_param($stmt, 'i', $customer_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        // If record exists, update it
        $update_query = "UPDATE installation_status 
                         SET meter_installed = ?, inverter_installed = ?, updated_at = NOW()
                         WHERE customer_id = ?";
        $update_stmt = mysqli_prepare($link, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'iii', $meter_installed, $inverter_installed, $customer_id);
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);
    } else {
        // If no record exists, insert a new one
        $insert_query = "INSERT INTO installation_status (customer_id, meter_installed, inverter_installed)
                         VALUES (?, ?, ?)";
        $insert_stmt = mysqli_prepare($link, $insert_query);
        mysqli_stmt_bind_param($insert_stmt, 'iii', $customer_id, $meter_installed, $inverter_installed);
        mysqli_stmt_execute($insert_stmt);
        mysqli_stmt_close($insert_stmt);
    }

    // Redirect back to customer details page
    header("Location: order_detail_worker.php?id=" . $customer_id);
    exit();
}

// Close the database connection

mysqli_close($link);
?>
