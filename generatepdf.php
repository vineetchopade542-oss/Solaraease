<?php
// Start output buffering to prevent accidental output
ob_start();

$customers = []; // Initialize the array

require_once "config.php";  // Include your database configuration

// Ensure the ID is passed
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);  // Sanitize the ID
} else {
    echo "ID is not provided.";
    exit;
}

// Prepare a select statement
$sql = "SELECT name, address, city, consumer_no, required_capacity,	 created_at FROM customers WHERE id = ?";

// Prepare and execute the statement
if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $id);  // Bind the ID
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // Fetch the data
    if ($row = mysqli_fetch_assoc($result)) {
        // Customer data found
        $customers = $row;
        $name = $customers['name'];
        $address = $customers['address'];
        $place = $customers['city'];
        $consumer_no = $customers['consumer_no'];
        $capacity = $customers['required_capacity'];
        $date = date('d/m/Y', strtotime($customers['created_at']));
    } else {
        echo "No data found for the given ID.";
        exit;  // Exit if no data is found
    }
} else {
    echo "Database query error.";
    exit;
}

// Export file as a Word Document
header("Content-type: application/vnd.ms-word");
header("Content-Disposition: attachment;Filename={$name}_agreement.doc");
echo "<html>";
echo "<meta http-equiv=\"Content-Type\" content=\"text/html; charset=Windows-1252\">";
echo "<body>";

// Start outputting the agreement content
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
    <link rel="icon" href="media/logo.png" type="image/png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agreement</title>
    <title>SolarEase | Solar CRM</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            
            line-height: 1.6;
            font-size: 11pt; /* Set font size to 12pt */
        }
        h1 {
            text-align: center;
        }
        .agreement-section {
            margin-bottom: 20px;
            text-align: justify;
        }
        .agreement-section1 {
            margin-bottom: 20px;
        }
        .agreement-section2 {
            margin-bottom: 20px;
        }
        @page {
            size: A4; /* Set the page size to A4 */
            
        }
        .container {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 20px;
        }

        .left, .right {
            text-align: left;
        }

        .left p, .right p {
            margin: 0;
            padding: 0;
        }

        .underline {
            text-decoration: underline;
        }

        .signature-line {
            border-top: 1px solid black;
            width: 300px;
            margin-top: 5px;
        }

        .spacing {
            margin-bottom: 10px;
        }
        table {
            width: 100%;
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

    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
     <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>

    <div class="agreement-section">
        <p>This Agreement is made and entered into at <strong><?php echo $customers['city']; ?></strong> on the date <strong><?php echo date('d/m/Y', strtotime($customers['created_at'])); ?></strong> between the Eligible Consumer <strong><?php echo $customers['name']; ?></strong> having premises at <strong><?php echo $customers['address']; ?></strong> and Consumer No. <strong><?php echo $customers['consumer_no']; ?></strong> as the first Party.</p>
    </div>

    <p style="text-align: center;">AND</p>

    <div class="agreement-section">
        <p>The Distribution Licensee <b> M.S.E.D.C.L </b> (hereinafter referred to as 'the Licensee') and having its Registered Office at <b> Hong Kong Bank Building MG Road Fort Mumbai-400 001 </b >as second Party of this Agreement;</p>
    </div>

    <div class="agreement-section">
        <p>Whereas the Eligible Consumer has applied to the Licensee for approval of a Net Metering Arrangement under the provisions of the Maharashtra Electricity Regulatory Commission (Net Metering for Roof-top Solar Photo Voltaic Systems) Regulations 2015 ('the Net Metering Regulations) and subsequent amendments and sought its connectivity to the Licensee's Distribution Network;</p>
        <p>And whereas the Licensee has agreed to provide Network connectivity to the Eligible Consumer for injection of electricity generated from its Roof-top Renewable Energy Generating System of <strong><?php echo $customers['required_capacity']; ?></strong> KW;</p>
    </div>

    
    <p>  Both Parties hereby agree as follows:-
    <br>
    <br>



<b>1.	Eligibility:</b>
<br>

<div class="agreement-section">
The Roof-top Renewable Energy Generating System meets the applicable norms for being integrated into the Distribution Network, and that the Eligible Consumer shall maintain the System accordingly for the duration of this Agreement.
</div>
<br>
<br>


<b>2.	Technical and Inter-connection Requirements:</b>
<br>
<br>

<div class="agreement-section">
2.1.	The metering arrangement and the inter-connection of the Roof-top Renewable Energy Generating System with the Network of the Licensee shall be as per the provisions of the Net Metering Regulations and the technical standards and norms specified by the Central Electricity Authority for connectivity of distributed generation  resources and for the installation and operation of meters.                  
</div>

<div class="agreement-section">
2.2.	The Eligible Consumer agrees, that he shall install, prior to connection of the Roof-top Renewable Energy Generating System to the Network of the Licensee, an isolation device (both automatic and in built within inverter & external manual relays); and the Licensee shall have access to it if required for the repair and maintenance of the  Distribution Network.                                      
</div>

<div class="agreement-section">
2.3.	The Licensee shall specify the interface/inter-connection point and metering point.
</div>

<div class="agreement-section">
2.4.	The Eligible Consumer shall furnish all relevant data, such as voltage, frequency, circuit breaker, isolator position in his System, as and when required by the Licensee.
</div>

<b>3.	Safety:</b>
<br>
<br>

<div class="agreement-section">
3.1	The equipment connected to the Licensee's Distribution System shall be compliant with relevant International (IEEE/IEC) or Indian Standards (BIS), as the case may be, and the installation of electrical equipment shall comply with the requirements specified by the Central Electricity Authority regarding safety and electricity supply.
</div>

<div class="agreement-section">
3.2	The design, installation, maintenance and operation of the Roof-top Renewable Energy Generating System shall be undertaken in a manner conducive to the safety of the Roof-top Renewable Energy Generating System as well as the Licensee's Network.
</div>

<div class="agreement-section">
3.3	If, at any time, the Licensee determines that the Eligible Consumer's Roof-top Renewable Energy Generating System is causing or may cause damage to and/or results in the Licensee's other consumers or its assets, the Eligible Consumer shall disconnect the Roof-top Renewable Energy Generating System from the distribution Network upon direction from the Licensee, and shall undertake corrective measures at his own expense prior to re-connection.
</div>

<div class="agreement-section">
3.4	The Licensee shall not be responsible for any accident resulting in injury to human beings or animals or damage to property that may occur due to back- feeding from the Roof-top Renewable Energy Generating System when the grid supply is off. The Licensee may disconnect the installation at any time in the event of such exigencies to prevent such accident.
</div>

<b>4.	Other Clearances and Approvals:</b>
<br>
<br>

<div class="agreement-section">
The Eligible Consumer shall obtain any statutory approvals and clearances that may be required, such as from the Electrical Inspector or the municipal or other authorities, before connecting the Roof-top Renewable Energy Generating System to the distribution Network.
</div>
<br>
<br>

<b>5.	Period of Agreement, and Termination:</b>
<br>
<br>

This Agreement shall be for a period for 20 years, but may be terminated prematurely 
<br>

(a)	By mutual consent; or
<br>
(b)	By the Eligible Consumer, by giving 30 days' notice to the Licensee;
<br>
(c)	By the Licensee, by giving 30 days' notice, if the Eligible Consumer breaches any terms of this Agreement or the provisions of the Net Metering Regulations and does not remedy such breach within 30 days, or such other reasonable period as may be provided, of receiving notice of such breach, or for 
<br>
(d)	any other valid reason communicated by the Licensee in writing.
<br>
<br>

<b>6.	Access and Disconnection:</b>
<br>
<br>

<div class="agreement-section">
6.1.	The Eligible Consumer shall provide access to the Licensee to the metering equipment and disconnecting devices of Roof-top Renewable Energy Generating System, both automatic and manual, by the Eligible Consumer.
</div>

<div class="agreement-section">
6.2.	If, in an emergent or outage situation, the Licensee cannot access the disconnecting devices of the Roof-top Renewable Energy Generating System, both automatic and manual, it may disconnect power supply to the premises.
</div>

<div class="agreement-section">
6.3  	Upon termination of this Agreement under Clause 5, the Eligible Consumer shall disconnect the Roof-top Renewable Energy Generating System forthwith from the Network of the Licensee.
</div>


<b>7.	Liabilities:</b>
<br>
<br>

<div class="agreement-section">
7.1.	The Parties shall indemnify each other for damages or adverse effects of either Party's negligence or misconduct during the installation of the Roof-top Renewable Energy Generating System, connectivity with the distribution Network and operation of the System.
</div>

<div class="agreement-section">
7.2.	The Parties shall not be liable to each other for any loss of profits or revenues, business interruption losses, loss of contract or goodwill, or for indirect, consequential, incidental or special damages including, but not limited to, punitive or exemplary damages, whether any of these liabilities, losses or damages arise in contract, or otherwise.
</div>


<b>8.	Commercial Settlement:</b>
<br>
<br>

<div class="agreement-section">
8.1.	The commercial settlements under this Agreement shall be in accordance with the Net Metering Regulations.
</div>

<div class="agreement-section">
8.2.	The Licensee shall not be liable to compensate the Eligible Consumer if his Roof- top Renewable Energy Generating System is unable to inject surplus power generated into the Licensee's Network on account of failure of power supply in the grid/Network.
</div>

<div class="agreement-section">
8.3.	The existing metering System, if not in accordance with the Net Metering Regulations, shall be replaced by a bi-directional meter (whole current/CT operated) or a pair of meters (as per the definition of 'Net Meter' in the Regulations), and a separate generation meter may be provided to measure Solar power generation. The bi-directional meter (whole current/CT operated) or pair of meters shall be installed at the inter-connection point to the Licensee's Network for recording export and import of energy.
</div>

<div class="agreement-section">
8.4.	The unidirectional and bi-directional or pair of meters shall be fixed in separate meter boxes in the same proximity.
</div>

<div class="agreement-section">
8.5.	The Licensee shall issue monthly electricity bill for the net metered energy on the scheduled date of meter reading. If the exported energy exceeds the imported energy, the Licensee shall show the net energy exported as credited Units of electricity as specified in the Net Metering Regulations, 2015. If the exported energy is less than the imported energy, the Eligible Consumer shall pay the Distribution Licensee for the net energy imported at the prevailing tariff approved by the Commission for the consumer category to which he belongs.
</div>


<b>9.	Connection Costs:</b>
<br>
<br>

<div class="agreement-section">
The Eligible Consumer shall bear all costs related to the setting up of the Roof-top Renewable Energy Generating System, excluding the Net Metering Arrangement costs.
</div>


10.	Dispute Resolution:</b>
<br>
<br>

<div class="agreement-section">
10.1	Any dispute arising under this Agreement shall be resolved promptly, in good faith and in an equitable manner by both the Parties.
</div>

<div class="agreement-section">
10.2	The Eligible Consumer shall have recourse to the concerned Consumer Grievance Redresser Forum constituted under the relevant Regulations in respect of any grievance regarding billing which has not been redressed by the Licensee.
</div>
</p>

    

    <!-- Rest of the agreement content -->

    <div class="agreement-section">
        <p>In witness of <strong>____________________________________________</strong> for and on behalf of Eligible Consumer and 
        <br>
    </div>
    <div class="agreement-section">
        Shri. <strong>_____________________________________________</strong> for and on behalf of MSEDCL agree to this agreement.</p>
    <div class="agreement-section">
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>

    <div class="container">
       <table>
        <tr>
            <td><span class="underline">Shri.__________________________ </span><br>For and on behalf of Eligible Consumer</td>
            <td><span class="underline">Shri.__________________________</span><br>for and on behalf of MSEDCL</td>
        </tr>
    </table>
    </div>

        
    
</body>
</html>

<?php
// End output buffering
ob_end_flush();
?>
