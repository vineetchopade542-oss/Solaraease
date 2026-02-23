<?php
require config.php; // Include your database connection file

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $startDate = $input['startDate'] ?? null;
    $endDate = $input['endDate'] ?? null;

    if (!$startDate || !$endDate) {
        echo json_encode(['success' => false, 'message' => 'Invalid date range.']);
        exit;
    }

    $company_id = $_SESSION['company_id']; // Assuming company_id is in session

    // Fetch sales stats for the selected date range
    $query = "SELECT COUNT(*) AS count, DATE(inward_date) AS date 
              FROM products 
              WHERE company_id = ? AND DATE(inward_date) BETWEEN ? AND ? 
              GROUP BY DATE(inward_date)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('sss', $company_id, $startDate, $endDate);
    $stmt->execute();
    $result = $stmt->get_result();

    $salesStats = [];
    while ($row = $result->fetch_assoc()) {
        $salesStats[$row['date']] = $row['count'];
    }

    echo json_encode(['success' => true, 'salesStats' => $salesStats]);
    exit;
}
?>
