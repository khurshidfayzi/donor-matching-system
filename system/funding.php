<?php
$page_title  = "Funding Opportunities";
$active_page = "funding";

require_once "includes/auth.php";
require_login();

include "includes/db.php";

$role     = current_role();
$donor_id = (int)current_donor_id();

// Which opportunities may this user see?
if ($role === 'donor') {
  $page_title = "My Funding Opportunities";
  $intro      = "The funding opportunities you have published.";
  $where      = "WHERE f.donor_id = ?";                              // only own
} elseif ($role === 'organization') {
  $page_title = "Open Funding Opportunities";
  $intro      = "Funding opportunities you can apply for now.";
  $where      = "WHERE f.status = 'Open' AND f.deadline >= CURDATE()"; // only open ones
} else {
  $intro      = "All funding opportunities offered by donors.";
  $where      = "";                                                  // admin sees all
}

$stmt = mysqli_prepare($conn,
  "SELECT f.opportunity_id, f.title, f.funding_amount, f.target_sector,
          f.deadline, f.status, d.donor_name,
          (SELECT GROUP_CONCAT(CONCAT('SDG ', g.goal_number)
                               ORDER BY g.goal_number SEPARATOR ', ')
           FROM opportunity_sdg os
           JOIN sdg_goals g ON g.sdg_id = os.sdg_id
           WHERE os.opportunity_id = f.opportunity_id) AS sdg_list
   FROM funding_opportunities f
   JOIN donors d ON d.donor_id = f.donor_id
   $where
   ORDER BY f.opportunity_id");
if ($role === 'donor') {
  mysqli_stmt_bind_param($stmt, "i", $donor_id);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Who may add opportunities? Admin and donors.
$can_add   = ($role === 'admin' || $role === 'donor');
// Who may apply? Admin and organizations (donors do not apply).
$can_apply = ($role === 'admin' || $role === 'organization');
// Who may edit? Admin (all) and donors (their own list only).
$can_edit  = ($role === 'admin' || $role === 'donor');
// Show the Action column if there is at least one button
$show_action = ($can_apply || $can_edit);

$today = date('Y-m-d');

include "includes/header.php";
?>

<?php if (isset($_GET['msg']) && $_GET['msg'] == 'added') { ?>
  <div class="alert alert-success">Funding opportunity added successfully.</div>
<?php } elseif (isset($_GET['msg']) && $_GET['msg'] == 'updated') { ?>
  <div class="alert alert-success">Funding opportunity updated successfully.</div>
<?php } ?>

<div class="page-header">
  <p><?php echo htmlspecialchars($intro); ?></p>
  <?php if ($can_add) { ?>
    <a href="add_funding.php" class="btn btn-gold">+ Add Opportunity</a>
  <?php } ?>
</div>

<div class="card table-card">
  <table>
    <tr>
      <th>ID</th>
      <th>Title</th>
      <th>Donor</th>
      <th>Funding Amount</th>
      <th>Target Sector</th>
      <th>SDGs</th>
      <th>Deadline</th>
      <th>Status</th>
      <?php if ($show_action) { ?><th>Action</th><?php } ?>
    </tr>

    <?php if (mysqli_num_rows($result) == 0) { ?>
      <tr><td colspan="9">No funding opportunities to show.</td></tr>
    <?php } ?>

    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
      <?php
        $cls     = ($row['status'] == 'Open') ? 'badge-approved' : 'badge-rejected';
        $is_open = ($row['status'] == 'Open' && $row['deadline'] >= $today);
      ?>
      <tr>
        <td><?php echo $row['opportunity_id']; ?></td>
        <td><?php echo htmlspecialchars($row['title']); ?></td>
        <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
        <td>$<?php echo number_format($row['funding_amount']); ?></td>
        <td><?php echo htmlspecialchars($row['target_sector']); ?></td>
        <td><?php echo $row['sdg_list'] ? htmlspecialchars($row['sdg_list']) : '-'; ?></td>
        <td><?php echo $row['deadline']; ?></td>
        <td><span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
        <?php if ($show_action) { ?>
          <td>
            <?php if ($can_apply && $is_open) { ?>
              <a href="applications.php?opportunity_id=<?php echo $row['opportunity_id']; ?>" class="btn btn-small">Apply</a>
            <?php } ?>
            <?php if ($can_edit) { ?>
              <a href="edit_funding.php?id=<?php echo $row['opportunity_id']; ?>" class="btn btn-small btn-gold">Edit</a>
            <?php } ?>
            <?php if (!($can_apply && $is_open) && !$can_edit) { ?>
              -
            <?php } ?>
          </td>
        <?php } ?>
      </tr>
    <?php } ?>

  </table>
</div>

<?php include "includes/footer.php"; ?>