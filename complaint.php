<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>VoiceIT | Submit a Complaint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Candal&family=Rammetto+One&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/complaint.css">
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

  <main class="complaint">
  <header class="page-header">
    <div class="intro">
      <h1>SUBMIT YOUR COMPLAINT</h1>
      <p>Let us know what went wrong—we’re here to listen and help resolve it.</p>
    </div>
  </header>

  <div class="form-columns">
    <section class="form-section">
      <form class="complaint-form" method="POST" action="submit_complaint.php">
        <h2>WE ARE HAPPY TO HELP!</h2>
        <p>Please fill out the form below so we can understand and address your concern.</p>

        <input type="text" name="subject" placeholder="Subject" required>
        <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>

        <select name="category" required>
          <option value="" disabled selected>Category</option>
          <option value="Academic">Academic</option>
          <option value="Non-Academic">Non-Academic</option>
        </select>

        <textarea name="description" placeholder="Type here" rows="5" required></textarea>
        <textarea name="solution" placeholder="How do we solve the issue?" rows="5" required></textarea>

        <button type="submit">Submit Report</button>
      </form>
    </section>

    <section class="evidence-section">
  <form class="evidence-form" method="POST" action="upload_evidence.php" enctype="multipart/form-data">
    <h2>UPLOAD EVIDENCE (OPTIONAL)</h2>
    <p>If you have supporting files, you may upload them here to help us better understand your concern.</p>

    <input type="file" id="evidenceInput" name="evidence" accept=".jpg,.jpeg,.png,.pdf,.docx">
    <div id="filePreview" class="file-preview" style="display: none;">
      <span id="fileName"></span>
      <a id="fileView" href="#" target="_blank">View</a>
      <button type="button" id="removeFile">×</button>
    </div>

    <label class="checkbox-group">
      <input type="checkbox" name="terms" required>
      <span>I agree to the <strong>Terms and Conditions</strong>.</span>
    </label>

    <label class="checkbox-group">
      <input type="checkbox" name="agreement" required>
      <span>I confirm that the uploaded file is accurate and relevant to my report.</span>
    </label>
  </form>
</section>
  </div>
</main>
<script>
  const submitBtn = document.querySelector('.complaint-form button[type="submit"]');
  const termsCheckbox = document.querySelector('input[name="terms"]');
  const agreementCheckbox = document.querySelector('input[name="agreement"]');

  submitBtn.addEventListener('click', function () {
  if (!termsCheckbox.checked || !agreementCheckbox.checked) {
    const popup = document.createElement('div');
    popup.className = 'popup-warning';
    popup.textContent = 'Please check both confirmation boxes before submitting your report.';
    document.body.appendChild(popup);

    setTimeout(() => {
      popup.remove();
    }, 4000);
    return;
  }

  document.querySelector('.complaint-form').submit();
});

    const form = document.querySelector('.complaint-form');
    const formData = new FormData(form);
    
    const subject = formData.get('subject') || 'No Subject';
    const description = formData.get('description') || 'No Description';
    const solution = formData.get('solution') || 'No Solution Provided';
    const category = formData.get('category') || 'Academic';
    
    let evidenceSrc = null;
    const fileInput = document.getElementById('evidenceInput');
    if (fileInput.files[0]) {
      evidenceSrc = URL.createObjectURL(fileInput.files[0]);
    }

    const newReport = {
      id: Date.now(), 
      subject: subject,
      description: description,
      solution: solution,
      category: category,
      status: 'Submitted', 
      evidence: evidenceSrc,
      date: new Date().toISOString(),
      dateFormatted: new Date().toLocaleDateString()
    };

    let reports = JSON.parse(localStorage.getItem('userReports')) || [];
    reports.push(newReport);
    localStorage.setItem('userReports', JSON.stringify(reports));

    fetch('record_reports.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(reports)
  });

    let statusCounts = JSON.parse(localStorage.getItem('statusCounts')) || {
      Submitted: 0,
      pending: 0,
      resolved: 0,
      declined: 0
    };
    statusCounts.Submitted++;
    localStorage.setItem('statusCounts', JSON.stringify(statusCounts));

    // Show success message
    const successPopup = document.createElement('div');
    successPopup.className = 'popup-warning';
    successPopup.style.backgroundColor = '#74ce77ff';
    successPopup.textContent = 'Report submitted successfully!';
    document.body.appendChild(successPopup);

    setTimeout(() => {
      successPopup.remove();
    }, 3000);

    // Reset form
    form.reset();
    const filePreview = document.getElementById('filePreview');
    if (filePreview) {
      filePreview.style.display = 'none';
    }
  });

  const evidenceInput = document.getElementById('evidenceInput');
  const filePreview = document.getElementById('filePreview');
  const fileName = document.getElementById('fileName');
  const fileView = document.getElementById('fileView');
  const removeFile = document.getElementById('removeFile');

  evidenceInput.addEventListener('change', function () {
    const file = this.files[0];
    if (file) {
      fileName.textContent = file.name;
      fileView.href = URL.createObjectURL(file);
      filePreview.style.display = 'flex';
    } else {
      filePreview.style.display = 'none';
    }
  });

  removeFile.addEventListener('click', function () {
    evidenceInput.value = '';
    filePreview.style.display = 'none';
    fileView.href = '#';
    fileName.textContent = '';
  });
</script>
<script src="logout.js"></script>
</body>
</html>