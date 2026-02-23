<?php
include 'config.php';

// Get the start and end date from the POST request
$start_date = $_POST['start_date'];
$end_date = $_POST['end_date'];

// Format dates to MySQL format
$start_date = date('Y-m-d', strtotime($start_date));
$end_date = date('Y-m-d', strtotime($end_date));

// Query the database for sales data within the date range
$query = "SELECT COUNT(*) AS count FROM products WHERE company_id = ? AND inward_date BETWEEN ? AND ?";
$stmt = $link->prepare($query);
$stmt->bind_param('iss', $company_id, $start_date, $end_date);
$stmt->execute();
$result = $stmt->get_result();
$sales_count = $result->fetch_assoc()['count'];

// Return the data as JSON
echo json_encode(['sales' => $sales_count]);
?>
