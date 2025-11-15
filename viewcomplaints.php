<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
  header("Location: registerlogin.php");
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

$sql = "SELECT 
          users.student_number,
          users.full_name,
          users.email,
          COUNT(complaints.complaint_id) as total_complaints,
          SUM(CASE WHEN complaints.status = 'Pending' THEN 1 ELSE 0 END) as pending_count,
          SUM(CASE WHEN complaints.status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_count,
          SUM(CASE WHEN complaints.status = 'Resolved' THEN 1 ELSE 0 END) as resolved_count,
          SUM(CASE WHEN complaints.status = 'Declined' THEN 1 ELSE 0 END) as declined_count
        FROM users
        LEFT JOIN complaints ON users.student_number = complaints.student_number
        GROUP BY users.student_number
        ORDER BY total_complaints DESC";

$result = $conn->query($sql);

$selected_student = null;
$student_complaints = [];
if (isset($_GET['student_number'])) {
    $student_num = $_GET['student_number'];
    
    $sql_student = "SELECT * FROM users WHERE student_number = ?";
    $stmt = $conn->prepare($sql_student);
    $stmt->bind_param("s", $student_num);
    $stmt->execute();
    $selected_student = $stmt->get_result()->fetch_assoc();
    
    $sql_complaints = "SELECT * FROM complaints WHERE student_number = ? ORDER BY created_at DESC";
    $stmt2 = $conn->prepare($sql_complaints);
    $stmt2->bind_param("s", $student_num);
    $stmt2->execute();
    $result_complaints = $stmt2->get_result();
    
    while ($row = $result_complaints->fetch_assoc()) {
        $student_complaints[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>VoiceIT | Student Complaint History</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Candal&family=Rammetto+One&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/viewcomplaints.css">
</head>
<body>
  <div class="container">
    <nav class="sidebar">
      <div class="logo">
        <img src="visuals/sidelogo.gif" alt="VoiceIT Logo">
      </div>
      <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
      <ul class="nav-icons">
        <li class="<?php echo ($currentPage == 'admindashboard.php') ? 'active' : ''; ?>">
          <a href="admindashboard.php"><i class="fas fa-house"></i></a>
        </li>
        <li class="<?php echo ($currentPage == 'viewcomplaints.php') ? 'active' : ''; ?>">
          <a href="viewcomplaints.php"><i class="fas fa-eye"></i></a>
        </li>
        <li class="<?php echo ($currentPage == 'managecomplaints.php') ? 'active' : ''; ?>">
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
      <h1>👥 Student Complaint History</h1>
      
      <div class="students-table">
        <table>
          <thead>
            <tr>
              <th>Student Number</th>
              <th>Full Name</th>
              <th>Email</th>
              <th>Total Complaints</th>
              <th>Status Breakdown</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($result->num_rows === 0): ?>
              <tr><td colspan="6" style="text-align: center; padding: 40px; color: #999;">No students found</td></tr>
            <?php else: ?>
              <?php while ($student = $result->fetch_assoc()): ?>
                <tr>
                  <td><?php echo htmlspecialchars($student['student_number']); ?></td>
                  <td><strong><?php echo htmlspecialchars($student['full_name']); ?></strong></td>
                  <td><?php echo htmlspecialchars($student['email']); ?></td>
                  <td><strong><?php echo $student['total_complaints']; ?></strong></td>
                  <td>
                    <?php if ($student['pending_count'] > 0): ?>
                      <span class="status-badge badge-pending"><?php echo $student['pending_count']; ?> Pending</span>
                    <?php endif; ?>
                    <?php if ($student['in_progress_count'] > 0): ?>
                      <span class="status-badge badge-in-progress"><?php echo $student['in_progress_count']; ?> In Progress</span>
                    <?php endif; ?>
                    <?php if ($student['resolved_count'] > 0): ?>
                      <span class="status-badge badge-resolved"><?php echo $student['resolved_count']; ?> Resolved</span>
                    <?php endif; ?>
                    <?php if ($student['declined_count'] > 0): ?>
                      <span class="status-badge badge-declined"><?php echo $student['declined_count']; ?> Declined</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <button class="view-btn" onclick="window.location.href='viewcomplaints.php?student_number=<?php echo $student['student_number']; ?>'">
                      View History
                    </button>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <?php if ($selected_student): ?>
  <div id="studentModal" class="modal" style="display: block;">
    <div class="modal-content">
      <span class="close" onclick="window.location.href='viewcomplaints.php'">&times;</span>
      
      <div class="student-header">
        <h2><?php echo htmlspecialchars($selected_student['full_name']); ?></h2>
        <p><strong>Student Number:</strong> <?php echo htmlspecialchars($selected_student['student_number']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($selected_student['email']); ?></p>
        <p><strong>Total Complaints:</strong> <?php echo count($student_complaints); ?></p>
      </div>

      <h3>Complaint History</h3>
      
      <?php if (empty($student_complaints)): ?>
        <div class="no-complaints">This student has not submitted any complaints yet.</div>
      <?php else: ?>
        <?php foreach ($student_complaints as $complaint): ?>
          <div class="complaint-item">
            <div style="display: flex; justify-content: space-between; align-items: start;">
              <h3><?php echo htmlspecialchars($complaint['subject']); ?></h3>
              <span class="status-badge badge-<?php echo strtolower(str_replace(' ', '-', $complaint['status'])); ?>">
                <?php echo strtoupper($complaint['status']); ?>
              </span>
            </div>
            <div class="complaint-meta">
              <strong>ID:</strong> <?php echo $complaint['complaint_id']; ?> | 
              <strong>Category:</strong> <?php echo htmlspecialchars($complaint['category']); ?> | 
              <strong>Date:</strong> <?php echo date('M d, Y', strtotime($complaint['created_at'])); ?>
            </div>
            <p><?php echo htmlspecialchars($complaint['description']); ?></p>
            <?php if (!empty($complaint['solution'])): ?>
              <div style="background: #e8f5e9; padding: 10px; border-radius: 5px; margin-top: 10px;">
                <strong>Admin Response:</strong> <?php echo htmlspecialchars($complaint['solution']); ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <script src="logout.js"></script>
</body>
</html>
<?php
$conn->close();
?>