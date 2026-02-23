<?php
session_start(); // Start the session

// Check if the user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php"); // Redirect to login page if not logged in
    exit();
}

// Include config file
require_once "config.php";

// Initialize variables
$status = "";
$customer_id = "";
$customer_name = "";
$customer_phone = "";

// Function to save the photo path in the database
function savePhotoPath($photoPath, $customerId) {
    global $link;

    // Save the photo path in the database (file path)
    $update_query = "UPDATE customers SET photo_path = ? WHERE id = ?";
    $update_stmt = mysqli_prepare($link, $update_query);
    mysqli_stmt_bind_param($update_stmt, 'si', $photoPath, $customerId);

    if (mysqli_stmt_execute($update_stmt)) {
        return true;
    } else {
        echo "Error updating record: " . mysqli_error($link);
        return false;
    }
}

// Handle the form submission when a photo is captured
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['photo_path']) && isset($_GET['customer_id'])) {
        // Get the customer ID and captured photo path
        $customer_id = $_GET['customer_id'];
        $photo_path = $_POST['photo_path']; // Get the captured photo data (base64 encoded)

        // If the photo path is empty, show an error
        if (empty($photo_path)) {
            echo "Error: A photo must be captured.";
        } else {
            // Decode the base64 encoded image and save it as a file
            $imageData = base64_decode(explode(',', $photo_path)[1]); // Remove the base64 prefix
            
            // Generate a unique name for the image
            $fileName = 'photo_' . time() . '.jpg';
            $filePath = 'media/' . $fileName;

            // Save the image to the media folder
            if (file_put_contents($filePath, $imageData)) {
                // Save the photo path to the database (path to the image)
                if (savePhotoPath($filePath, $customer_id)) {
                    echo "Photo successfully uploaded and saved!";
                    header("Location: update_status_worker.php?customer_id=" . $customer_id);
                    exit();
                } else {
                    echo "Error saving the photo path to the database.";
                }
            } else {
                echo "Error saving the photo to the media folder.";
            }
        }
    }
}

// Check if customer_id is provided
if (isset($_GET['customer_id'])) {
    $customer_id = $_GET['customer_id'];

    // Fetch the current status, name, and phone for the customer
    $status_query = "SELECT installation_status, name, phone FROM customers WHERE id = ?";
    $stmt = mysqli_prepare($link, $status_query);
    mysqli_stmt_bind_param($stmt, 'i', $customer_id);
    mysqli_stmt_execute($stmt);
    $status_result = mysqli_stmt_get_result($stmt);
    $customer_data = mysqli_fetch_assoc($status_result);

    // Store the current values
    $customer_name = $customer_data['name'];
    $customer_phone = $customer_data['phone'];

    // Close the statement
    mysqli_stmt_close($stmt);
} else {
    // If no customer id is provided, redirect to the customers list page
    header("Location: order_detail_worker.php");
    exit();
}

// Close the database connection
mysqli_close($link);
?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Customer Photo</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f2f5;
            color: #333;
            padding: 10px;
        }

        .wrapper {
            width: 100%;
            margin: 0 auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 25px;
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        h4 {
            color: #007bff;
        }

        .form-group {
            margin-top: 20px;
        }

        .btn {
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 500;
            padding: 10px 20px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        #captured-photo {
            max-width: 100%;
            max-height: auto;
            margin-top: 20px;
        }

        #video {
            width: 100%;     /* Adjust width to 100% of its container */
            height: auto;    /* Maintain aspect ratio */
            max-width: 1080px; /* Set max width for the video element */
            margin-top: 20px;
        }

        canvas {
            display: none;
        }
    </style>
</head>
<body>
<div class="wrapper">
    <h4>Submit Customer Photo</h4>
    <p>Customer: <strong><?php echo htmlspecialchars($customer_name); ?></strong></p>
    <p>Phone: <strong><?php echo htmlspecialchars($customer_phone); ?></strong></p>

    <form id="photo-form" method="post">
    <!-- Camera Initialization (auto on page load) -->

    <video id="video" width="320" height="240" autoplay></video>
    <canvas id="canvas" width="1080" height="1440"></canvas>

    <div class="form-group">
        <label for="capture-photo">Capture Photo</label><br>
        <button type="button" class="btn btn-secondary" id="capture-photo">Capture Photo</button>
    </div>

    <!-- Camera Selection Dropdown -->
    <div class="form-group">
        <label for="camera-select">Select Camera</label>
        <select id="camera-select" class="form-control">
            <!-- Camera options will be populated dynamically -->
        </select>
    </div>

    <div class="form-group">
        <img id="captured-photo" src="" alt="">
        <input type="hidden" id="photo-path" name="photo_path">
    </div>

    <!-- Submit Button to send photo path to the database -->
    <button type="submit" class="btn btn-primary">Submit Photo</button>
</form>

</div>

<script src="https://cdn.jsdelivr.net/npm/exif-js"></script>

<script>
    let videoElement = document.getElementById('video');
    let canvas = document.getElementById('canvas');
    let capturedPhoto = document.getElementById('captured-photo');
    let photoPathInput = document.getElementById('photo-path');
    let captureButton = document.getElementById('capture-photo');
    let cameraSelect = document.getElementById('camera-select');

    // Get available media devices (cameras)
    let videoDevices = [];

    // Function to get available media devices (cameras)
    function getDevices() {
        navigator.mediaDevices.enumerateDevices().then(devices => {
            videoDevices = devices.filter(device => device.kind === 'videoinput');

            // Populate the camera select dropdown
            cameraSelect.innerHTML = ""; // Clear existing options
            videoDevices.forEach((device, index) => {
                const option = document.createElement('option');
                option.value = device.deviceId;
                option.textContent = device.label || `Camera ${index + 1}`;
                cameraSelect.appendChild(option);
            });

            // Automatically start the camera for the first device in the list
            if (videoDevices.length > 0) {
                startCamera(videoDevices[0].deviceId);
            }
        }).catch(function (err) {
            console.log("Error: " + err);
        });
    }

    // Function to start the camera with the selected device
    function startCamera(deviceId) {
        navigator.mediaDevices.getUserMedia({
            video: { deviceId: { exact: deviceId }, width: { ideal: 1920 }, height: { ideal: 1080 } }
        }).then(function (stream) {
            videoElement.srcObject = stream;
            videoElement.style.display = 'block';  // Show video once the camera starts
        }).catch(function (err) {
            console.log("Error: " + err);
        });
    }

    // When the start camera button is clicked
    document.addEventListener('DOMContentLoaded', function () {
        getDevices();  // Fetch available devices and start the camera
    });

    // Change the camera when the user selects a new one from the dropdown
    cameraSelect.addEventListener('change', function () {
        const selectedDeviceId = cameraSelect.value;
        startCamera(selectedDeviceId);
    });

    // Capture photo when the user clicks the capture button
    captureButton.addEventListener('click', function () {
        canvas.width = 1080;
        canvas.height = 1440;

        // Draw the video frame on the canvas
        canvas.getContext('2d').drawImage(videoElement, 0, 0, canvas.width, canvas.height);

        // Get the user's geolocation
        navigator.geolocation.getCurrentPosition(function(position) {
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;
            const geotagText = `Lat: ${lat.toFixed(6)}, Long: ${lon.toFixed(6)}`;

            // Overlay the geotag text on the canvas
            const ctx = canvas.getContext('2d');
            ctx.font = 'bold 50px Arial';
            ctx.fillStyle = 'black';  // Geotag color
            ctx.fillText(geotagText, 100, 100);  // Position of the geotag (adjust if needed)

            // Convert the canvas image to a data URL
            const dataUrl = canvas.toDataURL('image/jpeg');
            
            // Add geotag to image EXIF metadata
            addGeoTagToExif(dataUrl, lat, lon, function(updatedDataUrl) {
                capturedPhoto.src = updatedDataUrl;
                photoPathInput.value = updatedDataUrl; // Store the photo path (data URL) in the hidden input
            });
        }, function(error) {
            alert('Unable to retrieve your location: ' + error.message);
        });
    });

    // Function to add geotag to image EXIF metadata
    function addGeoTagToExif(dataUrl, latitude, longitude, callback) {
        const image = new Image();
        image.src = dataUrl;
        image.onload = function() {
            const exifData = EXIF.readFromBinaryFile(dataUrlToArrayBuffer(dataUrl));

            // Modify EXIF data with geotag
            exifData.gpsLatitude = latitude;
            exifData.gpsLongitude = longitude;

            // Recreate the image with updated EXIF metadata
            const updatedDataUrl = createImageWithExif(image, exifData);
            callback(updatedDataUrl);
        };
    }

    // Helper function to convert data URL to ArrayBuffer
    function dataUrlToArrayBuffer(dataUrl) {
        const byteString = atob(dataUrl.split(',')[1]);
        const arrayBuffer = new ArrayBuffer(byteString.length);
        const view = new Uint8Array(arrayBuffer);
        for (let i = 0; i < byteString.length; i++) {
            view[i] = byteString.charCodeAt(i);
        }
        return arrayBuffer;
    }

    // Helper function to create image with EXIF metadata
    function createImageWithExif(image, exifData) {
        // This requires using a library like Exif.js or other tools to add EXIF data back
        // to the image (this part is pseudocode and would require a library for handling EXIF).
        // For now, you can send the data URL as it is, or use a library like 'piexifjs' for handling EXIF updates.
        return image.src; // Return the unchanged data URL as a placeholder
    }
</script>

</body>
</html>
