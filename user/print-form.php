<?php
session_start();
include '../config.php';

// Security checks
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user' || !isset($_GET['entry_id'])) {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$entry_id = intval($_GET['entry_id']);

// Fetch data
$stmt = $conn->prepare("
    SELECT fe.entry_data, f.form_json, u.logo_path
    FROM form_entries fe
    JOIN forms f ON fe.form_id = f.id
    JOIN users u ON fe.user_id = u.id
    WHERE fe.id = ? AND fe.user_id = ?
");
$stmt->bind_param("ii", $entry_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$entry_row = $result->fetch_assoc();
$stmt->close();

if (!$entry_row) {
    echo "Error: Entry not found.";
    exit;
}

// Send Print Notification
include_once '../includes/EmailHelper.php';
$subject = "User Printed Form";
$body = "<p>User <strong>" . htmlspecialchars($_SESSION['username']) . "</strong> (ID: " . $user_id . ") viewed the print page for an entry.</p>";
$body .= "<p>Entry ID: " . $entry_id . "</p>";
$body .= "<p>Time: " . date('Y-m-d H:i:s') . "</p>";
@EmailHelper::sendNotification($subject, $body);

$form_json  = json_decode($entry_row['form_json'], true);
$entry_data = json_decode($entry_row['entry_data'], true) ?: [];
$user_logo  = $entry_row['logo_path'] ?? "";
$html_content = $form_json['content'] ?? '';

// Replace Logo
if ($user_logo && file_exists("../" . $user_logo)) {
    $html_content = preg_replace(
        '/(<img[^>]*src=["\'])(?:..\/)?placeholder-logo\.png(["\'][^>]*>)/i',
        '$1../' . htmlspecialchars($user_logo) . '$2',
        $html_content
    );
}

// Inject Data
libxml_use_internal_errors(true);
$dom = new DOMDocument();
$dom->loadHTML('<?xml encoding="UTF-8">' . $html_content, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
libxml_clear_errors();
$xpath = new DOMXPath($dom);

// Fill Inputs
foreach ($xpath->query('//input[@name]') as $input) {
    $name = $input->getAttribute('name');
    if (isset($entry_data[$name])) {
        $type = strtolower($input->getAttribute('type'));
        $db_value = trim($entry_data[$name]);
        
        if ($type === 'checkbox' || $type === 'radio') {
            $html_value = trim($input->getAttribute('value'));
            if (
                strcasecmp($db_value, $html_value) === 0 || 
                $db_value === 'on' || 
                $db_value === 'yes' || 
                $db_value === '1'
            ) {
                $input->setAttribute("checked", "checked");
            }
        } else {
            $currentClass = $input->getAttribute('class');
            $input->setAttribute("class", $currentClass . " auto-size-input");
            $input->setAttribute("value", htmlspecialchars($entry_data[$name]));
        }
    }
}

// Fill Textareas
foreach ($xpath->query('//textarea[@name]') as $textarea) {
    $name = $textarea->getAttribute('name');
    if (isset($entry_data[$name])) {
        $currentClass = $textarea->getAttribute('class');
        $textarea->setAttribute("class", $currentClass . " auto-size-text");
        $textarea->nodeValue = htmlspecialchars($entry_data[$name]);
    }
}

// Fill Selects
foreach ($xpath->query('//select[@name]') as $select) {
    $name = $select->getAttribute('name');
    if (isset($entry_data[$name])) {
        foreach ($xpath->query('.//option', $select) as $option) {
            if ($option->getAttribute('value') == $entry_data[$name]) {
                $option->setAttribute('selected', 'selected');
            }
        }
    }
}
$filled_html = $dom->saveHTML();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Form</title>
    <style>
        /* ========================================
           GLOBAL SETTINGS
           ======================================== */
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
            box-sizing: border-box;
        }

        body {
            background: #525659;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        /* ========================================
           PAGE CONTAINER
           ======================================== */
        .page {
            min-height: 297mm;
            padding: 10mm 15mm;
            margin: 20px auto;
            background: white;
            position: relative;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.3);
        }

        /* ========================================
           PRINT MODE (A4 Fixes)
           ======================================== */
        @media print {
            @page {
                size: A4;
                margin: 0;
            }
            
            html, body {
                background: white !important;
                height: 297mm;
            }

            .page {
                margin: 0 !important;
                width: 100% !important;
                box-shadow: none !important;
                border: none !important;
                padding: 10mm 15mm !important;
            }
            
            .print-btn { display: none !important; }
            
            input[type="radio"] { -webkit-appearance: radio !important; border: 1px solid #000 !important; }
            input[type="checkbox"] { -webkit-appearance: checkbox !important; border: 1px solid #000 !important; }
        }

        /* ========================================
           FORM STYLING
           ======================================== */
        .print-btn {
            position: fixed;
            top: 20px; right: 20px;
            padding: 10px 20px;
            background: #007bff; color: white;
            font-weight: bold; border: none; cursor: pointer;
            border-radius: 5px;
            z-index: 1000;
        }

        .form-row { display: flex; width: 100%; flex-wrap: wrap; gap: 10px; margin-bottom: 10px; align-items: flex-end; }
        .form-group { flex: 1; display: flex; flex-direction: column; }
        
        input[type="text"], input[type="date"], textarea, select {
            border: none;
            border-bottom: 1px solid #000;
            background: transparent;
            width: 100%;
            font-family: inherit;
            font-size: 12px;
            outline: none;
            color: #000;
            padding: 0 5px;
        }
        
        textarea {
            resize: none;
            overflow: hidden;
            display: block;
            height: auto;
            min-height: 18px;
        }

        .checkbox-group { display: flex; align-items: center; gap: 10px; margin-top: 5px; }
        .form-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        img { max-height: 50px; width: auto; }
    </style>
</head>
<body>

    <button class="print-btn" onclick="window.print()">🖨️ Print Form</button>

    <div class="page">
        <?php echo $filled_html; ?>
    </div>

    <script>
        window.onload = function() {
            // Auto-resize textareas
            const textareas = document.querySelectorAll('textarea');
            textareas.forEach(el => {
                let fontSize = 12;
                el.style.fontSize = fontSize + 'px';
                while (el.scrollHeight > el.clientHeight && fontSize > 6) {
                    fontSize -= 0.5;
                    el.style.fontSize = fontSize + 'px';
                }
            });

            // Auto-resize Inputs
            const inputs = document.querySelectorAll('input[type="text"], input[type="email"]');
            inputs.forEach(el => {
                let fontSize = 12;
                el.style.fontSize = fontSize + 'px';
                while (el.scrollWidth > el.clientWidth && fontSize > 6) {
                    fontSize -= 0.5;
                    el.style.fontSize = fontSize + 'px';
                }
            });
        };
    </script>

</body>
</html>
