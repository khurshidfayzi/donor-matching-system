<?php
require_once "includes/auth.php";

// 1. Empty all session values
$_SESSION = [];

// 2. Delete the session cookie in the browser
if (ini_get("session.use_cookies")) {
  $p = session_get_cookie_params();
  setcookie(session_name(), '', time() - 42000,
            $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}

// 3. Destroy the session on the server
session_destroy();

// 4. Back to the login page with a message
header("Location: login.php?msg=logged_out");
exit;