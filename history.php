<?php
session_start();
if (!isset($_SESSION['student_number'])) {
    header("Location: loginpage.php");
    exit();
}
$student_number = $_SESSION['student_number'];

$conn = new mysqli("localhost", "u967494580_Voiceit", "8d#Sfk@Ib", "u967494580_Voiceit");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$status_counts = [
    'Submitted' => 0,
    'Pending' => 0,
    'Resolved' => 0,
    'Decline' => 0
];

$sql = "SELECT status, COUNT(*) as count FROM complaints WHERE student_number = ? GROUP BY status";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_number);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $status = ucfirst(strtolower($row['status']));
    if (isset($status_counts[$status])) {
        $status_counts[$status] = $row['count'];
    }
}

$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>VoiceIT | History</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Candal&family=Rammetto+One&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/history.css?v=100">
</head>
<body>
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
        <li class="<?= ($currentPage == 'complaint.php') ? 'active' : '' ?>">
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

    <main class="main-content">
  <h2 class="history-title">HISTORY REPORTS</h2>

  <div class="status-section">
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

  <div class="report-history">
    <h2 class="history-title">HISTORY REPORTS</h2>
    <div class="report-scroll" style="display: flex; gap: 30px; align-items: flex-start;">
      <div class="report-wrapper" style="flex: 1; max-height: 500px; overflow-y: auto; overflow-x: hidden; padding-right: 15px;">
        <?php
        $student_number = $_SESSION['student_number'];

        $conn = new mysqli("localhost", "u967494580_Voiceit", "8d#Sfk@Ib", "u967494580_Voiceit");
        if ($conn->connect_error) {
          die("Connection failed: " . $conn->connect_error);
        }

        $sql = "SELECT subject, description, status, student_suggestion, solution, created_at 
                FROM complaints 
                WHERE student_number = ? 
                ORDER BY created_at DESC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $student_number);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
          echo '<div class="empty-message" style="background-color: #fbf6d4; padding: 30px; border-radius: 12px; box-shadow: 0 3px 10px rgba(0,0,0,0.2); text-align: center; color: #003f66;">No submitted reports yet.</div>';
        } else {
          while ($report = $result->fetch_assoc()) {
            echo '<div class="report-item" style="background-color: #fbf6d4; color: #003f66; padding: 20px; margin-bottom: 20px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.3);">';
            echo '<h4 style="font-size: 24px; color: #003f66; font-weight: bold; border-bottom: 3px solid #003f66; padding-bottom: 8px; margin-top: 0; margin-bottom: 12px;">' . htmlspecialchars($report['subject']) . '</h4>';
            echo '<p style="font-size: 16px; color: #003f66; margin: 10px 0; line-height: 1.6;">' . htmlspecialchars($report['description']) . '</p>';
            echo '<p style="font-size: 16px; color: #003f66; margin: 10px 0;">Status: <strong>' . htmlspecialchars($report['status']) . '</strong></p>';
            echo '<p style="font-size: 14px; color: #003f66; font-style: italic; margin: 10px 0;">Submitted: ' . date("F j, Y", strtotime($report['created_at'])) . '</p>';
            
            if (!empty($report['student_suggestion'])) {
              echo '<p style="font-size: 14px; color: #003f66; margin: 10px 0; font-style: italic;"><strong>Your Suggestion:</strong> ' . htmlspecialchars($report['student_suggestion']) . '</p>';
            }
            
            if (!empty($report['solution'])) {
              echo '<p style="font-size: 14px; color: #003f66; font-weight: bold; margin-top: 15px; padding: 12px; background: rgba(0, 63, 102, 0.1); border-radius: 6px; border-left: 4px solid #003f66;"><strong>Admin Response:</strong> ' . htmlspecialchars($report['solution']) . '</p>';
            }
            
            echo '</div>';
          }
        }

        $stmt->close();
        $conn->close();
        ?>
      </div>
      <div class="side-image" style="flex-shrink: 0;">
        <img src="visuals/history.gif" alt="Report Image" style="width: 400px; height: 500px; object-fit: cover; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.3);">
      </div>
    </div>
  </div>
</main>

    <script>
      // Initialize status counts from PHP
      let statusCounts = {
        Submitted: <?= $status_counts['Submitted'] ?>,
        Pending: <?= $status_counts['Pending'] ?>,
        Resolved: <?= $status_counts['Resolved'] ?>,
        Decline: <?= $status_counts['Decline'] ?>
      };

      // Check for updates periodically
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
            
            // If any count changed, reload the page
            if (newSubmitted !== statusCounts.Submitted || 
                newPending !== statusCounts.Pending || 
                newResolved !== statusCounts.Resolved || 
                newDeclined !== statusCounts.Decline) {
              location.reload();
            }
          })
          .catch(error => console.error('Error checking for updates:', error));
      }, 5000); // Check every 5 seconds
    </script>
    <script src="logout.js"></script>
</body>
</html>