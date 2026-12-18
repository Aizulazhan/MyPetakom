<?php
// Start session - MUST BE FIRST
session_start();


// Prevent caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// If already logged in, redirect to dashboard
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header("Location: ".($_SESSION['role'] === 'Student' ? 'student_dashboard.php' : 'staff_dashboard.php'));
    exit();
}

// Show logout message
if (isset($_GET['logout'])) {
    echo '';
    
    // Clear form fields
    $_POST = array();
    $email = $role = '';
}

// Database connection
$conn = new mysqli("localhost", "root", "", "mypetakom", 3306);

// Check database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables
$error = '';
$email = '';
$role = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'], $_POST['password'], $_POST['role'])) {
    // Sanitize user input
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Validate inputs
    if (empty($email) || empty($password) || empty($role)) {
        $error = "Please fill in all fields";
    } else {
        // Prepare SQL query - use exact role value from form
        $query = "SELECT * FROM user WHERE email = ? AND role = ?";
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            $error = "Database error: " . $conn->error;
        } else {
            $stmt->bind_param("ss", $email, $role);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                // Verify password
                if (password_verify($password, $user['password'])) {
      // Remove this verification check block:
      /*
      if ($user['verify'] == 1) {
          // Store session and redirect
      } else {
          $error = "Your account is not verified yet.";
      }
      */

      // Just proceed to login directly without verification check:
      $_SESSION['loggedin'] = true;
      $_SESSION['userID'] = $user['userID'];
      $_SESSION['email'] = $user['email'];
      $_SESSION['name'] = $user['name'];
      $_SESSION['role'] = $user['role'];

      if ($user['role'] === 'Student') {
        $redirectPage = 'student_dashboard.php';
    } elseif ($user['role'] === 'Staff (Admin)') {
        $redirectPage = 'admin_template.php';
    } elseif ($user['role'] === 'Staff (Advisor)') {
        $redirectPage = 'staff_template.php';  // Make sure this page exists
    } else {
        $redirectPage = 'student_dashboard.php'; // Default fallback
    }
    
      if (!headers_sent()) {
          header("Location: $redirectPage");
          exit();
      } else {
          die("Redirect failed - headers already sent");
      }
  } else {
      $error = "Incorrect password.";
  }
} else {
  $error = "User not found or invalid credentials.";
}
            $stmt->close();
        }
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <title>UMPSA Login</title>
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
    }

    body {
      background: url("IMAGES/umppink.jpg") no-repeat center center fixed;
      background-size: cover;
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .login-card {
      background-color: white;
      padding: 40px 30px;
      border-radius: 20px;
      width: 420px;
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.25);
      text-align: center;
    }

    .login-card img.logo {
      height: 90px;
      margin-bottom: 10px;
    }

    .login-card h2 {
      color: #0b5394;
      font-size: 18px;
      margin-bottom: 20px;
    }

    .form-group {
      margin-bottom: 15px;
      text-align: left;
    }

    .form-group input, .form-group select {
      width: 100%;
      padding: 10px;
      font-size: 14px;
      border: 1px solid #ccc;
      border-radius: 5px;
    }

    .login-button {
      background-color: #007bff;
      color: white;
      padding: 12px;
      width: 100%;
      border: none;
      border-radius: 5px;
      font-weight: bold;
      margin-top: 10px;
      cursor: pointer;
      transition: background-color 0.3s;
    }

    .login-button:hover {
      background-color: #0056b3;
    }

    .login-footer {
      font-size: 13px;
      margin-top: 10px;
    }

    .login-footer a {
      color: #007bff;
      text-decoration: none;
      margin: 0 5px;
    }

    .support-buttons {
      margin-top: 15px;
      display: flex;
      justify-content: center;
      gap: 3px;
    }

    .support-buttons button {
      background-color: #007bff;
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 5px;
      font-size: 14px;
      cursor: pointer;
      transition: background-color 0.3s;
    }

    .support-buttons button:hover {
      background-color: #0056b3;
    }

    .note {
      margin-top: 5px;
      font-size: 12px;
      color: gray;
    }

    .pointnote {
      margin-top: 20px;
      font-size: 12px;
      color: gray;
    }

    .error {
      color: #dc3545;
      margin-bottom: 15px;
      font-size: 14px;
    }
  </style>
</head>
<body>
  <div class="login-card">
    <img src="IMAGES/UMPLOGO.png" class="logo" alt="UMPSA Logo" />
    <img src="IMAGES/LOGO PETAKOM.png" class="logo" alt="Petakom Logo" />
    <h2>LOGIN</h2>

    <!-- Error Message Display -->
    <?php if(!empty($error)): ?>
      <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
      <div class="form-group">
        <input type="text" name="email" placeholder="Email..." value="<?php echo htmlspecialchars($email); ?>" required>
      </div>
      <div class="form-group">
        <input type="password" name="password" placeholder="Password..." required>
      </div>
      <div class="form-group">
        <select name="role" required>
          <option value="">Select Role</option>
          <option value="Staff (Advisor)" <?php echo ($role === 'Staff (Advisor)') ? 'selected' : ''; ?>>Staff (Advisor)</option>
          <option value="Staff (Admin)" <?php echo ($role === 'Staff (Admin)') ? 'selected' : ''; ?>>Staff (Admin)</option>
          <option value="Student" <?php echo ($role === 'Student') ? 'selected' : ''; ?>>Student</option>
        </select>
      </div>
      <button class="login-button" type="submit" name="login">Login</button>
    </form>

    <div class="login-footer">
      <a href="#">First Time Login</a> |
      <a href="#">Forgot password?</a>
    </div>
    <p class="pointnote">.........................................................</p>
    <p class="note">Petakom User Support</p>

    <div class="support-buttons">
        <a href="https://ditec.umpsa.edu.my/digital-support/technical#sppb-tab1-1" target="_blank">
          <button>Staff/Ext</button>
        </a>
        <a href="https://ditec.umpsa.edu.my/digital-support/technical#sppb-tab1-1" target="_blank">
          <button>Student</button>
        </a>
    </div>
  </div>
  <script>
// Prevent back button after logout
history.pushState(null, null, document.URL);
window.addEventListener('popstate', function () {
    history.pushState(null, null, document.URL);
});

// Clear form on page load
window.onload = function() {
    document.querySelector('form').reset();
};

// Nuclear option for back button prevention
history.pushState(null, null, location.href);
window.onpopstate = function() {
    history.go(1);
};

// Clear form completely
document.addEventListener('DOMContentLoaded', function() {
    document.forms[0].reset();
    if (performance.navigation.type === 2) {
        // Came via back button - force reload
        location.reload(true);
    }
});

</script>
</body>
</html>