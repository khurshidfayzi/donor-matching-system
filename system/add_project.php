<?php
$page_title  = "Add Project";
$active_page = "projects";

require_once "includes/auth.php";
require_role(['admin', 'organization']);

include "includes/db.php";

$errors = [];

$sdg_options = [1 => 'No Poverty', 3 => 'Good Health', 4 => 'Quality Education',
                5 => 'Gender Equality', 8 => 'Decent Work', 10 => 'Reduced Inequalities'];

$old = [
  'org_id'          => '',
  'title'           => '',
  'country'         => '',
  'target_group'    => 'Women',
  'budget_required' => '',
  'start_date'      => '',
  'end_date'        => '',
  'primary_sdg'     => '',
  'description'     => ''
];
$old_sdgs = [];

function selected($a, $b) {
  return (string)$a === (string)$b ? 'selected' : '';
}

$is_org = is_organization();

if ($is_org) {
  // An organization always adds projects for ITSELF (taken from the session)
  $old['org_id'] = (string)(int)current_org_id();

  $stmt = mysqli_prepare($conn, "SELECT org_name FROM organizations WHERE org_id = ?");
  $my_org_id = (int)current_org_id();
  mysqli_stmt_bind_param($stmt, "i", $my_org_id);
  mysqli_stmt_execute($stmt);
  $my_org = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);
  $my_org_name = $my_org ? $my_org['org_name'] : '';
} else {
  // Admin: organizations for the drop-down list
  $org_result = mysqli_query($conn, "SELECT org_id, org_name FROM organizations ORDER BY org_name");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // 1. Read the form values
  foreach ($old as $key => $value) {
    if (isset($_POST[$key])) { $old[$key] = trim($_POST[$key]); }
  }
  $old_sdgs = isset($_POST['sdgs']) ? array_unique(array_map('intval', $_POST['sdgs'])) : [];

  // An organization cannot choose another organization (ignore the form value)
  if ($is_org) {
    $old['org_id'] = (string)(int)current_org_id();
  }

  // 2. Check the values (validation)
  if ($old['title'] === '')   { $errors[] = "Project title is required."; }
  if ($old['country'] === '') { $errors[] = "Country is required."; }
  if (!is_numeric($old['budget_required']) || $old['budget_required'] <= 0) {
    $errors[] = "Please enter a budget bigger than 0.";
  }
  if ($old['start_date'] === '' || $old['end_date'] === '') {
    $errors[] = "Start date and end date are required.";
  } elseif ($old['end_date'] < $old['start_date']) {
    $errors[] = "The end date cannot be before the start date.";
  }
  if (!array_key_exists((int)$old['primary_sdg'], $sdg_options)) {
    $errors[] = "Please choose a primary SDG.";
  }

  // Does the chosen organization exist?
  if ($old['org_id'] === '' || !ctype_digit($old['org_id'])) {
    $errors[] = "Please choose an organization.";
  } else {
    $stmt = mysqli_prepare($conn, "SELECT org_id FROM organizations WHERE org_id = ?");
    $org_id_check = (int)$old['org_id'];
    mysqli_stmt_bind_param($stmt, "i", $org_id_check);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) == 0) { $errors[] = "This organization does not exist."; }
    mysqli_stmt_close($stmt);
  }

  // 3. Save everything (all or nothing)
  if (empty($errors)) {
    mysqli_begin_transaction($conn);

    try {
      $org_id  = (int)$old['org_id'];
      $budget  = (float)$old['budget_required'];
      $primary = (int)$old['primary_sdg'];

      // 3a. The project (the status starts as "Seeking Funding")
      $stmt = mysqli_prepare($conn,
        "INSERT INTO projects (org_id, title, description, country, target_group, budget_required, status, start_date, end_date)
         VALUES (?, ?, ?, ?, ?, ?, 'Seeking Funding', ?, ?)");
      mysqli_stmt_bind_param($stmt, "issssdss", $org_id, $old['title'], $old['description'],
                             $old['country'], $old['target_group'], $budget,
                             $old['start_date'], $old['end_date']);
      mysqli_stmt_execute($stmt);
      $project_id = mysqli_insert_id($conn);

      // 3b. The primary SDG (is_primary = 1)
      $stmt = mysqli_prepare($conn,
        "INSERT INTO project_sdg (project_id, sdg_id, is_primary) VALUES (?, ?, ?)");
      $is_primary = 1;
      mysqli_stmt_bind_param($stmt, "iii", $project_id, $primary, $is_primary);
      mysqli_stmt_execute($stmt);

      // 3c. The other SDGs (is_primary = 0), without the primary one
      $is_primary = 0;
      foreach (array_diff($old_sdgs, [$primary]) as $sdg_id) {
        mysqli_stmt_bind_param($stmt, "iii", $project_id, $sdg_id, $is_primary);
        mysqli_stmt_execute($stmt);
      }

      mysqli_commit($conn);
      header("Location: projects.php?msg=added");
      exit;

    } catch (Exception $e) {
      mysqli_rollback($conn);
      $errors[] = "The project could not be saved. Please check the data and try again.";
    }
  }
}

include "includes/header.php";
?>

<div class="page-header">
  <p>Fill in the form to add a new project that needs funding.</p>
  <a href="projects.php" class="btn">&larr; Back to Projects</a>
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
  <form action="add_project.php" method="post">

    <div class="form-grid">

      <div>
        <label for="org_id">Organization</label>
        <?php if ($is_org) { ?>
          <!-- Organization: chosen automatically, cannot be changed -->
          <input type="text" id="org_id" value="<?php echo htmlspecialchars($my_org_name); ?>" readonly>
        <?php } else { ?>
          <select id="org_id" name="org_id">
            <option value="">-- Choose --</option>
            <?php while ($o = mysqli_fetch_assoc($org_result)) { ?>
              <option value="<?php echo $o['org_id']; ?>" <?php echo selected($old['org_id'], $o['org_id']); ?>>
                <?php echo htmlspecialchars($o['org_name']); ?>
              </option>
            <?php } ?>
          </select>
        <?php } ?>
      </div>

      <div>
        <label for="title">Project Title</label>
        <input type="text" id="title" name="title" placeholder="e.g. Girls Digital Literacy"
               value="<?php echo htmlspecialchars($old['title']); ?>" required>
      </div>

      <div>
        <label for="country">Country</label>
        <input type="text" id="country" name="country" placeholder="e.g. Bangladesh"
               value="<?php echo htmlspecialchars($old['country']); ?>" required>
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
        <label for="budget_required">Budget Required ($)</label>
        <input type="number" id="budget_required" name="budget_required" min="1" placeholder="e.g. 8000"
               value="<?php echo htmlspecialchars($old['budget_required']); ?>" required>
      </div>

      <div>
        <label for="start_date">Start Date</label>
        <input type="date" id="start_date" name="start_date"
               value="<?php echo htmlspecialchars($old['start_date']); ?>" required>
      </div>

      <div>
        <label for="end_date">End Date</label>
        <input type="date" id="end_date" name="end_date"
               value="<?php echo htmlspecialchars($old['end_date']); ?>" required>
      </div>

      <div>
        <label for="primary_sdg">Primary SDG</label>
        <select id="primary_sdg" name="primary_sdg">
          <option value="">-- Choose --</option>
          <?php foreach ($sdg_options as $number => $name) { ?>
            <option value="<?php echo $number; ?>" <?php echo selected($old['primary_sdg'], $number); ?>>
              SDG <?php echo $number; ?> - <?php echo $name; ?>
            </option>
          <?php } ?>
        </select>
      </div>

    </div>

    <label for="description">Project Description</label>
    <textarea id="description" name="description" placeholder="Describe what the project will do and who it will help."><?php echo htmlspecialchars($old['description']); ?></textarea>

    <label>Other Related SDGs (optional)</label>
    <div class="checkbox-group">
      <?php foreach ($sdg_options as $number => $name) { ?>
        <label>
          <input type="checkbox" name="sdgs[]" value="<?php echo $number; ?>" <?php echo in_array($number, $old_sdgs) ? 'checked' : ''; ?>>
          SDG <?php echo $number; ?>
        </label>
      <?php } ?>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-gold">Save Project</button>
      <a href="projects.php" class="btn">Cancel</a>
    </div>

  </form>
</div>

<?php include "includes/footer.php"; ?>