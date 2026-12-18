<?php
session_start();

// Session security
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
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

// Sanitize helper
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

$message = '';
$users = [];
$positions = [];

// Fetch staff positions for form dropdown
try {
    $stmt = $pdo->query("SELECT positionID, title FROM staff_position");
    $positions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $positions = [];
}

// CREATE User
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create'])) {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = sanitize($_POST['role']);

        try {
            $pdo->beginTransaction();

            // Insert into user table
            $stmt = $pdo->prepare("INSERT INTO user (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $password, $role]);
            $userID = $pdo->lastInsertId();

            // Insert into appropriate role table
            if ($role === 'Student') {
                $stmt = $pdo->prepare("INSERT INTO student (userID, year, course, address) VALUES (?, '', '', '')");
                $stmt->execute([$userID]);
                $message = "Student user created successfully!";
            } elseif (strpos($role, 'Staff') !== false) {
                // Get positionID from form, fallback to first available if not set
                if (isset($_POST['positionID']) && is_numeric($_POST['positionID'])) {
                    $positionID = intval($_POST['positionID']);
                } elseif (!empty($positions)) {
                    $positionID = intval($positions[0]['positionID']);
                } else {
                    throw new Exception("No valid staff positions found.");
                }

                $stmt = $pdo->prepare("INSERT INTO staff (userID, department, salary, positionID) VALUES (?, '', 0, ?)");
                $stmt->execute([$userID, $positionID]);
                $message = "Staff user created successfully!";
            }

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error creating user: " . $e->getMessage();
        }
    }

    // UPDATE User
    if (isset($_POST['update'])) {
        $userID = intval($_POST['userID']);
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $role = sanitize($_POST['role']);
        $positionID = isset($_POST['positionID']) && is_numeric($_POST['positionID']) ? intval($_POST['positionID']) : null;

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("UPDATE user SET name=?, email=?, role=? WHERE userID=?");
            $stmt->execute([$name, $email, $role, $userID]);

            // Update staff/student table if role changed
            if ($role === 'Student') {
                $pdo->prepare("DELETE FROM staff WHERE userID=?")->execute([$userID]);
                $exists = $pdo->prepare("SELECT 1 FROM student WHERE userID=?");
                $exists->execute([$userID]);
                if (!$exists->fetch()) {
                    $pdo->prepare("INSERT INTO student (userID, year, course, address) VALUES (?, '', '', '')")->execute([$userID]);
                }
            } elseif (strpos($role, 'Staff') !== false) {
                $pdo->prepare("DELETE FROM student WHERE userID=?")->execute([$userID]);
                $exists = $pdo->prepare("SELECT 1 FROM staff WHERE userID=?");
                $exists->execute([$userID]);
                if (!$exists->fetch()) {
                    $insertStaff = $pdo->prepare("INSERT INTO staff (userID, department, salary, positionID) VALUES (?, '', 0, ?)");
                    $insertStaff->execute([$userID, $positionID ?? $positions[0]['positionID']]);
                } elseif ($positionID !== null) {
                    $pdo->prepare("UPDATE staff SET positionID=? WHERE userID=?")->execute([$positionID, $userID]);
                }
            }

            $pdo->commit();
            $message = "User updated successfully!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error updating user: " . $e->getMessage();
        }
    }

    // DELETE User
    if (isset($_POST['delete'])) {
        $userID = intval($_POST['userID']);

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT role FROM user WHERE userID = ?");
            $stmt->execute([$userID]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                if ($user['role'] === 'Student') {
                    $pdo->prepare("DELETE FROM student WHERE userID = ?")->execute([$userID]);
                } elseif (strpos($user['role'], 'Staff') !== false) {
                    $pdo->prepare("DELETE FROM staff WHERE userID = ?")->execute([$userID]);
                }
                $pdo->prepare("DELETE FROM user WHERE userID = ?")->execute([$userID]);
                $pdo->commit();
                $message = "User deleted successfully!";
            } else {
                $message = "User not found!";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error deleting user: " . $e->getMessage();
        }
    }
}

// FETCH users with joined data
try {
    $stmt = $pdo->query("
        SELECT 
            u.*,
            s.year AS student_year,
            s.course AS student_course,
            s.address AS student_address,
            st.department AS staff_department,
            st.salary AS staff_salary,
            st.positionID AS staff_positionID
        FROM 
            user u
        LEFT JOIN 
            student s ON u.userID = s.userID
        LEFT JOIN 
            staff st ON u.userID = st.userID
        ORDER BY 
            u.userID DESC
    ");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = "Error fetching users: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>User Management</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
    <style>
        /* ----------- Professional Design System ----------- */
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
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, var(--neutral-50) 0%, var(--primary-50) 100%);
            color: var(--neutral-700);
            line-height: 1.6;
            overflow-x: hidden;
            min-height: 100vh;
        }
        header {
            height: 80px;
            background: hsl(220, 89.20%, 7.30%);
            position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
            display: flex; align-items: center; padding: 0 var(--space-8);
        }
        .header-container {
            display: flex; align-items: center; justify-content: space-between; width: 100%;
        }
        .logo {
            display: flex; align-items: center; gap: var(--space-4);
            font-weight: 700; font-size: 1.75rem; color: var(--primary-600);
        }
        .logo img { width: 85px; height: 56px; }
        .navbar { display: flex; gap: var(--space-4); margin-left: auto; }
        .nav-item {
            display: flex; align-items: center; gap: var(--space-3);
            padding: var(--space-3) var(--space-6); border-radius: var(--radius-xl);
            color: var(--neutral-600); text-decoration: none; font-weight: 500;
            font-size: 0.95rem; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative; overflow: hidden; min-width: 120px; justify-content: center;
        }
        .nav-item:hover, .nav-item.active {
            background: linear-gradient(135deg, var(--dark-blue-800), var(--dark-blue-700));
            color: white; transform: translateY(-2px); box-shadow: var(--shadow-lg);
        }
        .nav-item i { font-size: 1.1rem; }
        .sidebar {
            position: fixed; top: 80px; left: 0; width: 280px;
            height: calc(100vh - 80px); background: linear-gradient(180deg, var(--dark-blue-900) 0%, var(--dark-blue-800) 50%, var(--dark-blue-700) 100%);
            border-right: 1px solid var(--dark-blue-600); padding: var(--space-6); overflow-y: auto; z-index: 100;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1); box-shadow: 4px 0 20px rgba(0,0,0,0.15);
        }
        .sidebar-menu { list-style: none; display: flex; flex-direction: column; gap: var(--space-3);}
        .menu-item { border-radius: var(--radius-xl); overflow: hidden; transition: all 0.3s; background: rgba(255,255,255,0.05); }
        .menu-item.active {
            background: linear-gradient(135deg, var(--primary-500), var(--primary-600));
            color: white; box-shadow: 0 8px 25px rgba(99, 102, 241, 0.3); transform: translateY(-2px);
        }
        .menu-link {
            display: flex; align-items: center; gap: var(--space-4);
            padding: var(--space-4) var(--space-6); color: rgba(255,255,255,0.9);
            text-decoration: none; font-weight: 500; font-size: 0.95rem;
            transition: all 0.3s; border-radius: var(--radius-xl);
        }
        .menu-item:not(.active) .menu-link:hover {
            background: rgba(255,255,255,0.1); color: white; transform: translateX(8px); padding-left: calc(var(--space-6) + 8px);
        }
        .menu-item.active .menu-link { color: white; }
        .menu-item.has-submenu .menu-link { cursor: pointer; }
        .menu-item.has-submenu .menu-link::after {
            content: '\f107'; font-family: 'Font Awesome 6 Free'; font-weight: 900; margin-left: auto;
            transition: transform 0.3s; opacity: 0.7;
        }
        .menu-item.expanded .menu-link::after { transform: rotate(180deg);}
        .submenu { max-height: 0; overflow: hidden; transition: max-height 0.4s; background: rgba(0,0,0,0.2); border-radius: 0 0 var(--radius-lg) var(--radius-lg); margin-top: var(--space-1);}
        .menu-item.expanded .submenu { max-height: 300px;}
        .submenu-item {
            padding: var(--space-3) var(--space-8); color: rgba(255,255,255,0.7); text-decoration: none; display: block;
            font-size: 0.875rem; transition: all 0.2s; border-left: 3px solid transparent; position: relative;
        }
        .submenu-item:hover { background: rgba(255,255,255,0.1); color: white; border-left-color: var(--primary-400); padding-left: calc(var(--space-8) + 8px);}
        .submenu-item::before { content: '•'; margin-right: var(--space-2); opacity: 0.5;}
        .main-content {
            margin-left: 280px; margin-top: 90px; padding: var(--space-8);
            min-height: calc(100vh - 64px);
        }
        .card {
            background: white; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            padding: 24px; margin-bottom: 32px; transition: transform 0.2s, box-shadow 0.2s;
        }
        .card:hover { box-shadow: 0 6px 16px rgba(0,0,0,0.1);}
        .section-header {
            display: flex; align-items: center; margin-bottom: 24px; padding-bottom: 12px; border-bottom: 1px solid #f0f0f0;
        }
        .section-header h3 {margin: 0; font-size: 1.25rem; font-weight: 600; color: #333;}
        .section-header .material-icons-sharp { margin-right: 12px; color: #4e73df;}
        .total-users {
            margin-left: auto; background: #f8f9fa; padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; color: #6c757d;
        }
        .user-form { margin-top: 20px;}
        .form-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px; margin-bottom: 24px;
        }
        .input-group { margin-bottom: 16px;}
        .input-group label { display: block; margin-bottom: 8px; font-size: 0.9rem; color: #555; font-weight: 500;}
        .modern-input {
            width: 100%; padding: 12px 16px; border: 1px solid #e0e0e0; border-radius: 8px; font-size: 0.95rem;
            transition: border 0.3s, box-shadow 0.3s;
        }
        .modern-input:focus {
            border-color: #4e73df; box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.15); outline: none;
        }
        .modern-select {
            width: 100%; padding: 12px 16px; border: 1px solid #e0e0e0; border-radius: 8px;
            font-size: 0.95rem; background-color: white;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px;
        }
        .btn-primary {
            background-color: #4e73df; color: white; border: none; padding: 12px 24px;
            border-radius: 8px; font-size: 0.95rem; font-weight: 500; cursor: pointer; display: inline-flex; align-items: center;
            transition: background-color 0.3s, transform 0.2s;
        }
        .btn-primary:hover { background-color: #3a5bc7; transform: translateY(-1px);}
        .btn-primary .material-icons-sharp { margin-right: 8px; font-size: 1.1rem;}
        .table-container { overflow-x: auto;}
        .modern-table {
            width: 100%; border-collapse: separate; border-spacing: 0; font-size: 0.95rem;
        }
        .modern-table th {
            background-color: #f8f9fa; color: #495057; font-weight: 600; text-align: left; padding: 16px; position: sticky; top: 0;
        }
        .modern-table td {
            padding: 16px; border-bottom: 1px solid #f0f0f0; vertical-align: middle;
        }
        .modern-table tr:hover td { background-color: #f9fafc;}
        .user-id { color: #6c757d; font-family: 'Courier New', monospace;}
        .user-name { font-weight: 500;}
        .user-email { color: #6c757d;}
        .role-badge {
            display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 500;
        }
        .role-badge.staff-advisor { background-color: #e1f0ff; color: #1a73e8;}
        .role-badge.staff-admin { background-color: #e6f7ee; color: #0b8043;}
        .role-badge.student { background-color: #fef6e6; color: #e37400;}
        .actions-cell { white-space: nowrap;}
        .action-buttons { display: flex; gap: 8px;}
        .btn-action {
            width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            border: none; cursor: pointer; transition: all 0.2s; background: transparent;
        }
        .btn-action:hover { transform: scale(1.1);}
        .view-btn { color: #4e73df; background-color: rgba(78, 115, 223, 0.1);}
        .view-btn:hover { background-color: rgba(78, 115, 223, 0.2);}
        .edit-btn { color: #f6c23e; background-color: rgba(246, 194, 62, 0.1);}
        .edit-btn:hover { background-color: rgba(246, 194, 62, 0.2);}
        .delete-btn { color: #e74a3b; background-color: rgba(231, 74, 59, 0.1);}
        .delete-btn:hover { background-color: rgba(231, 74, 59, 0.2);}
        .empty-state {
            display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 40px 20px;
            text-align: center; color: #6c757d;
        }
        .empty-state .material-icons-sharp { font-size: 48px; margin-bottom: 16px; color: #dee2e6;}
        .modal {
            display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%;
            background-color: rgba(0, 0, 0, 0.5); backdrop-filter: blur(4px);
        }
        .modal-content {
            background-color: white; margin: 5% auto; padding: 24px; border-radius: 12px; width: 90%; max-width: 500px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            animation: modalFadeIn 0.3s;
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-20px);}
            to { opacity: 1; transform: translateY(0);}
        }
        .modal-header {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid #f0f0f0;
        }
        .modal-header h4 { margin: 0; font-size: 1.25rem; color: #333;}
        .close-modal { color: #6c757d; font-size: 24px; font-weight: bold; cursor: pointer; transition: color 0.2s;}
        .close-modal:hover { color: #333;}
        .modal-form .input-group { margin-bottom: 20px;}
        .modal-actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px;}
        .btn-secondary {
            background-color: #f8f9fa; color: #333; border: 1px solid #e0e0e0; padding: 10px 20px; border-radius: 8px; font-size: 0.95rem; cursor: pointer; transition: all 0.3s;
        }
        .btn-secondary:hover { background-color: #e9ecef;}
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%);}
            .sidebar.active { transform: translateX(0);}
            .main-content { margin-left: 0;}
        }
        @media (max-width: 768px) {
            .navbar { gap: var(--space-2);}
            .nav-item { padding: var(--space-2) var(--space-4); min-width: 100px;}
            .main-content { padding: var(--space-4);}
            .form-grid { grid-template-columns: 1fr;}
            .modal-content { margin: 10% auto; width: 95%;}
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
    <h2>User Profile Management</h2>
    <?php if ($message): ?>
        <div class="message-box"><?= $message ?></div>
    <?php endif; ?>

    <!-- Create New User -->
    <section class="card create-user-section">
        <div class="section-header">
            <span class="material-icons-sharp">person_add</span>
            <h3>Create New User</h3>
        </div>
        <form method="POST" class="user-form" id="createUserForm">
            <div class="form-grid">
                <div class="input-group">
                    <label for="name">Username</label>
                    <input type="text" id="name" name="name" required class="modern-input">
                </div>
                <div class="input-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required class="modern-input">
                </div>
                <div class="input-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required class="modern-input">
                </div>
                <div class="input-group">
                    <label for="role">User Role</label>
                    <select id="role" name="role" required class="modern-select">
                        <option value="" disabled selected>Select a role</option>
                        <option value="Staff (Advisor)">Staff (Advisor)</option>
                        <option value="Staff (Admin)">Staff (Admin)</option>
                        <option value="Student">Student</option>
                    </select>
                </div>
                <div class="input-group" id="position-group" style="display:none;">
                    <label for="positionID">Staff Position</label>
                    <select id="positionID" name="positionID" class="modern-select">
                        <?php foreach ($positions as $pos): ?>
                            <option value="<?= $pos['positionID'] ?>">
                                <?= htmlspecialchars($pos['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="submit" name="create" class="btn-primary">
                <span class="material-icons-sharp">add</span>
                Create User
            </button>
        </form>
    </section>

    <!-- Existing Users -->
    <section class="card users-list-section">
        <div class="section-header">
            <span class="material-icons-sharp">groups</span>
            <h3>Existing Users</h3>
            <div class="total-users"><?= count($users) ?> users</div>
        </div>
        <?php if (empty($users)): ?>
            <div class="empty-state">
                <span class="material-icons-sharp">info</span>
                <p>No users found in the system</p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Staff Position (Staff Only)</th>
                            <th class="actions-header">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td class="user-id">#<?= $user['userID'] ?></td>
                            <td class="user-name"><?= htmlspecialchars($user['name']) ?></td>
                            <td class="user-email"><?= htmlspecialchars($user['email']) ?></td>
                            <td class="user-role">
                                <span class="role-badge <?= strtolower(str_replace([' ', '(', ')'], '-', $user['role'])) ?>">
                                    <?= htmlspecialchars($user['role']) ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                if (strpos($user['role'], 'Staff') !== false) {
                                    $staffPos = array_filter($positions, function($p) use ($user) {
                                        return $p['positionID'] == $user['staff_positionID'];
                                    });
                                    if ($staffPos) {
                                        echo htmlspecialchars(array_values($staffPos)[0]['title']);
                                    }
                                }
                                ?>
                            </td>
                            <td class="actions-cell">
                                <div class="action-buttons">
                                    <form method="GET" action="view_user.php" class="inline-form">
                                        <input type="hidden" name="userID" value="<?= $user['userID'] ?>" />
                                        <button type="submit" class="btn-action view-btn" title="View user">
                                            <span class="material-icons-sharp">visibility</span>
                                        </button>
                                    </form>
                                    <button class="btn-action edit-btn open-edit-modal" 
                                            title="Edit user"
                                            data-id="<?= $user['userID'] ?>"
                                            data-name="<?= htmlspecialchars($user['name']) ?>"
                                            data-email="<?= htmlspecialchars($user['email']) ?>"
                                            data-role="<?= htmlspecialchars($user['role']) ?>"
                                            data-positionid="<?= htmlspecialchars($user['staff_positionID']) ?>">
                                        <span class="material-icons-sharp">edit</span>
                                    </button>
                                    <form method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to delete <?= htmlspecialchars($user['name']) ?>?');">
                                        <input type="hidden" name="userID" value="<?= $user['userID'] ?>" />
                                        <button type="submit" name="delete" class="btn-action delete-btn" title="Delete user">
                                            <span class="material-icons-sharp">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h4>Edit User</h4>
                <span class="close-modal">&times;</span>
            </div>
            <form method="POST" class="modal-form" id="editUserForm">
                <input type="hidden" name="userID" id="edit-userID">
                <div class="input-group">
                    <label for="edit-name">Name</label>
                    <input type="text" id="edit-name" name="name" required class="modern-input">
                </div>
                <div class="input-group">
                    <label for="edit-email">Email</label>
                    <input type="email" id="edit-email" name="email" required class="modern-input">
                </div>
                <div class="input-group">
                    <label for="edit-role">Role</label>
                    <select id="edit-role" name="role" required class="modern-select">
                        <option value="Staff (Advisor)">Staff (Advisor)</option>
                        <option value="Staff (Admin)">Staff (Admin)</option>
                        <option value="Student">Student</option>
                    </select>
                </div>
                <div class="input-group" id="edit-position-group" style="display:none;">
                    <label for="edit-positionID">Staff Position</label>
                    <select id="edit-positionID" name="positionID" class="modern-select">
                        <?php foreach ($positions as $pos): ?>
                            <option value="<?= $pos['positionID'] ?>">
                                <?= htmlspecialchars($pos['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary close-modal">Cancel</button>
                    <button type="submit" name="update" class="btn-primary">
                        <span class="material-icons-sharp">save</span>
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show staff position select if role is staff
    function togglePositionGroup(roleSelector, groupSelector) {
        const role = document.getElementById(roleSelector);
        const group = document.getElementById(groupSelector);
        if (!role || !group) return;
        role.addEventListener('change', function() {
            if (this.value.startsWith('Staff')) {
                group.style.display = '';
            } else {
                group.style.display = 'none';
            }
        });
        // Initial check
        if (role.value && role.value.startsWith('Staff')) {
            group.style.display = '';
        } else {
            group.style.display = 'none';
        }
    }
    togglePositionGroup('role', 'position-group');
    togglePositionGroup('edit-role', 'edit-position-group');

    // Modal code
    const modal = document.getElementById('editUserModal');
    const editButtons = document.querySelectorAll('.open-edit-modal');
    const closeButtons = document.querySelectorAll('.close-modal');
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('edit-userID').value = this.dataset.id;
            document.getElementById('edit-name').value = this.dataset.name;
            document.getElementById('edit-email').value = this.dataset.email;
            document.getElementById('edit-role').value = this.dataset.role;
            // Set position if available
            if (this.dataset.role.startsWith('Staff')) {
                document.getElementById('edit-position-group').style.display = '';
                document.getElementById('edit-positionID').value = this.dataset.positionid || '';
            } else {
                document.getElementById('edit-position-group').style.display = 'none';
            }
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
    });
    // Close modal
    closeButtons.forEach(button => {
        button.addEventListener('click', function() {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
    });
    window.addEventListener('click', function(event) {
        if (event.target === modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });
});
</script>
</body>
</html>