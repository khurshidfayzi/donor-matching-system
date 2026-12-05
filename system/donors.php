<?php
$page_title  = "Donors";
$active_page = "donors";
require_once "includes/auth.php";
require_role(['admin']);

include "includes/db.php";

$sql    = "SELECT donor_id, donor_name, donor_type, focus_country, target_group, annual_budget
           FROM donors
           ORDER BY donor_id";
$result = mysqli_query($conn, $sql);

include "includes/header.php";
?>

<?php if (isset($_GET['msg']) && $_GET['msg'] == 'added') { ?>
  <div class="alert alert-success">Donor added successfully.</div>
<?php } ?>

<div class="page-header">
  <p>All donors registered in the system.</p>
  <a href="add_donor.php" class="btn btn-gold">+ Add Donor</a>
</div>

<div class="card table-card">
  <table>
    <tr>
      <th>ID</th>
      <th>Donor Name</th>
      <th>Type</th>
      <th>Focus Country</th>
      <th>Target Group</th>
      <th>Annual Budget</th>
      <th>Action</th>
    </tr>

    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
      <tr>
        <td><?php echo $row['donor_id']; ?></td>
        <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
        <td><?php echo htmlspecialchars($row['donor_type']); ?></td>
        <td><?php echo htmlspecialchars($row['focus_country']); ?></td>
        <td><?php echo htmlspecialchars($row['target_group']); ?></td>
        <td>$<?php echo number_format($row['annual_budget']); ?></td>
        <td><a href="donor_details.php?id=<?php echo $row['donor_id']; ?>" class="btn btn-small">View</a></td>
      </tr>
    <?php } ?>

  </table>
</div>

<?php include "includes/footer.php"; ?>