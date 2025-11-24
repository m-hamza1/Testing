<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
  header("Location: ../index.php");
  exit;
}

$user_id = $_SESSION['user_id'];
 

// Get assigned form info
$assigned_form = null;
$stmt = $conn->prepare("
  SELECT f.id, f.title, f.form_json, u.username
  FROM forms f
  INNER JOIN users u ON u.form_id = f.id
  WHERE u.id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$assigned_form = $result->fetch_assoc();
$stmt->close();

// Get all filled forms entries (Still needed for the "Completed" stat in the header)
$filled_forms = [];
$stmt = $conn->prepare("
  SELECT fe.id
  FROM form_entries fe
  WHERE fe.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $filled_forms[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard - PMEX eForms Suite</title>
  <link rel="stylesheet" href="../assets/css/admin.css" />
</head>
<body>

<div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main-content">
    <?php include 'includes/header.php'; ?>

    <section class="content-area">
      <div class="dashboard-welcome">
        <div class="welcome-content">
          <div class="greeting-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke="currentColor" stroke-width="2"/>
              <circle cx="12" cy="7" r="4" stroke="currentColor" stroke-width="2"/>
            </svg>
            <span>User Dashboard</span>
          </div>
          <h1 class="welcome-title">Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>! 👋</h1>
          <p class="welcome-subtitle">Manage your forms and track submissions from your personal workspace</p>
        </div>
        <div class="welcome-stats">
          <div class="quick-stat">
            <div class="stat-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" stroke="currentColor" stroke-width="2"/>
                <polyline points="22,4 12,14.01 9,11.01" stroke="currentColor" stroke-width="2"/>
              </svg>
            </div>
            <div class="stat-content">
              <div class="stat-number"><?= count($filled_forms) ?></div>
              <div class="stat-label">Completed</div>
            </div>
          </div>
          <div class="quick-stat">
            <div class="stat-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="currentColor" stroke-width="2"/>
                <polyline points="14,2 14,8 20,8" stroke="currentColor" stroke-width="2"/>
              </svg>
            </div>
            <div class="stat-content">
              <div class="stat-number"><?= $assigned_form ? '1' : '0' ?></div>
              <div class="stat-label">Assigned</div>
            </div>
          </div>
          <div class="quick-stat">
            <div class="stat-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2" stroke="currentColor" stroke-width="2"/>
                <line x1="16" y1="2" x2="16" y2="6" stroke="currentColor" stroke-width="2"/>
                <line x1="8" y1="2" x2="8" y2="6" stroke="currentColor" stroke-width="2"/>
                <line x1="3" y1="10" x2="21" y2="10" stroke="currentColor" stroke-width="2"/>
              </svg>
            </div>
            <div class="stat-content">
              <div class="stat-number"><?= date('d') ?></div>
              <div class="stat-label"><?= date('M Y') ?></div>
            </div>
          </div>
        </div>
      </div>

      <div class="dashboard-actions">
        <?php if ($assigned_form): ?>
          <div class="action-card primary-action">
            <div class="action-icon">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="currentColor" stroke-width="2"/>
                <polyline points="14,2 14,8 20,8" stroke="currentColor" stroke-width="2"/>
                <line x1="16" y1="13" x2="8" y2="13" stroke="currentColor" stroke-width="2"/>
                <line x1="16" y1="17" x2="8" y2="17" stroke="currentColor" stroke-width="2"/>
                <line x1="10" y1="9" x2="8" y2="9" stroke="currentColor" stroke-width="2"/>
              </svg>
            </div>
            <div class="action-content">
              <div class="action-badge">Assigned to You</div>
              <h3><?= htmlspecialchars($assigned_form['title']) ?></h3>
              <p class="form-description">Complete and submit your assigned form. All your progress will be saved automatically.</p>
            </div>
            <div class="action-button">
              <a href="fill-form.php?id=<?= $assigned_form['id'] ?>" class="btn-primary">
                <span>Fill Form Now</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                  <line x1="5" y1="12" x2="19" y2="12" stroke="currentColor" stroke-width="2"/>
                  <polyline points="12,5 19,12 12,19" stroke="currentColor" stroke-width="2"/>
                </svg>
              </a>
            </div>
          </div>
        <?php else: ?>
          <div class="action-card empty-state">
            <div class="action-icon">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke="currentColor" stroke-width="2"/>
                <line x1="12" y1="9" x2="12" y2="13" stroke="currentColor" stroke-width="2"/>
                <line x1="12" y1="17" x2="12.01" y2="17" stroke="currentColor" stroke-width="2"/>
              </svg>
            </div>
            <div class="action-content">
              <h3>No Form Assigned Yet</h3>
              <p class="form-description">Please contact your administrator to get assigned a form. They will enable access to the forms you need to complete.</p>
            </div>
          </div>
        <?php endif; ?>

        </div>

      </section>
  </main>
</div>

<script src="../assets/js/admin.js"></script>
<script>
// [REMOVED] scrollToSubmissions function

document.addEventListener('DOMContentLoaded', function() {
  
  // [REMOVED] Filter button logic
  
  // Add hover effects to action cards
  const actionCards = document.querySelectorAll('.action-card');
  actionCards.forEach(card => {
    card.addEventListener('mouseenter', function() {
      this.style.transform = 'translateY(-4px)';
    });
    card.addEventListener('mouseleave', function() {
      this.style.transform = 'translateY(0)';
    });
  });

  // [REMOVED] IntersectionObserver logic for submission cards
});
</script>
</body>
</html>