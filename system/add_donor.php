<?php
$page_title  = "Add Donor";
$active_page = "donors";
require_once "includes/auth.php";
require_role(['admin']);

include "includes/db.php";

$errors = [];

// Values shown in the form (empty at first, refilled if there is an error)
$old = [
  'donor_name'    => '',
  'donor_type'    => 'Foundation',
  'focus_country' => '',
  'target_group'  => 'Women',
  'annual_budget' => '',
  'min_grant'     => '',
  'max_grant'     => '',
  'email'         => ''
];
$old_sdgs = [];

function selected($a, $b) {
  return $a === $b ? 'selected' : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // 1. Read the form values
  foreach ($old as $key => $value) {
    if (isset($_POST[$key])) { $old[$key] = trim($_POST[$key]); }
  }
  $password = $_POST['password'] ?? '';
  $old_sdgs = isset($_POST['sdgs']) ? array_unique(array_map('intval', $_POST['sdgs'])) : [];

  // 2. Check the values (validation)
  if ($old['donor_name'] === '')    { $errors[] = "Donor name is required."; }
  if ($old['focus_country'] === '') { $errors[] = "Focus country is required."; }
  if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = "Please enter a valid email."; }
  if (strlen($password) < 6) { $errors[] = "The password must have at least 6 characters."; }

  foreach (['annual_budget', 'min_grant', 'max_grant'] as $field) {
    if (!is_numeric($old[$field]) || $old[$field] < 0) {
      $errors[] = "Please enter a valid number for " . str_replace('_', ' ', $field) . ".";
    }
  }
  if (empty($errors) && $old['min_grant'] > $old['max_grant']) {
    $errors[] = "The minimum grant cannot be bigger than the maximum grant.";
  }

  // 3. Is the email already used?
  if (empty($errors)) {
    $stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $old['email']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) { $errors[] = "This email is already registered."; }
    mysqli_stmt_close($stmt);
  }

  // 4. Save everything (all or nothing)
  if (empty($errors)) {
    mysqli_begin_transaction($conn);

    try {
      $hash   = password_hash($password, PASSWORD_DEFAULT);
      $budget = (float)$old['annual_budget'];
      $min    = (float)$old['min_grant'];
      $max    = (float)$old['max_grant'];

      // 4a. The login account
      $stmt = mysqli_prepare($conn,
        "INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'donor')");
      mysqli_stmt_bind_param($stmt, "sss", $old['donor_name'], $old['email'], $hash);
      mysqli_stmt_execute($stmt);
      $user_id = mysqli_insert_id($conn);

      // 4b. The donor profile
      $stmt = mysqli_prepare($conn,
        "INSERT INTO donors (user_id, donor_name, donor_type, focus_country, target_group, annual_budget, min_grant, max_grant)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
      mysqli_stmt_bind_param($stmt, "issssddd", $user_id, $old['donor_name'], $old['donor_type'],
                             $old['focus_country'], $old['target_group'], $budget, $min, $max);
      mysqli_stmt_execute($stmt);
      $donor_id = mysqli_insert_id($conn);

      // 4c. The priority SDGs
      $stmt = mysqli_prepare($conn, "INSERT INTO donor_sdg (donor_id, sdg_id) VALUES (?, ?)");
      foreach ($old_sdgs as $sdg_id) {
        mysqli_stmt_bind_param($stmt, "ii", $donor_id, $sdg_id);
        mysqli_stmt_execute($stmt);
      }

      mysqli_commit($conn);
      header("Location: donors.php?msg=added");
      exit;

    } catch (Exception $e) {
      mysqli_rollback($conn);
      $errors[] = "The donor could not be saved. Please check the data and try again.";
    }
  }
}

include "includes/header.php";
?>

<div class="page-header">
  <p>Fill in the form to register a new donor.</p>
  <a href="donors.php" class="btn">&larr; Back to Donors</a>
</div>

<?php if (!empty($errors)) { ?>
  <div class="alert alert-error">
    <ul>
      <?php foreach ($errors as $error) { ?>
        <li><?php echo htmlspecialchars($error); ?></li>
      <?php } ?>
    </ul>
  </div>
<?php } ?>

<div class="card">
  <form action="add_donor.php" method="post">

    <div class="form-grid">

      <div>
        <label for="donor_name">Donor Name</label>
        <input type="text" id="donor_name" name="donor_name" placeholder="e.g. Global Women Fund"
               value="<?php echo htmlspecialchars($old['donor_name']); ?>" required>
      </div>

      <div>
        <label for="donor_type">Donor Type</label>
        <select id="donor_type" name="donor_type">
          <option value="Foundation" <?php echo selected($old['donor_type'], 'Foundation'); ?>>Foundation</option>
          <option value="NGO" <?php echo selected($old['donor_type'], 'NGO'); ?>>NGO</option>
          <option value="Government" <?php echo selected($old['donor_type'], 'Government'); ?>>Government</option>
          <option value="Individual" <?php echo selected($old['donor_type'], 'Individual'); ?>>Individual</option>
        </select>
      </div>

      <div>
        <label for="focus_country">Focus Country</label>
        <input type="text" id="focus_country" name="focus_country" placeholder="e.g. Afghanistan"
               value="<?php echo htmlspecialchars($old['focus_country']); ?>" required>
      </div>

      <div>
        <label for="target_group">Target Group</label>
        <select id="target_group" name="target_group">
          <option value="Women" <?php echo selected($old['target_group'], 'Women'); ?>>Women</option>
          <option value="Girls" <?php echo selected($old['target_group'], 'Girls'); ?>>Girls</option>
          <option value="Youth" <?php echo selected($old['target_group'], 'Youth'); ?>>Youth</option>
          <option value="Refugees" <?php echo selected($old['target_group'], 'Refugees'); ?>>Refugees</option>
        </select>
      </div>

      <div>
        <label for="annual_budget">Annual Budget ($)</label>
        <input type="number" id="annual_budget" name="annual_budget" min="0" placeholder="e.g. 500000"
               value="<?php echo htmlspecialchars($old['annual_budget']); ?>" required>
      </div>

      <div>
        <label for="min_grant">Minimum Grant ($)</label>
        <input type="number" id="min_grant" name="min_grant" min="0" placeholder="e.g. 5000"
               value="<?php echo htmlspecialchars($old['min_grant']); ?>" required>
      </div>

      <div>
        <label for="max_grant">Maximum Grant ($)</label>
        <input type="number" id="max_grant" name="max_grant" min="0" placeholder="e.g. 50000"
               value="<?php echo htmlspecialchars($old['max_grant']); ?>" required>
      </div>

      <div>
        <label for="email">Login Email</label>
        <input type="email" id="email" name="email" placeholder="donor@example.com"
               value="<?php echo htmlspecialchars($old['email']); ?>" required>
      </div>

      <div>
        <label for="password">Temporary Password</label>
        <input type="password" id="password" name="password" placeholder="At least 6 characters" required>
      </div>

    </div>

    <label>Priority SDGs</label>
    <div class="checkbox-group">
      <?php
        $sdg_options = [1 => 'No Poverty', 3 => 'Good Health', 4 => 'Quality Education',
                        5 => 'Gender Equality', 8 => 'Decent Work', 10 => 'Reduced Inequalities'];
        foreach ($sdg_options as $number => $name) {
          $checked = in_array($number, $old_sdgs) ? 'checked' : '';
      ?>
        <label><input type="checkbox" name="sdgs[]" value="<?php echo $number; ?>" <?php echo $checked; ?>> SDG <?php echo $number; ?> - <?php echo $name; ?></label>
      <?php } ?>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-gold">Save Donor</button>
      <a href="donors.php" class="btn">Cancel</a>
    </div>

  </form>
</div>

<?php include "includes/footer.php"; ?>