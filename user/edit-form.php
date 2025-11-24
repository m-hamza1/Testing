<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php");
    exit;
}

$message = "";
$form_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$form_id) {
    die("❌ Invalid form ID.");
}

$user_id = $_SESSION['user_id'];

// Fetch existing form
$stmt = $conn->prepare("SELECT * FROM forms WHERE id = ?");
$stmt->bind_param("i", $form_id);
$stmt->execute();
$form = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$form) {
    die("❌ Form not found.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['form_title'] ?? 'Untitled Form';
    $form_json = $_POST['form_json'] ?? '{}';
    $formData = json_decode($form_json, true);

    // Folder for user-specific uploads
    $baseUploadDir = __DIR__ . '/uploads/forms/';
    $userUploadDir = $baseUploadDir . $user_id . '/';
    if (!is_dir($userUploadDir)) mkdir($userUploadDir, 0755, true);

    // Process image fields
    foreach ($formData['body'] as &$row) {
        foreach ($row['columns'] as &$col) {
            foreach ($col as &$field) {
                if ($field['type'] === 'image' && isset($field['imageInputName'])) {
                    if (isset($_FILES[$field['imageInputName']]) && $_FILES[$field['imageInputName']]['tmp_name']) {
                        $file = $_FILES[$field['imageInputName']];
                        $fileName = uniqid() . '_' . basename($file['name']);
                        $targetFile = $userUploadDir . $fileName;

                        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                            $field['imagePath'] = '/uploads/forms/' . $user_id . '/' . $fileName;
                        } else {
                            error_log("Failed to move uploaded file: " . $file['name']);
                        }
                    } elseif (!empty($field['imagePath'])) {
                        // keep existing imagePath
                    }
                    unset($field['imageInputName']); // remove temp key
                }
            }
        }
    }

    $form_json = json_encode($formData);

    $stmt = $conn->prepare("UPDATE forms SET title = ?, form_json = ? WHERE id = ?");
    $stmt->bind_param("ssi", $title, $form_json, $form_id);

    if ($stmt->execute()) {
        $message = "<div class='message success'>Form updated successfully!</div>";
    } else {
        $message = "<div class='message error'>Error updating form.</div>";
    }
    $stmt->close();

    // Refresh updated form
    $stmt = $conn->prepare("SELECT * FROM forms WHERE id = ?");
    $stmt->bind_param("i", $form_id);
    $stmt->execute();
    $form = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Edit Form - PMEX eForms Suite</title>
<link rel="stylesheet" href="../assets/css/admin.css" />
<style>
<?php include '../assets/css/admin.css'; ?>
.form-builder-wrapper { padding: 30px; }
.field-block { margin-bottom: 12px; background: #1a1a1a; padding: 10px; border-radius: 8px; }
.field-block input, .field-block textarea { width: 100%; margin-top: 6px; }
.remove-btn { margin-top: 6px; background:red;color:white;border:none;padding:4px 8px;border-radius:4px;cursor:pointer; }
.grid-row { display: grid; gap:10px; margin-bottom: 12px; }
.column { background:#111; padding:8px; border-radius:8px; min-height:40px; }
.img-preview { max-width:100%; margin-top:6px; border-radius:6px; display:block; }
.save-btn { margin-top:12px; padding:10px 20px; border:none; border-radius:8px; background:#41C0DC;color:white; cursor:pointer; }
.small { font-size:12px; color:#aaa; }
.builder-sidebar { float:left; width:200px; margin-right:20px; }
.builder-canvas { flex:1; min-height:200px; background:#222; padding:10px; border-radius:8px; }
.builder { display:flex; }
</style>
</head>
<body>

<div class="dashboard-container">
  <?php include 'includes/sidebar.php'; ?>
  <main class="main-content">
    <?php include 'includes/header.php'; ?>
    <section class="content-area">
      <div class="form-builder-wrapper">
        <h2>Edit Form</h2>
        <?= $message ?>
        <div class="builder">
          <div class="builder-sidebar" id="sidebar">
            <h3>Fields</h3>
            <div class="tool" draggable="true" data-type="text">Text</div>
            <div class="tool" draggable="true" data-type="email">Email</div>
            <div class="tool" draggable="true" data-type="number">Number</div>
            <div class="tool" draggable="true" data-type="date">Date</div>
            <div class="tool" draggable="true" data-type="textarea">Textarea</div>
            <div class="tool" draggable="true" data-type="checkbox">Checkbox</div>
            <div class="tool" draggable="true" data-type="image">Image (upload)</div>
            <hr>
            <h3>Layout (rows)</h3>
            <?php for($i=1;$i<=10;$i++): ?>
              <div class="tool" draggable="true" data-type="row-<?php echo $i; ?>">
                <?php echo $i; ?> Column<?php echo $i>1?'s':''; ?>
              </div>
            <?php endfor; ?>
          </div>
          <div class="builder-canvas" id="canvas">
            <p class="small">Canvas: drop layouts or fields here.</p>
          </div>
        </div>

        <form id="saveForm" method="POST" enctype="multipart/form-data">
          <label class="small">Form Title</label>
          <input type="text" name="form_title" required value="<?= htmlspecialchars($form['title'] ?? '') ?>">
          <input type="hidden" name="form_json" id="form_json">
          <button type="submit" class="save-btn">Update Form</button>
        </form>
      </div>
    </section>
  </main>
</div>

<script>
const tools = document.querySelectorAll('.tool');
const canvas = document.getElementById('canvas');
let draggedTool = null;
const savedData = <?= $form['form_json'] ? $form['form_json'] : '{}' ?>;

// Drag & Drop
tools.forEach(t=>{
  t.addEventListener('dragstart', ev=>{
    draggedTool = t;
    ev.dataTransfer.setData('text/plain', t.dataset.type);
    ev.dataTransfer.effectAllowed='copy';
  });
});

// Create Field Block
function createFieldBlock(type, targetColumn, labelValue=null, imagePath=null){
  const block=document.createElement('div'); block.className='field-block'; block.dataset.type=type;

  const labelInput=document.createElement('input'); labelInput.type='text'; labelInput.className='label-input'; labelInput.value=labelValue || type;

  let preview;

  if(type==='textarea'){
    preview = document.createElement('textarea'); preview.rows=3; preview.readOnly=true; preview.placeholder='Textarea (readonly)';
  } else if(type==='checkbox'){
    const wrapper=document.createElement('div'); const cb=document.createElement('input'); cb.type='checkbox'; cb.disabled=true;
    const span=document.createElement('span'); span.textContent='Checkbox (readonly)'; span.style.marginLeft='8px';
    wrapper.appendChild(cb); wrapper.appendChild(span); preview=wrapper;
  } else if(type==='image'){
    const div=document.createElement('div');
    const file=document.createElement('input'); file.type='file'; file.accept='image/*'; file.className='file-input';
    const img=document.createElement('img'); img.className='img-preview'; img.style.display=imagePath?'block':'none';
    if(imagePath) img.src=imagePath;

    const inputName='img_'+Math.random().toString(36).substr(2,9);
    file.name = inputName; block.dataset.inputName = inputName;

    div.appendChild(file); div.appendChild(img); preview=div;
  } else {
    const inp=document.createElement('input'); inp.type=type; inp.disabled=true; inp.placeholder=type+' (readonly)'; preview=inp;
  }

  const remove=document.createElement('button'); remove.type='button'; remove.className='remove-btn'; remove.textContent='x'; remove.onclick=()=>block.remove();

  block.appendChild(labelInput); block.appendChild(preview); block.appendChild(remove);
  targetColumn.appendChild(block);
}

// Create Row
function createRow(cols=1){
  const row=document.createElement('div'); row.className='grid-row'; row.dataset.cols=cols; row.style.gridTemplateColumns=`repeat(${cols},1fr)`;
  for(let i=0;i<cols;i++){
    const col=document.createElement('div'); col.className='column';
    col.addEventListener('dragover', ev=>ev.preventDefault());
    col.addEventListener('drop', ev=>{
      ev.preventDefault();
      const type = ev.dataTransfer.getData('text/plain');
      if(!type || type.startsWith('row-')) return;
      createFieldBlock(type, col);
    });
    row.appendChild(col);
  }
  canvas.appendChild(row); return row;
}

// Canvas drop
canvas.addEventListener('dragover', e=>e.preventDefault());
canvas.addEventListener('drop', e=>{
  e.preventDefault();
  const type=e.dataTransfer.getData('text/plain');
  if(e.target.closest('.column')) return;
  if(type.startsWith('row-')){
    const cols=parseInt(type.split('-')[1])||1;
    createRow(cols);
  } else {
    const row=createRow(1); createFieldBlock(type, row.querySelector('.column'));
  }
});

// Load existing form
function loadForm(data){
  if(!data.body) return;
  data.body.forEach(row=>{
    const rowEl=createRow(row.cols||1);
    row.columns.forEach((colFields,i)=>{
      const col=rowEl.querySelectorAll('.column')[i];
      colFields.forEach(f=>{
        createFieldBlock(f.type, col, f.label, f.imagePath||null);
      });
    });
  });
}
loadForm(savedData);

// Save form
document.getElementById('saveForm').addEventListener('submit', function(ev){
  const rows=[]; const rowEls=canvas.querySelectorAll('.grid-row');
  for(const rowEl of rowEls){
    const cols=parseInt(rowEl.dataset.cols||1); const columns=[];
    const colEls=rowEl.querySelectorAll('.column');
    for(const colEl of colEls){
      const fields=[];
      for(const fEl of colEl.querySelectorAll('.field-block')){
        const type=fEl.dataset.type; const label=fEl.querySelector('.label-input').value; const field={type,label};
        if(type==='image'){
          const file=fEl.querySelector('input[type=file]');
          if(file && file.files[0]){
            field.imageInputName = fEl.dataset.inputName;
          } else if(fEl.querySelector('.img-preview')?.src){
            field.imagePath = fEl.querySelector('.img-preview').src;
          }
        }
        fields.push(field);
      }
      columns.push(fields);
    }
    rows.push({cols,columns});
  }
  document.getElementById('form_json').value=JSON.stringify({body:rows});
});
</script>

</body>
</html>
