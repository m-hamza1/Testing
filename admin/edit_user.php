<?php
session_start();
include '../config.php';

// --- Access Control ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../index.php");
  exit;
}

// --- Redirect if ID not provided ---
if (!isset($_GET['id'])) {
  header("Location: user-list.php");
  exit;
}

$user_id = intval($_GET['id']);
$message = '';

// --- Fetch all available forms ---
$forms = [];
$result = $conn->query("SELECT id, title FROM forms ORDER BY id DESC");
if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $forms[] = $row;
  }
}

// --- Fetch existing user data ---
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
  header("Location: user-list.php");
  exit;
}

// --- Handle Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username']);
  $email = trim($_POST['email']);
  $role = $_POST['role'];
  $form_id = !empty($_POST['form_id']) ? intval($_POST['form_id']) : null;
  $password = trim($_POST['password']);

  // Check if email already exists for another user
  $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
  $stmt->bind_param("si", $email, $user_id);
  $stmt->execute();
  $stmt->store_result();

  if ($stmt->num_rows > 0) {
    $message = "Email already exists!";
  } else {
    // --- Update user data ---
    if (!empty($password)) {
      $hashed = password_hash($password, PASSWORD_BCRYPT);
      $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, password = ?, role = ?, form_id = ? WHERE id = ?");
      $stmt->bind_param("ssssii", $username, $email, $hashed, $role, $form_id, $user_id);
    } else {
      $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, role = ?, form_id = ? WHERE id = ?");
      $stmt->bind_param("sssii", $username, $email, $role, $form_id, $user_id);
    }

    if ($stmt->execute()) {
      $message = "User updated successfully!";

      // Form assignment updated in users table
      // User will access original form design directly from forms table

      // Refresh updated user data
      $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
      $stmt->bind_param("i", $user_id);
      $stmt->execute();
      $user = $stmt->get_result()->fetch_assoc();
      $stmt->close();
    } else {
      $message = "Error updating user: " . $stmt->error;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit User - PMEX Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css" />
</head>
<body>
<div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main-content">
    <header class="topbar">
      <div class="left">
        <h1>Edit User</h1>
      </div>
      <div class="right">
        <div class="user-menu">
          <img src="https://i.pravatar.cc/40?u=<?= urlencode($_SESSION['username'] ?? 'user'); ?>" alt="User" class="user-avatar">
          <div class="dropdown">
            <button id="dropdownBtn"><?= htmlspecialchars($_SESSION['username'] ?? 'User'); ?> ▼</button>
            <ul id="dropdownMenu" class="dropdown-menu">
              <li><a href="logout.php">Logout</a></li>
            </ul>
          </div>
        </div>
      </div>
    </header>

    <section class="content-area create-user-wrapper">
      <div class="create-user-card">
        <h2>Edit User</h2>

        <?php if ($message): ?>
          <div class="message <?= strpos($message, 'successfully') !== false ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message) ?>
          </div>
        <?php endif; ?>

        <form method="POST">
          <div class="field">
            <label>Username</label>
            <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
          </div>

          <div class="field">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
          </div>

          <div class="field password-toggle">
            <label>New Password (leave empty to keep current)</label>
            <input type="password" id="password" name="password">
            <button type="button" class="toggle-btn" onclick="togglePassword()">Show</button>
          </div>

          <div class="field">
            <label>Role</label>
            <select name="role" required>
              <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>User</option>
              <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
          </div>

          <div class="field">
            <label>Assign Form</label>
            <select name="form_id">
              <option value="">— Select a form —</option>
              <?php foreach($forms as $form): ?>
                <option value="<?= $form['id']; ?>" <?= ($user['form_id'] == $form['id']) ? 'selected' : ''; ?>>
                  <?= htmlspecialchars($form['title']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <button type="submit" class="btn-primary">Update User</button>
          <a href="user-list.php" class="btn-secondary" style="margin-left:10px;">Back to List</a>
        </form>
      </div>
    </section>
  </main>
</div>

<script>
function togglePassword() {
  const pass = document.getElementById('password');
  const btn = event.target;
  if (pass.type === 'password') {
    pass.type = 'text';
    btn.textContent = 'Hide';
  } else {
    pass.type = 'password';
    btn.textContent = 'Show';
  }
}
</script>

<script src="../assets/js/admin.js"></script>
</body>
</html>
