<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "mypetakom", 3306);

// Check database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


$sql = "SELECT userID, password FROM user";
$result = mysqli_query($conn, $sql);

while($row = mysqli_fetch_assoc($result)) {
    $id = $row['userID'];
    $plain = $row['password'];

    // Skip if it's already hashed (starts with $2y$)
    if (strpos($plain, '$2y$') === 0) {
        continue;
    }

    $hashed = password_hash($plain, PASSWORD_DEFAULT);
    $update = "UPDATE user SET password = '$hashed' WHERE userID = $id";
    mysqli_query($conn, $update);
}

echo "✅ Passwords converted successfully.";
?>