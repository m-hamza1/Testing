<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../index.php");
  exit;
}

$message = "";
$form_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$form_id) {
  die("❌ Invalid form ID.");
}

// Fetch existing form
$stmt = $conn->prepare("SELECT * FROM forms WHERE id = ?");
$stmt->bind_param("i", $form_id);
$stmt->execute();
$form = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$form) {
  die("❌ Form not found.");
}

// Decode form structure to check type
$form_json = json_decode($form['form_json'], true);
$is_html_form = isset($form_json['type']) && $form_json['type'] === 'html';

// Update form on submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title = $_POST['form_title'] ?? 'Untitled Form';

  if ($is_html_form) {
    // Handle HTML form update
    $html_code = $_POST['html_code'] ?? '';
    $form_json = json_encode([
      'type' => 'html',
      'content' => $html_code
    ]);
  } else {
    // Handle regular form builder update
    $form_json = $_POST['form_json'] ?? '{}';
  }

  $stmt = $conn->prepare("UPDATE forms SET title = ?, form_json = ? WHERE id = ?");
  $stmt->bind_param("ssi", $title, $form_json, $form_id);
  if ($stmt->execute()) {
    $message = "<div class='message success'>Form updated successfully!</div>";
  } else {
    $message = "<div class='message error'>Error updating form.</div>";
  }
  $stmt->close();

  // Refresh updated data
  $stmt = $conn->prepare("SELECT * FROM forms WHERE id = ?");
  $stmt->bind_param("i", $form_id);
  $stmt->execute();
  $form = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  // Re-decode after update
  $form_json = json_decode($form['form_json'], true);
  $is_html_form = isset($form_json['type']) && $form_json['type'] === 'html';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Edit Form - PMEX eForms Suite</title>
<link rel="stylesheet" href="../assets/css/admin.css" />
<?php if ($is_html_form): ?>
<link rel="stylesheet" href="../assets/css/html-form-creator.css" />
<?php endif; ?>
<style>
<?php include '../assets/css/admin.css'; ?>
.form-builder-wrapper { padding: 30px; }
</style>
</head>
<body>

<div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>
  <main class="main-content">
    <?php include 'includes/header.php'; ?>

    <section class="content-area">
      <?php if ($is_html_form): ?>
        <!-- HTML Form Editor -->
        <div class="html-form-creator">
          <h2>Edit HTML Form</h2>
          <?= $message ?>

          <form method="POST" action="" id="htmlFormEditor">
            <div class="form-group">
              <label for="form_title">Form Title</label>
              <input
                type="text"
                id="form_title"
                name="form_title"
                required
                placeholder="Enter a descriptive title for your form"
                maxlength="100"
                autocomplete="off"
                value="<?= htmlspecialchars($form['title'] ?? '') ?>"
              >
            </div>

            <div class="form-group">
              <label for="html_code">HTML Code <small style="color: rgba(255,255,255,0.7);">(Edit your form HTML here)</small></label>
              <textarea
                id="html_code"
                name="html_code"
                required
                placeholder="<!-- Example:
<form>
  <div class='form-group'>
    <label for='name'>Full Name</label>
    <input type='text' id='name' name='name' required>
  </div>
  ...
</form> -->"
                spellcheck="false"
              ><?= htmlspecialchars($form_json['content'] ?? '') ?></textarea>
            </div>

            <div class="btn-container">
              <button type="submit" class="btn btn-primary">
                Update Form
              </button>
              <a href="forms-list.php" class="btn btn-secondary">
                Cancel
              </a>
            </div>
          </form>
        </div>

        <script>
          // Add tab support in textarea
          document.getElementById('html_code').addEventListener('keydown', function(e) {
            if (e.key === 'Tab') {
              e.preventDefault();

              // Insert tab at cursor position
              const start = this.selectionStart;
              const end = this.selectionEnd;
              this.value = this.value.substring(0, start) +
                         "    " +
                         this.value.substring(end);

              // Move cursor after tab
              this.selectionStart = this.selectionEnd = start + 4;
            }
          });

          // Form submission confirmation
          document.getElementById('htmlFormEditor').addEventListener('submit', function(e) {
            const code = document.getElementById('html_code').value.trim();

            if (!code.includes('<form')) {
              if (!confirm("Your HTML code doesn't contain a <form> tag. Are you sure you want to continue?")) {
                e.preventDefault();
              }
            }
          });
        </script>

      <?php else: ?>
        <!-- Drag & Drop Form Builder -->
        <div class="form-builder-wrapper">
          <div class="form-builder-card">
            <div style="width:100%">
              <h2 style="margin-bottom:12px">Edit Form</h2>
              <?= $message ?>
              <div class="builder">
                <!-- Sidebar -->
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
                  <?php for($i=1;$i<=10;$i++): ?>
                    <div class="tool" draggable="true" data-type="row-<?php echo $i; ?>"><?php echo $i; ?> Column<?php echo $i>1 ? 's' : ''; ?></div>
                  <?php endfor; ?>
                  <span class="small">Tip: drag a row first, then drop fields into its columns.</span>
                </div>

                <!-- Canvas -->
                <div class="builder-canvas" id="canvas">
                  <p class="small">Canvas: drop layouts or fields here.</p>
                </div>
              </div>

              <!-- Save form -->
              <form id="saveForm" method="POST">
                <label class="small">Form Title</label>
                <input type="text" name="form_title" required style="width:100%;padding:10px;border-radius:8px;border:1px solid rgba(255,255,255,0.06);background:rgba(255,255,255,0.02);color:#fff;margin-top:6px;"
                  value="<?= htmlspecialchars($form['title'] ?? '') ?>">
                <input type="hidden" name="form_json" id="form_json">
                <button type="submit" class="save-btn">Update Form</button>
              </form>

            </div>
          </div>
        </div>
      <?php endif; ?>
    </section>
  </main>
</div>

<script>
<?php if (!$is_html_form): ?>
const tools = document.querySelectorAll('.tool');
const canvas = document.getElementById('canvas');
let draggedTool = null;
const savedData = <?= $form['form_json'] ? $form['form_json'] : '{}' ?>;

// --- Drag setup ---
tools.forEach(t=>{
  t.addEventListener('dragstart', ev=>{
    draggedTool = t;
    ev.dataTransfer.setData('text/plain', t.dataset.type);
    ev.dataTransfer.effectAllowed = 'copy';
  });
});

// --- Field creation ---
function createFieldBlock(type, targetColumn, labelValue = null, imageData = null) {
  const block = document.createElement('div');
  block.className = 'field-block';
  block.dataset.type = type;

  const labelInput = document.createElement('input');
  labelInput.type = 'text';
  labelInput.className = 'label-input';
  labelInput.value = labelValue || (type.charAt(0).toUpperCase() + type.slice(1));

  let preview;
  if (type === 'textarea') {
    preview = document.createElement('textarea');
    preview.rows = 3;
    preview.className = 'preview-input';
    preview.placeholder = 'Textarea preview (readonly)';
    preview.readOnly = true;
  } else if (type === 'checkbox') {
    const wrapper = document.createElement('div');
    const cb = document.createElement('input');
    cb.type = 'checkbox'; cb.disabled = true;
    const span = document.createElement('span');
    span.style.marginLeft = '8px';
    span.textContent = 'Checkbox (readonly)';
    wrapper.appendChild(cb); wrapper.appendChild(span);
    preview = wrapper;
  } else if (type === 'image') {
    const div = document.createElement('div');
    const file = document.createElement('input');
    file.type = 'file'; file.accept = 'image/*'; file.className = 'preview-input file-input';
    const img = document.createElement('img');
    img.className = 'img-preview';
    if (imageData) { img.src = imageData; img.style.display = 'block'; }
    else { img.style.display = 'none'; }
    file.addEventListener('change', e=>{
      const f = e.target.files[0];
      if (!f) return;
      const reader = new FileReader();
      reader.onload = ev=>{ img.src = ev.target.result; img.style.display = 'block'; };
      reader.readAsDataURL(f);
    });
    div.appendChild(file); div.appendChild(img);
    preview = div;
  } else {
    const inp = document.createElement('input');
    inp.type = type; inp.className = 'preview-input'; inp.placeholder = type + ' (readonly)';
    inp.disabled = true;
    preview = inp;
  }

  const remove = document.createElement('button');
  remove.type = 'button'; remove.className = 'remove-btn'; remove.textContent = 'x';
  remove.onclick = ()=> block.remove();

  block.appendChild(labelInput);
  block.appendChild(preview);
  block.appendChild(remove);
  targetColumn.appendChild(block);
}

// --- Row creation ---
function createRow(cols=1) {
  const row = document.createElement('div');
  row.className = 'grid-row';
  row.dataset.cols = cols;
  row.style.gridTemplateColumns = `repeat(${cols}, 1fr)`;

  for (let i=0;i<cols;i++){
    const col = document.createElement('div');
    col.className = 'column';
    col.addEventListener('dragover', ev=>ev.preventDefault());
    col.addEventListener('drop', ev=>{
      ev.preventDefault();
      const type = ev.dataTransfer.getData('text/plain');
      if (!type || type.startsWith('row-')) return;
      createFieldBlock(type, col);
    });
    row.appendChild(col);
  }
  canvas.appendChild(row);
  return row;
}

// --- Canvas drop ---
canvas.addEventListener('dragover', e=>e.preventDefault());
canvas.addEventListener('drop', e=>{
  e.preventDefault();
  const type = e.dataTransfer.getData('text/plain');
  if (e.target.closest('.column')) return;
  if (type.startsWith('row-')) {
    const cols = parseInt(type.split('-')[1]) || 1;
    createRow(cols);
  } else {
    const row = createRow(1);
    createFieldBlock(type, row.querySelector('.column'));
  }
});

// --- Populate existing form ---
function loadForm(data){
  if (!data.body) return;
  data.body.forEach(row=>{
    const rowEl = createRow(row.cols || 1);
    row.columns.forEach((colFields, i)=>{
      const col = rowEl.querySelectorAll('.column')[i];
      colFields.forEach(f=>{
        createFieldBlock(f.type, col, f.label, f.imageData || null);
      });
    });
  });
}
loadForm(savedData);

// --- Save handler ---
document.getElementById('saveForm').addEventListener('submit', async function(ev){
  ev.preventDefault();
  const rows = [];
  const rowEls = canvas.querySelectorAll('.grid-row');
  for (const rowEl of rowEls){
    const cols = parseInt(rowEl.dataset.cols||1);
    const columns = [];
    const colEls = rowEl.querySelectorAll('.column');
    for (const colEl of colEls){
      const fields = [];
      for (const fEl of colEl.querySelectorAll('.field-block')){
        const type = fEl.dataset.type;
        const label = fEl.querySelector('.label-input').value;
        const field = { type, label };
        if (type === 'image'){
          const img = fEl.querySelector('.img-preview');
          if (img && img.src) field.imageData = img.src;
        }
        fields.push(field);
      }
      columns.push(fields);
    }
    rows.push({ cols, columns });
  }
  document.getElementById('form_json').value = JSON.stringify({ body: rows });
  ev.target.submit();
});
<?php endif; ?>
</script>
</body>
</html>
