<?php
include('connect.php');

// Get the userID from the request
$userID = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get server IP address - force IPv4 format
$server_ip = '10.65.89.157'; // REPLACE WITH YOUR IP ADDRESS HERE

// Create the URL for the public merit report
$url = "http://{$server_ip}/MY-PROJECT/public_merit_report.php?id=" . $userID;

// Generate QR code using QR Server API
$qr_image_url = "https://api.qrserver.com/v1/create-qr-code/?data=" . urlencode($url) . "&size=200x200";

// Redirect to the QR code image
header("Location: " . $qr_image_url);
exit();
?> 
