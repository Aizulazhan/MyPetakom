<?php
session_start();

// Security check
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: Login.php?session_expired=true");
    exit();
}

// Database connection
$link = new mysqli("localhost", "root", "", "mypetakom", 3306);
if ($link->connect_error) {
    die("Connection failed: " . $link->connect_error);
}

// Get committee member details
$committeeID = $_GET['committeeID'] ?? null;
$eventID = $_GET['eventID'] ?? null;

if (!$committeeID || !$eventID) {
    die("Invalid request");
}

// Fetch committee member details
$stmt = $conn->prepare("
    SELECT c.committeeID, u.userID, u.name, u.matricID, e.eventName, 
           cr.description AS roleName, e.eventDate
    FROM committee c
    JOIN user u ON c.userID = u.userID
    JOIN event e ON c.eventID = e.eventID
    JOIN committee_role cr ON c.comRoleID = cr.comRoleID
    WHERE c.committeeID = ? AND c.eventID = ?
");
$stmt->bind_param("ii", $committeeID, $eventID);
$stmt->execute();
$committeeMember = $stmt->get_result()->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['applymerit'])) {
    $meritType = $_POST['merit_type'];
    $points = $_POST['points'];
    $description = $_POST['description'];
    
    // Insert merit application
    $stmt = $conn->prepare("
        INSERT INTO merit_applications 
        (userID, eventID, appliedBy, meritType, points, description, status) 
        VALUES (?, ?, ?, ?, ?, ?, 'Pending')
    ");
    $appliedBy = $_SESSION['userID'];
    $stmt->bind_param("iissis", 
        $committeeMember['userID'], 
        $eventID, 
        $appliedBy, 
        $meritType, 
        $points, 
        $description
    );
    
    if ($stmt->execute()) {
        $success = "Merit application submitted successfully!";
    } else {
        $error = "Error submitting application: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Apply Merit - MyPetakom</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <style>
        /* Reuse your existing styles */
        body {
            font-family: 'Poppins', sans-serif;
            background: #f6f6f9;
            margin: 0;
        }
        .container {
            margin-left: 14rem;
            padding: 2rem;
        }
        main {
            background: #fff;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 1rem 2rem rgba(132, 139, 200, 0.18);
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        input, select, textarea {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: inherit;
        }
        button {
            background: #8ac53f;
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <?php include 'header_sidebar.php'; ?>

    <div class="container">
        <main>
            <h2>Apply Merit for Committee Member</h2>
            
            <?php if (isset($success)): ?>
                <div style="color: green; margin-bottom: 1rem;"><?= $success ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div style="color: red; margin-bottom: 1rem;"><?= $error ?></div>
            <?php endif; ?>

            <div class="form-group">
                <label>Event Name</label>
                <input type="text" value="<?= htmlspecialchars($committeeMember['eventName']) ?>" readonly>
            </div>

            <div class="form-group">
                <label>Committee Member</label>
                <input type="text" value="<?= htmlspecialchars($committeeMember['name']) ?>" readonly>
            </div>

            <div class="form-group">
                <label>Matric ID</label>
                <input type="text" value="<?= htmlspecialchars($committeeMember['matricID']) ?>" readonly>
            </div>

            <div class="form-group">
                <label>Role</label>
                <input type="text" value="<?= htmlspecialchars($committeeMember['roleName']) ?>" readonly>
            </div>

            <form method="post">
                <div class="form-group">
                    <label for="merit_type">Merit Type</label>
                    <select name="merit_type" id="merit_type" required>
                        <option value="">-- Select Merit Type --</option>
                        <option value="Participation">Participation</option>
                        <option value="Leadership">Leadership</option>
                        <option value="Organization">Organization</option>
                        <option value="Special Contribution">Special Contribution</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="points">Points</label>
                    <input type="number" name="points" id="points" min="1" max="100" required>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea name="description" id="description" rows="3" required></textarea>
                </div>

                <button type="submit" name="applymerit">Submit Application</button>
                <a href="event_manage_committee.php?eventID=<?= $eventID ?>" style="margin-left: 1rem;">
                    <button type="button">Back to Committee</button>
                </a>
            </form>
        </main>
    </div>
</body>
</html>