<?php
session_start();

// Absolute protection against back button and caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Strict session validation
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['userID'])) {
    header("Location: Login.php?session_expired=true");
    exit();
}

// Additional security header
header("X-Content-Type-Options: nosniff");

// Update last activity time
$_SESSION['last_activity'] = time();

// Role-based access control
$allowedRoles = ['student'];
if (!in_array(strtolower($_SESSION['role']), array_map('strtolower', $allowedRoles))) {
    header("Location: unauthorized.php");
    exit();
}

// Database connection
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

// File upload handling
$uploadMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Handle cancel application request
        if (isset($_POST['cancel_application'])) {
            $checkStmt = $pdo->prepare("SELECT ID_card FROM membership WHERE userID = ?");
            $checkStmt->execute([$_SESSION['userID']]);
            $record = $checkStmt->fetch();
            
            if ($record && $record['ID_card']) {
                // Delete the uploaded file
                if (file_exists($record['ID_card'])) {
                    unlink($record['ID_card']);
                }
                
                // Delete the membership record
                $deleteStmt = $pdo->prepare("DELETE FROM membership WHERE userID = ?");
                $deleteStmt->execute([$_SESSION['userID']]);
                
                $uploadMessage = "<h3 style='color:green;'>Application cancelled successfully!</h3><p>Your membership application has been withdrawn.</p>";
                $status = false; // Reset status
            }
        }
        // Handle file upload
        elseif (isset($_FILES['student_card'])) {
            // File validation
            if ($_FILES['student_card']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("File upload error: " . $_FILES['student_card']['error']);
            }

            $fileTmpPath = $_FILES['student_card']['tmp_name'];
            $fileName = $_FILES['student_card']['name'];
            $fileSize = $_FILES['student_card']['size'];
            $fileType = $_FILES['student_card']['type'];
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));

            // Allowed file types
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];
            if (!in_array($fileExtension, $allowedExtensions)) {
                throw new Exception("Only JPG, JPEG, PNG, and PDF files are allowed.");
            }

            // Max file size (2MB)
            $maxSize = 2 * 1024 * 1024;
            if ($fileSize > $maxSize) {
                throw new Exception("File size exceeds 2MB limit.");
            }

            // Prepare upload directory
            $uploadDir = 'uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Generate unique filename
            $newFileName = 'id_card_' . $_SESSION['userID'] . '_' . time() . '.' . $fileExtension;
            $destPath = $uploadDir . $newFileName;

            // Move uploaded file
            if (!move_uploaded_file($fileTmpPath, $destPath)) {
                throw new Exception("Failed to move uploaded file.");
            }

            // Check if membership record exists
            $checkStmt = $pdo->prepare("SELECT membershipID, ID_card FROM membership WHERE userID = ?");
            $checkStmt->execute([$_SESSION['userID']]);
            $exists = $checkStmt->fetch();

            // Delete old file if exists
            if ($exists && $exists['ID_card'] && file_exists($exists['ID_card'])) {
                unlink($exists['ID_card']);
            }

            if ($exists) {
                // Update existing record
                $stmt = $pdo->prepare("UPDATE membership SET
                    ID_card = ?,
                    status = 'pending',
                    applied_date = NOW()
                    WHERE userID = ?");
                $stmt->execute([$destPath, $_SESSION['userID']]);
            } else {
                // Insert new record
                $stmt = $pdo->prepare("INSERT INTO membership
                    (userID, status, applied_date, ID_card)
                    VALUES (?, 'pending', NOW(), ?)");
                $stmt->execute([$_SESSION['userID'], $destPath]);
            }

            $uploadMessage = "<h3 style='color:green;'>Upload successful!</h3><p>Your file has been received for review.</p>";
        }
    } catch (Exception $e) {
        // Clean up if file was uploaded but DB operation failed
        if (isset($destPath) && file_exists($destPath)) {
            unlink($destPath);
        }
        $uploadMessage = "<h3 style='color:red;'>Error:</h3><p>" . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

// Get current status
$statusStmt = $pdo->prepare("SELECT status, ID_card FROM membership WHERE userID = ?");
$statusStmt->execute([$_SESSION['userID']]);
$status = $statusStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Staff Advisor Dashboard - MyPetakom</title>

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
.action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .cancel-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background-color: #f8fafc;
            color: #dc2626;
            border: 1px solid #dc2626;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .cancel-btn:hover {
            background-color: #fee2e2;
        }
        
        .cancel-btn svg {
            width: 18px;
            height: 18px;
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

.main-content {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    background-color: #f8fafc;
    padding: 2rem;
}

.membership-card {
    width: 100%;
    max-width: 600px;
    background: white;
    border-radius: 16px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    padding: 2rem;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.card-title {
    font-size: 1.5rem;
    font-weight: 600;
    color: #1e293b;
    margin: 0;
}

.card-icon svg {
    width: 32px;
    height: 32px;
    color: #3b82f6;
}

.card-body {
    color: #475569;
    line-height: 1.6;
}

.card-description {
    margin-bottom: 2rem;
}

.notification {
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    font-weight: 500;
}

.notification.success {
    background-color: #ecfdf5;
    color: #059669;
    border-left: 4px solid #10b981;
}

.notification.error {
    background-color: #fef2f2;
    color: #dc2626;
    border-left: 4px solid #ef4444;
}

.upload-container {
    margin-top: 2rem;
}

.upload-form {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.file-upload {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.upload-label {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1.25rem;
    border: 2px dashed #cbd5e1;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s;
}

.upload-label:hover {
    border-color: #93c5fd;
    background-color: #f8fafc;
}

.upload-label svg {
    width: 20px;
    height: 20px;
    color: #3b82f6;
}

.upload-label span {
    font-weight: 500;
    color: #334155;
}

#student_card {
    display: none;
}

.file-hint {
    font-size: 0.875rem;
    color: #64748b;
    margin-top: 0.25rem;
}

.submit-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    background-color: #3b82f6;
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: background-color 0.2s;
}

.submit-btn:hover {
    background-color: #2563eb;
}

.submit-btn svg {
    width: 18px;
    height: 18px;
}

.status-card {
    margin-top: 2rem;
    padding: 1.5rem;
    background-color: #f8fafc;
    border-radius: 12px;
}

.status-title {
    font-size: 1rem;
    font-weight: 600;
    color: #334155;
    margin-bottom: 1rem;
}

.status-badge {
    display: inline-block;
    padding: 0.375rem 0.75rem;
    border-radius: 9999px;
    font-weight: 500;
    font-size: 0.875rem;
}

.status-badge.approved {
    background-color: #dcfce7;
    color: #166534;
}

.status-badge.rejected {
    background-color: #fee2e2;
    color: #991b1b;
}

.status-badge.pending {
    background-color: #fef9c3;
    color: #854d0e;
}

.file-info {
    margin-top: 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.file-name {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #475569;
    font-size: 0.875rem;
}

.file-name svg {
    width: 16px;
    height: 16px;
    color: #64748b;
}

.view-link {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #3b82f6;
    font-weight: 500;
    font-size: 0.875rem;
    text-decoration: none;
    transition: color 0.2s;
}

.view-link:hover {
    color: #2563eb;
}

.view-link svg {
    width: 14px;
    height: 14px;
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
            <span>Student<span style="color: var(--error-500);"></span></span>
        </div>
        <nav class="navbar">
            <a href="Profile_Student.php" class="nav-item">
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
            <a href="student_dashboard.php" class="menu-link">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        
        
        <li class="menu-item has-submenu">
            <div class="menu-link">
                <i class="fas fa-award"></i>
                <span>Merit Management</span>
            </div>
            <div class="submenu">
                <a href="applymerit.php" class="submenu-item">Apply Merit</a>
                <a href="view_merit_status.php" class="submenu-item">Claim Status</a>
                <a href="view_merit_status.php" class="submenu-item">View Status</a>
            </div>
        </li>
        
       <li class="menu-item has-submenu">
    <div class="menu-link">
        <i class="fas fa-user-check"></i>
        <span>Membership</span>
    </div>
    <div class="submenu">
        <a href="manage_membership_student.php" class="submenu-item">Apply Membership</a>
    </div>
</li>
    </ul>
</aside>

<main class="main-content">
        <div class="membership-card">
            <div class="card-header">
                <h2 class="card-title">Apply Membership</h2>
                <div class="card-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.5 3.75a3 3 0 00-3 3v10.5a3 3 0 003 3h15a3 3 0 003-3V6.75a3 3 0 00-3-3h-15zm9 4.5a.75.75 0 00-1.5 0v7.5a.75.75 0 001.5 0v-7.5zm1.5 0a.75.75 0 01.75-.75h3a.75.75 0 010 1.5H16.5v2.25H18a.75.75 0 010 1.5h-1.5v3a.75.75 0 01-1.5 0v-7.5zM6.636 9.78c.404-.575.867-.78 1.25-.78s.846.205 1.25.78a.75.75 0 001.228-.863C9.738 8.027 8.853 7.5 7.886 7.5c-.966 0-1.852.527-2.478 1.417-.62.882-.908 2-.908 3.083 0 1.083.288 2.201.909 3.083.625.89 1.51 1.417 2.477 1.417.967 0 1.852-.527 2.478-1.417a.75.75 0 00.136-.431V12a.75.75 0 00-.75-.75h-1.5a.75.75 0 000 1.5H9v1.648c-.37.44-.774.602-1.114.602-.383 0-.846-.205-1.25-.78C6.226 14.307 6 13.603 6 12.5s.226-1.807.636-2.72z" clip-rule="evenodd" />
                    </svg>
                </div>
            </div>

            <div class="card-body">
                <p class="card-description">
                    All FK students are eligible to apply for Petakom membership.<br>
                    To apply, please upload a copy of your student card for verification.<br>
                    Your application will be reviewed and approved by the Petakom Coordinator.
                </p>

                <?php if (!empty($uploadMessage)): ?>
                <div class="notification <?php echo strpos($uploadMessage, 'success') !== false ? 'success' : 'error'; ?>">
                    <?php echo $uploadMessage; ?>
                </div>
                <?php endif; ?>

                <div class="upload-container">
                    <?php if (!$status || $status['status'] !== 'pending'): ?>
                    <form action="manage_membership_student.php" method="POST" enctype="multipart/form-data" class="upload-form">
                        <div class="file-upload">
                            <label for="student_card" class="upload-label">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill-rule="evenodd" d="M11.47 2.47a.75.75 0 011.06 0l4.5 4.5a.75.75 0 01-1.06 1.06l-3.22-3.22V16.5a.75.75 0 01-1.5 0V4.81L8.03 8.03a.75.75 0 01-1.06-1.06l4.5-4.5z" clip-rule="evenodd" />
                                    <path fill-rule="evenodd" d="M3 15.75a.75.75 0 01.75.75v2.25a1.5 1.5 0 001.5 1.5h13.5a1.5 1.5 0 001.5-1.5V16.5a.75.75 0 011.5 0v2.25a3 3 0 01-3 3H5.25a3 3 0 01-3-3V16.5a.75.75 0 01.75-.75z" clip-rule="evenodd" />
                                </svg>
                                <span>Choose Student Card File</span>
                                <input type="file" id="student_card" name="student_card" accept=".jpg,.jpeg,.png,.pdf" required />
                            </label>
                            <p class="file-hint">Accepted formats: JPG, PNG, PDF (Max 2MB)</p>
                        </div>
                        <button type="submit" class="submit-btn">
                            Submit Application
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zm.53 5.47a.75.75 0 00-1.06 0l-3 3a.75.75 0 101.06 1.06l1.72-1.72v5.69a.75.75 0 001.5 0v-5.69l1.72 1.72a.75.75 0 101.06-1.06l-3-3z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </form>
                    <?php endif; ?>

                    <?php if ($status): ?>
                    <div class="status-card">
                        <h4 class="status-title">Application Status</h4>
                        <div class="status-badge <?php echo $status['status']; ?>">
                            <?php echo ucfirst($status['status']); ?>
                        </div>
                        
                        <?php if ($status['ID_card']): ?>
                        <div class="file-info">
                            <p class="file-name">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M5.625 1.5c-1.036 0-1.875.84-1.875 1.875v17.25c0 1.035.84 1.875 1.875 1.875h12.75c1.035 0 1.875-.84 1.875-1.875V12.75A3.75 3.75 0 0016.5 9h-1.875a1.875 1.875 0 01-1.875-1.875V5.25A3.75 3.75 0 009 1.5H5.625z" />
                                    <path d="M12.971 1.816A5.23 5.23 0 0114.25 5.25v1.875c0 .207.168.375.375.375H16.5a5.23 5.23 0 013.434 1.279 9.768 9.768 0 00-6.963-6.963z" />
                                </svg>
                                <?php echo basename($status['ID_card']); ?>
                            </p>
                            <a href="<?php echo htmlspecialchars($status['ID_card']); ?>" target="_blank" class="view-link">
                                View File
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill-rule="evenodd" d="M15.75 2.25H21a.75.75 0 01.75.75v5.25a.75.75 0 01-1.5 0V4.81L8.03 17.03a.75.75 0 01-1.06-1.06L19.19 3.75h-3.44a.75.75 0 010-1.5zm-10.5 4.5a1.5 1.5 0 00-1.5 1.5v10.5a1.5 1.5 0 001.5 1.5h10.5a1.5 1.5 0 001.5-1.5V10.5a.75.75 0 011.5 0v8.25a3 3 0 01-3 3H5.25a3 3 0 01-3-3V8.25a3 3 0 013-3h8.25a.75.75 0 010 1.5H5.25z" clip-rule="evenodd" />
                                </svg>
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($status['status'] === 'pending'): ?>
                        <form method="POST" class="action-buttons">
                            <button type="submit" name="cancel_application" class="cancel-btn" onclick="return confirm('Are you sure you want to cancel your application?');">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zm-1.72 6.97a.75.75 0 10-1.06 1.06L10.94 12l-1.72 1.72a.75.75 0 101.06 1.06L12 13.06l1.72 1.72a.75.75 0 101.06-1.06L13.06 12l1.72-1.72a.75.75 0 10-1.06-1.06L12 10.94l-1.72-1.72z" clip-rule="evenodd" />
                                </svg>
                                Cancel Application
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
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

</body>
</html>