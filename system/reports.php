<?php
$page_title  = "Reports & Analytics";
$active_page = "reports";

require_once "includes/auth.php";
require_role(['admin']);

include "includes/db.php";
include "includes/charts.php";

// 1. The four summary numbers
$row = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COALESCE(SUM(allocated_amount), 0) AS total FROM allocations"));
$total_allocated = $row['total'];

$row = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COALESCE(SUM(amount), 0) AS total FROM disbursements WHERE status = 'Paid'"));
$total_disbursed = $row['total'];

$row = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COUNT(*) AS total FROM projects WHERE status = 'Funded'"));
$projects_funded = $row['total'];

$row = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COALESCE(AVG(match_score), 0) AS average FROM allocations"));
$average_match = round($row['average']);

// ------------------------------------------------------------
// CHART 1: Funds per year (money, number of projects, co-funded)
// ------------------------------------------------------------
$year_rows = [];
$res = mysqli_query($conn,
  "SELECT YEAR(allocation_date)          AS yr,
          SUM(allocated_amount)          AS total,
          COUNT(DISTINCT project_id)     AS projects,
          COUNT(*)                       AS allocations
   FROM allocations
   GROUP BY YEAR(allocation_date)
   ORDER BY yr");
while ($r = mysqli_fetch_assoc($res)) { $year_rows[$r['yr']] = $r; }

// Co-funded = a project that got money from 2 or more DIFFERENT donors in that year
$cofunded = [];
$res = mysqli_query($conn,
  "SELECT yr, COUNT(*) AS cofunded
   FROM (SELECT YEAR(allocation_date) AS yr, project_id
         FROM allocations
         GROUP BY YEAR(allocation_date), project_id
         HAVING COUNT(DISTINCT donor_id) >= 2) AS t
   GROUP BY yr");
while ($r = mysqli_fetch_assoc($res)) { $cofunded[$r['yr']] = $r['cofunded']; }

// Lists for the charts: one value per year
$c1_years    = [];
$c1_money    = [];
$c1_projects = [];
$c1_extra    = [];
foreach ($year_rows as $yr => $r) {
  $c1_years[]    = (string)$yr;
  $c1_money[]    = (float)$r['total'];
  $c1_projects[] = (int)$r['projects'];
  $c1_extra[]    = $r['projects'] . ' projects';
}

// ------------------------------------------------------------
// CHART 2: Disbursements per year (money paid out, number of projects)
// ------------------------------------------------------------
$disb_rows = [];
$res = mysqli_query($conn,
  "SELECT YEAR(d.disbursement_date)                                   AS yr,
          SUM(CASE WHEN d.status = 'Paid' THEN d.amount ELSE 0 END)   AS paid,
          SUM(CASE WHEN d.status <> 'Paid' THEN d.amount ELSE 0 END)  AS scheduled,
          COUNT(*)                                                    AS payments,
          COUNT(DISTINCT a.project_id)                                AS projects
   FROM disbursements d
   JOIN allocations a ON a.allocation_id = d.allocation_id
   GROUP BY YEAR(d.disbursement_date)
   ORDER BY yr");
while ($r = mysqli_fetch_assoc($res)) { $disb_rows[$r['yr']] = $r; }

// Lists for the chart: one value per year
$c2_years     = [];
$c2_paid      = [];
$c2_scheduled = [];
$c2_projects  = [];
foreach ($disb_rows as $yr => $r) {
  $c2_years[]     = (string)$yr;
  $c2_paid[]      = (float)$r['paid'];
  $c2_scheduled[] = (float)$r['scheduled'];
  $c2_projects[]  = (int)$r['projects'];
}

// ------------------------------------------------------------
// CHART 3: Funds by SDG (money and number of projects per SDG)
// Each project is counted under its PRIMARY SDG only,
// so every dollar is counted once and the pie adds up to 100%.
// ------------------------------------------------------------
$sdg_rows = [];
$res = mysqli_query($conn,
  "SELECT g.goal_number, g.goal_name,
          SUM(a.allocated_amount)       AS total,
          COUNT(DISTINCT a.project_id)  AS projects,
          COUNT(*)                      AS allocations
   FROM allocations a
   JOIN project_sdg ps ON ps.project_id = a.project_id AND ps.is_primary = 1
   JOIN sdg_goals g    ON g.sdg_id = ps.sdg_id
   GROUP BY g.goal_number, g.goal_name
   ORDER BY g.goal_number");
while ($r = mysqli_fetch_assoc($res)) { $sdg_rows[] = $r; }

// Lists for the charts: one value per SDG
$c3_labels   = [];
$c3_money    = [];
$c3_projects = [];
$c3_extra    = [];
foreach ($sdg_rows as $r) {
  $c3_labels[]   = 'SDG ' . $r['goal_number'];
  $c3_money[]    = (float)$r['total'];
  $c3_projects[] = (int)$r['projects'];
  $c3_extra[]    = $r['goal_name'];
}

// 3. Donor contributions (donors with no allocation show 0)
$donor_result = mysqli_query($conn,
  "SELECT d.donor_name, COALESCE(SUM(a.allocated_amount), 0) AS total
   FROM donors d
   LEFT JOIN allocations a ON a.donor_id = d.donor_id
   GROUP BY d.donor_id, d.donor_name
   ORDER BY total DESC");

// ------------------------------------------------------------
// CHART 4: Funding progress of every project
// Fully funded  = allocated money >= budget
// Partly funded = some money, but less than the budget
// Not funded yet = no allocation at all
// ------------------------------------------------------------
$progress = ['Fully funded' => 0, 'Partly funded' => 0, 'Not funded yet' => 0];
$open_projects = [];   // projects that still need money (for the table)

$res = mysqli_query($conn,
  "SELECT p.project_id, p.title, p.status, p.budget_required,
          COALESCE(SUM(a.allocated_amount), 0) AS funded
   FROM projects p
   LEFT JOIN allocations a ON a.project_id = p.project_id
   GROUP BY p.project_id, p.title, p.status, p.budget_required
   ORDER BY p.project_id");
while ($r = mysqli_fetch_assoc($res)) {
  if ($r['funded'] >= $r['budget_required']) {
    $progress['Fully funded']++;
  } elseif ($r['funded'] > 0) {
    $progress['Partly funded']++;
    $open_projects[] = $r;
  } else {
    $progress['Not funded yet']++;
    $open_projects[] = $r;
  }
}

$c4_labels = array_keys($progress);
$c4_values = array_values($progress);

include "includes/header.php";
?>

<div class="stats">
  <div class="stat-box">
    <p>Total Allocated</p>
    <h3>$<?php echo number_format($total_allocated); ?></h3>
  </div>
  <div class="stat-box">
    <p>Total Disbursed (Paid)</p>
    <h3>$<?php echo number_format($total_disbursed); ?></h3>
  </div>
  <div class="stat-box">
    <p>Projects Funded</p>
    <h3><?php echo $projects_funded; ?></h3>
  </div>
  <div class="stat-box">
    <p>Average Match Score</p>
    <h3><?php echo $average_match; ?>%</h3>
  </div>
</div>

<!-- ===================== CHART 1 ===================== -->
<div class="card chart-card section-gap">
  <h3>1. Funds per Year</h3>
  <p class="chart-note">Bars: total money allocated in each year. Line: number of projects funded in that year.
     The pie shows each year's share of all funding.</p>

  <div class="chart-row">
    <div>
      <?php
        echo chart_bars_line(
          $c1_years,
          [['name' => 'Total funds ($)', 'values' => $c1_money, 'color' => '#1e3a66']],
          ['name' => 'Number of projects funded', 'values' => $c1_projects, 'color' => '#e0b43c'],
          ['left_title' => 'Amount ($)', 'right_title' => 'Projects']
        );
      ?>
    </div>
    <div>
      <?php echo chart_pie($c1_years, $c1_money, $c1_extra); ?>
    </div>
  </div>

  <div class="table-card section-gap">
    <table>
      <tr>
        <th>Year</th>
        <th>Total Funds</th>
        <th>Projects Funded</th>
        <th>Co-funded Projects</th>
        <th>Allocations</th>
        <th>Share of All Funding</th>
      </tr>

      <?php if (count($year_rows) == 0) { ?>
        <tr><td colspan="6">No allocations yet.</td></tr>
      <?php } ?>

      <?php foreach ($year_rows as $yr => $r) { ?>
        <tr>
          <td><strong><?php echo $yr; ?></strong></td>
          <td>$<?php echo number_format($r['total']); ?></td>
          <td><?php echo $r['projects']; ?></td>
          <td><?php echo $cofunded[$yr] ?? 0; ?></td>
          <td><?php echo $r['allocations']; ?></td>
          <td><?php echo ($total_allocated > 0) ? round($r['total'] / $total_allocated * 100, 1) : 0; ?>%</td>
        </tr>
      <?php } ?>
    </table>
  </div>
  <p class="chart-note">Co-funded project = a project that received money from 2 or more different donors in the same year.</p>
</div>

<!-- ===================== CHART 2 ===================== -->
<div class="card chart-card section-gap">
  <h3>2. Disbursements per Year</h3>
  <p class="chart-note">Bars: money paid out to projects in each year (navy  = paid, gold = scheduled).
     Line: number of projects that received payments in that year.</p>

  <div class="chart-row chart-row-wide">
    <div>
      <?php
        echo chart_bars_line(
          $c2_years,
          [
            ['name' => 'Paid ($)',      'values' => $c2_paid,      'color' => '#1e3a66'],
            ['name' => 'Scheduled ($)', 'values' => $c2_scheduled, 'color' => '#e0b43c']
          ],
          ['name' => 'Number of projects paid', 'values' => $c2_projects, 'color' => '#4fb39a'],
          ['stacked' => true, 'left_title' => 'Amount ($)', 'right_title' => 'Projects']
        );
      ?>
    </div>
  </div>

  <div class="table-card section-gap">
    <table>
      <tr>
        <th>Year</th>
        <th>Paid</th>
        <th>Scheduled</th>
        <th>Total</th>
        <th>Number of Payments</th>
        <th>Projects Paid</th>
      </tr>

      <?php if (count($disb_rows) == 0) { ?>
        <tr><td colspan="6">No disbursements yet.</td></tr>
      <?php } ?>

      <?php foreach ($disb_rows as $yr => $r) { ?>
        <tr>
          <td><strong><?php echo $yr; ?></strong></td>
          <td>$<?php echo number_format($r['paid']); ?></td>
          <td>$<?php echo number_format($r['scheduled']); ?></td>
          <td>$<?php echo number_format($r['paid'] + $r['scheduled']); ?></td>
          <td><?php echo $r['payments']; ?></td>
          <td><?php echo $r['projects']; ?></td>
        </tr>
      <?php } ?>
    </table>
  </div>
  <p class="chart-note">A payment is counted in the year of its payment date. A grant from 2024 can be paid partly in 2025.</p>
</div>

<!-- ===================== CHART 3 ===================== -->
<div class="card chart-card section-gap">
  <h3>3. Funds by SDG</h3>
  <p class="chart-note">For each SDG: total money allocated (navy bar, left axis) and number of projects funded
     (gold bar, right axis). The pie shows each SDG's share of all funding.</p>

  <div class="chart-row">
    <div>
      <?php
        echo chart_bars_line(
          $c3_labels,
          [
            ['name' => 'Total funds ($)',    'values' => $c3_money,    'color' => '#1e3a66'],
            ['name' => 'Number of projects', 'values' => $c3_projects, 'color' => '#e0b43c']
          ],
          null,
          ['right_bars' => true, 'left_title' => 'Amount ($)', 'right_title' => 'Projects']
        );
      ?>
    </div>
    <div>
      <?php echo chart_pie($c3_labels, $c3_money, $c3_extra); ?>
    </div>
  </div>

  <div class="table-card section-gap">
    <table>
      <tr>
        <th>SDG</th>
        <th>Goal</th>
        <th>Total Funds</th>
        <th>Projects Funded</th>
        <th>Allocations</th>
        <th>Share of All Funding</th>
      </tr>

      <?php if (count($sdg_rows) == 0) { ?>
        <tr><td colspan="6">No allocations yet.</td></tr>
      <?php } ?>

      <?php foreach ($sdg_rows as $r) { ?>
        <tr>
          <td><strong>SDG <?php echo $r['goal_number']; ?></strong></td>
          <td><?php echo htmlspecialchars($r['goal_name']); ?></td>
          <td>$<?php echo number_format($r['total']); ?></td>
          <td><?php echo $r['projects']; ?></td>
          <td><?php echo $r['allocations']; ?></td>
          <td><?php echo ($total_allocated > 0) ? round($r['total'] / $total_allocated * 100, 1) : 0; ?>%</td>
        </tr>
      <?php } ?>
    </table>
  </div>
  <p class="chart-note">Each project is counted under its primary SDG only, so every dollar is counted once.</p>
</div>

<div class="card table-card section-gap">
<!-- ===================== CHART 4 ===================== -->
<div class="card chart-card section-gap">
  <h3>4. Funding Progress of Projects</h3>
  <p class="chart-note">How many projects are fully funded, partly funded, or still waiting for their first donor
     (calculated from the money allocated, compared with each project's budget).</p>

  <div class="chart-row chart-row-pie">
    <div>
      <?php echo chart_pie($c4_labels, $c4_values, [], false); ?>
    </div>
    <div class="table-card">
      <h4 class="chart-subtitle">Projects that still need funding</h4>
      <table>
        <tr>
          <th>Project</th>
          <th>Budget</th>
          <th>Funded</th>
          <th>Progress</th>
        </tr>

        <?php if (count($open_projects) == 0) { ?>
          <tr><td colspan="4">All projects are fully funded.</td></tr>
        <?php } ?>

        <?php foreach ($open_projects as $p) { ?>
          <?php $pct = ($p['budget_required'] > 0) ? min(100, round($p['funded'] / $p['budget_required'] * 100)) : 0; ?>
          <tr>
            <td><?php echo htmlspecialchars($p['title']); ?></td>
            <td>$<?php echo number_format($p['budget_required']); ?></td>
            <td>$<?php echo number_format($p['funded']); ?></td>
            <td>
              <div class="mini-bar">
                <div class="bar-track"><div class="bar-fill" style="width: <?php echo $pct; ?>%;"></div></div>
                <span><?php echo $pct; ?>%</span>
              </div>
            </td>
          </tr>
        <?php } ?>
      </table>
    </div>
  </div>
</div>

<!-- ===================== DONOR CONTRIBUTIONS ===================== -->
<div class="card chart-card table-card section-gap">
  <h3>Donor Contributions</h3>
  <table>
    <tr>
      <th>Donor</th>
      <th>Total Contributed</th>
      <th>Share of All Funding</th>
    </tr>

    <?php while ($d = mysqli_fetch_assoc($donor_result)) { ?>
      <?php $share = ($total_allocated > 0) ? round(($d['total'] / $total_allocated) * 100, 1) : 0; ?>
      <tr>
        <td><?php echo htmlspecialchars($d['donor_name']); ?></td>
        <td>$<?php echo number_format($d['total']); ?></td>
        <td>
          <div class="mini-bar">
            <div class="bar-track"><div class="bar-fill" style="width: <?php echo $share; ?>%;"></div></div>
            <span><?php echo $share; ?>%</span>
          </div>
        </td>
      </tr>
    <?php } ?>

  </table>
</div>

<?php include "includes/footer.php"; ?>