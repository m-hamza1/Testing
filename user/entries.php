<?php
session_start();
include '../config.php';

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$assigned_form_id = null;
$user_entries = [];
$success_message = '';

// Check for success message
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

try {
    // Fetch assigned forms
    $stmt = $conn->prepare("
        SELECT f.id, f.title, f.created_at, f.form_json
        FROM forms f
        INNER JOIN users u ON u.form_id = f.id
        WHERE u.id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $assigned_form_id = $row['id'];
        break; // Get the first assigned form
    }
    $stmt->close();

    // Fetch user's form entries
    $stmt = $conn->prepare("
        SELECT fe.id, fe.form_id, fe.entry_data, fe.created_at, fe.updated_at,
               f.title as form_title, f.form_json,
               u.logo_path as user_logo, u.company_name, u.username
        FROM form_entries fe
        INNER JOIN forms f ON fe.form_id = f.id
        INNER JOIN users u ON fe.user_id = u.id
        WHERE fe.user_id = ?
        ORDER BY fe.created_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $entries_result = $stmt->get_result();

    while ($row = $entries_result->fetch_assoc()) {
        $entry_data = json_decode($row['entry_data'], true);
        $row['parsed_data'] = is_array($entry_data) ? $entry_data : [];
        $row['fields_filled'] = is_array($entry_data) ? count($entry_data) : 0;
        $user_entries[] = $row;
    }
    $stmt->close();

} catch (Exception $e) {
    error_log("Error in entries.php: " . $e->getMessage());
    $user_entries = [];
}

// Function to get form field summary
function getFormSummary($entry_data) {
    if (!is_array($entry_data) || empty($entry_data)) {
        return "<span class='no-data'>No data available</span>";
    }
    
    $summary = [];
    $count = 0;
    foreach ($entry_data as $key => $value) {
        if ($count >= 2) break; // Show only first 2 fields for cleaner UI
        if (!empty($value) && !is_array($value)) {
            $field_name = ucfirst(str_replace(['_', '-'], ' ', $key));
            $display_value = htmlspecialchars($value);
            if (strlen($display_value) > 25) {
                $display_value = substr($display_value, 0, 25) . '...';
            }
            $summary[] = "<strong>{$field_name}:</strong> {$display_value}";
            $count++;
        }
    }
    
    $total_fields = count(array_filter($entry_data, function($v) { return !empty($v); }));
    if ($total_fields > 2) {
        $remaining = $total_fields - 2;
        $summary[] = "<em>+{$remaining} more field" . ($remaining > 1 ? 's' : '') . "</em>";
    }
    
    return empty($summary) ? "<span class='no-data'>No data filled</span>" : implode(' • ', $summary);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Entries - PMEX eForms Suite</title>
  <link rel="stylesheet" href="../assets/css/admin.css" />
  <link rel="stylesheet" href="../assets/css/entries-clean.css" />
</head>
<body><div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main-content entries-page">
    <?php include 'includes/header.php'; ?>

    <section class="content-area">
      <?php if ($success_message): ?>
        <div class="success-message" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
          <span><?= htmlspecialchars($success_message) ?></span>
        </div>
      <?php endif; ?>
      <div class="page-header">
        <h1>
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14,2 14,8 20,8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
            <polyline points="10,9 9,9 8,9"></polyline>
          </svg>
          My Submissions
        </h1>
        
        <?php if ($assigned_form_id): ?>
          <div style="display: flex; gap: 10px;">
            <a href="fill-form.php?id=<?= $assigned_form_id ?>" class="add-entry-btn">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
              </svg>
              Add New Entry
            </a>

            <a href="spreadsheet-entry.php" target="_blank" class="add-entry-btn" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; color: white;">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                 <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                 <line x1="9" y1="3" x2="9" y2="21"></line>
                 <line x1="3" y1="9" x2="21" y2="9"></line>
                 <line x1="3" y1="15" x2="21" y2="15"></line>
              </svg>
              Spreadsheet Entry
            </a>
          </div>
        <?php endif; ?>
      </div>

      <div class="glossy-card">
        <div class="card-header">
          <h2>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M9 11H5a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h2"></path>
              <path d="M13 5h7a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-2"></path>
              <path d="M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2V5z"></path>
            </svg>
            Submission History
          </h2>
          <p>View and manage all your form submissions</p>
        </div>

        <?php if (!empty($user_entries)): ?>
        <div class="entries-stats">
          <div class="stat-card">
            <div class="stat-content">
              <span class="stat-number"><?= count($user_entries) ?></span>
              <span class="stat-label">Total Submissions</span>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-content">
              <span class="stat-number"><?= !empty($user_entries) ? date('M d', strtotime($user_entries[0]['created_at'])) : 'N/A' ?></span>
              <span class="stat-label">Latest Entry</span>
            </div>
          </div>
          <div class="stat-card">
            <div class="stat-content">
              <span class="stat-number"><?= count($user_entries) > 0 ? '100%' : '0%' ?></span>
              <span class="stat-label">Completion Rate</span>
            </div>
          </div>
        </div>

        <div class="entries-table-container">
          <table class="table">
            <thead>
              <tr>
                <th style="width: 60px">#</th>
                <th>Form Title</th>
                <th style="width: 180px">Date & Time</th>
                <th>Summary</th>
                <th style="width: 220px">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($user_entries as $index => $entry): ?>
                <tr>
                  <td class="row-number">
                    <div class="number-badge"><?= $index + 1 ?></div>
                  </td>
                  <td>
                    <div class="entry-title">
                      <strong><?= htmlspecialchars($entry['form_title']) ?></strong>
                    </div>
                  </td>
                  <td>
                    <div class="date-info">
                      <span class="date"><?= htmlspecialchars(date('M d, Y', strtotime($entry['created_at']))) ?></span>
                      <span class="time"><?= htmlspecialchars(date('h:i A', strtotime($entry['created_at']))) ?></span>
                    </div>
                  </td>
                  <td>
                    <div class="entry-summary">
                      <?= getFormSummary($entry['parsed_data']) ?>
                    </div>
                  </td>
                  <td class="actions">
                    <div class="action-group">
                      <a href="view-filled-form.php?entry_id=<?= $entry['id'] ?>" class="action-btn action-view" title="View Entry">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                          <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                      </a>
                      <a href="edit-form.php?id=<?= $entry['form_id'] ?>&edit=<?= $entry['id'] ?>" class="action-btn action-edit" title="Edit Entry">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                          <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                      </a>
                      <button onclick="printForm(<?= $entry['id'] ?>)" class="action-btn action-print" title="Print Entry">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <polyline points="6 9 6 2 18 2 18 9"></polyline>
                          <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                          <rect x="6" y="14" width="12" height="8"></rect>
                        </svg>
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <div class="no-entries">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14,2 14,8 20,8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
              <polyline points="10,9 9,9 8,9"></polyline>
            </svg>
            <h3>No submissions yet</h3>
            <?php if ($assigned_form_id): ?>
              <p>Ready to get started? Click "Add New Entry" to submit your first form and see it appear here.</p>
              <div style="display:flex; gap:10px; justify-content:center; margin-top:10px;">
                <a href="fill-form.php?id=<?= $assigned_form_id ?>" class="cta-button">
                  <span>Create First Entry</span>
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12,5 19,12 12,19"></polyline>
                  </svg>
                </a>
                <a href="spreadsheet-entry.php" target="_blank" class="cta-button" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                  <span>Spreadsheet Entry</span>
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="9" y1="3" x2="9" y2="21"></line>
                    <line x1="3" y1="9" x2="21" y2="9"></line>
                    <line x1="3" y1="15" x2="21" y2="15"></line>
                  </svg>
                </a>
              </div>
            <?php else: ?>
              <p>Once an administrator assigns a form to you, you can start adding entries here.</p>
              <div class="info-badge">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="16" x2="12" y2="12"></line>
                  <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                Contact your administrator to get form access
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>
</div>

<script src="../assets/js/admin.js"></script>
<script>
function printForm(entryId) {
    if (!entryId) {
        alert('Invalid entry ID');
        return;
    }

    try {
        const printUrl = 'print-form.php?entry_id=' + entryId;
        const printWindow = window.open(printUrl, '_blank', 'width=900,height=700,scrollbars=yes,resizable=yes');

        if (printWindow) {
            printWindow.onload = function() {
                setTimeout(() => {
                    printWindow.print();
                }, 500);
            };
        } else {
            alert('Pop-up blocked! Please allow pop-ups for this site.');
        }
    } catch (error) {
        console.error('Print error:', error);
        alert('Error opening print window. Please try again.');
    }
}

// Auto-hide success message after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const successMessage = document.querySelector('.success-message');
    if (successMessage) {
        setTimeout(function() {
            successMessage.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            successMessage.style.opacity = '0';
            successMessage.style.transform = 'translateY(-10px)';
            setTimeout(function() {
                successMessage.remove();
            }, 500);
        }, 5000);
    }
});

function deleteEntry(entryId) {
    if (!entryId) {
        alert('Invalid entry ID');
        return;
    }

    if (confirm('Are you sure you want to delete this entry? This action cannot be undone.')) {
        // You can implement AJAX delete here or redirect to delete page
        window.location.href = 'delete-entry.php?entry_id=' + entryId;
    }
}

function duplicateEntry(entryId, formId) {
    if (!entryId || !formId) {
        alert('Invalid entry or form ID');
        return;
    }

    if (confirm('Do you want to create a duplicate of this entry?')) {
        window.location.href = 'fill-form.php?id=' + formId + '&duplicate=' + entryId;
    }
}
</script>
</body>
</html>