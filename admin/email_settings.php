<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../index.php");
  exit;
}

$message = '';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $admin_email = trim($_POST['admin_email']);
    $from_email = trim($_POST['from_email']);
    $from_name = trim($_POST['from_name']);
    $smtp_host = trim($_POST['smtp_host']);
    $smtp_port = intval($_POST['smtp_port']);
    $smtp_user = trim($_POST['smtp_user']);
    $smtp_pass = trim($_POST['smtp_pass']);
    $smtp_secure = trim($_POST['smtp_secure']);

    // Update settings (assuming single row)
    $stmt = $conn->prepare("UPDATE email_settings SET admin_email=?, from_email=?, from_name=?, smtp_host=?, smtp_port=?, smtp_user=?, smtp_pass=?, smtp_secure=? WHERE id=1");
    if (!$stmt) {
        // Try insert if update fails (e.g. empty table)
         $stmt = $conn->prepare("INSERT INTO email_settings (admin_email, from_email, from_name, smtp_host, smtp_port, smtp_user, smtp_pass, smtp_secure) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    }
    
    $stmt->bind_param("ssssisss", $admin_email, $from_email, $from_name, $smtp_host, $smtp_port, $smtp_user, $smtp_pass, $smtp_secure);
    
    if ($stmt->execute()) {
        $message = "<div class='message success'>Settings updated successfully!</div>";
    } else {
        $message = "<div class='message error'>Error updating settings: " . $conn->error . "</div>";
    }
}

// Fetch current settings
$settings = [];
$res = $conn->query("SELECT * FROM email_settings LIMIT 1");
if ($res && $row = $res->fetch_assoc()) {
    $settings = $row;
} else {
    // Defaults
    $settings = [
        'admin_email' => 'admin@example.com',
        'from_email' => 'noreply@example.com',
        'from_name' => 'eForms System',
        'smtp_host' => '',
        'smtp_port' => 587,
        'smtp_user' => '',
        'smtp_pass' => '',
        'smtp_secure' => 'tls'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Email Settings - PMEX eForms Suite</title>
  <link rel="stylesheet" href="../assets/css/admin.css" />
  <style>
      /* Page specific overrides if needed, but trying to stick to admin.css */
      .settings-container {
          max-width: 800px;
          margin: 0 auto;
      }
      .section-divider {
          margin: 30px 0 20px;
          border-bottom: 1px solid rgba(255,255,255,0.1);
          padding-bottom: 10px;
          color: #99CD34;
          font-size: 1.1rem;
          font-weight: 600;
      }
      .help-text {
          font-size: 0.85rem;
          color: rgba(255,255,255,0.5);
          margin-top: 5px;
      }
  </style>
</head>
<body>
<div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main-content">
    <?php include 'includes/header.php'; ?>

    <section class="content-area">
      <div class="settings-container">
          <h2 style="margin-bottom: 20px; font-size: 1.5rem;">Email Notification Settings</h2>
          
          <?= $message ?>

          <div class="glossy-card" style="margin: 0; padding: 30px;">
            <form method="POST">
                <div class="section-divider" style="margin-top: 0;">General Settings</div>
                
                <div class="field">
                    <label>Admin Email (Receiver)</label>
                    <input type="email" name="admin_email" value="<?= htmlspecialchars($settings['admin_email']) ?>" required>
                    <div class="help-text">All activity notifications will be sent to this email.</div>
                </div>
                
                <div class="field">
                    <label>From Email (Sender)</label>
                    <input type="email" name="from_email" value="<?= htmlspecialchars($settings['from_email']) ?>" required>
                </div>
                
                <div class="field">
                    <label>From Name</label>
                    <input type="text" name="from_name" value="<?= htmlspecialchars($settings['from_name']) ?>" required>
                </div>

                <div class="section-divider">SMTP Settings (Optional)</div>
                <p style="font-size: 0.9em; color: rgba(255,255,255,0.6); margin-bottom: 20px;">
                    Leave these blank to use the server's default mail function (PHP mail). 
                    Configure these if you want to use a specific SMTP server (e.g., Gmail, Outlook).
                </p>

                <div class="field">
                    <label>SMTP Host</label>
                    <input type="text" name="smtp_host" value="<?= htmlspecialchars($settings['smtp_host']) ?>" placeholder="e.g. smtp.gmail.com">
                </div>

                <div class="field">
                    <label>SMTP Port</label>
                    <input type="number" name="smtp_port" value="<?= htmlspecialchars($settings['smtp_port']) ?>" placeholder="e.g. 587">
                </div>

                <div class="field">
                    <label>SMTP Username</label>
                    <input type="text" name="smtp_user" value="<?= htmlspecialchars($settings['smtp_user']) ?>">
                </div>

                <div class="field">
                    <label>SMTP Password</label>
                    <input type="password" name="smtp_pass" value="<?= htmlspecialchars($settings['smtp_pass']) ?>">
                </div>

                <div class="field">
                    <label>Encryption</label>
                    <select name="smtp_secure">
                        <option value="tls" <?= $settings['smtp_secure'] === 'tls' ? 'selected' : '' ?>>TLS</option>
                        <option value="ssl" <?= $settings['smtp_secure'] === 'ssl' ? 'selected' : '' ?>>SSL</option>
                        <option value="none" <?= $settings['smtp_secure'] === 'none' ? 'selected' : '' ?>>None</option>
                    </select>
                </div>

                <div style="margin-top: 30px;">
                    <button type="submit" class="btn-primary">Save Settings</button>
                </div>
            </form>
          </div>
      </div>
    </section>
  </main>
</div>

<script src="../assets/js/admin.js"></script>
</body>
</html>
