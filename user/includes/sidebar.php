<!-- user/includes/sidebar.php -->
<aside class="sidebar">
  <div class="sidebar-header">
    <div class="logo">PMEX</div>
    <h2 class="app-title">User Panel</h2>
  </div>

  <nav class="menu">
    <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
    <a href="entries.php" class="<?= basename($_SERVER['PHP_SELF']) === 'entries.php' ? 'active' : '' ?>">Entries</a>
    <a href="settings.php" class="<?= basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : '' ?>">Settings</a>
  </nav>

  <div class="logout-bottom">
    <a href="logout.php">Logout</a>
  </div>
</aside>
