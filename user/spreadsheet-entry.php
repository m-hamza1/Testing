<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$form_id = null;
$form_title = '';
$parsed_fields = [];

// Get user's assigned form
$stmt = $conn->prepare("SELECT f.id, f.title, f.form_json FROM forms f INNER JOIN users u ON u.form_id = f.id WHERE u.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $form_id = $row['id'];
    $form_title = $row['title'];
    $form_json = json_decode($row['form_json'], true);
    
    // Parse form fields
    if (isset($form_json['type']) && $form_json['type'] === 'html') {
        $html_content = html_entity_decode($form_json['content'] ?? '');
        
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html_content, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        
        $xpath = new DOMXPath($dom);
        
        function getFieldLabel($element, $xpath) {
            $id = $element->getAttribute('id');
            if ($id) {
                $labelNodes = $xpath->query('//label[@for="'.$id.'"]');
                if ($labelNodes->length > 0) return trim($labelNodes->item(0)->textContent);
            }
            $parent = $element->parentNode;
            while ($parent) {
                if (strtolower($parent->nodeName) === 'label') return trim($parent->textContent);
                $parent = $parent->parentNode;
            }
            if ($element->hasAttribute('placeholder')) return trim($element->getAttribute('placeholder'));
            $name = $element->getAttribute('name');
            return ucwords(str_replace('_', ' ', $name));
        }
        
        foreach ($xpath->query('//input[@name]') as $input) {
            $type = strtolower($input->getAttribute('type') ?: 'text');
            if (in_array($type, ['hidden', 'submit', 'button', 'reset', 'image', 'file'])) continue;
            $parsed_fields[] = ['name' => $input->getAttribute('name'), 'label' => getFieldLabel($input, $xpath), 'type' => $type];
        }
        
        foreach ($xpath->query('//textarea[@name]') as $textarea) {
            $parsed_fields[] = ['name' => $textarea->getAttribute('name'), 'label' => getFieldLabel($textarea, $xpath), 'type' => 'textarea'];
        }
        
        foreach ($xpath->query('//select[@name]') as $select) {
            $parsed_fields[] = ['name' => $select->getAttribute('name'), 'label' => getFieldLabel($select, $xpath), 'type' => 'select'];
        }
    }
}
$stmt->close();

// Get existing entries
$entries = [];
if ($form_id) {
    $stmt = $conn->prepare("SELECT id, entry_data, created_at FROM form_entries WHERE form_id = ? AND user_id = ? ORDER BY created_at DESC LIMIT 100");
    $stmt->bind_param("ii", $form_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $entries[] = ['id' => $row['id'], 'data' => json_decode($row['entry_data'], true), 'created_at' => $row['created_at']];
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($form_title) ?> - Spreadsheet Entry</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f5f7fa; overflow: hidden; }
        .spreadsheet-app { display: flex; flex-direction: column; height: 100vh; }
        .app-header { background: linear-gradient(135deg, #0f2027 0%, #203a43 50%, #2c5364 100%); color: white; padding: 16px 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; z-index: 100; }
        .app-title { display: flex; align-items: center; gap: 12px; font-size: 20px; font-weight: 600; }
        .app-title-icon { width: 32px; height: 32px; background: rgba(255,255,255,0.2); border-radius: 8px; display: flex; align-items: center; justify-content: center; }
        .toolbar { background: white; border-bottom: 1px solid #e5e7eb; padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .toolbar-left, .toolbar-right { display: flex; gap: 12px; align-items: center; }
        .toolbar-divider { width: 1px; height: 24px; background: #e5e7eb; margin: 0 8px; }
        .btn { padding: 8px 16px; border: none; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 8px; font-family: inherit; }
        .btn-primary { background: #3b82f6; color: white; }
        .btn-primary:hover { background: #2563eb; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3); }
        .btn-success { background: #10b981; color: white; }
        .btn-success:hover { background: #059669; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); }
        .btn-secondary { background: #f3f4f6; color: #374151; }
        .btn-secondary:hover { background: #e5e7eb; }
        .stats-badge { background: #eff6ff; color: #1e40af; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 500; }
        .spreadsheet-container { flex: 1; overflow: auto; background: #f9fafb; }
        .spreadsheet-table { width: 100%; border-collapse: separate; border-spacing: 0; background: white; }
        .spreadsheet-table thead { position: sticky; top: 0; z-index: 10; }
        .spreadsheet-table th { background: #f9fafb; border-bottom: 2px solid #e5e7eb; border-right: 1px solid #e5e7eb; padding: 12px 16px; text-align: left; font-weight: 600; font-size: 13px; color: #374151; white-space: nowrap; user-select: none; }
        .spreadsheet-table th:first-child { border-left: 1px solid #e5e7eb; }
        .col-index { width: 60px; text-align: center; background: #fafafa; color: #9ca3af; font-weight: 500; }
        .col-actions { width: 120px; text-align: center; }
        .col-status { width: 100px; }
        .spreadsheet-table td { border-bottom: 1px solid #f3f4f6; border-right: 1px solid #f3f4f6; padding: 0; position: relative; }
        .spreadsheet-table td:first-child { border-left: 1px solid #f3f4f6; }
        .spreadsheet-table tbody tr:hover { background: #fafbfc; }
        .spreadsheet-table tbody tr.new-row { background: #f0f9ff; }
        .spreadsheet-table tbody tr.new-row:hover { background: #e0f2fe; }
        .cell-input { width: 100%; border: none; padding: 12px 16px; font-size: 14px; font-family: inherit; background: transparent; outline: none; min-width: 150px; }
        .cell-input:focus { background: white; box-shadow: inset 0 0 0 2px #3b82f6; }
        .cell-display { padding: 12px 16px; font-size: 14px; color: #1f2937; min-height: 44px; display: flex; align-items: center; }
        .cell-index { text-align: center; color: #9ca3af; font-weight: 500; font-size: 13px; }
        .status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 500; }
        .status-saved { background: #d1fae5; color: #065f46; }
        .status-new { background: #dbeafe; color: #1e40af; }
        .action-buttons { display: flex; gap: 4px; justify-content: center; padding: 8px; }
        .action-btn { padding: 6px; background: none; border: none; cursor: pointer; border-radius: 4px; color: #6b7280; transition: all 0.2s; }
        .action-btn:hover { background: #f3f4f6; color: #374151; }
        .action-btn.save { color: #10b981; }
        .action-btn.save:hover { background: #d1fae5; color: #059669; }
        .action-btn.delete { color: #ef4444; }
        .action-btn.delete:hover { background: #fee2e2; color: #dc2626; }
        .empty-state { text-align: center; padding: 80px 20px; color: #9ca3af; }
        .empty-state-icon { width: 80px; height: 80px; margin: 0 auto 20px; opacity: 0.5; }
        .empty-state h3 { font-size: 18px; color: #6b7280; margin-bottom: 8px; }
        .empty-state p { font-size: 14px; color: #9ca3af; }
        .toast { position: fixed; bottom: 24px; right: 24px; background: white; padding: 16px 20px; border-radius: 8px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); display: flex; align-items: center; gap: 12px; z-index: 1000; animation: slideIn 0.3s ease-out; }
        .toast-success { border-left: 4px solid #10b981; }
        .toast-error { border-left: 4px solid #ef4444; }
        .toast-icon { width: 20px; height: 20px; }
        .toast-message { font-size: 14px; color: #374151; font-weight: 500; }
        @keyframes slideIn { from { transform: translateX(400px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes slideOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(400px); opacity: 0; } }
        .spinner { border: 2px solid #f3f4f6; border-top: 2px solid #3b82f6; border-radius: 50%; width: 16px; height: 16px; animation: spin 0.8s linear infinite; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .search-box { position: relative; }
        .search-input { padding: 8px 12px 8px 36px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 14px; width: 250px; font-family: inherit; }
        .search-input:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
        .search-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #9ca3af; }
    </style>
</head>
<body>
    <div class="spreadsheet-app">
        <div class="app-header">
            <div class="app-title">
                <div class="app-title-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="9" y1="3" x2="9" y2="21"></line>
                        <line x1="3" y1="9" x2="21" y2="9"></line>
                        <line x1="3" y1="15" x2="21" y2="15"></line>
                    </svg>
                </div>
                <span><?= htmlspecialchars($form_title) ?></span>
            </div>
            <div class="header-actions">
                <button class="btn btn-secondary" onclick="window.close()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                    Close
                </button>
            </div>
        </div>
        
        <div class="toolbar">
            <div class="toolbar-left">
                <button class="btn btn-success" onclick="addNewRow()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    Add Row
                </button>
                <div class="toolbar-divider"></div>
                <div class="search-box">
                    <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.35-4.35"></path>
                    </svg>
                    <input type="text" class="search-input" placeholder="Search entries..." id="searchInput" oninput="searchEntries(this.value)">
                </div>
            </div>
            <div class="toolbar-right">
                <span class="stats-badge">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 11H3v10h6V11zM15 3H9v18h6V3zM21 8h-6v13h6V8z"></path>
                    </svg>
                    <span id="totalCount"><?= count($entries) ?></span> entries
                </span>
            </div>
        </div>
        
        <div class="spreadsheet-container">
            <div class="spreadsheet-wrapper">
                <table class="spreadsheet-table" id="spreadsheetTable">
                    <thead>
                        <tr>
                            <th class="col-index">#</th>
                            <?php foreach ($parsed_fields as $field): ?>
                                <th><?= htmlspecialchars($field['label']) ?></th>
                            <?php endforeach; ?>
                            <th class="col-status">Status</th>
                            <th class="col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="spreadsheetBody">
                        <?php if (empty($entries)): ?>
                            <tr>
                                <td colspan="<?= count($parsed_fields) + 3 ?>">
                                    <div class="empty-state">
                                        <svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                            <line x1="9" y1="9" x2="15" y2="9"></line>
                                            <line x1="9" y1="15" x2="15" y2="15"></line>
                                        </svg>
                                        <h3>No entries yet</h3>
                                        <p>Click "Add Row" to create your first entry</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($entries as $index => $entry): ?>
                                <tr data-entry-id="<?= $entry['id'] ?>">
                                    <td><div class="cell-display cell-index"><?= $index + 1 ?></div></td>
                                    <?php foreach ($parsed_fields as $field): ?>
                                        <td><div class="cell-display"><?= htmlspecialchars($entry['data'][$field['name']] ?? '') ?></div></td>
                                    <?php endforeach; ?>
                                    <td>
                                        <div class="cell-display">
                                            <span class="status-badge status-saved">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <polyline points="20 6 9 17 4 12"></polyline>
                                                </svg>
                                                Saved
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn delete" onclick="deleteEntry(<?= $entry['id'] ?>)" title="Delete">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        const formFields = <?= json_encode($parsed_fields) ?>;
        const formId = <?= $form_id ?>;
        let rowCounter = <?= count($entries) + 1 ?>;
        
        function addNewRow() {
            const tbody = document.getElementById('spreadsheetBody');
            const emptyState = tbody.querySelector('.empty-state');
            if (emptyState) tbody.innerHTML = '';
            
            const row = document.createElement('tr');
            row.className = 'new-row';
            row.dataset.isNew = 'true';
            
            let html = `<td><div class="cell-display cell-index">${rowCounter++}</div></td>`;
            formFields.forEach(field => {
                html += `<td><input type="text" class="cell-input" data-field="${field.name}" placeholder="${field.label}"></td>`;
            });
            html += `
                <td><div class="cell-display"><span class="status-badge status-new"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle></svg>New</span></div></td>
                <td><div class="action-buttons">
                    <button class="action-btn save" onclick="saveRow(this)" title="Save"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg></button>
                    <button class="action-btn delete" onclick="cancelRow(this)" title="Cancel"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
                </div></td>
            `;
            row.innerHTML = html;
            tbody.insertBefore(row, tbody.firstChild);
            row.querySelector('.cell-input').focus();
        }
        
        async function saveRow(button) {
            const row = button.closest('tr');
            const inputs = row.querySelectorAll('.cell-input');
            const data = {};
            inputs.forEach(input => { data[input.dataset.field] = input.value; });
            
            button.disabled = true;
            button.innerHTML = '<div class="spinner"></div>';
            
            try {
                const response = await fetch('save_spreadsheet_entry.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ form_id: formId, entry_data: data })
                });
                const result = await response.json();
                
                if (result.status === 'success') {
                    showToast('Entry saved successfully!', 'success');
                    row.classList.remove('new-row');
                    row.dataset.entryId = result.entry_id;
                    inputs.forEach(input => {
                        const td = input.parentElement;
                        td.innerHTML = `<div class="cell-display">${input.value}</div>`;
                    });
                    row.querySelectorAll('td')[formFields.length + 1].innerHTML = '<div class="cell-display"><span class="status-badge status-saved"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>Saved</span></div>';
                    row.querySelectorAll('td')[formFields.length + 2].innerHTML = `<div class="action-buttons"><button class="action-btn delete" onclick="deleteEntry(${result.entry_id})" title="Delete"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button></div>`;
                    updateTotalCount();
                } else {
                    showToast('Error: ' + result.message, 'error');
                    button.disabled = false;
                    button.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>';
                }
            } catch (error) {
                showToast('Failed to save entry', 'error');
                button.disabled = false;
            }
        }
        
        function cancelRow(button) {
            button.closest('tr').remove();
            rowCounter--;
            const tbody = document.getElementById('spreadsheetBody');
            if (tbody.children.length === 0) {
                tbody.innerHTML = `<tr><td colspan="${formFields.length + 3}"><div class="empty-state"><svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="9" x2="15" y2="9"></line><line x1="9" y1="15" x2="15" y2="15"></line></svg><h3>No entries yet</h3><p>Click "Add Row" to create your first entry</p></div></td></tr>`;
            }
        }
        
        async function deleteEntry(entryId) {
            if (!confirm('Are you sure you want to delete this entry?')) return;
            try {
                const response = await fetch('delete_spreadsheet_entry.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ entry_id: entryId })
                });
                const result = await response.json();
                if (result.status === 'success') {
                    showToast('Entry deleted successfully!', 'success');
                    document.querySelector(`tr[data-entry-id="${entryId}"]`).remove();
                    updateTotalCount();
                    const tbody = document.getElementById('spreadsheetBody');
                    if (tbody.children.length === 0) {
                        tbody.innerHTML = `<tr><td colspan="${formFields.length + 3}"><div class="empty-state"><svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="9" y1="9" x2="15" y2="9"></line><line x1="9" y1="15" x2="15" y2="15"></line></svg><h3>No entries yet</h3><p>Click "Add Row" to create your first entry</p></div></td></tr>`;
                    }
                } else {
                    showToast('Error: ' + result.message, 'error');
                }
            } catch (error) {
                showToast('Failed to delete entry', 'error');
            }
        }
        
        function updateTotalCount() {
            document.getElementById('totalCount').textContent = document.querySelectorAll('tr[data-entry-id]').length;
        }
        
        function searchEntries(query) {
            const rows = document.querySelectorAll('tbody tr[data-entry-id]');
            const lowerQuery = query.toLowerCase();
            rows.forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(lowerQuery) ? '' : 'none';
            });
        }
        
        function showToast(message, type) {
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            const icon = type === 'success' ? '<svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>' : '<svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>';
            toast.innerHTML = `${icon}<span class="toast-message">${message}</span>`;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                addNewRow();
            }
        });
    </script>
</body>
</html>
