<?php
session_start();
include '../config.php';

// Security checks
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php");
    exit;
}

// Check if form ID exists
if (!isset($_GET['id'])) {
    header("Location: entries.php");
    exit;
}

$form_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// *** NEW: CHECK IF EDITING AN EXISTING ENTRY ***
$edit_entry_id = isset($_GET['entry_id']) ? intval($_GET['entry_id']) : null;
$is_editing = false;
$entry_data = [];

// Validate Form Assignment
$stmt = $conn->prepare("SELECT f.id, f.title, f.form_json FROM forms f INNER JOIN users u ON u.form_id = f.id WHERE f.id = ? AND u.id = ?");
$stmt->bind_param("ii", $form_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$form = $result->fetch_assoc();
$stmt->close();

if (!$form) {
    header("Location: entries.php");
    exit;
}

// *** IF EDITING: FETCH EXISTING DATA ***
if ($edit_entry_id) {
    $stmt = $conn->prepare("SELECT entry_data FROM form_entries WHERE id = ? AND user_id = ? AND form_id = ?");
    $stmt->bind_param("iii", $edit_entry_id, $user_id, $form_id);
    $stmt->execute();
    $edit_result = $stmt->get_result();
    if ($edit_row = $edit_result->fetch_assoc()) {
        $entry_data = json_decode($edit_row['entry_data'], true) ?: [];
        $is_editing = true;
    }
    $stmt->close();
}

// Get User Info (Logo & Text)
$stmt = $conn->prepare("SELECT logo_path, logo_text, company_name, username FROM users WHERE id = ?");
$logo_text = "";
$user_logo = "";

if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_info = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($user_info) {
        $user_logo = $user_info['logo_path'] ?? "";
        $logo_text = $user_info['logo_text'] ?? "";
    }
} else {
    // Fallback if logo_text column doesn't exist yet
    $stmt = $conn->prepare("SELECT logo_path, company_name, username FROM users WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user_info = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $user_logo = $user_info['logo_path'] ?? "";
    }
}

// Check if this is a print request
$is_print = isset($_GET['print']) && $_GET['print'] == '1';

// Decode form
$form_json = json_decode($form['form_json'], true);
$is_html_form = isset($form_json['type']) && $form_json['type'] === 'html';
$message = "";
$logo_path = $user_logo;

// *** HANDLE FORM SUBMISSION ***
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_data = [];
    
    // Collect Data
    if ($is_html_form) {
        foreach ($_POST as $key => $value) {
            if ($key !== 'logo' && $key !== 'form_data') {
                $submitted_data[$key] = $value;
            }
        }
        if (isset($_POST['form_data'])) {
            $submitted_data = array_merge($submitted_data, $_POST['form_data']);
        }
    } else {
        $submitted_data = $_POST['form_data'] ?? [];
    }
    
    // Handle Logo Upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = "../uploads/user_logos/";
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
        $file_extension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $new_filename = "user_logo_" . $user_id . "_" . time() . "." . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)) {
            $new_logo_path = "uploads/user_logos/" . $new_filename;
            
            // Delete old logo if exists
            if ($user_logo && file_exists("../" . $user_logo)) { unlink("../" . $user_logo); }

            // Update user logo in DB
            $logo_stmt = $conn->prepare("UPDATE users SET logo_path = ? WHERE id = ?");
            $logo_stmt->bind_param("si", $new_logo_path, $user_id);
            $logo_stmt->execute();
            $user_logo = $new_logo_path; 
        }
    }
    
    $entry_json = json_encode($submitted_data);
    $print_after_save = isset($_POST['print_after_save']) && $_POST['print_after_save'] === '1';
    
    $final_entry_id = null;

    // *** DECIDE: UPDATE OR INSERT ***
    if ($is_editing) {
        // UPDATE Existing Entry
        $stmt = $conn->prepare("UPDATE form_entries SET entry_data = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sii", $entry_json, $edit_entry_id, $user_id);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Entry updated successfully!";
            $final_entry_id = $edit_entry_id;
        } else {
            $message = "<div class='error-message'>Error updating form.</div>";
        }
    } else {
        // INSERT New Entry
        $stmt = $conn->prepare("INSERT INTO form_entries (form_id, user_id, entry_data) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $form_id, $user_id, $entry_json);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Form entry saved successfully!";
            $final_entry_id = $conn->insert_id;
        } else {
            $message = "<div class='error-message'>Error saving form.</div>";
        }
    }
    $stmt->close();
    
    // Redirect
    if ($final_entry_id) {
        // Send Notification
        include_once '../includes/EmailHelper.php';
        $action_type = $is_editing ? "Updated" : "New Entry";
        $subject = "Form Activity: " . $action_type;
        $body = "<p>User <strong>" . htmlspecialchars($_SESSION['username']) . "</strong> has " . strtolower($action_type) . " an entry.</p>";
        $body .= "<p>Form: " . htmlspecialchars($form['title']) . "</p>";
        $body .= "<p>Entry ID: " . $final_entry_id . "</p>";
        $body .= "<p>Time: " . date('Y-m-d H:i:s') . "</p>";
        @EmailHelper::sendNotification($subject, $body);

        if ($print_after_save) {
            header("Location: print-form.php?entry_id=" . $final_entry_id);
        } else {
            header("Location: entries.php");
        }
        exit;
    }
    
    // If we are here, update $entry_data to reflect posted data (in case of error)
    $entry_data = $submitted_data;
}

function e_data($data, $key, $default = '') {
    return htmlspecialchars($data[$key] ?? $default);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $is_editing ? 'Edit Entry' : 'Fill Form' ?> - <?= htmlspecialchars($form['title']) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css" />
  <link rel="stylesheet" href="../assets/css/fill-form-professional.css" />
  <style>
    @media print { .import-tools, .save-btn, .save-print-btn, .dashboard-sidebar, .main-header { display: none !important; } input[type="date"]::-webkit-calendar-picker-indicator { display: none !important; } }
    .import-tools { background: #eef2f7; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #dbeafe; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
    .tool-btn { background: white; border: 1px solid #ccc; padding: 8px 15px; border-radius: 5px; cursor: pointer; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 5px; transition: all 0.2s; }
    .tool-btn:hover { background: #f8f9fa; border-color: #bbb; }
    .tool-btn.green { color: #166534; border-color: #bbf7d0; background: #f0fdf4; }
    .tool-btn.blue { color: #1e40af; border-color: #bfdbfe; background: #eff6ff; }
    .tool-info { font-size: 12px; color: #666; margin-left: auto; }
    .edit-badge { background: #fff7ed; color: #c2410c; border: 1px solid #fdba74; padding: 5px 10px; border-radius: 4px; font-weight: bold; display: inline-block; margin-bottom: 10px; }
  </style>
</head>
<body>

<?php if (!$is_print): ?>
<div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>
  <main class="main-content">
    <?php include 'includes/header.php'; ?>
    <section class="content-area">
<?php endif; ?>

      <div class="fillable-form-wrapper">
        <?php if (!$is_print): ?> 
            <?= $message ?> 
            <?php if($is_editing): ?>
                <div class="edit-badge">✏️ Editing Existing Entry #<?= $edit_entry_id ?></div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!$is_print): ?>
        <div class="import-tools">
            <div style="font-weight:bold; margin-right:10px;">📊 Google Sheets Integration:</div>
            <button type="button" class="tool-btn blue" onclick="downloadCSVTemplate()"><span>⬇️ Download Template</span></button>
            <button type="button" class="tool-btn green" onclick="document.getElementById('csvInput').click()"><span>⬆️ Import Filled Sheet</span></button>
            <input type="file" id="csvInput" accept=".csv" style="display: none;" onchange="importCSVData(this)">
            <div class="tool-info">Download template > Fill in Excel > Import here</div>
        </div>
        <?php endif; ?>

        <form id="fillableForm" method="POST" enctype="multipart/form-data">
            <?php if (!$is_html_form): ?>
                <div class="html-form-section">
                    <h3 class="section-title"><?= htmlspecialchars($form['title']) ?></h3>
                    <p>This section is for JSON forms.</p>
                </div>
            <?php endif; ?>

<?php if ($is_html_form): ?>
    <?php
    $html_content = $form_json['content'] ?? '';
    $html_content = html_entity_decode($html_content);

    if ($user_logo && file_exists("../" . $user_logo)) {
        $html_content = preg_replace('/(<img[^>]*src=["\'])placeholder-logo\.png(["\'][^>]*>)/i', '$1../' . htmlspecialchars($user_logo) . '$2', $html_content);
    }
    if ($logo_text) {
        $html_content = preg_replace('/(<div[^>]*class="logo-text"[^>]*>).*?(<\/div>)/is', '$1' . nl2br(htmlspecialchars($logo_text)) . '$2', $html_content);
        $html_content = preg_replace('/(<div[^>]*class="header-logo"[^>]*>.*?<img[^>]*>.*?<div[^>]*>).*?(<\/div>\s*<\/div>)/is', '$1' . nl2br(htmlspecialchars($logo_text)) . '$2', $html_content);
    }

    $parsed_fields = [];
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html_content, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);
    $inputs = $xpath->query('//input[@name]');

    if ($inputs->length > 0) {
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
            $name = preg_replace('/[\[\]_]+/', ' ', $name);
            return ucwords(trim($name));
        }

        foreach ($inputs as $input) {
            $type = strtolower($input->getAttribute('type') ?: 'text');
            if (in_array($type, ['hidden', 'submit', 'button', 'reset', 'image', 'file'])) continue;
            $name = $input->getAttribute('name');
            $parsed_fields[] = [
                'element' => 'input', 'input_type' => $type, 'name' => $name,
                'label' => getFieldLabel($input, $xpath), 'value' => $entry_data[$name] ?? ''
            ];
        }
        foreach ($xpath->query('//textarea[@name]') as $textarea) {
            $name = $textarea->getAttribute('name');
            $parsed_fields[] = [
                'element' => 'textarea', 'name' => $name,
                'label' => getFieldLabel($textarea, $xpath), 'value' => $entry_data[$name] ?? ''
            ];
        }
        foreach ($xpath->query('//select[@name]') as $select) {
            $name = $select->getAttribute('name');
            $options = [];
            foreach ($xpath->query('.//option', $select) as $option) {
                $optValue = $option->getAttribute('value');
                $options[] = [
                    'value' => $optValue, 'text' => trim($option->textContent),
                    'selected' => ($optValue == ($entry_data[$name] ?? ''))
                ];
            }
            $parsed_fields[] = [
                'element' => 'select', 'name' => $name,
                'label' => getFieldLabel($select, $xpath), 'options' => $options
            ];
        }
    } else {
        // Regex Fallback
        preg_match_all('/<input[^>]+name=["\']([^"\']+)["\'][^>]*>/i', $html_content, $matches);
        if (!empty($matches[1])) {
            foreach ($matches[1] as $key => $name) {
                $tag = $matches[0][$key];
                $type = 'text';
                if (preg_match('/type=["\']([^"\']+)["\']/i', $tag, $typeMatch)) $type = strtolower($typeMatch[1]);
                if (in_array($type, ['hidden', 'submit', 'button'])) continue;
                $parsed_fields[] = [
                    'element' => 'input', 'input_type' => $type, 'name' => $name,
                    'label' => ucwords(str_replace('_', ' ', $name)), 'value' => $entry_data[$name] ?? ''
                ];
            }
        }
        preg_match_all('/<textarea[^>]+name=["\']([^"\']+)["\'][^>]*>/i', $html_content, $matches);
        if (!empty($matches[1])) {
            foreach ($matches[1] as $name) {
                $parsed_fields[] = ['element' => 'textarea', 'name' => $name, 'label' => ucwords(str_replace('_', ' ', $name)), 'value' => $entry_data[$name] ?? ''];
            }
        }
    }
    ?>

    <div class="html-form-section">
        <h3 class="section-title"><?= htmlspecialchars($form['title']) ?></h3>
        <div class="html-form-clean-wrapper">
            <?php if (empty($parsed_fields)): ?>
                <div style="background:#fff3cd; padding:10px; border:1px solid #ffeeba; color:#856404;">
                    <p><strong>Warning:</strong> Fields not detected. Check HTML.</p>
                </div>
            <?php else: ?>
                <div class="clean-form-grid">
                    <?php foreach ($parsed_fields as $field): ?>
                        <div class="form-field-group compact">
                            <label><?= htmlspecialchars($field['label']) ?></label>
                            <?php if ($field['element'] === 'input'): ?>
                                <?php if (in_array($field['input_type'], ['checkbox', 'radio'])): ?>
                                    <input type="<?= $field['input_type'] ?>" name="<?= $field['name'] ?>" 
                                           value="<?= htmlspecialchars($field['value'] ?: '1') ?>" 
                                           data-csv-key="<?= $field['name'] ?>"
                                           <?= ($field['value'] == '1' || $field['value'] === 'on' || ($field['value'] && $field['value'] == ($entry_data[$field['name']] ?? ''))) ? 'checked' : '' ?>>
                                <?php else: ?>
                                    <input type="<?= $field['input_type'] ?>" name="<?= $field['name'] ?>" 
                                           value="<?= htmlspecialchars($field['value']) ?>"
                                           data-csv-key="<?= $field['name'] ?>">
                                <?php endif; ?>
                            <?php elseif ($field['element'] === 'textarea'): ?>
                                <textarea name="<?= $field['name'] ?>" rows="3" data-csv-key="<?= $field['name'] ?>"><?= htmlspecialchars($field['value']) ?></textarea>
                            <?php elseif ($field['element'] === 'select'): ?>
                                <select name="<?= $field['name'] ?>" data-csv-key="<?= $field['name'] ?>">
                                    <?php foreach ($field['options'] as $opt): ?>
                                        <option value="<?= htmlspecialchars($opt['value']) ?>" <?= $opt['selected'] ? 'selected' : '' ?>><?= htmlspecialchars($opt['text']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div id="formio-builder"></div>
<?php endif; ?>

                    <?php if (!$is_print): ?>
                    <div class="form-actions">
                        <button type="submit" name="print_after_save" value="0" class="save-btn"><?= $is_editing ? 'Update' : 'Save' ?> Form</button>
                        <button type="submit" name="print_after_save" value="1" class="save-print-btn" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); margin-left: 10px;"><?= $is_editing ? 'Update' : 'Save' ?> & Print</button>
                    </div>
                    <?php endif; ?>
                </form>
            </div>

<?php if (!$is_print): ?>
        </section>
    </main>
</div>
<script>
function downloadCSVTemplate() {
    const inputs = document.querySelectorAll('input[name], textarea[name], select[name]');
    let headers = [];
    inputs.forEach(input => {
        let name = input.getAttribute('name');
        name = name.replace('form_data[', '').replace(']', '');
        if (!headers.includes(name) && name !== 'logo' && name !== 'print_after_save') headers.push(name);
    });
    let csvContent = "data:text/csv;charset=utf-8," + headers.join(",") + "\r\n";
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "template.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function importCSVData(input) {
    const file = input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const text = e.target.result;
        const rows = text.split("\n");
        if (rows.length < 2) return alert("Empty CSV");
        const headers = rows[0].split(",").map(h => h.trim().replace(/['"]+/g, ''));
        const dataRow = rows[1].split(",").map(d => d.trim().replace(/['"]+/g, ''));
        headers.forEach((header, index) => {
            if (!dataRow[index]) return;
            const val = dataRow[index];
            let field = document.querySelector(`[name="${header}"]`) || document.querySelector(`[name="form_data[${header}]"]`);
            if (field) {
                if (field.type === "checkbox" || field.type === "radio") {
                    if (val.toLowerCase() === "yes" || val === "1" || val.toLowerCase() === "on" || val == field.value) field.checked = true;
                } else {
                    field.value = val;
                }
            }
        });
        alert("Data Imported!");
        input.value = '';
    };
    reader.readAsText(file);
}
document.getElementById('logoInput')?.addEventListener('change', function() {
    if (this.files.length > 0) {
        const formData = new FormData(document.getElementById('fillableForm'));
        fetch(window.location.href, { method: 'POST', body: formData }).then(r => r.text()).then(() => location.reload());
    }
});
</script>
<script src="../assets/js/admin.js"></script>
<?php endif; ?>
</body>
</html>