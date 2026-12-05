<?php
require_once "includes/auth.php";
require_once "includes/db.php";

// If the user is already logged in and only OPENS this page,
// go straight to the dashboard.
// (If the form is SENT, we continue below and log in the new person.)
if (is_logged_in() && $_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: dashboard.php");
  exit;
}

$error = "";
$email = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // 0. A new login attempt: forget whoever was logged in before
  $_SESSION = [];

  // 1. Read the form values
  $email    = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';

  // 2. Both boxes must be filled
  if ($email === '' || $password === '') {
    $error = "Please enter your email and password.";

  } else {

    // 3. Find the user by email (prepared statement = safe)
    //    LEFT JOIN also brings the donor_id or org_id of this user
    $stmt = mysqli_prepare($conn,
      "SELECT u.user_id, u.full_name, u.password_hash, u.role,
              d.donor_id, o.org_id
       FROM users u
       LEFT JOIN donors d        ON d.user_id = u.user_id
       LEFT JOIN organizations o ON o.user_id = u.user_id
       WHERE u.email = ?
       LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    // 4. Check the password against the saved hash
    if (!$user || !password_verify($password, $user['password_hash'])) {
      $error = "Wrong email or password.";

    } elseif ($user['role'] === 'donor' && empty($user['donor_id'])) {
      $error = "This donor account has no donor profile. Please contact the admin.";

    } elseif ($user['role'] === 'organization' && empty($user['org_id'])) {
      $error = "This organization account has no organization profile. Please contact the admin.";

    } else {

      // 5. Correct! Make a new session ID (safety) and save the user in the session
      session_regenerate_id(true);

      $_SESSION['user_id']   = (int)$user['user_id'];
      $_SESSION['full_name'] = $user['full_name'];
      $_SESSION['role']      = $user['role'];
      $_SESSION['donor_id']  = ($user['donor_id'] !== null) ? (int)$user['donor_id'] : null;
      $_SESSION['org_id']    = ($user['org_id'] !== null) ? (int)$user['org_id'] : null;

      header("Location: dashboard.php");
      exit;
    }
  }
}

// Messages coming from other pages (logout, register)
$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | Donor-Project Matching System</title>
  <link rel="stylesheet" href="css/style.css?v=19">
</head>
<body>

  <div class="auth-page">

    <!-- ===== LEFT SIDE: welcome panel ===== -->
    <aside class="auth-side">
      <a href="index.php" class="auth-brand">Donor Matching</a>

      <div class="auth-side-text">
        <h2>Welcome back</h2>
        <p>Log in to match donors with women-focused projects, allocate funds and track results.</p>

        <ul class="auth-points">
          <li>SDG-aligned matching (SDG 5 and SDG 8)</li>
          <li>Each role sees only its own data</li>
          <li>Payments and outcomes in one place</li>
        </ul>

        <div class="auth-demo">
          <strong>Demo accounts</strong> (password: <code>password</code>)<br>
          Admin: khurshid.fayzi@auw.edu.bd<br>
          Donor: ayesha.khan@globalwomen.org<br>
          Organization: info@grameenfoundation.org
        </div>
      </div>

      <a href="index.php" class="auth-back">&larr; Back to home page</a>
    </aside>

    <!-- ===== RIGHT SIDE: the form ===== -->
    <main class="auth-main">
      <div class="login-box card">

        <h1>Log In</h1>
        <p>Please log in to continue.</p>

        <?php if ($msg === 'logged_out') { ?>
          <div class="alert alert-success">You have logged out successfully.</div>
        <?php } elseif ($msg === 'registered') { ?>
          <div class="alert alert-success">Your account was created. You can log in now.</div>
        <?php } ?>

        <?php if ($error !== '') { ?>
          <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <form action="login.php" method="post">

          <label for="email">Email</label>
          <input type="email" id="email" name="email" placeholder="you@example.com"
                 value="<?php echo htmlspecialchars($email); ?>" required>

          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="Enter your password" required>

          <button type="submit" class="btn">Log In</button>

        </form>

        <p>New user? <a href="register.php">Create an account</a></p>

      </div>
    </main>

  </div>

</body>
</html>