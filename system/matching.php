<?php
$page_title  = "Matching & Allocation";
$active_page = "matching";

require_once "includes/auth.php";
require_role(['admin', 'donor']);

include "includes/db.php";

$role     = current_role();
$donor_id = (int)current_donor_id();
$is_donor = ($role === 'donor');
$is_admin = ($role === 'admin');

if ($is_donor) {
  $page_title = "My Matches";
}

// ---- Points for each rule (change here if the team wants different points) ----
$pts_sdg      = 40;
$pts_location = 25;
$pts_group    = 20;
$pts_amount   = 15;

// ============================================================
// A. LOAD THE DATA
// ============================================================

// 1. Projects that still need money, with their remaining funding gap
$projects = [];
$res = mysqli_query($conn,
  "SELECT p.project_id, p.title, p.country, p.target_group, p.budget_required,
          p.budget_required - COALESCE((SELECT SUM(a.allocated_amount)
                                        FROM allocations a
                                        WHERE a.project_id = p.project_id), 0) AS gap
   FROM projects p
   WHERE p.status = 'Seeking Funding'");
while ($r = mysqli_fetch_assoc($res)) { $projects[$r['project_id']] = $r; }

// 2. SDGs of every project: $project_sdgs[project_id][sdg_id] = is_primary
$project_sdgs = [];
$res = mysqli_query($conn, "SELECT project_id, sdg_id, is_primary FROM project_sdg");
while ($r = mysqli_fetch_assoc($res)) {
  $project_sdgs[$r['project_id']][$r['sdg_id']] = $r['is_primary'];
}

// 3. Donors (a donor sees ONLY itself) and their SDGs
$donors = [];
if ($is_donor) {
  $stmt = mysqli_prepare($conn,
    "SELECT donor_id, donor_name, focus_country, target_group, min_grant, max_grant
     FROM donors WHERE donor_id = ?");
  mysqli_stmt_bind_param($stmt, "i", $donor_id);
} else {
  $stmt = mysqli_prepare($conn,
    "SELECT donor_id, donor_name, focus_country, target_group, min_grant, max_grant FROM donors");
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) { $donors[$r['donor_id']] = $r; }

$donor_sdgs = [];
$res = mysqli_query($conn, "SELECT donor_id, sdg_id FROM donor_sdg");
while ($r = mysqli_fetch_assoc($res)) { $donor_sdgs[$r['donor_id']][] = $r['sdg_id']; }

// 4. Pairs that already have an allocation
$existing = [];
$res = mysqli_query($conn, "SELECT donor_id, project_id FROM allocations");
while ($r = mysqli_fetch_assoc($res)) { $existing[$r['donor_id'] . '-' . $r['project_id']] = true; }

// 5. Applications that can be allocated:
//    project applied to an opportunity of this donor, not rejected, not allocated yet.
//    $apps[donor_id-project_id] = the application
$apps = [];
$res = mysqli_query($conn,
  "SELECT a.application_id, a.project_id, a.requested_amount, a.status, f.donor_id
   FROM applications a
   JOIN funding_opportunities f ON f.opportunity_id = a.opportunity_id
   WHERE a.status <> 'Rejected'
     AND a.application_id NOT IN (SELECT application_id FROM allocations)
   ORDER BY a.application_id");
while ($r = mysqli_fetch_assoc($res)) {
  $key = $r['donor_id'] . '-' . $r['project_id'];
  if (!isset($apps[$key])) { $apps[$key] = $r; }   // keep the first one
}

// The score of one donor + project pair (returns the points of each rule)
function match_parts($d, $p, $project_sdgs, $donor_sdgs, $pts) {
  // SDG points: full for the primary SDG, half for any other shared SDG
  $sdg_pts = 0;
  $this_project_sdgs = $project_sdgs[$p['project_id']] ?? [];
  $this_donor_sdgs   = $donor_sdgs[$d['donor_id']] ?? [];
  foreach ($this_project_sdgs as $sdg_id => $is_primary) {
    if (in_array($sdg_id, $this_donor_sdgs)) {
      if ($is_primary == 1) { $sdg_pts = $pts['sdg']; }
      elseif ($sdg_pts < $pts['sdg'] / 2) { $sdg_pts = $pts['sdg'] / 2; }
    }
  }

  $loc_pts = ($d['focus_country'] == $p['country']) ? $pts['loc'] : 0;
  $grp_pts = ($d['target_group'] == $p['target_group']) ? $pts['grp'] : 0;
  $amt_pts = ($p['gap'] >= $d['min_grant'] && $p['gap'] <= $d['max_grant']) ? $pts['amt'] : 0;

  return [
    'sdg'   => $sdg_pts,
    'loc'   => $loc_pts,
    'grp'   => $grp_pts,
    'amt'   => $amt_pts,
    'score' => $sdg_pts + $loc_pts + $grp_pts + $amt_pts
  ];
}

$pts = ['sdg' => $pts_sdg, 'loc' => $pts_location, 'grp' => $pts_group, 'amt' => $pts_amount];

// ============================================================
// B. SAVE AN ALLOCATION (only the admin presses "Allocate")
// ============================================================
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  if (!$is_admin) {
    show_access_denied("Only the admin can allocate funds.");
  }

  // 1. Read the form values
  $application_id = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;
  $amount_text    = trim($_POST['amount'] ?? '');

  // 2. Find the application with its donor and project
  $stmt = mysqli_prepare($conn,
    "SELECT a.application_id, a.project_id, a.status, f.donor_id
     FROM applications a
     JOIN funding_opportunities f ON f.opportunity_id = a.opportunity_id
     WHERE a.application_id = ?");
  mysqli_stmt_bind_param($stmt, "i", $application_id);
  mysqli_stmt_execute($stmt);
  $app = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  // 3. Check everything
  if (!$app) {
    $errors[] = "This application does not exist.";
  } else {
    $key = $app['donor_id'] . '-' . $app['project_id'];

    if ($app['status'] === 'Rejected') {
      $errors[] = "A rejected application cannot be funded.";
    } elseif (!isset($projects[$app['project_id']])) {
      $errors[] = "This project is not seeking funding any more.";
    } elseif (isset($existing[$key]) || !isset($apps[$key])) {
      $errors[] = "This donor has already allocated money to this project.";
    }
  }

  if (empty($errors)) {
    $project = $projects[$app['project_id']];
    $donor   = $donors[$app['donor_id']];

    if (!is_numeric($amount_text) || $amount_text <= 0) {
      $errors[] = "Please enter an amount bigger than 0.";
    } elseif ((float)$amount_text > (float)$project['gap']) {
      $errors[] = "The amount cannot be bigger than the funding gap ($"
                  . number_format($project['gap']) . ").";
    }
  }

  // 4. Save (all or nothing)
  if (empty($errors)) {
    $amount = (float)$amount_text;
    $parts  = match_parts($donor, $project, $project_sdgs, $donor_sdgs, $pts);
    $score  = (float)$parts['score'];
    $d_id   = (int)$app['donor_id'];
    $p_id   = (int)$app['project_id'];

    mysqli_begin_transaction($conn);
    try {
      // 4a. The allocation
      $stmt = mysqli_prepare($conn,
        "INSERT INTO allocations (donor_id, project_id, application_id, match_score, allocated_amount, allocation_date, status)
         VALUES (?, ?, ?, ?, ?, CURDATE(), 'Confirmed')");
      mysqli_stmt_bind_param($stmt, "iiidd", $d_id, $p_id, $application_id, $score, $amount);
      mysqli_stmt_execute($stmt);

      // 4b. The application is now approved
      $stmt = mysqli_prepare($conn,
        "UPDATE applications SET status = 'Approved' WHERE application_id = ?");
      mysqli_stmt_bind_param($stmt, "i", $application_id);
      mysqli_stmt_execute($stmt);

      // 4c. If the whole budget is now covered, the project becomes "Funded"
      if ($amount >= (float)$project['gap']) {
        $stmt = mysqli_prepare($conn,
          "UPDATE projects SET status = 'Funded' WHERE project_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $p_id);
        mysqli_stmt_execute($stmt);
      }

      mysqli_commit($conn);
      header("Location: matching.php?msg=allocated");
      exit;

    } catch (Exception $e) {
      mysqli_rollback($conn);
      $errors[] = "The allocation could not be saved. Please try again.";
    }
  }
}

// ============================================================
// C. CALCULATE THE SUGGESTED MATCHES (for the table)
// ============================================================
$matches = [];
foreach ($donors as $d) {
  foreach ($projects as $p) {

    if ($p['gap'] <= 0) { continue; }
    $key = $d['donor_id'] . '-' . $p['project_id'];
    if (isset($existing[$key])) { continue; }

    $parts = match_parts($d, $p, $project_sdgs, $donor_sdgs, $pts);

    if ($parts['score'] > 0) {
      $app = $apps[$key] ?? null;
      $matches[] = [
        'donor'   => $d['donor_name'],
        'project' => $p['title'],
        'sdg'     => $parts['sdg'],
        'loc'     => $parts['loc'],
        'grp'     => $parts['grp'],
        'amt'     => $parts['amt'],
        'score'   => $parts['score'],
        'app'     => $app,
        // suggested amount = what was requested, but not more than the gap
        'suggest' => $app ? min((float)$app['requested_amount'], (float)$p['gap']) : 0
      ];
    }
  }
}

// Best score first (if equal, sort by donor name)
usort($matches, function ($a, $b) {
  if ($b['score'] == $a['score']) { return strcmp($a['donor'], $b['donor']); }
  return $b['score'] - $a['score'];
});

// ============================================================
// D. ALLOCATIONS ALREADY MADE (a donor sees only its own)
// ============================================================
$alloc_where = $is_donor ? "WHERE a.donor_id = ?" : "";
$stmt = mysqli_prepare($conn,
  "SELECT a.allocation_id, d.donor_name, p.title, a.allocated_amount,
          a.allocation_date, a.status
   FROM allocations a
   JOIN donors d   ON d.donor_id = a.donor_id
   JOIN projects p ON p.project_id = a.project_id
   $alloc_where
   ORDER BY a.allocation_id");
if ($is_donor) {
  mysqli_stmt_bind_param($stmt, "i", $donor_id);
}
mysqli_stmt_execute($stmt);
$alloc_result = mysqli_stmt_get_result($stmt);

include "includes/header.php";
?>

<?php if (isset($_GET['msg']) && $_GET['msg'] == 'allocated') { ?>
  <div class="alert alert-success">Funds allocated successfully. The application is now Approved.</div>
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

<div class="card">
  <h3>How the Match Score Works</h3>
  <p>The system compares a donor and a project on four points. The total is 100 points.
     <?php if ($is_admin) { ?>The admin can allocate only when the project has applied to one of the donor's opportunities.<?php } ?></p>

  <div class="details-grid" style="grid-template-columns: repeat(4, 1fr);">
    <div class="detail-item"><span>SDG Goal</span><strong><?php echo $pts_sdg; ?> points</strong></div>
    <div class="detail-item"><span>Location</span><strong><?php echo $pts_location; ?> points</strong></div>
    <div class="detail-item"><span>Target Group</span><strong><?php echo $pts_group; ?> points</strong></div>
    <div class="detail-item"><span>Amount Fit</span><strong><?php echo $pts_amount; ?> points</strong></div>
  </div>
</div>

<div class="card table-card section-gap">
  <h3><?php echo $is_donor ? 'Projects That Match My Priorities' : 'Suggested Matches'; ?></h3>
  <table>
    <tr>
      <th>Donor</th>
      <th>Project</th>
      <th>SDG</th>
      <th>Location</th>
      <th>Target Group</th>
      <th>Amount Fit</th>
      <th>Match Score</th>
      <?php if ($is_admin) { ?><th>Action</th><?php } ?>
    </tr>

    <?php if (count($matches) == 0) { ?>
      <tr><td colspan="8">No suggested matches right now.</td></tr>
    <?php } ?>

    <?php foreach ($matches as $m) { ?>
      <tr>
        <td><?php echo htmlspecialchars($m['donor']); ?></td>
        <td><?php echo htmlspecialchars($m['project']); ?></td>
        <td><span class="badge <?php echo $m['sdg'] > 0 ? 'badge-approved' : 'badge-rejected'; ?>"><?php echo $m['sdg'] > 0 ? 'Yes' : 'No'; ?></span></td>
        <td><span class="badge <?php echo $m['loc'] > 0 ? 'badge-approved' : 'badge-rejected'; ?>"><?php echo $m['loc'] > 0 ? 'Yes' : 'No'; ?></span></td>
        <td><span class="badge <?php echo $m['grp'] > 0 ? 'badge-approved' : 'badge-rejected'; ?>"><?php echo $m['grp'] > 0 ? 'Yes' : 'No'; ?></span></td>
        <td><span class="badge <?php echo $m['amt'] > 0 ? 'badge-approved' : 'badge-rejected'; ?>"><?php echo $m['amt'] > 0 ? 'Yes' : 'No'; ?></span></td>
        <td><strong><?php echo $m['score']; ?>%</strong></td>

        <?php if ($is_admin) { ?>
          <td>
            <?php if ($m['app']) { ?>
              <!-- Only the admin sees this form -->
              <form action="matching.php" method="post" class="allocate-form">
                <input type="hidden" name="application_id" value="<?php echo (int)$m['app']['application_id']; ?>">
                <input type="number" name="amount" min="1" step="1"
                       value="<?php echo (int)$m['suggest']; ?>" title="Amount ($)">
                <button type="submit" class="btn btn-small btn-gold"
                        onclick="return confirm('Allocate this amount?');">Allocate</button>
              </form>
            <?php } else { ?>
              <span class="muted-text">No application yet</span>
            <?php } ?>
          </td>
        <?php } ?>
      </tr>
    <?php } ?>

  </table>
</div>

<div class="card table-card section-gap">
  <h3><?php echo $is_donor ? 'My Allocations' : 'Allocations Made'; ?></h3>
  <table>
    <tr>
      <th>ID</th>
      <th>Donor</th>
      <th>Project</th>
      <th>Allocated Amount</th>
      <th>Date</th>
      <th>Status</th>
    </tr>

    <?php if (mysqli_num_rows($alloc_result) == 0) { ?>
      <tr><td colspan="6">No allocations yet.</td></tr>
    <?php } ?>

    <?php while ($row = mysqli_fetch_assoc($alloc_result)) { ?>
      <?php $cls = ($row['status'] == 'Confirmed') ? 'badge-approved' : 'badge-pending'; ?>
      <tr>
        <td><?php echo $row['allocation_id']; ?></td>
        <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
        <td><?php echo htmlspecialchars($row['title']); ?></td>
        <td>$<?php echo number_format($row['allocated_amount']); ?></td>
        <td><?php echo $row['allocation_date']; ?></td>
        <td><span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
      </tr>
    <?php } ?>

  </table>
</div>

<?php include "includes/footer.php"; ?>