
<?php
include 'config.php'; // Database connection using mysqli



// Check if 'id' is set in the URL query string
if (isset($_GET['id'])) {
    $pv_modules = ""; 
    $inverters ="";
    
    $customer_id = intval($_GET['id']); // Fetch the customer ID and convert it to an integer

    // SQL query to fetch customer details: name, address, city, consumer_no, and required_capacity
    $sql = "SELECT name, address, city, consumer_no, required_capacity FROM customers WHERE id = ?"; // Include city and consumer_no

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

    // Now fetch the product details for solar panels
    $pv_product_sql = "
        SELECT p.capacity AS pv_module_capacity, o.product_serial, o.order_date, p.company_name AS pv_module_make
        FROM orders o
        JOIN products p ON o.product_serial = p.serial_number
        WHERE o.customer_id = ? AND p.product_type = 'Solar Panels'";

    // Prepare the SQL statement for fetching solar panel details
    $pv_product_stmt = $link->prepare($pv_product_sql);
    $pv_product_stmt->bind_param("i", $customer_id);
    $pv_product_stmt->execute();
    $pv_product_result = $pv_product_stmt->get_result();
    
    // Check if there are results

    $order_date = $company_data['owner_name'];
    // Store the fetched solar panel data
    $pv_modules = [];
    while ($row = $pv_product_result->fetch_assoc()) {
        $pv_modules[] = $row; // Store PV module details
    }

    // Close the statement for solar panels
    $pv_product_stmt->close();

    // Now fetch the product details for inverters
    $inverter_product_sql = "
        SELECT p.capacity AS inverter_capacity, o.product_serial, p.company_name AS inverter_make
        FROM orders o
        JOIN products p ON o.product_serial = p.serial_number
        WHERE o.customer_id = ? AND p.product_type = 'Inverters'";

    // Prepare the SQL statement for fetching inverter details
    $inverter_product_stmt = $link->prepare($inverter_product_sql);
    $inverter_product_stmt->bind_param("i", $customer_id);
    $inverter_product_stmt->execute();
    $inverter_product_result = $inverter_product_stmt->get_result();
    
    // Store the fetched inverter data
    $inverters = [];
    while ($row = $inverter_product_result->fetch_assoc()) {
        $inverters[] = $row; // Store inverter details
    }

    // Close the statement for inverters
    $inverter_product_stmt->close();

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
$company_query = "SELECT company_name, company_address1, company_address2, company_address3, company_city, company_state, company_phone, gst_no ,email,logo,bank_account_name,bank_name,bank_account_number,bank_branch,bank_IFSC FROM signup_users WHERE id = ?";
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
header("Content-Disposition: attachment;Filename={$customer['name']}_model_agreement.doc");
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
        @page {
            size: A4;
            margin: 2cm; /* Adjust margins as needed */
        }

        body {
            font-family: Arial, sans-serif;
            
            margin: 0;
            padding: 0;
        }

        h1, h2, p {
            text-align: justify; /* Justify the headers and paragraphs */
        }
        
        ul {
            text-align: justify; /* Justify list items */
        }

        h1, h2 {
            text-align: center; /* Optionally, center the headers */
        }
        h3, h4, h5 {
            text-align: center;
        }
        p1 {
            text-align: center;
        }
        .agreement-section {
            margin-bottom: 20px;
            text-align: justify;
        }
        .container {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 20px;
        }
        table {
            width: 100%;
            text-align:center;
            border-collapse: collapse;
        }

        table, th, td {
            border: none; /* Invisible borders */
        }

        td {
            padding: 10px; /* Add some padding for spacing */
            vertical-align: top; /* Align content to the top of the cell */
        }
    </style>
</head>

<body>

<h3>MODEL AGREEMENT</h3>

<h5><strong>BETWEEN</strong></h5>

<h5><b>Applicant and the registered/empanelled Vendor for installation of rooftop solar system in the residential house of the Applicant under the simplified procedure of Rooftop Solar Programme Ph-II</b></h5>

<p>This agreement is executed on <strong><?php echo $pv_modules[0]['order_date']; ?></strong> for design, installation, commissioning, and five years of comprehensive maintenance of a rooftop solar system to be installed under the simplified procedure of Rooftop Solar Programme Ph-II.</p>

<h5><strong>BETWEEN</strong></h5>

<p><strong><?php echo $customer['name']; ?></strong>, having a residential electricity connection with consumer number <strong><?php echo $customer['consumer_no']; ?></strong> from <b> M.S.E.D.C.L </b> at <b><?php echo $customer['address']; ?>, <?php echo $customer['city']; ?> </b> (hereinafter referred to as Applicant).</p>

<h5> <b>AND</b></h5>

<p><strong><?php echo $company_name; ?></strong>, registered/empanelled with the <b> M.S.E.D.C.L </b> (hereinafter referred to as DISCOM) and having a registered/functional office at <b>  </strong><?php echo $address1; ?> <?php echo $address2; ?> <?php echo $city; ?></strong> </b> (hereinafter referred to as Vendor).</p>

<p>Both the Applicant and the Vendor are jointly referred to as Parties.</p>

<p>
<b>Whereas</b> <br>
- The Applicant intends to install rooftop solar system under simplified procedure of Rooftop Solar Programme Ph-II of the MNRE. <br>
</p>
<p>
- The Vendor is registered/empanelled vendor with DISCOM for installation of rooftop solar under MNRE Schemes. The Vendor satisfies all the existing regulation pertaining to electrical safety and license in the respective state and it is not debarred or blacklisted from undertaking any such installations by any state/central Government agency. <br>
</p>
<p>
- Both the parties are mutually agreed and understand their roles and responsibilities and have no liability to any other agency/firm/stakeholder especially to DISCOM and MNRE. 
</p>
 
<p>
<b>1. GENERAL TERMS: </b><br>
</p>
<p>
1.1. The Applicant hereby represents and warrants that the Applicant has the sole legal capacity to enter into this Agreement and authorize the construction, installation and commissioning of the Rooftop Solar System ("RTS System") which is inclusive of Balance of System ("BoS") on the Applicants premises ("Applicant Site"). The Vendor reserves its right to verify ownership of the Applicant Site and Applicant covenants to co-operate and provide all information and documentation required by the Vendor for the same. 
</p>
<p>
1.2. Vendor may propose changes to the scope, nature and or schedule of the services being performed under this Agreement. All proposed changes must be mutually agreed between the Parties. If Parties fail to agree on the variation proposed, either Party may terminate this Agreement by serving notice as per Clause 13. 
</p>
<p>
1.3. The Applicant understands and agrees that future changes in load, electricity usage patterns and/or electricity tariffs may affect the economics of the RTS System and these factors have not been and cannot be considered in any analysis or quotation provided by Vendor or its Authorized Persons (defined below). 
</p>


<b>2. RTS System </b>
<br>
2.1. Total capacity of RTS System will be minimum <b> <?php echo $customer['required_capacity']; ?> kWp. </b>
<br>
2.2. The Solar modules, inverters and BoS will confirm to minimum specifications and DCR requirement of MNRE. 
<br>

2.3.Solar modules of <b> <?php echo $pv_modules[0]['pv_module_make']; ?></b> make, <b><?php echo $pv_modules[0]['pv_module_capacity']; ?> Wp</b> capacity each and 20.86 % efficiency will be procured and installed by the Vendor.
<br>
2.4. Solar Inverter of  <b><?php echo $inverters[0]['inverter_make']; ?></b> make, <b><?php echo $inverters[0]['inverter_capacity']; ?> Kw </b>. rated output capacity will be produced and installed by the Vendor


<br>
2.5. Module mounting structure has to withstand minimum wind load pressure as specified by MNRE. 
<br>
2.6. Other BoS installations shall be as per best industry practice with all safety and protection gears installed by the vendor. </p>
<br>


<p>
 <b>3. PRICE AND PAYMENT TERMS </b>
</p>

3.1. The cost of RTS System will be Rs ________________/- (to be decided mutually). The Applicant shall pay the total cost to the Vendor as under: 
<br>
(i) <b>25%</b> as an advance on confirmation of the order; 
<br>
(ii) <b>70%</b> against Proforma Invoice (PI) before dispatch of solar panels, inverters and other BoS items to be delivered; 
<br>
(iii) 5% after installation and commissioning of the RTS System. 
<br>
3.2. The order value and payment terms are fixed and will not be subject to any adjustment except as approved in writing by Vendor. The payment shall be made only through bankers’ cheque / NEFT / RTGS / online payment portal as intimated by Vendor. No cash payments shall be accepted by Vendor or its authorized Person. 

<br>
<br>
<b>4. REPRESENTATIONS MADE BY THE APPLICANT:</b>
<br>
4.1. any timeline or schedule shared by Vendor for the provision of services and delivery of the RTS System is only an estimate and Vendor will not be liable for any delay that is not attributable to Vendor; 
<br>
4.2. all information disclosed by the Applicant to Vendor in connection with the supply of the RTS System (or any part thereof), services and generation estimation (including, without limitation, the load profile and power bill) are true and accurate, and acknowledges that Vendor has relied on the information produced by the Applicant to customize the RTS System layout and BoS design for the purposes of this Agreement; 
<br>
4.3. all descriptive specifications, illustrations, drawings, data, dimensions, quotation, fact sheets, price lists and any advertising material circulated/published/provided by Vendor are approximate only; 
<br>
4.4. any drawings, pre-feasibility report, specifications and plans composed by Vendor shall require the Applicants approval within 5 (five) days of its receipt by electronic mail to Vendor and if the Applicant does not respond within this period, the drawings, specifications or plans shall be final and deemed to have been approved by the Applicant; 
<br>
4.5. the Applicant shall not use the RTS System or any part thereof, other than in accordance with the product manufacturers specifications, and covenants that any risk arising from misuse or/and misappropriate use shall be to the account of the Applicant alone. 
<br>
4.6. The Applicant represents, warrants and covenants that: 
<br>
(i) all electrical and plumbing infrastructure at the Applicant Site are in conformity with applicable laws; 
<br>
(ii) the Applicant has the legal capacity to permit unfettered access to Vendor and its Authorized Persons for the purposes of execution and performance of this Agreement; 
<br>
(iii) the Applicant has and will provide requisite power, water and other requisite resources and storage facilities for construction, installation, operation and maintenance of the RTS System; 
<br>
(iv) the Applicant will provide support for site fabrication of structure, assembly and fitting of module mounting structure at Applicant Site; 
<br>
(v) the Applicant will ensure that the Applicant Site is shadow free and free of all encumbrances during the lifetime of the RTS System; 
<br>
(vi) Applicant should ensure that the Applicant regularly cleans and ensures accessibility and safety to the RTS System, as required by Vendor and dusting frequency in the premises. 
<br>
(vii) Vendor is entitled to permit geo-tagging of the Applicant Site as a Vendor installation site; 
<br>
(viii) Unless otherwise intimated by the Applicant in writing, Vendor is entitled to take photographs, videos and testimonials of the Applicant and the Applicant Site, and to create content which will become the property of Vendor and the same can be freely used by Vendor as part of its promotional and marketing activities across all platforms as it deems fit; 
<br>
(ix) the Applicant validates the stability of the Applicant Site for the installation of the RTS System. 
<br>
<br>

<b>5. MAINTENANCE:</b>
<br>
5.1. Vendor shall provide five-year free workmanship maintenance. Vendor shall visit the Applicants premises at least once every quarter after commissioning of the RTS System for maintenance purposes. <br>
5.2. During such maintenance visit, Vendor shall check all nuts and bolts, fuses, earth resistance and other consumables in respect of the RTS System to ensure that it is in good working condition. <br>
5.3. Cleaning requirement/expectation from the Applicant side - Applicant responsibility, minimum expectation from Applicant that it will be cleaned regularly as per the dusting frequency. 
<br>
<br>
<b>
6. ACCESS AND RIGHT OF ENTRY: 
</b>
<br>
6.1. The Applicant hereby grants permission to Vendor and its authorized personnel, representatives, associates, officers, employees, financing agents, subcontractors ("Authorized Persons") to enter the Applicant Site for the purposes of: 
<br>
(a) conducting feasibility study; <br>
(b) storing the RTS System/any part thereof; <br>
(c) installing the RTS System; <br>
(d) inspecting the RTS System; <br>
(e) conducting repairs and maintenance to the RTS System; <br>
(f) removing the RTS System (or any part thereof), if necessary for any reason whatsoever; <br>
(g) Such other matters as necessary to execute and perform its rights and obligations under this Agreement. <br>
6.2. The Applicant shall ensure that third-party consents necessary for the Authorized Persons to access the Applicant Site are obtained prior to commencement of services under this Agreement. 
<br>
<br>
<b>
7. WARRANTIES:</b> <br>
7.1. Product Warranty: The Applicant shall be entitled to manufacturers warranty. Any warranty in relation to RTS System supplied to the Applicant by Vendor under this Agreement is limited to the warranty given by the manufacturer of the RTS System (or any part thereof) to Vendor. <br>
7.2. Installation Warranty: Vendor warrants that all installations shall be free from workmanship defects or BOS defects for a period of five years from the date of installation of the RTS System. The warranty is limited to Vendor rectifying the workmanship or BOS defects at Vendors expense in respect of those defects reported by the Applicant, in writing. The Applicant is obliged and liable to report such defects within 15 (fifteen) days of occurrence of such defect. <br>
7.3. Subject to manufacturer warranty, Vendor warrants that the solar modules supplied herein shall have tolerance within a five percentage range (+/-5%). The peak-power point voltage and the peak-power point current of any supplied solar module and/or any module string (series connected modules) shall not vary by more than 5% (five percent) from the respective arithmetic means for all modules and/or for all module strings, as the case may be, provided 
the RTS System is properly maintained and the Applicant Site is free from shadow at the time of operation of the RTS System. <br>


<br>
7.4. Exceptions for warranty: <br>
	(a) Any attempt by any person other than Vendor or its Authorised Persons to adjust, modify, repair or provide maintenance to the RTS System, shall disentitle the Applicant of the warranty provided by Vendor hereunder. <br>
	(b) Vendor shall not be liable for any degeneration or damage to the RTS System due to any action or inaction on the part of the Applicant. <br>
	(c) Vendor shall not be bound or liable to remedy any damage, fault, failure or malfunction of the RTS System owing to external causes, including but not limited to accidents, misuse, neglect, if usage and/or storage and/or installation are non-confirming to product instructions, modifications by the Applicant leading to shading or accessibility issues, failure to perform required maintenance, normal wear and tear, Force Majeure Event, or negligence or default attributable to the Applicant. <br>
	(d) Vendor shall not be liable to repair or remedy any accessories or parts added to the RTS System that were not originally sourced by Vendor to the Applicant. <br>
	<br>
    <b>
	8. PERFORMANCE GUARANTEE </b>
    <br>
8.1. Vendor guarantees minimum system performance ratio of 75% as per performance ratio test carried out in adherence to IEC 61724 or equivalent BIS for a period of five years. <br>
<br>
<br>
<b>
9. INSURANCE </b><br>
9.1. Vendor may, at its sole discretion, obtain insurance covering risks of loss/damage to the RTS System (any part thereof) during transit from Vendors warehouse until delivery to the Applicant Site and until installation and commissioning. <br>
9.2. Thereafter, all risk shall pass on to the Applicant and the Applicant may accordingly procure relevant insurances. <br>
<br>
<br>
<b>
10. CANCELLATION </b>
<br>
10.1. The Applicant may cancel the order placed on Vendor within 7 (seven) days from the date of remittance of advance money or the date of order acceptance, whichever is earlier ("Order Confirmation") by serving notice as per Clause 13. 
<br>
10.2. If the Applicant cancels the order after the expiry of 7 (seven) days from the date of Order Form, the Applicant shall be liable to pay Vendor, a cancellation fee of XX% of the total order value plus costs and expenses incurred by Vendor, including, costs for labour, design, return of products, administrative costs, subvention costs. 
<br>
10.3. Notwithstanding the aforesaid, the Applicant shall not be entitled to cancel the Order Form after Vendor has dispatched the RTS System (or any part thereof, including BOS) to the Applicant Site. If Applicant chooses to terminate the Order Form after dispatch, the entire amount paid by the Applicant till date, shall be forfeited by Vendor. 
<br>
<br>
<b>
11. LIMITATION OF LIABILITY AND INDEMNITY: </b>
<br>
11.1. To the extent that terms implied by law apply to the RTS System and the services rendered under this Agreement, Vendors liability for any breach of those terms is limited to: 
<br>
(a) repairing or replacing the RTS System/any part thereof, as applicable; or 
<br>
(b) Refund of the moneys paid by the Applicant to Vendor, if Vendor cannot fulfil the order. 

<br>
<br>
<b>
12. SUSPENSION AND TERMINATION: </b>
<br>
12.1. If the Applicant fails to pay any sum due under this Agreement on the due date, Vendor may, in addition to its other rights under this Agreement, suspend its obligations under this Agreement until all outstanding amounts (including interest due) are paid. 
<br>
<b>
13. NOTICES: </b> <br>
Any notice or other communication under this Agreement to Vendor and or to the Applicant, shall be in writing, in English language and shall be delivered or sent: (a) by electronic mail and/or (b) by hand delivery or registered post/courier, at the registered address of Applicant/Vendor. 
<br>
<b>
14. FORCE MAJEURE EVENT: </b><br>
 14.1. Neither Party shall be in default due to any delay or failure to perform its/his/her/their obligations under this Agreement which arises from or is a consequence of occurrence of an event which is beyond the reasonable control of such Party, and which makes performance of its/his/her/their obligations under this Agreement impossible or so impractical as reasonably to be considered impossible in the circumstances, and includes, but is not limited to, war, riot, civil disorder, earthquake, fire, explosion, storm, flood or other adverse weather conditions, pandemic, epidemic, embargo, strikes, lockouts, labour difficulties, other industrial action, acts of government, unavailability of equipment from vendor, changes requested by the Applicant ("Force Majeure Event"). 
<br>
<br>
<b>
15. GOVERNING LAW AND DISPUTE RESOLUTION:  </b>
<br>
15.1. The interpretation and enforcement of this Agreement shall be governed by the laws of India 

<br>
15.2. In the event of any dispute, controversy or difference between the Parties arising out of, or relating to this Agreement ("Dispute"), both Parties shall make an effort to resolve the Dispute in good faith, failing which, any Party to the Dispute shall be entitled to refer the Dispute to arbitration to resolve the Dispute in the manner set out in this Clause. The rights and obligations of the Parties under this Agreement shall remain in full force and effect pending the award in such arbitration proceeding. 
<br>
15.3. The arbitration proceeding shall be governed by the provisions of the Arbitration and Conciliation Act, 1996 and shall be settled by a sole arbitrator mutually appointed by the Parties. 

<br>
<br>
<br>
<br>
<br>
<br>
 <div class="container">
       <table>
        <tr>
            <td><b>APPLICANT</b> </td>
            <td><b>VENDOR</b> </td>
        </tr>
    </table>
    </div>

</body>
</html>
