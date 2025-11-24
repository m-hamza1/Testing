<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// Check if entry ID exists
if (!isset($_GET['id'])) {
    header("Location: forms-list.php");
    exit;
}

$entry_id = intval($_GET['id']);

// Get entry details with form and user info
$stmt = $conn->prepare("
    SELECT 
        fe.*,
        f.title as form_title,
        f.form_json,
        u.username,
        u.email
    FROM form_entries fe
    INNER JOIN forms f ON fe.form_id = f.id
    INNER JOIN users u ON fe.user_id = u.id
    WHERE fe.id = ?
");
$stmt->bind_param("i", $entry_id);
$stmt->execute();
$entry = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$entry) {
    header("Location: forms-list.php");
    exit;
}

$entry_data = json_decode($entry['entry_data'], true) ?: [];
$form_json = json_decode($entry['form_json'], true);
$is_html_form = isset($form_json['type']) && $form_json['type'] === 'html';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Entry Details - <?= htmlspecialchars($entry['form_title']) ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css" />
    <link rel="stylesheet" href="../assets/css/fillable-form.css" />
    <style>
        .entry-detail-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px;
        }

        .detail-header {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .detail-header h1 {
            color: #fff;
            font-size: 32px;
            margin-bottom: 15px;
        }

        .user-badge {
            display: inline-flex;
            align-items: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 10px 20px;
            border-radius: 50px;
            color: white;
            font-weight: 600;
            margin-right: 15px;
        }

        .date-badge {
            display: inline-flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.1);
            padding: 10px 20px;
            border-radius: 50px;
            color: white;
            font-weight: 600;
        }

        .print-section {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 8px 40px rgba(0, 0, 0, 0.3);
        }

        .print-logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .print-logo img {
            max-width: 250px;
            max-height: 120px;
        }

        .print-title {
            text-align: center;
            color: #333;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 30px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 15px;
        }

        .print-data {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .print-field {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #667eea;
        }

        .print-field-label {
            color: #666;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .print-field-value {
            color: #333;
            font-size: 16px;
            word-break: break-word;
            font-weight: 500;
        }

        .print-footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 2px solid #e0e0e0;
            text-align: center;
            color: #666;
            font-size: 14px;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 30px 0;
        }

        @media print {
            body * {
                visibility: hidden;
            }
            
            .print-section,
            .print-section * {
                visibility: visible;
            }
            
            .print-section {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                padding: 20px;
                box-shadow: none;
            }
            
            .action-buttons,
            .detail-header,
            .topbar,
            .sidebar,
            nav {
                display: none !important;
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
            <div class="entry-detail-container">
                <div class="detail-header">
                    <h1><?= htmlspecialchars($entry['form_title']) ?></h1>
                    <div style="margin-top: 15px;">
                        <span class="user-badge">👤 <?= htmlspecialchars($entry['username']) ?> (<?= htmlspecialchars($entry['email']) ?>)</span>
                        <span class="date-badge">📅 <?= date('M d, Y h:i A', strtotime($entry['updated_at'])) ?></span>
                    </div>
                </div>

                <div class="action-buttons">
                    <button onclick="window.print()" class="form-btn btn-print">🖨️ Print Entry</button>
                    <a href="view-entries.php?id=<?= $entry['form_id'] ?>" class="form-btn btn-cancel">← Back to Entries</a>
                </div>

                <!-- Printable Section -->
                <div class="print-section">
                    <?php if ($entry['logo_path'] && file_exists("../" . $entry['logo_path'])): ?>
                        <div class="print-logo">
                            <img src="../<?= htmlspecialchars($entry['logo_path']) ?>" alt="Logo">
                        </div>
                    <?php endif; ?>

                    <div class="print-title"><?= htmlspecialchars($entry['form_title']) ?></div>

                    <div class="print-data">
                        <?php if (!empty($entry_data)): ?>
                            <?php 
                            $field_counter = 0;
                            if (!$is_html_form && !empty($form_json['body'])) {
                                foreach ($form_json['body'] as $row) {
                                    foreach ($row['columns'] as $col) {
                                        foreach ($col as $field) {
                                            $field_name = "field_" . $field_counter++;
                                            if (isset($entry_data[$field_name]) && $entry_data[$field_name] !== '') {
                                                echo '<div class="print-field">';
                                                echo '<div class="print-field-label">' . htmlspecialchars($field['label'] ?? 'Field') . '</div>';
                                                echo '<div class="print-field-value">' . nl2br(htmlspecialchars($entry_data[$field_name])) . '</div>';
                                                echo '</div>';
                                            }
                                        }
                                    }
                                }
                            } else {
                                foreach ($entry_data as $key => $value) {
                                    if ($value !== '') {
                                        echo '<div class="print-field">';
                                        echo '<div class="print-field-label">' . htmlspecialchars($key) . '</div>';
                                        echo '<div class="print-field-value">' . nl2br(htmlspecialchars($value)) . '</div>';
                                        echo '</div>';
                                    }
                                }
                            }
                            ?>
                        <?php else: ?>
                            <p style="text-align: center; color: #999;">No data available</p>
                        <?php endif; ?>
                    </div>

                    <div class="print-footer">
                        <p><strong>Submitted By:</strong> <?= htmlspecialchars($entry['username']) ?> (<?= htmlspecialchars($entry['email']) ?>)</p>
                        <p><strong>Submission Date:</strong> <?= date('F d, Y \a\t h:i A', strtotime($entry['created_at'])) ?></p>
                        <p><strong>Last Updated:</strong> <?= date('F d, Y \a\t h:i A', strtotime($entry['updated_at'])) ?></p>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

<script src="../assets/js/admin.js"></script>
</body>
</html>
