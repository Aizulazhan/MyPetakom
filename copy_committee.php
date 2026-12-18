<?php
session_start();
require_once 'db_connect.php'; // Your database connection file

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || strtolower($_SESSION['role']) != 'staff (advisor)') {
    header("Location: Login.php");
    exit();
}

if (isset($_GET['committeeID'])) {
    $committeeID = $_GET['committeeID'];
    
    // Get original committee data
    $stmt = $conn->prepare("SELECT userID, eventID, comRoleID FROM committee WHERE committeeID = ?");
    $stmt->bind_param("i", $committeeID);
    $stmt->execute();
    $result = $stmt->get_result();
    $original = $result->fetch_assoc();
    
    if ($original) {
        // Insert new copy
        $insert = $conn->prepare("INSERT INTO committee (userID, eventID, comRoleID) VALUES (?, ?, ?)");
        $insert->bind_param("iii", $original['userID'], $original['eventID'], $original['comRoleID']);
        
        if ($insert->execute()) {
            $_SESSION['success'] = "Committee assignment copied successfully";
        } else {
            $_SESSION['error'] = "Error copying committee assignment";
        }
    }
    
    header("Location: event_manage_committee.php?eventID=" . $original['eventID']);
    exit();

    
}

?>
