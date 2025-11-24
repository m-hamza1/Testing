<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['form_title'] ?? 'Untitled Form';
    $html_code = $_POST['html_code'] ?? '';

    // Convert HTML to a format that can be stored in form_json
    $form_json = json_encode([
        'type' => 'html',
        'content' => $html_code
    ]);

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
    <meta charset="UTF-8">
    <title>Create Form with HTML - PMEX Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css" />
    <link rel="stylesheet" href="../assets/css/html-form-creator.css" />
</head>
<body>
<div class="dashboard-container">
    <?php include 'includes/sidebar.php'; ?>
    
    <main class="main-content">
        <?php include 'includes/header.php'; ?>

        <section class="content-area">
            <div class="html-form-creator">
                <h2>Create Form with HTML</h2>
                <?= $message ?>
                
                <form method="POST" action="" id="htmlFormCreator">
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
                            value="<?= htmlspecialchars($_POST['form_title'] ?? '') ?>"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="html_code">HTML Code <small style="color: rgba(255,255,255,0.7);">(Paste your form HTML here)</small></label>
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
                        ><?= htmlspecialchars($_POST['html_code'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="btn-container">
                        <button type="submit" class="btn btn-primary">
                            Save Form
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
                document.getElementById('htmlFormCreator').addEventListener('submit', function(e) {
                    const title = document.getElementById('form_title').value.trim();
                    const code = document.getElementById('html_code').value.trim();
                    
                    if (!code.includes('<form')) {
                        if (!confirm("Your HTML code doesn't contain a <form> tag. Are you sure you want to continue?")) {
                            e.preventDefault();
                        }
                    }
                });
            </script>
        </section>
    </main>
</div>
</body>
</html>