<?php
$page_title  = "Applications";
$active_page = "applications";

require_once "includes/auth.php";
require_login();

include "includes/db.php";

$role     = current_role();
$donor_id = (int)current_donor_id();
$org_id   = (int)current_org_id();

// Who may SUBMIT an application? Admin and organizations (not donors).
$can_apply = ($role === 'admin' || $role === 'organization');

$errors = [];

function selected($a, $b) {
  return (string)$a === (string)$b ? 'selected' : '';
}

// Values shown in the form. If the user came from an "Apply" button,
// the opportunity is already selected.
$old = [
  'project_id'       => '',
  'opportunity_id'   => isset($_GET['opportunity_id']) ? (string)(int)$_GET['opportunity_id'] : '',
  'requested_amount' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // A donor cannot submit applications
  if (!$can_apply) {
    show_access_denied("Donors cannot submit applications.");
  }

  // 1. Read the form values
  foreach ($old as $key => $value) {
    if (isset($_POST[$key])) { $old[$key] = trim($_POST[$key]); }
  }

  // 2. Basic checks
  if (!ctype_digit($old['project_id']))     { $errors[] = "Please choose a project."; }
  if (!ctype_digit($old['opportunity_id'])) { $errors[] = "Please choose a funding opportunity."; }
  if (!is_numeric($old['requested_amount']) || $old['requested_amount'] <= 0) {
    $errors[] = "Please enter a requested amount bigger than 0.";
  }

  // 3. Business rules (checked against the database)
  if (empty($errors)) {
    $project_id     = (int)$old['project_id'];
    $opportunity_id = (int)$old['opportunity_id'];
    $amount         = (float)$old['requested_amount'];

    // 3a. The project (and who owns it)
    $stmt = mysqli_prepare($conn, "SELECT status, org_id FROM projects WHERE project_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $project_id);
    mysqli_stmt_execute($stmt);
    $project = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$project) {
      $errors[] = "This project does not exist.";
    } elseif ($role === 'organization' && (int)$project['org_id'] !== $org_id) {
      // OWNERSHIP CHECK: an organization may apply only with its own projects
      $errors[] = "You can only apply with your own projects.";
    } elseif ($project['status'] !== 'Seeking Funding') {
      $errors[] = "Only projects that are still seeking funding can apply.";
    }

    // 3b. The funding opportunity
    $stmt = mysqli_prepare($conn,
      "SELECT status, deadline, funding_amount FROM funding_opportunities WHERE opportunity_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $opportunity_id);
    mysqli_stmt_execute($stmt);
    $opp = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$opp) {
      $errors[] = "This funding opportunity does not exist.";
    } else {
      if ($opp['status'] !== 'Open' || $opp['deadline'] < date('Y-m-d')) {
        $errors[] = "This funding opportunity is closed.";
      }
      if ($amount > $opp['funding_amount']) {
        $errors[] = "The requested amount cannot be bigger than the funding amount ($"
                    . number_format($opp['funding_amount']) . ").";
      }
    }

    // 3c. Has this project already applied for this opportunity?
    if (empty($errors)) {
      $stmt = mysqli_prepare($conn,
        "SELECT application_id FROM applications WHERE project_id = ? AND opportunity_id = ?");
      mysqli_stmt_bind_param($stmt, "ii", $project_id, $opportunity_id);
      mysqli_stmt_execute($stmt);
      mysqli_stmt_store_result($stmt);
      if (mysqli_stmt_num_rows($stmt) > 0) {
        $errors[] = "This project has already applied for this opportunity.";
      }
      mysqli_stmt_close($stmt);
    }
  }

  // 4. Save the application (status Pending, date = today)
  if (empty($errors)) {
    try {
      $stmt = mysqli_prepare($conn,
        "INSERT INTO applications (opportunity_id, project_id, submitted_date, requested_amount, status)
         VALUES (?, ?, CURDATE(), ?, 'Pending')");
      mysqli_stmt_bind_param($stmt, "iid", $opportunity_id, $project_id, $amount);
      mysqli_stmt_execute($stmt);

      header("Location: applications.php?msg=submitted");
      exit;

    } catch (Exception $e) {
      $errors[] = "The application could not be saved. Please try again.";
    }
  }
}

// ----- Lists for the form (only for admin and organizations) -----
if ($can_apply) {

  // Projects that still need funding (an organization sees only its own)
  if ($role === 'organization') {
    $stmt = mysqli_prepare($conn,
      "SELECT project_id, title FROM projects
       WHERE status = 'Seeking Funding' AND org_id = ?
       ORDER BY title");
    mysqli_stmt_bind_param($stmt, "i", $org_id);
  } else {
    $stmt = mysqli_prepare($conn,
      "SELECT project_id, title FROM projects WHERE status = 'Seeking Funding' ORDER BY title");
  }
  mysqli_stmt_execute($stmt);
  $projects_result = mysqli_stmt_get_result($stmt);

  // Opportunities that are open and not past their deadline
  $opps_result = mysqli_query($conn,
    "SELECT opportunity_id, title FROM funding_opportunities
     WHERE status = 'Open' AND deadline >= CURDATE() ORDER BY title");
}

// ----- The applications table (filtered by role) -----
if ($role === 'organization') {
  $page_title  = "My Applications";
  $table_title = "My Applications";
  $where       = "WHERE p.org_id = ?";
  $bind_id     = $org_id;
} elseif ($role === 'donor') {
  $page_title  = "Applications Received";
  $table_title = "Applications Sent to My Funding Opportunities";
  $where       = "WHERE f.donor_id = ?";
  $bind_id     = $donor_id;
} else {
  $table_title = "All Applications";
  $where       = "";
  $bind_id     = null;
}

$stmt = mysqli_prepare($conn,
  "SELECT a.application_id, p.title AS project_title, o.org_name, f.title AS opp_title,
          a.submitted_date, a.requested_amount, a.status
   FROM applications a
   JOIN projects p              ON p.project_id = a.project_id
   JOIN organizations o         ON o.org_id = p.org_id
   JOIN funding_opportunities f ON f.opportunity_id = a.opportunity_id
   $where
   ORDER BY a.application_id");
if ($bind_id !== null) {
  mysqli_stmt_bind_param($stmt, "i", $bind_id);
}
mysqli_stmt_execute($stmt);
$apps_result = mysqli_stmt_get_result($stmt);

include "includes/header.php";
?>

<?php if (isset($_GET['msg']) && $_GET['msg'] == 'submitted') { ?>
  <div class="alert alert-success">Application submitted successfully. Its status is Pending.</div>
<?php } ?>

<?php if (!empty($errors)) { ?>
  <div class="alert alert-error">
    <ul>
      <?php foreach ($errors as $error) { ?>
        <li><?php echo htmlspecialchars($error); ?></li>
      <?php } ?>
    </ul>
  </div>
<?php } ?>

<?php if ($can_apply) { ?>
<div class="card">
  <h3>Submit a New Application</h3>

  <form action="applications.php" method="post">
    <div class="form-grid">

      <div>
        <label for="project"><?php echo ($role === 'organization') ? 'My Project' : 'Project'; ?></label>
        <select id="project" name="project_id">
          <option value="">-- Choose --</option>
          <?php while ($p = mysqli_fetch_assoc($projects_result)) { ?>
            <option value="<?php echo $p['project_id']; ?>" <?php echo selected($old['project_id'], $p['project_id']); ?>>
              <?php echo htmlspecialchars($p['title']); ?>
            </option>
          <?php } ?>
        </select>
      </div>

      <div>
        <label for="opportunity">Funding Opportunity</label>
        <select id="opportunity" name="opportunity_id">
          <option value="">-- Choose --</option>
          <?php while ($o = mysqli_fetch_assoc($opps_result)) { ?>
            <option value="<?php echo $o['opportunity_id']; ?>" <?php echo selected($old['opportunity_id'], $o['opportunity_id']); ?>>
              <?php echo htmlspecialchars($o['title']); ?>
            </option>
          <?php } ?>
        </select>
      </div>

      <div>
        <label for="amount">Requested Amount ($)</label>
        <input type="number" id="amount" name="requested_amount" min="1" placeholder="e.g. 5000"
               value="<?php echo htmlspecialchars($old['requested_amount']); ?>" required>
      </div>

    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-gold">Submit Application</button>
    </div>
  </form>
</div>
<?php } ?>

<div class="card table-card <?php echo $can_apply ? 'section-gap' : ''; ?>">
  <h3><?php echo htmlspecialchars($table_title); ?></h3>

  <table>
    <tr>
      <th>ID</th>
      <th>Project</th>
      <th>Organization</th>
      <th>Funding Opportunity</th>
      <th>Submitted Date</th>
      <th>Requested Amount</th>
      <th>Status</th>
    </tr>

    <?php if (mysqli_num_rows($apps_result) == 0) { ?>
      <tr><td colspan="7">No applications to show.</td></tr>
    <?php } ?>

    <?php while ($row = mysqli_fetch_assoc($apps_result)) { ?>
      <?php
        if ($row['status'] == 'Approved')     { $cls = 'badge-approved'; }
        elseif ($row['status'] == 'Rejected') { $cls = 'badge-rejected'; }
        else                                  { $cls = 'badge-pending'; }
      ?>
      <tr>
        <td><?php echo $row['application_id']; ?></td>
        <td><?php echo htmlspecialchars($row['project_title']); ?></td>
        <td><?php echo htmlspecialchars($row['org_name']); ?></td>
        <td><?php echo htmlspecialchars($row['opp_title']); ?></td>
        <td><?php echo $row['submitted_date']; ?></td>
        <td>$<?php echo number_format($row['requested_amount']); ?></td>
        <td><span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
      </tr>
    <?php } ?>

  </table>
</div>

<?php include "includes/footer.php"; ?>