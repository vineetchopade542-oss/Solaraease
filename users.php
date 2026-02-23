<?php
session_start(); // Start the session

// Define allowed roles for this page (e.g., 'admin')
$allowed_roles = ['admin'];

// Check if the user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php"); // Redirect to login page if not logged in
    exit();
}

// Check if the user's role is allowed for this page
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
    echo '<div style="text-align: center;">
        <img src="media/error.png" alt="Restricted Access" />
      </div>';
    exit();
}

require_once 'config.php'; // Ensure DB connection is in config.php

// Initialize variables
$username = $password = $role = "";
$username_err = $password_err = $role_err = "";

// Fetch user_id from signup_users for the logged-in user's username
$user_id = null;
if (isset($_SESSION['username'])) {
    $sql = "SELECT id FROM signup_users WHERE username = ?";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $_SESSION['username']);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_bind_result($stmt, $user_id);
            mysqli_stmt_fetch($stmt);
        }
        mysqli_stmt_close($stmt);
    }
    if (!$user_id) {
        die("Error: Unable to retrieve user ID.");
    }
}

// Processing form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['register_user'])) {
        // Validate username
        if (empty(trim($_POST["username"]))) {
            $username_err = "Please enter a username.";
        } else {
            $sql = "SELECT id FROM users WHERE username = ?";
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, "s", $param_username);
                $param_username = trim($_POST["username"]);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_store_result($stmt);
                    if (mysqli_stmt_num_rows($stmt) == 1) {
                        $username_err = "This username is already taken.";
                    } else {
                        $username = trim($_POST["username"]);
                    }
                } else {
                    echo "Oops! Something went wrong. Please try again later.";
                }
                mysqli_stmt_close($stmt);
            }
        }

        // Validate password
        if (empty(trim($_POST["password"]))) {
            $password_err = "Please enter a password.";
        } else {
            $password = password_hash(trim($_POST["password"]), PASSWORD_DEFAULT);
        }

        // Validate role
        if (empty($_POST["role"])) {
            $role_err = "Please select a role.";
        } else {
            $role = $_POST["role"];
        }

        if (empty($username_err) && empty($password_err) && empty($role_err)) {
            // Insert the user along with the user_id from signup_users as company_id
            $sql = "INSERT INTO users (username, password, role, company_id) VALUES (?, ?, ?, ?)";
            if ($stmt = mysqli_prepare($link, $sql)) {
                mysqli_stmt_bind_param($stmt, "sssi", $username, $password, $role, $user_id);
                if (mysqli_stmt_execute($stmt)) {
                    header("location: users"); // Redirect after successful registration
                    exit();
                } else {
                    echo "Error: Unable to insert user. " . mysqli_error($link);
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            echo "Validation errors: $username_err $password_err $role_err";
        }
    }

    // Handle edit user role
    if (isset($_POST['edit_user'])) {
        $user_id = $_POST['user_id'];
        $new_role = $_POST['role'];
        $sql = "UPDATE users SET role = ? WHERE id = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "si", $new_role, $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        header("location: users");
        exit();
    }

    // Handle delete user
    if (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        $sql = "DELETE FROM users WHERE id = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        header("location: users");
        exit();
    }
}

// Fetch users for the logged-in user's company_id, filter by role ('electrician', 'fabricator')
$sql = "SELECT * FROM users WHERE company_id = ? ";
if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id); // Use logged-in user's id as company_id
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
    }
    mysqli_stmt_close($stmt);
}
$username = $_SESSION['username'];
// Fetch company name and logo from the signup_users table using company_id
$company_name_query = "SELECT company_name, logo FROM signup_users WHERE username = '$username'";
$company_name_result = $link->query($company_name_query);

$company_name = "";
$company_logo = "";

if ($company_name_result->num_rows > 0) {
    // Fetch both company_name and logo in one fetch
    $row = $company_name_result->fetch_assoc();
    $company_name = $row['company_name'];
    $company_logo = $row['logo']; // Assuming 'logo' is the column storing the logo file path or URL
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SolarEase </title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
             background-color: #F9FAFB;
            color: #333;
            padding: 10px;
            margin-top:80px;
        }

        .wrapper {
            width: 100%;
            margin: 0 auto;
            padding: 30px;
            
        }

        h2 {
            font-weight: 500;
            
        }

        .form-group {
            margin-bottom: 20px;
        }

        .btn {
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 500;
            padding: 10px 20px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .btn-primary {
            background-color: #007bff;
            color: white;
        }

        .table-wrapper {
            margin-top: 30px;
        }

        .table {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .btn-sm {
            padding: 5px 10px;
        }

        .btn-warning {
            background-color: #ffc107;
            color: white;
        }

        .btn-danger {
            background-color: #dc3545;
            color: white;
        }

        .btn-sm:hover {
            opacity: 0.9;
        }
        .assign-form {
    display: flex;
    align-items: center;  /* Vertically align the items in the center */
    gap: 10px;  /* Add a small gap between the dropdown and the button */
}
        .toggle-password { position: absolute; top: 50%; right: 10px; transform: translateY(-50%); cursor: pointer; }

/* Floating Navbar with Enhanced Styling */
        .navbar {
            background: hsla(0, 0%, 93%, 0.72); /* Semi-transparent grey */ /* Semi-transparent white background */
            backdrop-filter: blur(10px); /* Apply a blur effect */
            border-radius: 40px;
            padding: 15px 30px;
            position:fixed;
            top: 20px; /* Floating effect */
            left: 50%;
            transform: translateX(-50%);
            width: 95%;
            z-index: 1000;
        }


        .navbar-brand {
            font-size: 1.4rem;
            font-weight: bold;
            color: black;
            
        }

        .navbar-nav .nav-link {
            color: black;
            font-size: 1rem;
            font-weight: 400;
            margin-left: 10px;
            transition: background-color 0.5s ease;
            padding: 8px 25px;
            border-radius: 20px; /* Rounded nav links */
        }

        .nav-link:hover {
            background-color: rgba(0, 0, 0, 0.8); /* Semi-transparent black */
            color: white !important; /* White text */
        }
        .hamburger {
            display: none;
            font-size: 1.8rem;
            color: white;
        }

        .mobile-menu {
            display: none;
            background-color: white;
            text-color: black;
            padding: 20px;
            text-align: center;
        }

        .mobile-menu a {
            display: block;
            margin: 10px 0;
            color: black;
        }

        /* Responsive Styling */
        @media (max-width: 768px) {
            .navbar-nav {
                display: none;
            }

            .hamburger {
                display: block;
            }
        }
        
    </style>
    <script>
        function togglePasswordVisibility() {
            var passwordInput = document.getElementById("password");
            var toggleIcon = document.getElementById("togglePasswordIcon");
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                toggleIcon.classList.replace("fa-eye", "fa-eye-slash");
            } else {
                passwordInput.type = "password";
                toggleIcon.classList.replace("fa-eye-slash", "fa-eye");
            }
        }
    </script>
</head>
<body>
<script>
        function togglePasswordVisibility() {
            var passwordInput = document.getElementById("password");
            var toggleIcon = document.getElementById("togglePasswordIcon");
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                toggleIcon.classList.replace("fa-eye", "fa-eye-slash");
            } else {
                passwordInput.type = "password";
                toggleIcon.classList.replace("fa-eye-slash", "fa-eye");
            }
        }
    </script>

<nav class="navbar navbar-expand-lg">
    <div class="container d-flex justify-content-between align-items-center">
        <!-- Navbar Brand (Logo and Company Name) -->
        <a href="home">
            <div class="navbar-brand">
                <!-- Logo for Mobile -->
                <img src="media/logo.png" alt="Company Logo" class="d-lg-none" style="width: 40px; height: auto;">
                <!-- Company Name for Larger Screens -->
                <span class="d-none d-lg-inline"><?php echo htmlspecialchars(strtoupper($company_name)); ?></span>
            </div>
        </a>
        <!-- Navbar Links for Larger Screens -->
        <ul class="navbar-nav ml-auto d-none d-lg-flex">
            <li class="nav-item">
                <a class="nav-link" href="inventory">Inventory</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="view_customers">B2C</a>
            </li>
             <li class="nav-item">
                <a class="nav-link" href="view_retailers">B2B</a>
            </li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link" href="users">Users</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="dashboard">Account</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="payments">Plans</a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link" href="logout.php">Logout</a>
            </li>
        </ul>

        <!-- Hamburger Icon for Mobile -->
        <div class="hamburger d-lg-none">
            <i class="fas fa-bars"></i>
        </div>
    </div>
</nav>


   <!-- Mobile Menu -->
    <div class="mobile-menu d-lg-none" id="mobile-menu">
        <a class="nav-link" href="inventory">B2C</a>
        <a class="nav-link" href="view_customers">B2B</a>
        
        <a class="nav-link" href="logout.php">Logout</a>
    </div>

    <div class="wrapper">
        <h2>Register New User</h2>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $username; ?>">
                <span class="invalid-feedback"><?php echo $username_err; ?></span>
            </div>

            <div class="form-group">
                <label>Password 
                <span class="toggle-password" onclick="togglePasswordVisibility()">
                        <i id="togglePasswordIcon" class="fas fa-eye"></i>
                    </span>
                </label>
                <div class="input-group">
                    <input type="password" name="password" id="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                    
                </div>
                <span class="invalid-feedback"><?php echo $password_err; ?></span>
            </div>

            <div class="form-group">
                <label>Role</label>
                <select name="role" class="form-control <?php echo (!empty($role_err)) ? 'is-invalid' : ''; ?>">
                    <option value="">Select Role</option>
                   
                    
                    <option value="manager">Manager</option>
                    <option value="employee">Employee</option>
                    <option value="fabricator">Fabricator</option>
                    <option value="electrician">Electrician</option>
                </select>
                <span class="invalid-feedback"><?php echo $role_err; ?></span>
            </div>

            <div class="form-group">
                <input type="submit" name="register_user" class="btn btn-primary" value="Submit">
            </div>
        </form>
        <!-- Display Existing Users -->
        <div class="table-wrapper">
            <h3>Manage Existing Users</h3>
            <table class="table table-bordered" style="text-align:center;">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Edit Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                  <?php while ($row = mysqli_fetch_array($result)): ?>
    <tr>
        <td><?php echo $row['username']; ?></td>
        <td><?php echo $row['role']; ?></td>
        <td>
            <?php if ($row['role'] == 'admin'): ?>
               Admin Role Cannot Be Changed
            <?php else: ?>
                <form action="users.php" method="post">
                    <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                    <select name="role" class="form-control" style="display: inline-block; width: auto;">
                        <option value="manager" <?php if ($row['role'] == 'manager') echo 'selected'; ?>>Manager</option>
                        <option value="employee" <?php if ($row['role'] == 'employee') echo 'selected'; ?>>Employee</option>
                        <option value="fabricator" <?php if ($row['role'] == 'fabricator') echo 'selected'; ?>>Fabricator</option>
                        <option value="electrician" <?php if ($row['role'] == 'electrician') echo 'selected'; ?>>Electrician</option>
                        <option value="deactivated" <?php if ($row['role'] == 'deactivate') echo 'selected'; ?>>Deactivate</option>
                    </select>
                    <input type="submit" name="edit_user" value="Update Role" class="btn btn-sm btn-warning">
                </form>
            <?php endif; ?>
        </td>
        <td>
            <?php if ($row['role'] == 'admin'): ?>
               Admin cannot Be Deleted
            <?php else: ?>
                <form action="users.php" method="post">
                    <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                    <input type="submit" name="delete_user" value="Delete" class="btn btn-sm btn-danger">
                </form>
            <?php endif; ?>
        </td>
    </tr>
<?php endwhile; ?>


                </tbody>
            </table>
           
        </div>
    </div>
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
</body>
</html>
