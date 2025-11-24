<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../index.php");
  exit;
}

// Handle deletion
if (isset($_GET['delete'])) {
  $id = intval($_GET['delete']);
  $conn->query("DELETE FROM users WHERE id = $id");
  header("Location: user-list.php");
  exit;
}

// Handle search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sql = "SELECT * FROM users";
if ($search !== '') {
  $searchLike = "%$search%";
  $stmt = $conn->prepare("SELECT * FROM users WHERE username LIKE ? OR email LIKE ?");
  $stmt->bind_param("ss", $searchLike, $searchLike);
  $stmt->execute();
  $result = $stmt->get_result();
} else {
  $result = $conn->query($sql);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User List - PMEX Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css" />
</head>
<body>
<div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main-content">
    <header class="topbar">
      <div class="left">
        <h1>User List</h1>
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

    <section class="content-area user-list-wrapper">
      <div class="search-bar">
        <form method="GET" action="">
          <input type="text" name="search" placeholder="Search by username or email..." value="<?= htmlspecialchars($search) ?>">
        </form>
        <a href="create_user.php" class="btn-edit">+ Add New User</a>
      </div>

      <table class="user-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Email</th>
            <th>Role</th>
            <th>Created At</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if ($result->num_rows > 0): ?>
          <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
              <td><?= $row['id'] ?></td>
              <td><?= htmlspecialchars($row['username']) ?></td>
              <td><?= htmlspecialchars($row['email']) ?></td>
              <td><?= htmlspecialchars($row['role']) ?></td>
              <td><?= htmlspecialchars($row['created_at']) ?></td>
              <td class="actions">
                <a href="edit_user.php?id=<?= $row['id'] ?>" class="btn-edit">Edit</a>
                <a href="user-list.php?delete=<?= $row['id'] ?>" class="btn-delete" onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="6" style="text-align:center;color:#aaa;">No users found</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </section>
  </main>
</div>

<script src="../assets/js/admin.js"></script>
</body>
</html>
