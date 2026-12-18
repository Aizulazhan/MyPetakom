<?php
session_start();

// Destroy all session data
session_unset();
session_destroy();
session_write_close();
setcookie(session_name(), '', 0, '/');

// Prevent caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// JavaScript to prevent back button
echo '<script type="text/javascript">
    window.history.forward();
    function noBack() {
        window.history.forward();
    }
</script>';

// Redirect with logout flag
header("Location: Login.php?logout=true");
exit();
?>