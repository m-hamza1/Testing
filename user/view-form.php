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

// Decode form structure
$form_json = json_decode($form['form_json'], true);

// Check if it's an HTML form or a form builder form
$is_html_form = isset($form_json['type']) && $form_json['type'] === 'html';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>View Form - <?= htmlspecialchars($form['title']) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css" />
  <style>
    .form-preview-wrapper {
      background: rgba(255,255,255,0.05);
      backdrop-filter: blur(10px);
      border-radius: 16px;
      padding: 25px;
      box-shadow: 0 4px 25px rgba(0,0,0,0.25);
      animation: fadeIn 0.4s ease;
    }
    .form-title {
      font-size: 1.5rem;
      font-weight: 600;
      margin-bottom: 20px;
      color: #fff;
    }
    .form-grid {
      display: grid;
      gap: 15px;
    }
    .form-field {
      background: rgba(255,255,255,0.08);
      border-radius: 10px;
      padding: 15px;
      color: #fff;
    }
    .form-field label {
      display: block;
      font-weight: 600;
      margin-bottom: 6px;
    }
    .form-field input,
    .form-field select,
    .form-field textarea {
      width: 100%;
      background: rgba(255,255,255,0.12);
      border: none;
      border-radius: 8px;
      color: #fff;
      padding: 8px 10px;
    }
    .form-field input[disabled],
    .form-field select[disabled],
    .form-field textarea[disabled] {
      opacity: 0.7;
      cursor: not-allowed;
    }
    @keyframes fadeIn {
      from {opacity: 0; transform: translateY(10px);}
      to {opacity: 1; transform: translateY(0);}
    }
  </style>
</head>
<body>

<div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>

  <main class="main-content">
    <?php include 'includes/header.php'; ?>

    <section class="content-area">
      <div class="form-preview-wrapper">
        <h2 class="form-title"><?= htmlspecialchars($form['title']) ?></h2>

        <p style="color: rgba(255,255,255,0.7); text-align: center; margin-bottom: 20px;">
          This is a preview of the form. To fill the form, click the "Fill Form" button below.
        </p>
        
        <div style="text-align: center; margin-bottom: 30px;">
          <a href="fill-form.php?id=<?= $form['id'] ?>" 
             style="display: inline-block; padding: 15px 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                    color: white; text-decoration: none; border-radius: 10px; font-weight: 600; font-size: 16px;
                    transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);"
             onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 8px 25px rgba(102, 126, 234, 0.6)';"
             onmouseout="this.style.transform='translateY(0px)'; this.style.boxShadow='0 4px 15px rgba(102, 126, 234, 0.4)';">
            Fill This Form
          </a>
        </div>

        <?php if ($is_html_form): ?>
          <div class="form-content" style="opacity: 0.7; pointer-events: none;">
            <?= $form_json['content'] ?>
          </div>
        <?php elseif (!empty($form_json['body'])): ?>
          <?php foreach ($form_json['body'] as $row): ?>
            <div class="form-grid" style="grid-template-columns: repeat(<?= $row['cols'] ?? 4 ?>, 1fr); opacity: 0.7;">
              <?php foreach ($row['columns'] as $col): ?>
                <?php foreach ($col as $field): ?>
                  <div class="form-field">
                    <label><?= htmlspecialchars($field['label'] ?? 'No Label') ?></label>
                    <?php if ($field['type'] === 'text' || $field['type'] === 'email' || $field['type'] === 'number'): ?>
                      <input type="<?= $field['type'] ?>" disabled placeholder="<?= htmlspecialchars($field['label'] ?? '') ?>">
                    <?php elseif ($field['type'] === 'textarea'): ?>
                      <textarea disabled placeholder="<?= htmlspecialchars($field['label'] ?? '') ?>"></textarea>
                    <?php elseif ($field['type'] === 'select'): ?>
                      <select disabled>
                        <?php foreach (($field['options'] ?? []) as $opt): ?>
                          <option><?= htmlspecialchars($opt) ?></option>
                        <?php endforeach; ?>
                      </select>
                    <?php elseif ($field['type'] === 'file'): ?>
                      <input type="file" disabled>
                    <?php elseif ($field['type'] === 'image'): ?>
                      <div style="text-align:center;">
                        <img src="../assets/img/placeholder.png" alt="Image Field" style="max-width:100%;opacity:0.6;">
                      </div>
                    <?php else: ?>
                      <input type="text" disabled placeholder="<?= htmlspecialchars($field['label'] ?? '') ?>">
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p>No form structure found.</p>
        <?php endif; ?>
      </div>
    </section>
  </main>
</div>

<script src="../assets/js/admin.js"></script>
</body>
</html>
