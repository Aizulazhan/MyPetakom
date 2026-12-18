<?php
// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: ../Login.php");
    exit();
}

// Include the connection file
include('connect.php');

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
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Student (Manual Claim Merit) - MyPetakom</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

:root {
    /* Primary Color Palette */
    --primary-50: #f0f3ff;
    --primary-100: #e0e7ff;
    --primary-500: #6366f1;
    --primary-600: #5b21b6;
    --primary-700: #4c1d95;
    --primary-900: #312e81;
    
    /* Dark Blue Gradient Colors */
    --dark-blue-900: #0f172a;
    --dark-blue-800: #1e293b;
    --dark-blue-700: #334155;
    --dark-blue-600: #475569;
    --dark-blue-500: #64748b;
    
    --neutral-50: #fafafa;
    --neutral-100: #f5f5f5;
    --neutral-200: #e5e5e5;
    --neutral-300: #d4d4d4;
    --neutral-400: #a3a3a3;
    --neutral-500: #737373;
    --neutral-600: #525252;
    --neutral-700: #404040;
    --neutral-800: #262626;
    --neutral-900: #171717;
    
    --success-50: #f0fdf4;
    --success-500: #22c55e;
    --success-600: #16a34a;
    
    --warning-50: #fffbeb;
    --warning-500: #f59e0b;
    --warning-600: #d97706;
    
    --error-50: #fef2f2;
    --error-500: #ef4444;
    --error-600: #dc2626;
    
    /* Shadows */
    --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
    --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
    --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
    --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
    
    /* Spacing */
    --space-1: 0.25rem;
    --space-2: 0.5rem;
    --space-3: 0.75rem;
    --space-4: 1rem;
    --space-6: 1.5rem;
    --space-8: 2rem;
    --space-12: 3rem;
    
    /* Border Radius */
    --radius-sm: 0.375rem;
    --radius-md: 0.5rem;
    --radius-lg: 0.75rem;
    --radius-xl: 1rem;
    --radius-2xl: 1.5rem;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background: linear-gradient(135deg, var(--neutral-50) 0%, var(--primary-50) 100%);
    color: var(--neutral-700);
    line-height: 1.6;
    overflow-x: hidden;
    min-height: 100vh;
}

/* Premium Header */
header {
    height: 80px;
    background: hsl(220, 89.20%, 7.30%);
    backdrop-filter: blur(20px);
    border-bottom: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    display: flex;
    align-items: center;
    padding: 0 var(--space-8);
}

.header-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
}

.logo {
    display: flex;
    align-items: center;
    gap: var(--space-4);
    font-weight: 700;
    font-size: 1.75rem;
    color: var(--primary-600);
}

.logo img {
    width: 85px;
    height: 56px;
}

.navbar {
    display: flex;
    gap: var(--space-4);
    margin-left: auto;
}

.nav-item {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    padding: var(--space-3) var(--space-6);
    border-radius: var(--radius-xl);
    color: var(--neutral-600);
    text-decoration: none;
    font-weight: 500;
    font-size: 0.95rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.nav-item:hover,
.nav-item.active {
    background: linear-gradient(135deg, var(--dark-blue-800), var(--dark-blue-700));
    color: white;
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

.nav-item i {
    font-size: 1.1rem;
}

/* Sidebar */
.sidebar {
    position: fixed;
    top: 80px;
    left: 0;
    width: 280px;
    height: calc(100vh - 80px);
    background: linear-gradient(180deg, var(--dark-blue-900) 0%, var(--dark-blue-800) 50%, var(--dark-blue-700) 100%);
    padding: var(--space-6);
    overflow-y: auto;
    z-index: 100;
    box-shadow: 4px 0 20px rgba(0, 0, 0, 0.15);
}

.sidebar-menu {
    list-style: none;
    display: flex;
    flex-direction: column;
    gap: var(--space-3);
}

.menu-item {
    border-radius: var(--radius-xl);
    overflow: hidden;
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(10px);
}

.menu-item.active {
    background: linear-gradient(135deg, var(--primary-500), var(--primary-600));
    color: white;
    box-shadow: 0 8px 25px rgba(99, 102, 241, 0.3);
    transform: translateY(-2px);
}

.menu-link {
    display: flex;
    align-items: center;
    gap: var(--space-4);
    padding: var(--space-4) var(--space-6);
    color: rgba(255, 255, 255, 0.9);
    text-decoration: none;
    font-weight: 500;
    font-size: 0.95rem;
    border-radius: var(--radius-xl);
}

.menu-item.has-submenu .menu-link::after {
    content: '\f107';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    margin-left: auto;
}

.submenu {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    background: rgba(0, 0, 0, 0.2);
    margin-top: var(--space-1);
}

.menu-item.expanded .submenu {
    max-height: 300px;
}

.submenu-item {
    padding: var(--space-3) var(--space-8);
    color: rgba(255, 255, 255, 0.7);
    text-decoration: none;
    display: block;
    font-size: 0.875rem;
    transition: all 0.2s ease;
}

.submenu-item:hover {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    border-left-color: var(--primary-400);
    padding-left: calc(var(--space-8) + 8px);
}

/* Main Content */
.main-content {
    margin-left: 280px;
    margin-top: 64px;
    padding: var(--space-8);
    min-height: calc(100vh - 64px);
}

.page-header {
    margin-bottom: var(--space-8);
}

.page-title {
    font-size: 2rem;
    font-weight: 700;
    color: var(--neutral-900);
}

.page-subtitle {
    color: var(--neutral-500);
    font-size: 1rem;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: var(--space-6);
    margin-bottom: var(--space-8);
}

.stat-card {
    background: white;
    padding: var(--space-6);
    border-radius: var(--radius-2xl);
    box-shadow: var(--shadow-lg);
    border: 1px solid var(--neutral-200);
    position: relative;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-xl);
}

.stat-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: var(--space-4);
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: var(--radius-xl);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    color: white;
    background: linear-gradient(135deg, var(--primary-500), var(--primary-600));
}

.stat-value {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--neutral-900);
}

.stat-label {
    color: var(--neutral-500);
    font-size: 0.875rem;
    font-weight: 500;
}

/* Announcements Panel */
.announcements-panel {
    position: fixed;
    top: 64px;
    right: -400px;
    width: 400px;
    height: calc(100vh - 90px);
    background: white;
    box-shadow: -4px 0 20px rgba(0, 0, 0, 0.1);
    padding: var(--space-6);
    overflow-y: auto;
    transition: right 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 200;
}

.announcements-panel.active {
    right: 0;
}

.panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: var(--space-6);
    padding-bottom: var(--space-4);
    border-bottom: 1px solid var(--neutral-200);
}

.panel-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--neutral-900);
}

.close-btn {
    width: 32px;
    height: 32px;
    border: none;
    background: var(--neutral-100);
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

.announcement-item {
    padding: var(--space-4);
    margin-bottom: var(--space-4);
    border-radius: var(--radius-lg);
    border-left: 4px solid var(--primary-500);
    background: var(--primary-50);
}

.announcement-category {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--primary-600);
}

.announcement-text {
    color: var(--neutral-700);
    font-size: 0.875rem;
}

.announcement-time {
    font-size: 0.75rem;
    color: var(--neutral-500);
}

/* Toggle Button */
.toggle-btn {
    position: fixed;
    top: 110px;
    right: var(--space-6);
    z-index: 1100;
    padding: var(--space-3) var(--space-4);
    background: linear-gradient(135deg, var(--primary-500), var(--primary-600));
    color: white;
    border: none;
    border-radius: var(--radius-xl);
    font-weight: 600;
    font-size: 0.875rem;
    cursor: pointer;
    box-shadow: var(--shadow-lg);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.toggle-btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-xl);
}

 .event-form h2 {
            text-align: center;
            margin-bottom: 20px;
            color: rgb(0, 0, 0);
            font-size: 24px;
            width: auto;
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
            width: 100%;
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
    <!-- Notification Messages -->
    <?php if (isset($_GET['message']) || isset($_GET['error'])): ?>
    <div class="notification <?php echo isset($_GET['message']) ? 'success' : 'error'; ?>" id="notification">
        <?php echo htmlspecialchars(isset($_GET['message']) ? $_GET['message'] : $_GET['error']); ?>
    </div>
    <?php endif; ?>

    <header>
        <div class="header-container">
            <div class="logo">
                <img src="../IMAGES/LOGO UMPSA.png" alt="UMP Logo" />
                <img src="../IMAGES/LOGO PETAKOM.png" alt="Petakom Logo" />
                <span>My<span style="color: var(--error-500);">Petakom</span></span>
                <span>Student<span style="color: var(--error-500);"></span></span>
            </div>
            <nav class="navbar">
                <a href="../Profile_Student.php" class="nav-item"><i class="fas fa-user"></i><span>Profile</span></a>
                <a href="../Logout.php" class="nav-item" onclick="return confirm('Are you sure you want to logout?');"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </nav>
        </div>
    </header>

<button id="toggle-announcements" class="toggle-btn">
    <i class="fas fa-bell"></i>
    <span>Announcements</span>
</button>

<aside class="sidebar">
    <ul class="sidebar-menu">
        <li class="menu-item">
            <a href="../student_dashboard.php" class="menu-link">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        
        <li class="menu-item has-submenu active">
            <div class="menu-link">
                <i class="fas fa-calendar-alt"></i>
                <span> Merit </span>
            </div>
            <div class="submenu">
                <a href="ClaimMerit.php" class="submenu-item">Manual Claim Merit </a>
                <a href="OngoingMerit.php" class="submenu-item"> Ongoing Merit </a>
                <a href="AwardMerit.php" class="submenu-item">Award Merit </a>
            </div>
        </li>
        
       <li class="menu-item ">
            <a href="../manage_membership_student.php" class="menu-link">
                <i class="fas fa-tachometer-alt"></i>
                <span>Membership</span>
            </a>
        </li>

    </ul>
</aside>
<main class="main-content">
    <div class="page-header animate-fade-in-up">
        <h1 class="page-title">Manual Claim Merit</h1>
        <p class="page-subtitle">Here's the form for you to manual claim your merit .</p>
    </div>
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


<div class="announcements-panel">
    <div class="panel-header">
        <h2 class="panel-title">Announcements</h2>
        <button class="close-btn" id="close-announcements">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <div class="announcements-content">
        <div class="announcement-item">
            <div class="announcement-category">Academic</div>
            <div class="announcement-text">Summer training internship with Live Projects applications are now open.</div>
            <div class="announcement-time">2 minutes ago</div>
        </div>
        
        <div class="announcement-item">
            <div class="announcement-category">Co-curricular</div>
            <div class="announcement-text">Global internship opportunity by Student organization. Deadline: March 15th.</div>
            <div class="announcement-time">10 minutes ago</div>
        </div>
        
        <div class="announcement-item">
            <div class="announcement-category">Examination</div>
            <div class="announcement-text">Instructions for Mid Term Examination have been updated in the portal.</div>
            <div class="announcement-time">Yesterday</div>
        </div>
        
        <div class="announcement-item">
            <div class="announcement-category">Event</div>
            <div class="announcement-text">Annual tech symposium registration begins next week.</div>
            <div class="announcement-time">2 days ago</div>
        </div>
    </div>
</div>
 



<script>
// Enhanced sidebar functionality
document.addEventListener('DOMContentLoaded', function() {
    const submenuParents = document.querySelectorAll('.menu-item.has-submenu');
    
    submenuParents.forEach(parent => {
        const menuLink = parent.querySelector('.menu-link');
        const submenu = parent.querySelector('.submenu');
        
        menuLink.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Close other submenus
            submenuParents.forEach(otherParent => {
                if (otherParent !== parent) {
                    otherParent.classList.remove('expanded');
                    const otherSubmenu = otherParent.querySelector('.submenu');
                    otherSubmenu.style.maxHeight = null;
                }
            });
            
            // Toggle current submenu
            parent.classList.toggle('expanded');
            
            if (parent.classList.contains('expanded')) {
                submenu.style.maxHeight = submenu.scrollHeight + 'px';
            } else {
                submenu.style.maxHeight = null;
            }
        });
    });
    
    // Announcements panel toggle
    const toggleBtn = document.getElementById('toggle-announcements');
    const panel = document.querySelector('.announcements-panel');
    const closeBtn = document.getElementById('close-announcements');
    
    toggleBtn.addEventListener('click', function() {
        panel.classList.add('active');
    });
    
    closeBtn.addEventListener('click', function() {
        panel.classList.remove('active');
    });
    
    // Close panel when clicking outside
    document.addEventListener('click', function(e) {
        if (!panel.contains(e.target) && !toggleBtn.contains(e.target)) {
            panel.classList.remove('active');
        }
    });
    
    // Smooth animations for cards
    const cards = document.querySelectorAll('.stat-card');
    cards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
    });
});

// Mobile sidebar toggle (if needed)
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    sidebar.classList.toggle('active');
}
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


