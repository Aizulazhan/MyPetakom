<?php
$eventName = isset($_GET['eventName']) ? htmlspecialchars($_GET['eventName']) : 'Unknown Event';
$dateTime = isset($_GET['dateTime']) ? htmlspecialchars($_GET['dateTime']) : 'Unknown Date';
$qrText = "Event: $eventName\nDate & Time: $dateTime";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Generate QR Code</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            padding: 40px;
            background: #eaf2fb;
        }
        .qr-container {
            background: white;
            padding: 2rem;
            display: inline-block;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
        }
        .qr-title {
            margin-bottom: 20px;
            font-size: 24px;
            color: #333;
        }
        #qrcode {
            margin: 20px auto;
        }
    </style>
</head>
<body>

<div class="qr-container">
    <div class="qr-title">QR Code for: <?php echo $eventName; ?></div>
    <div id="qrcode"></div>
    <div><strong>Date & Time:</strong> <?php echo $dateTime; ?></div>
</div>

<script>
    new QRCode(document.getElementById("qrcode"), {
        text: <?php echo json_encode($qrText); ?>,
        width: 200,
        height: 200,
        colorDark: "#000000",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });
</script>

</body>
</html>
