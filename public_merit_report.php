<?php
include('claim/connect.php');  // Updated include path

// Get userID from URL parameter
$userID = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch user information
$userStmt = $conn->prepare("SELECT name, email FROM user WHERE userID = ?");
$userStmt->bind_param("i", $userID);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userInfo = $userResult->fetch_assoc();
$userName = $userInfo['name'] ?? 'N/A';
$userEmail = $userInfo['email'] ?? 'N/A';

// Define score matrix
$scoreMatrix = [
    'international' => ['main committee' => 100, 'committee' => 70, 'participant' => 50],
    'national' => ['main committee' => 80, 'committee' => 50, 'participant' => 40],
    'state' => ['main committee' => 60, 'committee' => 40, 'participant' => 30],
    'district' => ['main committee' => 40, 'committee' => 30, 'participant' => 15],
    'UMPSA' => ['main committee' => 30, 'committee' => 20, 'participant' => 5],
];

// Fetch approved claims for the user
$sql = "SELECT * FROM merit_claim WHERE userID = ? AND statusMerit = 'Approved' ORDER BY eventDate DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userID);
$stmt->execute();
$result = $stmt->get_result();

$totalScore = 0; // Initialize total score
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Merit Score Report</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet" />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #f5f5f5;
            padding: 20px;
            max-width: 100%;
            overflow-x: hidden;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(to right, #7fb5f9, #9cd7ff);
            border-radius: 10px;
            color: #333;
        }

        .header img {
            height: 60px;
            margin: 0 10px;
        }

        .user-info {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
        }

        .user-info h2 {
            color: #333;
            margin-bottom: 10px;
            font-size: 1.2em;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            border-radius: 8px;
            overflow: hidden;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: linear-gradient(to right, #7fb5f9, #9cd7ff);
            color: #333;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .total-score {
            text-align: right;
            padding: 20px;
            font-size: 1.2em;
            font-weight: bold;
            color: #333;
            background: #f8f9fa;
            border-radius: 8px;
            margin-top: 20px;
        }

        .total-score span {
            color: #2196F3;
            font-size: 1.4em;
            margin-left: 10px;
        }

        /* Mobile Responsive Styles */
        @media screen and (max-width: 768px) {
            body {
                padding: 10px;
            }

            .container {
                padding: 10px;
            }

            table {
                display: block;
                overflow-x: auto;
            }

            th, td {
                min-width: 120px;
                font-size: 0.9em;
            }

            .header img {
                height: 40px;
            }
        }

        /* Card view for very small screens */
        @media screen and (max-width: 480px) {
            table {
                display: none;
            }

            .mobile-cards {
                display: block;
            }

            .merit-card {
                background: white;
                padding: 15px;
                margin: 10px 0;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }

            .merit-card div {
                margin: 5px 0;
            }

            .merit-card .label {
                font-weight: bold;
                color: #666;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="IMAGES/LOGO UMPSA.png" alt="UMPSA Logo">
            <img src="IMAGES/LOGO PETAKOM.png" alt="PETAKOM Logo">
            <h1>Merit Score Report</h1>
        </div>

        <div class="user-info">
            <h2>Student Information</h2>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($userName); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($userEmail); ?></p>
        </div>

        <!-- Table view for larger screens -->
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Event ID</th>
                    <th>Event Name</th>
                    <th>Role</th>
                    <th>Event Status</th>
                    <th>Event Date</th>
                    <th>Score</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result && $result->num_rows > 0) {
                    $count = 1;
                    while ($row = $result->fetch_assoc()) {
                        $eventStatus = strtolower($row['eventStatus']);
                        $role = strtolower($row['role']);
                        $score = isset($scoreMatrix[$eventStatus][$role]) ? $scoreMatrix[$eventStatus][$role] : 0;
                        $totalScore += $score;

                        echo "<tr>";
                        echo "<td>" . $count++ . "</td>";
                        echo "<td>" . htmlspecialchars($row['eventID']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['eventName']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['role']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['eventStatus']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['eventDate']) . "</td>";
                        echo "<td>" . $score . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='7'>No approved merits found.</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <!-- Card view for mobile screens -->
        <div class="mobile-cards">
            <?php
            // Reset the result pointer
            $result->data_seek(0);
            if ($result && $result->num_rows > 0) {
                $count = 1;
                while ($row = $result->fetch_assoc()) {
                    $eventStatus = strtolower($row['eventStatus']);
                    $role = strtolower($row['role']);
                    $score = isset($scoreMatrix[$eventStatus][$role]) ? $scoreMatrix[$eventStatus][$role] : 0;
                    ?>
                    <div class="merit-card">
                        <div><span class="label">No:</span> <?php echo $count++; ?></div>
                        <div><span class="label">Event ID:</span> <?php echo htmlspecialchars($row['eventID']); ?></div>
                        <div><span class="label">Event Name:</span> <?php echo htmlspecialchars($row['eventName']); ?></div>
                        <div><span class="label">Role:</span> <?php echo htmlspecialchars($row['role']); ?></div>
                        <div><span class="label">Event Status:</span> <?php echo htmlspecialchars($row['eventStatus']); ?></div>
                        <div><span class="label">Event Date:</span> <?php echo htmlspecialchars($row['eventDate']); ?></div>
                        <div><span class="label">Score:</span> <?php echo $score; ?></div>
                    </div>
                    <?php
                }
            }
            ?>
        </div>

        <div class="total-score">
            Total Merit Score: <span><?php echo $totalScore; ?></span>
        </div>
    </div>
</body>
</html>

<?php $conn->close(); ?> 
