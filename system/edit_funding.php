<?php
$page_title  = "Edit Funding Opportunity";
$active_page = "funding";

require_once "includes/auth.php";
require_role(['admin', 'donor']);

include "includes/db.php";

$errors = [];
$notice = "";

$sdg_options = [1 => 'No Poverty', 3 => 'Good Health', 4 => 'Quality Education',
                5 => 'Gender Equality', 8 => 'Decent Work', 10 => 'Reduced Inequalities'];

$sector_options = ['Education', 'Vocational Training', 'Small Business', 'Health', 'Agriculture'];

function selected($a, $b) {
  return (string)$a === (string)$b ? 'selected' : '';
}

// Turns a list of SDG ids into text, e.g. [5, 4] -> "SDG 4, SDG 5"
function sdg_text($ids) {
  sort($ids);
  return count($ids) ? 'SDG ' . implode(', SDG ', $ids) : '-';
}

// ------------------------------------------------------------
// 1. Which opportunity? (edit_funding.php?id=5)
// ------------------------------------------------------------
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare($conn,
  "SELECT f.*, d.donor_name
   FROM funding_opportunities f
   JOIN donors d ON d.donor_id = f.donor_id
   WHERE f.opportunity_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$opp = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$opp) {
  show_access_denied("This funding opportunity does not exist.");
}

// ------------------------------------------------------------
// 2. OWNERSHIP CHECK: a donor may edit ONLY its own opportunities
// ------------------------------------------------------------
if (is_donor() && (int)$opp['donor_id'] !== (int)current_donor_id()) {
  show_access_denied("You can only edit your own funding opportunities.");
}

// ------------------------------------------------------------
// 3. Applications already sent to this opportunity
//    (they decide what may still be changed)
// ------------------------------------------------------------
$stmt = mysqli_prepare($conn,
  "SELECT COUNT(*)                                    AS total,
          SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending,
          MAX(submitted_date)                         AS latest
   FROM applications
   WHERE opportunity_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$apps = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$app_count     = (int)$apps['total'];
$pending_count = (int)$apps['pending'];
$latest_app    = $apps['latest'];          // e.g. "2026-11-10" (or null)

// RULE 1: the amount can be changed only while NOBODY has applied yet
$amount_locked = ($app_count > 0);

// Does the change history table exist? (see the SQL in the guide)
$has_log = (mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'opportunity_changes'")) > 0);

// ------------------------------------------------------------
// 4. Values shown in the form: start with what is saved now
// ------------------------------------------------------------
$saved = [
  'title'                => $opp['title'],
  'funding_amount'       => (string)(float)$opp['funding_amount'],
  'target_sector'        => $opp['target_sector'],
  'deadline'             => $opp['deadline'],
  'status'               => $opp['status'],
  'eligibility_criteria' => $opp['eligibility_criteria'] ?? ''
];
$old = $saved;

$saved_sdgs = [];
$stmt = mysqli_prepare($conn, "SELECT sdg_id FROM opportunity_sdg WHERE opportunity_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) { $saved_sdgs[] = (int)$r['sdg_id']; }
mysqli_stmt_close($stmt);
$old_sdgs = $saved_sdgs;

// If an old row uses a sector that is not in our list, keep it as a choice
if (!in_array($saved['target_sector'], $sector_options)) {
  $sector_options[] = $saved['target_sector'];
}

// ------------------------------------------------------------
// 5. The form was sent: check and save
//    The DONOR is always locked. The AMOUNT is locked once someone applied.
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  foreach ($old as $key => $value) {
    if (isset($_POST[$key])) { $old[$key] = trim($_POST[$key]); }
  }
  $old_sdgs = isset($_POST['sdgs']) ? array_values(array_unique(array_map('intval', $_POST['sdgs']))) : [];

  // A locked amount is never taken from the form
  if ($amount_locked) {
    $old['funding_amount'] = $saved['funding_amount'];
  }

  // --- Validation ---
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

  $date = DateTime::createFromFormat('Y-m-d', $old['deadline']);
  if (!$date || $date->format('Y-m-d') !== $old['deadline']) {
    $errors[] = "Please choose a valid deadline.";
  } else {
    if ($old['status'] === 'Open' && $old['deadline'] < date('Y-m-d')) {
      $errors[] = "An open opportunity cannot have a deadline in the past. Choose a new date or set the status to Closed.";
    }
    // RULE 2: the deadline cannot be earlier than an application that was already sent
    if ($latest_app !== null && $old['deadline'] < $latest_app) {
      $errors[] = "The deadline cannot be earlier than " . $latest_app
                . ", because an application was already submitted on that date.";
    }
  }

  if (count($old_sdgs) == 0) {
    $errors[] = "Please choose at least one SDG.";
  } else {
    foreach ($old_sdgs as $sdg_id) {
      if (!array_key_exists($sdg_id, $sdg_options)) { $errors[] = "One of the SDGs is not valid."; break; }
    }
  }

  // --- What really changed? (old value -> new value) ---
  $changes = [];
  if (empty($errors)) {
    $labels = ['title' => 'Title', 'funding_amount' => 'Funding amount', 'target_sector' => 'Target sector',
               'deadline' => 'Deadline', 'status' => 'Status', 'eligibility_criteria' => 'Eligibility'];
    foreach ($labels as $key => $label) {
      $before = $saved[$key];
      $after  = $old[$key];
      if ($key === 'funding_amount') {
        $before = '$' . number_format((float)$before);
        $after  = '$' . number_format((float)$after);
      }
      if ((string)$before !== (string)$after) {
        $changes[] = [$label, $before, $after];
      }
    }
    if (sdg_text($saved_sdgs) !== sdg_text($old_sdgs)) {
      $changes[] = ['SDGs', sdg_text($saved_sdgs), sdg_text($old_sdgs)];
    }

    if (count($changes) == 0) {
      $notice = "Nothing was changed, so nothing was saved.";
    }
  }

  // --- Save everything (all or nothing) ---
  if (empty($errors) && count($changes) > 0) {
    mysqli_begin_transaction($conn);

    try {
      $amount = (float)$old['funding_amount'];

      // 5a. Update the opportunity (donor_id is NOT changed)
      $stmt = mysqli_prepare($conn,
        "UPDATE funding_opportunities
         SET title = ?, funding_amount = ?, target_sector = ?, deadline = ?, status = ?, eligibility_criteria = ?
         WHERE opportunity_id = ?");
      mysqli_stmt_bind_param($stmt, "sdssssi", $old['title'], $amount, $old['target_sector'],
                             $old['deadline'], $old['status'], $old['eligibility_criteria'], $id);
      mysqli_stmt_execute($stmt);

      // 5b. Replace its SDGs: delete the old ones, insert the new ones
      $stmt = mysqli_prepare($conn, "DELETE FROM opportunity_sdg WHERE opportunity_id = ?");
      mysqli_stmt_bind_param($stmt, "i", $id);
      mysqli_stmt_execute($stmt);

      $stmt = mysqli_prepare($conn, "INSERT INTO opportunity_sdg (opportunity_id, sdg_id) VALUES (?, ?)");
      foreach ($old_sdgs as $sdg_id) {
        mysqli_stmt_bind_param($stmt, "ii", $id, $sdg_id);
        mysqli_stmt_execute($stmt);
      }

      // 5c. Write each change into the history (who, what, old value, new value)
      if ($has_log) {
        $user_id = (int)current_user()['user_id'];
        $stmt = mysqli_prepare($conn,
          "INSERT INTO opportunity_changes (opportunity_id, changed_by, field_name, old_value, new_value)
           VALUES (?, ?, ?, ?, ?)");
        foreach ($changes as $c) {
          mysqli_stmt_bind_param($stmt, "iisss", $id, $user_id, $c[0], $c[1], $c[2]);
          mysqli_stmt_execute($stmt);
        }
      }

      mysqli_commit($conn);
      header("Location: funding.php?msg=updated");
      exit;

    } catch (Exception $e) {
      mysqli_rollback($conn);
      $errors[] = "The changes could not be saved. Please check the data and try again.";
    }
  }
}

// ------------------------------------------------------------
// 6. Change history of this opportunity (newest first)
// ------------------------------------------------------------
$history = [];
if ($has_log) {
  $stmt = mysqli_prepare($conn,
    "SELECT c.field_name, c.old_value, c.new_value, c.changed_at, u.full_name, u.role
     FROM opportunity_changes c
     JOIN users u ON u.user_id = c.changed_by
     WHERE c.opportunity_id = ?
     ORDER BY c.changed_at DESC, c.change_id DESC
     LIMIT 20");
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);
  while ($r = mysqli_fetch_assoc($res)) { $history[] = $r; }
  mysqli_stmt_close($stmt);
}

// Short text for long values in the history table
function short_text($text, $max = 60) {
  $text = (string)$text;
  return (strlen($text) > $max) ? substr($text, 0, $max) . '...' : $text;
}

include "includes/header.php";
?>

<div class="page-header">
  <p>Change the details of this funding opportunity.</p>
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

<?php if ($notice !== '') { ?>
  <div class="alert alert-info"><?php echo htmlspecialchars($notice); ?></div>
<?php } ?>

<?php if ($app_count > 0) { ?>
  <div class="alert alert-info">
    <strong><?php echo $app_count; ?> application(s)</strong> already received
    (<?php echo $pending_count; ?> still pending). Because of this:
    <ul>
      <li>the <strong>funding amount is locked</strong>;</li>
      <li>the deadline cannot be earlier than <strong><?php echo htmlspecialchars($latest_app); ?></strong> (the latest application);</li>
      <li>changing the sector or SDGs does not change the applications that were already sent;</li>
      <li>setting the status to <strong>Closed</strong> stops new applications, but pending ones can still be reviewed by the admin.</li>
    </ul>
  </div>
<?php } ?>

<div class="card">
  <form action="edit_funding.php?id=<?php echo $id; ?>" method="post">

    <div class="form-grid">

      <div>
        <label for="title">Opportunity Title</label>
        <input type="text" id="title" name="title" placeholder="e.g. Women Skills Grant"
               value="<?php echo htmlspecialchars($old['title']); ?>" required>
      </div>

      <div>
        <label for="donor">Donor <span class="locked-tag">locked</span></label>
        <input type="text" id="donor" class="locked-field"
               value="<?php echo htmlspecialchars($opp['donor_name']); ?>" readonly>
      </div>

      <div>
        <?php if ($amount_locked) { ?>
          <label for="funding_amount">Funding Amount ($) <span class="locked-tag">locked</span></label>
          <input type="text" id="funding_amount" class="locked-field"
                 value="<?php echo number_format((float)$saved['funding_amount']); ?>" readonly>
        <?php } else { ?>
          <label for="funding_amount">Funding Amount ($)</label>
          <input type="number" id="funding_amount" name="funding_amount" min="1" step="any"
                 value="<?php echo htmlspecialchars($old['funding_amount']); ?>" required>
          <small class="field-hint">Can be changed until the first application arrives.</small>
        <?php } ?>
      </div>

      <div>
        <label for="target_sector">Target Sector</label>
        <select id="target_sector" name="target_sector">
          <?php foreach ($sector_options as $sector) { ?>
            <option value="<?php echo htmlspecialchars($sector); ?>" <?php echo selected($old['target_sector'], $sector); ?>>
              <?php echo htmlspecialchars($sector); ?>
            </option>
          <?php } ?>
        </select>
      </div>

      <div>
        <label for="deadline">Application Deadline</label>
        <input type="date" id="deadline" name="deadline"
               <?php if ($latest_app !== null) { ?>min="<?php echo htmlspecialchars($latest_app); ?>"<?php } ?>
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
      <button type="submit" class="btn btn-gold">Save Changes</button>
      <a href="funding.php" class="btn">Cancel</a>
    </div>

  </form>
</div>

<?php if ($has_log) { ?>
<div class="card table-card section-gap">
  <h3>Change History</h3>
  <table>
    <tr>
      <th>Date &amp; Time</th>
      <th>Changed By</th>
      <th>Field</th>
      <th>Old Value</th>
      <th>New Value</th>
    </tr>

    <?php if (count($history) == 0) { ?>
      <tr><td colspan="5">No changes yet.</td></tr>
    <?php } ?>

    <?php foreach ($history as $h) { ?>
      <tr>
        <td><?php echo htmlspecialchars($h['changed_at']); ?></td>
        <td><?php echo htmlspecialchars($h['full_name']); ?> (<?php echo htmlspecialchars(ucfirst($h['role'])); ?>)</td>
        <td><?php echo htmlspecialchars($h['field_name']); ?></td>
        <td><?php echo htmlspecialchars(short_text($h['old_value'])); ?></td>
        <td><?php echo htmlspecialchars(short_text($h['new_value'])); ?></td>
      </tr>
    <?php } ?>
  </table>
</div>
<?php } ?>

<?php include "includes/footer.php"; ?>