<?php
$page_title  = "Record Outcome";
$active_page = "disbursements";

require_once "includes/auth.php";
require_role(['admin', 'organization']);

include "includes/db.php";

$is_org = is_organization();
$org_id = (int)current_org_id();

$errors = [];

$old = [
  'project_id'    => '',
  'indicator'     => '',
  'outcome_value' => '',
  'recorded_date' => date('Y-m-d')
];

function selected($a, $b) {
  return (string)$a === (string)$b ? 'selected' : '';
}

// Projects that have received funding (an organization sees only its own)
$projects = [];
if ($is_org) {
  $stmt = mysqli_prepare($conn,
    "SELECT p.project_id, p.title
     FROM projects p
     WHERE p.org_id = ?
       AND p.project_id IN (SELECT project_id FROM allocations)
     ORDER BY p.title");
  mysqli_stmt_bind_param($stmt, "i", $org_id);
} else {
  $stmt = mysqli_prepare($conn,
    "SELECT p.project_id, p.title
     FROM projects p
     WHERE p.project_id IN (SELECT project_id FROM allocations)
     ORDER BY p.title");
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) { $projects[$r['project_id']] = $r['title']; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // 1. Read the form values
  foreach ($old as $key => $value) {
    if (isset($_POST[$key])) { $old[$key] = trim($_POST[$key]); }
  }

  // 2. Check the values (validation)
  //    The project must be in the list above. For an organization this is also
  //    the OWNERSHIP CHECK: another organization's project is not in the list.
  if (!ctype_digit($old['project_id']) || !isset($projects[(int)$old['project_id']])) {
    $errors[] = "Please choose one of your funded projects.";
  }

  if ($old['indicator'] === '') {
    $errors[] = "Indicator is required.";
  } elseif (strlen($old['indicator']) > 150) {
    $errors[] = "The indicator can have at most 150 characters.";
  }

  if (!is_numeric($old['outcome_value']) || $old['outcome_value'] < 0) {
    $errors[] = "Please enter an outcome value of 0 or more.";
  }

  $date = DateTime::createFromFormat('Y-m-d', $old['recorded_date']);
  if (!$date || $date->format('Y-m-d') !== $old['recorded_date']) {
    $errors[] = "Please choose a valid recorded date.";
  } elseif ($old['recorded_date'] > date('Y-m-d')) {
    $errors[] = "The recorded date cannot be in the future.";
  }

  // 3. Save (all or nothing)
  if (empty($errors)) {
    $project_id = (int)$old['project_id'];
    $value      = (float)$old['outcome_value'];

    mysqli_begin_transaction($conn);
    try {
      // 3a. The next outcome number for this project (1, 2, 3 ...)
      $stmt = mysqli_prepare($conn,
        "SELECT COALESCE(MAX(outcome_no), 0) + 1 AS next_no
         FROM outcomes WHERE project_id = ? FOR UPDATE");
      mysqli_stmt_bind_param($stmt, "i", $project_id);
      mysqli_stmt_execute($stmt);
      $next_no = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['next_no'];
      mysqli_stmt_close($stmt);

      // 3b. The outcome
      $stmt = mysqli_prepare($conn,
        "INSERT INTO outcomes (project_id, outcome_no, indicator, outcome_value, recorded_date)
         VALUES (?, ?, ?, ?, ?)");
      mysqli_stmt_bind_param($stmt, "iisds", $project_id, $next_no, $old['indicator'],
                             $value, $old['recorded_date']);
      mysqli_stmt_execute($stmt);

      mysqli_commit($conn);
      header("Location: disbursements.php?msg=outcome_added");
      exit;

    } catch (Exception $e) {
      mysqli_rollback($conn);
      $errors[] = "The outcome could not be saved. Please try again.";
    }
  }
}

include "includes/header.php";
?>

<div class="page-header">
  <p>Record a result that a funded project has achieved.</p>
  <a href="disbursements.php" class="btn">&larr; Back to Disbursements &amp; Outcomes</a>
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

<?php if (count($projects) == 0) { ?>

  <div class="card">
    <p>Outcomes can be recorded only for projects that have received funding.
       <?php echo $is_org ? 'None of your projects has received funding yet.' : 'No project has received funding yet.'; ?></p>
  </div>

<?php } else { ?>

<div class="card">
  <form action="add_outcome.php" method="post">

    <div class="form-grid">

      <div>
        <label for="project_id"><?php echo $is_org ? 'My Funded Project' : 'Project'; ?></label>
        <select id="project_id" name="project_id">
          <option value="">-- Choose --</option>
          <?php foreach ($projects as $id => $title) { ?>
            <option value="<?php echo $id; ?>" <?php echo selected($old['project_id'], $id); ?>>
              <?php echo htmlspecialchars($title); ?>
            </option>
          <?php } ?>
        </select>
      </div>

      <div>
        <label for="indicator">Indicator</label>
        <input type="text" id="indicator" name="indicator" maxlength="150" placeholder="e.g. Women trained"
               value="<?php echo htmlspecialchars($old['indicator']); ?>" required>
      </div>

      <div>
        <label for="outcome_value">Outcome Value</label>
        <input type="number" id="outcome_value" name="outcome_value" min="0" step="any" placeholder="e.g. 50"
               value="<?php echo htmlspecialchars($old['outcome_value']); ?>" required>
      </div>

      <div>
        <label for="recorded_date">Recorded Date</label>
        <input type="date" id="recorded_date" name="recorded_date"
               value="<?php echo htmlspecialchars($old['recorded_date']); ?>" required>
      </div>

    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-gold">Save Outcome</button>
      <a href="disbursements.php" class="btn">Cancel</a>
    </div>

  </form>
</div>

<?php } ?>

<?php include "includes/footer.php"; ?>