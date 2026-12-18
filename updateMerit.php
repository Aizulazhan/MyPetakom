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

// Get claimID and userID from the URL parameters
$claimID = $_GET['claimID'];
$userID = $_GET['userID'];

// Verify that the logged-in user owns this merit claim
if ($_SESSION['userID'] != $userID) {
    header("Location: OngoingMerit.php");
    exit();
}

// If the form is submitted (via POST request), update the merit claim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $eventID = $_POST['eventID'];
    $eventName = $_POST['eventName'];
    $role = $_POST['role'];
    $eventStatus = $_POST['eventStatus'];
    $eventDate = $_POST['eventDate'];
    $eventTime = $_POST['eventTime'];

    // Prepare the SQL query to update the merit claim
    $sql = "UPDATE merit_claim SET 
            eventID = ?, 
            eventName = ?, 
            role = ?, 
            eventStatus = ?, 
            eventDate = ?, 
            eventTime = ? 
            WHERE claimID = ? AND userID = ?";

    // Prepare the statement and bind the parameters
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssii", 
        $eventID, 
        $eventName, 
        $role, 
        $eventStatus, 
        $eventDate, 
        $eventTime, 
        $claimID, 
        $userID
    );

    if ($stmt->execute()) {
        header("Location: OngoingMerit.php?message=Merit claim updated successfully");
        exit();
    } else {
        $error = "Failed to update merit claim";
    }
}

// Fetch current merit claim data
$sql = "SELECT * FROM merit_claim WHERE claimID = ? AND userID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $claimID, $userID);
$stmt->execute();
$result = $stmt->get_result();
$merit = $result->fetch_assoc();

if (!$merit) {
    header("Location: OngoingMerit.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Merit Claim</title>
    <link rel="stylesheet" href="DASHBOARD CSS.css">
    <style>
       .update-form {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }

        .btn-submit {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }

        .btn-submit:hover {
            background-color: #45a049;
        }    </style>
</head>
<body>
    <div class="update-form">
        <h2>Update Merit Claim</h2>
        
        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="eventID">Event ID</label>
                <input type="text" id="eventID" name="eventID" value="<?php echo htmlspecialchars($merit['eventID']); ?>" required>
            </div>

            <div class="form-group">
                <label for="eventName">Event Name</label>
                <input type="text" id="eventName" name="eventName" value="<?php echo htmlspecialchars($merit['eventName']); ?>" required>
            </div>

            <div class="form-group">
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    <option value="main committee" <?php if($merit['role'] == 'main committee') echo 'selected'; ?>>Main Committee</option>
                    <option value="committee" <?php if($merit['role'] == 'committee') echo 'selected'; ?>>Committee</option>
                    <option value="participant" <?php if($merit['role'] == 'participant') echo 'selected'; ?>>Participant</option>
                </select>
            </div>

            <div class="form-group">
                <label for="eventStatus">Event Status</label>
                <select id="eventStatus" name="eventStatus" required>
                    <option value="international" <?php if($merit['eventStatus'] == 'international') echo 'selected'; ?>>International</option>
                    <option value="national" <?php if($merit['eventStatus'] == 'national') echo 'selected'; ?>>National</option>
                    <option value="state" <?php if($merit['eventStatus'] == 'state') echo 'selected'; ?>>State</option>
                    <option value="district" <?php if($merit['eventStatus'] == 'district') echo 'selected'; ?>>District</option>
                    <option value="UMPSA" <?php if($merit['eventStatus'] == 'UMPSA') echo 'selected'; ?>>UMPSA</option>
                </select>
            </div>

            <div class="form-group">
                <label for="eventDate">Event Date</label>
                <input type="date" id="eventDate" name="eventDate" value="<?php echo htmlspecialchars($merit['eventDate']); ?>" required>
            </div>

            <div class="form-group">
                <label for="eventTime">Event Time</label>
                <input type="time" id="eventTime" name="eventTime" value="<?php echo htmlspecialchars($merit['eventTime']); ?>" required>
            </div>

            <button type="submit" class="btn-submit">Update Merit Claim</button>
        </form>
    </div>
</body>
</html>

<?php
// Close the database connection
$conn->close();
?>
