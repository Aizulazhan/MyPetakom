<?php
session_start();

// Security check
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: Login.php?session_expired=true");
    exit();
}

// Database connection
$link = new mysqli("localhost", "root", "", "mypetakom", 3306);
if ($link->connect_error) {
    die("Connection failed: " . $link->connect_error);
}

// Handle delete if requested
if (isset($_GET['delete'])) {
    $eventID = intval($_GET['delete']);  // sanitize input

    $stmt = $link->prepare("DELETE FROM event WHERE eventID = ?");
    $stmt->bind_param("i", $eventID);

    if ($stmt->execute()) {
        $stmt->close();
        header("Location: event_view.php?success=Deleted");
        exit();
    } else {
        $error = $stmt->error;
        $stmt->close();
        header("Location: event_view.php?error=" . urlencode($error));
        exit();
    }
}

// Fetch events for current logged-in user
$userID = $_SESSION['userID']; 
$sql = "SELECT eventID, eventName, date, time, location, status FROM event WHERE userID = ? ORDER BY date DESC, time DESC";
$stmt = $link->prepare($sql);
$stmt->bind_param("i", $userID);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>View Events - MyPetakom</title>

<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet" />

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins&display=swap');

:root {
    --color-primary: #7380ec;
    --color-danger: #ff7782;
    --color-success: #41f1b6;
    --color-warning: #ffbb55;
    --color-white: #fff;
    --color-info: #7d8da1;
    --color-dark: #363949;
    --color-light: rgba(132, 139, 200, 0.18);
    --color-dark-varient: #677483;
    --color-background: #f6f6f9;

    --card-border-radius: 1.5rem;
    --border-radius-1: 0.4rem;
    --border-radius-2: 1.2rem;

    --card-padding: 1.8rem;
    --box-shadow: 0 2rem 3rem var(--color-light);
}

body {
    font-family: 'Poppins', sans-serif;
    background: var(--color-background);
    color: var(--color-dark);
    margin: 0;
    user-select: none;
    overflow-x: hidden;
}

/* Smaller, compact header */
header {
    height: 50px;
    padding: 0 1.5rem;
    box-shadow: 0 2rem 3rem var(--color-light);
    display: flex;
    align-items: center;
    color: var(--color-dark-varient);
    background-color: var(--color-background);
    position: fixed;
    top: 0; left: 0; right: 0;
    z-index: 1000;
}

header .logo {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    margin-right: auto;
}

header .logo img {
    width: 50px;
    height: auto;
}

header .logo h2 {
    font-size: 1.4rem;
    margin-top: 12px;
    font-weight: 700;
    color: #ff7e7e;
}

header .navbar {
    display: flex;
    gap: 1rem;
}

header .navbar a {
    display: flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.3rem 1rem;
    border-radius: 0.4rem;
    color: var(--color-dark-varient);
    font-weight: 500;
    font-size: 0.85rem;
    text-decoration: none;
    transition: all 0.3s ease;
    white-space: nowrap;
}

header .navbar a:hover,
header .navbar a.active {
    background-color: #c7d4f9;
    color: var(--color-primary);
}

header .navbar a:hover .material-icons-sharp,
header .navbar a.active .material-icons-sharp {
    color: var(--color-primary);
}

header .navbar a .material-icons-sharp {
    font-size: 18px;
    color: var(--color-dark-varient);
    transition: color 0.3s ease;
}

/* Sidebar */
aside {
    position: fixed;
    top: 50px;
    left: 0;
    width: 14rem;
    height: calc(100vh - 50px);
    background-color: #c4d7f2;
    border-radius: 0 15px 15px 0;
    padding: 1rem;
    font-weight: 600;
    font-size: 0.85rem;
    overflow-y: auto;
    color: var(--color-dark);
}

/* Remove bullets */
aside ul {
    list-style: none;
    margin: 0;
    padding: 0;
}

/* Parent menu items */
aside li {
    padding: 0.7rem 1.8rem;
    cursor: pointer;
    position: relative;
    user-select: none;
    transition: background-color 0.3s ease;
}

/* Active and hover styles */
aside li.active,
aside li:hover {
    background-color: var(--color-primary);
    color: var(--color-white);
}

/* Links inside items */
aside li a {
    color: inherit;
    text-decoration: none;
    display: block;
}

/* Submenu styles */
aside li ul.submenu {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease;
    margin-top: 0.3rem;
    background-color: #e3e9f7;
    border-left: 3px solid var(--color-primary);
    border-radius: 0 10px 10px 0;
}

aside li.expanded > ul.submenu {
    max-height: 500px; 
}

/* Submenu items */
aside li ul.submenu li {
    padding: 0.5rem 1.5rem;
    font-weight: 500;
    font-size: 0.95rem;
    color: var(--color-dark);
    transition: background-color 0.3s ease, color 0.3s ease;
}

aside li ul.submenu li:hover {
    background-color: #b1c0f5;
    color: var(--color-primary);
}

/* Arrow icon for parents */
aside li.has-submenu {
    position: relative; /* ensure relative for absolute arrow */
    padding-right: 2rem; /* give space for arrow */
}

aside li.has-submenu::after {
    content: '▼';
    position: absolute;
    right: 0.8rem; /* closer to the text */
    top: 50%;       /* vertically center */
    transform: translateY(-50%); /* perfect vertical alignment */
    font-size: 0.8rem;
    color: var(--color-dark);
    transition: transform 0.3s ease;
}

/* Rotate arrow when expanded */
aside li.expanded.has-submenu::after {
    transform: rotate(180deg);
    color: var(--color-white);
}

.container {
    margin-left: 14rem;
    margin-top: 50px;
    padding: 2rem 3rem;
    max-width: calc(100vw - 14rem);
}

main {
    background-color: var(--color-white);
    padding: 2rem;
    border-radius: var(--card-border-radius);
    min-height: 80vh;
    box-shadow: 0 1rem 2rem var(--color-light);
}

/* Table styling */
table {
    border-collapse: collapse;
    width: 100%;
    font-size: 0.95rem;
}

th, td {
    border: 1px solid var(--color-light);
    padding: 0.6rem 1rem;
    text-align: left;
    vertical-align: middle;
}

th {
    background-color: var(--color-primary);
    color: white;
}

td.status-cell {
    text-align: center;
}

button.update-btn, button.delete-btn {
    border: none;
    padding: 0.3rem 0.7rem;
    margin-left: 0.3rem;
    border-radius: 0.3rem;
    font-size: 0.85rem;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

button.update-btn {
    background-color: #4a90e2;
    color: white;
}

button.update-btn:hover {
    background-color: #357ABD;
}

button.delete-btn {
    background-color: #e74c3c;
    color: white;
}

button.delete-btn:hover {
    background-color: #c0392b;
}

.message-success {
    background-color: #d4edda;
    color: #155724;
    border-radius: 0.3rem;
    padding: 0.6rem 1rem;
    margin-bottom: 1rem;
    border: 1px solid #c3e6cb;
}

.message-error {
    background-color: #f8d7da;
    color: #721c24;
    border-radius: 0.3rem;
    padding: 0.6rem 1rem;
    margin-bottom: 1rem;
    border: 1px solid #f5c6cb;
}
</style>

</head>
<body>

<header>
    <div class="logo" title="MyPetakom">
        <img src="image/LOGO UMPSA.png" alt="UMP Logo" />
        <img src="image/LOGO PETAKOM.png" alt="Petakom Logo" />
        <h2>My<span class="danger">Petakom</span></h2>
    </div>
    <nav class="navbar">
        <a href="staff_dashboard.php">
            <span class="material-icons-sharp">home</span> Home
        </a>
        
</a>

        <a href="applymerit.php">
            <span class="material-icons-sharp">badge</span> Merit Management
        </a>
        <a href="attendance.php">
            <span class="material-icons-sharp">assignment</span> Attendance
        </a>
        <a href="Logout.php" onclick="return confirm('Are you sure you want to logout?\n\nYou will need to login again to access the system.');">
            <span class="material-icons-sharp">logout</span> Logout
        </a>
    </nav>
</header>

<aside>
    <ul>
        <li><a href="staff_dashboard.php" style="color:inherit; text-decoration:none;">Dashboard</a></li>

        <li class="has-submenu expanded">Event Management
            <ul class="submenu" style="max-height: 500px;">
                <li><a href="registerevent.php" style="color:inherit; text-decoration:none;">Register Event</a></li>
                <li><a href="viewevent.php" style="color:inherit; text-decoration:none; font-weight: 700; color: var(--color-primary);">View Event</a></li>
                <li><a href="managecommittee.php" style="color:inherit; text-decoration:none;">Manage Committee</a></li>
            </ul>
        </li>

        <li class="has-submenu">Merit Management
            <ul class="submenu">
                <li><a href="applymerit.php" style="color:inherit; text-decoration:none;">Apply Merit</a></li>
                <li><a href="view_merit_status.php" style="color:inherit; text-decoration:none;">View Application Merit Status</a></li>
            </ul>
        </li>

        <li><a href="attendance.php" style="color:inherit; text-decoration:none;">Attendance</a></li>
      

    </ul>
</aside>

<div class="container">
    <main>
        <h1>List of Registered Events</h1>

        <?php if (isset($_GET['success'])): ?>
            <div class="message-success">Event deleted successfully!</div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="message-error"><?php echo htmlspecialchars($_GET['error']); ?></div>
        <?php endif; ?>

        <?php if ($result->num_rows === 0): ?>
            <p>No events registered yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Event Name</th>
                        <th>Date and Time</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                    <td>
                        <a href="GenerateQR.php?eventName=<?php echo urlencode($row['eventName']); ?>&dateTime=<?php echo urlencode($row['date'] . ' ' . $row['time']); ?>">
                             <?php echo htmlspecialchars($row['eventName']); ?>
                         </a>
                    </td>
                        <td><?php echo htmlspecialchars($row['date']) . ' ' . htmlspecialchars(date('h:i A', strtotime($row['time']))); ?></td>
                        <td><?php echo htmlspecialchars($row['location']); ?></td>
                        <td class="status-cell"><?php echo htmlspecialchars($row['status']); ?></td>
                        <td>
                        <a href="update.php?eventID=<?php echo $row['eventID']; ?>">
                        <button class="update-btn" type="button">Update</button>
                        </a>
                        <a href="delete.php?eventID=<?php echo $row['eventID']; ?>" onclick="return confirm('Are you sure you want to delete this event?');">
                            <button class="delete-btn" type="button">Delete</button>
                        </a>
                    </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php endif; ?>

    </main>
</div>

<script>
  // Sidebar submenu toggle on click
  const submenuParents = document.querySelectorAll('aside li.has-submenu');
  submenuParents.forEach(parent => {
    parent.addEventListener('click', () => {
      parent.classList.toggle('expanded');
      const submenu = parent.querySelector('ul.submenu');
      if (submenu.style.maxHeight) {
        submenu.style.maxHeight = null;
      } else {
        submenu.style.maxHeight = submenu.scrollHeight + 'px';
      }
    });
  });
</script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
function showQR(eventName, dateTime) {
  // Show modal
  document.getElementById('qrModal').style.display = 'block';
  document.getElementById('modalEventTitle').textContent = eventName;

  // Clear previous QR
  document.getElementById('qrcode').innerHTML = '';

  // Generate new QR
  new QRCode(document.getElementById("qrcode"), {
    text: `Event: ${eventName}\nDate & Time: ${dateTime}`,
    width: 200,
    height: 200,
    colorDark: "#000000",
    colorLight: "#ffffff",
    correctLevel: QRCode.CorrectLevel.H
  });
}

function closeQRModal() {
  document.getElementById('qrModal').style.display = 'none';
}
</script>

</body>
</html>
