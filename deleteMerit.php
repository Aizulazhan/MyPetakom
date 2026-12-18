<?php
session_start();
include('connect.php');

// Check if user is logged in
if (!isset($_SESSION['userID'])) {
    header("Location: ../Login.php");
    exit();
}

// Check if claimID and userID are provided
if (!isset($_GET['claimID']) || !isset($_GET['userID'])) {
    header("Location: OngoingMerit.php");
    exit();
}

$claimID = $_GET['claimID'];
$userID = $_GET['userID'];

// Verify that the logged-in user owns this merit claim
if ($_SESSION['userID'] != $userID) {
    header("Location: OngoingMerit.php");
    exit();
}

// Delete the merit claim
$sql = "DELETE FROM merit_claim WHERE claimID = ? AND userID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $claimID, $userID);

if ($stmt->execute()) {
    header("Location: OngoingMerit.php?message=Merit claim deleted successfully");
} else {
    header("Location: OngoingMerit.php?error=Failed to delete merit claim");
}

$stmt->close();
$conn->close();
?>
