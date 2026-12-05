<?php
$page_title  = "Donor Details";
$active_page = "donors";

require_once "includes/auth.php";
require_role(['admin', 'donor']);

// A donor may open ONLY their own profile
if (is_donor() && (int)($_GET['id'] ?? 0) !== (int)current_donor_id()) {
  show_access_denied("You can only view your own donor profile.");
}

include "includes/db.php";

// 1. Read the donor ID from the link (donor_details.php?id=2)
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// A small function: run a prepared query with ONE whole-number value (the donor ID)
function run_with_id($conn, $sql, $id) {
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  return mysqli_stmt_get_result($stmt);
}

// 2. Get this donor
$donor = mysqli_fetch_assoc(run_with_id($conn, "SELECT * FROM donors WHERE donor_id = ?", $id));

// 3. Get this donor's priority SDGs (empty priority goes last)
$sdg_result = run_with_id($conn,
  "SELECT g.goal_number, g.goal_name, ds.priority_level
   FROM donor_sdg ds
   JOIN sdg_goals g ON g.sdg_id = ds.sdg_id
   WHERE ds.donor_id = ?
   ORDER BY ds.priority_level IS NULL, ds.priority_level, g.goal_number", $id);

// 4. Get this donor's previous contributions
$contrib_result = run_with_id($conn,
  "SELECT p.title, a.allocated_amount, a.allocation_date, a.status
   FROM allocations a
   JOIN projects p ON p.project_id = a.project_id
   WHERE a.donor_id = ?
   ORDER BY a.allocation_date DESC", $id);

// 5. Get compatible projects (still seeking funding, sharing at least one SDG)
$compat_result = run_with_id($conn,
  "SELECT p.project_id, p.title, p.country, p.target_group, p.budget_required,
          COUNT(DISTINCT ds.sdg_id) AS shared_sdgs
   FROM projects p
   JOIN project_sdg ps ON ps.project_id = p.project_id
   JOIN donor_sdg ds   ON ds.sdg_id = ps.sdg_id AND ds.donor_id = ?
   WHERE p.status = 'Seeking Funding'
   GROUP BY p.project_id, p.title, p.country, p.target_group, p.budget_required
   ORDER BY shared_sdgs DESC, p.title", $id);

// Title and "Back" button depend on the role
if (is_donor()) {
  $page_title = "My Profile";
  $intro      = "Your donor profile, priorities and contributions.";
  $back_link  = "dashboard.php";
  $back_text  = "Back to Dashboard";
} else {
  $intro      = "Full profile of one donor.";
  $back_link  = "donors.php";
  $back_text  = "Back to Donors";
}

include "includes/header.php";
?>

<div class="page-header">
  <p><?php echo htmlspecialchars($intro); ?></p>
  <a href="<?php echo $back_link; ?>" class="btn">&larr; <?php echo $back_text; ?></a>
</div>

<?php if (!$donor) { ?>

  <div class="card">
    <p>Donor not found.</p>
  </div>

<?php } else { ?>

  <div class="card">
    <h3><?php echo htmlspecialchars($donor['donor_name']); ?></h3>

    <div class="details-grid">
      <div class="detail-item"><span>Donor Type</span><strong><?php echo htmlspecialchars($donor['donor_type']); ?></strong></div>
      <div class="detail-item"><span>Focus Country</span><strong><?php echo htmlspecialchars($donor['focus_country']); ?></strong></div>
      <div class="detail-item"><span>Target Group</span><strong><?php echo htmlspecialchars($donor['target_group']); ?></strong></div>
      <div class="detail-item"><span>Annual Budget</span><strong>$<?php echo number_format($donor['annual_budget']); ?></strong></div>
      <div class="detail-item"><span>Minimum Grant</span><strong>$<?php echo number_format($donor['min_grant']); ?></strong></div>
      <div class="detail-item"><span>Maximum Grant</span><strong>$<?php echo number_format($donor['max_grant']); ?></strong></div>
    </div>
  </div>

  <div class="card table-card section-gap">
    <h3>Priority SDGs</h3>
    <table>
      <tr>
        <th>Priority</th>
        <th>SDG</th>
        <th>Goal Name</th>
      </tr>

      <?php if (mysqli_num_rows($sdg_result) == 0) { ?>
        <tr><td colspan="3">No priority SDGs yet.</td></tr>
      <?php } ?>

      <?php while ($sdg = mysqli_fetch_assoc($sdg_result)) { ?>
        <tr>
          <td><?php echo ($sdg['priority_level'] !== null) ? $sdg['priority_level'] : '-'; ?></td>
          <td>SDG <?php echo $sdg['goal_number']; ?></td>
          <td><?php echo htmlspecialchars($sdg['goal_name']); ?></td>
        </tr>
      <?php } ?>

    </table>
  </div>

  <div class="card table-card section-gap">
    <h3>Previous Contributions</h3>
    <table>
      <tr>
        <th>Project</th>
        <th>Amount</th>
        <th>Date</th>
        <th>Status</th>
      </tr>

      <?php if (mysqli_num_rows($contrib_result) == 0) { ?>
        <tr><td colspan="4">No contributions yet.</td></tr>
      <?php } ?>

      <?php while ($c = mysqli_fetch_assoc($contrib_result)) { ?>
        <?php $cls = ($c['status'] == 'Confirmed') ? 'badge-approved' : 'badge-pending'; ?>
        <tr>
          <td><?php echo htmlspecialchars($c['title']); ?></td>
          <td>$<?php echo number_format($c['allocated_amount']); ?></td>
          <td><?php echo $c['allocation_date']; ?></td>
          <td><span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($c['status']); ?></span></td>
        </tr>
      <?php } ?>

    </table>
  </div>

  <div class="card table-card section-gap">
    <h3>Compatible Projects</h3>
    <table>
      <tr>
        <th>Project</th>
        <th>Shared SDGs</th>
        <th>Same Country</th>
        <th>Same Target Group</th>
        <th>Budget Required</th>
        <th>Action</th>
      </tr>

      <?php if (mysqli_num_rows($compat_result) == 0) { ?>
        <tr><td colspan="6">No compatible projects found.</td></tr>
      <?php } ?>

      <?php while ($p = mysqli_fetch_assoc($compat_result)) { ?>
        <?php
          $same_country = ($p['country'] == $donor['focus_country']);
          $same_group   = ($p['target_group'] == $donor['target_group']);
        ?>
        <tr>
          <td><?php echo htmlspecialchars($p['title']); ?></td>
          <td><?php echo $p['shared_sdgs']; ?></td>
          <td><span class="badge <?php echo $same_country ? 'badge-approved' : 'badge-rejected'; ?>"><?php echo $same_country ? 'Yes' : 'No'; ?></span></td>
          <td><span class="badge <?php echo $same_group ? 'badge-approved' : 'badge-rejected'; ?>"><?php echo $same_group ? 'Yes' : 'No'; ?></span></td>
          <td>$<?php echo number_format($p['budget_required']); ?></td>
          <td><a href="project_details.php?id=<?php echo $p['project_id']; ?>" class="btn btn-small">View</a></td>
        </tr>
      <?php } ?>

    </table>
  </div>

<?php } ?>

<?php include "includes/footer.php"; ?>