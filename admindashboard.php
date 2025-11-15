<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
  header("Location: admindashboard.php");
  exit();
}


$servername = "localhost";
$db_username = "u967494580_Voiceit";
$db_password = "8d#Sfk@Ib";
$dbname = "u967494580_Voiceit";


$conn = new mysqli($servername, $db_username, $db_password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$status_counts = [
    'submitted' => 0,
    'pending' => 0,
    'resolved' => 0,
    'declined' => 0
];

$sql = "SELECT status, COUNT(*) as count FROM complaints GROUP BY status";
$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    $status = strtolower($row['status']);
    if (strpos($status, 'submitted') !== false) {
        $status_counts['submitted'] = $row['count'];
    } elseif (strpos($status, 'pending') !== false || strpos($status, 'in progress') !== false) {
        $status_counts['pending'] += $row['count'];
    } elseif (strpos($status, 'resolved') !== false) {
        $status_counts['resolved'] = $row['count'];
    } elseif (strpos($status, 'declined') !== false) {
        $status_counts['declined'] = $row['count'];
    }
}

$sql_recent = "SELECT subject, status FROM complaints ORDER BY created_at DESC LIMIT 5";
$result_recent = $conn->query($sql_recent);
$recent_reports = [];
while ($row = $result_recent->fetch_assoc()) {
    $recent_reports[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>VoiceIT | Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Candal&family=Rammetto+One&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/admindashboard.css">
</head>
<body>
  <div class="container">
    <nav class="sidebar">
      <div class="logo">
        <img src="visuals/sidelogo.gif" alt="VoiceIT Logo">
      </div>
      <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
     <ul class="nav-icons">
      <li class="<?= ($currentPage == 'admindashboard.php') ? 'active' : '' ?>">
        <a href="admindashboard.php"><i class="fas fa-house"></i></a>
      </li>
      <li class="<?= ($currentPage == 'viewcomplaints.php') ? 'active' : '' ?>">
        <a href="viewcomplaints.php"><i class="fas fa-eye"></i></a>
      </li>
      <li class="<?= ($currentPage == 'managecomplaints.php') ? 'active' : '' ?>">
        <a href="managecomplaints.php"><i class="fas fa-folder-open"></i></a>
      </li>
      <li class="logout-item">
        <a href="#" id="logoutBtn"><i class="fas fa-sign-out"></i></a>
      </li>
</ul>
    </nav>

    <div id="logoutModal" class="logout-modal" style="display: none;">
      <div class="logout-modal-content">
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to logout from your account?</p>
        <div class="logout-buttons">
          <button id="confirmLogout" class="btn-confirm">Yes, Logout</button>
          <button id="cancelLogout" class="btn-cancel">Cancel</button>
        </div>
      </div>
    </div>

    <main class="dashboard">
      <section class="content">
        <div class="left-panel">
          <div class="greeting">
            <h2>Hello, Admin!</h2>
            <p>Welcome to your dashboard. Here's a quick overview of report statuses and recent activity.</p>
          </div>

          <div class="status-section">
            <h2 class="status-title">STATUS</h2>
            <div class="status-grid">
              <div class="status-box submitted">
                <i class="fas fa-clipboard-check"></i>
                <span>SUBMITTED</span>
                <div class="status-count"><?= $status_counts['submitted'] ?></div>
              </div>
              <div class="status-box pending">
                <i class="fas fa-clock"></i>
                <span>PENDING</span>
                <div class="status-count"><?= $status_counts['pending'] ?></div>
              </div>
              <div class="status-box resolved">
                <i class="fas fa-check-circle"></i>
                <span>RESOLVED</span>
                <div class="status-count"><?= $status_counts['resolved'] ?></div>
              </div>
              <div class="status-box declined">
                <i class="fas fa-thumbs-down"></i>
                <span>DECLINE</span>
                <div class="status-count"><?= $status_counts['declined'] ?></div>
              </div>
            </div>
          </div>
        </div>

        <div class="right-panel">
          <h3>Recent Reports</h3>
          <div id="report-list">
            <?php if (empty($recent_reports)): ?>
              <div class="report-item">No reports yet</div>
            <?php else: ?>
              <?php foreach ($recent_reports as $report): ?>
                <div class="report-item">
                  <?= htmlspecialchars($report['subject']) ?> 
                  <span class="status-label <?= strtolower($report['status']) ?>">
                    <?= strtoupper($report['status']) ?>
                  </span>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </section>
    </main>
  </div>
  <script src="logout.js"></script>
</body>
</html>