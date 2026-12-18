<?php
session_start();
$conn = new mysqli("localhost", "root", "", "mypetakom", 3306);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Auth check
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || strtolower($_SESSION['role']) != 'staff (advisor)') {
    header("Location: Login.php?session_expired=true");
    exit();
}

// Insert committee member
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['assign_committee'])) {
    $userID = $_POST['userID'];
    $eventID = $_POST['eventID'];
    $comRoleID = $_POST['comRoleID'];
    $stmt = $conn->prepare("INSERT INTO committee (userID, eventID, comRoleID) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $userID, $eventID, $comRoleID);
    $stmt->execute();
    $success = "Committee assigned successfully.";
}

// Delete committee
if (isset($_GET['delete']) && isset($_GET['committeeID'])) {
    $committeeID = $_GET['committeeID'];
    $conn->query("DELETE FROM committee WHERE committeeID = $committeeID");
}

// Fetch dropdown data
$students = $conn->query("SELECT userID, name FROM user WHERE role = 'student'");
$events = $conn->query("SELECT eventID, eventName FROM event");
$roles = $conn->query("SELECT * FROM committee_role");

$selectedEvent = $_GET['eventID'] ?? null;
$committeeList = [];
if ($selectedEvent) {
    // Fetch committee members for the selected event
    $committeeQuery = "
        SELECT 
            c.committeeID, 
            c.userID, 
            c.comRoleID, 
            u.name AS student_name, 
            e.eventName, 
            cr.description AS role_name
        FROM committee c
        JOIN user u ON c.userID = u.userID
        JOIN event e ON c.eventID = e.eventID
        JOIN committee_role cr ON c.comRoleID = cr.comRoleID
        WHERE c.eventID = ?
    ";
    $stmt = $conn->prepare($committeeQuery);
    $stmt->bind_param("i", $selectedEvent);
    $stmt->execute();
    $committeeList = $stmt->get_result(); // Store result set
// Update committee member
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_committee'])) {
    $committeeID = $_POST['committeeID'];
    $userID = $_POST['userID'];
    $comRoleID = $_POST['comRoleID'];
    
    $stmt = $conn->prepare("UPDATE committee SET userID = ?, comRoleID = ? WHERE committeeID = ?");
    $stmt->bind_param("iii", $userID, $comRoleID, $committeeID);
    
    if ($stmt->execute()) {
        $success = "Committee member updated successfully.";
    } else {
        $error = "Error updating committee member: " . $conn->error;
    }
}
}

// Delete committee member (already exists but adding error handling)
if (isset($_GET['delete']) && isset($_GET['committeeID'])) {
    $committeeID = $_GET['committeeID'];
    $stmt = $conn->prepare("DELETE FROM committee WHERE committeeID = ?");
    $stmt->bind_param("i", $committeeID);
    
    if ($stmt->execute()) {
        $success = "Committee member deleted successfully.";
    } else {
        $error = "Error deleting committee member: " . $conn->error;
    }
    
    // Redirect to avoid refresh issues
    header("Location: event_manage_committee.php?eventID=" . $selectedEvent);
    exit();
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Committee - MyPetakom</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet" />
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--color-background);
            color: var(--color-dark);
            margin: 0;
            user-select: none;
            overflow-x: hidden;
        }
        .container {
            margin-left: 14rem;
            padding: 2rem;
        }
        main {
            background: #c4d7f2;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 1rem 2rem rgba(132, 139, 200, 0.18);
        }
        h2 {
            margin-bottom: 1rem;
        }
        label {
            display: block;
            font-weight: 600;
            margin-top: 1rem;
        }
        select, input[type="text"] {
            width: 100%;
            max-width: 400px;
            padding: 0.5rem;
            margin-top: 0.5rem;
            margin-bottom: 1rem;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        button {
            background: #8ac53f;
            padding: 0.5rem 2rem;
            border: none;
            color: #fff;
            font-weight: bold;
            cursor: pointer;
            margin-top: 1rem;
        }
        .committee-table {
            margin-top: 2rem;
            width: 100%;
            border-collapse: collapse;
        }
        .committee-table th, .committee-table td {
            border: 1px solid #aaa;
            padding: 0.6rem;
            text-align: left;
        }
        .btn-update {
    background-color: #20c997;
    padding: 0.3rem 1rem;
    border: none;
    color: #fff;
    font-weight: bold;
    cursor: pointer;
    margin-right: 0.5rem;
}

.btn-copy {
    background-color: #17a2b8;
    padding: 0.3rem 1rem;
    border: none;
    color: #fff;
    font-weight: bold;
    cursor: pointer;
    margin-right: 0.5rem;
}

.btn-delete {
    background-color: #dc3545;
    padding: 0.3rem 1rem;
    border: none;
    color: #fff;
    font-weight: bold;
    cursor: pointer;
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
                <li><a href="event_manage_committee.php" style="color:inherit; text-decoration:none;">Manage Committee</a></li>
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

<!--?php include 'header_sidebar.php'; ?-->

<!-- In your HTML, replace everything from the container div onwards with this: -->
<div class="container">
    <main>
        <h2>Assign Committee Member</h2>

        <?php if (isset($success)) echo "<p style='color: green;'>$success</p>"; ?>

        <form method="get" style="margin-bottom: 2rem;">
            <label>Select Event to View Committee</label>
            <select name="eventID" onchange="this.form.submit()" required>
                <option disabled selected>-- Select Event --</option>
                <?php
                $events->data_seek(0);
                while ($event = $events->fetch_assoc()) {
                    $selected = $selectedEvent == $event['eventID'] ? 'selected' : '';
                    echo "<option value='{$event['eventID']}' $selected>{$event['eventName']}</option>";
                }
                ?>
            </select>
        </form>

        <button id="toggleCommitteeBtn" style="margin-top: 2rem; margin-bottom: 2rem;">View List of Committee</button>
        
        <div id="committeeListContainer" style="display: none;">
            <?php if ($selectedEvent && $committeeList && $committeeList->num_rows > 0): ?>
                <h3>Committee List</h3>
                <table class="committee-table">
    <tr>
        <th>No</th>
        <th>Student Name</th>
        <th>Event</th>
        <th>Role</th>
        <th>Actions</th>
    </tr>
    <?php 
    $counter = 1;
    while ($row = $committeeList->fetch_assoc()): 
    ?>
        <tr>
            <td><?= $counter++ ?></td>
            <td><?= htmlspecialchars($row['student_name']) ?></td>
            <td><?= htmlspecialchars($row['eventName']) ?></td>
            <td><?= htmlspecialchars($row['role_name']) ?></td>
            <td>
                <button class="btn-update" onclick="openUpdateModal(
                    <?= $row['committeeID'] ?>, 
                    <?= $row['userID'] ?>, 
                    <?= $row['comRoleID'] ?>
                )">Edit</button>
                
                <button class="btn-copy" onclick="copyCommittee(<?= $row['committeeID'] ?>)">Copy</button>
                
                <a href="?eventID=<?= $selectedEvent ?>&delete=1&committeeID=<?= $row['committeeID'] ?>" 
                   onclick="return confirm('Are you sure you want to delete this committee member?')">
                    <button class="btn-delete">Delete</button>
                </a>
            </td>
        </tr>
    <?php endwhile; ?>
</table>
            <?php endif; ?>
        </div>

        <form method="post">
            <input type="hidden" name="assign_committee" value="1">

            <label for="userID">Select Student</label>
            <select name="userID" required>
                <option disabled selected>-- Select Student --</option>
                <?php while ($student = $students->fetch_assoc()) {
                    echo "<option value='{$student['userID']}'>{$student['name']}</option>";
                } ?>
            </select>

            <label for="eventID">Event</label>
            <select name="eventID" required>
                <option disabled selected>-- Select Event --</option>
                <?php
                $events->data_seek(0);
                while ($event = $events->fetch_assoc()) {
                    echo "<option value='{$event['eventID']}'>{$event['eventName']}</option>";
                }
                ?>
            </select>

            <label for="comRoleID">Committee Role</label>
            <select name="comRoleID" required>
                <option disabled selected>-- Select Role --</option>
                <?php while ($role = $roles->fetch_assoc()) {
                    echo "<option value='{$role['comRoleID']}'>{$role['description']}</option>";
                } ?>
            </select>

            <button type="submit">Assign</button>
        </form>

        <!-- Update Committee Modal -->
<div id="updateModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background-color:rgba(0,0,0,0.5); z-index:1000;">
    <div style="background-color:#fff; width:50%; margin:10% auto; padding:20px; border-radius:5px;">
        <h3>Update Committee Member</h3>
        <form method="post" id="updateForm">
            <input type="hidden" name="update_committee" value="1">
            <input type="hidden" name="committeeID" id="modalCommitteeID">
            
            <label for="modalUserID">Select Student</label>
            <select name="userID" id="modalUserID" required>
                <option disabled selected>-- Select Student --</option>
                <?php 
                $students->data_seek(0);
                while ($student = $students->fetch_assoc()) {
                    echo "<option value='{$student['userID']}'>{$student['name']}</option>";
                } 
                ?>
            </select>

            <label for="modalComRoleID">Committee Role</label>
            <select name="comRoleID" id="modalComRoleID" required>
                <option disabled selected>-- Select Role --</option>
                <?php 
                $roles->data_seek(0);
                while ($role = $roles->fetch_assoc()) {
                    echo "<option value='{$role['comRoleID']}'>{$role['description']}</option>";
                } 
                ?>
            </select>

            <button type="submit" style="margin-top:1rem;">Update</button>
            <button type="button" onclick="document.getElementById('updateModal').style.display='none'" style="margin-top:1rem; background-color:#dc3545;">Cancel</button>
        </form>
    </div>
</div>
    </main>
</div>

<script>
    // Toggle committee list visibility
    const toggleBtn = document.getElementById('toggleCommitteeBtn');
    const committeeContainer = document.getElementById('committeeListContainer');
    
    toggleBtn.addEventListener('click', function() {
        if (committeeContainer.style.display === 'none') {
            committeeContainer.style.display = 'block';
            toggleBtn.textContent = 'Hide Committee List';
        } else {
            committeeContainer.style.display = 'none';
            toggleBtn.textContent = 'View List of Committee';
        }
    });

    // Show the container if there's a selected event
    <?php if ($selectedEvent): ?>
        committeeContainer.style.display = 'block';
        toggleBtn.textContent = 'Hide Committee List';
    <?php endif; ?>

    // Function to open update modal with current data
    function openUpdateModal(committeeID, currentUserID, currentRoleID) {
        document.getElementById('modalCommitteeID').value = committeeID;
        document.getElementById('modalUserID').value = currentUserID;
        document.getElementById('modalComRoleID').value = currentRoleID;
        document.getElementById('updateModal').style.display = 'block';
    }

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
<script>
  // Sidebar submenu toggle on click
  const submenuParents = document.querySelectorAll('aside li.has-submenu');

  submenuParents.forEach(parent => {
    parent.addEventListener('click', () => {
      // Toggle 'expanded' class on clicked parent
      parent.classList.toggle('expanded');

      // Toggle submenu max-height for smooth transition
      const submenu = parent.querySelector('ul.submenu');
      if (submenu.style.maxHeight) {
        submenu.style.maxHeight = null;
      } else {
        submenu.style.maxHeight = submenu.scrollHeight + 'px';
      }
    });
  });
</script>

<script>
    // Toggle committee list visibility
    const toggleBtn = document.getElementById('toggleCommitteeBtn');
    const committeeContainer = document.getElementById('committeeListContainer');
    
    toggleBtn.addEventListener('click', function() {
        if (committeeContainer.style.display === 'none') {
            committeeContainer.style.display = 'block';
            toggleBtn.textContent = 'Hide Committee List';
        } else {
            committeeContainer.style.display = 'none';
            toggleBtn.textContent = 'View List of Committee';
        }
    });

    // Show the container if there's a selected event
    <?php if ($selectedEvent): ?>
        committeeContainer.style.display = 'block';
        toggleBtn.textContent = 'Hide Committee List';
    <?php endif; ?>

    // Your existing sidebar submenu toggle code...
</script>
</body>
</html>
