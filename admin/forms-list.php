<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../index.php");
  exit;
}

$message = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete':
                $form_id = intval($_POST['form_id']);
                
                // Delete related entries first
                $stmt = $conn->prepare("DELETE FROM form_entries WHERE form_id = ?");
                $stmt->bind_param("i", $form_id);
                $stmt->execute();
                $stmt->close();
                
                // Delete the form
                $stmt = $conn->prepare("DELETE FROM forms WHERE id = ?");
                $stmt->bind_param("i", $form_id);
                if ($stmt->execute()) {
                    $message = "Form deleted successfully!";
                } else {
                    $message = "Error deleting form.";
                }
                $stmt->close();
                break;
                
            case 'bulk_delete':
                if (!empty($_POST['selected_forms'])) {
                    $form_ids = array_map('intval', $_POST['selected_forms']);
                    $placeholders = str_repeat('?,', count($form_ids) - 1) . '?';
                    
                    // Delete related entries first
                    $stmt = $conn->prepare("DELETE FROM form_entries WHERE form_id IN ($placeholders)");
                    $stmt->bind_param(str_repeat('i', count($form_ids)), ...$form_ids);
                    $stmt->execute();
                    $stmt->close();
                    
                    // Delete forms
                    $stmt = $conn->prepare("DELETE FROM forms WHERE id IN ($placeholders)");
                    $stmt->bind_param(str_repeat('i', count($form_ids)), ...$form_ids);
                    if ($stmt->execute()) {
                        $message = count($form_ids) . " forms deleted successfully!";
                    } else {
                        $message = "Error deleting forms.";
                    }
                    $stmt->close();
                }
                break;
        }
    }
}

// Handle search and pagination
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Search condition
$search_condition = '';
$search_params = [];
$param_types = '';

if (!empty($search)) {
    $search_condition = " WHERE title LIKE ?";
    $search_params[] = "%$search%";
    $param_types .= 's';
}

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM forms" . $search_condition;
if (!empty($search_params)) {
    $count_stmt = $conn->prepare($count_sql);
    $count_stmt->bind_param($param_types, ...$search_params);
    $count_stmt->execute();
    $total_forms = $count_stmt->get_result()->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $total_forms = $conn->query($count_sql)->fetch_assoc()['total'];
}

$total_pages = ceil($total_forms / $per_page);

// Get forms with pagination
if (!empty($search)) {
    $stmt = $conn->prepare("SELECT * FROM forms WHERE title LIKE ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $searchParam = "%$search%";
    $stmt->bind_param("sii", $searchParam, $per_page, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    $stmt = $conn->prepare("SELECT * FROM forms ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("ii", $per_page, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
}

// Helper function to get counts for each form
function getFormCounts($conn, $form_id) {
    // Get entry count
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM form_entries WHERE form_id = ?");
    $stmt->bind_param("i", $form_id);
    $stmt->execute();
    $entry_count = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
    
    // Get assigned users count
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE form_id = ?");
    $stmt->bind_param("i", $form_id);
    $stmt->execute();
    $assigned_users = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
    
    return ['entry_count' => $entry_count, 'assigned_users' => $assigned_users];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Form List - PMEX Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * {
      font-family: 'Inter', sans-serif;
    }
    
    .forms-header-section .create-buttons {
      display: flex;
      gap: 15px;
      align-items: stretch;
    }
    
    .forms-header-section .create-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      padding: 12px 30px;
      border-radius: 10px;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.3s ease;
      font-size: 0.95rem;
      min-width: 150px;
      text-align: center;
      height: 50px;
    }
    
    .forms-header-section .btn-primary.create-btn {
      background: linear-gradient(135deg, #007bff, #0056b3);
      color: #fff;
      border: none;
    }
    
    .forms-header-section .btn-success.create-btn {
      background: linear-gradient(135deg, #28a745, #20c997);
      color: #fff;
      border: none;
    }
    
    .forms-header-section .create-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
    }
    
    /* Form Card Footer Buttons */
    .form-card-footer {
      display: flex;
      gap: 10px;
      padding: 15px 20px;
      background: rgba(0, 0, 0, 0.15);
      border-top: 1px solid rgba(255, 255, 255, 0.05);
    }
    
    .btn-view-entries,
    .btn-edit-form {
      flex: 1;
      padding: 12px 16px;
      border-radius: 10px;
      text-decoration: none;
      font-size: 14px;
      font-weight: 600;
      text-align: center;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: all 0.3s ease;
      border: none;
      cursor: pointer;
    }
    
    .btn-view-entries {
      background: rgba(59, 130, 246, 0.15);
      color: #3b82f6;
      border: 1px solid rgba(59, 130, 246, 0.3);
    }
    
    .btn-view-entries:hover {
      background: rgba(59, 130, 246, 0.25);
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    }
    
    .btn-edit-form {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: #fff;
      border: 1px solid transparent;
      box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }
    
    .btn-edit-form:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
    }
  </style>
</head>
<body>
<div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main-content">
    <?php include 'includes/header.php'; ?>

    <section class="content-area">
      <?php if ($message): ?>
        <div class="alert-message">
          <span><?= htmlspecialchars($message) ?></span>
          <button onclick="this.parentElement.style.display='none'">&times;</button>
        </div>
      <?php endif; ?>

      <!-- Forms Management Header -->
      <div class="forms-header-section">
        <div class="header-left">
          <h1 class="forms-title">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" style="margin-right: 10px;">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="currentColor" stroke-width="2"/>
              <polyline points="14,2 14,8 20,8" stroke="currentColor" stroke-width="2"/>
              <line x1="16" y1="13" x2="8" y2="13" stroke="currentColor" stroke-width="2"/>
              <line x1="16" y1="17" x2="8" y2="17" stroke="currentColor" stroke-width="2"/>
            </svg>
            Forms Management
          </h1>
          <p class="forms-subtitle">
            Create, edit and manage <?= $total_forms ?> form<?= $total_forms !== 1 ? 's' : '' ?> in your system
          </p>
        </div>
        <div class="header-actions">
          <div class="create-buttons">
            <a href="form-builder.php" class="btn-primary create-btn">
              Form Builder
            </a>
            <a href="create-form-html.php" class="btn-success create-btn">
              HTML Form
            </a>
          </div>
        </div>
      </div>

      <!-- Search and Controls -->
      <div class="forms-controls">
        <div class="search-section">
          <form method="GET" class="search-form">
            <div class="search-input-group">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                <circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="2"/>
                <path d="m21 21-4.35-4.35" stroke="currentColor" stroke-width="2"/>
              </svg>
              <input type="text" name="search" placeholder="Search forms by title..." 
                     value="<?= htmlspecialchars($search) ?>" class="search-input">
              <button type="submit" class="search-btn">Search</button>
              <?php if (!empty($search)): ?>
                <a href="forms-list.php" class="clear-search-btn" title="Clear Search">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                    <line x1="18" y1="6" x2="6" y2="18" stroke="currentColor" stroke-width="2"/>
                    <line x1="6" y1="6" x2="18" y2="18" stroke="currentColor" stroke-width="2"/>
                  </svg>
                </a>
              <?php endif; ?>
            </div>
          </form>
        </div>
        
        <div class="bulk-actions">
          <form method="POST" id="bulkForm" style="display: none;">
            <input type="hidden" name="action" value="bulk_delete">
            <button type="submit" class="btn-danger bulk-delete-btn" onclick="return confirm('Are you sure you want to delete selected forms? This will also delete all related entries.')">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                <polyline points="3,6 5,6 21,6" stroke="currentColor" stroke-width="2"/>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" stroke="currentColor" stroke-width="2"/>
              </svg>
              Delete Selected
            </button>
          </form>
          
          <div class="select-actions">
            <button onclick="selectAll()" class="btn-secondary select-btn">Select All</button>
            <button onclick="deselectAll()" class="btn-secondary select-btn">Deselect All</button>
          </div>
        </div>
      </div>

      <!-- Forms Grid -->
      <?php if ($result->num_rows > 0): ?>
        <div class="forms-grid">
          <?php while ($row = $result->fetch_assoc()): ?>
            <?php
            $created_ago = '';
            $diff = time() - strtotime($row['created_at']);
            if ($diff < 3600) {
              $created_ago = floor($diff / 60) . 'm ago';
            } elseif ($diff < 86400) {
              $created_ago = floor($diff / 3600) . 'h ago';
            } elseif ($diff < 2592000) {
              $created_ago = floor($diff / 86400) . 'd ago';
            } else {
              $created_ago = date('M j, Y', strtotime($row['created_at']));
            }

            // Determine form type
            $form_json = json_decode($row['form_json'], true);
            $form_type = isset($form_json['type']) && $form_json['type'] === 'html' ? 'HTML' : 'Builder';
            $form_type_class = $form_type === 'HTML' ? 'html-form' : 'builder-form';
            
            // Get form counts
            $counts = getFormCounts($conn, $row['id']);
            $entry_count = $counts['entry_count'];
            $assigned_users = $counts['assigned_users'];
            ?>
            <div class="form-card <?= $form_type_class ?>" data-form-id="<?= $row['id'] ?>">
              <div class="form-card-header">
                <div class="form-select">
                  <input type="checkbox" name="selected_forms[]" value="<?= $row['id'] ?>" 
                         class="form-checkbox" onchange="updateBulkActions()">
                </div>
                <div class="form-type-badge">
                  <?= $form_type ?>
                </div>
                <div class="form-actions-menu">
                  <button class="actions-toggle" onclick="toggleActions(<?= $row['id'] ?>)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                      <circle cx="12" cy="12" r="1" fill="currentColor"/>
                      <circle cx="12" cy="5" r="1" fill="currentColor"/>
                      <circle cx="12" cy="19" r="1" fill="currentColor"/>
                    </svg>
                  </button>
                  <div class="actions-dropdown" id="actions-<?= $row['id'] ?>">
                    <a href="edit-form.php?id=<?= $row['id'] ?>">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" stroke="currentColor" stroke-width="2"/>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="2"/>
                      </svg>
                      Edit Form
                    </a>
                    <a href="../user/fill-form.php?id=<?= $row['id'] ?>" target="_blank">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="currentColor" stroke-width="2"/>
                        <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
                      </svg>
                      Preview
                    </a>
                    <button onclick="duplicateForm(<?= $row['id'] ?>)">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2" stroke="currentColor" stroke-width="2"/>
                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" stroke="currentColor" stroke-width="2"/>
                      </svg>
                      Duplicate
                    </button>
                    <button onclick="deleteForm(<?= $row['id'] ?>)" class="delete-action">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                        <polyline points="3,6 5,6 21,6" stroke="currentColor" stroke-width="2"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" stroke="currentColor" stroke-width="2"/>
                      </svg>
                      Delete
                    </button>
                  </div>
                </div>
              </div>

              <div class="form-card-body">
                <div class="form-title-section">
                  <h3 class="form-title"><?= htmlspecialchars($row['title']) ?></h3>
                  <p class="form-created">Created <?= $created_ago ?></p>
                </div>

                <div class="form-stats">
                  <div class="stat-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                      <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="currentColor" stroke-width="2"/>
                      <circle cx="9" cy="7" r="4" stroke="currentColor" stroke-width="2"/>
                      <path d="M23 21v-2a4 4 0 0 0-3-3.87" stroke="currentColor" stroke-width="2"/>
                      <path d="M16 3.13a4 4 0 0 1 0 7.75" stroke="currentColor" stroke-width="2"/>
                    </svg>
                    <span><?= $assigned_users ?> assigned</span>
                  </div>
                  <div class="stat-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="currentColor" stroke-width="2"/>
                      <polyline points="14,2 14,8 20,8" stroke="currentColor" stroke-width="2"/>
                    </svg>
                    <span><?= $entry_count ?> submissions</span>
                  </div>
                </div>
              </div>

              <div class="form-card-footer">
                <a href="view-entries.php?id=<?= $row['id'] ?>" class="btn-view-entries">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="currentColor" stroke-width="2"/>
                    <polyline points="14,2 14,8 20,8" stroke="currentColor" stroke-width="2"/>
                  </svg>
                  View Entries
                </a>
                <a href="edit-form.php?id=<?= $row['id'] ?>" class="btn-edit-form">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" stroke="currentColor" stroke-width="2"/>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="2"/>
                  </svg>
                  Edit Form
                </a>
              </div>
            </div>
          <?php endwhile; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
          <div class="pagination-container">
            <div class="pagination-info">
              Showing <?= ($page - 1) * $per_page + 1 ?> to <?= min($page * $per_page, $total_forms) ?> of <?= $total_forms ?> forms
            </div>
            <div class="pagination-controls">
              <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="pagination-btn">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                    <polyline points="15,18 9,12 15,6" stroke="currentColor" stroke-width="2"/>
                  </svg>
                  Previous
                </a>
              <?php endif; ?>
              
              <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" 
                   class="pagination-btn <?= $i === $page ? 'active' : '' ?>">
                  <?= $i ?>
                </a>
              <?php endfor; ?>
              
              <?php if ($page < $total_pages): ?>
                <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="pagination-btn">
                  Next
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                    <polyline points="9,18 15,12 9,6" stroke="currentColor" stroke-width="2"/>
                  </svg>
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

      <?php else: ?>
        <div class="empty-state">
          <div class="empty-icon">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="currentColor" stroke-width="1.5"/>
              <polyline points="14,2 14,8 20,8" stroke="currentColor" stroke-width="1.5"/>
              <line x1="16" y1="13" x2="8" y2="13" stroke="currentColor" stroke-width="1.5"/>
              <line x1="16" y1="17" x2="8" y2="17" stroke="currentColor" stroke-width="1.5"/>
            </svg>
          </div>
          <h3>No Forms Found</h3>
          <p>
            <?php if (!empty($search)): ?>
              No forms match your search criteria. Try adjusting your search terms.
              <br><a href="forms-list.php" class="link">Clear search</a>
            <?php else: ?>
              You haven't created any forms yet. Get started by creating your first form.
            <?php endif; ?>
          </p>
          <?php if (empty($search)): ?>
            <div class="empty-actions">
              <a href="form-builder.php" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                  <line x1="12" y1="5" x2="12" y2="19" stroke="currentColor" stroke-width="2"/>
                  <line x1="5" y1="12" x2="19" y2="12" stroke="currentColor" stroke-width="2"/>
                </svg>
                Create Your First Form
              </a>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </section>
  </main>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal" style="display: none;">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Confirm Delete</h3>
      <button onclick="closeModal()" class="close-btn">&times;</button>
    </div>
    <div class="modal-body">
      <p>Are you sure you want to delete this form? This will also delete all related entries and cannot be undone.</p>
    </div>
    <div class="modal-footer">
      <button onclick="closeModal()" class="btn-secondary">Cancel</button>
      <form method="POST" style="display: inline;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="form_id" id="deleteFormId">
        <button type="submit" class="btn-danger">Delete Form</button>
      </form>
    </div>
  </div>
</div>

<script src="../assets/js/admin.js"></script>
<script>
// Selection Management
function updateBulkActions() {
  const selectedCheckboxes = document.querySelectorAll('.form-checkbox:checked');
  const bulkForm = document.getElementById('bulkForm');
  
  if (selectedCheckboxes.length > 0) {
    bulkForm.style.display = 'block';
    
    // Add selected IDs to bulk form
    const existingInputs = bulkForm.querySelectorAll('input[name="selected_forms[]"]');
    existingInputs.forEach(input => input.remove());
    
    selectedCheckboxes.forEach(checkbox => {
      const hiddenInput = document.createElement('input');
      hiddenInput.type = 'hidden';
      hiddenInput.name = 'selected_forms[]';
      hiddenInput.value = checkbox.value;
      bulkForm.appendChild(hiddenInput);
    });
  } else {
    bulkForm.style.display = 'none';
  }
}

function selectAll() {
  const checkboxes = document.querySelectorAll('.form-checkbox');
  checkboxes.forEach(checkbox => checkbox.checked = true);
  updateBulkActions();
}

function deselectAll() {
  const checkboxes = document.querySelectorAll('.form-checkbox');
  checkboxes.forEach(checkbox => checkbox.checked = false);
  updateBulkActions();
}

// Actions Menu
function toggleActions(formId) {
  const dropdown = document.getElementById(`actions-${formId}`);
  const allDropdowns = document.querySelectorAll('.actions-dropdown');
  
  // Close all other dropdowns
  allDropdowns.forEach(dd => {
    if (dd !== dropdown) {
      dd.classList.remove('show');
    }
  });
  
  // Toggle current dropdown
  dropdown.classList.toggle('show');
}

// Delete Form
function deleteForm(formId) {
  document.getElementById('deleteFormId').value = formId;
  document.getElementById('deleteModal').style.display = 'flex';
  
  // Close dropdown
  const dropdown = document.getElementById(`actions-${formId}`);
  dropdown.classList.remove('show');
}

function closeModal() {
  document.getElementById('deleteModal').style.display = 'none';
}

// Duplicate Form (placeholder function)
function duplicateForm(formId) {
  // This would create a copy of the form
  alert('Duplicate functionality would be implemented here');
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
  if (!event.target.closest('.form-actions-menu')) {
    document.querySelectorAll('.actions-dropdown').forEach(dd => {
      dd.classList.remove('show');
    });
  }
});

// Auto-hide alert messages
document.addEventListener('DOMContentLoaded', function() {
  const alerts = document.querySelectorAll('.alert-message');
  alerts.forEach(alert => {
    setTimeout(() => {
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 300);
    }, 5000);
  });
  
  // Initialize bulk actions
  updateBulkActions();
});
</script>
</body>
</html>
