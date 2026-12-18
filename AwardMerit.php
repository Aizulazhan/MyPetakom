<?php
// Add error reporting at the top of the file
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the connection file to interact with the database
include('connect.php');

// Start session to access session variables
session_start();

// Check if user is logged in
if (!isset($_SESSION['userID'])) {
    header("Location: ../Login.php");
    exit();
}


// Get the user ID from session to identify the logged-in user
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

// Debug user ID
echo "<!-- Debug: UserID = " . $userID . " -->";

// Define score matrix
$scoreMatrix = [
    'international' => ['main committee' => 100, 'committee' => 70, 'participant' => 50],
    'national' => ['main committee' => 80, 'committee' => 50, 'participant' => 40],
    'state' => ['main committee' => 60, 'committee' => 40, 'participant' => 30],
    'district' => ['main committee' => 40, 'committee' => 30, 'participant' => 15],
    'UMPSA' => ['main committee' => 30, 'committee' => 20, 'participant' => 5],
];

// Fetch approved claims for the current user with error checking
$sql = "SELECT * FROM merit_claim WHERE userID = ? AND statusMerit = 'Approved' ORDER BY eventDate DESC";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("i", $userID);
if (!$stmt->execute()) {
    die("Execute failed: " . $stmt->error);
}
$result = $stmt->get_result();
// Debug result count
echo "<!-- Debug: Number of approved claims = " . $result->num_rows . " -->";

$totalScore = 0; // Initialize total score
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Student (Award Merit) - MyPetakom</title>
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
        .award-merit {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            margin-top: 30px;
            width: auto;
            padding: 0 20px;
        }

        .award-merit table {
            width: auto%;
            border-collapse: separate;
            border-spacing: 0 10px;
            font-size: 1.2em;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            border: 1px solid #dce3ed;
            table-layout: fixed;
            min-width: 1200px;
        }

        td, th {
            padding: 16px 20px;
            text-align: center;
            color: black;
            border-bottom: 1px solid #dce3ed;
            word-wrap: break-word;
        }

        th {
            width: auto;
        }

        th:nth-child(1) { width: 5%; }   /* No */
        th:nth-child(2) { width: 15%; }  /* Event ID */
        th:nth-child(3) { width: 25%; }  /* Event Name */
        th:nth-child(4) { width: 15%; }  /* Role */
        th:nth-child(5) { width: 15%; }  /* Event Status */
        th:nth-child(6) { width: 10%; }  /* Event Date */
        th:nth-child(7) { width: 15%; }  /* Score */

        thead {
            background: linear-gradient(to right, #7fb5f9, #9cd7ff);
            color: black;
            text-transform: uppercase;
            font-weight: bold;
        }

        tbody tr {
            background-color: #f7faff;
            border: 1px solid #dce3ed;
            border-radius: 10px;
            transition: background-color 0.3s ease;
        }

        tbody tr:nth-child(odd) {
            background-color: #f2f9ff;
        }

        tbody tr:hover {
            background-color: #c6dbf7;
        }

        #capture-area {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin: 20px;
            position: relative;
        }

        .merit-title {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
            font-size: 1.5em;
            font-weight: bold;
        }

        .total-score {
            text-align: right;
            padding: 15px;
            font-size: 1.2em;
            font-weight: bold;
            color: #333;
            margin-top: 20px;
            border-top: 2px solid #eee;
        }

        .total-score span {
            color: #2196F3;
            font-size: 1.4em;
            margin-left: 10px;
        }

        .download-section {
            text-align: right;
            margin: 20px;
            clear: both;
        }

        .download-btn, .qr-btn {
            background-color: #4CAF50;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
            transition: background-color 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .qr-btn {
            background-color: #2196F3;
            margin-left: 10px;
        }

        .download-btn:hover {
            background-color: #45a049;
        }

        .qr-btn:hover {
            background-color: #1976D2;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 300px;
            text-align: center;
            border-radius: 8px;
            position: relative;
        }

        .close {
            position: absolute;
            right: 10px;
            top: 5px;
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: #000;
        }

        .qr-code-container {
            margin: 20px 0;
            background: #f5f5f5;
            padding: 20px;
            border-radius: 8px;
        }

        .qr-code-container img {
            max-width: 200px;
            height: auto;
            display: block;
            margin: 0 auto;
            background: white;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .qr-instructions {
            margin-top: 15px;
            color: #666;
            font-size: 0.9em;
        }

        .user-info {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
        }

        .user-info h2 {
            margin: 0;
            font-size: 1.2em;
            color: #333;
        }

        .user-info p {
            margin: 5px 0;
            color: #666;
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
        <h1 class="page-title">Student Awarded Merit</h1>
        <p class="page-subtitle">Here's an overview of your merit awarded .</p>
    </div>

            <div id="capture-area">
                <div class="merit-title">Merit Score Report</div>
                <div class="user-info">
                    <h2>Student Information</h2>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($userData['name'] ?? 'N/A'); ?></p>
    <p><strong>Email:</strong> <?php echo htmlspecialchars($userData['email'] ?? 'N/A'); ?></p>
    <p><strong>Course:</strong> <?php echo htmlspecialchars($userData['course'] ?? 'N/A'); ?></p>
    <p><strong>Year:</strong> <?php echo htmlspecialchars($userData['year'] ?? 'N/A'); ?></p>
    <p><strong>Address:</strong> <?php echo htmlspecialchars($userData['address'] ?? 'N/A'); ?></p>
                </div>
                <div class="award-merit">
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
                </div>
                <div class="total-score">
                    Total Merit Score: <span><?php echo $totalScore; ?></span>
                </div>
            </div>

            <div class="download-section">
                <button class="download-btn" onclick="downloadTableAsImage()">
                    <span class="material-icons-sharp">download</span>
                    Download Report
                </button>
                <button class="qr-btn" onclick="showQRCode()">
                    <span class="material-icons-sharp">qr_code</span>
                    Generate QR
                </button>
            </div>
        </main>
    </div>

    <!-- QR Code Modal -->
    <div id="qrModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>Scan QR Code</h2>
            <div class="qr-code-container">
                <img id="qrCode" src="" alt="QR Code">
            </div>
            <div class="qr-instructions">
                <p>1. Open your phone's camera</p>
                <p>2. Point it at the QR code</p>
                <p>3. Click the link that appears to view your merit report</p>
            </div>
        </div>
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
function downloadTableAsImage() {
            const element = document.getElementById('capture-area');
            
            // Add current date and time to filename
            const date = new Date();
            const filename = 'merit-report-' + date.getFullYear() + 
                           (date.getMonth() + 1).toString().padStart(2, '0') + 
                           date.getDate().toString().padStart(2, '0') + 
                           '-' + date.getHours().toString().padStart(2, '0') + 
                           date.getMinutes().toString().padStart(2, '0');

            // Wait for content to be ready
            setTimeout(() => {
                html2canvas(element, {
                    scale: 2,
                    backgroundColor: '#ffffff',
                    logging: false,
                    useCORS: true,
                    allowTaint: true,
                    onclone: function(clonedDoc) {
                        const clonedElement = clonedDoc.getElementById('capture-area');
                        if (clonedElement) {
                            clonedElement.style.width = element.offsetWidth + 'px';
                            clonedElement.style.padding = '20px';
                        }
                    }
                }).then(canvas => {
                    const image = canvas.toDataURL('image/png', 1.0);
                    const downloadLink = document.createElement('a');
                    downloadLink.href = image;
                    downloadLink.download = filename + '.png';
                    document.body.appendChild(downloadLink);
                    downloadLink.click();
                    document.body.removeChild(downloadLink);
                }).catch(err => {
                    console.error('Error generating image:', err);
                });
            }, 500);
        }

        // QR Code functions
        function showQRCode() {
            const modal = document.getElementById('qrModal');
            const qrCode = document.getElementById('qrCode');
            qrCode.src = 'generate_qr.php?id=<?php echo $userID; ?>&t=' + new Date().getTime();
            modal.style.display = 'block';
        }

        function closeModal() {
            const modal = document.getElementById('qrModal');
            modal.style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('qrModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
    <?php $conn->close(); ?>
</body>
</html>
