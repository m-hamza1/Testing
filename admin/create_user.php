<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../index.php");
  exit;
}

// fetch forms
$forms = [];
$result = $conn->query("SELECT id, title, form_json FROM forms ORDER BY id DESC");
if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $forms[] = $row;
  }
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username']);
  $email = trim($_POST['email']);
  $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
  $role = $_POST['role'];
  $form_id = !empty($_POST['form_id']) ? intval($_POST['form_id']) : null;

  // check if email already exists
  $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $stmt->store_result();

  if ($stmt->num_rows > 0) {
    $message = "Email already exists!";
  } else {
    // create user
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, form_id, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("ssssi", $username, $email, $password, $role, $form_id);
    if ($stmt->execute()) {
      $user_id = $stmt->insert_id;
      $message = "User created successfully!";

      // Form is assigned via form_id in users table
      // No need to create separate copies in user_forms table
      // User will access the original form design directly
    } else {
      $message = "Error: " . $stmt->error;
    }
  }
  $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Create User - PMEX Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css" />
</head>
<body>
<div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main-content">
    <header class="topbar">
      <div class="left">
        <h1>Create New User</h1>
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
        <h2>Add New User</h2>

        <?php if ($message): ?>
          <div class="message <?= strpos($message, 'successfully') !== false ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message) ?>
          </div>
        <?php endif; ?>

        <form method="POST">
          <div class="field">
            <label>Username</label>
            <input type="text" name="username" required>
          </div>

          <div class="field">
            <label>Email</label>
            <input type="email" name="email" required>
          </div>

          <div class="field password-toggle">
            <label>Password</label>
            <input type="password" id="password" name="password" required>
            <button type="button" class="toggle-btn" onclick="togglePassword()">Show</button>
          </div>

          <div class="field">
            <label>Role</label>
            <select name="role" required>
              <option value="user">User</option>
              <option value="admin">Admin</option>
            </select>
          </div>

          <div class="field">
            <label>Assign Form</label>
            <select name="form_id">
              <option value="">— Select a form —</option>
              <?php foreach($forms as $form): ?>
                <option value="<?= $form['id']; ?>"><?= htmlspecialchars($form['title']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <button type="submit" class="btn-primary">Create User</button>
        </form>
      </div>
    </section>
  </main>
</div>

<script src="../assets/js/admin.js"></script>
</body>
</html>
