<?php
// Each page sets $page_title and $active_page BEFORE including this file.

// Make sure the session and the helper functions are loaded
require_once __DIR__ . "/auth.php";

$user = current_user();

// ----- Name and role shown in the top bar -----
if ($user) {
  $welcome_name = $user['full_name'];
  $role         = $user['role'];
} else {
  $welcome_name = "Guest";
  $role         = "";
}

$role_labels = [
  'admin'        => 'Admin',
  'donor'        => 'Donor',
  'organization' => 'Organization'
];

// ----- Menu items for each role -----
// Each item: [link, text, active_page name]
$menu = [];

if ($role === 'admin') {
  $menu = [
    ['dashboard.php',     'Dashboard',                   'dashboard'],
    ['donors.php',        'Donors',                      'donors'],
    ['projects.php',      'Projects',                    'projects'],
    ['funding.php',       'Funding Opportunities',       'funding'],
    ['applications.php',  'Applications',                'applications'],
    ['matching.php',      'Matching & Allocation',       'matching'],
    ['disbursements.php', 'Disbursements & Outcomes',    'disbursements'],
    ['reports.php',       'Reports & Analytics',         'reports']
  ];

} elseif ($role === 'donor') {
  $menu = [
    ['dashboard.php',                                       'Dashboard',                    'dashboard'],
    ['donor_details.php?id=' . (int)$user['donor_id'],      'My Profile',                   'donors'],
    ['projects.php',                                        'Projects Seeking Funding',     'projects'],
    ['funding.php',                                         'My Funding Opportunities',     'funding'],
    ['applications.php',                                    'Applications Received',        'applications'],
    ['matching.php',                                        'My Matches',                   'matching'],
    ['disbursements.php',                                   'My Allocations & Disbursements', 'disbursements']
  ];

} elseif ($role === 'organization') {
  $menu = [
    ['dashboard.php',     'Dashboard',                   'dashboard'],
    ['projects.php',      'My Projects',                 'projects'],
    ['funding.php',       'Open Funding Opportunities',  'funding'],
    ['applications.php',  'My Applications',             'applications'],
    ['disbursements.php', 'Disbursements & Outcomes',    'disbursements']
  ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($page_title); ?> | Donor-Project Matching System</title>
  <link rel="stylesheet" href="css/style.css?v=19">
</head>
<body>

<div class="app">

  <aside class="sidebar">
    <div class="sidebar-logo">Donor Matching</div>
    <nav>
      <?php foreach ($menu as $item) { ?>
        <a href="<?php echo $item[0]; ?>" class="<?php echo ($active_page == $item[2]) ? 'active' : ''; ?>">
          <?php echo htmlspecialchars($item[1]); ?>
        </a>
      <?php } ?>

      <?php if ($user) { ?>
        <a href="logout.php">Log Out</a>
      <?php } else { ?>
        <a href="login.php">Log In</a>
      <?php } ?>
    </nav>
  </aside>

  <!-- Dark layer behind the open menu on small screens (click = close) -->
  <div class="sidebar-overlay" onclick="toggleMenu();"></div>

  <script>
    // Opens / closes the sidebar on small screens
    function toggleMenu() {
      document.body.classList.toggle("menu-open");
    }
  </script>

  <div class="main">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="menu-toggle" onclick="toggleMenu();" aria-label="Open menu">&#9776;</button>
        <h2><?php echo htmlspecialchars($page_title); ?></h2>
      </div>

      <div class="user-box">
        <span>Welcome, <strong><?php echo htmlspecialchars($welcome_name); ?></strong></span>
        <?php if ($role !== '') { ?>
          <span class="role-badge role-<?php echo $role; ?>"><?php echo $role_labels[$role]; ?></span>
        <?php } ?>
      </div>
    </header>

    <main class="content">