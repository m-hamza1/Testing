<!-- admin/includes/sidebar.php -->
<aside class="sidebar">
  <div class="sidebar-header">
    <div class="logo">PMEX</div>
    <h2 class="app-title">Admin Panel</h2>
  </div>

  <nav class="menu">
    <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
    <a href="user-list.php" class="<?= basename($_SERVER['PHP_SELF']) === 'user-list.php' ? 'active' : '' ?>">Users</a>
    <a href="forms-list.php" class="<?= basename($_SERVER['PHP_SELF']) === 'forms-list.php' ? 'active' : '' ?>">Forms</a>
    <a href="email_settings.php" class="<?= basename($_SERVER['PHP_SELF']) === 'email_settings.php' ? 'active' : '' ?>">Email Settings</a>
  </nav>

  <div class="logout-bottom">
    <a href="logout.php">Logout</a>
  </div>
</aside>
