<?php
session_start();

$conn = new mysqli("localhost", "root", "", "mypetakom", 3306);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Absolute protection against back button
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Strict session validation
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: Login.php?session_expired=true");
    exit();
}

// Additional security header
header("X-Content-Type-Options: nosniff");

// Update last activity time
$_SESSION['last_activity'] = time();

// Role-based access control
$allowedRoles = ['staff (advisor)']; // Adjust per page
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
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Event Registration - MyPetakom</title>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet" />

<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<link
  rel="stylesheet"
  href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css"
/>
<script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>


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

    --card-border-radius: 2rem;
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
    position: relative;
    padding-right: 2rem;
}

aside li.has-submenu::after {
    content: '▼';
    position: absolute;
    right: 0.8rem;
    top: 50%;
    transform: translateY(-50%);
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
    margin-top: 70px; 
    padding: 2rem 3rem;
    max-width: calc(100vw - 14rem);
}

main {
    background-color: var(--color-white);
    padding: 2rem;
    border-radius: var(--card-border-radius);
    min-height: 80vh;
    box-shadow: 0 1rem 2rem var(--color-light);
    margin-left: 14rem;
}

.event-form {
    background-color: #8aaac2;
    padding: 2rem 3rem;
    border-radius: 1.5rem;
    max-width: 800px;
    margin: auto;
}

.event-form h2 {
    margin-bottom: 1.5rem;
    font-weight: 700;
    color: var(--color-dark);
}

.event-form label {
    display: inline-block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.9rem;
    letter-spacing: 0.02rem;
    color: var(--color-dark);
}
.event-form .form-row {
    display: flex;
    flex-direction: column;
    margin-bottom: 1.2rem;
}

.event-form label {
    margin-bottom: 0.3rem;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.85rem;
    letter-spacing: 0.03rem;
    color: var(--color-dark);
}

.event-form input[type="text"],
.event-form input[type="datetime-local"],
.event-form select {
    width: 100%;
    max-width: 400px;
    padding: 0.35rem 0.6rem;
    border-radius: 0.3rem;
    border: 1px solid var(--color-dark-varient);
    font-size: 0.95rem;
    box-sizing: border-box;
    transition: border-color 0.3s ease;
}

.event-form input[type="text"]:focus,
.event-form input[type="datetime-local"]:focus,
.event-form select:focus {
    border-color: var(--color-primary);
    outline: none;
}

.event-form input[type="file"] {
    padding: 0.3rem;
    border: 1px solid var(--color-dark-varient);
    border-radius: 0.3rem;
    font-size: 1rem;
    cursor: pointer;
    background-color: var(--color-white);
    width: auto;
}

.event-form button[type="submit"] {
    background-color: #8ac53f;
    border: none;
    padding: 0.7rem 3rem;
    border-radius: 0.3rem;
    font-size: 1rem;
    cursor: pointer;
    font-weight: 600;
    display: block;
    margin: 2rem auto 0;
    transition: background-color 0.3s ease;
    color: var(--color-dark);
}

.event-form button[type="submit"]:hover {
    background-color: #7ab233;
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
        <a href="#" class="active">
            <span class="material-icons-sharp">event</span> Event Management
        </a>
        <a href="MERIT_MANAGEMENT.html">
            <span class="material-icons-sharp">badge</span> Merit Management
        </a>
        <a href="ATTENDANCE.html">
            <span class="material-icons-sharp">assignment</span> Attendance
        </a>
        <a href="Logout.php" onclick="return confirm('Are you sure you want to logout?\n\nYou will need to login again to access the system.');">
            <span class="material-icons-sharp">logout</span> Logout
        </a>
    </nav>
</header>

<aside>
  <ul>
    <li class="active"><a href="staff_dashboard.php" style="color:inherit; text-decoration:none;">Dashboard</a></li>

    <li class="has-submenu">Event Management
      <ul class="submenu">
        <li><a href="registerevent.php" style="color:inherit; text-decoration:none;">Register Event</a></li>
        <li><a href="viewevent.php" style="color:inherit; text-decoration:none;">View Event</a></li>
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
    <form class="event-form" method="post" enctype="multipart/form-data" action="processevent.php">
    <h2>Event Registration Form</h2>

    <label for="event_name">Event Name</label>
    <input type="text" id="event_name" name="event_name" required />

    <label for="event_status">Event Status</label>
    <select id="event_status" name="event_status" required>
        <option value="" disabled selected>-- Select Status --</option>
        <option value="In-progress">In-progress</option>
        <option value="Postponed">Postponed</option>
        <option value="Cancelled">Cancelled</option>
        <option value="Completed">Completed</option>
        <option value="Upcoming">Upcoming</option>
    </select>

    <label for="date_time">Date and Time</label>
    <input type="datetime-local" id="date_time" name="date_time" required />

    <label for="geolocation">Geolocation</label>
    <input type="text" id="geolocation" name="geolocation" required readonly />
    <div id="map" style="height: 300px; margin-top: 1rem; margin-bottom: 1.5rem;"></div>

    <label for="approval_letter">Approval Letter</label>
    <input type="file" id="approval_letter" name="approval_letter" accept=".pdf,.jpg,.jpeg,.png" required />

    <button type="submit">Submit</button>
</form>

    </main>
</div>

<script>
  // Sidebar submenu toggle on click
  const submenuParents = document.querySelectorAll('aside li.has-submenu');

  submenuParents.forEach(parent => {
    parent.addEventListener('click', () => {
      // Toggle 'expanded' class on clicked parent
      parent.classList.toggle('expanded');

      // Animate submenu max-height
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
    var map = L.map('map').setView([3.1390, 101.6869], 13); // Default: Kuala Lumpur

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    var marker;

    L.Control.geocoder({
    defaultMarkGeocode: false
})
.on('markgeocode', function(e) {
    var latlng = e.geocode.center;
    map.setView(latlng, 16);

    document.getElementById('geolocation').value = latlng.lat.toFixed(6) + ',' + latlng.lng.toFixed(6);

    if (marker) {
        marker.setLatLng(latlng);
    } else {
        marker = L.marker(latlng).addTo(map);
    }
})
.addTo(map);


    map.on('click', function(e) {
        var lat = e.latlng.lat.toFixed(6);
        var lng = e.latlng.lng.toFixed(6);
        document.getElementById('geolocation').value = lat + ',' + lng;

        if (marker) {
            marker.setLatLng(e.latlng);
        } else {
            marker = L.marker(e.latlng).addTo(map);
        }
    });
</script>

<!-- Search Input -->
<input type="text" id="searchBox" placeholder="Search location..." style="margin-bottom: 10px; width: 100%;" />

<script>
let marker; // global marker reference

document.getElementById("searchBox").addEventListener("keypress", function (e) {
    if (e.key === "Enter") {
        e.preventDefault();
        const place = e.target.value;
        fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(place)}`)
            .then(response => response.json())
            .then(data => {
                if (data.length > 0) {
                    const lat = parseFloat(data[0].lat);
                    const lon = parseFloat(data[0].lon);

                    // Move map to new location
                    map.setView([lat, lon], 17);

                    // Remove old marker if exists
                    if (marker) {
                        map.removeLayer(marker);
                    }

                    // Add new marker
                    marker = L.marker([lat, lon]).addTo(map);

                    // Update input field with geolocation
                    document.getElementById("geolocation").value = `${lat},${lon}`;
                } else {
                    alert("Location not found!");
                }
            });
    }
});
</script>


</body>
</html>
