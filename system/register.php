<?php
require_once "includes/auth.php";
require_once "includes/db.php";

// A logged-in user does not need to register
if (is_logged_in()) {
  header("Location: dashboard.php");
  exit;
}

// ----- Allowed choices (the same lists are used in the form and in the checks) -----
$donor_types   = ['Foundation', 'NGO', 'Government', 'Individual'];
$org_types     = ['NGO', 'Community Network', 'Social Enterprise', 'Cooperative'];
$target_groups = ['Women', 'Girls', 'Youth', 'Refugees'];
$sdg_options   = [1 => 'No Poverty', 3 => 'Good Health', 4 => 'Quality Education',
                  5 => 'Gender Equality', 8 => 'Decent Work', 10 => 'Reduced Inequalities'];

$errors = [];

// Values shown in the form (refilled if there is an error)
$old = [
  'full_name'       => '',
  'email'           => '',
  'role'            => 'donor',
  // donor fields
  'donor_name'      => '',
  'donor_type'      => 'Foundation',
  'focus_country'   => '',
  'target_group'    => 'Women',
  'annual_budget'   => '',
  'min_grant'       => '',
  'max_grant'       => '',
  // organization fields
  'org_name'        => '',
  'org_type'        => 'NGO',
  'country'         => '',
  'registration_no' => ''
];
$old_sdgs = [];

function selected($a, $b) {
  return (string)$a === (string)$b ? 'selected' : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // 1. Read the form values
  foreach ($old as $key => $value) {
    if (isset($_POST[$key])) { $old[$key] = trim($_POST[$key]); }
  }
  $password = $_POST['password'] ?? '';
  $confirm  = $_POST['confirm_password'] ?? '';
  $old_sdgs = isset($_POST['sdgs']) ? array_unique(array_map('intval', $_POST['sdgs'])) : [];

  // 2. Check the common fields
  if ($old['full_name'] === '') { $errors[] = "Your full name is required."; }
  if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = "Please enter a valid email."; }
  if (strlen($password) < 6)  { $errors[] = "The password must have at least 6 characters."; }
  if ($password !== $confirm) { $errors[] = "The two passwords do not match."; }
  if (!in_array($old['role'], ['donor', 'organization'])) {
    $errors[] = "Please choose Donor or Organization.";   // nobody can register as admin
  }

  // 3. Check the fields of the chosen role
  if ($old['role'] === 'donor') {
    if ($old['donor_name'] === '')    { $errors[] = "Donor name is required."; }
    if ($old['focus_country'] === '') { $errors[] = "Focus country is required."; }
    if (!in_array($old['donor_type'], $donor_types))     { $errors[] = "Please choose a donor type."; }
    if (!in_array($old['target_group'], $target_groups)) { $errors[] = "Please choose a target group."; }

    foreach (['annual_budget' => 'annual budget', 'min_grant' => 'minimum grant', 'max_grant' => 'maximum grant'] as $field => $label) {
      if (!is_numeric($old[$field]) || $old[$field] < 0) {
        $errors[] = "Please enter a valid number for the $label.";
      }
    }
    if (is_numeric($old['min_grant']) && is_numeric($old['max_grant'])
        && (float)$old['min_grant'] > (float)$old['max_grant']) {
      $errors[] = "The minimum grant cannot be bigger than the maximum grant.";
    }
    foreach ($old_sdgs as $sdg_id) {
      if (!array_key_exists($sdg_id, $sdg_options)) { $errors[] = "One of the SDGs is not valid."; break; }
    }

  } elseif ($old['role'] === 'organization') {
    if ($old['org_name'] === '') { $errors[] = "Organization name is required."; }
    if ($old['country'] === '')  { $errors[] = "Country is required."; }
    if (!in_array($old['org_type'], $org_types)) { $errors[] = "Please choose an organization type."; }
  }

  // 4. Is the email already used?
  if (empty($errors)) {
    $stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $old['email']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) { $errors[] = "This email is already registered. Please log in."; }
    mysqli_stmt_close($stmt);
  }

  // 5. Save everything in ONE transaction (all or nothing)
  if (empty($errors)) {
    mysqli_begin_transaction($conn);

    try {
      $hash = password_hash($password, PASSWORD_DEFAULT);

      // 5a. The login account
      $stmt = mysqli_prepare($conn,
        "INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)");
      mysqli_stmt_bind_param($stmt, "ssss", $old['full_name'], $old['email'], $hash, $old['role']);
      mysqli_stmt_execute($stmt);
      $user_id = mysqli_insert_id($conn);

      if ($old['role'] === 'donor') {

        // 5b. The donor profile
        $budget = (float)$old['annual_budget'];
        $min    = (float)$old['min_grant'];
        $max    = (float)$old['max_grant'];

        $stmt = mysqli_prepare($conn,
          "INSERT INTO donors (user_id, donor_name, donor_type, focus_country, target_group, annual_budget, min_grant, max_grant)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "issssddd", $user_id, $old['donor_name'], $old['donor_type'],
                               $old['focus_country'], $old['target_group'], $budget, $min, $max);
        mysqli_stmt_execute($stmt);
        $donor_id = mysqli_insert_id($conn);

        // 5c. The priority SDGs (optional)
        $stmt = mysqli_prepare($conn, "INSERT INTO donor_sdg (donor_id, sdg_id) VALUES (?, ?)");
        foreach ($old_sdgs as $sdg_id) {
          mysqli_stmt_bind_param($stmt, "ii", $donor_id, $sdg_id);
          mysqli_stmt_execute($stmt);
        }

      } else {

        // 5b. The organization profile (registration number is optional)
        $reg_no = ($old['registration_no'] === '') ? null : $old['registration_no'];

        $stmt = mysqli_prepare($conn,
          "INSERT INTO organizations (user_id, org_name, org_type, country, registration_no)
           VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "issss", $user_id, $old['org_name'], $old['org_type'],
                               $old['country'], $reg_no);
        mysqli_stmt_execute($stmt);
      }

      mysqli_commit($conn);
      header("Location: login.php?msg=registered");
      exit;

    } catch (Exception $e) {
      mysqli_rollback($conn);
      $errors[] = "Your account could not be created. Please check the data and try again.";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register | Donor-Project Matching System</title>
  <link rel="stylesheet" href="css/style.css?v=19">
</head>
<body>

  <div class="auth-page">

    <!-- ===== LEFT SIDE: welcome panel ===== -->
    <aside class="auth-side">
      <a href="index.php" class="auth-brand">Donor Matching</a>

      <div class="auth-side-text">
        <h2>Join the system</h2>
        <p>Create a free account in one minute.</p>

        <ul class="auth-points">
          <li><strong>Donors:</strong> publish funding opportunities and see matching projects</li>
          <li><strong>Organizations:</strong> add projects, apply for funding and report outcomes</li>
          <li>Your password is stored safely (hashed)</li>
        </ul>
      </div>

      <a href="index.php" class="auth-back">&larr; Back to home page</a>
    </aside>

    <!-- ===== RIGHT SIDE: the form ===== -->
    <main class="auth-main">
    <div class="login-box register-box card">

      <h1>Create an Account</h1>
      <p>Register as a donor or an organization.</p>

      <?php if (!empty($errors)) { ?>
        <div class="alert alert-error">
          <ul>
            <?php foreach ($errors as $error) { ?>
              <li><?php echo htmlspecialchars($error); ?></li>
            <?php } ?>
          </ul>
        </div>
      <?php } ?>

      <form action="register.php" method="post" onsubmit="return checkPasswords();">

        <!-- ===== 1. Account (for everybody) ===== -->
        <div class="reg-grid">
          <div>
            <label for="full_name">Your Full Name</label>
            <input type="text" id="full_name" name="full_name" placeholder="e.g. Khurshid Fayzi"
                   value="<?php echo htmlspecialchars($old['full_name']); ?>" required>
          </div>

          <div>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="you@example.com"
                   value="<?php echo htmlspecialchars($old['email']); ?>" required>
          </div>

          <div>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="At least 6 characters" minlength="6" required>
          </div>

          <div>
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Type the password again" required>
          </div>
        </div>

        <label for="role">Register as</label>
        <select id="role" name="role" onchange="showRoleFields();">
          <option value="donor" <?php echo selected($old['role'], 'donor'); ?>>Donor</option>
          <option value="organization" <?php echo selected($old['role'], 'organization'); ?>>Organization</option>
        </select>

        <!-- ===== 2. Donor details ===== -->
        <div id="donor-fields" class="reg-section">
          <h3>Donor Details</h3>
          <div class="reg-grid">
            <div>
              <label for="donor_name">Donor Name</label>
              <input type="text" id="donor_name" name="donor_name" placeholder="e.g. Global Women Fund"
                     value="<?php echo htmlspecialchars($old['donor_name']); ?>">
            </div>

            <div>
              <label for="donor_type">Donor Type</label>
              <select id="donor_type" name="donor_type">
                <?php foreach ($donor_types as $t) { ?>
                  <option value="<?php echo $t; ?>" <?php echo selected($old['donor_type'], $t); ?>><?php echo $t; ?></option>
                <?php } ?>
              </select>
            </div>

            <div>
              <label for="focus_country">Focus Country</label>
              <input type="text" id="focus_country" name="focus_country" placeholder="e.g. Afghanistan"
                     value="<?php echo htmlspecialchars($old['focus_country']); ?>">
            </div>

            <div>
              <label for="target_group">Target Group</label>
              <select id="target_group" name="target_group">
                <?php foreach ($target_groups as $g) { ?>
                  <option value="<?php echo $g; ?>" <?php echo selected($old['target_group'], $g); ?>><?php echo $g; ?></option>
                <?php } ?>
              </select>
            </div>

            <div>
              <label for="annual_budget">Annual Budget ($)</label>
              <input type="number" id="annual_budget" name="annual_budget" min="0" placeholder="e.g. 500000"
                     value="<?php echo htmlspecialchars($old['annual_budget']); ?>">
            </div>

            <div>
              <label for="min_grant">Minimum Grant ($)</label>
              <input type="number" id="min_grant" name="min_grant" min="0" placeholder="e.g. 5000"
                     value="<?php echo htmlspecialchars($old['min_grant']); ?>">
            </div>

            <div>
              <label for="max_grant">Maximum Grant ($)</label>
              <input type="number" id="max_grant" name="max_grant" min="0" placeholder="e.g. 50000"
                     value="<?php echo htmlspecialchars($old['max_grant']); ?>">
            </div>
          </div>

          <label>Priority SDGs (optional)</label>
          <div class="checkbox-group">
            <?php foreach ($sdg_options as $number => $name) { ?>
              <label>
                <input type="checkbox" name="sdgs[]" value="<?php echo $number; ?>" <?php echo in_array($number, $old_sdgs) ? 'checked' : ''; ?>>
                SDG <?php echo $number; ?>
              </label>
            <?php } ?>
          </div>
        </div>

        <!-- ===== 3. Organization details ===== -->
        <div id="org-fields" class="reg-section">
          <h3>Organization Details</h3>
          <div class="reg-grid">
            <div>
              <label for="org_name">Organization Name</label>
              <input type="text" id="org_name" name="org_name" placeholder="e.g. Hope for Women"
                     value="<?php echo htmlspecialchars($old['org_name']); ?>">
            </div>

            <div>
              <label for="org_type">Organization Type</label>
              <select id="org_type" name="org_type">
                <?php foreach ($org_types as $t) { ?>
                  <option value="<?php echo $t; ?>" <?php echo selected($old['org_type'], $t); ?>><?php echo $t; ?></option>
                <?php } ?>
              </select>
            </div>

            <div>
              <label for="country">Country</label>
              <input type="text" id="country" name="country" placeholder="e.g. Bangladesh"
                     value="<?php echo htmlspecialchars($old['country']); ?>">
            </div>

            <div>
              <label for="registration_no">Registration No. (optional)</label>
              <input type="text" id="registration_no" name="registration_no" placeholder="e.g. REG-BD-2002"
                     value="<?php echo htmlspecialchars($old['registration_no']); ?>">
            </div>
          </div>
        </div>

        <button type="submit" class="btn">Register</button>

      </form>

      <p>Already have an account? <a href="login.php">Log in</a></p>

    </div>
    </main>

  </div>

  <script>
    // Show only the details of the chosen role
    function showRoleFields() {
      var role = document.getElementById("role").value;
      document.getElementById("donor-fields").style.display = (role === "donor") ? "block" : "none";
      document.getElementById("org-fields").style.display   = (role === "organization") ? "block" : "none";
    }

    // Check that the two passwords are the same before sending
    function checkPasswords() {
      var pass1 = document.getElementById("password").value;
      var pass2 = document.getElementById("confirm_password").value;

      if (pass1 !== pass2) {
        alert("The two passwords do not match.");
        return false;
      }
      return true;
    }

    // Run once when the page opens
    showRoleFields();
  </script>

</body>
</html>