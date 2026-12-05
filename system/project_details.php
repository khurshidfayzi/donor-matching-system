<?php
$page_title  = "Project Details";
$active_page = "projects";

require_once "includes/auth.php";
require_login();

include "includes/db.php";

$role     = current_role();
$donor_id = (int)current_donor_id();
$org_id   = (int)current_org_id();

// 1. Read the project ID from the link (project_details.php?id=2)
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 2. Get this project and its organization name
$stmt = mysqli_prepare($conn,
  "SELECT p.*, o.org_name
   FROM projects p
   JOIN organizations o ON o.org_id = p.org_id
   WHERE p.project_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$project = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// 3. OWNERSHIP CHECK: may this user see this project?
if ($project) {

  if ($role === 'admin') {
    $allowed = true;

  } elseif ($role === 'organization') {
    // Only the organization that owns the project
    $allowed = ((int)$project['org_id'] === $org_id);

  } else {
    // Donor: projects still seeking funding, OR projects this donor has funded
    $allowed = ($project['status'] === 'Seeking Funding');

    if (!$allowed) {
      $stmt = mysqli_prepare($conn,
        "SELECT allocation_id FROM allocations WHERE project_id = ? AND donor_id = ?");
      mysqli_stmt_bind_param($stmt, "ii", $id, $donor_id);
      mysqli_stmt_execute($stmt);
      mysqli_stmt_store_result($stmt);
      $allowed = (mysqli_stmt_num_rows($stmt) > 0);
      mysqli_stmt_close($stmt);
    }
  }

  if (!$allowed) {
    show_access_denied("You do not have permission to view this project.");
  }
}

if ($project) {

  // 4. All SDGs of this project (primary one first)
  $stmt = mysqli_prepare($conn,
    "SELECT GROUP_CONCAT(CONCAT('SDG ', g.goal_number)
                         ORDER BY ps.is_primary DESC, g.goal_number SEPARATOR ', ') AS sdg_list
     FROM project_sdg ps
     JOIN sdg_goals g ON g.sdg_id = ps.sdg_id
     WHERE ps.project_id = ?");
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $sdg_row  = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);
  $sdg_list = $sdg_row['sdg_list'] ? $sdg_row['sdg_list'] : '-';

  // 5. How much money is already allocated to this project (all donors)
  $stmt = mysqli_prepare($conn,
    "SELECT COALESCE(SUM(allocated_amount), 0) AS total FROM allocations WHERE project_id = ?");
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $sum_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);

  $funded_so_far   = $sum_row['total'];
  $budget_required = $project['budget_required'];

  // 6. Funding gap and percentage
  $funding_gap = max(0, $budget_required - $funded_so_far);
  $percent     = ($budget_required > 0) ? min(100, round(($funded_so_far / $budget_required) * 100)) : 0;

  // 7. Matched donors. A donor sees only their OWN allocation row.
  if ($role === 'donor') {
    $stmt = mysqli_prepare($conn,
      "SELECT d.donor_name, a.match_score, a.allocated_amount, a.status
       FROM allocations a
       JOIN donors d ON d.donor_id = a.donor_id
       WHERE a.project_id = ? AND a.donor_id = ?
       ORDER BY a.match_score DESC");
    mysqli_stmt_bind_param($stmt, "ii", $id, $donor_id);
  } else {
    $stmt = mysqli_prepare($conn,
      "SELECT d.donor_name, a.match_score, a.allocated_amount, a.status
       FROM allocations a
       JOIN donors d ON d.donor_id = a.donor_id
       WHERE a.project_id = ?
       ORDER BY a.match_score DESC");
    mysqli_stmt_bind_param($stmt, "i", $id);
  }
  mysqli_stmt_execute($stmt);
  $donor_result = mysqli_stmt_get_result($stmt);

  // 8. Milestones
  $stmt = mysqli_prepare($conn,
    "SELECT milestone_no, description, due_date, status
     FROM milestones
     WHERE project_id = ?
     ORDER BY milestone_no");
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $mile_result = mysqli_stmt_get_result($stmt);
}

$back_text = ($role === 'organization') ? "Back to My Projects" : "Back to Projects";

include "includes/header.php";
?>

<div class="page-header">
  <p>Full profile of one project.</p>
  <a href="projects.php" class="btn">&larr; <?php echo $back_text; ?></a>
</div>

<?php if (!$project) { ?>

  <div class="card">
    <p>Project not found.</p>
  </div>

<?php } else { ?>

  <div class="card">
    <h3><?php echo htmlspecialchars($project['title']); ?></h3>

    <div class="details-grid">
      <div class="detail-item"><span>Organization</span><strong><?php echo htmlspecialchars($project['org_name']); ?></strong></div>
      <div class="detail-item"><span>Country</span><strong><?php echo htmlspecialchars($project['country']); ?></strong></div>
      <div class="detail-item"><span>Target Group</span><strong><?php echo htmlspecialchars($project['target_group']); ?></strong></div>
      <div class="detail-item"><span>SDG Alignment</span><strong><?php echo htmlspecialchars($sdg_list); ?></strong></div>
      <div class="detail-item"><span>Start Date</span><strong><?php echo htmlspecialchars($project['start_date'] ?? '-'); ?></strong></div>
      <div class="detail-item"><span>End Date</span><strong><?php echo htmlspecialchars($project['end_date'] ?? '-'); ?></strong></div>
    </div>

    <p class="section-gap"><?php echo htmlspecialchars($project['description'] ?? ''); ?></p>
  </div>

  <div class="card section-gap">
    <h3>Funding Gap</h3>

    <div class="details-grid">
      <div class="detail-item"><span>Budget Required</span><strong>$<?php echo number_format($budget_required); ?></strong></div>
      <div class="detail-item"><span>Funded So Far</span><strong>$<?php echo number_format($funded_so_far); ?></strong></div>
      <div class="detail-item"><span>Funding Gap</span><strong>$<?php echo number_format($funding_gap); ?></strong></div>
    </div>

    <div class="progress">
      <div class="progress-fill" style="width: <?php echo $percent; ?>%;"></div>
    </div>
    <p class="progress-text"><?php echo $percent; ?>% of the budget is funded</p>
  </div>

  <div class="card table-card section-gap">
    <h3><?php echo ($role === 'donor') ? 'My Allocation to This Project' : 'Matched Donors'; ?></h3>
    <table>
      <tr>
        <th>Donor</th>
        <th>Match Score</th>
        <th>Allocated Amount</th>
        <th>Status</th>
      </tr>

      <?php if (mysqli_num_rows($donor_result) == 0) { ?>
        <tr><td colspan="4">No allocations yet.</td></tr>
      <?php } ?>

      <?php while ($d = mysqli_fetch_assoc($donor_result)) { ?>
        <?php $cls = ($d['status'] == 'Confirmed') ? 'badge-approved' : 'badge-pending'; ?>
        <tr>
          <td><?php echo htmlspecialchars($d['donor_name']); ?></td>
          <td><?php echo number_format($d['match_score']); ?>%</td>
          <td>$<?php echo number_format($d['allocated_amount']); ?></td>
          <td><span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($d['status']); ?></span></td>
        </tr>
      <?php } ?>

    </table>
  </div>

  <div class="card table-card section-gap">
    <h3>Project Progress (Milestones)</h3>
    <table>
      <tr>
        <th>No.</th>
        <th>Milestone</th>
        <th>Due Date</th>
        <th>Status</th>
      </tr>

      <?php if (mysqli_num_rows($mile_result) == 0) { ?>
        <tr><td colspan="4">No milestones yet.</td></tr>
      <?php } ?>

      <?php while ($m = mysqli_fetch_assoc($mile_result)) { ?>
        <?php $cls = ($m['status'] == 'Completed') ? 'badge-approved' : 'badge-pending'; ?>
        <tr>
          <td><?php echo $m['milestone_no']; ?></td>
          <td><?php echo htmlspecialchars($m['description']); ?></td>
          <td><?php echo $m['due_date']; ?></td>
          <td><span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($m['status']); ?></span></td>
        </tr>
      <?php } ?>

    </table>
  </div>

<?php } ?>

<?php include "includes/footer.php"; ?>