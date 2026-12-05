<?php
// includes/db.php
// Connects to MySQL. If the database "donor_matching_db" is missing (for example
// on the professor's computer), it CREATES it and IMPORTS database/donor_matching_db.sql
// automatically. If that is not possible, it shows a friendly, styled message.

$host   = "localhost";
$user   = "root";
$pass   = "";                       // XAMPP default: user "root" with an empty password
$dbname = "donor_matching_db";
$sql_file = __DIR__ . "/../database/donor_matching_db.sql";

// Make every MySQL error an exception, so we can catch it (try / catch)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ---------------------------------------------------------------
// Shows a friendly error page and stops.
// (On the landing page, $db_soft_fail = true: we only throw the error,
//  so the landing page can still open without live numbers.)
// ---------------------------------------------------------------
if (!function_exists('db_fail')) {
  function db_fail($title, $message, $detail = '') {
    global $db_soft_fail;
    if (!empty($db_soft_fail)) {
      throw new RuntimeException($title);
    }

    http_response_code(500);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Database Setup | Donor-Project Matching System</title>
  <link rel="stylesheet" href="css/style.css?v=19">
</head>
<body>
  <div class="login-page">
    <div class="login-box card" style="max-width: 560px;">
      <h1><?php echo htmlspecialchars($title); ?></h1>
      <p><?php echo htmlspecialchars($message); ?></p>

      <div class="alert alert-error">
        <strong>Please check:</strong>
        <ul>
          <li>XAMPP Control Panel: <strong>Apache</strong> and <strong>MySQL</strong> are both green (Running).</li>
          <li>MySQL user is <strong>root</strong> with an <strong>empty password</strong> (XAMPP default).</li>
          <li>The file <strong>database/donor_matching_db.sql</strong> is inside the project folder.</li>
          <li>Or import that file yourself: phpMyAdmin &rarr; New &rarr; create <strong>donor_matching_db</strong> &rarr; Import.</li>
        </ul>
      </div>

      <?php if ($detail !== '') { ?>
        <p style="font-size: 12px; color: #5b6b7f;">Technical detail: <?php echo htmlspecialchars($detail); ?></p>
      <?php } ?>

      <a href="index.php" class="btn">Try again</a>
    </div>
  </div>
</body>
</html>
    <?php
    exit;
  }
}

// ---------------------------------------------------------------
// 1. Connect to the MySQL server (without choosing a database yet)
// ---------------------------------------------------------------
try {
  $conn = mysqli_connect($host, $user, $pass);
} catch (mysqli_sql_exception $e) {
  db_fail("Cannot connect to MySQL",
          "The website could not reach the MySQL server.",
          $e->getMessage());
}

mysqli_set_charset($conn, "utf8mb4");

// ---------------------------------------------------------------
// 2. Does our database exist with all 15 tables?
//    If not, create it and import the SQL file (only the first time).
// ---------------------------------------------------------------
try {
  $stmt = mysqli_prepare($conn,
    "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?");
  mysqli_stmt_bind_param($stmt, "s", $dbname);
  mysqli_stmt_execute($stmt);
  $table_count = (int)mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];
  mysqli_stmt_close($stmt);

  if ($table_count < 15) {

    if (!is_readable($sql_file)) {
      db_fail("Database file not found",
              "The database is missing and the file database/donor_matching_db.sql could not be found.");
    }

    // 2a. Create the database (if it does not exist) and select it
    mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `$dbname`
                         CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    mysqli_select_db($conn, $dbname);

    // 2b. Run all SQL statements of the file, one after another
    $sql = file_get_contents($sql_file);
    if (mysqli_multi_query($conn, $sql)) {
      do {
        $result = mysqli_store_result($conn);
        if ($result) { mysqli_free_result($result); }
      } while (mysqli_more_results($conn) && mysqli_next_result($conn));
    }
  }

  // 3. Use our database from now on
  mysqli_select_db($conn, $dbname);

} catch (mysqli_sql_exception $e) {
  db_fail("The database could not be set up",
          "The website tried to create the database automatically, but it did not work.",
          $e->getMessage());
}