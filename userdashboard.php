<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: loginpage.php");
    exit();
}
$username = $_SESSION['username'];

if (!isset($_SESSION['student_number'])) {
    header("Location: loginpage.php");
    exit();
}
$student_number = $_SESSION['student_number'];

$conn = new mysqli("localhost", "u967494580_Voiceit", "8d#Sfk@Ib", "u967494580_Voiceit");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize counts with all possible statuses
$status_counts = [
    'Submitted' => 0,
    'Pending' => 0,
    'Resolved' => 0,
    'Declined' => 0,
    'Decline' => 0
];

// Fetch counts grouped by status
$sql = "SELECT status, COUNT(*) as count FROM complaints WHERE student_number = ? GROUP BY status";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_number);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $status = trim($row['status']); // Keep original case and trim whitespace
    $count = $row['count'];
    
    // Match the exact status from database
    if (isset($status_counts[$status])) {
        $status_counts[$status] = $count;
    }
    // Also handle case variations
    $status_lower = ucfirst(strtolower($status));
    if (isset($status_counts[$status_lower])) {
        $status_counts[$status_lower] = $count;
    }
}

// Merge Decline and Declined counts
$status_counts['Decline'] = $status_counts['Declined'] + $status_counts['Decline'];

$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>VoiceIT | Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Candal&family=Rammetto+One&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/userdashboard.css">
</head>
<body>
 <div class="container">
    <nav class="sidebar">
      <div class="logo">
        <img src="visuals/sidelogo.gif" alt="VoiceIT Logo">
      </div>
      <?php
      $currentPage = basename($_SERVER['PHP_SELF']);
      ?>
      <ul class="nav-icons">
        <li class="<?= ($currentPage == 'userdashboard.php') ? 'active' : '' ?>">
          <a href="http://voiceit.space/voiceit/userdashboard.php"><i class="fas fa-house"></i></a>
        </li>
        <li class="<?= ($currentPage == 'history.php') ? 'active' : '' ?>">
          <a href="http://voiceit.space/voiceit/history.php"><i class="fas fa-clock-rotate-left"></i></a>
        </li>
        <li class="<?= ($currentPage == 'reports.php') ? 'active' : '' ?>">
          <a href="http://voiceit.space/voiceit/complaint.php"><i class="fas fa-file-lines"></i></a>
        </li>
        <li class="<?= ($currentPage == 'reports.php') ? 'active' : '' ?>">
          <a href="http://voiceit.space/voiceit/reports.php"><i class="fas fa-folder"></i></a>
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
      <header class="topbar">
        <div class="greeting">
          <h2>Hello, <?php echo htmlspecialchars($username); ?>!</h2>
          <p>Welcome to your dashboard. Here's a quick overview of your recent 
            reports, their current status, and recent activity.
          </p>
        </div>
        <div class="profile-box">
          <img src="visuals/students.gif" alt="Profile Banner">
        </div>
      </header>

      <section class="content">
        <div class="reports">
          <h3>Recent Reports</h3>
          
          <div id="report-list">
            <?php
            $conn = new mysqli("localhost", "u967494580_Voiceit", "8d#Sfk@Ib", "u967494580_Voiceit");
            if ($conn->connect_error) {
              die("Connection failed: " . $conn->connect_error);
            }

            $sql = "SELECT subject, status, created_at FROM complaints WHERE student_number = ? ORDER BY created_at DESC LIMIT 5";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $student_number);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
              echo '<div class="no-report">No reports submitted yet.</div>';
            } else {
              while ($report = $result->fetch_assoc()) {
                echo '<div class="report-item">';
                echo '<h4 class="report-subject">' . htmlspecialchars($report['subject']) . '</h4>';
                echo '<p class="report-status">Status: <strong>' . htmlspecialchars($report['status']) . '</strong></p>';
                echo '<p class="report-date">Submitted: ' . date("F j, Y", strtotime($report['created_at'])) . '</p>';
                echo '</div>';
              }
            }

            $stmt->close();
            $conn->close();
            ?>
          </div>
        </div>

        <div class="status-section">
          <h2 class="status-title">STATUS</h2>
          <div class="status-grid">
            <div class="status-box submitted">
              <i class="fas fa-clipboard-check"></i>
              <span>SUBMITTED</span>
              <div class="status-count" id="count-Submitted"><?= $status_counts['Submitted'] ?></div>
            </div>
            <div class="status-box pending">
              <i class="fas fa-clock"></i>
              <span>PENDING</span>
              <div class="status-count" id="count-pending"><?= $status_counts['Pending'] ?></div>
            </div>
            <div class="status-box resolved">
              <i class="fas fa-check-circle"></i>
              <span>RESOLVED</span>
              <div class="status-count" id="count-resolved"><?= $status_counts['Resolved'] ?></div>
            </div>
            <div class="status-box declined">
              <i class="fas fa-thumbs-down"></i>
              <span>DECLINE</span>  
              <div class="status-count" id="count-declined"><?= $status_counts['Decline'] ?></div>
            </div>
          </div>
        </div>
      </section>
    </main>

<script>
// Initialize status counts from PHP
let statusCounts = {
    Submitted: <?= $status_counts['Submitted'] ?>,
    pending: <?= $status_counts['Pending'] ?>,
    resolved: <?= $status_counts['Resolved'] ?>,
    declined: <?= $status_counts['Decline'] ?>
};

function updateStatusDisplay() {
    document.getElementById('count-Submitted').textContent = statusCounts.Submitted;
    document.getElementById('count-pending').textContent = statusCounts.pending;
    document.getElementById('count-resolved').textContent = statusCounts.resolved;
    document.getElementById('count-declined').textContent = statusCounts.declined;
}

// Load reports from database
function loadReportsFromDatabase() {
    <?php
    $conn = new mysqli("localhost", "u967494580_Voiceit", "8d#Sfk@Ib", "u967494580_Voiceit");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $sql = "SELECT COUNT(*) as total FROM complaints WHERE student_number = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $student_number);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $totalReports = $row['total'];
    
    $stmt->close();
    $conn->close();
    ?>
    
    const totalReports = <?= $totalReports ?>;
    console.log('Total reports from database:', totalReports);
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    updateStatusDisplay();
    loadReportsFromDatabase();
});

// Auto-refresh to check for status updates
setInterval(function() {
    fetch(window.location.href)
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            
            const newSubmitted = parseInt(doc.getElementById('count-Submitted')?.textContent || 0);
            const newPending = parseInt(doc.getElementById('count-pending')?.textContent || 0);
            const newResolved = parseInt(doc.getElementById('count-resolved')?.textContent || 0);
            const newDeclined = parseInt(doc.getElementById('count-declined')?.textContent || 0);
            
            if (newSubmitted !== statusCounts.Submitted || 
                newPending !== statusCounts.pending || 
                newResolved !== statusCounts.resolved || 
                newDeclined !== statusCounts.declined) {
                console.log('Status counts changed, reloading page...');
                location.reload();
            }
        })
        .catch(error => console.error('Error checking for updates:', error));
}, 5000);
</script>

<script src="logout.js"></script>
</body>
</html>