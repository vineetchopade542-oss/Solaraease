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
// Include config file
require_once "config.php";

// Check if the 'id' (customer ID) and 'date' parameters are set in the URL
if (isset($_GET['id']) && isset($_GET['date'])) {
    $customer_id = $_GET['id']; // Fetch the customer ID from the URL
    $order_date = $_GET['date']; // Fetch the order date from the URL

    // Optionally, you can sanitize these values to avoid any issues with special characters or security concerns
    $customer_id = intval($customer_id); // Ensure it's an integer (assuming customer_id is an integer)
    $order_date = htmlspecialchars($order_date); // Sanitize the date value to prevent XSS attacks

    
       // Fetch customer details
    $customer_query = "SELECT * FROM retailers WHERE retailer_id = ?";
    $stmt = mysqli_prepare($link, $customer_query);
    mysqli_stmt_bind_param($stmt, 'i', $customer_id);
    mysqli_stmt_execute($stmt);
    $customer_result = mysqli_stmt_get_result($stmt);
    $customer_data = mysqli_fetch_assoc($customer_result);

    // Fetch order details for the customer
    $order_query = "SELECT o.product_serial, o.order_date, p.product_type, p.company_name, p.capacity
                    FROM orders o
                    JOIN products p ON o.product_serial = p.serial_number
                    WHERE o.retailer_id = ?  AND o.order_date = ?";
    $order_stmt = mysqli_prepare($link, $order_query);
    mysqli_stmt_bind_param($order_stmt, 'is', $customer_id, $order_date);
    mysqli_stmt_execute($order_stmt);
    $order_result = mysqli_stmt_get_result($order_stmt);

    // Check if there are results
    $order_date = null;
    if (mysqli_num_rows($order_result) > 0) {
        // Fetch the first row to get the order_date
        $row = mysqli_fetch_assoc($order_result);
        $order_date = $row['order_date'];  // Get the order date
        // Rewind the result set to loop through the rows again
        mysqli_data_seek($order_result, 0);
    }

    // Fetch data from new_products_sale (only product_name and quantity)
    $new_products_query = "SELECT product_name, quantity FROM new_product_sale WHERE customer_id = ?";
    $new_products_stmt = mysqli_prepare($link, $new_products_query);
    mysqli_stmt_bind_param($new_products_stmt, 'i', $customer_id);
    mysqli_stmt_execute($new_products_stmt);
    $new_products_result = mysqli_stmt_get_result($new_products_stmt);

    // Fetch the logged-in user's company_id from the users table
    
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
$company_query = "SELECT company_name, company_address1, company_address2, company_address3, company_city, company_state, company_phone, gst_no ,email,logo FROM signup_users WHERE id = ?";
$stmt = mysqli_prepare($link, $company_query);
mysqli_stmt_bind_param($stmt, 'i', $company_id);  // Assuming $company_id is the ID of the company
mysqli_stmt_execute($stmt);
$company_result = mysqli_stmt_get_result($stmt);
$company_data = mysqli_fetch_assoc($company_result);

// Check if data exists
if ($company_data) {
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

} else {
    header("Location: view_customers.php");
    exit();
}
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.9.3/html2pdf.bundle.min.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f2f5;
            font-size: 16px;
        }

        .wrapper {
            width: 200mm;
            margin: 0 auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 15px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1); /* Enhanced shadow for modern look */
        }

        .header {
            text-align: center;
            margin-bottom: 10px;
        }

        h3 {
            margin-bottom: 0;
            color: #007bff;
            font-size: 16px;
        }

        .date {
            text-align: right;
            margin-top: -10px;
            
            font-size: 14px;
        }

        /* Modern Card Design */
        .card {
            background-color: #ffffff;
            border: none;
            padding: 10px; /* Increased padding for better spacing */
            border-radius: 12px; /* More rounded corners for modern look */
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1); /* Soft shadow */
            margin-bottom: 5px; /* Slightly more space between cards */
        }

        .card h5 {
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .table th, .table td {
            vertical-align: middle;
            padding: 3px;
            font-size: 14px;
        }

        /* Table Borders */
        .table-bordered th, .table-bordered td {
            border: 1px solid ;
        }

        /* Modern Button Design */
        .btn {
            border-radius: 30px;
            font-size: 0.875rem;
            padding: 10px 20px; /* Slightly more padding for a modern button */
            
            border: none;
            color: white;
            transition: background-color 0.3s ease; /* Smooth hover effect */
        }

        .btn:hover {
            background-color: #0056b3;
        }
        /* Footer */
        .invoice-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
            color: #6c757d;
        }

    </style>
    </head>
    <body>

    <div id="content">
    <div class="wrapper">
    
    
    

    
   <h5 style="text-align: center;"><strong>Delivery Note</strong></h5>
    
    <div class="date">
    <div class="card">
     <?php if ($order_date): ?>
        <p><strong>Date: </strong><?php echo htmlspecialchars($order_date); ?></p>
    <?php else: ?>
        <p>N.A</p>
    <?php endif; ?>
    </div>
    </div>


    <?php if ($customer_data): ?>
    <div class="card">
    <table border="1"  class="table table-bordered">
        <tr>
            <!-- Left side: "To" customer details -->
            <td style="width: 50%; vertical-align: top;">
                <strong>To</strong><br>
                <p><strong><?php echo htmlspecialchars($customer_data['company_name']); ?></strong><br>
                <?php echo htmlspecialchars($customer_data['address']); ?><br>
                
                <strong>Phone:</strong> <?php echo htmlspecialchars($customer_data['phone']); ?><br>
                
                
                </p>
                

                

                
                

                
                
                
                
            </td>

            <!-- Right side: "From" Jindal Renewable Solutions -->
           
    <td style="width: 50%; vertical-align: top;">
                <strong>From</strong><br>
    <?php echo $company_name; ?><br>
    <?php echo $address1; ?><br>
    <?php echo $address2; ?><br>
    
    <b>City:</b><?php echo $city; ?><br>
    <b>State:</b> <?php echo $state; ?><br>
    <b>Phone:</b> <?php echo $phone; ?><br>
    <b>GSTIN/UIN:</b> <?php echo $gstin; ?><br>
    
</td>

        </tr>
    </table>
    </div>
<?php endif; ?>


<h5 style="text-align: center;"><strong>Bill of Material</strong></h5>
    
    <?php if (mysqli_num_rows($order_result) > 0): ?>
        <div class="card">
       
   <?php
// Create an associative array to group products by product type
$groupedProducts = [];

// Fetch all rows into the associative array
while ($order_row = mysqli_fetch_assoc($order_result)) {
    $productType = $order_row['product_type'];
    if (!isset($groupedProducts[$productType])) {
        $groupedProducts[$productType] = [
            'count' => 0,
            'serials' => [],
            'company_name' => $order_row['company_name'],
            'capacity' => $order_row['capacity']
        ];
    }
    $groupedProducts[$productType]['count']++;
    $groupedProducts[$productType]['serials'][] = $order_row['product_serial'];
}

$serialNumber = 1; // Initialize serial number
?>
<p><strong>Solar PV Modules / Grid Tie Inverter :</strong></p>
<table class="table table-bordered">
    <thead class="thead-light">
        <tr>
            <th>Sr.No</th> <!-- Serial Number Column Header -->
            <th>Product Serial</th>
            <th>Product </th>
            <th>Count</th> <!-- New Count Column Header -->
            <th>Manufacturer</th>
            <th>Capacity(kW/Wh)</th>
            
        </tr>
    </thead>
    <tbody>
        <?php
        // Loop through the grouped products
        foreach ($groupedProducts as $productType => $productData):
            $serialNumbers = implode(', ', $productData['serials']); // Combine serial numbers into a string
        ?>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Display and increment serial number -->
                <td><?php echo $serialNumbers; ?></td>
                <td><?php echo htmlspecialchars($productType); ?></td>
                <td><?php echo $productData['count']; ?></td> <!-- Display the count of products for this type -->
                <td><?php echo htmlspecialchars($productData['company_name']); ?></td>
                <td><?php echo htmlspecialchars($productData['capacity']); ?></td>
                
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>





        </div>
        
<div class="card">
         <?php if (mysqli_num_rows($new_products_result) > 0): ?>
       <p><strong>Other Items :</strong></p>
    <table class="table table-bordered">
        <thead class="thead-light">
            <tr>
                <th>Sr.No</th> <!-- Serial Number Column Header -->
                <th>Product</th>
                <th>Quantity</th>
                
            </tr>
        </thead>
        <tbody>
            <?php 
            $serialNumber = 1; // Initialize serial number
            while ($new_product_row = mysqli_fetch_assoc($new_products_result)): ?>
                <tr>
                    <td><?php echo $serialNumber++; ?></td> <!-- Display and increment serial number -->
                    <td><?php echo htmlspecialchars($new_product_row['product_name']); ?></td>
                    <td><?php echo htmlspecialchars($new_product_row['quantity']); ?></td>
                    
                </tr>

                

            <?php endwhile; ?>
        </tbody>
    </table>

<?php endif; ?>
</div>
        <?php else: ?>
        <p>No orders found for this customer.</p>
        <?php endif; ?>
       
 <div class="card">     
 <p> &nbsp  &nbsp   &nbsp  &nbsp   &nbsp   &nbsp  The above material has been delivered to <strong><?php echo htmlspecialchars($customer_data['company_name']); ?></strong> at -
<strong><?php echo htmlspecialchars($customer_data['address']); ?></strong> . The above bill of material is a part of Solar Power Generating system and is billed under
Supply of Solar Power Generating System.  
</p>
<br>
<br>
<br>
<br>


<table style="width: 100%;">
<tr>
        <td style="text-align: left;"></td>
        <td style="text-align: right;"><img src=""  width="200px;" height="optional-height">
</td>
    </tr>
 <tr>
        <td style="text-align: left;">Customer Signature</td>
        <td style="text-align: right;">Authorized Signature</td>
    </tr>
    <tr>
        
        <td style="text-align: left;"><h5><?php echo htmlspecialchars($customer_data['company_name']); ?></h5></td>
        <td style="text-align: right;"><h5><?php echo $company_name; ?></h5></td>
    </tr>
</table>

 </div>     



<div class="invoice-footer">
            <p>Thank you for choosing <?php echo $company_name; ?>!.</p>
        </div>

     </div>
    
    
    
</div>

<div class="wrapper" style="display: flex; align-items: center; gap: 10px;">
    <!-- Download PDF button -->
    <button id="download-btn" class="btn btn-primary">Download PDF</button>

    <!-- Form to delete orders -->
    <form action="delete_order_retailer.php" method="post" onsubmit="return confirm('Are you sure you want to remove these Serial Numbers?');" style="margin: 0;">
        <!-- Hidden inputs to pass values -->
        <input type="hidden" name="serial" value="<?php echo htmlspecialchars($serialNumbers); ?>">
        <input type="hidden" name="customer_id" value="<?php echo htmlspecialchars($customer_id); ?>">
        
        <!-- Remove All button -->
        <button type="submit" class="btn btn-danger" ">Delete Order</button>
    </form>
</div>




<script>
    // Get the customer's name from PHP and format it for the filename
    const customerName = <?php echo json_encode(htmlspecialchars($customer_data['company_name'])); ?>;
    const formattedName = customerName.replace(/\s+/g, '_'); // Replace spaces with underscores
    const companyname = <?php echo json_encode($company_name); ?>;
    const companyaddress1 = <?php echo json_encode($address1); ?>;
    const companyaddress2 = <?php echo json_encode($address2); ?>;
    const companyaddress3 = <?php echo json_encode($address3); ?>;
    const companycity = <?php echo json_encode($city); ?>;
    const companystate = <?php echo json_encode($state); ?>;
    const companyphone = <?php echo json_encode($phone); ?>;
    const companymail = <?php echo json_encode($mail); ?>;
    const logo = <?php echo json_encode($logo); ?>;
    document.getElementById('download-btn').addEventListener('click', function () {
        var element = document.getElementById('content');

        var opt = {
            filename: `${formattedName}_delivery_note.pdf`, // Use formatted name for the filename
            margin: [50, 10, 30, 10], // [top, right, bottom, left] margins to provide space for header/footer
            image: { type: 'jpeg', quality: 2.0 },
            html2canvas: { scale: 5, useCORS: true },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
            pagebreak: { mode: ['avoid-all', 'css', 'legacy'] } // Apply page breaks
        };

        // Function to add custom header and footer
        function addHeaderFooter(doc) {
            const pageCount = doc.internal.getNumberOfPages();
            const pageWidth = doc.internal.pageSize.getWidth();
            for (let i = 1; i <= pageCount; i++) {
                doc.setPage(i);

               // Check if the logo source is not empty and use it in the `doc.addImage` method
            if (logo) {
           doc.addImage(logo, 'PNG', pageWidth - 40, 10, 30, 30); // Positioned to the right
            } else {
           console.error("Logo source is empty or not found.");
            }
                // Company information on the left
                doc.setFontSize(12);
                doc.text(companyname, 10, 15);
                doc.setFontSize(10);
                doc.text(`${companyaddress1},`, 10, 22);
                doc.text(`${companyaddress2},`, 10, 27);
                
                doc.text(companycity, 10, 32);
                doc.text(companystate, 10, 37);
                doc.text(`Phone: ${companyphone}`, 10, 47);
               

                // Footer with page numbers
                doc.setFontSize(10);
                 doc.text(`${companymail} | ${companyphone}`, pageWidth / 2, doc.internal.pageSize.getHeight() - 10, { align: 'center' });
                doc.text(`Page ${i} of ${pageCount}`, pageWidth - 10, doc.internal.pageSize.getHeight() - 10, { align: 'right' });
           }
        }

        // Generate PDF with html2pdf, adding header and footer after rendering
        html2pdf()
            .set(opt)
            .from(element)
            .toPdf()
            .get('pdf')
            .then(function (pdf) {
                addHeaderFooter(pdf);
            })
            .save();
    });
</script>





</body>
</html>
