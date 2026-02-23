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
    echo "Error, " . htmlspecialchars($_SESSION['role']) . "! You Don't have access to this page.";
    exit();

    
}


?>

<?php
// Include config file
require_once "config.php";

// Initialize variables to ensure they are defined even if no data exists
$order_exists = false;
$order_data = null;
$product_description = null;
$cgst_total = 0;
$sgst_total = 0;
$combined_total = 0;
$invoice_items = [];
$grand_total = 0;
$created_at_formatted = '';
$inv_number = '';
$customer_data = [];
$company_data = [];
$invoice_items = [];
$order_data['grand_total'] = null;
$upi_id = "";

// Fetch customer details based on customer id
if (isset($_GET['id'])) {
    $customer_id = $_GET['id'];
    
    // Fetch customer details
    $customer_query = "SELECT id, name, phone, city, consumer_no, email, address, installation_status FROM customers WHERE id = ?";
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
    header("Location: view_customers.php");
    exit();
}

// Fetch existing order details if any
    $query = "SELECT * FROM invoice WHERE customer_id = ?";
    $stmt = $link->prepare($query);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if order exists
    if ($result->num_rows > 0) {
        $order_data = $result->fetch_assoc();
        $order_exists = true;
        $created_at = $order_data['created_at'];  // Fetch the created_at field
        $inv_number = $order_data['invoice_id'];  // Fetch the created_at field
        $total_amt = $order_data['grand_total'];  // Fetch the created_at field
        $created_at_formatted = date("d/m/y", strtotime($created_at));

    } else {
        $order_exists = false;
    }



// Handle form submission to save or update order details
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Fetch data from the form
    $descriptions = $_POST['product_description'];
    $amounts_before_tax = $_POST['amount_before_tax'];
    $cgst_values = $_POST['cgst'];
    $sgst_values = $_POST['sgst'];
    $totals_with_gst = $_POST['total_with_gst'];
    $grand_total = $_POST['grand_total'];
    
    if ($order_exists) {
        // Update existing order
        $update_order_query = "UPDATE invoice SET grand_total = ? WHERE customer_id = ?";
        $stmt = $link->prepare($update_order_query);
        $stmt->bind_param("di", $grand_total, $customer_id);
        $stmt->execute();

        // Update invoice items (assuming invoice_items table exists and uses invoice_id and item_index)
        foreach ($descriptions as $index => $description) {
            $amount_before_tax = $amounts_before_tax[$index];
            $cgst = $cgst_values[$index];
            $sgst = $sgst_values[$index];
            $total_with_gst = $totals_with_gst[$index];

            $update_item_query = "UPDATE invoice_items SET description = ?, amount_before_tax = ?, cgst = ?, sgst = ?, total_with_gst = ? WHERE invoice_id = ? AND item_index = ?";
            $stmt = $link->prepare($update_item_query);
            $stmt->bind_param("sddddii", $description, $amount_before_tax, $cgst, $sgst, $total_with_gst, $order_data['invoice_id'], $index);
            $stmt->execute();
            
        }
    } else {
        // Insert new order
        $insert_order_query = "INSERT INTO invoice (customer_id, grand_total) VALUES (?, ?)";
        $stmt = $link->prepare($insert_order_query);
        $stmt->bind_param("id", $customer_id, $grand_total);
        $stmt->execute();

        $invoice_id = $link->insert_id;

        // Insert invoice items
        foreach ($descriptions as $index => $description) {
            $amount_before_tax = $amounts_before_tax[$index];
            $cgst = $cgst_values[$index];
            $sgst = $sgst_values[$index];
            $total_with_gst = $totals_with_gst[$index];

            $insert_item_query = "INSERT INTO invoice_items (invoice_id, item_index, description, amount_before_tax, cgst, sgst, total_with_gst) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $link->prepare($insert_item_query);
            $stmt->bind_param("iisdidd", $invoice_id, $index, $description, $amount_before_tax, $cgst, $sgst, $total_with_gst);
            $stmt->execute();
        }
        

    }
    
     header("Location: generateinvoice.php?id=" . $customer_id);



}


// Initialize variables
$cgst_total = 0;
$sgst_total = 0;


    // Fetch invoice items
    $item_query = "SELECT * FROM invoice_items WHERE invoice_id = ?";
    $stmt = $link->prepare($item_query);
    $stmt->bind_param("i", $order_data['invoice_id']);
    $stmt->execute();
    $item_result = $stmt->get_result();

    while ($item = $item_result->fetch_assoc()) {
        $cgst_total += $item['cgst'];
        $sgst_total += $item['sgst'];
    }

    // Calculate combined total
    $combined_total = $cgst_total + $sgst_total;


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
$company_query = "SELECT company_name, company_address1, company_address2, company_address3, company_city, company_state, company_phone, gst_no ,email,logo,bank_account_name,bank_name,bank_account_number,bank_branch,bank_IFSC,upi_id FROM signup_users WHERE id = ?";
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
    $bankaccount = $company_data['bank_account_name'];
    $bankaccountno = $company_data['bank_account_number'];
    $bankname = $company_data['bank_name'];
    $bankbranch = $company_data['bank_branch'];
    $bankIFSC = $company_data['bank_IFSC'];
    $upi_id = $company_data['upi_id'];
    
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


<?php
function convertNumberToINRWords($number) {
    $hyphen      = '-';
    $conjunction = ' and ';
    $separator   = ', ';
    $decimal     = ' Paise';
   $dictionary  = [
    0 => 'Zero',
    1 => 'One',
    2 => 'Two',
    3 => 'Three',
    4 => 'Four',
    5 => 'Five',
    6 => 'Six',
    7 => 'Seven',
    8 => 'Eight',
    9 => 'Nine',
    10 => 'Ten',
    11 => 'Eleven',
    12 => 'Twelve',
    13 => 'Thirteen',
    14 => 'Fourteen',
    15 => 'Fifteen',
    16 => 'Sixteen',
    17 => 'Seventeen',
    18 => 'Eighteen',
    19 => 'Nineteen',
    20 => 'Twenty',
    30 => 'Thirty',
    40 => 'Forty',
    50 => 'Fifty',
    60 => 'Sixty',
    70 => 'Seventy',
    80 => 'Eighty',
    90 => 'Ninety',
    100 => 'Hundred',
    1000 => 'Thousand',
    100000 => 'Lakh',
    10000000 => 'Crore'
];


    if (!is_numeric($number)) {
        return false;
    }

    if ($number < 0) {
        return 'negative ' . convertNumberToINRWords(abs($number));
    }

    $string = $fraction = null;

    // Split the integer and decimal parts
    if (strpos($number, '.') !== false) {
        list($number, $fraction) = explode('.', $number);
        $fraction = substr($fraction, 0, 2); // Limit to two decimal places for Paise
    }

    switch (true) {
        case $number < 21:
            $string = $dictionary[$number];
            break;
        case $number < 100:
            $tens   = ((int) ($number / 10)) * 10;
            $units  = $number % 10;
            $string = $dictionary[$tens];
            if ($units) {
                $string .= $hyphen . $dictionary[$units];
            }
            break;
        case $number < 1000:
            $hundreds  = (int)($number / 100);
            $remainder = $number % 100;
            $string = $dictionary[$hundreds] . ' ' . $dictionary[100];
            if ($remainder) {
                $string .= $conjunction . convertNumberToINRWords($remainder);
            }
            break;
        case $number < 100000:
            $thousands = (int)($number / 1000);
            $remainder = $number % 1000;
            $string = convertNumberToINRWords($thousands) . ' ' . $dictionary[1000];
            if ($remainder) {
                $string .= $separator . convertNumberToINRWords($remainder);
            }
            break;
        case $number < 10000000:
            $lakhs  = (int)($number / 100000);
            $remainder = $number % 100000;
            $string = convertNumberToINRWords($lakhs) . ' ' . $dictionary[100000];
            if ($remainder) {
                $string .= $separator . convertNumberToINRWords($remainder);
            }
            break;
        default:
            $crores = (int)($number / 10000000);
            $remainder = $number % 10000000;
            $string = convertNumberToINRWords($crores) . ' ' . $dictionary[10000000];
            if ($remainder) {
                $string .= $separator . convertNumberToINRWords($remainder);
            }
            break;
    }

    

    if ($fraction !== null && is_numeric($fraction)) {
        $string .= $conjunction . $fraction . $decimal;
    }

    return $string;
}

// Example usage:

$total_amt = $order_data['grand_total'];  // Assuming grand_total is a numeric value
$combined_total = $cgst_total + $sgst_total;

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
            font-size: 14px;
        }

        .wrapper {
            width: 200mm;
            margin: 0 auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 15px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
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
            
        }
        .gst {
            text-align: left;
           
        }
         .card-content {
        display: flex;
        justify-content: space-between;  /* Aligns the child elements to the left and right */
    }
        .card {
            background-color: #ffffff;
            border: none;
            padding: 10px;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
            margin-bottom: 5px;
             justify-content: space-between;
        }

        

        .table th, .table td {
            vertical-align: middle;
            height:auto;
            font-size: 14px;
        }
        .p {
            
            font-size: 14px;
        }

        .table-bordered th, .table-bordered td {
            border: 1px solid #ddd;
            padding: 0; /* Remove default padding */
        }

        .btn {
            border-radius: 30px;
            font-size: 0.875rem;
            padding: 10px 20px;
            background-color: #007bff;
            border: none;
            color: white;
            transition: background-color 0.3s ease;
        }

        .btn:hover {
            background-color: #0056b3;
        }

        .invoice-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
            color: #6c757d;
        }

        #orderTable {
            width: 100%;
            border-collapse: collapse;
        }

        #orderTable th, #orderTable td {
            text-align: center;
            padding: 8px;
            height:auto;
        }

        #orderTable input {
            width: 100%;
            height: 100%;
            
            text-align: right;
        }

        tfoot td {
            padding: 10px 8px;
        }

        #orderTable button {
            padding: 5px 10px;
            font-size: 14px;
            cursor: pointer;
        }
    </style>
</head>
<body>

<div id="content">
    <div class="wrapper">
        <h5 style="text-align: center;"><strong>Tax Invoice</strong></h5>
       
        <div class="card">
            <div class="card-content">
    <div class="gst">
        <b>GSTIN/UIN:</b>  <?php echo $gstin; ?><br>
        <b>State Name: </b> <?php echo $state; ?>
    </div>
    <div class="date">
        <?php if ($order_exists && isset($created_at)): ?>
            <p><strong>Date: </strong><?php echo htmlspecialchars($created_at_formatted); ?><br>
            <strong>Invoice No: </strong> INV_00<?php echo htmlspecialchars($inv_number); ?></p>
        <?php else: ?>
            <p>Not Found</p>
        <?php endif; ?>
    </div>
</div>
</div>
        <?php if ($customer_data): ?>
        <div class="card">
            
                        <strong>Buyer (bill To)</strong>
                        <p><strong><?php echo htmlspecialchars($customer_data['name']); ?></strong><br>
                        <?php echo htmlspecialchars($customer_data['address']); ?><br>
                        <strong>Consumer Number:</strong> <?php echo htmlspecialchars($customer_data['consumer_no']); ?><br>
                        <strong>Phone:</strong> <?php echo htmlspecialchars($customer_data['phone']); ?><br>
                        <strong>Email:</strong> <?php echo htmlspecialchars($customer_data['email']); ?>
                        </p>
                    
            
        </div>
        <?php endif; ?>

 <div class="card">
<p><strong>Billing Details:</strong></p>
    <form method="post" id="orderForm">
        <input type="hidden" name="customer_id" value="<?php echo $customer_id; ?>" />
        <table class="table table-bordered" id="orderTable">
            <thead class="thead-light">
                <tr>
                    
                    <th style="width:500px;" colspan="2" >Description of Goods</th>
                    <th>Amount (Before Tax)</th>
                    <th>CGST (6%)</th>
                    <th>SGST (6%)</th>
                    <th style="width:120px;"">Total with GST (After Tax)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $item_index = 1; 
                if ($order_exists) {
                    // Fetch invoice items and display them
                    $item_query = "SELECT * FROM invoice_items WHERE invoice_id = ?";
                    $stmt = $link->prepare($item_query);
                    $stmt->bind_param("i", $order_data['invoice_id']);
                    $stmt->execute();
                    $item_result = $stmt->get_result();
                    while ($item = $item_result->fetch_assoc()) {
                        ?>
                        <tr>
                            
                            <td colspan="2" ><textarea  name="product_description[]" placeholder="Enter product description" rows="2" style="width: 100%;  resize:auto ; overflow: hidden; border: none;" oninput="adjustHeight(this)"><?php echo htmlspecialchars($item['description']); ?></textarea></td>
                            <td><input style="border: none;" type="number" name="amount_before_tax[]" value="<?php echo $item['amount_before_tax']; ?>" readonly /></td>
                            <td><input style="border: none;" type="number" name="cgst[]" value="<?php echo $item['cgst']; ?>" readonly /></td>
                            <td><input style="border: none;" type="number" name="sgst[]" value="<?php echo $item['sgst']; ?>" readonly /></td>
                            <td><input style="border: none;" type="number" name="total_with_gst[]" value="<?php echo $item['total_with_gst']; ?>" oninput="recalculateAmounts(this)" /></td>
   </tr>
                        <?php
                    }
                } else {
                    // Empty row if no data exists
                    ?>
                    <tr>
                        <td><?php echo $item_index++; ?></td>
                        <td>
    <textarea 
        name="product_description[]" 
        placeholder="Enter product description" 
        rows="2" 
        style="width: 100%; resize: none; overflow: hidden; border: none;" 
        oninput="adjustHeight(this)"
    ><?php echo htmlspecialchars($product_description); ?></textarea>
</td>  <td><input style="border: none;" type="number" name="amount_before_tax[]" value="" readonly /></td>
                        <td><input style="border: none;" type="number" name="cgst[]" value="" readonly /></td>
                        <td><input style="border: none;" type="number" name="sgst[]" value="" readonly /></td>
                       <td><input style="border: none;" type="number" name="total_with_gst[]" value="<?php echo $item['total_with_gst']; ?>" oninput="recalculateAmounts(this)" /></td>
         </tr>
                    <?php
                }
                ?>
            </tbody>
            <tfoot>
                
               
                <tr>
                <td colspan="2" ></td>
                <td>Taxable Value</td>
                <td>CGST(6%)</td>
                <td>SGST(6%)</td>
                <td >Total Tax Amount</td>
                </tr>
                <?php 
$item_index = 1; 
$total_tax = 0; // Initialize variable to store total of CGST + SGST

if ($order_exists) {
    // Fetch invoice items and display them
    $item_query = "SELECT * FROM invoice_items WHERE invoice_id = ?";
    $stmt = $link->prepare($item_query);
    $stmt->bind_param("i", $order_data['invoice_id']);
    $stmt->execute();
    $item_result = $stmt->get_result();

    while ($item = $item_result->fetch_assoc()) {
        // Calculate combined tax for this item
        $combined_tax = $item['cgst'] + $item['sgst'];
        // Accumulate total for combined CGST + SGST
        $total_tax += $combined_tax;
        ?>
        
        <?php
    }
}
?>
                <tr>
                   <?php 
$item_index = 1; 
$total_tax = 0; // Initialize variable to store total of CGST + SGST

if ($order_exists) {
    // Fetch invoice items and display them
    $item_query = "SELECT * FROM invoice_items WHERE invoice_id = ?";
    $stmt = $link->prepare($item_query);
    $stmt->bind_param("i", $order_data['invoice_id']);
    $stmt->execute();
    $item_result = $stmt->get_result();

    while ($item = $item_result->fetch_assoc()) {
        // Calculate combined tax for this item
        $combined_tax = $item['cgst'] + $item['sgst'];
        // Accumulate total for combined CGST + SGST
        $total_tax += $combined_tax;
        ?>
        <tr>
            <td style="text-align: right;" colspan="2" ><b>Total</b></td>
            <td><input style="border: none;font-weight: bold;" type="number" name="amount_before_tax[]" value="<?php echo $item['amount_before_tax']; ?>" readonly /></td>
            <td><input style="border: none;font-weight: bold;" type="number" name="cgst[]" value="<?php echo $item['cgst']; ?>" readonly /></td>
            <td><input style="border: none;font-weight: bold;" type="number" name="sgst[]" value="<?php echo $item['sgst']; ?>" readonly /></td>
            <td  ><input style="border: none; text-align: center;font-weight: bold;" type="number" name="combined_tax[]" value="<?php echo $combined_tax; ?>" readonly /></td>
        </tr>
        <?php
    }
}
?>
                </tr>

                 
                <tr>
                    <td colspan="5" style="text-align: right; "><b>Total</b></td>
                    <td><input style="border: none; font-weight: bold;" type="number" name="grand_total" id="grand_total" value="<?php echo $order_exists ? $order_data['grand_total'] : ''; ?>" readonly /></td>
                </tr>
                <tr>
                <td colspan="6" style="text-align: left;">Total Amount in words:  <b> INR <?php echo convertNumberToINRWords($total_amt); ?> Only</b></td>
                </tr>
            </tfoot>
        </table>
        
    </form>       
</div>      


<br>


    
    <?php if (mysqli_num_rows($order_result) > 0): ?>
        <div class="card">
       <h5 style="text-align: center;"><strong>Bill of Material</strong></h5>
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


    <br>
    <br>
    <br>
    <br>
    <table>
    <tr>
    <td></td>
    <td colspan="2">Company's Bank Details</td>
    <tr>
    <td style="width:45%;"> </td>
    <td style="width:30%; vertical-align:bottom;"  >
     
    A/c Holder's Name :  <br>
    Bank Name :  <br>
    A/c No. :  <br>
   Branch & IFS Code:<br>
   Pay With UPI
   </td>
   <td style=" vertical-align:bottom; font-weight: bold;">
   <?php echo $bankaccount; ?> <br>
   <?php echo $bankname; ?> <br>
   <?php echo $bankaccountno; ?> <br>
    <?php echo $bankbranch; ?> & <?php echo $bankIFSC; ?> <br>
    <a href="upi://pay?pa=<?php echo urlencode($upi_id); ?>" target="_blank" >
    <img src="media/upi_logo.png" alt="UPI Logo" style="width: 40px; height: 20px; margin-right: 10px;">
    Click To Pay
</a>


   </td>
    <tr>

    </table>
    <br>
    <br>
    <p><b>Declaration:</b><br>
We declare that this invoice shows the actual price of the
goods described and that all particulars are true and
correct.</p>
</div>
</div>


</div>
<div class="wrapper">
    <button id="download-btn" class="btn btn-primary">Download PDF</button>
    <button type="button" class="btn btn-primary" id="saveOrderBtn">Save </button>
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
            filename: `${formattedName}_invoice.pdf`, // Use formatted name for the filename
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
 <script>
        function calculateAmounts(input) {
            const row = input.closest('tr');
            const amount_before_tax = parseFloat(row.querySelector('[name="amount_before_tax[]"]').value) || 0;
            const cgst = (amount_before_tax * 0.06).toFixed(2);
            const sgst = (amount_before_tax * 0.06).toFixed(2);
            const total_with_gst = (amount_before_tax + parseFloat(cgst) + parseFloat(sgst)).toFixed(2);
            
            row.querySelector('[name="cgst[]"]').value = cgst;
            row.querySelector('[name="sgst[]"]').value = sgst;
            row.querySelector('[name="total_with_gst[]"]').value = total_with_gst;

            // Update the grand total
            updateGrandTotal();
        }

        function updateGrandTotal() {
            let grand_total = 0;
            const rows = document.querySelectorAll('#orderTable tbody tr');
            rows.forEach(row => {
                const total_with_gst = parseFloat(row.querySelector('[name="total_with_gst[]"]').value) || 0;
                grand_total += total_with_gst;
            });
            document.getElementById('grand_total').value = grand_total.toFixed(2);
        }

        function adjustHeight(textarea) {
            textarea.style.height = 'auto';
            textarea.style.height = (textarea.scrollHeight) + 'px';
        }
        function recalculateAmounts(input) {
    const row = input.closest('tr');
    const total_with_gst = parseFloat(input.value) || 0;

    // Calculate the Amount Before Tax, CGST, and SGST based on the entered Total with GST
    const cgst = (total_with_gst / 1.12) * 0.06;  // Assuming 12% GST in total (6% CGST + 6% SGST)
    const sgst = cgst; // CGST and SGST are the same
    const amount_before_tax = total_with_gst - (cgst + sgst);

    // Update the corresponding fields
    row.querySelector('[name="amount_before_tax[]"]').value = amount_before_tax.toFixed(2);
    row.querySelector('[name="cgst[]"]').value = cgst.toFixed(2);
    row.querySelector('[name="sgst[]"]').value = sgst.toFixed(2);

    // Update the grand total
    updateGrandTotal();
}

function updateGrandTotal() {
    let grand_total = 0;
    const rows = document.querySelectorAll('#orderTable tbody tr');
    rows.forEach(row => {
        const total_with_gst = parseFloat(row.querySelector('[name="total_with_gst[]"]').value) || 0;
        grand_total += total_with_gst;
    });
    document.getElementById('grand_total').value = grand_total.toFixed(2);
}

    </script>
<script>
    // Add event listener to trigger form submission when the button is clicked
    document.getElementById("saveOrderBtn").addEventListener("click", function() {
        document.getElementById("orderForm").submit();
        
    });
</script>
<script>
    // Function to adjust the height of the textarea
    function adjustHeight(textarea) {
        textarea.style.height = 'auto'; // Reset the height
        textarea.style.height = textarea.scrollHeight + 'px'; // Set height to match content
    }

    // Automatically adjust height for all textareas on page load
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('textarea').forEach(textarea => {
            adjustHeight(textarea);
        });
    });
</script>
</body>
</html>
