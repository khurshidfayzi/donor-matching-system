<?php
// includes/auth.php
// Include this file at the VERY TOP of every page (before any HTML).
// It starts the session and gives us small helper functions.

// 1. Start the session (only once)
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// 2. Is somebody logged in?
function is_logged_in() {
  return isset($_SESSION['user_id']);
}

// 3. Information about the logged-in user (or null if nobody is logged in)
function current_user() {
  if (!is_logged_in()) {
    return null;
  }
  return [
    'user_id'   => $_SESSION['user_id'],
    'full_name' => $_SESSION['full_name'],
    'role'      => $_SESSION['role'],
    'donor_id'  => $_SESSION['donor_id'],
    'org_id'    => $_SESSION['org_id']
  ];
}

// 4. Short helpers
function current_role()     { return $_SESSION['role'] ?? ''; }
function current_donor_id() { return $_SESSION['donor_id'] ?? null; }
function current_org_id()   { return $_SESSION['org_id'] ?? null; }

function is_admin()        { return current_role() === 'admin'; }
function is_donor()        { return current_role() === 'donor'; }
function is_organization() { return current_role() === 'organization'; }

// 5. Only logged-in users may continue. Others go to the login page.
function require_login() {
  // Tell the browser not to keep a copy of private pages.
  // (So pressing "Back" after logout does not show old data.)
  header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
  header("Pragma: no-cache");
  header("Expires: 0");

  if (!is_logged_in()) {
    header("Location: login.php");
    exit;
  }
}

// 6. Only the roles in the list may continue.
//    Example: require_role(['admin']);  or  require_role(['admin', 'donor']);
//    Others see a friendly "Access denied" card inside the normal layout.
function require_role($allowed_roles) {
  require_login();

  if (!in_array(current_role(), $allowed_roles)) {
    show_access_denied();
  }
}

// 7. Shows the "Access denied" card and stops the page.
function show_access_denied($message = "You do not have permission to open this page.") {
  global $page_title, $active_page, $conn;

 $page_title  = "Access Denied";
  $active_page = '';   // no menu item is highlighted

  http_response_code(403);
  include __DIR__ . "/header.php";
  ?>
  <div class="card">
    <h3>Access Denied</h3>
    <p><?php echo htmlspecialchars($message); ?></p>
    <div class="form-actions">
      <a href="dashboard.php" class="btn btn-gold">Go to Dashboard</a>
    </div>
  </div>
  <?php
  include __DIR__ . "/footer.php";
  exit;
}