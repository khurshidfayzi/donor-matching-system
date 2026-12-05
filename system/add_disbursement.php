<?php
$page_title  = "Record Disbursement";
$active_page = "disbursements";

require_once "includes/auth.php";
require_role(['admin']);

include "includes/db.php";

$errors = [];

$old = [
  'allocation_id'     => isset($_GET['allocation_id']) ? (string)(int)$_GET['allocation_id'] : '',
  'amount'            => '',
  'disbursement_date' => date('Y-m-d'),
  'status'            => 'Scheduled'
];

function selected($a, $b) {
  return (string)$a === (string)$b ? 'selected' : '';
}

// All allocations, with how much is already planned or paid, and how much is left
$allocations = [];
$res = mysqli_query($conn,
  "SELECT a.allocation_id, d.donor_name, p.title, a.allocated_amount,
          COALESCE((SELECT SUM(di.amount) FROM disbursements di
                    WHERE di.allocation_id = a.allocation_id), 0) AS already
   FROM allocations a
   JOIN donors d   ON d.donor_id = a.donor_id
   JOIN projects p ON p.project_id = a.project_id
   ORDER BY a.allocation_id");
while ($r = mysqli_fetch_assoc($res)) {
  $r['remaining'] = $r['allocated_amount'] - $r['already'];
  $allocations[$r['allocation_id']] = $r;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // 1. Read the form values
  foreach ($old as $key => $value) {
    if (isset($_POST[$key])) { $old[$key] = trim($_POST[$key]); }
  }

  // 2. Check the values (validation)
  if (!ctype_digit($old['allocation_id']) || !isset($allocations[(int)$old['allocation_id']])) {
    $errors[] = "Please choose an allocation.";
  }

  if (!is_numeric($old['amount']) || $old['amount'] <= 0) {
    $errors[] = "Please enter an amount bigger than 0.";
  } elseif (empty($errors)) {
    $remaining = $allocations[(int)$old['allocation_id']]['remaining'];
    if ((float)$old['amount'] > $remaining) {
      $errors[] = "The amount cannot be bigger than what is left of this allocation ($"
                  . number_format($remaining) . ").";
    }
  }

  $date = DateTime::createFromFormat('Y-m-d', $old['disbursement_date']);
  if (!$date || $date->format('Y-m-d') !== $old['disbursement_date']) {
    $errors[] = "Please choose a valid payment date.";
  }

  if (!in_array($old['status'], ['Scheduled', 'Paid'])) {
    $errors[] = "Please choose a valid status.";
  }

  // 3. Save (all or nothing)
  if (empty($errors)) {
    $allocation_id = (int)$old['allocation_id'];
    $amount        = (float)$old['amount'];

    mysqli_begin_transaction($conn);
    try {
      // 3a. The next payment number for this allocation (1, 2, 3 ...)
      //     FOR UPDATE locks the rows so two people cannot get the same number
      $stmt = mysqli_prepare($conn,
        "SELECT COALESCE(MAX(disbursement_no), 0) + 1 AS next_no
         FROM disbursements WHERE allocation_id = ? FOR UPDATE");
      mysqli_stmt_bind_param($stmt, "i", $allocation_id);
      mysqli_stmt_execute($stmt);
      $next_no = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['next_no'];
      mysqli_stmt_close($stmt);

      // 3b. The payment
      $stmt = mysqli_prepare($conn,
        "INSERT INTO disbursements (allocation_id, disbursement_no, amount, disbursement_date, status)
         VALUES (?, ?, ?, ?, ?)");
      mysqli_stmt_bind_param($stmt, "iidss", $allocation_id, $next_no, $amount,
                             $old['disbursement_date'], $old['status']);
      mysqli_stmt_execute($stmt);

      mysqli_commit($conn);
      header("Location: disbursements.php?msg=disbursement_added");
      exit;

    } catch (Exception $e) {
      mysqli_rollback($conn);
      $errors[] = "The disbursement could not be saved. Please try again.";
    }
  }
}

include "includes/header.php";
?>

<div class="page-header">
  <p>Record a payment made from an allocation to a project.</p>
  <a href="disbursements.php" class="btn">&larr; Back to Disbursements</a>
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

<?php if (count($allocations) == 0) { ?>

  <div class="card">
    <p>There are no allocations yet. Allocate funds on the Matching page first.</p>
  </div>

<?php } else { ?>

<div class="card">
  <form action="add_disbursement.php" method="post">

    <div class="form-grid">

      <div>
        <label for="allocation_id">Allocation</label>
        <select id="allocation_id" name="allocation_id">
          <option value="">-- Choose --</option>
          <?php foreach ($allocations as $a) { ?>
            <option value="<?php echo $a['allocation_id']; ?>" <?php echo selected($old['allocation_id'], $a['allocation_id']); ?>>
              #<?php echo $a['allocation_id']; ?> - <?php echo htmlspecialchars($a['donor_name']); ?>
              to <?php echo htmlspecialchars($a['title']); ?>
              (left: $<?php echo number_format($a['remaining']); ?>)
            </option>
          <?php } ?>
        </select>
      </div>

      <div>
        <label for="amount">Amount ($)</label>
        <input type="number" id="amount" name="amount" min="1" placeholder="e.g. 2500"
               value="<?php echo htmlspecialchars($old['amount']); ?>" required>
      </div>

      <div>
        <label for="disbursement_date">Payment Date</label>
        <input type="date" id="disbursement_date" name="disbursement_date"
               value="<?php echo htmlspecialchars($old['disbursement_date']); ?>" required>
      </div>

      <div>
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="Scheduled" <?php echo selected($old['status'], 'Scheduled'); ?>>Scheduled</option>
          <option value="Paid" <?php echo selected($old['status'], 'Paid'); ?>>Paid</option>
        </select>
      </div>

    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-gold">Save Disbursement</button>
      <a href="disbursements.php" class="btn">Cancel</a>
    </div>

  </form>
</div>

<?php } ?>

<?php include "includes/footer.php"; ?>