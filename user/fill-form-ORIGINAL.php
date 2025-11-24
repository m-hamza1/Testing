<?php
session_start();
include '../config.php';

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

// Validate if this form is assigned to this user
$stmt = $conn->prepare("
    SELECT f.id, f.title, f.form_json 
    FROM forms f 
    INNER JOIN users u ON u.form_id = f.id 
    WHERE f.id = ? AND u.id = ?
");
$stmt->bind_param("ii", $form_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$form = $result->fetch_assoc();
$stmt->close();

if (!$form) {
    header("Location: entries.php");
    exit;
}

// Get user's default logo and logo text
$stmt = $conn->prepare("SELECT logo_path, logo_text, company_name, username FROM users WHERE id = ?");

if ($stmt === false) {
    $stmt = $conn->prepare("SELECT logo_path, company_name, username FROM users WHERE id = ?");
        $entry_data = [];
        foreach ($_POST as $key => $value) {
            if ($key !== 'logo' && $key !== 'form_data') {
                $entry_data[$key] = $value;
            }
        }
        if (isset($_POST['form_data'])) {
            $entry_data = array_merge($entry_data, $_POST['form_data']);
        }
    } else {
        $entry_data = $_POST['form_data'] ?? [];
    }
    
    // Handle logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = "../uploads/user_logos/";
        if (!file_exists($upload_dir)) { mkdir($upload_dir, 0777, true); }
        
        $file_extension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $new_filename = "user_logo_" . $user_id . "_" . time() . "." . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)) {
            $new_logo_path = "uploads/user_logos/" . $new_filename;
            if ($user_logo && file_exists("../" . $user_logo)) { unlink("../" . $user_logo); }
            
            $logo_stmt = $conn->prepare("UPDATE users SET logo_path = ? WHERE id = ?");
            $logo_stmt->bind_param("si", $new_logo_path, $user_id);
            $logo_stmt->execute();
            $logo_stmt->close();
            
            $user_logo = $new_logo_path; 
        }
    }
    
    $entry_json = json_encode($entry_data);
    $print_after_save = isset($_POST['print_after_save']) && $_POST['print_after_save'] === '1';
    
    $stmt = $conn->prepare("INSERT INTO form_entries (form_id, user_id, entry_data) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $form_id, $user_id, $entry_json);
    
    if ($stmt->execute()) {
        $entry_id = $conn->insert_id;
        $_SESSION['entry_added'] = true;
        $_SESSION['success_message'] = "Form entry saved successfully!";
        
        if ($print_after_save) {
            header("Location: print-form.php?entry_id=" . $entry_id);
            exit;
        }
        header("Location: entries.php");
        exit;
    } else {
        $message = "<div class='error-message'>âœ— Error saving form. Please try again.</div>";
    }
    $stmt->close();
    $entry_data = [];
    $logo_path = $user_logo;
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
  <title>Fill Form - <?= htmlspecialchars($form['title']) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css" />
  <link rel="stylesheet" href="../assets/css/fill-form-professional.css" />
  <style>
    @media print {
      input[type="date"]::-webkit-calendar-picker-indicator,
      input[type="datetime-local"]::-webkit-calendar-picker-indicator,
      input[type="time"]::-webkit-calendar-picker-indicator { display: none !important; }
    }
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
        <?php if (!$is_print): ?> <?= $message ?> <?php endif; ?>

        <form id="fillableForm" method="POST" enctype="multipart/form-data">
            <?php if (!$is_html_form): ?>
                <div class="html-form-section">
                    <h3 class="section-title"><?= htmlspecialchars($form['title']) ?></h3>
                    <p>This section is for JSON forms.</p>
                </div>
            <?php endif; ?>

<?php if ($is_html_form): ?>
    <?php
    // 1. Get Content
    $html_content = $form_json['content'] ?? '';

    // 2. CRITICAL FIX: Decode HTML entities if they exist (converts &lt; to <)
    $html_content = html_entity_decode($html_content);

    // 3. Replace Logo & Text
    if ($user_logo && file_exists("../" . $user_logo)) {
        $html_content = preg_replace('/(<img[^>]*src=["\'])placeholder-logo\.png(["\'][^>]*>)/i', '$1../' . htmlspecialchars($user_logo) . '$2', $html_content);
    }
    if ($logo_text) {
        $html_content = preg_replace('/(<div[^>]*class="logo-text"[^>]*>).*?(<\/div>)/is', '$1' . nl2br(htmlspecialchars($logo_text)) . '$2', $html_content);
        $html_content = preg_replace('/(<div[^>]*class="header-logo"[^>]*>.*?<img[^>]*>.*?<div[^>]*>).*?(<\/div>\s*<\/div>)/is', '$1' . nl2br(htmlspecialchars($logo_text)) . '$2', $html_content);
    }

    // 4. PARSING LOGIC (Robust)
    $parsed_fields = [];
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    // Attempt to load HTML
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html_content, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    
    $xpath = new DOMXPath($dom);
    $inputs = $xpath->query('//input[@name]');

    // --- PLAN A: DOMDocument Parsing ---
    if ($inputs->length > 0) {
        // Helper function for labels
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

        // Extract Inputs
        foreach ($inputs as $input) {
            $type = strtolower($input->getAttribute('type') ?: 'text');
            if (in_array($type, ['hidden', 'submit', 'button', 'reset', 'image', 'file'])) continue;
            $name = $input->getAttribute('name');
            $parsed_fields[] = [
                'element' => 'input', 'input_type' => $type, 'name' => $name,
                'label' => getFieldLabel($input, $xpath), 'value' => $entry_data[$name] ?? ''
            ];
        }
        // Extract Textareas
        foreach ($xpath->query('//textarea[@name]') as $textarea) {
            $name = $textarea->getAttribute('name');
            $parsed_fields[] = [
                'element' => 'textarea', 'name' => $name,
                'label' => getFieldLabel($textarea, $xpath), 'value' => $entry_data[$name] ?? ''
            ];
        }
        // Extract Selects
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
    } 
    // --- PLAN B: Regex Fallback (If DOM fails) ---
    else {
        // Find Inputs
        preg_match_all('/<input[^>]+name=["\']([^"\']+)["\'][^>]*>/i', $html_content, $matches);
        if (!empty($matches[1])) {
            foreach ($matches[1] as $key => $name) {
                $tag = $matches[0][$key];
                $type = 'text';
                if (preg_match('/type=["\']([^"\']+)["\']/i', $tag, $typeMatch)) {
                    $type = strtolower($typeMatch[1]);
                }
                if (in_array($type, ['hidden', 'submit', 'button'])) continue;

                $parsed_fields[] = [
                    'element' => 'input', 'input_type' => $type, 'name' => $name,
                    'label' => ucwords(str_replace('_', ' ', $name)), 'value' => $entry_data[$name] ?? ''
                ];
            }
        }
        // Find Textareas
        preg_match_all('/<textarea[^>]+name=["\']([^"\']+)["\'][^>]*>/i', $html_content, $matches);
        if (!empty($matches[1])) {
            foreach ($matches[1] as $name) {
                $parsed_fields[] = [
                    'element' => 'textarea', 'name' => $name,
                    'label' => ucwords(str_replace('_', ' ', $name)), 'value' => $entry_data[$name] ?? ''
                ];
            }
        }
        // Find Selects
        preg_match_all('/<select[^>]+name=["\']([^"\']+)["\'][^>]*>/i', $html_content, $matches);
        if (!empty($matches[1])) {
            foreach ($matches[1] as $name) {
                $parsed_fields[] = [
                    'element' => 'select', 'name' => $name,
                    'label' => ucwords(str_replace('_', ' ', $name)), 'options' => [] // Parsing regex options is hard, leaving basic
                ];
            }
        }
    }
    ?>

    <div class="html-form-section">
        <h3 class="section-title"><?= htmlspecialchars($form['title']) ?></h3>
        <div class="html-form-clean-wrapper">
            <?php if (empty($parsed_fields)): ?>
                <div style="background:#fff3cd; padding:10px; border:1px solid #ffeeba; color:#856404;">
                    <p><strong>Warning:</strong> Fields still not detected.</p>
                    <p>This usually happens if the HTML contains no <code>name="..."</code> attributes or is severely malformed.</p>
                </div>
            <?php else: ?>
                <div class="clean-form-grid">
                    <?php foreach ($parsed_fields as $field): ?>
                        <div class="form-field-group compact">
                            <label><?= htmlspecialchars($field['label']) ?></label>

                            <?php if ($field['element'] === 'input'): ?>
                                <?php if (in_array($field['input_type'], ['checkbox', 'radio'])): ?>
                                    <input type="<?= $field['input_type'] ?>" name="<?= $field['name'] ?>" 
                                           value="1" <?= ($field['value'] == '1' || $field['value'] === 'on') ? 'checked' : '' ?>>
                                <?php else: ?>
                                    <input type="<?= $field['input_type'] ?>" name="<?= $field['name'] ?>" value="<?= htmlspecialchars($field['value']) ?>">
                                <?php endif; ?>

                            <?php elseif ($field['element'] === 'textarea'): ?>
                                <textarea name="<?= $field['name'] ?>" rows="3"><?= htmlspecialchars($field['value']) ?></textarea>

                            <?php elseif ($field['element'] === 'select'): ?>
                                <select name="<?= $field['name'] ?>">
                                    <?php foreach ($field['options'] as $opt): ?>
                                        <option value="<?= htmlspecialchars($opt['value']) ?>" <?= $opt['selected'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($opt['text']) ?>
                                        </option>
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
                        <button type="submit" name="print_after_save" value="0" class="save-btn">Save Form</button>
                        <button type="submit" name="print_after_save" value="1" class="save-print-btn" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); margin-left: 10px;">Save & Print</button>
                    </div>
                    <?php endif; ?>
                </form>
            </div>

<?php if (!$is_print): ?>
        </section>
    </main>
</div>
<?php endif; ?>

<?php if (!$is_print): ?>
<script>
document.getElementById('logoInput')?.addEventListener('change', function() {
    if (this.files.length > 0) {
        const formData = new FormData(document.getElementById('fillableForm'));
        fetch(window.location.href, { method: 'POST', body: formData })
        .then(response => response.text()).then(() => { location.reload(); });
    }
});
</script>
<script src="../assets/js/admin.js"></script>
<?php endif; ?>
</body>
</html>