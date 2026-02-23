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

// Fetch customer details based on customer id
if (isset($_GET['id'])) {
    $customer_id = $_GET['id'];
    
    // Fetch customer details
    $customer_query = "SELECT id, name, phone, city, consumer_no, email, address, installation_status,required_capacity FROM customers WHERE id = ?";
    $stmt = mysqli_prepare($link, $customer_query);
    mysqli_stmt_bind_param($stmt, 'i', $customer_id);
    mysqli_stmt_execute($stmt);
    $customer_result = mysqli_stmt_get_result($stmt);
    $customer_data = mysqli_fetch_assoc($customer_result);

   // Fetch order details for the customer
$order_query = "SELECT o.product_serial, o.order_date, p.product_type, p.company_name, p.capacity
                FROM orders o
                JOIN products p ON o.product_serial = p.serial_number
                WHERE o.customer_id = ?";
$order_stmt = mysqli_prepare($link, $order_query);
mysqli_stmt_bind_param($order_stmt, 'i', $customer_id);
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

} else {
    header("Location: view_orders.php");
    exit();
}



// Prepare the query to select rows from the `status` table
$query = "SELECT * FROM status WHERE customer_id = ?";
$stmt = $link->prepare($query);
$stmt->bind_param("i", $customer_id); // Bind the customer ID parameter as an integer
$stmt->execute();

// Get the result
$result = $stmt->get_result();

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
            font-size: 13px;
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
            
        }

        

        .table th, .table td {
            vertical-align: middle;
            padding: 3px;
            font-size: 12px;
        }
        .p {
    text-align: justify;  /* Justify the text inside the paragraph */
    font-size: 14px;      /* Set the font size */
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
            background-color: #007bff;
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
    
    
    

    
   <h5 style="text-align: center;"><strong>Solar PV Plant Handover cum Commissioning Document</strong></h5>
    
    <div class="card">
    <div class="date">
    
     <?php if ($order_date): ?>
        <p><strong>Date: </strong><?php echo htmlspecialchars($order_date); ?></p>
    <?php else: ?>
        <p>N.A</p>
    <?php endif; ?>
    </div>
    


    <?php if ($customer_data): ?>
    
    <table border="1"  class="table table-bordered">
        <tr>
            <!-- Left side: "To" customer details -->
            <td style="width: 50%; vertical-align: top;">
                <strong>To</strong><br>
                <p><strong><?php echo htmlspecialchars($customer_data['name']); ?></strong><br>
                <?php echo htmlspecialchars($customer_data['address']); ?><br>
                <strong>Consumer Number:</strong> <?php echo htmlspecialchars($customer_data['consumer_no']); ?><br>
                <strong>Phone:</strong> <?php echo htmlspecialchars($customer_data['phone']); ?><br>
                <strong>Email:</strong> <?php echo htmlspecialchars($customer_data['email']); ?>
                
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
    
<?php endif; ?>


<p>
<b>Enclosed Documents :</b><br>
</p>
<ul>
 <li>Project Handover document</li>
<li>Technical Datasheets</li>
<li>FTR Report for PV Modules</li>
<li>Tax Invoice, Delivery Notes</li>
 <li>MSEDCL Sanction Letter</li>
<li>MSEDCL Release Letter</li>
<li>MSEDCL Net Metering Agreement copy</li>
</ul>



<b>Project Summary Checklist :</b><br>
<table class="table table-bordered">
    <thead class="thead-light">
        <tr>
            <th>Serial No.</th>
            <th>Description</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $serialNumber = 1; // Initialize serial number
        while ($row = $result->fetch_assoc()): 
        ?>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Serial Number -->
                <td>Site Visit</td> <!-- Description -->
                <td><?php echo htmlspecialchars($row['site_visit']); ?></td> <!-- Status -->
            </tr>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Serial Number -->
                <td>Quotation Raised</td> <!-- Description -->
                <td><?php echo htmlspecialchars($row['quotation_raised']); ?></td> <!-- Status -->
            </tr>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Serial Number -->
                <td>Advance Payment</td> <!-- Description -->
                <td><?php echo htmlspecialchars($row['advance_payment']); ?></td> <!-- Status -->
            </tr>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Serial Number -->
                <td>Name Change (If Applicable)</td> <!-- Description -->
                <td><?php echo htmlspecialchars($row['name_change']); ?></td> <!-- Status -->
            </tr>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Serial Number -->
                <td>Address Change (If Applicable)</td> <!-- Description -->
                <td><?php echo htmlspecialchars($row['address_change']); ?></td> <!-- Status -->
            </tr>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Serial Number -->
                <td>Load Change (If Applicable)</td> <!-- Description -->
                <td><?php echo htmlspecialchars($row['load_change']); ?></td> <!-- Status -->
            </tr>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Serial Number -->
                <td>MSEB Application</td> <!-- Description -->
                <td><?php echo htmlspecialchars($row['mseb_application']); ?></td> <!-- Status -->
            </tr>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Serial Number -->
                <td>National Portal Application</td> <!-- Description -->
                <td><?php echo htmlspecialchars($row['national_portal']); ?></td> <!-- Status -->
            </tr>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Serial Number -->
                <td>Structure Raised</td> <!-- Description -->
                <td><?php echo htmlspecialchars($row['structure_raised']); ?></td> <!-- Status -->
            </tr>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Serial Number -->
                <td>Panel Installation</td> <!-- Description -->
                <td><?php echo htmlspecialchars($row['panel_installation']); ?></td> <!-- Status -->
            </tr>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Serial Number -->
                <td>Inverter Installation</td> <!-- Description -->
                <td><?php echo htmlspecialchars($row['inverter_installation']); ?></td> <!-- Status -->
            </tr>
            <tr>
                <td><?php echo $serialNumber++; ?></td> <!-- Serial Number -->
                <td>Meter Installation</td> <!-- Description -->
                <td><?php echo htmlspecialchars($row['meter_installation']); ?></td> <!-- Status -->
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>


</div>




    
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
        




        <?php else: ?>
        <p>No orders found for this customer.</p>
        <?php endif; ?>
       
 <div class="card">     

 <h5 style="text-align: center;"><b>Warranty Document</b></h5>
<br>
<p style = "font-size: 14px; text-align: justify;">
&nbsp &nbsp &nbsp &nbsp &nbsp &nbsp <?php echo $company_name; ?> offers warranty back to back as supported by the original equipment manufacturers (OEM) for the material supplied by <?php echo $company_name; ?>. <?php echo $company_name; ?> extends its full cooperation in the entire warranty claim process to the distributor / OEM. For any kind of workmanship defect in the installation, the solar systems carry one year standard free on-site service. The system erected / supplied by <?php echo $company_name; ?> is warranted against defects in design, material, and workmanship, under normal use for which intended, for one year after installation. During the warranty period, <?php echo $company_name; ?> will repair or replace defective components or assemblies. The typical warranty offered by the OEM is as below:
<br>
<ul style = "font-size: 14px; ">
<li><b>Solar PV Modules:</b> 10 Years standard product warranty & 25 Years performance warranty.</li>
<li><b>Solar Grid Tie Inverter:</b> 5 Years standard product warranty.</li>
<li><b>Overall system warranty:</b> 1 Year against workmanship.</li>
</ul>
<p style = "font-size: 14px; text-align: justify;">
<?php echo $company_name; ?> warranty does not cover:
<br>
<ul style = "font-size: 14px; ">
<li>The equipment`s, materials, or supplies not manufactured / supplied by <?php echo $company_name; ?>.</li>
<li>The equipment that has been modified or altered without <?php echo $company_name; ?>`s approval.</li>
<li>Any damage caused due to windstorm, lightning, and hail.</li>
<li>Any damage caused to the system due to spike / disturbance from utility grid.</li>
<li>All acts of God; or incidental or consequential damages.</li>
<li>Against any kind of outstanding payment, the warranty stands void.</li>
</ul>
<p style = "font-size: 14px; text-align: justify;">
The warranty starts from the date of charging of the plant / net-meter installation / date of this document, whichever is earlier. <?php echo $company_name; ?> reserves the right to change the terms of this warranty contract in the future. <?php echo $company_name; ?> reserves the right to make design changes, improvements, and additions to its products without obligation to install such products previously manufactured. <?php echo $company_name; ?> takes no responsibility for day-to-day monitoring of the plant performance, but assures immediate service support against any complaint lodged from the consumer through official channels. Plant performance monitoring and preventive maintenance contracts can be offered at additional costs, mutually agreed from time to time.

</p>
<br>
<br>
<table style="width: 100%;">
<tr>
        <td style="text-align: left;"></td>
        <td style="text-align: right;"><img src=""  width="200px;" height="optional-height">
</td>
    </tr>
 
    <tr>
        
        <td style="text-align: left;"></td>
        <td style="text-align: right;"><p style = "font-size: 14px;"><?php echo $company_name; ?></p></td>
    </tr>
</table>


</div>
<br>


<div class="card"> 
<h5 style="text-align: center;"><b>Solar PV Plant Handover Overview</b></h5>
<table class="table table-bordered">
    <thead class="thead-light">
        <tr>
            <th>Sr.No</th>  <!-- Serial Number Column Header -->
            <th>Particulars</th>  <!-- Particulars Column Header -->
            <th>Remark</th>  <!-- Remark Column Header -->
        </tr>
    </thead>
    <tbody>
        
            <tr>
                <td>1</td> 
                <td>Customer Name</td>  <!-- Display particulars -->
                <td><?php echo htmlspecialchars($customer_data['name']); ?></td>  <!-- Display remark -->
            </tr>
            <tr>
                <td>2</td> 
                <td>Site Address</td>  <!-- Display particulars -->
                <td><?php echo htmlspecialchars($customer_data['address']); ?></td>  <!-- Display remark -->
            </tr>
            <tr>
                <td>3</td> 
                <td>Plant Capacity</td>  <!-- Display particulars -->
                <td><?php echo htmlspecialchars($customer_data['required_capacity']); ?> Kw</td>  <!-- Display remark -->
            </tr>
            <tr>
                <td>4</td> 
                <td>Date of commissioning</td>  <!-- Display particulars -->
                <td><b><?php echo htmlspecialchars($order_date); ?></b> </td>  <!-- Display remark -->
            </tr>
        
    </tbody>
</table>
<br>
<h5 style="text-align: center;"><b>Declaration</b></h5>


<b>Project Developer:</b>
<p style = "font-size: 14px; text-align: justify;">
We, <b><?php echo $company_name; ?></b>, hereby declare that we have successfully installed a <b> <?php echo htmlspecialchars($customer_data['required_capacity']); ?>  kWp </b>Grid Connected Solar PV System for <strong> <?php echo htmlspecialchars($customer_data['name']); ?></strong> at their site located at <strong> <?php echo htmlspecialchars($customer_data['address']); ?></strong>. The installation was carried out as per customer requirements. The entire execution has been completed as per the Bill of Material, Commercial Terms, and Scope of Work mentioned.  The plant has been handed over in a ready-to-use condition to the customer. The client is satisfied with the overall installation, workmanship, and performance of the plant.
</p >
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
        
        <td style="text-align: left;"></td>
        <td style="text-align: right;"><p style = "font-size: 14px;"><?php echo $company_name; ?></p></td>
    </tr>
</table>

<b>Customer:</b>
<p style = "font-size: 14px; text-align: justify;">
I/We hereby declare that I/We have cross-checked every step in the complete project of On-Grid Solar System installation at our premises as per our requirements. The supplier - <?php echo $company_name; ?> has successfully completed this project in a well-managed manner and with proper quality. I am satisfied with their complete work. We are taking over this complete project from <?php echo $company_name; ?> for further use. We have no objection to <?php echo $company_name; ?> using our site images, information, and site details for their marketing and R&D purposes.

</p >
<br>
<br>
<br>
<table style="width: 100%;">

 <tr>
        <td style="text-align: left;"></td>
        <td style="text-align: right;">Customer Signature</td>
    </tr>
    <tr>
        
        <td style="text-align: left;"><h5></h5></td>
        <td style="text-align: right;"><p><?php echo htmlspecialchars($customer_data['name']); ?></p></td>
    </tr>
</table>
 </div>     



<div class="invoice-footer">
            
        </div>

     </div>
    
    
    
</div>

<div class="wrapper">
<!-- Download PDF button -->
<button id="download-btn" class="btn btn-primary">Download PDF</button>
</div>





<script>
    // Get the customer's name from PHP and format it for the filename
    const customerName = <?php echo json_encode(htmlspecialchars($customer_data['name'])); ?>;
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
            margin: [45, 10, 20, 10], // [top, right, bottom, left] margins to provide space for header/footer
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
                doc.setFontSize(14);
                doc.text(companyname, 10, 10);
                doc.setFontSize(10);
                doc.text(`${companyaddress1},`, 10, 18);
                doc.text(`${companyaddress2},`, 10, 23);
                
                doc.text(companycity, 10, 28);
                doc.text(companystate, 10, 33);
                doc.text(`Phone: ${companyphone}`, 10, 38);
               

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
