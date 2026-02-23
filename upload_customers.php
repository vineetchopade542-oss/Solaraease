<?php
session_start();

// Define allowed roles for this page (e.g., 'admin' and 'manager')
$allowed_roles = ['admin', 'manager']; // Adjust roles as needed

// Check if the user is logged in and has the required role
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: login.php");
    exit();
}

// Include database config
require_once "config.php";


use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

// Generate a sample Excel file for download
if (isset($_GET['action']) && $_GET['action'] === 'download_sample') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Set headers for the Excel sheet
    $sheet->setCellValue('A1', 'Name');
    $sheet->setCellValue('B1', 'Phone');
    $sheet->setCellValue('C1', 'Alternate Phone');
    $sheet->setCellValue('D1', 'Consumer Number');
    $sheet->setCellValue('E1', 'Required Capacity');
    $sheet->setCellValue('F1', 'City');
    $sheet->setCellValue('G1', 'Address');
    $sheet->setCellValue('H1', 'Email');
    $sheet->setCellValue('I1', 'Google Location');
    $sheet->setCellValue('J1', 'Old Meter Reading');

    // Set headers for download
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="sample_customers.xlsx"');
    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save('php://output');
    exit();
}

// Process the uploaded Excel file
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['customer_file'])) {
    $file = $_FILES['customer_file'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $filePath = $file['tmp_name'];

        try {
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            // Skip the header row (first row)
            $successCount = 0;
            $errorCount = 0;

            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                [$name, $phone, $alt_phone, $consumer_no, $required_capacity, $city, $address, $email, $google_location, $old_meter_reading] = array_map('trim', $row);

                // Basic validation
                if (empty($name) || !ctype_digit($phone)) {
                    $errorCount++;
                    continue;
                }

                // Insert into database
                $sql = "INSERT INTO customers (name, phone, alt_phone, consumer_no, required_capacity, city, address, email, google_location, old_meter_reading) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                if ($stmt = mysqli_prepare($link, $sql)) {
                    $email_param = empty($email) ? NULL : $email;
                    $google_location_param = empty($google_location) ? NULL : $google_location;
                    $old_meter_reading_param = empty($old_meter_reading) ? NULL : $old_meter_reading;

                    mysqli_stmt_bind_param($stmt, "ssssssssss", $name, $phone, $alt_phone, $consumer_no, $required_capacity, $city, $address, $email_param, $google_location_param, $old_meter_reading_param);

                    if (mysqli_stmt_execute($stmt)) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }

                    mysqli_stmt_close($stmt);
                }
            }

            $message = "Upload complete. Successfully added $successCount customers. Errors: $errorCount.";
        } catch (Exception $e) {
            $message = "Error processing file: " . $e->getMessage();
        }
    } else {
        $message = "File upload failed. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Upload Customers</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: auto;
        }
        .alert {
            margin-top: 20px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2 class="my-4">Upload Customers via Excel</h2>

    <!-- Message -->
    <?php if (!empty($message)): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <!-- File Upload Form -->
    <form action="add_customers.php" method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label for="customer_file">Choose Excel File</label>
            <input type="file" name="customer_file" id="customer_file" class="form-control" accept=".xlsx, .xls" required>
        </div>
        <button type="submit" class="btn btn-primary">Upload</button>
        <a href="upload_customers.php?action=download_sample" class="btn btn-secondary">Download Sample File</a>
    </form>
</div>
</body>
</html>
