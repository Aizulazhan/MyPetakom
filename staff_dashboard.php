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

// Additional security header
header("X-Content-Type-Options: nosniff");

// Update last activity time
$_SESSION['last_activity'] = time();

?>

<!-- Rest of your page content -->
<!-- Rest of your page content -->

<!-- Rest of your dashboard HTML -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="shortcut icon" href="./images/logo.png">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <link rel="stylesheet" href="STYLES/staff_dashboardcss.css">
    <style>

    </style>
</head>
<body>
    <header>
        <div class="logo" title="MyPetakom">
            <img src="IMAGES/UMPLOGO.png" alt="">
            <img src="IMAGES/PETAKOM.png" alt="">
            <h2>My<span class="danger">Petakom</span></h2>
        </div>
        <div class="navbar">
            <a href="staff_dashboard.php" class="active">
                <span class="material-icons-sharp">home</span>
                <h3>Home</h3>
            </a>
            <a href="Profile_Advisor.php" onclick="timeTableAll()">
                <span class="material-icons-sharp">person</span>
                <h3>PROFILE</h3>
            </a> 
            <a href="admin_membership.php" onclick="timeTableAll()">
                <span class="material-icons-sharp">badge</span>
                <h3>MEMBERSHIP</h3>
            </a> 
            <a href="EVENT.html" onclick="timeTableAll()">
                <span class="material-icons-sharp">event</span>
                <h3>EVENT</h3>
            </a> 
             <!-- Logout link, handled by PHP -->
             <a href="Logout.php">
                <span class="material-icons-sharp">logout</span>
                <h3>Logout</h3>
            </a>
            <a href="logout.php" onclick="return confirm('Are you sure you want to logout?\n\nYou will need to login again to access the system.');" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Secure Logout
        </div>
        <div id="profile-btn">
            <span class="material-icons-sharp">person</span>
        </div>
       
        
    </header>
    <div class="container">
        <aside>
            <div class="profile">
                <div class="top">
                    <div class="profile-photo">
                        <img src="./images/profile-1.jpg" alt="">
                    </div>
                    <div class="info">
                        <p>Hey, <b>Muhammad Akram Bin Laden</b> </p>
                        <small class="text-muted">12115153</small>
                    </div>
                </div>
                <div class="about">
                    <h5>Course</h5>
                    <p>"Bachelor Of Software Enginerring"</p>
                    <h5>DOB</h5>
                    <p>13-April-2004</p>
                    <h5>Contact</h5>
                    <p>0148226484</p>
                    <h5>Email</h5>
                    <p>akramsyahmi110061@gmail.com</p>
                    <h5>Address</h5>
                    <p>-</p>
                </div>
            </div>
        </aside>

        <main>
            <h1>Graph/Statistic</h1>
            <div class="subjects">
                <div class="eg">
                    <span class="material-icons-sharp"></span>
                    <h3>Total Membership</h3>
                    <h2>14</h2>
                    <div class="progress">
                        <svg><circle cx="38" cy="38" r="36"></circle></svg>
                        <div class="number"><p>86%</p></div>
                    </div>
                    <small class="text-muted">Last 24 Hours</small>
                </div>
                <div class="mth">
                    <span class="material-icons-sharp"></span>
                    <h3>Login for today</h3>
                    <h2>29</h2>
                    <div class="progress">
                        <svg><circle cx="38" cy="38" r="36"></circle></svg>
                        <div class="number"><p>93%</p></div>
                    </div>
                    <small class="text-muted">Last 24 Hours</small>
                </div>
                <div class="mth">
                    <span class="material-icons-sharp"></span>
                    <h3>Membership Apply this week</h3>
                    <h2>7</h2>
                    <div class="progress">
                        <svg><circle cx="38" cy="38" r="36"></circle></svg>
                        <div class="number"><p>93%</p></div>
                    </div>
                    <small class="text-muted">Last 24 Hours</small>
                </div>

            </div>

            <div class="timetable" id="timetable">
                <div>
                    <span id="prevDay">&lt;</span>
                    <h2>Profile List</h2>
                    <span id="nextDay">&gt;</span>
                </div>
                <span class="closeBtn" onclick="timeTableAll()">X</span>
                <table>
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Room No.</th>
                            <th>Subject</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </main>

        <div class="right">
            <div class="announcements">
                <h2>Announcements</h2>
                <div class="updates">
                    <div class="message">
                        <p> <b>Academic</b> Summer training internship with Live Projects.</p>
                        <small class="text-muted">2 Minutes Ago</small>
                    </div>
                    <div class="message">
                        <p> <b>Co-curricular</b> Global internship oportunity by Student organization.</p>
                        <small class="text-muted">10 Minutes Ago</small>
                    </div>
                    <div class="message">
                        <p> <b>Examination</b> Instructions for Mid Term Examination.</p>
                        <small class="text-muted">Yesterday</small>
                    </div>
                </div>
            </div>

            <div class="leaves">
                <h2>Announcements 2</h2>
                <div class="teacher">
                    <div class="profile-photo"><img src="./images/profile-2.jpeg" alt=""></div>
                    <div class="info">
                        <h3>The Professor</h3>
                        <small class="text-muted">Day Span : Full Day</small>
                    </div>
                </div>
                <div class="teacher">
                    <div class="profile-photo"><img src="./images/profile-3.jpg" alt=""></div>
                    <div class="info">
                        <h3>Lisa Manobal</h3>
                        <small class="text-muted">Day Span : Half Day</small>
                    </div>
                </div>
                <div class="teacher">
                    <div class="profile-photo"><img src="./images/profile-4.jpeg" alt=""></div>
                    <div class="info">
                        <h3>Saif Khan</h3>
                        <small class="text-muted">Day Span : Full Day</small>
                    </div>
                </div>
            </div>

        </div>
    </div>

</body>
</html>