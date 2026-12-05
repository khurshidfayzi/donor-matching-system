<?php
// index.php - the landing page (the first page a visitor sees)
require_once "includes/auth.php";

// ----- Live numbers from the database -----
// If the database is not ready, the page still opens and shows "-".
$numbers = null;
$db_soft_fail = true;   // landing page: if the database fails, still show the page
try {
  include "includes/db.php";

  $row = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT
       (SELECT COUNT(*) FROM donors)                                  AS donors,
       (SELECT COUNT(*) FROM projects)                                AS projects,
       (SELECT COUNT(*) FROM funding_opportunities)                   AS opportunities,
       (SELECT COALESCE(SUM(allocated_amount), 0) FROM allocations)   AS allocated"));

  $numbers = [
    ['Donors',                number_format($row['donors'])],
    ['Projects',              number_format($row['projects'])],
    ['Funding Opportunities', number_format($row['opportunities'])],
    ['Total Allocated',       '$' . number_format($row['allocated'])]
  ];
} catch (Throwable $e) {
  $numbers = null;
}

$logged_in = is_logged_in();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Donor-Project Matching and Funding Allocation System</title>
  <link rel="stylesheet" href="css/style.css?v=19">
</head>
<body class="lp">

  <!-- ===== 1. TOP BAR ===== -->
  <header class="lp-topbar">
    <div class="lp-container lp-topbar-inner">
      <a href="index.php" class="lp-brand">Donor Matching</a>
      <nav class="lp-nav">
        <?php if ($logged_in) { ?>
          <span class="lp-hello">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
          <a href="dashboard.php" class="btn btn-gold">Go to Dashboard</a>
          <a href="logout.php" class="btn lp-btn-outline">Log Out</a>
        <?php } else { ?>
          <a href="login.php" class="btn lp-btn-outline">Log In</a>
          <a href="register.php" class="btn btn-gold">Register</a>
        <?php } ?>
      </nav>
    </div>
  </header>

  <!-- ===== 2. HERO (moving background + text in the middle) ===== -->
  <section class="lp-hero">

    <!-- Moving background (only HTML + CSS + SVG, works offline) -->
    <div class="hx-scene" aria-hidden="true">

      <!-- Soft grid floor -->
      <div class="hx-grid"></div>

      <!-- Glowing money paths: donors -> projects -->
      <svg class="hx-net" viewBox="0 0 1200 600" preserveAspectRatio="xMidYMid slice">
        <path id="hxp1" d="M150 120 C 400 20, 800 20, 1050 140" />
        <path id="hxp2" d="M120 470 C 400 600, 800 600, 1080 460" />
        <path id="hxp3" d="M180 300 C 330 230, 420 160, 600 60" />
        <path id="hxp4" d="M1020 300 C 880 380, 760 470, 600 560" />
        <circle r="4" class="hx-dot"><animateMotion dur="6s" repeatCount="indefinite"><mpath href="#hxp1" /></animateMotion></circle>
        <circle r="4" class="hx-dot"><animateMotion dur="7s" begin="2s" repeatCount="indefinite"><mpath href="#hxp2" /></animateMotion></circle>
        <circle r="3" class="hx-dot"><animateMotion dur="5s" begin="1s" repeatCount="indefinite"><mpath href="#hxp3" /></animateMotion></circle>
        <circle r="3" class="hx-dot"><animateMotion dur="5.5s" begin="3s" repeatCount="indefinite"><mpath href="#hxp4" /></animateMotion></circle>
      </svg>

      <!-- Left glass panel: funds per year -->
      <div class="hx-panel hx-panel-left">
        <p class="hx-panel-title">Funds per Year</p>
        <div class="hx-bars">
          <i style="--h:35%; --d:0s"></i>
          <i style="--h:48%; --d:.3s"></i>
          <i style="--h:42%; --d:.6s"></i>
          <i style="--h:64%; --d:.9s"></i>
          <i style="--h:58%; --d:1.2s"></i>
          <i style="--h:80%; --d:1.5s"></i>
          <i style="--h:95%; --d:1.8s"></i>
        </div>
        <div class="hx-years"><span>2020</span><span>2023</span><span>2026</span></div>
      </div>

      <!-- Right glass panel: funding progress -->
      <div class="hx-panel hx-panel-right">
        <p class="hx-panel-title">Funding Progress</p>
        <div class="hx-donut-row">
          <svg class="hx-donut" viewBox="0 0 42 42">
            <circle class="hx-donut-bg" cx="21" cy="21" r="15.9" />
            <circle class="hx-donut-fill" cx="21" cy="21" r="15.9" />
          </svg>
          <div class="hx-rows">
            <span>Tailoring Co-op</span><div class="hx-row"><b style="--w:85%"></b></div>
            <span>Girls' Coding Club</span><div class="hx-row"><b style="--w:60%"></b></div>
            <span>Women Farmers</span><div class="hx-row"><b style="--w:72%"></b></div>
          </div>
        </div>
      </div>

      <!-- Floating tiles -->
      <div class="hx-tile hx-sdg5"><b>5</b>
        <svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="5" /><path d="M12 14v8M8.5 18.5h7" /></svg>
        <small>Gender Equality</small></div>
      <div class="hx-tile hx-sdg8"><b>8</b>
        <svg viewBox="0 0 24 24"><path d="M4 20V14M10 20V10M16 20V6M3 9l6-4 5 3 7-5" /></svg>
        <small>Decent Work</small></div>
      <div class="hx-tile hx-women">
        <svg viewBox="0 0 24 24" class="hx-fill"><circle cx="12" cy="4.5" r="3" /><path d="M12 8.5c-2.4 0-3.8 1.8-4.3 4L6.2 18h3.3v4h5v-4h3.3l-1.5-5.5c-.5-2.2-1.900-4-4.3-4z" /></svg>
        <small>Women-led</small></div>
      <div class="hx-tile hx-donor">
        <span class="hx-coin">$</span>
        <small>Donors</small></div>
      <div class="hx-tile hx-project">
        <svg viewBox="0 0 24 24"><path d="M3 6h7l2 2h9v12H3z" /><path d="M8 14l3 3 5-6" /></svg>
        <small>Projects</small></div>
      <div class="hx-tile hx-report">
        <svg viewBox="0 0 24 24"><path d="M6 2h9l4 4v16H6z" /><path d="M9 11h7M9 15h7M9 19h4" /></svg>
        <small>Reports</small></div>

      <!-- Pop-up messages -->
      <div class="hx-toast hx-toast-1">&#10003; $5,000 allocated</div>
      <div class="hx-toast hx-toast-2">&#9733; New donor matched</div>

      <!-- Rising sparkles -->
      <span class="hx-spark" style="--x:8%;  --t:9s;  --d:0s"></span>
      <span class="hx-spark" style="--x:22%; --t:11s; --d:3s"></span>
      <span class="hx-spark" style="--x:35%; --t:8s;  --d:5s"></span>
      <span class="hx-spark" style="--x:48%; --t:12s; --d:1s"></span>
      <span class="hx-spark" style="--x:61%; --t:10s; --d:6s"></span>
      <span class="hx-spark" style="--x:74%; --t:9s;  --d:2s"></span>
      <span class="hx-spark" style="--x:86%; --t:11s; --d:4s"></span>
      <span class="hx-spark" style="--x:95%; --t:8s;  --d:7s"></span>

      <!-- Dark soft spot in the middle, so the text stays clear -->
      <div class="hx-veil"></div>
    </div>

    <!-- The text (on top of everything) -->
    <div class="lp-container lp-hero-content">
      <p class="lp-eyebrow">A Database-Driven Decision Support System</p>
      <h1>Donor-Project Matching and Funding Allocation System</h1>
      <p class="lp-subtitle">
        for SDG-Aligned Donor Funding toward Women's Economic Empowerment
      </p>
      <p class="lp-purpose">
        We connect donors with women-focused projects that share their goals, so every dollar
        is matched, allocated and tracked in one place.
      </p>
      <div class="lp-hero-buttons">
        <?php if ($logged_in) { ?>
          <a href="dashboard.php" class="btn btn-gold">Go to Dashboard</a>
        <?php } else { ?>
          <a href="register.php" class="btn btn-gold">Create an Account</a>
          <a href="login.php" class="btn lp-btn-outline">Log In</a>
        <?php } ?>
      </div>
    </div>
  </section>

  <!-- ===== 3. LIVE NUMBERS ===== -->
  <section class="lp-container lp-numbers">
    <?php if ($numbers) { ?>
      <?php foreach ($numbers as $n) { ?>
        <div class="stat-box">
          <p><?php echo $n[0]; ?></p>
          <h3><?php echo $n[1]; ?></h3>
        </div>
      <?php } ?>
    <?php } else { ?>
      <div class="stat-box lp-numbers-wide">
        <p>Live numbers will appear here when the database is ready.</p>
      </div>
    <?php } ?>
  </section>

  <!-- ===== 4. HOW IT WORKS ===== -->
  <section class="lp-section">
    <div class="lp-container">
      <h2 class="lp-title">How it works</h2>
      <div class="lp-grid-4">
        <div class="card lp-step">
          <span class="lp-step-no">1</span>
          <h3>Store</h3>
          <p>Donors, organizations, projects and funding calls are saved in one relational database.</p>
        </div>
        <div class="card lp-step">
          <span class="lp-step-no">2</span>
          <h3>Match</h3>
          <p>Each donor and project gets a score out of 100 for SDG goals, location, target group and amount.</p>
        </div>
        <div class="card lp-step">
          <span class="lp-step-no">3</span>
          <h3>Allocate</h3>
          <p>The admin turns the best matches into allocations, linked to the project's application.</p>
        </div>
        <div class="card lp-step">
          <span class="lp-step-no">4</span>
          <h3>Track</h3>
          <p>Payments, milestones and results are recorded, so everyone can see the impact.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== 5. WHO IT IS FOR ===== -->
  <section class="lp-section lp-section-alt">
    <div class="lp-container">
      <h2 class="lp-title">Who it is for</h2>
      <div class="lp-grid-3">
        <div class="card lp-audience">
          <h3>Donors</h3>
          <p>Publish funding opportunities, review applications and see projects that match your priorities.</p>
        </div>
        <div class="card lp-audience">
          <h3>Organizations</h3>
          <p>Add your projects, apply to open opportunities and report the outcomes you achieve.</p>
        </div>
        <div class="card lp-audience">
          <h3>Administrators</h3>
          <p>See the whole system, allocate funds, record payments and read the reports.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== 6. SDG FOCUS ===== -->
  <section class="lp-section">
    <div class="lp-container">
      <h2 class="lp-title">Sustainable Development Goals we focus on</h2>
      <div class="lp-sdgs">
        <span class="lp-sdg lp-sdg-main">SDG 5 &middot; Gender Equality</span>
        <span class="lp-sdg lp-sdg-main">SDG 8 &middot; Decent Work and Economic Growth</span>
        <span class="lp-sdg">SDG 1 &middot; No Poverty</span>
        <span class="lp-sdg">SDG 4 &middot; Quality Education</span>
        <span class="lp-sdg">SDG 10 &middot; Reduced Inequalities</span>
      </div>
    </div>
  </section>

  <!-- ===== 7. FOOTER ===== -->
  <footer class="lp-footer">
    <div class="lp-container">
      <p><strong>Asian University for Women</strong> &middot; Database Management Systems (DBMS) Course Project</p>
      <p>Team: Khurshid Fayzi &middot; Fahima Haidari &middot; Parwana Jamal</p>
      <p class="lp-footer-small">All names, amounts and records shown are fictional sample data for a course project.</p>
      
      <p class="lp-footer-small">&copy; <?php echo date('Y'); ?> Donor-Project Matching and Funding Allocation System</p>
    </div>
  </footer>

</body>
</html>