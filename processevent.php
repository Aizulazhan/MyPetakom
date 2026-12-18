<?php
session_start();


//$fileTmpPath = $_FILES['approval_letter']['tmp_name'];
//$fileName = basename($_FILES['approval_letter']['name']);
// Database credentials
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'mypetakom');

// Connect to database
$link = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
if (!$link) {
    die("Database connection failed: " . mysqli_connect_error());
}


// Strict session validation
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: Login.php?session_expired=true");
    exit();
}
// Process POST request only
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userID = $_SESSION['userID'];  // from your login session

    // Sanitize inputs
    $eventName = mysqli_real_escape_string($link, $_POST['event_name'] ?? '');
    $status = mysqli_real_escape_string($link, $_POST['event_status'] ?? '');
    $dateTimeRaw = $_POST['date_time'] ?? '';
    $location = mysqli_real_escape_string($link, $_POST['geolocation'] ?? '');

    // Validate required fields
    if (empty($eventName) || empty($status) || empty($dateTimeRaw) || empty($location)) {
        $_SESSION['error'] = "Please fill all required fields.";
        header("Location: registerevent.php");
        exit();
    }

    // Extract date and time from datetime-local input
    $dateTimeParts = explode('T', $dateTimeRaw);
    if (count($dateTimeParts) !== 2) {
        $_SESSION['error'] = "Invalid date/time format.";
        header("Location: registerevent.php");
        exit();
    }
    $date = $dateTimeParts[0];          // YYYY-MM-DD
    $time = $dateTimeParts[1] . ':00'; // HH:MM -> HH:MM:00

    // Handle file upload for approval letter
    if (!isset($_FILES['approval_letter']) || $_FILES['approval_letter']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = "Please upload an approval letter file.";
        header("Location: registerevent.php");
        exit();
    }

    $fileTmpPath = $_FILES['approval_letter']['tmp_name'];
    $fileName = basename($_FILES['approval_letter']['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];

    if (!in_array($fileExt, $allowedExtensions)) {
        $_SESSION['error'] = "Only PDF, JPG, JPEG, PNG files are allowed for the approval letter.";
        header("Location: registerevent.php");
        exit();
    }

    // Create upload directory if not exists
    $uploadDir = __DIR__ . '/uploads/approval_letters/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Create unique filename to avoid overwriting
    $newFileName = uniqid('approval_') . '.' . $fileExt;
    $destPath = $uploadDir . $newFileName;

    // Move the uploaded file to destination
    if (!move_uploaded_file($fileTmpPath, $destPath)) {
        $_SESSION['error'] = "Failed to upload approval letter.";
        header("Location: registerevent.php");
        exit();
    }

    // Prepare and execute the insert query
    $approvalLetterPath = 'uploads/approval_letters/' . $newFileName;  // relative path stored in DB

    $sql = "INSERT INTO event (userID, location, eventName, date, time, approval_letter, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        $_SESSION['error'] = "Database error: " . mysqli_error($link);
        header("Location: registerevent.php");
        exit();
    }

    mysqli_stmt_bind_param($stmt, "issssss", $userID, $location, $eventName, $date, $time, $approvalLetterPath, $status);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "Event registered successfully!";
        header("Location: registerevent.php");
        exit();
    } else {
        $_SESSION['error'] = "Failed to register event: " . mysqli_stmt_error($stmt);
        header("Location: registerevent.php");
        exit();
    }

} else {
    // Redirect if not POST
    header("Location: registerevent.php");
    exit();
}
