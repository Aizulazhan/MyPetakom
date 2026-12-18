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

// Handle approval/rejection actions
$actionMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['approve'])) {
            $membershipID = $_POST['membership_id'];
            // There is no approved_date column, so remove it from the query
            $stmt = $pdo->prepare("UPDATE membership SET status = 'approved', approved_by = ? WHERE membershipID = ?");
            $stmt->execute([$_SESSION['userID'], $membershipID]);
            $actionMessage = "<div class='notification success'>Membership approved successfully!</div>";
        } 
        elseif (isset($_POST['reject'])) {
            $membershipID = $_POST['membership_id'];
            $stmt = $pdo->prepare("UPDATE membership SET status = 'rejected', approved_by = ? WHERE membershipID = ?");
            $stmt->execute([$_SESSION['userID'], $membershipID]);
            $actionMessage = "<div class='notification error'>Membership rejected.</div>";
        }
    } catch (Exception $e) {
        $actionMessage = "<div class='notification error'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// Get pending membership applications
$stmt = $pdo->prepare("SELECT m.*, u.name, u.email 
                       FROM membership m
                       JOIN user u ON m.userID = u.userID
                       WHERE m.status = 'pending'
                       ORDER BY m.applied_date DESC");
$stmt->execute();
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get approved/rejected memberships for tracking (no approved_date; order by applied_date desc)
$stmt = $pdo->prepare("SELECT m.*, u.name, u.email, 
                       a.name as approvedByName
                       FROM membership m
                       JOIN user u ON m.userID = u.userID
                       LEFT JOIN user a ON m.approved_by = a.userID
                       WHERE m.status != 'pending'
                       ORDER BY m.applied_date DESC
                       LIMIT 50");
$stmt->execute();
$processedMemberships = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Membership Approval - Admin Dashboard</title>

<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
:root {
    --primary-50: #f0f3ff;
    --primary-100: #e0e7ff;
    --primary-500: #6366f1;
    --primary-600: #5b21b6;
    --primary-700: #4c1d95;
    --primary-900: #312e81;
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
    --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
    --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
    --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
    --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
    --space-1: 0.25rem;
    --space-2: 0.5rem;
    --space-3: 0.75rem;
    --space-4: 1rem;
    --space-6: 1.5rem;
    --space-8: 2rem;
    --space-12: 3rem;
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
.sidebar {
    position: fixed;
    top: 80px;
    left: 0;
    width: 280px;
    height: calc(100vh - 80px);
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

/* ----------- Modern Main Content Container ----------- */
.main-content {
    margin-left: 280px;
    margin-top: 80px;
    padding: 3.5rem 2.5rem 2.5rem 2.5rem;
    min-height: calc(100vh - 80px);
    background: linear-gradient(130deg, #f4f7fe 70%, #e0e7ff 100%);
    border-radius: 2.5rem 0 0 0;
    transition: background 0.3s cubic-bezier(.4,0,.2,1), box-shadow 0.3s;
    display: flex;
    flex-direction: column;
    gap: 2.3rem;
    backdrop-filter: blur(6px);
    border: 1.5px solid #f1f5fc;
    box-shadow:
      0 2px 14px 0 rgba(99,102,241,0.09),
      0 4px 32px 0 rgba(60,60,120,0.07),
      inset 0 1px 3px rgba(100, 116, 139, 0.03);
    -webkit-font-smoothing: antialiased;
}
@media (max-width: 1024px) {
    .sidebar {
        transform: translateX(-100%);
    }
    .sidebar.active {
        transform: translateX(0);
    }
    .main-content {
        margin-left: 0;
        border-radius: 0;
        padding: 2rem 1rem 1.5rem 1rem;
    }
}
@media (max-width: 700px) {
    .main-content {
        padding: 1rem .4rem;
        gap: 1.2rem;
        min-height: unset;
    }
}
.membership-container {
    display: grid;
    grid-template-columns: 1fr;
    gap: 2rem;
}
.pending-applications, .processed-memberships {
    background: white;
    border-radius: 16px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
    padding: 2rem;
}
.section-title {
    font-size: 1.5rem;
    font-weight: 600;
    color: #1e293b;
    margin-bottom: 1.5rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid #e2e8f0;
}
.application-card {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    transition: all 0.2s;
}
.application-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    transform: translateY(-2px);
}
.user-info {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}
.user-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background-color: #3b82f6;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 1.25rem;
}
.user-details {
    flex: 1;
}
.user-name {
    font-weight: 600;
    color: #1e293b;
}
.user-email {
    color: #64748b;
    font-size: 0.875rem;
}
.application-details {
    margin-top: 1rem;
}
.detail-row {
    display: flex;
    margin-bottom: 0.5rem;
}
.detail-label {
    font-weight: 500;
    color: #475569;
    min-width: 120px;
}
.detail-value {
    color: #1e293b;
}
.action-buttons {
    display: flex;
    gap: 1rem;
    margin-top: 1.5rem;
}
.approve-btn, .reject-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
}
.approve-btn {
    background-color: #10b981;
    color: white;
}
.approve-btn:hover {
    background-color: #059669;
}
.reject-btn {
    background-color: #f43f5e;
    color: white;
}
.reject-btn:hover {
    background-color: #e11d48;
}
.file-link {
    color: #3b82f6;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.2s;
}
.file-link:hover {
    color: #2563eb;
    text-decoration: underline;
}
.processed-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1rem;
}
.processed-table th, .processed-table td {
    padding: 0.75rem 1rem;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}
.processed-table th {
    background-color: #f8fafc;
    font-weight: 600;
    color: #475569;
}
.processed-table tr:hover {
    background-color: #f8fafc;
}
.status-badge {
    display: inline-block;
    padding: 0.375rem 0.75rem;
    border-radius: 9999px;
    font-weight: 500;
    font-size: 0.875rem;
}
.status-approved {
    background-color: #dcfce7;
    color: #166534;
}
.status-rejected {
    background-color: #fee2e2;
    color: #991b1b;
}
.status-pending {
    background-color: #fef9c3;
    color: #854d0e;
}
.empty-state {
    text-align: center;
    padding: 2rem;
    color: #64748b;
}
.empty-icon {
    font-size: 3rem;
    color: #cbd5e1;
    margin-bottom: 1rem;
}
@media (max-width: 768px) {
    .user-info {
        flex-direction: column;
        align-items: flex-start;
    }
    .action-buttons {
        flex-direction: column;
    }
    .approve-btn, .reject-btn {
        width: 100%;
    }
    .processed-table {
        display: block;
        overflow-x: auto;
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
    <div class="membership-container">
        <?php if (!empty($actionMessage)) echo $actionMessage; ?>
        <div class="pending-applications">
            <h2 class="section-title">Pending Applications</h2>
            <?php if (empty($applications)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3>No pending applications</h3>
                <p>All membership applications have been processed.</p>
            </div>
            <?php else: ?>
                <?php foreach ($applications as $app): ?>
                <div class="application-card">
                    <div class="user-info">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($app['name'], 0, 1)); ?>
                        </div>
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($app['name']); ?></div>
                            <div class="user-email"><?php echo htmlspecialchars($app['email']); ?></div>
                        </div>
                    </div>
                    <div class="application-details">
                        <div class="detail-row">
                            <div class="detail-label">Applied Date:</div>
                            <div class="detail-value"><?php echo date('M j, Y g:i a', strtotime($app['applied_date'])); ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Student Card:</div>
                            <div class="detail-value">
                                <a href="<?php echo htmlspecialchars($app['ID_card']); ?>" target="_blank" class="file-link">
                                    View Document
                                </a>
                            </div>
                        </div>
                    </div>
                    <form method="POST" class="action-buttons">
                        <input type="hidden" name="membership_id" value="<?php echo $app['membershipID']; ?>">
                        <button type="submit" name="approve" class="approve-btn">
                            <i class="fas fa-check"></i> Approve
                        </button>
                        <button type="submit" name="reject" class="reject-btn">
                            <i class="fas fa-times"></i> Reject
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="processed-memberships">
            <h2 class="section-title">Processed Memberships</h2>
            <?php if (empty($processedMemberships)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-history"></i>
                </div>
                <h3>No processed memberships</h3>
                <p>Approved or rejected memberships will appear here.</p>
            </div>
            <?php else: ?>
            <table class="processed-table">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Status</th>
                        <th>Applied Date</th>
                        
                        <th>Processed By</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($processedMemberships as $member): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($member['name']); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $member['status']; ?>">
                                <?php echo ucfirst($member['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($member['applied_date'])); ?></td>
                        
                        <td><?php echo $member['approvedByName'] ?? 'System'; ?></td>
                        <td>
                            <a href="<?php echo htmlspecialchars($member['ID_card']); ?>" target="_blank" class="file-link">
                                View Doc
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</main>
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
    // Smooth animations for cards
    const cards = document.querySelectorAll('.application-card');
    cards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
    });
});
// Confirm before rejecting
document.querySelectorAll('.reject-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        if (!confirm('Are you sure you want to reject this membership application?')) {
            e.preventDefault();
        }
    });
});
</script>
</body>
</html>