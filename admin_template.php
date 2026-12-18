<?php
session_start();

// Security and session validation
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
header("X-Content-Type-Options: nosniff");

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: Login.php?session_expired=true");
    exit();
}

$_SESSION['last_activity'] = time();

$registered_name = isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : 'Student';

// --- DATABASE CONNECTION START (PDO) ---
// DB connection
$host = "localhost";
$dbname = "mypetakom";
$username = "root";
$password = "";

$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
    // Use $pdo for your queries
} catch (PDOException $e) {
    die("Database connection failed.");
}
// --- DATABASE CONNECTION END ---
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Staff Administrator Dashboard - MyPetakom</title>

<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />

<style>
/* ----------- Professional Design System ----------- */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

:root {
    /* Premium Color Palette */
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
    /* Remove the light border and use sidebar color for seamless look */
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
    max-width: none;
    margin: 0 auto;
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
    border-radius: 0;
    border: none;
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
    position: relative;
    overflow: hidden;
    min-width: 120px;
    justify-content: center;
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

/* Modern Dark Blue Sidebar */
.sidebar {
    position: fixed;
    top: 80px; /* match header height */
    left: 0;
    width: 280px;
    height: calc(100vh - 80px); /* match header height */
    background: linear-gradient(180deg, var(--dark-blue-900) 0%, var(--dark-blue-800) 50%, var(--dark-blue-700) 100%);
    border-right: 1px solid var(--dark-blue-600);
    padding: var(--space-6);
    overflow-y: auto;
    z-index: 100;
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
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
    transition: all 0.3s ease;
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
    transition: all 0.3s ease;
    border-radius: var(--radius-xl);
}

.menu-item:not(.active) .menu-link:hover {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    transform: translateX(8px);
    padding-left: calc(var(--space-6) + 8px);
}

.menu-item.active .menu-link {
    color: white;
}

.menu-item.has-submenu .menu-link {
    cursor: pointer;
}

.menu-item.has-submenu .menu-link::after {
    content: '\f107';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    margin-left: auto;
    transition: transform 0.3s ease;
    opacity: 0.7;
}

.menu-item.expanded .menu-link::after {
    transform: rotate(180deg);
}

.submenu {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    background: rgba(0, 0, 0, 0.2);
    border-radius: 0 0 var(--radius-lg) var(--radius-lg);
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
    border-left: 3px solid transparent;
    position: relative;
}

.submenu-item:hover {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    border-left-color: var(--primary-400);
    padding-left: calc(var(--space-8) + 8px);
}

.submenu-item::before {
    content: '•';
    margin-right: var(--space-2);
    opacity: 0.5;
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
    margin-bottom: var(--space-2);
}

.page-subtitle {
    color: var(--neutral-500);
    font-size: 1rem;
}

/* Premium Statistics Cards */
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
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-xl);
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-500), var(--primary-600));
}

.stat-card.success::before {
    background: linear-gradient(90deg, var(--success-500), var(--success-600));
}

.stat-card.warning::before {
    background: linear-gradient(90deg, var(--warning-500), var(--warning-600));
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
}

.stat-card .stat-icon {
    background: linear-gradient(135deg, var(--primary-500), var(--primary-600));
}

.stat-card.success .stat-icon {
    background: linear-gradient(135deg, var(--success-500), var(--success-600));
}

.stat-card.warning .stat-icon {
    background: linear-gradient(135deg, var(--warning-500), var(--warning-600));
}

.stat-value {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--neutral-900);
    margin-bottom: var(--space-1);
}

.stat-label {
    color: var(--neutral-500);
    font-size: 0.875rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-change {
    display: flex;
    align-items: center;
    gap: var(--space-1);
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--success-600);
    margin-top: var(--space-2);
}

.stat-change.negative {
    color: var(--error-600);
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
    transition: all 0.2s ease;
}

.close-btn:hover {
    background: var(--neutral-200);
}

.announcement-item {
    padding: var(--space-4);
    margin-bottom: var(--space-4);
    border-radius: var(--radius-lg);
    border-left: 4px solid var(--primary-500);
    background: var(--primary-50);
    transition: all 0.2s ease;
}

.announcement-item:hover {
    transform: translateX(4px);
    box-shadow: var(--shadow-md);
}

.announcement-category {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--primary-600);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: var(--space-1);
}

.announcement-text {
    color: var(--neutral-700);
    font-size: 0.875rem;
    margin-bottom: var(--space-2);
}

.announcement-time {
    font-size: 0.75rem;
    color: var(--neutral-500);
}

/* Toggle Button */
.toggle-btn {
    position: fixed;
    top: 110px; /* was 80px, now a bit lower */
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
    display: flex;
    align-items: center;
    gap: var(--space-2);
}

.toggle-btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-xl);
}

/* Responsive Design */
@media (max-width: 1024px) {
    .sidebar {
        transform: translateX(-100%);
    }
    
    .sidebar.active {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0;
    }
    
    .announcements-panel {
        width: 100%;
        right: -100%;
    }
}

@media (max-width: 768px) {
    .navbar {
        gap: var(--space-2);
    }
    
    .nav-item {
        padding: var(--space-2) var(--space-4);
        min-width: 100px;
    }
    
    .main-content {
        padding: var(--space-4);
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .page-title {
        font-size: 1.5rem;
    }
}

/* Smooth scrollbar for sidebar */
.sidebar::-webkit-scrollbar {
    width: 6px;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.1);
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.3);
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.5);
}

/* Regular scrollbar */
::-webkit-scrollbar {
    width: 6px;
}

::-webkit-scrollbar-track {
    background: var(--neutral-100);
}

::-webkit-scrollbar-thumb {
    background: var(--neutral-300);
    border-radius: 3px;
}

::-webkit-scrollbar-thumb:hover {
    background: var(--neutral-400);
}

/* Animation utilities */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fade-in-up {
    animation: fadeInUp 0.5s ease-out;
}

/* Loading states */
.loading {
    position: relative;
    overflow: hidden;
}

.loading::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.6), transparent);
    animation: shimmer 1.5s infinite;
}

@keyframes shimmer {
    to {
        left: 100%;
    }
}
</style>

</head>
<body>

<header>
    <div class="header-container">
        <div class="logo">
            <img src="IMAGES/LOGO UMPSA.png" alt="UMP Logo" />
            <img src="IMAGES/LOGO PETAKOM.png" alt="Petakom Logo" />
            <span>My<span style="color: var(--error-500);">Petakom</span></span>
            <span>Staff Administrator<span style="color: var(--error-500);"></span></span>
        </div>
        <nav class="navbar">
            <a href="Profile_Staff.php" class="nav-item">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
            <a href="Logout.php" class="nav-item" onclick="return confirm('Are you sure you want to logout?');">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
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
            <a href="admin_template.php" class="menu-link">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        
        <li class="menu-item has-submenu">
            <div class="menu-link">
                <i class="fas fa-calendar-alt"></i>
                <span>Profile</span>
            </div>
            <div class="submenu">
                <a href="manage_student_profile.php" class="submenu-item">Manage Other Profile</a>
            </div>
        </li>
        
        
       <li class="menu-item has-submenu">
    <div class="menu-link">
        <i class="fas fa-user-check"></i>
        <span>Membership</span>
    </div>
    <div class="submenu">
        <a href="admin_membership.php" class="submenu-item">Membership Approval</a>
    </div>
</li>

<li class="menu-item has-submenu">
            <div class="menu-link">
                <i class="fas fa-award"></i>
                <span>Attendance</span>
            </div>
            <div class="submenu">
                <a href="applymerit.php" class="submenu-item">List of Attendance</a>
                <a href="view_merit_status.php" class="submenu-item">Manage Attendance</a>
            </div>
        </li>
    </ul>
</aside>

<main class="main-content">
    <div class="page-header animate-fade-in-up">
        <h1 class="page-title">Staff Administrator Dashboard</h1>
        <p class="page-subtitle">
            Welcome back, <span style="color:var(--primary-600); font-weight:600;"><?php echo $registered_name; ?></span>! Here's an overview of your activities and statistics.
        </p>
    </div>

    <!-- Replace the existing stats-grid section with this code -->
<div class="stats-grid">
    <?php
    // Query to get today's membership applications
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM `membership` WHERE DATE(applied_date) = :today");
    $stmt->bindParam(':today', $today);
    $stmt->execute();
    $todayApplications = $stmt->fetch()['count'];
    
    // Query to get yesterday's applications for comparison
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM `membership` WHERE DATE(applied_date) = :yesterday");
    $stmt->bindParam(':yesterday', $yesterday);
    $stmt->execute();
    $yesterdayApplications = $stmt->fetch()['count'];
    
    // Calculate percentage change
    $percentageChange = 0;
    if ($yesterdayApplications > 0) {
        $percentageChange = (($todayApplications - $yesterdayApplications) / $yesterdayApplications) * 100;
    }
    
    // Query to get application status breakdown for today
    $stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM `membership` WHERE DATE(applied_date) = :today GROUP BY status");
    $stmt->bindParam(':today', $today);
    $stmt->execute();
    $statusData = $stmt->fetchAll();
    
    // Prepare data for chart
    $chartLabels = [];
    $chartData = [];
    $chartColors = [];
    
    foreach ($statusData as $row) {
        $chartLabels[] = ucfirst($row['status']);
        $chartData[] = $row['count'];
        
        // Assign colors based on status
        switch(strtolower($row['status'])) {
            case 'approved':
                $chartColors[] = '#22c55e'; // success green
                break;
            case 'pending':
                $chartColors[] = '#f59e0b'; // warning orange
                break;
            case 'rejected':
                $chartColors[] = '#ef4444'; // error red
                break;
            default:
                $chartColors[] = '#6366f1'; // primary purple
        }
    }
    ?>
    
    <!-- Today's Applications Card -->
    <div class="stat-card animate-fade-in-up">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-user-plus"></i>
            </div>
        </div>
        <div class="stat-value"><?php echo $todayApplications; ?></div>
        <div class="stat-label">Today's Applications</div>
        <div class="stat-change <?php echo ($percentageChange < 0) ? 'negative' : ''; ?>">
            <i class="fas fa-arrow-<?php echo ($percentageChange >= 0) ? 'up' : 'down'; ?>"></i>
            <span><?php echo abs(round($percentageChange)) ?>% from yesterday</span>
        </div>
    </div>
    
    <!-- Application Status Breakdown Card -->
    <div class="stat-card animate-fade-in-up">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-chart-pie"></i>
            </div>
        </div>
        <div class="chart-container" style="height: 120px; margin-top: 10px;">
            <canvas id="statusChart"></canvas>
        </div>
        <div class="stat-label">Application Status</div>
    </div>
    
    <!-- Weekly Trend Card -->
    <div class="stat-card animate-fade-in-up">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
        <div class="chart-container" style="height: 120px; margin-top: 10px;">
            <canvas id="weeklyTrendChart"></canvas>
        </div>
        <div class="stat-label">Weekly Trend</div>
    </div>
</div>
        
        <div class="stat-card success animate-fade-in-up">
            <div class="stat-header">
                <div class="stat-icon">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
            </div>
            
        </div>
        
        <div class="stat-card warning animate-fade-in-up">
            <div class="stat-header">
                <div class="stat-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
            </div>
            
        </div>
        
        <div class="stat-card animate-fade-in-up">
            <div class="stat-header">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
            </div>
            
            </div>
        </div>
    </div>

    <!-- Additional dashboard content can be added here -->
</main>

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
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Status Pie Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    const statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($chartLabels); ?>,
            datasets: [{
                data: <?php echo json_encode($chartData); ?>,
                backgroundColor: <?php echo json_encode($chartColors); ?>,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 10,
                        padding: 10
                    }
                }
            }
        }
    });
    
    // Weekly Trend Chart
    <?php
    // Get weekly data
    $weeklyData = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM `membership` WHERE DATE(applied_date) = :date");
        $stmt->bindParam(':date', $date);
        $stmt->execute();
        $weeklyData[$date] = $stmt->fetch()['count'];
    }
    ?>
    
    const trendCtx = document.getElementById('weeklyTrendChart').getContext('2d');
    const trendChart = new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_map(function($date) { 
                return date('D', strtotime($date)); 
            }, array_keys($weeklyData))); ?>,
            datasets: [{
                label: 'Applications',
                data: <?php echo json_encode(array_values($weeklyData)); ?>,
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                borderColor: '#6366f1',
                borderWidth: 2,
                tension: 0.3,
                fill: true,
                pointBackgroundColor: '#6366f1',
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        display: false
                    },
                    ticks: {
                        stepSize: 1
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>
</body>
</html>