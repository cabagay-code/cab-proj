<?php
// Simulan ang session
session_start();

// Burahin ang lahat ng session variables
$_SESSION = [];

// Burahin din ang session cookie kung meron
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 3600,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Wasakin ang session
session_destroy();

// Balik sa login page
header("Location: login.php");
exit;
?>
