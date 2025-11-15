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

$sort_filter = isset($_GET['sort']) ? $_GET['sort'] : 'latest';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'All';

if ($status_filter === 'All') {
    $sql = "SELECT complaints.*, users.full_name 
            FROM complaints 
            LEFT JOIN users ON complaints.student_number = users.student_number";
} else {
    $sql = "SELECT complaints.*, users.full_name 
            FROM complaints 
            LEFT JOIN users ON complaints.student_number = users.student_number 
            WHERE complaints.status = ?";
}

switch ($sort_filter) {
    case 'latest':
        $sql .= " ORDER BY complaints.created_at DESC";
        break;
    case 'status':
        $sql .= " ORDER BY complaints.status ASC, complaints.created_at DESC";
        break;
    case 'category':
        $sql .= " ORDER BY complaints.category ASC, complaints.created_at DESC";
        break;
    default:
        $sql .= " ORDER BY complaints.created_at DESC";
}

$stmt = $conn->prepare($sql);
if ($status_filter !== 'All') {
    $stmt->bind_param("s", $status_filter);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>VoiceIT | Manage Complaints</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Candal&family=Rammetto+One&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/managecomplaints.css">
  <style>
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0, 0, 0, 0.6);
      overflow-y: auto;
    }
    .modal-content {
      background: #fff;
      margin: 3% auto;
      padding: 30px;
      border-radius: 15px;
      width: 60%;
      max-width: 700px;
      box-shadow: 0 8px 16px rgba(0,0,0,0.3);
      position: relative;
    }
    .close {
      position: absolute;
      top: 15px; right: 20px;
      font-size: 28px;
      cursor: pointer;
      color: #888;
      font-weight: bold;
    }
    .close:hover {
      color: #ff4444;
    }
    .modal-content h2 {
      color: #2b3a67;
      margin-bottom: 20px;
      border-bottom: 2px solid #2b3a67;
      padding-bottom: 10px;
    }
    .modal-content p {
      margin: 10px 0;
      line-height: 1.6;
    }
    .modal-content strong {
      color: #2b3a67;
    }
    .modal-content textarea, .modal-content select {
      width: 100%;
      padding: 10px;
      margin-top: 8px;
      border-radius: 8px;
      border: 1px solid #ddd;
      font-family: Arial, sans-serif;
      font-size: 14px;
    }
    .modal-content button {
      background: #2b3a67;
      color: white;
      border: none;
      padding: 12px 30px;
      border-radius: 8px;
      cursor: pointer;
      font-size: 16px;
      font-weight: bold;
    }
    .modal-content button:hover {
      background: #3e4a80;
    }
    .complaint-card {
      cursor: pointer;
      transition: transform 0.2s;
    }
    .complaint-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }
    .status-filter {
      display: inline-block;
      margin-left: 20px;
    }
    .status-filter select, .sort-filter select {
      padding: 10px 20px;
      border-radius: 8px;
      border: 2px solid #2b3a67;
      font-size: 14px;
      font-weight: 600;
      background: white;
      color: #2b3a67;
      cursor: pointer;
      transition: all 0.3s;
    }
    .status-filter select:hover, .sort-filter select:hover {
      background: #2b3a67;
      color: white;
    }
    .status-filter label, .sort-filter label {
      font-weight: 700;
      color: #2b3a67;
      margin-right: 10px;
      font-size: 14px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .status-btn.submitted {
      background-color: #4CAF50;
      color: white;
    }
  </style>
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
      <header class="complaints-header">
        <h2>MANAGE COMPLAINTS</h2>
        <div class="sort-filter">
          <label for="sort">SORT FILTER</label>
          <select id="sort" name="sort" onchange="updateFilters()">
            <option value="latest" <?php echo $sort_filter === 'latest' ? 'selected' : ''; ?>>Latest</option>
            <option value="status" <?php echo $sort_filter === 'status' ? 'selected' : ''; ?>>Status</option>
            <option value="category" <?php echo $sort_filter === 'category' ? 'selected' : ''; ?>>Category</option>
          </select>

          <div class="status-filter">
            <label for="status_filter">Status:</label>
            <select id="status_filter" name="status" onchange="updateFilters()">
              <option value="All" <?php echo $status_filter === 'All' ? 'selected' : ''; ?>>All</option>
              <option value="Submitted" <?php echo $status_filter === 'Submitted' ? 'selected' : ''; ?>>Submitted</option>
              <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
              <option value="Resolved" <?php echo $status_filter === 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
              <option value="Declined" <?php echo $status_filter === 'Declined' ? 'selected' : ''; ?>>Declined</option>
            </select>
          </div>
        </div>
      </header>

      <section class="complaints-list">
        <?php if ($result->num_rows === 0): ?>
          <div class="complaint-card">
            <p>No complaints found.</p>
          </div>
        <?php else: ?>
          <?php while ($row = $result->fetch_assoc()): ?>
            <div class="complaint-card" data-complaint='<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>' onclick="openModalFromCard(this)">
              <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 8px;">
                <div>
                  <span style="color: #666; font-size: 12px; font-weight: bold;">ID: <?php echo $row['complaint_id']; ?></span>
                  <span style="color: #666; font-size: 12px; margin-left: 15px;">📂 <?php echo htmlspecialchars($row['category']); ?></span>
                  <span style="color: #666; font-size: 12px; margin-left: 15px;">👤 <?php echo htmlspecialchars($row['full_name']); ?></span>
                </div>
                <span style="color: #999; font-size: 11px;"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></span>
              </div>
              <p style="margin: 8px 0;"><strong><?php echo htmlspecialchars($row['subject']); ?></strong></p>
              <p style="color: #666; font-size: 14px; margin: 8px 0;"><?php echo htmlspecialchars(substr($row['description'], 0, 100)); ?>...</p>
              <button class="status-btn <?php echo strtolower(str_replace(' ', '-', $row['status'])); ?>" onclick="event.stopPropagation();">
                <?php echo strtoupper($row['status']); ?>
              </button>
            </div>
          <?php endwhile; ?>
        <?php endif; ?>
      </section>
    </main>
  </div>

  <div id="complaintModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeModal()">&times;</span>
      <h2>Complaint Details</h2>
      <form method="POST" action="update_complaint.php">
        <input type="hidden" id="complaint_id" name="complaint_id">

        <p><strong>Complaint ID:</strong> <span id="m_id"></span></p>
        <p><strong>Student Number:</strong> <span id="m_student"></span></p>
        <p><strong>Student Name:</strong> <span id="m_student_name"></span></p>
        <p><strong>Category:</strong> <span id="m_category"></span></p>
        <p><strong>Subject:</strong> <span id="m_subject"></span></p>
        <p><strong>Description:</strong></p>
        <p id="m_description" style="background: #f9f9f9; padding: 10px; border-radius: 5px;"></p>
        <p><strong>Student's Suggested Solution:</strong></p>
        <p id="m_student_suggestion" style="color: #666; font-style: italic; background: #f9f9f9; padding: 10px; border-radius: 5px;"></p>
        <p><strong>Uploaded Evidence:</strong></p>
        <p id="m_evidence" style="color: #666;">
          <span id="evidence_link"></span>
        </p>
        <p><strong>Date Submitted:</strong> <span id="m_date"></span></p>

        <label><strong>Update Status:</strong></label>
        <select name="status" id="m_status">
          <option value="Submitted">Submitted</option>
          <option value="Pending">Pending</option>
          <option value="Resolved">Resolved</option>
          <option value="Declined">Declined</option>
        </select>

        <label><strong>Admin Response / Solution:</strong></label>
        <textarea name="solution" id="m_solution" rows="4" placeholder="Write your message or resolution to the student..."></textarea>

        <div style="text-align:right; margin-top:20px;">
          <button type="submit">Save Changes</button>
        </div>
      </form>
    </div>
  </div>

  <script>
  function openModalFromCard(element) {
    const data = JSON.parse(element.getAttribute('data-complaint'));
    openModal(data);
  }

  function openModal(data) {
    document.getElementById("complaint_id").value = data.complaint_id;
    document.getElementById("m_id").textContent = data.complaint_id;
    document.getElementById("m_student").textContent = data.student_number;
    document.getElementById("m_student_name").textContent = data.full_name || "N/A";
    document.getElementById("m_category").textContent = data.category;
    document.getElementById("m_subject").textContent = data.subject;
    document.getElementById("m_description").textContent = data.description;
    document.getElementById("m_date").textContent = data.created_at;
    document.getElementById("m_status").value = data.status;
    document.getElementById("m_solution").value = data.solution || "";
    document.getElementById("m_student_suggestion").textContent = data.student_suggestion || "No suggestion provided";
    
    if (data.evidence_file) {
      document.getElementById("evidence_link").innerHTML = 
        '<a href="../Codes/php/' + data.evidence_file + '" target="_blank" style="color: #2b3a67; text-decoration: underline;">📎 View Uploaded File</a>';
    } else {
      document.getElementById("evidence_link").textContent = "No file uploaded";
    }
    
    document.getElementById("complaintModal").style.display = "block";
  }

  function closeModal() {
    document.getElementById("complaintModal").style.display = "none";
  }

  window.onclick = function(event) {
    const modal = document.getElementById("complaintModal");
    if (event.target === modal) closeModal();
  }

  function updateFilters() {
    const sort = document.getElementById('sort').value;
    const status = document.getElementById('status_filter').value;
    window.location.href = `managecomplaints.php?sort=${sort}&status=${status}`;
  }
  </script>
  <script src="logout.js"></script>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>