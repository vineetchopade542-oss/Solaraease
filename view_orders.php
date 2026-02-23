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
// Start session and include the database connection

require_once 'config.php'; // Ensure this includes your database connection

// Initialize variables for search and status filter
$search_query = '';
$selected_statuses = [];

// Fetch users with role 'Employee'
$user_query = "SELECT id, username FROM users WHERE role = 'Employee'";
$user_result = mysqli_query($link, $user_query);
$users = [];
while ($user_row = mysqli_fetch_assoc($user_result)) {
    $users[] = $user_row;
}

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the search input and status filter
    $search_query = isset($_POST["search_query"]) ? trim($_POST["search_query"]) : '';
    $selected_statuses = isset($_POST["status"]) ? $_POST["status"] : []; // Ensure it's always an array

    // Handle the "Assign To" action if it exists
    if (isset($_POST['assign_order'])) {
        $order_id = $_POST['order_id'];
        $assigned_to_id = $_POST['assigned_to']; // Get the user ID

        // Check if "None" is selected
        if (empty($assigned_to_id)) {
            // If "None" is selected, update assigned_to to NULL
            $assign_query = "UPDATE customers SET assigned_to = NULL WHERE id = ?";
            if ($stmt = mysqli_prepare($link, $assign_query)) {
                mysqli_stmt_bind_param($stmt, 'i', $order_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        } else {
            // Fetch the username associated with the assigned user ID
            $username_query = "SELECT username FROM users WHERE id = ?";
            if ($stmt = mysqli_prepare($link, $username_query)) {
                mysqli_stmt_bind_param($stmt, 'i', $assigned_to_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                if ($row = mysqli_fetch_assoc($result)) {
                    $assigned_to_username = $row['username']; // Get the username
                } else {
                    $assigned_to_username = null;
                }
                mysqli_stmt_close($stmt);
            }

            // Update the order to assign it to the selected user (using the username)
            if ($assigned_to_username) {
                $assign_query = "UPDATE customers SET assigned_to = ? WHERE id = ?";
                if ($stmt = mysqli_prepare($link, $assign_query)) {
                    mysqli_stmt_bind_param($stmt, 'si', $assigned_to_username, $order_id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}

// Prepare the SQL query with conditions
$sql = "SELECT c.id, c.name, c.phone, c.city, c.consumer_no, c.installation_status, c.assigned_to
        FROM customers c
        JOIN orders o ON o.customer_id = c.id";

// Add conditions for search and status filters
$conditions = []; // To store any conditions (WHERE clauses)

// Add search condition if the search query is provided
if (!empty($search_query)) {
    $conditions[] = "(c.name LIKE ? OR c.phone LIKE ? OR c.consumer_no LIKE ?)";
}

// Add status filter if multiple statuses are selected
if (!empty($selected_statuses)) {
    // Create placeholders for each selected status
    $status_placeholders = implode(',', array_fill(0, count($selected_statuses), '?'));
    $conditions[] = "c.installation_status IN ($status_placeholders)";
}

// Append conditions to the SQL query if any exist
if (!empty($conditions)) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

// Group by customer ID to ensure each customer is displayed only once
$sql .= " GROUP BY c.id";

// Prepare and execute the SQL query for the customer data
if ($stmt = mysqli_prepare($link, $sql)) {
    // Bind the search query parameters and status filters dynamically
    $params = [];
    $types = '';

    if (!empty($search_query)) {
        $search_query = "%$search_query%";
        $types .= 'sss';
        $params[] = &$search_query;
        $params[] = &$search_query;
        $params[] = &$search_query;
    }

    if (!empty($selected_statuses)) {
        foreach ($selected_statuses as $status) {
            $types .= 's';
            $params[] = &$status;
        }
    }

    // Bind the parameters dynamically
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    // Execute the statement
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    // If no search terms, just execute the default query
    $result = mysqli_query($link, $sql);
    if (!$result) {
        die("ERROR: Could not execute $sql. " . mysqli_error($link));
    }
}

// Count the number of orders for each status from customers whose IDs exist in the orders table
$status_counts = [];
$status_list = ["Pending", "Application in Process", "Application Approved", "Dispatched", "Installation in Progress", "Installation Complete"];
foreach ($status_list as $status) {
    $status_counts[$status] = 0;

    // Count customers by status who have orders
    $count_query = "SELECT COUNT(*) AS count FROM customers c
                    WHERE c.installation_status = ? AND EXISTS (SELECT 1 FROM orders o WHERE o.customer_id = c.id)";
    
    if ($count_stmt = mysqli_prepare($link, $count_query)) {
        mysqli_stmt_bind_param($count_stmt, 's', $status);
        mysqli_stmt_execute($count_stmt);
        $count_result = mysqli_stmt_get_result($count_stmt);
        $row = mysqli_fetch_assoc($count_result);
        $status_counts[$status] = $row['count'];
    }
}


// Initialize selected statuses
$selected_statuses = [];

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Store selected statuses in session
    $_SESSION['selected_statuses'] = $_POST['status'] ?? [];
}

// Retrieve selected statuses from session
if (isset($_SESSION['selected_statuses'])) {
    $selected_statuses = $_SESSION['selected_statuses'];
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
     <link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
    <title>SolarEase | Solar CRM</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f2f5;
            color: #333;
            padding-top: 50px;
            padding: 10px;
            margin-top:10px;
        }

        .wrapper {
            width: 100%;
            margin: 0 auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 25px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        h2 {
            font-weight: 500;
            color: #007bff;
        }

        .table {
            margin-top: 20px;
        }

        .table th, .table td {
            text-align: center;
            vertical-align: middle;
        }

        .btn {
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 500;
            padding: 10px 20px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .search-form {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            margin-bottom: 20px;
        }

        .search-form input {
            width: 300px;
            margin-right: 10px;
        }

        .btn-info {
            background-color: #007bff;
            color: white;
        }

        .checkbox-group {
            margin-bottom: 20px;
        }

        .checkbox-group label {
            margin-right: 20px;
        }

        .dropdown-assign {
            width: 150px; /* Set a fixed width for the dropdown */
            padding: 5px;
            border-radius: 5px;
            border: 1px solid #ccc;
            margin-right: 10px; /* Space between dropdown and button */
        }

        

        .btn-info {
            width: 80px; /* Consistent width for the button */
            padding: 5px 0; /* Adjust padding for a better fit */
        }
        /* Footer Styling */
        footer {
            
            color: Black;
            
            position: fixed;
            width: 100%;
            bottom: 0;
            text-align: center;
            font-size: 0.9rem;
        }

        footer a {
            color: white;
            text-decoration: underline;
        }

        footer a:hover {
            color: #00c6ff;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        
        <div>
            <h2>View Orders</h2>
            <div>
            <a href="index.php" class="btn btn-secondary">Back to Home</a>&nbsp
                <a href="add_orders.php" class="btn btn-primary">Add Orders</a>
                
            </div>
            <br>

            <!-- Search Form -->
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <div class="form-group">
                    <label for="search_query" class="sr-only">Search by Name, Phone, or Consumer Number</label>
                    <input type="text" name="search_query" class="form-control" placeholder="Search by Name, Phone, or Consumer Number" value="<?php echo htmlspecialchars($search_query); ?>">
                </div>

                <!-- Checkbox Group for Status Filter -->
                <div class="form-group checkbox-group">
                    <label for="status">Filter by Status:</label><br>
                    <label><input type="checkbox" name="status[]" value="Dispatched" <?php if (in_array("Dispatched", $selected_statuses)) echo "checked"; ?>> Dispatched (<?php echo $status_counts['Dispatched']; ?>)</label>
                    <label><input type="checkbox" name="status[]" value="Installation in Progress" <?php if (in_array("Installation in Progress", $selected_statuses)) echo "checked"; ?>> Installation in Progress (<?php echo $status_counts['Installation in Progress']; ?>)</label>
                    <label><input type="checkbox" name="status[]" value="Installation Complete" <?php if (in_array("Installation Complete", $selected_statuses)) echo "checked"; ?>> Installation Complete (<?php echo $status_counts['Installation Complete']; ?>)</label>
                </div>

                <button type="submit" class="btn btn-info">Search</button>
            </form>

            <!-- Customer Table -->
            <table class="table table-bordered">
                <thead class="thead-light">
                    <tr>
                        
                        <th>Name</th>
                        <th>Phone</th>
                        <th>City</th>
                        <th>Consumer No</th>
                        <th>Status</th>
                        <th>Assigned To</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                <td><?php echo htmlspecialchars($row['city']); ?></td>
                                <td><?php echo htmlspecialchars($row['consumer_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['installation_status']); ?></td>
                                
                                <td>
                                    <div class="assign-form">
                                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" >
                                            <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                                            <select name="assigned_to" class="dropdown-assign" >
                                                <option value="">None</option>
                                                <?php foreach ($users as $user): ?>
                                                    <option value="<?php echo $user['id']; ?>" <?php if ($row['assigned_to'] == $user['username']) echo 'selected'; ?>>
                                                        <?php echo htmlspecialchars($user['username']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" name="assign_order" class="btn btn-info">Assign</button>
                                        </form>
                                    </div>
                                </td>
                                <td>
                        <a href="order_detail.php?id=<?php echo urlencode($row['id']); ?>" class="btn btn-info " style="width: 80px; height: 40px; padding: 0; text-align: center; line-height: 40px;">View</a>
                    </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">No orders found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.3/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
