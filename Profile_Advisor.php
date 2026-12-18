<?php
session_start();

// Session security
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['userID'])) {
    header("Location: Login.php?session_expired=true");
    exit();
}

// DB connection
$host = "localhost";
$dbname = "mypetakom";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Function to fetch current profile data for staff
function fetchProfileData($pdo, $userID) {
    $stmt = $pdo->prepare("
        SELECT u.name, u.email, s.department, s.salary, s.positionID
        FROM user u
        JOIN staff s ON u.userID = s.userID
        WHERE u.userID = :userID
    ");
    $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Initialize
$currentData = fetchProfileData($pdo, $_SESSION['userID']);
$editMode = isset($_GET['edit']);
$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save'])) {
        try {
            $pdo->beginTransaction();

            // Update user table
            $stmtUser = $pdo->prepare("
                UPDATE user
                SET name = :name, email = :email
                WHERE userID = :userID
            ");
            $stmtUser->execute([
                ':name' => filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING),
                ':email' => filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL),
                ':userID' => $_SESSION['userID']
            ]);

            // Update staff table
            $stmtStaff = $pdo->prepare("
                UPDATE staff
                SET department = :department, salary = :salary, positionID = :positionID
                WHERE userID = :userID
            ");
            $stmtStaff->execute([
                ':department' => filter_input(INPUT_POST, 'department', FILTER_SANITIZE_STRING),
                ':salary' => filter_input(INPUT_POST, 'salary', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
                ':positionID' => filter_input(INPUT_POST, 'positionID', FILTER_SANITIZE_STRING),
                ':userID' => $_SESSION['userID']
            ]);

            $pdo->commit();

            // Refresh data from database
            $currentData = fetchProfileData($pdo, $_SESSION['userID']);

            // Update session
            $_SESSION['name'] = $currentData['name'];
            $_SESSION['email'] = $currentData['email'];

            $message = "Profile updated successfully!";
            $editMode = false;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Error updating profile: " . $e->getMessage();
        }
    } elseif (isset($_POST['cancel'])) {
        $editMode = false;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Staff Profile - MyPetakom</title>

<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />

<!-- Place your CSS here or link your stylesheet (same as your original code) -->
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

/* ----------- Modern Main Content Overwrite ----------- */
.modern-main-content {
    background: linear-gradient(120deg, var(--primary-50) 0%, #f6f8ff 100%);
    min-height: calc(100vh - 80px);
    padding: 5.5rem 1.5rem 1.5rem 1.5rem;
    display: flex;
    align-items: flex-start;
    justify-content: center;
}
.profile-container {
    width: 100%;
    max-width: 540px;
    margin: 0 auto;
}
.profile-header {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    margin-bottom: 2rem;
    animation: fadeInUp 0.5s;
}
.profile-img-modern {
    width: 96px;
    height: 96px;
    border-radius: 50%;
    object-fit: cover;
    box-shadow: 0 6px 18px rgba(99, 102, 241, 0.13);
    border: 3px solid var(--primary-100);
    background: white;
}
.profile-title {
    font-size: 2rem;
    font-weight: 700;
    color: var(--dark-blue-900);
    margin-bottom: .25rem;
}
.profile-welcome {
    color: var(--primary-600);
    font-size: 1.1rem;
    font-weight: 500;
    letter-spacing: 0.02em;
}
.profile-content-card {
    background: white;
    border-radius: var(--radius-2xl);
    box-shadow: var(--shadow-xl);
    padding: 2.5rem 2rem;
    margin-top: 0;
    margin-bottom: 2rem;
    border: 1px solid var(--neutral-200);
    transition: box-shadow 0.2s;
    min-width: 0;
}
.profile-content-card:hover {
    box-shadow: 0 16px 32px -6px rgba(99, 102, 241, .10);
    border-color: var(--primary-100);
}
.notification-modern {
    background: linear-gradient(90deg, var(--success-500) 0%, var(--success-600) 100%);
    color: white;
    padding: 0.9rem 1.2rem;
    border-radius: var(--radius-lg);
    margin-bottom: 1.3rem;
    font-weight: 500;
    letter-spacing: 0.01em;
    box-shadow: 0 2px 8px rgba(34, 197, 94, 0.07);
    animation: fadeInUp 0.6s;
}
.profile-actions {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 1.75rem;
}
.edit-btn-modern {
    background: linear-gradient(90deg, var(--primary-500) 0%, var(--primary-600) 100%);
    color: white;
    border: none;
    border-radius: var(--radius-lg);
    padding: 0.7rem 1.5rem;
    font-size: 1rem;
    font-weight: 600;
    box-shadow: var(--shadow-md);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    letter-spacing: 0.01em;
    transition: box-shadow 0.2s, background 0.2s;
}
.edit-btn-modern:hover {
    background: linear-gradient(90deg, var(--primary-600) 0%, var(--primary-700) 100%);
    box-shadow: var(--shadow-xl);
}
.profile-details {
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 1.1rem;
}
.profile-row {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    padding: .9rem 0;
    border-bottom: 1px solid var(--neutral-200);
    font-size: 1.08rem;
}
.profile-row:last-child {
    border-bottom: none;
}
.profile-row dt {
    color: var(--primary-600);
    min-width: 110px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.6rem;
}
.profile-row dd {
    margin: 0;
    color: var(--neutral-900);
    font-weight: 500;
    font-size: 1.07rem;
}
.profile-edit-form {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}
.profile-edit-fields {
    display: flex;
    flex-direction: column;
    gap: 1.2rem;
}
.edit-field {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
}
.edit-field label {
    color: var(--primary-600);
    font-weight: 600;
    margin-bottom: 0.2rem;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 0.45rem;
}
.edit-field input {
    padding: 0.65rem 1rem;
    border: 1.5px solid var(--neutral-200);
    border-radius: var(--radius-md);
    background: var(--neutral-50);
    font-size: 1rem;
    color: var(--dark-blue-900);
    font-family: inherit;
    font-weight: 500;
    outline: none;
    transition: border-color 0.18s, box-shadow 0.18s;
}
.edit-field input:focus {
    border-color: var(--primary-500);
    box-shadow: 0 0 0 2px var(--primary-100);
}
.form-buttons-modern {
    display: flex;
    gap: 1.2rem;
    justify-content: flex-end;
}
.save-btn-modern, .cancel-btn-modern {
    border: none;
    outline: none;
    padding: 0.7rem 1.6rem;
    border-radius: var(--radius-lg);
    font-size: 1rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
    box-shadow: var(--shadow-md);
    transition: background 0.18s, box-shadow 0.18s;
}
.save-btn-modern {
    background: linear-gradient(90deg, var(--success-500), var(--success-600));
    color: white;
}
.save-btn-modern:hover {
    background: linear-gradient(90deg, var(--success-600), var(--success-500));
    box-shadow: var(--shadow-lg);
}
.cancel-btn-modern {
    background: var(--error-50);
    color: var(--error-600);
    border: 1.5px solid var(--error-500);
}
.cancel-btn-modern:hover {
    background: var(--error-500);
    color: white;
    box-shadow: var(--shadow-lg);
}
@media (max-width: 900px) {
    .profile-content-card {
        padding: 1.5rem 1rem;
    }
    .profile-container {
        max-width: 100vw;
    }
}
@media (max-width: 600px) {
    .modern-main-content {
        padding: 0.5rem;
    }
    .profile-header {
        flex-direction: column;
        gap: 0.7rem;
        align-items: flex-start;
    }
    .profile-content-card {
        padding: 1rem 0.5rem;
    }
}
/* Announcements Panel Modern */
.announcements-panel {
    position: fixed;
    top: 80px;
    right: -420px;
    width: 400px;
    height: calc(100vh - 90px);
    background: #fff;
    box-shadow: -4px 0 32px rgba(99,102,241,0.07);
    padding: 2rem 1.25rem 2rem 1.25rem;
    overflow-y: auto;
    transition: right 0.3s cubic-bezier(0.4,0,0.2,1);
    z-index: 200;
    border-radius: 1rem 0 0 1rem;
    border-left: 1.5px solid var(--primary-100);
}

.announcements-panel.active {
    right: 0;
}

.panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.5rem;
    border-bottom: 1px solid var(--neutral-200);
    padding-bottom: 0.7rem;
}

.panel-title {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--primary-600);
    letter-spacing: 0.03em;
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
    transition: background 0.18s;
    color: var(--neutral-500);
    font-size: 1.12rem;
}
.close-btn:hover {
    background: var(--neutral-200);
    color: var(--primary-500);
}

.announcements-content {
    display: flex;
    flex-direction: column;
    gap: 1.1rem;
    margin-top: 1.2rem;
}

.announcement-item {
    background: var(--primary-50);
    border-radius: var(--radius-xl);
    box-shadow: 0 2px 8px rgba(99,102,241,0.06);
    padding: 1.1rem 1.1rem 0.9rem 1.1rem;
    border-left: 5px solid var(--primary-500);
    transition: box-shadow 0.2s, border-color 0.2s;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    animation: fadeInUp 0.4s;
}
.announcement-item:hover {
    box-shadow: 0 6px 20px rgba(99,102,241,0.10);
    border-color: var(--primary-600);
}

.announcement-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: .4rem;
}

.announcement-category {
    font-size: .93rem;
    font-weight: 600;
    color: var(--primary-600);
    letter-spacing: 0.01em;
    display: flex;
    align-items: center;
    gap: .45em;
}

.announcement-time {
    font-size: 0.82rem;
    color: var(--neutral-400);
    font-weight: 400;
    letter-spacing: 0.01em;
    text-align: right;
}

.announcement-text {
    color: var(--neutral-800);
    font-size: 1.01rem;
    line-height: 1.5;
    font-weight: 500;
    margin-bottom: 0.2rem;
    margin-left: 1px;
}

/* Accent colors by type */
.card-accent-academic     { border-left-color: var(--primary-500); }
.card-accent-cocurricular { border-left-color: var(--success-500); }
.card-accent-exam         { border-left-color: var(--warning-500); }
.card-accent-event        { border-left-color: var(--error-500); }

@media (max-width: 1024px) {
    .announcements-panel {
        width: 100%;
        right: -100%;
        border-radius: 0;
        top: 80px;
    }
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
</style>

</head>
<body>

<header>
    <div class="header-container">
        <div class="logo">
            <img src="IMAGES/LOGO UMPSA.png" alt="UMP Logo" />
            <img src="IMAGES/LOGO PETAKOM.png" alt="Petakom Logo" />
            <span>My<span style="color: var(--error-500);">Petakom</span></span>
            <span>Staff Advisor<span style="color: var(--error-500);"></span></span>
        </div>
        <nav class="navbar">
            <a href="Profile_Advisor.php" class="nav-item">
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
            <a href="staff_dashboard.php" class="menu-link">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        
        <li class="menu-item has-submenu">
            <div class="menu-link">
                <i class="fas fa-calendar-alt"></i>
                <span>Event Management</span>
            </div>
            <div class="submenu">
                <a href="registerevent.php" class="submenu-item">Register Event</a>
                <a href="viewevent.php" class="submenu-item">View Events</a>
                <a href="managecommittee.php" class="submenu-item">Manage Committee</a>
            </div>
        </li>
        
        <li class="menu-item has-submenu">
            <div class="menu-link">
                <i class="fas fa-award"></i>
                <span>Merit Management</span>
            </div>
            <div class="submenu">
                <a href="applymerit.php" class="submenu-item">Apply Merit</a>
                <a href="view_merit_status.php" class="submenu-item">View Status</a>
            </div>
        </li>
        
       <li class="menu-item has-submenu">
    <div class="menu-link">
        <i class="fas fa-user-check"></i>
        <span>Attendance</span>
    </div>
    <div class="submenu">
        <a href="manage_attendance.php" class="submenu-item">Manage Attendance</a>
        <a href="submissionList.php" class="submenu-item">List of Submission</a>
    </div>
</li>
    </ul>
</aside>

<main class="main-content modern-main-content">
    <div class="profile-container">
        <div class="profile-header">
            <img src="./IMAGES/PROFILE.png" alt="Profile Picture" class="profile-img-modern">
            <div>
                <h1 class="profile-title">Staff Profile</h1>
                <p class="profile-welcome">Welcome, <?= htmlspecialchars($currentData['name'] ?? '') ?>!</p>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="notification-modern"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="profile-content-card animate-fade-in-up">
            <?php if (!$editMode): ?>
                <!-- Display Mode -->
                <div class="profile-actions">
                    <button class="edit-btn-modern" onclick="location.href='?edit=true'">
                        <span class="material-icons-sharp">edit</span> Edit Profile
                    </button>
                </div>

                <dl class="profile-details">
                    <div class="profile-row">
                        <dt><i class="fas fa-user"></i> Name</dt>
                        <dd><?= htmlspecialchars($currentData['name'] ?? '') ?></dd>
                    </div>
                    <div class="profile-row">
                        <dt><i class="fas fa-envelope"></i> Email</dt>
                        <dd><?= htmlspecialchars($currentData['email'] ?? '') ?></dd>
                    </div>
                    <div class="profile-row">
                        <dt><i class="fas fa-building"></i> Department</dt>
                        <dd><?= htmlspecialchars($currentData['department'] ?? '') ?></dd>
                    </div>
                    <div class="profile-row">
                        <dt><i class="fas fa-money-bill-wave"></i> Salary</dt>
                        <dd><?= htmlspecialchars($currentData['salary'] ?? '') ?></dd>
                    </div>
                    <div class="profile-row">
                        <dt><i class="fas fa-id-badge"></i> Position ID</dt>
                        <dd><?= htmlspecialchars($currentData['positionID'] ?? '') ?></dd>
                    </div>
                </dl>
            <?php else: ?>
                <!-- Edit Mode -->
                <form method="POST" class="profile-edit-form">
                    <div class="profile-edit-fields">
                        <div class="edit-field">
                            <label for="name"><i class="fas fa-user"></i> Name</label>
                            <input type="text" id="name" name="name" value="<?= htmlspecialchars($currentData['name'] ?? '') ?>" required>
                        </div>
                        <div class="edit-field">
                            <label for="email"><i class="fas fa-envelope"></i> Email</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($currentData['email'] ?? '') ?>" required>
                        </div>
                        <div class="edit-field">
                            <label for="department"><i class="fas fa-building"></i> Department</label>
                            <input type="text" id="department" name="department" value="<?= htmlspecialchars($currentData['department'] ?? '') ?>" required>
                        </div>
                        <div class="edit-field">
                            <label for="salary"><i class="fas fa-money-bill-wave"></i> Salary</label>
                            <input type="number" step="0.01" id="salary" name="salary" value="<?= htmlspecialchars($currentData['salary'] ?? '') ?>" required>
                        </div>
                        <div class="edit-field">
                            <label for="positionID"><i class="fas fa-id-badge"></i> Position ID</label>
                            <input type="text" id="positionID" name="positionID" value="<?= htmlspecialchars($currentData['positionID'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="form-buttons-modern">
                        <button type="submit" name="save" class="save-btn-modern">
                            <span class="material-icons-sharp">save</span> Save Changes
                        </button>
                        <button type="submit" name="cancel" class="cancel-btn-modern">
                            <span class="material-icons-sharp">cancel</span> Cancel
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</main>

<div class="announcements-panel">
    <div class="panel-header">
        <h2 class="panel-title">Announcements</h2>
        <button class="close-btn" id="close-announcements">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="announcements-content">
        <div class="announcement-item card-accent-academic">
            <div class="announcement-head">
                <span class="announcement-category"><i class="fas fa-book"></i> Academic</span>
                <span class="announcement-time">2 minutes ago</span>
            </div>
            <div class="announcement-text">Summer training internship with Live Projects applications are now open.</div>
        </div>
        <div class="announcement-item card-accent-cocurricular">
            <div class="announcement-head">
                <span class="announcement-category"><i class="fas fa-globe"></i> Co-curricular</span>
                <span class="announcement-time">10 minutes ago</span>
            </div>
            <div class="announcement-text">Global internship opportunity by Student organization. Deadline: March 15th.</div>
        </div>
        <div class="announcement-item card-accent-exam">
            <div class="announcement-head">
                <span class="announcement-category"><i class="fas fa-file-alt"></i> Examination</span>
                <span class="announcement-time">Yesterday</span>
            </div>
            <div class="announcement-text">Instructions for Mid Term Examination have been updated in the portal.</div>
        </div>
        <div class="announcement-item card-accent-event">
            <div class="announcement-head">
                <span class="announcement-category"><i class="fas fa-bolt"></i> Event</span>
                <span class="announcement-time">2 days ago</span>
            </div>
            <div class="announcement-text">Annual tech symposium registration begins next week.</div>
        </div>
    </div>
</div>

<script>
// (Same JS as your original for sidebar, announcement panel, etc)
document.addEventListener('DOMContentLoaded', function() {
    const submenuParents = document.querySelectorAll('.menu-item.has-submenu');
    
    submenuParents.forEach(parent => {
        const menuLink = parent.querySelector('.menu-link');
        const submenu = parent.querySelector('.submenu');
        
        menuLink.addEventListener('click', function(e) {
            e.preventDefault();
            
            submenuParents.forEach(otherParent => {
                if (otherParent !== parent) {
                    otherParent.classList.remove('expanded');
                    const otherSubmenu = otherParent.querySelector('.submenu');
                    otherSubmenu.style.maxHeight = null;
                }
            });
            
            parent.classList.toggle('expanded');
            
            if (parent.classList.contains('expanded')) {
                submenu.style.maxHeight = submenu.scrollHeight + 'px';
            } else {
                submenu.style.maxHeight = null;
            }
        });
    });
    
    const toggleBtn = document.getElementById('toggle-announcements');
    const panel = document.querySelector('.announcements-panel');
    const closeBtn = document.getElementById('close-announcements');
    
    toggleBtn.addEventListener('click', function() {
        panel.classList.add('active');
    });
    
    closeBtn.addEventListener('click', function() {
        panel.classList.remove('active');
    });
    
    document.addEventListener('click', function(e) {
        if (!panel.contains(e.target) && !toggleBtn.contains(e.target)) {
            panel.classList.remove('active');
        }
    });
    
    const cards = document.querySelectorAll('.stat-card');
    cards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
    });
});
</script>

</body>
</html>