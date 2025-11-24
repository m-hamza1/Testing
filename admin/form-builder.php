<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../index.php");
  exit;
}

$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // form_json will be a JSON string
  $title = $_POST['form_title'] ?? 'Untitled Form';
  $form_json = $_POST['form_json'] ?? '{}';

  // save to DB
  $stmt = $conn->prepare("INSERT INTO forms (title, form_json) VALUES (?, ?)");
  $stmt->bind_param("ss", $title, $form_json);
  if ($stmt->execute()) {
    $message = "<div class='message success'>✅ Form saved successfully!</div>";
  } else {
    $message = "<div class='message error'>❌ Error saving form.</div>";
  }
  $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Form Builder - PMEX eForms Suite</title>
<link rel="stylesheet" href="../assets/css/admin.css" />
</head>
<body>

<div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>
  <main class="main-content">
    <?php include 'includes/header.php'; ?>

    <section class="content-area">
      <div class="form-builder-wrapper">
        <div class="form-builder-card">
          <div style="width:100%">
            <h2 style="margin-bottom:12px">Drag & Drop Form Builder</h2>
            <?= $message ?>
            <div class="builder">
              <!-- sidebar -->
              <div class="builder-sidebar" id="sidebar">
                <h3>Fields</h3>
                <div class="tool" draggable="true" data-type="text">Text</div>
                <div class="tool" draggable="true" data-type="email">Email</div>
                <div class="tool" draggable="true" data-type="number">Number</div>
                <div class="tool" draggable="true" data-type="date">Date</div>
                <div class="tool" draggable="true" data-type="textarea">Textarea</div>
                <div class="tool" draggable="true" data-type="checkbox">Checkbox</div>
                <div class="tool" draggable="true" data-type="image">Image (upload)</div>

                <hr style="border-color:rgba(255,255,255,0.06); margin:10px 0;">
                <h3>Layout (rows)</h3>
                <!-- generate 1..10 -->
                <?php for($i=1;$i<=10;$i++): ?>
                  <div class="tool" draggable="true" data-type="row-<?php echo $i; ?>"><?php echo $i; ?> Column<?php echo $i>1 ? 's' : ''; ?></div>
                <?php endfor; ?>
                <span class="small">Tip: drag a row first, then drop fields into its columns.</span>
              </div>

              <!-- canvas -->
              <div class="builder-canvas" id="canvas">
                <p class="small">Canvas: drop a layout (row) here, or drop a field directly (will create 1-column row).</p>
              </div>
            </div>

            <!-- save form area -->
            <form id="saveForm" method="POST">
              <label class="small">Form Title</label>
              <input type="text" name="form_title" required style="width:100%;padding:10px;border-radius:8px;border:1px solid rgba(255,255,255,0.06);background:rgba(255,255,255,0.02);color:#fff;margin-top:6px;">
              <input type="hidden" name="form_json" id="form_json">
              <button type="submit" class="save-btn">Save Form</button>
            </form>

          </div>
        </div>
      </div>
    </section>
  </main>
</div>
<script src="../assets/js/admin.js"></script>
<script src="../assets/js/form.js"></script>
</body>
</html>
