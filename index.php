<?php
session_start();
include 'config.php'; // DB connection include

$year = date('Y');
$error = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = trim($_POST['username']);
  $password = trim($_POST['password']);

  if ($username === '' || $password === '') {
    $error = "Please enter both username and password.";
  } else {
    // Fetch user from DB
    $sql = "SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
      $user = $result->fetch_assoc();

      if (password_verify($password, $user['password'])) {
        // Login success — set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        // Send Login Notification
        include_once 'includes/EmailHelper.php';
        $subject = "User Login Notification";
        $body = "<p>User <strong>" . htmlspecialchars($user['username']) . "</strong> (ID: " . $user['id'] . ") has logged in.</p>";
        $body .= "<p>Time: " . date('Y-m-d H:i:s') . "</p>";
        // Suppress errors to avoid breaking login flow
        @EmailHelper::sendNotification($subject, $body);

        // Redirect by role
        if ($user['role'] === 'admin') {
          header("Location: admin/dashboard.php");
        } else {
          header("Location: user/dashboard.php");
        }
        exit;
      } else {
        $error = "Invalid password!";
      }
    } else {
      $error = "User not found!";
    }
  }

  // Store error in session for reload display
  $_SESSION['error'] = $error;
  header("Location: index.php");
  exit;
}
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>PMEX eForms Suite - Sign In</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <main>
    <section class="glossy-card" role="main">
      <div class="logo-box">
        <div class="logo">PMEX</div>
        <h1 class="app-title">eForms Suite</h1>
      </div>

      <?php if (!empty($_SESSION['error'])): ?>
        <div class="error-box">
          <?php 
            echo htmlspecialchars($_SESSION['error']); 
            unset($_SESSION['error']); 
          ?>
        </div>
      <?php endif; ?>

      <form id="loginForm" method="post" action="">
        <div class="field">
          <label for="username">Email or Username</label>
          <input id="username" name="username" type="text" placeholder="you@domain.com or username" required />
        </div>

        <div class="field">
          <label for="password">Password</label>
          <div class="password-container">
            <input id="password" name="password" type="password" placeholder="Your password" required />
            <span id="toggleBtn" class="show-icon">Show</span>
          </div>
        </div>

        <div class="forgot">
          <span id="forgotLink" class="link">Forgot Password?</span>
        </div>

        <div class="actions">
          <button class="btn-primary" type="submit">Sign In</button>
        </div>

        <div class="divider"></div>
        <div class="copyright">
          <p>© <?php echo $year; ?> PMEX eForms Suite. All rights reserved.</p>
        </div>
      </form>
    </section>
  </main>

  <!-- Forgot Password Modal -->
  <div id="pwdModal" class="modal">
    <div class="modal-card">
      <h3>Reset Password</h3>
      <p class="small">Enter your email to receive a reset link.</p>
      <form id="resetForm">
        <label for="resetEmail">Email</label>
        <input id="resetEmail" type="email" placeholder="your@email.com" required />
        <div class="modal-actions">
          <button type="button" class="link" id="cancelModal">Cancel</button>
          <button class="btn-primary" type="submit">Send Reset Link</button>
        </div>
      </form>
    </div>
  </div>

  <script src="assets/js/script.js"></script>
</body>
</html>
