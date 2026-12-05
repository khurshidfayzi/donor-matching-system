<?php
$page_title  = "Add Funding Opportunity";
$active_page = "funding";

require_once "includes/auth.php";
require_role(['admin', 'donor']);

include "includes/db.php";

$errors = [];

$sdg_options = [1 => 'No Poverty', 3 => 'Good Health', 4 => 'Quality Education',
                5 => 'Gender Equality', 8 => 'Decent Work', 10 => 'Reduced Inequalities'];

$sector_options = ['Education', 'Vocational Training', 'Small Business', 'Health', 'Agriculture'];

$old = [
  'donor_id'             => '',
  'title'                => '',
  'funding_amount'       => '',
  'target_sector'        => 'Education',
  'deadline'             => '',
  'status'               => 'Open',
  'eligibility_criteria' => ''
];
$old_sdgs = [];

function selected($a, $b) {
  return (string)$a === (string)$b ? 'selected' : '';
}

$is_donor = is_donor();

if ($is_donor) {
  // A donor always adds opportunities for ITSELF (taken from the session)
  $old['donor_id'] = (string)(int)current_donor_id();

  $stmt = mysqli_prepare($conn, "SELECT donor_name FROM donors WHERE donor_id = ?");
  $my_donor_id = (int)current_donor_id();
  mysqli_stmt_bind_param($stmt, "i", $my_donor_id);
  mysqli_stmt_execute($stmt);
  $my_donor = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);
  $my_donor_name = $my_donor ? $my_donor['donor_name'] : '';
} else {
  // Admin: donors for the drop-down list
  $donor_result = mysqli_query($conn, "SELECT donor_id, donor_name FROM donors ORDER BY donor_name");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // 1. Read the form values
  foreach ($old as $key => $value) {
    if (isset($_POST[$key])) { $old[$key] = trim($_POST[$key]); }
  }
  $old_sdgs = isset($_POST['sdgs']) ? array_unique(array_map('intval', $_POST['sdgs'])) : [];

  // A donor cannot choose another donor (ignore the form value)
  if ($is_donor) {
    $old['donor_id'] = (string)(int)current_donor_id();
  }

  // 2. Check the values (validation)
  if ($old['title'] === '') { $errors[] = "Opportunity title is required."; }

  if (!is_numeric($old['funding_amount']) || $old['funding_amount'] <= 0) {
    $errors[] = "Please enter a funding amount bigger than 0.";
  }

  if (!in_array($old['target_sector'], $sector_options)) {
    $errors[] = "Please choose a target sector.";
  }

  if (!in_array($old['status'], ['Open', 'Closed'])) {
    $errors[] = "Please choose a valid status.";
  }

  // Deadline: a real date, and not in the past for an Open opportunity
  $date = DateTime::createFromFormat('Y-m-d', $old['deadline']);
  if (!$date || $date->format('Y-m-d') !== $old['deadline']) {
    $errors[] = "Please choose a valid deadline.";
  } elseif ($old['status'] === 'Open' && $old['deadline'] < date('Y-m-d')) {
    $errors[] = "An open opportunity cannot have a deadline in the past.";
  }

  // At least one SDG, and only SDGs from our list
  if (count($old_sdgs) == 0) {
    $errors[] = "Please choose at least one SDG.";
  } else {
    foreach ($old_sdgs as $sdg_id) {
      if (!array_key_exists($sdg_id, $sdg_options)) { $errors[] = "One of the SDGs is not valid."; break; }
    }
  }

  // Does the chosen donor exist?
  if ($old['donor_id'] === '' || !ctype_digit($old['donor_id'])) {
    $errors[] = "Please choose a donor.";
  } else {
    $stmt = mysqli_prepare($conn, "SELECT donor_id FROM donors WHERE donor_id = ?");
    $donor_check = (int)$old['donor_id'];
    mysqli_stmt_bind_param($stmt, "i", $donor_check);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) == 0) { $errors[] = "This donor does not exist."; }
    mysqli_stmt_close($stmt);
  }

  // 3. Save everything (all or nothing)
  if (empty($errors)) {
    mysqli_begin_transaction($conn);

    try {
      $donor_id = (int)$old['donor_id'];
      $amount   = (float)$old['funding_amount'];

      // 3a. The funding opportunity
      $stmt = mysqli_prepare($conn,
        "INSERT INTO funding_opportunities (donor_id, title, funding_amount, eligibility_criteria, deadline, target_sector, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)");
      mysqli_stmt_bind_param($stmt, "isdssss", $donor_id, $old['title'], $amount,
                             $old['eligibility_criteria'], $old['deadline'],
                             $old['target_sector'], $old['status']);
      mysqli_stmt_execute($stmt);
      $opportunity_id = mysqli_insert_id($conn);

      // 3b. The SDGs of this opportunity
      $stmt = mysqli_prepare($conn,
        "INSERT INTO opportunity_sdg (opportunity_id, sdg_id) VALUES (?, ?)");
      foreach ($old_sdgs as $sdg_id) {
        mysqli_stmt_bind_param($stmt, "ii", $opportunity_id, $sdg_id);
        mysqli_stmt_execute($stmt);
      }

      mysqli_commit($conn);
      header("Location: funding.php?msg=added");
      exit;

    } catch (Exception $e) {
      mysqli_rollback($conn);
      $errors[] = "The opportunity could not be saved. Please check the data and try again.";
    }
  }
}

include "includes/header.php";
?>

<div class="page-header">
  <p>Fill in the form to publish a new funding opportunity.</p>
  <a href="funding.php" class="btn">&larr; Back to Funding Opportunities</a>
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
  <form action="add_funding.php" method="post">

    <div class="form-grid">

      <div>
        <label for="title">Opportunity Title</label>
        <input type="text" id="title" name="title" placeholder="e.g. Women Skills Grant"
               value="<?php echo htmlspecialchars($old['title']); ?>" required>
      </div>

      <div>
        <label for="donor_id">Donor</label>
        <?php if ($is_donor) { ?>
          <!-- Donor: chosen automatically, cannot be changed -->
          <input type="text" id="donor_id" value="<?php echo htmlspecialchars($my_donor_name); ?>" readonly>
        <?php } else { ?>
          <select id="donor_id" name="donor_id">
            <option value="">-- Choose --</option>
            <?php while ($d = mysqli_fetch_assoc($donor_result)) { ?>
              <option value="<?php echo $d['donor_id']; ?>" <?php echo selected($old['donor_id'], $d['donor_id']); ?>>
                <?php echo htmlspecialchars($d['donor_name']); ?>
              </option>
            <?php } ?>
          </select>
        <?php } ?>
      </div>

      <div>
        <label for="funding_amount">Funding Amount ($)</label>
        <input type="number" id="funding_amount" name="funding_amount" min="1" placeholder="e.g. 50000"
               value="<?php echo htmlspecialchars($old['funding_amount']); ?>" required>
      </div>

      <div>
        <label for="target_sector">Target Sector</label>
        <select id="target_sector" name="target_sector">
          <?php foreach ($sector_options as $sector) { ?>
            <option value="<?php echo $sector; ?>" <?php echo selected($old['target_sector'], $sector); ?>>
              <?php echo $sector; ?>
            </option>
          <?php } ?>
        </select>
      </div>

      <div>
        <label for="deadline">Application Deadline</label>
        <input type="date" id="deadline" name="deadline"
               value="<?php echo htmlspecialchars($old['deadline']); ?>" required>
      </div>

      <div>
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="Open" <?php echo selected($old['status'], 'Open'); ?>>Open</option>
          <option value="Closed" <?php echo selected($old['status'], 'Closed'); ?>>Closed</option>
        </select>
      </div>

    </div>

    <label for="eligibility_criteria">Eligibility Requirements</label>
    <textarea id="eligibility_criteria" name="eligibility_criteria" placeholder="e.g. Registered NGOs working with women for at least 2 years."><?php echo htmlspecialchars($old['eligibility_criteria']); ?></textarea>

    <label>Relevant SDGs</label>
    <div class="checkbox-group">
      <?php foreach ($sdg_options as $number => $name) { ?>
        <label>
          <input type="checkbox" name="sdgs[]" value="<?php echo $number; ?>" <?php echo in_array($number, $old_sdgs) ? 'checked' : ''; ?>>
          SDG <?php echo $number; ?> - <?php echo $name; ?>
        </label>
      <?php } ?>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-gold">Save Opportunity</button>
      <a href="funding.php" class="btn">Cancel</a>
    </div>

  </form>
</div>

<?php include "includes/footer.php"; ?>