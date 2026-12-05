<?php
$page_title  = "Disbursements & Outcomes";
$active_page = "disbursements";

require_once "includes/auth.php";
require_login();

include "includes/db.php";

$role     = current_role();
$donor_id = (int)current_donor_id();
$org_id   = (int)current_org_id();

// Filters for each role
if ($role === 'donor') {
  $page_title  = "My Allocations & Disbursements";
  $disb_where  = "WHERE a.donor_id = ?";                 // payments from this donor
  // Outcomes of the projects this donor has funded
  $out_where   = "WHERE o.project_id IN (SELECT project_id FROM allocations WHERE donor_id = ?)";
  $bind_id     = $donor_id;
} elseif ($role === 'organization') {
  $disb_where  = "WHERE p.org_id = ?";                   // payments to own projects
  $out_where   = "WHERE p.org_id = ?";                   // outcomes of own projects
  $bind_id     = $org_id;
} else {
  $disb_where  = "";                                     // admin sees all
  $out_where   = "";
  $bind_id     = null;
}

// Buttons: only admin records payments; admin and organizations record outcomes
$can_add_disbursement = ($role === 'admin');
$can_add_outcome      = ($role === 'admin' || $role === 'organization');

// 0. Donor only: the allocations of this donor
if ($role === 'donor') {
  $stmt = mysqli_prepare($conn,
    "SELECT a.allocation_id, p.title, a.allocated_amount, a.allocation_date, a.status
     FROM allocations a
     JOIN projects p ON p.project_id = a.project_id
     WHERE a.donor_id = ?
     ORDER BY a.allocation_id");
  mysqli_stmt_bind_param($stmt, "i", $donor_id);
  mysqli_stmt_execute($stmt);
  $alloc_result = mysqli_stmt_get_result($stmt);
}

// 1. Payments, with the donor and project of each allocation
$stmt = mysqli_prepare($conn,
  "SELECT di.allocation_id, di.disbursement_no, d.donor_name, p.title,
          di.amount, di.disbursement_date, di.status
   FROM disbursements di
   JOIN allocations a ON a.allocation_id = di.allocation_id
   JOIN donors d      ON d.donor_id = a.donor_id
   JOIN projects p    ON p.project_id = a.project_id
   $disb_where
   ORDER BY di.allocation_id, di.disbursement_no");
if ($bind_id !== null) {
  mysqli_stmt_bind_param($stmt, "i", $bind_id);
}
mysqli_stmt_execute($stmt);
$disb_result = mysqli_stmt_get_result($stmt);

// 2. Outcomes, with the project title
$stmt = mysqli_prepare($conn,
  "SELECT p.title, o.outcome_no, o.indicator, o.outcome_value, o.recorded_date
   FROM outcomes o
   JOIN projects p ON p.project_id = o.project_id
   $out_where
   ORDER BY o.project_id, o.outcome_no");
if ($bind_id !== null) {
  mysqli_stmt_bind_param($stmt, "i", $bind_id);
}
mysqli_stmt_execute($stmt);
$out_result = mysqli_stmt_get_result($stmt);

include "includes/header.php";
?>
<?php if (isset($_GET['msg']) && $_GET['msg'] == 'disbursement_added') { ?>
  <div class="alert alert-success">Disbursement recorded successfully.</div>
<?php } elseif (isset($_GET['msg']) && $_GET['msg'] == 'outcome_added') { ?>
  <div class="alert alert-success">Outcome recorded successfully.</div>
<?php } ?>

<?php if ($role === 'donor') { ?>
<div class="card table-card">
  <h3>My Allocations</h3>

  <table>
    <tr>
      <th>Allocation ID</th>
      <th>Project</th>
      <th>Allocated Amount</th>
      <th>Date</th>
      <th>Status</th>
    </tr>

    <?php if (mysqli_num_rows($alloc_result) == 0) { ?>
      <tr><td colspan="5">No allocations yet.</td></tr>
    <?php } ?>

    <?php while ($row = mysqli_fetch_assoc($alloc_result)) { ?>
      <?php $cls = ($row['status'] == 'Confirmed') ? 'badge-approved' : 'badge-pending'; ?>
      <tr>
        <td><?php echo $row['allocation_id']; ?></td>
        <td><?php echo htmlspecialchars($row['title']); ?></td>
        <td>$<?php echo number_format($row['allocated_amount']); ?></td>
        <td><?php echo $row['allocation_date']; ?></td>
        <td><span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
      </tr>
    <?php } ?>

  </table>
</div>
<?php } ?>

<div class="card table-card <?php echo ($role === 'donor') ? 'section-gap' : ''; ?>">
  <div class="page-header">
    <h3><?php echo ($role === 'organization') ? 'Payments to My Projects' : (($role === 'donor') ? 'My Disbursements' : 'Disbursements'); ?></h3>
    <?php if ($can_add_disbursement) { ?>
      <a href="add_disbursement.php" class="btn btn-gold">+ Record Disbursement</a>
    <?php } ?>
  </div>

  <table>
    <tr>
      <th>Allocation ID</th>
      <th>No.</th>
      <th>Donor</th>
      <th>Project</th>
      <th>Amount</th>
      <th>Date</th>
      <th>Status</th>
    </tr>

    <?php if (mysqli_num_rows($disb_result) == 0) { ?>
      <tr><td colspan="7">No disbursements recorded yet.</td></tr>
    <?php } ?>

    <?php while ($row = mysqli_fetch_assoc($disb_result)) { ?>
      <?php $cls = ($row['status'] == 'Paid') ? 'badge-approved' : 'badge-pending'; ?>
      <tr>
        <td><?php echo $row['allocation_id']; ?></td>
        <td><?php echo $row['disbursement_no']; ?></td>
        <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
        <td><?php echo htmlspecialchars($row['title']); ?></td>
        <td>$<?php echo number_format($row['amount']); ?></td>
        <td><?php echo $row['disbursement_date']; ?></td>
        <td><span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
      </tr>
    <?php } ?>

  </table>
</div>

<div class="card table-card section-gap">
  <div class="page-header">
    <h3><?php echo ($role === 'admin') ? 'Project Outcomes' : (($role === 'donor') ? 'Outcomes of Projects I Funded' : 'Outcomes of My Projects'); ?></h3>
    <?php if ($can_add_outcome) { ?>
      <a href="add_outcome.php" class="btn btn-gold">+ Record Outcome</a>
    <?php } ?>
  </div>

  <table>
    <tr>
      <th>Project</th>
      <th>No.</th>
      <th>Indicator</th>
      <th>Outcome Value</th>
      <th>Recorded Date</th>
    </tr>

    <?php if (mysqli_num_rows($out_result) == 0) { ?>
      <tr><td colspan="5">No outcomes recorded yet.</td></tr>
    <?php } ?>

    <?php while ($row = mysqli_fetch_assoc($out_result)) { ?>
      <tr>
        <td><?php echo htmlspecialchars($row['title']); ?></td>
        <td><?php echo $row['outcome_no']; ?></td>
        <td><?php echo htmlspecialchars($row['indicator']); ?></td>
        <td><?php echo number_format($row['outcome_value']); ?></td>
        <td><?php echo $row['recorded_date']; ?></td>
      </tr>
    <?php } ?>

  </table>
</div>

<?php include "includes/footer.php"; ?>