<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// Check if form ID exists
if (!isset($_GET['id'])) {
    header("Location: forms-list.php");
    exit;
}

$form_id = intval($_GET['id']);
$message = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete':
                $entry_id = intval($_POST['entry_id']);
                $stmt = $conn->prepare("DELETE FROM form_entries WHERE id = ? AND form_id = ?");
                $stmt->bind_param("ii", $entry_id, $form_id);
                if ($stmt->execute()) {
                    $message = "Entry deleted successfully!";
                } else {
                    $message = "Error deleting entry.";
                }
                $stmt->close();
                break;
                
            case 'bulk_delete':
                if (!empty($_POST['selected_entries'])) {
                    $entry_ids = array_map('intval', $_POST['selected_entries']);
                    $placeholders = str_repeat('?,', count($entry_ids) - 1) . '?';
                    $stmt = $conn->prepare("DELETE FROM form_entries WHERE id IN ($placeholders) AND form_id = ?");
                    $params = array_merge($entry_ids, [$form_id]);
                    $stmt->bind_param(str_repeat('i', count($params)), ...$params);
                    if ($stmt->execute()) {
                        $message = count($entry_ids) . " entries deleted successfully!";
                    } else {
                        $message = "Error deleting entries.";
                    }
                    $stmt->close();
                }
                break;
                
            case 'export':
                // Export functionality will be handled via JavaScript
                break;
        }
    }
}

// Get form details
$stmt = $conn->prepare("SELECT * FROM forms WHERE id = ?");
$stmt->bind_param("i", $form_id);
$stmt->execute();
$form = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$form) {
    header("Location: forms-list.php");
    exit;
}

// Get all entries for this form with user details and pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_condition = '';
$search_params = [$form_id];
$param_types = 'i';

if (!empty($search)) {
    $search_condition = " AND (u.username LIKE ? OR u.email LIKE ?)";
    $search_params[] = "%$search%";
    $search_params[] = "%$search%";
    $param_types .= 'ss';
}

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM form_entries fe INNER JOIN users u ON fe.user_id = u.id WHERE fe.form_id = ?" . $search_condition;
$count_stmt = $conn->prepare($count_sql);
$count_stmt->bind_param($param_types, ...$search_params);
$count_stmt->execute();
$total_entries = $count_stmt->get_result()->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ceil($total_entries / $per_page);

// Get entries with pagination
$stmt = $conn->prepare("
    SELECT 
        fe.id,
        fe.entry_data,
        fe.created_at,
        fe.updated_at,
        u.id as user_id,
        u.username,
        u.email,
        u.company_name
    FROM form_entries fe
    INNER JOIN users u ON fe.user_id = u.id
    WHERE fe.form_id = ?" . $search_condition . "
    ORDER BY fe.updated_at DESC
    LIMIT ? OFFSET ?
");

if ($stmt === false) {
    die("Database error: " . htmlspecialchars($conn->error));
}

$final_params = array_merge([$form_id], array_slice($search_params, 1), [$per_page, $offset]);
$final_types = $param_types . 'ii';
$stmt->bind_param($final_types, ...$final_params);
$stmt->execute();
$entries = $stmt->get_result();
$stmt->close();

$form_json = json_decode($form['form_json'], true);
$is_html_form = isset($form_json['type']) && $form_json['type'] === 'html';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Entries - <?= htmlspecialchars($form['title']) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        /* Header Section */
        .entries-header-section {
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            animation: slideDown 0.6s ease;
        }
        
        .header-left h1 {
            font-size: 28px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .header-left p {
            color: rgba(255, 255, 255, 0.6);
            font-size: 14px;
            margin-left: 36px;
        }
        
        .header-actions {
            display: flex;
            gap: 12px;
        }
        
        .btn-secondary,
        .btn-success {
            padding: 12px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: #fff;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
        }
        
        /* Controls Section */
        .entries-controls {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
            backdrop-filter: blur(10px);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 20px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .search-section {
            flex: 1;
            min-width: 300px;
        }
        
        .search-input-group {
            position: relative;
            display: flex;
            gap: 10px;
        }
        
        .search-input-group svg {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.4);
            pointer-events: none;
        }
        
        .search-input {
            flex: 1;
            padding: 12px 16px 12px 45px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            color: #fff;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .search-input:focus {
            outline: none;
            border-color: rgba(102, 126, 234, 0.5);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .search-btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .bulk-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .select-btn,
        .bulk-delete-btn {
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
        }
        
        .select-btn {
            background: rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .select-btn:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .bulk-delete-btn {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: #fff;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }
        
        .bulk-delete-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
        }
        
        /* Table Styling */
        .entries-table-container {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
            backdrop-filter: blur(10px);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            overflow: hidden;
            margin-bottom: 25px;
        }
        
        .entries-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .entries-table thead {
            background: rgba(0, 0, 0, 0.2);
        }
        
        .entries-table th {
            padding: 16px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.8);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .entries-table tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
        }
        
        .entries-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.03);
        }
        
        .entries-table td {
            padding: 16px;
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
        }
        
        /* User Column */
        .user-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 600;
            font-size: 16px;
            flex-shrink: 0;
        }
        
        .user-text .username {
            color: #fff;
            font-weight: 600;
            margin-bottom: 2px;
        }
        
        .user-text .user-email {
            color: rgba(255, 255, 255, 0.5);
            font-size: 12px;
        }
        
        /* Preview Column */
        .data-preview {
            max-width: 250px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: rgba(255, 255, 255, 0.6);
            font-size: 13px;
        }
        
        /* Time Column */
        .time-display {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        
        .time-ago {
            color: #fff;
            font-weight: 500;
            font-size: 13px;
        }
        
        .time-display small {
            color: rgba(255, 255, 255, 0.5);
            font-size: 11px;
        }
        
        .updated-badge {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        
        .no-updates {
            color: rgba(255, 255, 255, 0.3);
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            text-decoration: none;
        }
        
        .view-btn {
            background: rgba(59, 130, 246, 0.15);
            color: #3b82f6;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
        
        .view-btn:hover {
            background: rgba(59, 130, 246, 0.25);
            transform: scale(1.1);
        }
        
        .edit-btn {
            background: rgba(102, 126, 234, 0.15);
            color: #667eea;
            border: 1px solid rgba(102, 126, 234, 0.3);
        }
        
        .edit-btn:hover {
            background: rgba(102, 126, 234, 0.25);
            transform: scale(1.1);
        }
        
        .delete-btn {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .delete-btn:hover {
            background: rgba(239, 68, 68, 0.25);
            transform: scale(1.1);
        }
        
        /* Checkbox Styling */
        .select-column {
            width: 50px;
        }
        
        input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #667eea;
        }
        
        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .pagination-info {
            color: rgba(255, 255, 255, 0.6);
            font-size: 14px;
        }
        
        .pagination-controls {
            display: flex;
            gap: 8px;
        }
        
        .pagination-btn {
            padding: 10px 16px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .pagination-btn:hover:not(.active) {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .pagination-btn.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            border-color: transparent;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            animation: fadeIn 0.6s ease;
        }
        
        .empty-icon {
            width: 100px;
            height: 100px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .empty-icon svg {
            color: rgba(102, 126, 234, 0.6);
        }
        
        .empty-state h3 {
            color: #fff;
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: rgba(255, 255, 255, 0.6);
            font-size: 14px;
            line-height: 1.6;
        }
        
        /* Alert Messages */
        .alert-message {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            animation: slideDown 0.5s ease;
        }
        
        .alert-message span {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-message span::before {
            content: '\f058';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 18px;
        }
        
        .alert-message button {
            background: none;
            border: none;
            color: inherit;
            font-size: 20px;
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.3s ease;
        }
        
        .alert-message button:hover {
            opacity: 1;
        }
        
        /* Animations */
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .entries-header-section {
                flex-direction: column;
                gap: 20px;
            }
            
            .entries-controls {
                flex-direction: column;
            }
            
            .search-section {
                width: 100%;
            }
            
            .action-buttons {
                flex-direction: column;
            }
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
            
            <div class="entries-wrapper">
                <div class="entries-main-card">
                    <!-- Enhanced Header with Actions -->
                    <div class="entries-header-section">
                        <div class="header-left">
                            <h1 class="entries-title">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" style="margin-right: 10px;">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="currentColor" stroke-width="2"/>
                                    <polyline points="14,2 14,8 20,8" stroke="currentColor" stroke-width="2"/>
                                </svg>
                                <?= htmlspecialchars($form['title']) ?>
                            </h1>
                            <p class="entries-subtitle">
                                Manage <?= $total_entries ?> submission<?= $total_entries !== 1 ? 's' : '' ?> for this form
                            </p>
                        </div>
                        <div class="header-actions">
                            <a href="forms-list.php" class="btn-secondary">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                    <path d="m12 19-7-7 7-7" stroke="currentColor" stroke-width="2"/>
                                    <path d="M19 12H5" stroke="currentColor" stroke-width="2"/>
                                </svg>
                                Back to Forms
                            </a>
                            <button onclick="exportEntries()" class="btn-success">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" stroke="currentColor" stroke-width="2"/>
                                    <polyline points="7,10 12,15 17,10" stroke="currentColor" stroke-width="2"/>
                                    <line x1="12" y1="15" x2="12" y2="3" stroke="currentColor" stroke-width="2"/>
                                </svg>
                                Export CSV
                            </button>
                        </div>
                    </div>

                    <!-- Search and Filter Section -->
                    <div class="entries-controls">
                        <div class="search-section">
                            <form method="GET" class="search-form">
                                <input type="hidden" name="id" value="<?= $form_id ?>">
                                <div class="search-input-group">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                        <circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="2"/>
                                        <path d="m21 21-4.35-4.35" stroke="currentColor" stroke-width="2"/>
                                    </svg>
                                    <input type="text" name="search" placeholder="Search by username or email..." 
                                           value="<?= htmlspecialchars($search) ?>" class="search-input">
                                    <button type="submit" class="search-btn">Search</button>
                                </div>
                            </form>
                        </div>
                        
                        <div class="bulk-actions">
                            <form method="POST" id="bulkForm" style="display: none;">
                                <input type="hidden" name="action" value="bulk_delete">
                                <button type="submit" class="btn-danger bulk-delete-btn" onclick="return confirm('Are you sure you want to delete selected entries?')">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                        <polyline points="3,6 5,6 21,6" stroke="currentColor" stroke-width="2"/>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" stroke="currentColor" stroke-width="2"/>
                                        <line x1="10" y1="11" x2="10" y2="17" stroke="currentColor" stroke-width="2"/>
                                        <line x1="14" y1="11" x2="14" y2="17" stroke="currentColor" stroke-width="2"/>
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

                    <?php if ($entries->num_rows > 0): ?>
                        <div class="entries-table-container">
                            <table class="entries-table">
                                <thead>
                                    <tr>
                                        <th class="select-column">
                                            <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll()">
                                        </th>
                                        <th>User</th>
                                        <th>Company</th>
                                        <th>Preview</th>
                                        <th>Submitted</th>
                                        <th>Updated</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($entry = $entries->fetch_assoc()): ?>
                                        <?php 
                                        $entry_data = json_decode($entry['entry_data'], true) ?: [];
                                        $preview_text = '';
                                        $field_count = 0;
                                        
                                        // Generate preview text
                                        foreach ($entry_data as $key => $value) {
                                            if ($field_count >= 2) break;
                                            if (!empty($value) && !is_array($value)) {
                                                $preview_text .= substr(strip_tags($value), 0, 20) . '... ';
                                                $field_count++;
                                            }
                                        }
                                        $preview_text = trim($preview_text) ?: 'No data';
                                        
                                        $time_diff = time() - strtotime($entry['created_at']);
                                        $time_ago = '';
                                        if ($time_diff < 3600) {
                                            $time_ago = floor($time_diff / 60) . 'm ago';
                                        } elseif ($time_diff < 86400) {
                                            $time_ago = floor($time_diff / 3600) . 'h ago';
                                        } else {
                                            $time_ago = floor($time_diff / 86400) . 'd ago';
                                        }
                                        ?>
                                        <tr class="entry-row" data-entry-id="<?= $entry['id'] ?>">
                                            <td class="select-column">
                                                <input type="checkbox" name="selected_entries[]" value="<?= $entry['id'] ?>" 
                                                       class="entry-checkbox" onchange="updateBulkActions()">
                                            </td>
                                            
                                            <td class="user-info">
                                                <div class="user-details">
                                                    <div class="user-avatar">
                                                        <?= strtoupper(substr($entry['username'], 0, 2)) ?>
                                                    </div>
                                                    <div class="user-text">
                                                        <div class="username"><?= htmlspecialchars($entry['username']) ?></div>
                                                        <div class="user-email"><?= htmlspecialchars($entry['email']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            
                                            <td class="company-info">
                                                <?= htmlspecialchars($entry['company_name'] ?: 'N/A') ?>
                                            </td>
                                            
                                            <td class="preview-data">
                                                <div class="data-preview"><?= htmlspecialchars($preview_text) ?></div>
                                            </td>
                                            
                                            <td class="time-info">
                                                <div class="time-display">
                                                    <span class="time-ago"><?= $time_ago ?></span>
                                                    <small><?= date('M j, Y', strtotime($entry['created_at'])) ?></small>
                                                </div>
                                            </td>
                                            
                                            <td class="time-info">
                                                <div class="time-display">
                                                    <?php if ($entry['updated_at'] !== $entry['created_at']): ?>
                                                        <span class="updated-badge">Updated</span>
                                                        <small><?= date('M j, Y', strtotime($entry['updated_at'])) ?></small>
                                                    <?php else: ?>
                                                        <span class="no-updates">—</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            
                                            <td class="actions-column">
                                                <div class="action-buttons">
                                                    <a href="view-entry-detail.php?id=<?= $entry['id'] ?>" 
                                                       class="action-btn view-btn" title="View Details">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="currentColor" stroke-width="2"/>
                                                            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
                                                        </svg>
                                                    </a>
                                                    
                                                    <a href="edit-entry.php?id=<?= $entry['id'] ?>" 
                                                       class="action-btn edit-btn" title="Edit Entry">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" stroke="currentColor" stroke-width="2"/>
                                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="2"/>
                                                        </svg>
                                                    </a>
                                                    
                                                    <button onclick="deleteEntry(<?= $entry['id'] ?>)" 
                                                            class="action-btn delete-btn" title="Delete Entry">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                            <polyline points="3,6 5,6 21,6" stroke="currentColor" stroke-width="2"/>
                                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" stroke="currentColor" stroke-width="2"/>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination-container">
                                <div class="pagination-info">
                                    Showing <?= ($page - 1) * $per_page + 1 ?> to <?= min($page * $per_page, $total_entries) ?> of <?= $total_entries ?> entries
                                </div>
                                <div class="pagination-controls">
                                    <?php if ($page > 1): ?>
                                        <a href="?id=<?= $form_id ?>&page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="pagination-btn">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <polyline points="15,18 9,12 15,6" stroke="currentColor" stroke-width="2"/>
                                            </svg>
                                            Previous
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                        <a href="?id=<?= $form_id ?>&page=<?= $i ?>&search=<?= urlencode($search) ?>" 
                                           class="pagination-btn <?= $i === $page ? 'active' : '' ?>">
                                            <?= $i ?>
                                        </a>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <a href="?id=<?= $form_id ?>&page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="pagination-btn">
                                            Next
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <polyline points="9,18 15,12 9,6" stroke="currentColor" stroke-width="2"/>
                                            </svg>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <svg width="64" height="64" viewBox="0 0 24 24" fill="none">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="currentColor" stroke-width="1.5"/>
                                    <polyline points="14,2 14,8 20,8" stroke="currentColor" stroke-width="1.5"/>
                                    <circle cx="12" cy="15" r="1" fill="currentColor"/>
                                </svg>
                            </div>
                            <h3>No Submissions Found</h3>
                            <p>
                                <?php if (!empty($search)): ?>
                                    No entries match your search criteria. Try adjusting your search terms.
                                    <br><a href="?id=<?= $form_id ?>" class="link">Clear search</a>
                                <?php else: ?>
                                    No users have submitted this form yet. Submissions will appear here once users start filling out the form.
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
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
            <p>Are you sure you want to delete this entry? This action cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <button onclick="closeModal()" class="btn-secondary">Cancel</button>
            <form method="POST" style="display: inline;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="entry_id" id="deleteEntryId">
                <button type="submit" class="btn-danger">Delete Entry</button>
            </form>
        </div>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<script>
// Selection Management
function toggleSelectAll() {
    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    const entryCheckboxes = document.querySelectorAll('.entry-checkbox');
    
    entryCheckboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
    });
    
    updateBulkActions();
}

function selectAll() {
    const checkboxes = document.querySelectorAll('.entry-checkbox');
    checkboxes.forEach(checkbox => checkbox.checked = true);
    document.getElementById('selectAllCheckbox').checked = true;
    updateBulkActions();
}

function deselectAll() {
    const checkboxes = document.querySelectorAll('.entry-checkbox');
    checkboxes.forEach(checkbox => checkbox.checked = false);
    document.getElementById('selectAllCheckbox').checked = false;
    updateBulkActions();
}

function updateBulkActions() {
    const selectedCheckboxes = document.querySelectorAll('.entry-checkbox:checked');
    const bulkForm = document.getElementById('bulkForm');
    
    if (selectedCheckboxes.length > 0) {
        bulkForm.style.display = 'block';
        
        // Add selected IDs to bulk form
        const existingInputs = bulkForm.querySelectorAll('input[name="selected_entries[]"]');
        existingInputs.forEach(input => input.remove());
        
        selectedCheckboxes.forEach(checkbox => {
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'selected_entries[]';
            hiddenInput.value = checkbox.value;
            bulkForm.appendChild(hiddenInput);
        });
    } else {
        bulkForm.style.display = 'none';
    }
}

// Delete Entry
function deleteEntry(entryId) {
    document.getElementById('deleteEntryId').value = entryId;
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('deleteModal').style.display = 'none';
}

// Export Entries
function exportEntries() {
    const formId = <?= $form_id ?>;
    const search = '<?= addslashes($search) ?>';
    
    // Create export URL
    let exportUrl = 'export-entries.php?id=' + formId;
    if (search) {
        exportUrl += '&search=' + encodeURIComponent(search);
    }
    
    // Create temporary link and trigger download
    const link = document.createElement('a');
    link.href = exportUrl;
    link.download = 'form_entries_<?= date('Y-m-d') ?>.csv';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Auto-hide alert messages
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert-message');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
});

// Initialize bulk actions
document.addEventListener('DOMContentLoaded', function() {
    updateBulkActions();
});
</script>
</body>
</html>
