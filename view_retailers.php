<?php
session_start();
include 'config.php';

// Get the logged-in user's company_id from the session
$logged_in_username = $_SESSION['username'];
$query = "SELECT company_id FROM users WHERE username = ?";
$stmt = $link->prepare($query);
$stmt->bind_param("s", $logged_in_username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $logged_in_company_id = $row['company_id'];
} else {
    die("Error: Unable to fetch company ID.");
}

$stmt->close();

// Fetch company name from the signup_users table using company_id
$company_name_query = "SELECT company_name FROM signup_users WHERE id = '$logged_in_company_id'";
$company_name_result = $link->query($company_name_query);
$company_name = "";
if ($company_name_result->num_rows > 0) {
    $company_name = $company_name_result->fetch_assoc()['company_name'];
}

// Fetch the end_date of the company from signup_users
$end_date = ""; // Default value
if ($logged_in_company_id) {
    $sql = "SELECT end_date FROM signup_users WHERE id = ?";
    $stmt = $link->prepare($sql);
    $stmt->bind_param("i", $logged_in_company_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $company = $result->fetch_assoc();
    $end_date = $company['end_date']; // Update the end_date
}

// Fetch retailers for the logged-in user's company

$search_term = isset($_GET['search']) ? '%' . $_GET['search'] . '%' : '%';
$sql = "SELECT * FROM retailers WHERE company_id = ? AND company_name LIKE ?";
$stmt = $link->prepare($sql);
$stmt->bind_param("is", $logged_in_company_id, $search_term);
$stmt->execute();
$result = $stmt->get_result();



?>

<!DOCTYPE html>
<html lang="en">
<head>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-SSV6H8B2BK"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-SSV6H8B2BK');
</script>
     <link rel="icon" href="media/logo.png" type="image/png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SolarEase </title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
   
    <style>
         body {
            font-family: 'Poppins', sans-serif;
            background-color: #F9FAFB;
            color: #333;
            margin-top: 110px;
            
        }

        .wrapper {
            width: 95%;
            margin: 40px auto;
            padding: 30px;
           
            
        }
        h2 {
            font-weight: 500;
            
        }
        .no-data {
            color: red;
            margin-top: 20px;
            font-weight: 500;
        }
        .form-group input {
            flex: 1;
            padding: 10px;
            border-radius: 6px;
            border: 1px solid #ccc;
            font-size: 14px;
        }
        .btn-info {
            background-color: #007bff;
            border: none;
        }
        
        .checkbox-group label {
            margin-right: 20px;
        }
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
        .btn {
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 500;
            padding: 8px 12px;
            transition: background-color 0.3s ease, transform 0.2s ease;
            margin: 0 5px;
        }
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
        
       .card-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); /* Responsive grid */
    gap: 15px; /* Even spacing between cards */
    padding: 0; /* Remove padding from the container */
    margin: 0; /* Remove unintended margins */
}

.card-link {
    text-decoration: none;
    color: inherit;
    margin: 0; /* Ensure no margin on individual card links */
    padding: 0; /* Ensure no padding on individual card links */
    display: block; /* Make the link occupy full card size */
}

.card {
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 15px;
    margin:0;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    height: 250px; /* Fixed height for all cards */
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.card:hover {
    transform: scale(1.02);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
}

.card-body {
    text-align: left;
    flex-grow: 1;
}

.card-title {
    font-size: 18px;
    font-weight: bold;
    margin-bottom: 10px;
}

.card-text {
    margin-bottom: 8px;
    font-size: 14px;
}

@media (max-width: 768px) {
    .card-container {
        justify-content: center; /* Center the cards on smaller screens */
    }
}

@media (min-width: 768px) and (max-width: 1200px) {
    .card-link {
        max-width: calc(50% - 15px); /* Two cards per row on medium screens */
    }
}
/* Base table styling */
.table {
    width: 100%;
    border-collapse: collapse;
    margin: 20px 0;
    font-size: 14px;
    text-align: center;
}

/* Responsive font sizes */
.table th, .table td {
    padding: 10px;
    font-size: calc(10px + 0.5vw);
}

/* Borders */
.table th, .table td {
    border: 1px solid #ddd;
}

.table th {
    background-color: #f4f4f4;
    font-weight: bold;
}

/* Links styling */
.table-link {
    text-decoration: none;
    color: #007bff;
}

.table-link:hover {
    text-decoration: underline;
}

/* Responsive wrapper for horizontal scrolling on smaller screens */
.table-responsive {
    overflow-x: auto;
}

/* Styling for no data message */
.no-data {
    text-align: center;
    font-size: calc(14px + 0.5vw);
    color: #666;
    margin: 20px 0;
}

/* Media queries for further adjustments */
@media screen and (max-width: 600px) {
    .table th, .table td {
        font-size: calc(10px + 1vw);
        padding: 5px;
    }
}


    </style>
</head>
<body>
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
        <a class="nav-link" href="inventory">Inventory</a>
        <a class="nav-link" href="view_customers">B2C</a>
        <a class="nav-link" href="view_retailers">B2B</a>
        <a class="nav-link" href="logout.php">Logout</a>
    </div>

    <div class="wrapper">
     
    <h2>Vendors </h2>
    <a href="add_retailer" 
   class="btn btn-primary" 
   <?php 
      // Check if end_date is null or before the current date
      if (empty($end_date) || strtotime($end_date) < time()) {
          echo 'disabled style="pointer-events: none; opacity: 0.6;"';
      } 
   ?>>
   Add Vendors
</a>
<br>
<br>
<!-- Search Form -->
        <form method="get" action="" class="form-inline mb-3">
            <input style="width:100%;" type="text" name="search" class="form-control mr-2" 
                placeholder="Search by company name" 
                value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                <br>
                <br>
                <br>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        
<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                
                <th>Company Name</th>
                <th>City</th>
                <th>Address</th>
                <th>Phone</th>
                <th>Contact Person</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        
                        <td><a href="order_detail_retailer?id=<?php echo $row['retailer_id']; ?>" class="table-link">
                                <?= htmlspecialchars($row['company_name']) ?>
                            </a></td>
                        <td><?= htmlspecialchars($row['city']) ?></td>
                        <td><?= htmlspecialchars($row['address']) ?></td>
                        <td><?= htmlspecialchars($row['phone']) ?></td>
                        <td><?= htmlspecialchars($row['contact_person_name']) ?></td>
                        <td><a href="edit_retailer?id=<?php echo $row['retailer_id']; ?>" class="btn btn-warning">Edit</a></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">No retailers found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</div>
</div>

<!-- Bootstrap and jQuery scripts -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>


    <script>
    const hamburger = document.querySelector('.hamburger');
    const mobileMenu = document.getElementById('mobile-menu');

    hamburger.addEventListener('click', () => {
        mobileMenu.style.display = mobileMenu.style.display === 'block' ? 'none' : 'block';
    });
</script>

</body>
</html>
<?php
$stmt->close();
$link->close();
?>
