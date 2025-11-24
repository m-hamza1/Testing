/*
  Behavior summary:
  - Drag a "row-N" tool to canvas -> creates a grid-row with N columns (gridTemplateColumns set via JS)
  - Drag a field tool into a column -> creates a field-block inside that column
  - Drag a field directly to canvas -> creates a new 1-column row and places field into column[0]
  - Each field-block shows a label input (editable) and a disabled preview control (not editable)
  - Image fields have file input and preview; on save we read base64 data for images
  - On submit we build JSON representing rows -> columns -> fields
*/

const tools = document.querySelectorAll('.tool');
const canvas = document.getElementById('canvas');
let draggedTool = null;

// dragstart for all tools
tools.forEach(t=>{
  t.addEventListener('dragstart', ev=>{
    draggedTool = t;
    ev.dataTransfer.setData('text/plain', t.dataset.type);
    ev.dataTransfer.effectAllowed = 'copy';
  });
});

// helper to create a field-block and append to a target column element
function createFieldBlock(type, targetColumn) {
  const block = document.createElement('div');
  block.className = 'field-block';

  // label input (editable) - only editable part
  const labelInput = document.createElement('input');
  labelInput.type = 'text';
  labelInput.className = 'label-input';
  labelInput.placeholder = 'Label (editable)';
  labelInput.value = type === 'image' ? 'Image' : type.charAt(0).toUpperCase() + type.slice(1);

  // preview control (disabled)
  let preview;
  if (type === 'textarea') {
    preview = document.createElement('textarea');
    preview.rows = 3;
    preview.className = 'preview-input';
    preview.placeholder = 'Textarea preview (readonly)';
    preview.readOnly = true;
  } else if (type === 'checkbox') {
    const cbWrapper = document.createElement('div');
    const cb = document.createElement('input');
    cb.type = 'checkbox';
    cb.disabled = true;
    const span = document.createElement('span');
    span.style.marginLeft = '8px';
    span.style.color = 'rgba(255,255,255,0.75)';
    span.textContent = 'Checkbox (readonly)';
    cbWrapper.appendChild(cb); cbWrapper.appendChild(span);
    preview = cbWrapper;
  } else if (type === 'image') {
    // file input + preview image (file input allowed only for uploading image)
    const file = document.createElement('input');
    file.type = 'file';
    file.accept = 'image/*';
    file.className = 'preview-input file-input';
    const img = document.createElement('img');
    img.className = 'img-preview';
    img.style.display = 'none';
    // onchange preview
    file.addEventListener('change', e=>{
      const f = e.target.files[0];
      if (!f) return;
      const reader = new FileReader();
      reader.onload = ev => {
        img.src = ev.target.result;
        img.style.display = 'block';
      };
      reader.readAsDataURL(f);
    });
    preview = document.createElement('div');
    preview.appendChild(file);
    preview.appendChild(img);
  } else {
    // input
    const inp = document.createElement('input');
    inp.type = type;
    inp.className = 'preview-input';
    inp.placeholder = type + ' (readonly preview)';
    inp.disabled = true;
    preview = inp;
  }

  // remove button
  const remove = document.createElement('button');
  remove.type = 'button';
  remove.className = 'remove-btn';
  remove.textContent = 'x';
  remove.addEventListener('click', ()=> block.remove());

  // append elements
  block.appendChild(labelInput);
  block.appendChild(preview);
  block.appendChild(remove);

  // store type on block dataset
  block.dataset.type = type;

  targetColumn.appendChild(block);
  return block;
}

// canvas drop handlers
canvas.addEventListener('dragover', e => e.preventDefault());
canvas.addEventListener('drop', e => {
  e.preventDefault();
  const type = e.dataTransfer.getData('text/plain') || (draggedTool ? draggedTool.dataset.type : null);
  // if drop happened inside a column, do nothing here (column's drop handles it).
  if (e.target.closest('.column')) return;

  // if dropped a row -> create row
  if (type && type.startsWith('row-')) {
    const cols = parseInt(type.split('-')[1],10) || 1;
    createRow(cols);
    return;
  }

  // if dropped a field directly on canvas -> create a 1-col row and place there
  if (type) {
    const row = createRow(1);
    const firstCol = row.querySelector('.column');
    createFieldBlock(type, firstCol);
  }
});

// create row function
function createRow(cols=1) {
  const row = document.createElement('div');
  row.className = 'grid-row';
  row.dataset.cols = cols;
  // set CSS grid template
  row.style.gridTemplateColumns = `repeat(${cols}, 1fr)`;
  // create columns
  for (let i=0;i<cols;i++){
    const col = document.createElement('div');
    col.className = 'column';
    // allow drop on column
    col.addEventListener('dragover', ev => ev.preventDefault());
    col.addEventListener('drop', ev => {
      ev.preventDefault();
      const ftype = ev.dataTransfer.getData('text/plain') || (draggedTool ? draggedTool.dataset.type : null);
      if (!ftype) return;
      // if dropped a row inside a column -> ignore
      if (ftype.startsWith('row-')) return;
      createFieldBlock(ftype, col);
    });
    row.appendChild(col);
  }
  canvas.appendChild(row);
  return row;
}

// also allow tools to be dropped onto columns by dragging from sidebar
// (draggedTool variable already available)


// save: gather JSON including images (read file inputs as dataURL)
document.getElementById('saveForm').addEventListener('submit', async function(ev){
  ev.preventDefault();

  // build structure: rows -> columns -> fields
  const rows = [];
  const rowEls = canvas.querySelectorAll('.grid-row');
  for (const rowEl of rowEls){
    const cols = parseInt(rowEl.dataset.cols||1,10);
    const colsArray = [];
    const colEls = rowEl.querySelectorAll('.column');
    for (const colEl of colEls){
      const fields = [];
      const fieldEls = colEl.querySelectorAll('.field-block');
      for (const fEl of fieldEls){
        const type = fEl.dataset.type || 'text';
        const label = (fEl.querySelector('.label-input')?.value || '').trim();
        const fieldObj = { type, label };

        // handle image file -> read base64 if provided
        if (type === 'image') {
          const fileInput = fEl.querySelector('.file-input');
          if (fileInput && fileInput.files && fileInput.files[0]) {
            // read as dataURL
            const dataUrl = await readFileAsDataURL(fileInput.files[0]);
            fieldObj.imageData = dataUrl;
          } else {
            // if preview img already present (maybe from earlier) capture src
            const img = fEl.querySelector('.img-preview');
            if (img && img.src) fieldObj.imageData = img.src;
          }
        }
        fields.push(fieldObj);
      }
      colsArray.push(fields);
    }
    rows.push({ cols, columns: colsArray });
  }

  // also collect header/footer if you later add them — for now only body rows are saved
  const json = { body: rows };

  // set hidden input and submit normally (server will receive JSON string)
  document.getElementById('form_json').value = JSON.stringify(json);
  // finally submit form (normal POST)
  ev.target.submit();
});

// helper to read file as dataURL
function readFileAsDataURL(file){
  return new Promise((res, rej)=>{
    const r = new FileReader();
    r.onload = ()=> res(r.result);
    r.onerror = err => rej(err);
    r.readAsDataURL(file);
  });
}

// small UX: clicking a tool also creates a 1-col row + field (for quick add)
document.querySelectorAll('.tool').forEach(t=>{
  t.addEventListener('dblclick', ()=>{
    const type = t.dataset.type;
    if (type.startsWith('row-')) {
      const cols = parseInt(type.split('-')[1],10) || 1;
      createRow(cols);
    } else {
      const row = createRow(1);
      createFieldBlock(type, row.querySelector('.column'));
    }
  });
});