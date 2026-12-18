<?php
session_start();

// Security check - make sure user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: Login.php?session_expired=true");
    exit();
}

// Database connection
$link = new mysqli("localhost", "root", "", "mypetakom", 3306);
if ($link->connect_error) {
    die("Connection failed: " . $link->connect_error);
}

// Check if eventID is provided via GET
if (!isset($_GET['eventID']) || empty($_GET['eventID'])) {
    header("Location: viewevent.php?error=No event specified for deletion");
    exit();
}

$eventID = intval($_GET['eventID']);
$userID = $_SESSION['userID']; // Make sure this matches your session user ID key

// Verify event belongs to logged-in user before deleting
$stmtCheck = $link->prepare("SELECT userID FROM event WHERE eventID = ?");
$stmtCheck->bind_param("i", $eventID);
$stmtCheck->execute();
$result = $stmtCheck->get_result();

if ($result->num_rows === 0) {
    // Event not found
    $stmtCheck->close();
    header("Location: viewevent.php?error=Event not found");
    exit();
}

$row = $result->fetch_assoc();
if ($row['userID'] != $userID) {
    // User trying to delete event that isn't theirs
    $stmtCheck->close();
    header("Location: viewevent.php?error=Unauthorized deletion attempt");
    exit();
}
$stmtCheck->close();

// Proceed to delete the event
$stmtDelete = $link->prepare("DELETE FROM event WHERE eventID = ?");
$stmtDelete->bind_param("i", $eventID);

if ($stmtDelete->execute()) {
    $stmtDelete->close();
    header("Location: viewevent.php?success=Event deleted successfully");
    exit();
} else {
    $error = $stmtDelete->error;
    $stmtDelete->close();
    header("Location: viewevent.php?error=" . urlencode($error));
    exit();
}
?>
