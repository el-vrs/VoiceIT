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
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>VoiceIT | Reports</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Candal&family=Rammetto+One&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/reports.css?v=2">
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

    <main class="reports-page">
  <header class="reports-header">
    <h1>VIEW ALL YOUR REPORTS</h1>

    <div class="multi-sort-filter">
  <div class="filter-container">
    <div id="selectedFilters" class="selected-tags"></div>

    <select id="filterOptions">
      <option value="" disabled selected>Sort Filter...</option>
      <optgroup label="Category">
        <option value="Academic">Academic</option>
        <option value="Non-Academic">Non-Academic</option>
      </optgroup>
      <optgroup label="Status">
        <option value="Submitted">Submitted</option>
        <option value="Pending">Pending</option>
        <option value="Decline">Decline</option>
        <option value="Resolved">Resolved</option>
      </optgroup>
    </select>
  </div>
</div>
  </header>

  <section id="reportList" class="report-list">
    <?php
    $sql = "SELECT subject, description, status, category, solution, student_suggestion, created_at, evidence_file 
            FROM complaints 
            WHERE student_number = ? 
            ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $student_number);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo '<div class="empty-message" style="background-color: #fbf6d4; padding: 30px; border-radius: 12px; box-shadow: 0 3px 10px rgba(0,0,0,0.2); text-align: center; color: #003f66;">No reports submitted yet.</div>';
    } else {
        while ($report = $result->fetch_assoc()) {
            $reportJson = htmlspecialchars(json_encode($report), ENT_QUOTES, 'UTF-8');
            echo '<div class="report-card" 
                       data-category="' . htmlspecialchars($report['category']) . '" 
                       data-status="' . htmlspecialchars($report['status']) . '" 
                       data-subject="' . htmlspecialchars($report['subject']) . '" 
                       data-description="' . htmlspecialchars($report['description']) . '" 
                       data-solution="' . htmlspecialchars($report['solution'] ?? '') . '" 
                       data-suggestion="' . htmlspecialchars($report['student_suggestion'] ?? '') . '" 
                       data-date="' . date("F j, Y", strtotime($report['created_at'])) . '" 
                       data-evidence="' . htmlspecialchars($report['evidence_file'] ?? '') . '" 
                       style="background-color: #fbf6d4; color: #003f66; padding: 20px; margin-bottom: 15px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); cursor: pointer; transition: transform 0.3s ease, box-shadow 0.3s ease;"
                       onmouseover="this.style.transform=\'translateY(-5px)\'; this.style.boxShadow=\'0 8px 20px rgba(0,0,0,0.4)\';"
                       onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'0 5px 15px rgba(0,0,0,0.3)\';">';
            echo '<h3 style="font-size: 22px; color: #003f66; font-weight: bold; margin: 0 0 12px 0; border-bottom: 3px solid #003f66; padding-bottom: 8px;">' . htmlspecialchars($report['subject']) . '</h3>';
            echo '<p style="font-size: 16px; color: #003f66; margin: 8px 0;"><strong>Status:</strong> ' . htmlspecialchars($report['status']) . '</p>';
            echo '<p style="font-size: 16px; color: #003f66; margin: 8px 0;"><strong>Category:</strong> ' . htmlspecialchars($report['category']) . '</p>';
            echo '<p style="font-size: 14px; color: #003f66; font-style: italic; margin: 8px 0;"><strong>Date:</strong> ' . date("F j, Y", strtotime($report['created_at'])) . '</p>';
            echo '</div>';
        }
    }
    $stmt->close();
    $conn->close();
    ?>
  </section>

  <div id="reportModal" class="modal">
    <div class="modal-content">
      <span class="close-btn">&times;</span>
      <h2 id="modalSubject" style="color: #003f66; border-bottom: 3px solid #003f66; padding-bottom: 10px;"></h2>
      <p id="modalDescription" style="font-size: 16px; color: #003f66; line-height: 1.6; margin: 15px 0;"></p>
      <p style="font-size: 16px; color: #003f66; margin: 10px 0;"><strong>Status:</strong> <span id="modalStatus"></span></p>
      <p style="font-size: 16px; color: #003f66; margin: 10px 0;"><strong>Category:</strong> <span id="modalCategory"></span></p>
      <p style="font-size: 14px; color: #003f66; margin: 10px 0;"><strong>Date Submitted:</strong> <span id="modalDate"></span></p>
      <div id="modalSuggestion" style="margin-top: 15px;"></div>
      <div id="modalSolution" style="margin-top: 15px;"></div>
      <div id="modalEvidence" class="evidence-preview"></div>
    </div>
  </div>
</main>

<script>
const filterOptions = document.getElementById('filterOptions');
const selectedFilters = document.getElementById('selectedFilters');
const reportList = document.getElementById('reportList');
const modal = document.getElementById('reportModal');
const closeBtn = document.querySelector('.close-btn');

let activeFilters = {
  category: null,
  status: null
};

// 🟡 Modal logic - Updated to work with data attributes
document.querySelectorAll('.report-card').forEach(card => {
  card.addEventListener('click', function() {
    const subject = this.dataset.subject;
    const description = this.dataset.description;
    const status = this.dataset.status;
    const category = this.dataset.category;
    const date = this.dataset.date;
    const evidence = this.dataset.evidence;
    const suggestion = this.dataset.suggestion;
    const solution = this.dataset.solution;

    document.getElementById('modalSubject').textContent = subject;
    document.getElementById('modalDescription').textContent = description;
    document.getElementById('modalStatus').textContent = status;
    document.getElementById('modalCategory').textContent = category;
    document.getElementById('modalDate').textContent = date;

    // Display suggestion if exists
    const suggestionDiv = document.getElementById('modalSuggestion');
    if (suggestion) {
      suggestionDiv.innerHTML = `<p style="font-size: 14px; color: #003f66; font-style: italic; padding: 10px; background: rgba(0, 63, 102, 0.05); border-radius: 6px; border-left: 4px solid #003f66;"><strong>Your Suggestion:</strong> ${suggestion}</p>`;
    } else {
      suggestionDiv.innerHTML = '';
    }

    // Display admin solution if exists
    const solutionDiv = document.getElementById('modalSolution');
    if (solution) {
      solutionDiv.innerHTML = `<p style="font-size: 14px; color: #003f66; font-weight: bold; padding: 12px; background: rgba(0, 63, 102, 0.1); border-radius: 6px; border-left: 4px solid #003f66;"><strong>Admin Response:</strong> ${solution}</p>`;
    } else {
      solutionDiv.innerHTML = '';
    }

    // Display evidence
    const preview = document.getElementById('modalEvidence');
    if (evidence) {
      if (evidence.match(/\.(jpg|jpeg|png|gif)$/i)) {
        preview.innerHTML = `<img src="${evidence}" alt="Evidence Image" style="max-width:100%; border-radius:8px; margin-top: 15px;">`;
      } else {
        preview.innerHTML = `<a href="${evidence}" target="_blank" style="color: #003f66; text-decoration: underline; display: inline-block; margin-top: 15px;">View Attached File</a>`;
      }
    } else {
      preview.innerHTML = '<p style="color: #999; margin-top: 15px; font-style: italic;">No evidence attached</p>';
    }

    modal.style.display = 'flex';
  });
});

// 🔵 Filter logic
filterOptions.addEventListener('change', () => {
  const value = filterOptions.value;

  if (value === 'Academic' || value === 'Non-Academic') {
    activeFilters.category = value;
  } else {
    activeFilters.status = value;
  }

  renderTags();
  applyFilters();

  if (activeFilters.category && activeFilters.status) {
    filterOptions.style.display = 'none';
  }

  filterOptions.selectedIndex = 0;
});

function renderTags() {
  selectedFilters.innerHTML = '';

  Object.entries(activeFilters).forEach(([type, value]) => {
    if (value) {
      const tag = document.createElement('div');
      tag.className = 'tag';
      tag.innerHTML = `${value} <button data-type="${type}">&times;</button>`;
      selectedFilters.appendChild(tag);
    }
  });

  document.querySelectorAll('.tag button').forEach(btn => {
    btn.addEventListener('click', () => {
      const type = btn.dataset.type;
      activeFilters[type] = null;
      renderTags();
      applyFilters();
      filterOptions.style.display = 'block';
    });
  });
}

function applyFilters() {
  let visibleCount = 0;
  const cards = document.querySelectorAll('.report-card');

  cards.forEach(card => {
    const matchCategory = !activeFilters.category || card.dataset.category === activeFilters.category;
    const matchStatus = !activeFilters.status || card.dataset.status === activeFilters.status;
    const isVisible = matchCategory && matchStatus;
    card.style.display = isVisible ? 'block' : 'none';
    if (isVisible) visibleCount++;
  });

  const existingMessage = document.querySelector('.filter-empty-message');
  if (visibleCount === 0 && cards.length > 0) {
    if (!existingMessage) {
      const message = document.createElement('div');
      message.className = 'filter-empty-message';
      message.innerHTML = '<div style="background-color: #fbf6d4; padding: 30px; border-radius: 12px; box-shadow: 0 3px 10px rgba(0,0,0,0.2); text-align: center; color: #003f66; margin-top: 20px;">No reports match the selected filters.</div>';
      reportList.appendChild(message);
    }
  } else {
    if (existingMessage) {
      existingMessage.remove();
    }
  }
}

// 🔴 Modal close logic
closeBtn.addEventListener('click', () => {
  modal.style.display = 'none';
});

window.addEventListener('click', (event) => {
  if (event.target === modal) {
    modal.style.display = 'none';
  }
});
</script>
<script src="logout.js"></script>
</body>
</html>