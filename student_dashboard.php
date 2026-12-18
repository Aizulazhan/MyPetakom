<?php
session_start();

// Absolute protection against back button
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Strict session validation
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: Login.php?session_expired=true");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "mypetakom");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get the user ID from session
$userID = $_SESSION['userID'];

// Define score matrix
$scoreMatrix = [
    'international' => ['main committee' => 100, 'committee' => 70, 'participant' => 50],
    'national' => ['main committee' => 80, 'committee' => 50, 'participant' => 40],
    'state' => ['main committee' => 60, 'committee' => 40, 'participant' => 30],
    'district' => ['main committee' => 40, 'committee' => 30, 'participant' => 15],
    'UMPSA' => ['main committee' => 30, 'committee' => 20, 'participant' => 5],
];

// Calculate total score
$totalScore = 0;
$scoreQuery = "SELECT eventStatus, role FROM merit_claim WHERE userID = ? AND statusMerit = 'Approved'";
$scoreStmt = $conn->prepare($scoreQuery);
$scoreStmt->bind_param("i", $userID);
$scoreStmt->execute();
$scoreResult = $scoreStmt->get_result();

while ($row = $scoreResult->fetch_assoc()) {
    $eventStatus = strtolower($row['eventStatus']);
    $role = strtolower($row['role']);
    if (isset($scoreMatrix[$eventStatus][$role])) {
        $totalScore += $scoreMatrix[$eventStatus][$role];
    }
}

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

// Additional security header
header("X-Content-Type-Options: nosniff");

// Update last activity time
$_SESSION['last_activity'] = time();

// Optional: Role-specific access control
$allowedRoles = ['student']; // Adjust per page
if (!in_array(strtolower($_SESSION['role']), array_map('strtolower', $allowedRoles))) {
    header("Location: unauthorized.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Student Dashboard - MyPetakom</title>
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
 /* Chart container styles */
.charts-row {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin: 30px 20px;
        }

        .chart-container {
            flex: 1;
            min-width: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 20px;
        }

        .chart-container h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
            font-size: 1.3em;
        }
    
    canvas {
            width: 100% !important;
            height: 400px !important;
            margin: 0 auto;
        }

        .chart-total-score {
            text-align: center;
            margin-top: 15px;
            font-weight: bold;
            color: #333;
        }

        .chart-total-score span {
            color: #2196F3;
        }


 

        .download-section {
            text-align: right;
            margin: 20px;
            clear: both;
        }

        .download-btn {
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

        .download-btn:hover {
            background-color: #45a049;
        }

        .download-btn .material-icons-sharp {
            font-size: 20px;
        }

        #capture-area {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin: 20px;
            position: relative;
        }
        .user-info {
    display: block !important;
    visibility: visible !important;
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
                <img src="./IMAGES/LOGO UMPSA.png" alt="UMP Logo" />
                <img src="./IMAGES/LOGO PETAKOM.png" alt="Petakom Logo" />
                <span>My<span style="color: var(--error-500);">Petakom</span></span>
                <span>Student<span style="color: var(--error-500);"></span></span>
            </div>
            <nav class="navbar">
                <a href="Profile_Student.php" class="nav-item"><i class="fas fa-user"></i><span>Profile</span></a>
                <a href="Logout.php" class="nav-item" onclick="return confirm('Are you sure you want to logout?');"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </nav>
        </div>
    </header>

<button id="toggle-announcements" class="toggle-btn">
    <i class="fas fa-bell"></i>
    <span>Announcements</span>
</button>

<aside class="sidebar">
    <ul class="sidebar-menu">
        <li class="menu-item active">
            <a href="student_dashboard.php" class="menu-link">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        
        <li class="menu-item has-submenu">
            <div class="menu-link">
                <i class="fas fa-calendar-alt"></i>
                <span> Merit </span>
            </div>
            <div class="submenu">
                <a href="./claim/ClaimMerit.php" class="submenu-item">Manual Claim Merit </a>
                <a href="./claim/OngoingMerit.php" class="submenu-item"> Ongoing Merit </a>
                <a href="./claim/AwardMerit.php" class="submenu-item">Award Merit </a>
            </div>
        </li>
        
       <li class="menu-item  ">
            <a href="manage_membership_student.php" class="menu-link">
                <i class="fas fa-tachometer-alt"></i>
                <span>Membership</span>
            </a>
        </li>

    </ul>
</aside>
<main class="main-content">
    <div class="page-header animate-fade-in-up">
        <h1 class="page-title">Student Dashboard</h1>
        <p class="page-subtitle">Welcome back! Here's an overview of your merit and statistics.</p>
    </div>

<div id="capture-area">
                    <div class="user-info">
    <h2>Student Information</h2>
    <p><strong>Name:</strong> <?php echo htmlspecialchars($userData['name'] ?? 'N/A'); ?></p>
    <p><strong>Email:</strong> <?php echo htmlspecialchars($userData['email'] ?? 'N/A'); ?></p>
    <p><strong>Course:</strong> <?php echo htmlspecialchars($userData['course'] ?? 'N/A'); ?></p>
    <p><strong>Year:</strong> <?php echo htmlspecialchars($userData['year'] ?? 'N/A'); ?></p>
    <p><strong>Address:</strong> <?php echo htmlspecialchars($userData['address'] ?? 'N/A'); ?></p>
</div>


                    <!-- Charts Section -->
                    <div class="charts-row">
                        <div class="chart-container">
                            <h2>Merit Score Distribution</h2>
                            <canvas id="meritPieChart"></canvas>
                            <div class="chart-total-score">
                                Total Score: <span><?php echo $totalScore; ?></span>
                            </div>
                        </div>
                        <div class="chart-container">
                            <h2>Events by Date</h2>
                            <canvas id="eventsBarChart"></canvas>
                            <div class="chart-total-score">
                                Total Events: <span><?php 
                                    $stmtTotalEvents = $conn->prepare("SELECT COUNT(*) as total FROM merit_claim WHERE userID = ? AND statusMerit = 'Approved'");
                                    $stmtTotalEvents->bind_param("i", $userID);
                                    $stmtTotalEvents->execute();
                                    $resultTotalEvents = $stmtTotalEvents->get_result();
                                    $totalEvents = $resultTotalEvents->fetch_assoc()['total'];
                                    echo $totalEvents;
                                ?></span>
                            </div>
                        </div>
                    </div>
                </div>


        <!-- Download Section -->
        <div class="download-section">
            <button class="download-btn" onclick="downloadTableAsImage()">
                <span class="material-icons-sharp">download</span>
                Download Report
            </button>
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
 // Debug function for chart data
        function debugChartData(chartType, data) {
            console.log(`${chartType} Chart Debug:`, {
                labels: data.labels,
                data: data.datasets[0].data,
                totalDataPoints: data.datasets[0].data.length
            });
        }

        // Create Pie Chart
        function createPieChart() {
            try {
                console.log('Starting pie chart creation...');
                const ctx = document.getElementById('meritPieChart');
                
                if (!ctx) {
                    console.error('Pie chart canvas element not found!');
                    return;
                }

                <?php
                // Create new statement for pie chart
                $stmtPie = $conn->prepare("SELECT * FROM merit_claim WHERE userID = ? AND statusMerit = 'Approved' ORDER BY eventDate DESC");
                $stmtPie->bind_param("i", $userID);
                $stmtPie->execute();
                $resultPie = $stmtPie->get_result();
                
                // Initialize arrays
                $eventScores = array();
                $eventNames = array();
                $eventColors = array();

                // Color palette
                $colors = [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', 
                    '#FF9F40', '#FF6384', '#C9CBCF', '#7CB342', '#FB8C00'
                ];
                $colorIndex = 0;

                // Calculate scores for each event
                while ($row = $resultPie->fetch_assoc()) {
                    $eventStatus = strtolower($row['eventStatus']);
                    $role = strtolower($row['role']);
                    $score = isset($scoreMatrix[$eventStatus][$role]) ? $scoreMatrix[$eventStatus][$role] : 0;
                    
                    $eventScores[] = $score;
                    $eventNames[] = $row['eventName'] . ' (' . ucfirst($role) . ' - ' . ucfirst($eventStatus) . ')';
                    $eventColors[] = $colors[$colorIndex % count($colors)];
                    $colorIndex++;
                }
                ?>

                const data = {
                    labels: <?php echo json_encode($eventNames); ?>,
                    datasets: [{
                        data: <?php echo json_encode($eventScores); ?>,
                        backgroundColor: <?php echo json_encode($eventColors); ?>,
                        borderColor: '#fff',
                        borderWidth: 2
                    }]
                };

                new Chart(ctx, {
                    type: 'pie',
                    data: data,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    font: { size: 12 }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.parsed || 0;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = ((value * 100) / total).toFixed(1);
                                        return [
                                            label,
                                            `Score: ${value} points`,
                                            `Percentage: ${percentage}%`
                                        ];
                                    }
                                }
                            }
                        }
                    }
                });
            } catch (error) {
                console.error('Error creating pie chart:', error);
            }
        }

        // Create Bar Chart
        function createBarChart() {
            const ctx = document.getElementById('eventsBarChart').getContext('2d');
            
            <?php
            // Reset result pointer and prepare new statement for bar chart
            $stmtBar = $conn->prepare("SELECT * FROM merit_claim WHERE userID = ? AND statusMerit = 'Approved' ORDER BY eventDate DESC");
            $stmtBar->bind_param("i", $userID);
            $stmtBar->execute();
            $resultBar = $stmtBar->get_result();
            
            // Initialize array to store events by date
            $eventsByDate = array();

            // Group events by date
            while ($row = $resultBar->fetch_assoc()) {
                $date = date('Y-m', strtotime($row['eventDate']));
                if (!isset($eventsByDate[$date])) {
                    $eventsByDate[$date] = 0;
                }
                $eventsByDate[$date]++;
            }

            // Sort dates
            ksort($eventsByDate);

            // Prepare data for chart
            $dates = array_keys($eventsByDate);
            $counts = array_values($eventsByDate);
            $formattedDates = array_map(function($date) {
                return date('M Y', strtotime($date));
            }, $dates);
            ?>

            const data = {
                labels: <?php echo json_encode($formattedDates); ?>,
                datasets: [{
                    label: 'Number of Events',
                    data: <?php echo json_encode($counts); ?>,
                    backgroundColor: '#36A2EB',
                    borderColor: '#2196F3',
                    borderWidth: 1,
                    borderRadius: 5,
                    maxBarThickness: 50
                }]
            };

            new Chart(ctx, {
                type: 'bar',
                data: data,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1,
                                precision: 0
                            },
                            title: {
                                display: true,
                                text: 'Total Events'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Date'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                title: function(context) {
                                    return context[0].label;
                                },
                                label: function(context) {
                                    return `Total Events: ${context.parsed.y}`;
                                }
                            }
                        }
                    }
                }
            });
        }

        // Initialize charts when page loads
        window.addEventListener('load', () => {
            console.log('Page loaded, initializing charts...');
            try {
                createPieChart();
                createBarChart();
                console.log('Charts initialized successfully');
            } catch (error) {
                console.error('Error initializing charts:', error);
            }
        });

      // Enhanced download function with better error handling and debug logging
function downloadTableAsImage() {
    const element = document.getElementById('capture-area');

    // Check if the element exists
    if (!element) {
        console.error('Error: Capture area element not found!');
        return;
    }

    // Add current date and time to filename
    const date = new Date();
    const filename = 'merit-report-' + date.getFullYear() + 
                      (date.getMonth() + 1).toString().padStart(2, '0') + 
                      date.getDate().toString().padStart(2, '0') + 
                      '-' + date.getHours().toString().padStart(2, '0') + 
                      date.getMinutes().toString().padStart(2, '0');

    console.log('Starting capture of area:', element);

    // Use html2canvas with improved settings
    setTimeout(() => {
        html2canvas(element, {
            scale: 2, // Higher quality
            backgroundColor: '#ffffff',
            logging: true,  // Enable logging to the console for debugging
            useCORS: true,
            allowTaint: true,
            onclone: function(clonedDoc) {
                const clonedElement = clonedDoc.getElementById('capture-area');
                if (clonedElement) {
                    clonedElement.style.width = element.offsetWidth + 'px';
                    clonedElement.style.padding = '20px';
                    const charts = clonedElement.getElementsByTagName('canvas');
                    Array.from(charts).forEach(chart => {
                        chart.style.maxHeight = '400px';
                    });
                }
            }
        }).then(canvas => {
            // Convert to image and download
            const image = canvas.toDataURL('image/png', 1.0);
            const downloadLink = document.createElement('a');
            downloadLink.href = image;
            downloadLink.download = filename + '.png';
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
            console.log('Download link triggered successfully');
        }).catch(err => {
            console.error('Error generating image:', err);
        });
    }, 500); // Give charts time to render
}

</script>

</body>
</html>

