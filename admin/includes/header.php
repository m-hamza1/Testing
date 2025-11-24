<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
?>

<header class="topbar">
  <div class="left">
    <h1>Welcome, <?= htmlspecialchars($_SESSION['username'] ?? 'User'); ?></h1>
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
