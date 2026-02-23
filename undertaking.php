<?php
include 'config.php'; // Database connection using mysqli

// Check if 'id' is set in the URL query string
if (isset($_GET['id'])) {
    $pv_modules = "";
    $customer_id = intval($_GET['id']); // Fetch the customer ID and convert it to an integer

    // SQL query to fetch customer details: name, address, and required_capacity
    $sql = "SELECT name, address, required_capacity FROM customers WHERE id = ?"; // Use a parameter placeholder for mysqli

    // Prepare the SQL statement for customer details
    $stmt = $link->prepare($sql);

    // Bind the parameter (integer) for customer_id
    $stmt->bind_param("i", $customer_id);

    // Execute the statement
    $stmt->execute();

    // Fetch the result
    $result = $stmt->get_result();
    $customer = $result->fetch_assoc(); // Get customer details

    // Check if customer is found
    if ($customer === null) {
        die("Customer not found for the given ID.");
    }

    // Close the statement for customer data
    $stmt->close();

    // Now fetch the product details (PV Module Capacity, Serial Numbers, and Company Name) for the specified customer_id
    // Fetching PV Module Capacity, serial numbers, and company_name
    $product_sql = "
        SELECT p.capacity AS pv_module_capacity, o.product_serial, o.order_date, p.company_name AS pv_module_make
        FROM orders o
        JOIN products p ON o.product_serial = p.serial_number
        WHERE o.customer_id = ? AND p.product_type = 'Solar Panels'";

    // Prepare the SQL statement for fetching product details
    $product_stmt = $link->prepare($product_sql);

    // Bind the parameter (integer) for customer_id
    $product_stmt->bind_param("i", $customer_id);

    // Execute the statement
    $product_stmt->execute();

    // Fetch the product result
    $product_result = $product_stmt->get_result();
    
    

    // Store the fetched data in an array for later use
    $pv_modules = [];
    while ($row = $product_result->fetch_assoc()) {
        $pv_modules[] = $row;
    }

    // Close the statement for product data
    $product_stmt->close();

} else {
    die("Customer ID not found in the query string.");
}

// Fetch the logged-in user's company_id from the users table
session_start(); // Start the session
   
    if (isset($_SESSION['username'])) {
        $logged_in_username = $_SESSION['username'];
        
        // Fetch the logged-in user's company_id from the users table
        $company_query = "SELECT company_id FROM users WHERE username = ?";
        $company_stmt = mysqli_prepare($link, $company_query);
        mysqli_stmt_bind_param($company_stmt, 's', $logged_in_username);
        mysqli_stmt_execute($company_stmt);
        $company_result = mysqli_stmt_get_result($company_stmt);
        $company_data = mysqli_fetch_assoc($company_result);
        
        // Check if company_id is found
        if ($company_data) {
            $company_id = $company_data['company_id'];

            // Fetch company details from the database
$company_query = "SELECT owner_name, company_name, company_address1, company_address2, company_address3, company_city, company_state, company_phone, gst_no ,email,logo,bank_account_name,bank_name,bank_account_number,bank_branch,bank_IFSC FROM signup_users WHERE id = ?";
$stmt = mysqli_prepare($link, $company_query);
mysqli_stmt_bind_param($stmt, 'i', $company_id);  // Assuming $company_id is the ID of the company
mysqli_stmt_execute($stmt);
$company_result = mysqli_stmt_get_result($stmt);
$company_data = mysqli_fetch_assoc($company_result);

// Check if data exists
if ($company_data) {
    $owner_name= $company_data['owner_name'];
    $company_name= $company_data['company_name'];
    $address1 = $company_data['company_address1'];
    $address2 = $company_data['company_address2'];
    $address3 = $company_data['company_address3'];
    $city = $company_data['company_city'];
    $state = $company_data['company_state'];
    $phone = $company_data['company_phone'];
    $gstin = $company_data['gst_no'];
    $mail = $company_data['email'];
    
    $logo = $company_data['logo'];
    $bankaccount = $company_data['bank_account_name'];
    $bankaccountno = $company_data['bank_account_number'];
    $bankname = $company_data['bank_name'];
    $bankbranch = $company_data['bank_branch'];
    $bankIFSC = $company_data['bank_IFSC'];
    
} else {
    // Handle no data found (optional)
    $address = $city = $state = $phone = $gstin = 'Data not available';
}

            
           
        } else {
            echo "Company ID not found for the logged-in user.";
        }
    } else {
        echo "User not logged in.";
    }


// Export file as a Word Document
header("Content-type: application/vnd.ms-word");
header("Content-Disposition: attachment;Filename={$customer['name']}_undertaking.doc");
echo "<html>";
echo "<meta http-equiv=\"Content-Type\" content=\"text/html; charset=Windows-1252\">";
echo "<body>";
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SolarEase | Solar CRM</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            
            line-height: 1.6;
            
        }

        @page {
            size: A4;
            
        }

        h3 {
            text-align: center;
        }

        p {
            margin-bottom: 15px;
            text-align: justify;
            
        }

        .signature {
            margin-top: 30px;
            text-align: right;
        }

        .signature p {
            margin: 5px 0;
        }

        .signature p a {
            color: blue;
            text-decoration: none;
        }
    </style>
</head>
<body>

    <h3>Undertaking/Self-Declaration for Domestic Content Requirement Fulfillment</h3>
    <br>
    
    <!-- Display the fetched customer data -->
    <p>This is to certify that <strong> <?php echo $company_name; ?> </strong> has installed a <strong ><?php echo $customer['required_capacity']; ?> KW </strong> Grid Connected Rooftop Solar PV Power Plant for <strong><?php echo $customer['name']; ?></strong> at <strong> <?php echo $customer['address']; ?> </strong>under sanction number _____________________________________ dated <b> <?php echo $pv_modules[0]['order_date']; ?> </b> issued by <b> MSEDCL</b> . </p>

    <p> 2. It is hereby undertaken that the PV modules installed for the above-mentioned project are domestically manufactured using domestically manufactured solar cells. The details of installed PV Modules are as follows:</p>
    
    <!-- Display the panel details -->
    <ul>
        <!-- Display PV Module Capacity from the fetched data -->
        <li>PV Module Capacity:<b> <?php echo $pv_modules[0]['pv_module_capacity']; ?> </b>WP</li>
        
        <!-- Display Number of PV Modules -->
        <li>Number of PV Modules: <b> <?php echo count($pv_modules); ?> </b> NOS</li>
        
       <!-- Display all Serial Numbers -->
<li>Sr No of PV Module:<br>
    <b>
        <?php
        $counter = 0; // Initialize a counter
        foreach ($pv_modules as $module):
            // Display the serial number
            echo htmlspecialchars($module['product_serial']);
            
            $counter++;

            // Add a comma after the serial number, except for the last in the row
            if ($counter % 3 != 0 && $counter != count($pv_modules)) {
                echo ', ';
            }

            // Add a line break after every 3 serial numbers
            if ($counter % 3 == 0) {
                echo '<br>';
            }
        endforeach;
        ?>
    </b>
</li>



        <!-- Display PV Module Make (Company Name) -->
        <li>PV Module Make: <b> <?php echo $pv_modules[0]['pv_module_make']; ?> </b> </li>
        <li>Cell Manufacturers Name: M/S <b> <?php echo $pv_modules[0]['pv_module_make']; ?> </b> </li>
        <li>Cell GST Invoice No: ____________________</li>
    </ul>

    <p>3. The above undertaking is based on the certificate issued by PV Module manufacturer/supplier while supplying the above-mentioned order.</p>

    <p>4. <b>I,<?php echo $owner_name; ?>,</b> on behalf of <b><?php echo $company_name; ?>,</b> further declare that the information given above is true and correct and nothing has been concealed therein. If anything is found incorrect at any stage, then the due Central Financial Assistance (CFA) that I have not charged from the consumer can be withheld, and appropriate action may be taken against me and my company for wrong declaration. Supporting documents and proof of the above information will be provided as and when requested by MNRE.</p>
    


    <br>
    <br>
    <br>
    <br>
    <br>

    <div class="signature">
    <!-- Display the signature image -->
    
    
   
    <p class="signature"><?php echo $company_name; ?></p>
    <p class="signature">Name: <?php echo $owner_name; ?></p>
    
    <p class="signature">Phone: <?php echo $phone; ?></p>
    <p class="signature">Email: <?php echo $company_data['email']; ?></p>
</div>


</body>
</html>
