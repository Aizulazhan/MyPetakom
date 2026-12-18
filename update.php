<?php
session_start();

// Security check
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: Login.php?session_expired=true");
    exit();
}

$link = new mysqli("localhost", "root", "", "mypetakom", 3306);
if ($link->connect_error) {
    die("Connection failed: " . $link->connect_error);
}

// Get eventID from GET
if (!isset($_GET['eventID']) || empty($_GET['eventID'])) {
    header("Location: viewevent.php?error=No event specified");
    exit();
}

$eventID = intval($_GET['eventID']);
$userID = $_SESSION['userID'];

// Fetch existing event to verify ownership and prefill form
$stmt = $link->prepare("SELECT eventName, date, time, location, status FROM event WHERE eventID = ? AND userID = ?");
$stmt->bind_param("ii", $eventID, $userID);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // No such event or not owned by user
    $stmt->close();
    header("Location: viewevent.php?error=Event not found or unauthorized");
    exit();
}

$event = $result->fetch_assoc();
$stmt->close();

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize & validate inputs
    $eventName = trim($_POST['event_name'] ?? '');
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $status = trim($_POST['status'] ?? '');

    if (empty($eventName) || empty($date) || empty($time) || empty($location) || empty($status)) {
        $error = "All fields are required.";
    } else {
        // Update event
        $stmt = $link->prepare("UPDATE event SET eventName = ?, date = ?, time = ?, location = ?, status = ? WHERE eventID = ? AND userID = ?");
        $stmt->bind_param("sssssii", $eventName, $date, $time, $location, $status, $eventID, $userID);

        if ($stmt->execute()) {
            $success = "Event updated successfully.";
            // Refresh the data after update
            $stmt->close();
            $stmt = $link->prepare("SELECT eventName, date, time, location, status FROM event WHERE eventID = ? AND userID = ?");
            $stmt->bind_param("ii", $eventID, $userID);
            $stmt->execute();
            $result = $stmt->get_result();
            $event = $result->fetch_assoc();
            $stmt->close();
        } else {
            $error = "Update failed: " . $stmt->error;
        }
    }
}

$link->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Update Event - MyPetakom</title>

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

/* Submenu expanded */
aside li.expanded > ul.submenu {
    max-height: 500px; /* large enough */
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

form.update-form {
    max-width: 600px;
    margin: 0 auto;
}

form.update-form label {
    display: block;
    margin-bottom: 0.4rem;
    font-weight: 600;
    color: var(--color-dark);
    text-transform: uppercase;
    font-size: 0.9rem;
}

form.update-form input[type="text"],
form.update-form input[type="date"],
form.update-form input[type="time"],
form.update-form select {
    width: 100%;
    padding: 0.5rem;
    margin-bottom: 1rem;
    border: 1px solid var(--color-dark-varient);
    border-radius: 0.3rem;
    font-size: 1rem;
}

form.update-form button {
    background-color: #8ac53f;
    border: none;
    padding: 0.7rem 3rem;
    border-radius: 0.3rem;
    font-size: 1rem;
    cursor: pointer;
    font-weight: 600;
    color: var(--color-dark);
    transition: background-color 0.3s ease;
}

form.update-form button:hover {
    background-color: #7ab233;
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
        <a href="viewevent.php">
            <span class="material-icons-sharp">event</span> Event Management
        </a>
        <a href="apply_merit.php">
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
                <li><a href="viewevent.php" style="color:inherit; text-decoration:none;">View Event</a></li>
                <li><a href="event_manage_committee.php" style="color:inherit; text-decoration:none;">Manage Committee</a></li>
            </ul>
        </li>

        <li class="has-submenu">Merit Management
            <ul class="submenu">
                <li><a href="apply_merit.php" style="color:inherit; text-decoration:none;">Apply Merit</a></li>
                <li><a href="view_merit_status.php" style="color:inherit; text-decoration:none;">View Application Merit Status</a></li>
            </ul>
        </li>

        <li><a href="attendance.php" style="color:inherit; text-decoration:none;">Attendance</a></li>
    </ul>
</aside>

<div class="container">
    <main>

        <h1>Update Event</h1>

        <?php if (!empty($error)): ?>
            <div class="message-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="message-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="post" class="update-form">

            <label for="event_name">Event Name</label>
            <input type="text" id="event_name" name="event_name" value="<?php echo htmlspecialchars($event['eventName']); ?>" required />

            <label for="date">Date</label>
            <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($event['date']); ?>" required />

            <label for="time">Time</label>
            <input type="time" id="time" name="time" value="<?php echo htmlspecialchars($event['time']); ?>" required />

            <label for="location">Location</label>
            <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($event['location']); ?>" required />

            <label for="status">Status</label>
            <select id="status" name="status" required>
                <option value="">-- Select Status --</option>
                <?php
                $statuses = ['In-progress', 'Postponed', 'Cancelled', 'Completed', 'Upcoming'];
                foreach ($statuses as $s) {
                    $selected = ($event['status'] === $s) ? 'selected' : '';
                    echo "<option value=\"$s\" $selected>$s</option>";
                }
                ?>
            </select>

            <button type="submit">Update Event</button>
        </form>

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

</body>
</html>
