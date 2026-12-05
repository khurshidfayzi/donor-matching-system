<?php
$page_title  = "Dashboard";
$active_page = "dashboard";

require_once "includes/auth.php";
require_login();

include "includes/db.php";

$role     = current_role();
$donor_id = (int)current_donor_id();
$org_id   = (int)current_org_id();

// A small function that runs a query which returns ONE number (COUNT or SUM).
// $types and $params are for the "?" values (prepared statement).
function get_number($conn, $sql, $types = "", $params = []) {
  $stmt = mysqli_prepare($conn, $sql);
  if ($types !== "") {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
  }
  mysqli_stmt_execute($stmt);
  $row = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);
  return $row[0] ?? 0;
}

// Each box: [label, number, is it money?]
$stats = [];

if ($role === 'admin') {

  $intro = "Overview of the whole system.";

  $stats[] = ['Total Donors',          get_number($conn, "SELECT COUNT(*) FROM donors"), false];
  $stats[] = ['Total Projects',        get_number($conn, "SELECT COUNT(*) FROM projects"), false];
  $stats[] = ['Funding Opportunities', get_number($conn, "SELECT COUNT(*) FROM funding_opportunities"), false];
  $stats[] = ['Applications',          get_number($conn, "SELECT COUNT(*) FROM applications"), false];

  $recent_title  = "Recent Applications";
  $recent_where  = "";            // admin sees all
  $recent_types  = "";
  $recent_params = [];

} elseif ($role === 'donor') {

  $intro = "Your funding opportunities, the applications you received and your allocations.";

  $stats[] = ['My Funding Opportunities',
              get_number($conn, "SELECT COUNT(*) FROM funding_opportunities WHERE donor_id = ?",
                         "i", [$donor_id]), false];

  $stats[] = ['Applications Received',
              get_number($conn, "SELECT COUNT(*)
                                 FROM applications a
                                 JOIN funding_opportunities f ON f.opportunity_id = a.opportunity_id
                                 WHERE f.donor_id = ?",
                         "i", [$donor_id]), false];

  $stats[] = ['Total Allocated',
              get_number($conn, "SELECT COALESCE(SUM(allocated_amount), 0) FROM allocations WHERE donor_id = ?",
                         "i", [$donor_id]), true];

  $stats[] = ['Total Paid Out',
              get_number($conn, "SELECT COALESCE(SUM(di.amount), 0)
                                 FROM disbursements di
                                 JOIN allocations a ON a.allocation_id = di.allocation_id
                                 WHERE a.donor_id = ? AND di.status = 'Paid'",
                         "i", [$donor_id]), true];

  $recent_title  = "Recent Applications to My Opportunities";
  $recent_where  = "WHERE f.donor_id = ?";
  $recent_types  = "i";
  $recent_params = [$donor_id];

} else { // organization

  $intro = "Your projects, your applications and the funding you received.";

  $stats[] = ['My Projects',
              get_number($conn, "SELECT COUNT(*) FROM projects WHERE org_id = ?",
                         "i", [$org_id]), false];

  $stats[] = ['My Applications',
              get_number($conn, "SELECT COUNT(*)
                                 FROM applications a
                                 JOIN projects p ON p.project_id = a.project_id
                                 WHERE p.org_id = ?",
                         "i", [$org_id]), false];

  $stats[] = ['Funding Received',
              get_number($conn, "SELECT COALESCE(SUM(a.allocated_amount), 0)
                                 FROM allocations a
                                 JOIN projects p ON p.project_id = a.project_id
                                 WHERE p.org_id = ?",
                         "i", [$org_id]), true];

  $stats[] = ['Open Opportunities',
              get_number($conn, "SELECT COUNT(*) FROM funding_opportunities
                                 WHERE status = 'Open' AND deadline >= CURDATE()"), false];

  $recent_title  = "My Recent Applications";
  $recent_where  = "WHERE p.org_id = ?";
  $recent_types  = "i";
  $recent_params = [$org_id];
}

// The 5 newest applications (only the ones this user may see)
$stmt = mysqli_prepare($conn,
  "SELECT a.application_id, p.title AS project_title, f.title AS opp_title,
          a.requested_amount, a.status
   FROM applications a
   JOIN projects p              ON p.project_id = a.project_id
   JOIN funding_opportunities f ON f.opportunity_id = a.opportunity_id
   $recent_where
   ORDER BY a.submitted_date DESC, a.application_id DESC
   LIMIT 5");
if ($recent_types !== "") {
  mysqli_stmt_bind_param($stmt, $recent_types, ...$recent_params);
}
mysqli_stmt_execute($stmt);
$recent_result = mysqli_stmt_get_result($stmt);

include "includes/header.php";
?>

<div class="page-header">
  <p><?php echo htmlspecialchars($intro); ?></p>
</div>

<div class="stats">
  <?php foreach ($stats as $s) { ?>
    <div class="stat-box">
      <p><?php echo htmlspecialchars($s[0]); ?></p>
      <h3><?php echo $s[2] ? '$' . number_format($s[1]) : number_format($s[1]); ?></h3>
    </div>
  <?php } ?>
</div>

<div class="card table-card">
  <h3><?php echo htmlspecialchars($recent_title); ?></h3>

  <table>
    <tr>
      <th>ID</th>
      <th>Project</th>
      <th>Funding Opportunity</th>
      <th>Requested Amount</th>
      <th>Status</th>
    </tr>

    <?php if (mysqli_num_rows($recent_result) == 0) { ?>
      <tr><td colspan="5">No applications yet.</td></tr>
    <?php } ?>

    <?php while ($row = mysqli_fetch_assoc($recent_result)) { ?>
      <?php
        if ($row['status'] == 'Approved')     { $cls = 'badge-approved'; }
        elseif ($row['status'] == 'Rejected') { $cls = 'badge-rejected'; }
        else                                  { $cls = 'badge-pending'; }
      ?>
      <tr>
        <td><?php echo $row['application_id']; ?></td>
        <td><?php echo htmlspecialchars($row['project_title']); ?></td>
        <td><?php echo htmlspecialchars($row['opp_title']); ?></td>
        <td>$<?php echo number_format($row['requested_amount']); ?></td>
        <td><span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
      </tr>
    <?php } ?>

  </table>
</div>

<?php include "includes/footer.php"; ?>