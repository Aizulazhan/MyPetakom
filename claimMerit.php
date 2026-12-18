<?php
// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: ../Login.php");
    exit();
}

// Include the connection file
include('connect1.php');

// Get the user ID from session
$userID = $_SESSION['userID'];

// Fetch user data from both user and student tables
$userQuery = "SELECT u.name, u.email, s.course, s.year, s.address 
              FROM user u 
              LEFT JOIN student s ON u.userID = s.userID 
              WHERE u.userID = ?";
$userStmt = $conn->prepare($userQuery);
$userStmt->bind_param("i", $userID);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userData = $userResult->fetch_assoc();

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the user ID from session
    if (!isset($_SESSION['userID'])) {
        header("Location: ../Login.php");
        exit();
    }
    

// Get the user ID from session to identify the logged-in user
    $userID = $_SESSION['userID'];
    
    // Retrieve form data
    $eventId = $_POST['eventId'];
    $eventName = $_POST['eventName'];
    $eventDate = $_POST['eventDate'];
    $eventTime = $_POST['eventTime'];
    $eventStatus = $_POST['eventStatus'];
    $role = $_POST['role'];

    // Handle the file upload
    if (isset($_FILES['attendanceFile'])) {
        $fileName = $_FILES['attendanceFile']['name'];
        $fileTmpName = $_FILES['attendanceFile']['tmp_name'];
        $fileSize = $_FILES['attendanceFile']['size'];
        $fileError = $_FILES['attendanceFile']['error'];
        $fileType = $_FILES['attendanceFile']['type'];

        // File upload validation
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        // Create uploads directory if it doesn't exist
        $uploadDir = 'C:/xampp/htdocs\/MY-PROJECT/uploads/.';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Validate file type using both extension and MIME type
        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'application/pdf'
        ];


        // Use finfo to get the MIME type of the uploaded file
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $fileTmpName);
        finfo_close($finfo);

        if (in_array($fileExtension, $allowedExtensions) && in_array($mimeType, $allowedMimeTypes)) {
            // Check for upload errors
            if ($fileError === 0) {
                if ($fileSize < 5000000) { // Limit file size to 5MB
                    // Generate a unique name for the file using timestamp and random string
                    $timestamp = time();
                    $randomString = bin2hex(random_bytes(8));
                    $fileNewName = $timestamp . '_' . $randomString . '.' . $fileExtension;
                    $fileDestination = $uploadDir . $fileNewName;

                    // Create the full file path for database storage
                    $filePathForDB = 'file:///' . str_replace('/', '\\', $_SERVER['DOCUMENT_ROOT']) . '\\MY-PROJECT\\uploads\\' . $fileNewName;

                    // Ensure the file has a valid upload
                    if (is_uploaded_file($fileTmpName)) {
                        if (move_uploaded_file($fileTmpName, $fileDestination)) {
                            // Set proper permissions
                            chmod($fileDestination, 0644);

                            // Prepare SQL to insert the data into the claimmerit table
                            $sql = "INSERT INTO merit_claim (userID, eventId, eventName, eventDate, eventTime, role, eventStatus, statusMerit, attendanceFile) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', ?)";

                            if ($stmt = $conn->prepare($sql)) {
                                // Bind the parameters
                                $stmt->bind_param("isssssss", 
                                    $userID,        // integer
                                    $eventId,       // string (varchar)
                                    $eventName,     // string (varchar)
                                    $eventDate,     // string (date)
                                    $eventTime,     // string (time)
                                    $role,          // string (varchar)
                                    $eventStatus,   // string (varchar)
                                    $filePathForDB  // string (varchar) for full file path
                                );
                                
                                // Execute the statement
                                if ($stmt->execute()) {
                                    header("Location: ClaimMerit.php?message=Merit claim submitted successfully");
                                    exit();
                                } else {
                                    header("Location: ClaimMerit.php?error=Failed to submit merit claim");
                                    exit();
                                }

                                // Close the statement
                                $stmt->close();
                            } else {
                                header("Location: ClaimMerit.php?error=System error occurred");
                                exit();
                            }
                        } else {
                            header("Location: ClaimMerit.php?error=Failed to upload file");
                            exit();
                        }
                    } else {
                        header("Location: ClaimMerit.php?error=No file uploaded or file upload failed");
                        exit();
                    }
                } else {
                    header("Location: ClaimMerit.php?error=File size is too large");
                    exit();
                }
            } else {
                header("Location: ClaimMerit.php?error=Error uploading file");
                exit();
            }
        } else {
            $errorMsg = "Invalid file type. Allowed types: JPG, JPEG, PNG, PDF";
            header("Location: ClaimMerit.php?error=" . urlencode($errorMsg));
            exit();
        }
    } else {
        header("Location: ClaimMerit.php?error=No file uploaded or file upload failed");
        exit();
    }
}

// Close the database connection
$conn->close();
?>




<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Claim Merit</title>
     <link rel="shortcut icon" href="../images/logo.png">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <link rel="stylesheet" href="DASHBOARD CSS.css">
    <style>
        h1 {
    color: black;
    text-align: center;
    font-size: 2em;
    font-weight: bold;
    letter-spacing: 2px;
    margin-bottom: 30px;
    border-bottom: 4px solid black;
    padding-bottom: 15px;
    width:130%; /* Adjust width to make it smaller */
    margin-left: auto;
    margin-right: auto;
}


        .event-form h2 {
            text-align: center;
            margin-bottom: 20px;
            color: rgb(0, 0, 0);
            font-size: 24px;
        }

        /* Form group styling */
        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: rgb(0, 0, 0);
        }

        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group input[type="time"],
        .form-group input[type="file"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #0288d1;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
            background-color: #ffffff;
            color: #000000;
        }

        .form-group input[type="text"]:focus,
        .form-group input[type="date"]:focus,
        .form-group input[type="time"]:focus,
        .form-group input[type="file"]:focus {
            border-color: #01579b;
            outline: none;
            box-shadow: 0 0 8px rgba(1, 87, 155, 0.7);
        }

        /* Button styling */
        button[type="submit"] {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            font-size: 16px;
            font-weight: bold;
            color: #ffffff;
            background-color: #d32f2f;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        button[type="submit"]:hover {
            background-color: #b71c1c;
        }

        .event-form {
            width: 130%;
            margin: 0 auto;
            padding: 20px;
            background-color: #e3f2fd;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            font-family: Arial, sans-serif;
            color: #000000;
            box-sizing: border-box;
        }

        @media (max-width: 768px) {
            .event-form {
                padding: 15px;
            }

            .event-form h2 {
                font-size: 20px;
            }

            button[type="submit"] {
                font-size: 14px;
            }
        }

        select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #0288d1;
            border-radius: 8px;
            font-size: 18px;
            background-color: #ffffff;
            color: #000000;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }

        select:focus {
            border-color: #01579b;
            outline: none;
            box-shadow: 0 0 8px rgba(1, 87, 155, 0.7);
        }

        option {
            font-size: 18px;
            padding: 10px;
        }

        select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"><path d="M5 7l5 5 5-5z"/></svg');
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 15px;
        }

        select:hover {
            border-color: #01579b;
        }

        option:hover {
            background-color: #0288d1;
            color: #ffffff;
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 4px;
            color: white;
            font-size: 16px;
            z-index: 1000;
            opacity: 0;
            transform: translateY(-20px);
            transition: all 0.5s ease;
        }

        .notification.success {
            background-color: #4CAF50;
        }

        .notification.error {
            background-color: #f44336;
        }

        .notification.show {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>

<body>
    <?php if (isset($_GET['message']) || isset($_GET['error'])): ?>
    <div class="notification <?php echo isset($_GET['message']) ? 'success' : 'error'; ?>" id="notification">
        <?php echo htmlspecialchars(isset($_GET['message']) ? $_GET['message'] : $_GET['error']); ?>
    </div>
    <?php endif; ?>

    <header>
        <div class="logo" title="MyPetakom">
            <img src="./IMAGES/LOGO UMPSA.png" alt="">
            <img src="./IMAGES/LOGO PETAKOM.png" alt="">
            <h2>My<span class="danger">Petakom</span></h2>
        </div>
        <div class="navbar">
            <a href="student_dashboard.php">
                <span class="material-icons-sharp">home</span>
                <h3>Home</h3>
            </a>
            <a href="Profile_Student.php">
                <span class="material-icons-sharp">person</span>
                <h3>PROFILE</h3>
            </a>
            <a href="manage_membership_student.php">
                <span class="material-icons-sharp">badge</span>
                <h3>MEMBERSHIP</h3>
            </a>
            <div class="dropdown">
                <a href="#" class="dropbtn">
                    <span class="material-icons-sharp">star</span>
                    <h3>MERIT</h3>
                </a>
                <div class="dropdown-content">
                    <a href="ClaimMerit.php" class="active">Claim Merit</a>
                    <a href="OngoingMerit.php">Ongoing Claim</a>
                    <a href="AwardMerit.php">Merit Awarded</a>
                </div>
            </div>
            <a href="../Logout.php" onclick="return confirm('Are you sure you want to logout?\n\nYou will need to login again to access the system.');">
                <span class="material-icons-sharp">logout</span>
                <h3>Logout</h3>
            </a>
        </div>
    </header>

    <div class="container">
        <aside>
            <div class="profile">
                <div class="top">
                    <div class="profile-photo">
                        <img src="../IMAGES/PROFILE.png" alt="">
                    </div>
                    <div class="info">
                        <p><b><?php echo htmlspecialchars($userData['name'] ?? 'N/A'); ?></b></p>
                    </div>
                </div>
                <div class="about">
                    <h5>Course</h5>
                    <p><?php echo htmlspecialchars($userData['course'] ?? 'N/A'); ?></p>
                    <h5>Year</h5>
                    <p><?php echo htmlspecialchars($userData['year'] ?? 'N/A'); ?></p>
                    <h5>Email</h5>
                    <p><?php echo htmlspecialchars($userData['email'] ?? 'N/A'); ?></p>
                    <h5>Address</h5>
                    <p><?php echo htmlspecialchars($userData['address'] ?? 'N/A'); ?></p>
                </div>
            </div>
        </aside>

        <main>
            <h1>Manual Claim Merit :</h1>
            <div class="event-form">
                <h2>Insert Your Event Info</h2>
                <form action="ClaimMerit.php" method="POST" enctype="multipart/form-data">
                    <!-- Event ID Field -->
                    <div class="form-group">
                        <label for="eventId">Event ID</label>
                        <input type="text" id="eventId" name="eventId" placeholder="Enter Event ID" required>
                    </div>

                    <div class="form-group">
                        <label for="eventName">Event Name</label>
                        <input type="text" id="eventName" name="eventName" placeholder="Enter Event Name" required>
                    </div>

                    <div class="form-group">
                        <label for="eventDate">Event Date</label>
                        <input type="date" id="eventDate" name="eventDate" required>
                    </div>

                    <div class="form-group">
                        <label for="eventTime">Event Time</label>
                        <input type="time" id="eventTime" name="eventTime" required>
                    </div>

                    <div class="form-group">
                        <label for="eventStatus">Event Status</label>
                        <select id="eventStatus" name="eventStatus" required>
                            <option value="international">International</option>
                            <option value="national">National</option>
                            <option value="state">State</option>
                            <option value="district">District</option>
                            <option value="UMPSA">UMPSA</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <option value="main committee">Main Committee</option>
                            <option value="committee">Committee</option>
                            <option value="participant">Participant</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="attendanceFile">Upload Attendance Proof</label>
                        <input type="file" id="attendanceFile" name="attendanceFile" accept=".jpg,.jpeg,.png" required>
                    </div>

                    <button type="submit">Submit</button>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Show notification
        document.addEventListener('DOMContentLoaded', function() {
            const notification = document.getElementById('notification');
            if (notification) {
                // Show notification
                setTimeout(() => {
                    notification.classList.add('show');
                }, 100);

                // Hide notification after 3 seconds
                setTimeout(() => {
                    notification.classList.remove('show');
                    // Remove from DOM after fade out
                    setTimeout(() => {
                        notification.remove();
                    }, 500);
                }, 3000);
            }
        });
    </script>
</body>

</html>
