<?php
$page_title  = "Projects";
$active_page = "projects";

require_once "includes/auth.php";
require_login();

include "includes/db.php";

$role   = current_role();
$org_id = (int)current_org_id();

// Which projects may this user see?
if ($role === 'organization') {
  $page_title = "My Projects";
  $intro      = "The projects of your organization.";
  $where      = "WHERE p.org_id = ?";            // only own projects
} elseif ($role === 'donor') {
  $page_title = "Projects Seeking Funding";
  $intro      = "Projects that are still looking for a donor (view only).";
  $where      = "WHERE p.status = 'Seeking Funding'";
} else {
  $intro      = "All projects in the system.";
  $where      = "";                              // admin sees all
}

$stmt = mysqli_prepare($conn,
  "SELECT p.project_id, p.title, o.org_name, p.country, p.target_group,
          p.budget_required, p.status, g.goal_number
   FROM projects p
   JOIN organizations o ON o.org_id = p.org_id
   LEFT JOIN project_sdg ps ON ps.project_id = p.project_id AND ps.is_primary = 1
   LEFT JOIN sdg_goals g ON g.sdg_id = ps.sdg_id
   $where
   ORDER BY p.project_id");
if ($role === 'organization') {
  mysqli_stmt_bind_param($stmt, "i", $org_id);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Only admin and organizations may add projects
$can_add = ($role === 'admin' || $role === 'organization');

include "includes/header.php";
?>

<?php if (isset($_GET['msg']) && $_GET['msg'] == 'added') { ?>
  <div class="alert alert-success">Project added successfully.</div>
<?php } ?>

<div class="page-header">
  <p><?php echo htmlspecialchars($intro); ?></p>
  <?php if ($can_add) { ?>
    <a href="add_project.php" class="btn btn-gold">+ Add Project</a>
  <?php } ?>
</div>

<div class="card table-card">
  <table>
    <tr>
      <th>ID</th>
      <th>Project Title</th>
      <th>Organization</th>
      <th>Primary SDG</th>
      <th>Country</th>
      <th>Target Group</th>
      <th>Budget Required</th>
      <th>Status</th>
      <th>Action</th>
    </tr>

    <?php if (mysqli_num_rows($result) == 0) { ?>
      <tr><td colspan="9">No projects to show.</td></tr>
    <?php } ?>

    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
      <?php $cls = ($row['status'] == 'Funded') ? 'badge-approved' : 'badge-pending'; ?>
      <tr>
        <td><?php echo $row['project_id']; ?></td>
        <td><?php echo htmlspecialchars($row['title']); ?></td>
        <td><?php echo htmlspecialchars($row['org_name']); ?></td>
        <td><?php echo $row['goal_number'] ? 'SDG ' . $row['goal_number'] : '-'; ?></td>
        <td><?php echo htmlspecialchars($row['country']); ?></td>
        <td><?php echo htmlspecialchars($row['target_group']); ?></td>
        <td>$<?php echo number_format($row['budget_required']); ?></td>
        <td><span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
        <td><a href="project_details.php?id=<?php echo $row['project_id']; ?>" class="btn btn-small">View</a></td>
      </tr>
    <?php } ?>

  </table>
</div>

<?php include "includes/footer.php"; ?>