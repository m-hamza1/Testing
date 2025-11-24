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
    SELECT fe.entry_data, fe.form_id, f.form_json, u.logo_path, f.title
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
    header("Location: entries.php");
    exit;
}

$form_id    = $entry_row['form_id'] ?? 0;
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

// Inject Data using DOMDocument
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
            $input->setAttribute("value", htmlspecialchars($entry_data[$name]));
        }
    }
    $input->setAttribute("disabled", "disabled");
}

// Fill Textareas
foreach ($xpath->query('//textarea[@name]') as $textarea) {
    $name = $textarea->getAttribute('name');
    if (isset($entry_data[$name])) {
        $textarea->nodeValue = htmlspecialchars($entry_data[$name]);
    }
    $textarea->setAttribute("disabled", "disabled");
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
    $select->setAttribute("disabled", "disabled");
}
$filled_html = $dom->saveHTML();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>View Entry - <?= htmlspecialchars($entry_row['title']) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  
  <style>
    /* Content Area Styling */
    .content-area {
        padding: 30px;
        max-width: 1400px;
        margin: 0 auto;
        width: 100%;
    }

    /* Page Header */
    .page-header {
        margin-bottom: 30px;
    }

    .page-header h1 {
        font-size: 28px;
        font-weight: 700;
        color: #fff;
        margin-bottom: 8px;
        background: linear-gradient(135deg, #fff, #99CD34);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .page-header p {
        color: rgba(255,255,255,0.6);
        font-size: 14px;
    }

    /* --- Action Bar (Buttons) --- */
    .action-bar {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        margin-bottom: 30px;
        flex-wrap: wrap;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 12px 24px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        backdrop-filter: blur(8px);
        position: relative;
        overflow: hidden;
    }

    .btn::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(255,255,255,0.1);
        transform: translate(-50%, -50%);
        transition: width 0.6s, height 0.6s;
    }

    .btn:hover::before {
        width: 300px;
        height: 300px;
    }

    .btn svg { 
        width: 18px; 
        height: 18px;
        position: relative;
        z-index: 1;
    }

    .btn span {
        position: relative;
        z-index: 1;
    }

    .btn-back { 
        background: linear-gradient(135deg, rgba(255,255,255,0.08), rgba(255,255,255,0.04)); 
        color: rgba(255,255,255,0.8); 
        border: 1px solid rgba(255,255,255,0.12);
    }
    .btn-back:hover { 
        background: linear-gradient(135deg, rgba(255,255,255,0.15), rgba(255,255,255,0.08)); 
        color: #fff; 
        border-color: rgba(255,255,255,0.2);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.3);
    }

    .btn-edit { 
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.15), rgba(245, 158, 11, 0.08)); 
        color: #fbbf24; 
        border: 1px solid rgba(245, 158, 11, 0.3); 
    }
    .btn-edit:hover { 
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.25), rgba(245, 158, 11, 0.15)); 
        border-color: rgba(245, 158, 11, 0.5);
        transform: translateY(-2px); 
        box-shadow: 0 8px 20px rgba(245, 158, 11, 0.3);
    }

    .btn-print { 
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(16, 185, 129, 0.08)); 
        color: #34d399; 
        border: 1px solid rgba(16, 185, 129, 0.3); 
    }
    .btn-print:hover { 
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.25), rgba(16, 185, 129, 0.15)); 
        border-color: rgba(16, 185, 129, 0.5);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3);
    }


    /* --- Main Form Container (Premium Glassmorphism) --- */
    .view-form-container {
        background: linear-gradient(180deg, rgba(255,255,255,0.08), rgba(255,255,255,0.03));
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 24px;
        padding: 50px;
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        box-shadow: 
            0 20px 60px -12px rgba(0, 0, 0, 0.5),
            inset 0 1px 0 rgba(255,255,255,0.1),
            0 0 0 1px rgba(255,255,255,0.05);
        max-width: 1000px;
        margin: 0 auto;
        position: relative;
        overflow: hidden;
    }

    /* Ambient Glow Effects */
    .view-form-container::before {
        content: '';
        position: absolute;
        top: -100px;
        left: -100px;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(153, 205, 52, 0.08), transparent 70%);
        pointer-events: none;
        z-index: 0;
        animation: glow-pulse 4s ease-in-out infinite;
    }

    .view-form-container::after {
        content: '';
        position: absolute;
        bottom: -100px;
        right: -100px;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(99, 102, 241, 0.06), transparent 70%);
        pointer-events: none;
        z-index: 0;
        animation: glow-pulse 4s ease-in-out infinite 2s;
    }

    @keyframes glow-pulse {
        0%, 100% { opacity: 0.5; transform: scale(1); }
        50% { opacity: 0.8; transform: scale(1.1); }
    }

    .view-form-container > * { 
        position: relative; 
        z-index: 1; 
    }

    /* --- FORCE TRANSPARENT BACKGROUNDS FOR ALL FORM CONTENT --- */
    .view-form-container div,
    .view-form-container section,
    .view-form-container article,
    .view-form-container main,
    .view-form-container aside,
    .view-form-container header,
    .view-form-container footer,
    .view-form-container fieldset,
    .view-form-container form,
    .view-form-container [style*="background"],
    .view-form-container [style*="background-color"] {
        background: transparent !important;
        background-color: transparent !important;
    }

    /* --- Typography fixes for injected HTML --- */
    .view-form-container h1,
    .view-form-container h2,
    .view-form-container h3 {
        color: #fff;
        font-weight: 600;
        letter-spacing: -0.02em;
    }
    
    .view-form-container h1 {
        font-size: 32px;
        border-bottom: 2px solid rgba(153, 205, 52, 0.3);
        padding-bottom: 24px;
        margin-bottom: 35px;
        background: linear-gradient(135deg, #fff, #99CD34);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        text-align: center;
    }
    
    .view-form-container h2 {
        font-size: 22px;
        margin-top: 35px;
        margin-bottom: 20px;
        color: #99CD34;
        padding-left: 15px;
        border-left: 3px solid #99CD34;
    }
    
    .view-form-container h3 {
        font-size: 18px;
        margin-top: 25px;
        margin-bottom: 15px;
        color: rgba(255,255,255,0.9);
    }
    
    .view-form-container p {
        color: rgba(255,255,255,0.8);
        line-height: 1.7;
        margin-bottom: 15px;
        font-size: 15px;
    }

    /* Ensure all text is visible */
    .view-form-container span,
    .view-form-container div:not(.view-form-container),
    .view-form-container li {
        color: rgba(255,255,255,0.85);
    }

    .view-form-container strong,
    .view-form-container b {
        color: #fff;
        font-weight: 700;
    }

    /* --- Form Elements Styling --- */
    .view-form-container label {
        display: block;
        color: rgba(255,255,255,0.7) !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        margin-bottom: 10px !important;
        margin-top: 22px;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    /* Modern styling for disabled inputs */
    .view-form-container input:not([type="checkbox"]):not([type="radio"]),
    .view-form-container select,
    .view-form-container textarea {
        width: 100%;
        background: rgba(0, 0, 0, 0.25) !important;
        border: 1px solid rgba(255,255,255,0.15) !important;
        color: #fff !important;
        border-radius: 12px !important;
        padding: 15px 18px !important;
        font-size: 15px !important;
        font-family: 'Inter', sans-serif !important;
        transition: all 0.3s ease;
        
        /* Make them look readable despite being disabled */
        opacity: 1 !important; 
        -webkit-text-fill-color: #fff !important;
        cursor: default !important;
        box-shadow: inset 0 2px 6px rgba(0,0,0,0.2);
    }

    .view-form-container input:not([type="checkbox"]):not([type="radio"]):hover,
    .view-form-container select:hover,
    .view-form-container textarea:hover {
        border-color: rgba(153, 205, 52, 0.3) !important;
        box-shadow: 
            inset 0 2px 6px rgba(0,0,0,0.2),
            0 0 0 3px rgba(153, 205, 52, 0.1);
    }

    .view-form-container textarea { 
        min-height: 140px; 
        line-height: 1.7;
        resize: vertical;
    }

    /* Checkboxes/Radios */
    .view-form-container input[type="checkbox"],
    .view-form-container input[type="radio"] {
        width: 20px;
        height: 20px;
        margin-right: 12px;
        accent-color: #99CD34;
        cursor: default;
        vertical-align: middle;
    }
    
    .view-form-container .checkbox-label,
    .view-form-container .radio-label {
        display: inline-flex;
        align-items: center;
        margin-right: 25px;
        color: rgba(255,255,255,0.9);
        margin-top: 8px;
        font-size: 15px;
    }

    /* Tables inside form */
    .view-form-container table {
        width: 100%;
        margin: 30px 0;
        border-collapse: separate;
        border-spacing: 0;
        border-radius: 16px;
        overflow: hidden;
        border: 1px solid rgba(255,255,255,0.15);
        background: rgba(0,0,0,0.15) !important;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }

    .view-form-container th {
        background: linear-gradient(135deg, rgba(153, 205, 52, 0.15), rgba(153, 205, 52, 0.08)) !important;
        color: #99CD34;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 12px;
        padding: 16px 20px;
        text-align: left;
        letter-spacing: 0.08em;
        border-bottom: 2px solid rgba(153, 205, 52, 0.3);
    }

    .view-form-container td {
        padding: 16px 20px;
        border-top: 1px solid rgba(255,255,255,0.08);
        color: rgba(255,255,255,0.9);
        font-size: 14px;
        background: transparent !important;
    }
    
    .view-form-container tr:hover td {
        background: rgba(255,255,255,0.04) !important;
    }

    .view-form-container tbody tr:last-child td {
        border-bottom: none;
    }

    /* Images */
    .view-form-container img {
        max-width: 100%;
        height: auto;
        border-radius: 16px;
        border: 1px solid rgba(255,255,255,0.15);
        margin: 15px 0;
        box-shadow: 0 8px 25px rgba(0,0,0,0.3);
    }

    /* Hide Submit Buttons in View Mode */
    .view-form-container button,
    .view-form-container input[type="submit"],
    .view-form-container input[type="button"] {
        display: none !important;
    }

    /* Form Sections Divider */
    .view-form-container hr {
        border: none;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        margin: 40px 0;
    }

    /* --- Responsive --- */
    @media (max-width: 768px) {
        .view-form-container { 
            padding: 30px 20px;
            border-radius: 20px;
        }
        .action-bar { 
            justify-content: stretch;
            flex-direction: column;
        }
        .btn { 
            flex: 1; 
            justify-content: center;
            width: 100%;
        }
        .page-header h1 {
            font-size: 24px;
        }
        .view-form-container h1 {
            font-size: 26px;
        }
    }

    /* --- Print Styles --- */
    @media print {
        body * { visibility: hidden; }
        .view-form-container, .view-form-container * { visibility: visible; }
        .view-form-container {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            background: white !important;
            color: black !important;
            border: none !important;
            box-shadow: none !important;
            padding: 20px !important;
        }
        .view-form-container::before,
        .view-form-container::after {
            display: none !important;
        }
        .view-form-container input, 
        .view-form-container textarea,
        .view-form-container select {
            border: 1px solid #333 !important;
            background: #f9f9f9 !important;
            color: black !important;
            box-shadow: none !important;
        }
        .view-form-container h1,
        .view-form-container h2,
        .view-form-container h3 {
            color: black !important;
            -webkit-text-fill-color: black !important;
        }
        .view-form-container h1 {
            border-bottom: 2px solid #333;
        }
        .view-form-container h2 {
            border-left-color: #333;
        }
        .view-form-container label {
            color: #333 !important;
        }
        .view-form-container th {
            background: #f0f0f0 !important;
            color: #333 !important;
            border-bottom: 2px solid #333 !important;
        }
        .view-form-container td {
            color: #000 !important;
        }
        .action-bar, .sidebar, .topbar { display: none !important; }
    }
  </style>
</head>
<body>

<div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>
  
  <main class="main-content">
    <?php include 'includes/header.php'; ?>
    
    <section class="content-area">
      
      <div class="page-header">
        <h1>📋 View Form Entry</h1>
        <p>Review your submitted form details below</p>
      </div>

      <div class="action-bar">
        <a href="entries.php" class="btn btn-back">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="19" y1="12" x2="5" y2="12"></line>
            <polyline points="12 19 5 12 12 5"></polyline>
          </svg>
          <span>Back to List</span>
        </a>
        
        <a href="fill-form.php?id=<?= $form_id ?>&edit=<?= $entry_id ?>" class="btn btn-edit">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
          </svg>
          <span>Edit Entry</span>
        </a>
        
        <a href="print-form.php?entry_id=<?= $entry_id ?>" target="_blank" class="btn btn-print">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
          </svg>
          <span>Print / PDF</span>
        </a>
      </div>

      <div class="view-form-container">
        <?= $filled_html ?>
      </div>

    </section>
  </main>
</div>

<script src="../assets/js/admin.js"></script>
</body>
</html>