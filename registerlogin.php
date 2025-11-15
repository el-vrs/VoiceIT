<?php
session_start();
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// DB connection
$conn = new mysqli("localhost", "u967494580_Voiceit", "8d#Sfk@Ib", "u967494580_Voiceit");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- PHPMailer Function ---
function sendResetEmail($email, $token) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'voiceitsystem@gmail.com';
        $mail->Password = 'tynapwekdceblrvy';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('voiceitsystem@gmail.com', 'VoiceIT Support');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'VoiceIT Password Reset Request';
        $mail->Body = "
            <h2>Password Reset Request</h2>
            <p>Click below to reset your password:</p>
            <a href='http://localhost/voiceit/reset_password.php?token=$token'>Reset Password</a>
            <p>This link expires in 1 hour.</p>
        ";
        $mail->AltBody = "Reset your password: http://localhost/voiceit/reset_password.php?token=$token";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

// --- FORM HANDLING ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action_type'] ?? '';

    // --- STUDENT REGISTRATION ---
    if ($action === 'register') {
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        $email = trim($_POST['email']);
        $name = trim($_POST['name']);
        $student_number = trim($_POST['student-number']);

        if (!$username || !$password || !$email || !$name || !$student_number) {
            echo "❌ All fields are required.";
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo "❌ Invalid email format.";
            exit;
        }

        $check = $conn->prepare("SELECT * FROM users WHERE username=? OR email=? OR student_number=?");
        $check->bind_param("sss", $username, $email, $student_number);
        $check->execute();
        $result = $check->get_result();
        if ($result->num_rows > 0) {
            echo "❌ Account already exists.";
            exit;
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $insert = $conn->prepare("INSERT INTO users (student_number, username, password, email, full_name) VALUES (?, ?, ?, ?, ?)");
        $insert->bind_param("sssss", $student_number, $username, $hashed, $email, $name);
        if ($insert->execute()) {
            echo "✅ Registration successful.";
        } else {
            echo "❌ Error: " . $insert->error;
        }
        exit;
    }

    // --- STUDENT LOGIN ---
    if ($action === 'student_login') {
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);

        $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['student_number'] = $user['student_number'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                echo "✅ Login successful. Welcome, " . htmlspecialchars($user['full_name']) . "!";
            } else {
                echo "❌ Invalid password.";
            }
        } else {
            echo "❌ No account found.";
        }
        exit;
    }

    // --- ADMIN LOGIN ---
    if ($action === 'admin_login') {
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);

        $stmt = $conn->prepare("SELECT * FROM admins WHERE username=?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($admin = $result->fetch_assoc()) {
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['username'];
               echo "✅ Admin login successful.";
              exit();
            } else {
                echo "❌ Invalid admin password.";
            }
        } else {
            echo "❌ Admin account not found.";
        }
        exit;
    }

    // --- FORGOT PASSWORD ---
    if ($action === 'forgot_password') {
        $email = trim($_POST['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo "❌ Invalid email.";
            exit;
        }

        $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            echo "✅ If account exists, reset link sent.";
            exit;
        }

        $token = bin2hex(random_bytes(32));
        $expiry = date("Y-m-d H:i:s", time() + 3600);
        $update = $conn->prepare("UPDATE users SET reset_token=?, token_expiry=? WHERE email=?");
        $update->bind_param("sss", $token, $expiry, $email);
        if ($update->execute() && sendResetEmail($email, $token)) {
            echo "✅ Reset link sent. Check your inbox.";
        } else {
            echo "❌ Failed to send reset link.";
        }
        exit;
    }

    $conn->close();
    exit;
}

//REGISTER AND LOGIN FORM
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Candal&family=Rammetto+One&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/register.css">
  <title>VoiceIT | Register</title>
</head>
<body>
  <div class="container" id="container">
    <div class="welcome-section">
      <h1>Welcome to VoiceIT!</h1>
      <p>Speak up and be heard! Join the movement to shape a better school experience.</p>
      <button class="toggle-btn" onclick="toggleMode()">Already have an account? Log In</button>
    </div>

    <div class="form-box">
      <div class="form-content">
        <div id="message-container"></div>

        <!-- Student Registration -->
        <div id="register-form">
          <h2>Create Account</h2>
          <p>Fill in to register</p>
          <form id="reg-form" method="POST">
            <input type="hidden" name="action_type" value="register">
            <div class="form-group">
              <label for="reg-email">Email</label>
              <input type="email" id="reg-email" name="email" required>
            </div>
            <div class="form-group">
              <label for="reg-name">Name</label>
              <input type="text" id="reg-name" name="name" required>
            </div>
            <div class="form-group">
              <label for="reg-student-number">Student Number</label>
              <input type="text" id="reg-student-number" name="student-number" required>
            </div>
            <div class="form-group">
              <label for="reg-username">Username</label>
              <input type="text" id="reg-username" name="username" required>
            </div>
            <div class="form-group">
              <label for="reg-password">Password</label>
              <input type="password" id="reg-password" name="password" required>
            </div>
            <button type="submit" class="submit-btn">Create Account</button>
          </form>
        </div>

        <!-- Student Login -->
        <div id="login-form" style="display: none;">
          <h2>Welcome Back</h2>
          <p>Log in to your account</p>
          <form id="log-form" method="POST">
            <input type="hidden" name="action_type" value="student_login">
            <div class="form-group">
              <label for="login-username">Username</label>
              <input type="text" id="login-username" name="username" required>
            </div>
            <div class="form-group">
              <label for="login-password">Password</label>
              <input type="password" id="login-password" name="password" required>
            </div>
            <button type="submit" class="submit-btn">Log In</button>
            <p class="forgot-link" onclick="showForgotPasswordForm()">Forgot Password?</p>
            <p class="forgot-link" onclick="showAdminLoginForm()">Login as Admin</p>
          </form>
        </div>

        <!-- Forgot Password -->
        <div id="forgot-password-form" style="display: none;">
          <h2>Reset Password</h2>
          <p>Enter your email to receive a password reset link.</p>
          <form id="forgot-form" method="POST">
            <input type="hidden" name="action_type" value="forgot_password">
            <div class="form-group">
              <label for="forgot-email">Email</label>
              <input type="email" id="forgot-email" name="email" required>
            </div>
            <button type="submit" class="submit-btn">Send Reset Link</button>
            <p class="forgot-link" onclick="showLoginForm()">Back to Login</p>
          </form>
        </div>

       <!-- Admin Login -->
        <div id="admin-login-form" style="display: none;">
          <h2>Admin Login</h2>
          <p>Enter your admin credentials</p>
          <form id="admin-form" method="POST" action="registerlogin.php">
            <input type="hidden" name="action_type" value="admin_login">
            <div class="form-group">
              <label for="admin-username">Username</label>
              <input type="text" id="admin-username" name="username" required>
            </div>
            <div class="form-group">
              <label for="admin-password">Password</label>
              <input type="password" id="admin-password" name="password" required>
            </div>
            <button type="submit" class="submit-btn">Login as Admin</button>
            <p class="forgot-link" onclick="showLoginForm()">Back to User Login</p>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
    const regForm = document.getElementById('reg-form');
    const logForm = document.getElementById('log-form');
    const forgotForm = document.getElementById('forgot-form');
    const adminForm = document.getElementById('admin-form');

    const messageContainer = document.getElementById('message-container');
    const container = document.getElementById('container');

    const registerFormDiv = document.getElementById('register-form');
    const loginFormDiv = document.getElementById('login-form');
    const forgotFormDiv = document.getElementById('forgot-password-form');
    const adminFormDiv = document.getElementById('admin-login-form');
    const welcomeBtn = document.querySelector('.toggle-btn');

    function displayMessage(message, type) {
      const messageDiv = document.createElement('div');
      messageDiv.className = `message ${type}-message`;
      messageDiv.textContent = message.replace(/(\u2705|\u274C)/g, '').trim();
      messageContainer.innerHTML = '';
      messageContainer.appendChild(messageDiv);
    }

    regForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      formData.append('action_type', 'register');
      fetch('registerlogin.php', { method: 'POST', body: formData })
        .then(response => response.text()).then(text => {
          const type = text.includes("✅") ? 'success' : 'error';
          displayMessage(text, type);
          if (type === 'success') { regForm.reset(); }
        }).catch(error => {
          console.error('Error:', error);
          displayMessage('An unexpected error occurred.', 'error');
        });
    });

    logForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      formData.append('action_type', 'student_login');
      fetch('registerlogin.php', { method: 'POST', body: formData })
        .then(response => response.text()).then(text => {
          const type = text.includes("✅") ? 'success' : 'error';
          displayMessage(text, type);
          if (type === 'success') {
            setTimeout(() => {
              window.location.href = 'userdashboard.php';
            }, 1500);
          }
        }).catch(error => {
          console.error('Error:', error);
          displayMessage('An unexpected error occurred.', 'error');
        });
    });

    forgotForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      formData.append('action_type', 'forgot_password');
      fetch('registerlogin.php', { method: 'POST', body: formData })
        .then(response => response.text()).then(text => {
          const type = text.includes("✅") ? 'success' : 'error';
          displayMessage(text, type);
          if (type === 'success') { forgotForm.reset(); }
        }).catch(error => {
          console.error('Error:', error);
          displayMessage('An unexpected error occurred.', 'error');
        });
    });

    adminForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      formData.append('action_type', 'admin_login');
      fetch('registerlogin.php', { method: 'POST', body: formData })
        .then(response => response.text()).then(text => {
          const type = text.includes("✅") ? 'success' : 'error';
          displayMessage(text, type);
          if (type === 'success') {
            setTimeout(() => {
              window.location.href = 'admindashboard.php';
            }, 1500);
          }
        }).catch(error => {
          console.error('Error:', error);
          displayMessage('An unexpected error occurred.', 'error');
        });
    });

        let isLoginMode = false;

    function toggleMode() {
      isLoginMode = !isLoginMode;
      messageContainer.innerHTML = '';

      if (isLoginMode) {
        container.classList.add('login-mode');
        registerFormDiv.style.display = 'none';
        loginFormDiv.style.display = 'block';
        forgotFormDiv.style.display = 'none';
        adminFormDiv.style.display = 'none';
        welcomeBtn.textContent = 'Need an account? Register';
      } else {
        container.classList.remove('login-mode');
        registerFormDiv.style.display = 'block';
        loginFormDiv.style.display = 'none';
        forgotFormDiv.style.display = 'none';
        adminFormDiv.style.display = 'none';
        welcomeBtn.textContent = 'Already have an account? Sign In';
      }
    }

    function showForgotPasswordForm() {
      messageContainer.innerHTML = '';
      registerFormDiv.style.display = 'none';
      loginFormDiv.style.display = 'none';
      forgotFormDiv.style.display = 'block';
      adminFormDiv.style.display = 'none';
      container.classList.add('login-mode');
    }

    function showLoginForm() {
      messageContainer.innerHTML = '';
      registerFormDiv.style.display = 'none';
      loginFormDiv.style.display = 'block';
      forgotFormDiv.style.display = 'none';
      adminFormDiv.style.display = 'none';
      container.classList.add('login-mode');
    }

    function showAdminLoginForm() {
      messageContainer.innerHTML = '';
      registerFormDiv.style.display = 'none';
      loginFormDiv.style.display = 'none';
      forgotFormDiv.style.display = 'none';
      adminFormDiv.style.display = 'block';
      container.classList.add('login-mode');
    }
  </script>
</body>
</html>