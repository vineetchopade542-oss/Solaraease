<?php
require_once "config.php";

if (isset($_GET['query'])) {
    $query = $_GET['query'];

    // Search for customers by name or phone
    $sql = "SELECT id, name, phone FROM customers WHERE name LIKE ? OR phone LIKE ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        $search_term = "%" . $query . "%";
        mysqli_stmt_bind_param($stmt, "ss", $search_term, $search_term);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $id, $name, $phone);

        $customers = [];
        while (mysqli_stmt_fetch($stmt)) {
            $customers[] = ["id" => $id, "name" => $name, "phone" => $phone];
        }

        mysqli_stmt_close($stmt);
        echo json_encode($customers); // Return the result as JSON
    }
}

mysqli_close($link);
