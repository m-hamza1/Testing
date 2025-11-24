<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$form_id = null;
$form_title = '';
$sheet_url = '';

// Get user's assigned form
$stmt = $conn->prepare("SELECT f.id, f.title, f.form_json FROM forms f INNER JOIN users u ON u.form_id = f.id WHERE u.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $form_id = $row['id'];
    $form_title = $row['title'];
}
$stmt->close();

// Check if user already has a sheet URL stored
$stmt = $conn->prepare("SELECT sheet_url FROM user_sheets WHERE user_id = ? AND form_id = ?");
$stmt->bind_param("ii", $user_id, $form_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $sheet_url = $row['sheet_url'];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Google Sheet - PMEX eForms Suite</title>
    <link rel="stylesheet" href="../assets/css/admin.css" />
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9f9f9; margin: 0; }
        
        .dashboard-container { display: flex; min-height: 100vh; }
        .main-content { flex: 1; padding: 20px; }
        
        .container { width: 100%; max-width: 1400px; margin: 0 auto; }
        
        .header-area {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        h2 { 
            margin: 0; 
            color: #333; 
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: #f4f4f4;
            border: none;
            border-radius: 6px;
            color: #333;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .back-button:hover {
            background: #e0e0e0;
        }

        /* Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
            text-decoration: none;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .btn-primary { background: #4285f4; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-info { background: #17a2b8; color: white; }
        .btn:disabled { background: #ccc; cursor: not-allowed; transform: none; }

        #saveBtn {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 12px 24px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        #saveBtn:hover { background-color: #218838; }
        #saveBtn:disabled { background-color: #ccc; cursor: not-allowed; }

        /* Table Styles */
        .table-wrapper { overflow-x: auto; background: white; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        table { border-collapse: collapse; width: 100%; min-width: 600px; }
        th, td { border-bottom: 1px solid #eee; padding: 12px 15px; text-align: left; font-size: 14px; }
        th { background: #f4f4f4; color: #555; font-weight: 600; text-transform: uppercase; font-size: 12px; }
        tr:hover { background-color: #f1f1f1; }
        
        .status-msg { margin-left: 15px; font-weight: bold; }
        .success { color: green; }
        .error { color: red; }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        .add-entry-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .add-entry-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .setup-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .step-number {
            width: 32px;
            height: 32px;
            background: #4285f4;
            color: white;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 10px;
        }
        
        .code-block {
            background: #f5f5f5;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 15px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            overflow-x: auto;
            margin: 10px 0;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .field-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            margin: 15px 0;
        }
        
        .field-tag {
            background: #e3f2fd;
            border: 1px solid #90caf9;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 13px;
            color: #1976d2;
        }
        
        .info-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include 'includes/header.php'; ?>

        <div class="container">
            <div class="info-banner">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <div>
                    <strong>Your Personal Google Sheet for: <?= htmlspecialchars($form_title) ?></strong><br>
                    <small>Enter data in your sheet. It will automatically sync to your dashboard every 10 seconds.</small>
                </div>
            </div>
            
            <div class="header-area">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <a href="entries.php" class="back-button">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="19" y1="12" x2="5" y2="12"></line>
                            <polyline points="12 19 5 12 12 5"></polyline>
                        </svg>
                        Back to Entries
                    </a>
                    <h2>
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 3h18v18H3zM3 9h18M9 21V3"></path>
                        </svg>
                        My Google Sheet
                    </h2>
                </div>
                <div style="display:flex; align-items:center; gap: 10px;">
                    <?php if ($sheet_url): ?>
                        <a href="<?= htmlspecialchars($sheet_url) ?>" target="_blank" class="add-entry-btn" style="background: #1a73e8; border: none; text-decoration: none;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                                <polyline points="15 3 21 3 21 9"></polyline>
                                <line x1="10" y1="14" x2="21" y2="3"></line>
                            </svg>
                            Open My Sheet
                        </a>
                    <?php else: ?>
                        <button onclick="alert('Please enter your Google Sheet URL in the form below')" class="add-entry-btn" style="background: #666;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                            No Sheet Configured
                        </button>
                    <?php endif; ?>
                    <span id="statusMessage" class="status-msg"></span>
                    <button id="saveBtn" onclick="saveToDatabase()">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                            <polyline points="7 3 7 8 15 8"></polyline>
                        </svg>
                        Sync to Dashboard
                    </button>
                </div>
            </div>

            <?php if (!$sheet_url): ?>
            <!-- Automatic Sheet Setup Guide -->
            <div class="setup-card">
                <h3 style="margin: 0 0 20px 0; color: #333; font-size: 24px;">
                    🚀 Automatic Google Sheet Setup
                </h3>
                <p style="color: #666; margin-bottom: 30px;">
                    Follow these simple steps to create your personalized Google Sheet with automatic field detection from your assigned form.
                </p>

                <!-- Step 1: Create Sheet -->
                <div style="margin-bottom: 30px;">
                    <h4 style="display: flex; align-items: center; margin-bottom: 15px;">
                        <span class="step-number">1</span>
                        Create New Google Sheet
                    </h4>
                    <p style="color: #666; margin-left: 42px; margin-bottom: 10px;">
                        Click the button below to create a new Google Sheet in your Google account:
                    </p>
                    <div style="margin-left: 42px;">
                        <a href="https://sheets.google.com/create" target="_blank" class="btn btn-success">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 3h18v18H3zM3 9h18M9 21V3"></path>
                            </svg>
                            Create New Google Sheet
                        </a>
                    </div>
                </div>

                <!-- Step 2: Form Fields -->
                <div style="margin-bottom: 30px;">
                    <h4 style="display: flex; align-items: center; margin-bottom: 15px;">
                        <span class="step-number">2</span>
                        Your Form Fields (Auto-Detected)
                    </h4>
                    <p style="color: #666; margin-left: 42px; margin-bottom: 10px;">
                        These fields were automatically extracted from your assigned form:
                    </p>
                    <div style="margin-left: 42px;">
                        <button onclick="loadFormFields()" class="btn btn-primary" id="loadFieldsBtn">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="23 4 23 10 17 10"></polyline>
                                <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                            </svg>
                            Load Form Fields
                        </button>
                        <div id="fieldsList" style="margin-top: 15px;"></div>
                    </div>
                </div>

                <!-- Step 3: Download Template -->
                <div style="margin-bottom: 30px;">
                    <h4 style="display: flex; align-items: center; margin-bottom: 15px;">
                        <span class="step-number">3</span>
                        Download CSV Template (Optional)
                    </h4>
                    <p style="color: #666; margin-left: 42px; margin-bottom: 10px;">
                        Download a ready-made CSV template with your form fields:
                    </p>
                    <div style="margin-left: 42px;">
                        <a href="download_sheet_template.php" class="btn btn-info">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                            Download CSV Template
                        </a>
                        <small style="display: block; color: #666; margin-top: 5px;">
                            Import this file into your Google Sheet
                        </small>
                    </div>
                </div>

                <!-- Step 4: Setup Script -->
                <div style="margin-bottom: 30px;">
                    <h4 style="display: flex; align-items: center; margin-bottom: 15px;">
                        <span class="step-number">4</span>
                        Copy Apps Script Code
                    </h4>
                    <p style="color: #666; margin-left: 42px; margin-bottom: 10px;">
                        In your Google Sheet, go to <strong>Extensions → Apps Script</strong> and paste this code:
                    </p>
                    <div style="margin-left: 42px;">
                        <button onclick="copyScriptCode()" class="btn btn-primary" id="copyScriptBtn">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                            </svg>
                            Copy Script Code
                        </button>
                        <div id="scriptCode" class="code-block" style="display: none; margin-top: 10px;"></div>
                    </div>
                </div>

                <!-- Step 5: Deploy Web App -->
                <div style="margin-bottom: 30px;">
                    <h4 style="display: flex; align-items: center; margin-bottom: 15px;">
                        <span class="step-number">5</span>
                        Deploy as Web App
                    </h4>
                    <div style="margin-left: 42px; color: #666;">
                        <ol style="margin: 0; padding-left: 20px;">
                            <li style="margin-bottom: 8px;">In Apps Script editor, click <strong>Deploy → New deployment</strong></li>
                            <li style="margin-bottom: 8px;">Select type: <strong>Web app</strong></li>
                            <li style="margin-bottom: 8px;">Execute as: <strong>Me</strong></li>
                            <li style="margin-bottom: 8px;">Who has access: <strong>Anyone</strong></li>
                            <li style="margin-bottom: 8px;">Click <strong>Deploy</strong></li>
                            <li>Copy the <strong>Web App URL</strong></li>
                        </ol>
                    </div>
                </div>

                <!-- Step 6: Configure URL -->
                <div style="margin-bottom: 30px;">
                    <h4 style="display: flex; align-items: center; margin-bottom: 15px;">
                        <span class="step-number">6</span>
                        Configure Your Sheet URL
                    </h4>
                    <form id="sheetConfigForm" style="margin-left: 42px; max-width: 600px;">
                        <div style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 500; color: #555;">
                                Your Google Sheet URL
                            </label>
                            <input 
                                type="url" 
                                id="sheetUrl" 
                                name="sheet_url" 
                                required
                                placeholder="https://docs.google.com/spreadsheets/d/YOUR_SHEET_ID/edit"
                                style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px;"
                            />
                            <small style="color: #666; display: block; margin-top: 5px;">
                                Paste your Google Sheet URL here
                            </small>
                        </div>
                        <button 
                            type="submit" 
                            class="btn btn-success"
                            style="padding: 12px 24px;"
                        >
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            Save Configuration & Start Syncing
                        </button>
                    </form>
                </div>
            </div>
            <?php else: ?>
            <!-- Embedded Google Sheet -->
            <div style="background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h3 style="margin: 0; color: #333; display: flex; align-items: center; gap: 8px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="9" y1="3" x2="9" y2="21"></line>
                        </svg>
                        Your Sheet View
                    </h3>
                    <span style="color: #0F9D58; font-size: 12px; display: flex; align-items: center; gap: 5px;">
                        <span style="width: 8px; height: 8px; background: #0F9D58; border-radius: 50%; display: inline-block; animation: pulse 2s infinite;"></span>
                        Live Syncing
                    </span>
                </div>
                <iframe 
                    src="<?= htmlspecialchars($sheet_url) ?>" 
                    width="100%" 
                    height="600px" 
                    style="border: 1px solid #e0e0e0; border-radius: 4px;"
                    frameborder="0">
                </iframe>
            </div>
            <?php endif; ?>

            <div class="table-wrapper">
                <div style="padding: 15px; background: #f8f9fa; border-bottom: 2px solid #e0e0e0;">
                    <h3 style="margin: 0 0 5px 0; color: #333; display: flex; align-items: center; gap: 8px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
                        </svg>
                        Your Entries Preview
                    </h3>
                    <p style="margin: 0; color: #666; font-size: 13px;">Only your entries are shown here</p>
                </div>
                <table id="sheetTable">
                    <thead></thead>
                    <tbody>
                        <tr><td colspan="100%" style="text-align:center; padding: 20px;">Loading your data...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script src="../assets/js/admin.js"></script>
<script>
    let formData = null;
    
    // Load Form Fields
    async function loadFormFields() {
        const btn = document.getElementById('loadFieldsBtn');
        btn.disabled = true;
        btn.innerHTML = 'Loading...';
        
        try {
            const response = await fetch('get_sheet_template.php');
            const result = await response.json();
            
            console.log('API Response:', result); // Debug log
            
            if (result.status === 'success') {
                formData = result;
                displayFormFields(result.fields, result.headers);
                btn.innerHTML = '✓ Fields Loaded (' + result.fields.length + ')';
                btn.style.background = '#28a745';
                
                // Show debug info if available
                if (result.debug) {
                    console.log('Debug Info:', result.debug);
                }
            } else {
                console.error('Error:', result);
                let errorMsg = result.message;
                if (result.debug) {
                    errorMsg += '\n\nDebug Info:\n';
                    errorMsg += 'Form ID: ' + result.debug.form_id + '\n';
                    errorMsg += 'Form Title: ' + result.debug.form_title + '\n';
                    errorMsg += 'Content Length: ' + result.debug.content_length + '\n';
                    if (result.debug.content_preview) {
                        errorMsg += 'Content Preview: ' + result.debug.content_preview.substring(0, 100) + '...';
                    }
                }
                alert(errorMsg);
                btn.disabled = false;
                btn.innerHTML = 'Load Form Fields';
            }
        } catch (error) {
            console.error('Fetch Error:', error);
            alert('Failed to load form fields. Check console for details.');
            btn.disabled = false;
            btn.innerHTML = 'Load Form Fields';
        }
    }
    
    function displayFormFields(fields, headers) {
        const fieldsList = document.getElementById('fieldsList');
        
        let html = '<div class="field-list">';
        fields.forEach(field => {
            html += `<div class="field-tag">📝 ${field.label}</div>`;
        });
        html += '</div>';
        
        html += `<div style="margin-top: 15px; padding: 12px; background: #e8f5e9; border-radius: 6px; color: #2e7d32;">
            <strong>✓ ${fields.length} fields detected</strong> - These will be your sheet columns
        </div>`;
        
        fieldsList.innerHTML = html;
    }
    
    // Copy Script Code
    async function copyScriptCode() {
        if (!formData) {
            alert('Please load form fields first (Step 2)');
            return;
        }
        
        const scriptDiv = document.getElementById('scriptCode');
        const btn = document.getElementById('copyScriptBtn');
        
        scriptDiv.textContent = formData.script;
        scriptDiv.style.display = 'block';
        
        // Copy to clipboard
        try {
            await navigator.clipboard.writeText(formData.script);
            btn.innerHTML = '✓ Copied to Clipboard!';
            btn.style.background = '#28a745';
            
            setTimeout(() => {
                btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                </svg> Copy Script Code`;
                btn.style.background = '#4285f4';
            }, 2000);
        } catch (err) {
            alert('Please copy the code manually from the box below');
        }
    }
    
    // Sheet Configuration Form
    document.getElementById('sheetConfigForm')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        
        try {
            const response = await fetch('save_user_sheet_config.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            
            if (result.status === 'success') {
                alert('Sheet configured successfully! Page will reload.');
                window.location.reload();
            } else {
                alert('Error: ' + result.message);
            }
        } catch (error) {
            alert('Failed to save configuration');
        }
    });

    // API URL from user's sheet (this will be dynamic based on user's configured sheet)
    const apiUrl = "<?= $sheet_url ?>";
    
    let globalSheetData = [];
    let previousDataJSON = "";
    let lastSavedDataJSON = "";

    async function fetchSheet() {
        if (!apiUrl) return;
        
        try {
            // Extract sheet ID and create API endpoint
            const sheetIdMatch = apiUrl.match(/\/d\/([a-zA-Z0-9-_]+)/);
            if (!sheetIdMatch) return;
            
            const sheetId = sheetIdMatch[1];
            const apiEndpoint = `https://script.google.com/macros/s/AKfycbzEADgvSDvn3Ej0yzEcDX7eaIgpDqZlvaxqFpyofw4OW3iINxyVcVIG1hqCRLUayTlbbQ/exec`;
            
            const res = await fetch(apiEndpoint);
            const data = await res.json();
            const currentDataJSON = JSON.stringify(data);

            if (currentDataJSON !== previousDataJSON) {
                previousDataJSON = currentDataJSON;
                globalSheetData = data;

                const table = document.getElementById("sheetTable");
                const thead = table.querySelector("thead");
                const tbody = table.querySelector("tbody");

                if (!data || data.length === 0) {
                    tbody.innerHTML = "<tr><td colspan='100%' style='text-align:center;'>No data in your sheet yet</td></tr>";
                    return;
                }

                const headers = Object.keys(data[0]);
                thead.innerHTML = "<tr>" + headers.map(h => `<th>${h}</th>`).join("") + "</tr>";

                tbody.innerHTML = "";
                data.forEach(row => {
                    tbody.innerHTML += "<tr>" + headers.map(h => `<td>${row[h]}</td>`).join("") + "</tr>";
                });
            }

        } catch(err) {
            console.error("Error fetching data:", err);
        }
    }

    async function saveToDatabase(isAutoSave = false) {
        if (globalSheetData.length === 0) {
            if (!isAutoSave) alert("No data available to save!");
            return;
        }

        const currentDataJSON = JSON.stringify(globalSheetData);
        
        if (isAutoSave && currentDataJSON === lastSavedDataJSON) {
            return;
        }

        const btn = document.getElementById("saveBtn");
        const status = document.getElementById("statusMessage");
        
        btn.disabled = true;
        btn.innerHTML = "Saving...";
        status.innerText = "";

        try {
            const response = await fetch('save_user_sheet_data.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(globalSheetData)
            });

            const result = await response.json();

            if (result.status === 'success') {
                lastSavedDataJSON = currentDataJSON;
                status.innerText = "✔ " + result.message;
                status.className = "status-msg success";
                
                if (!isAutoSave) {
                    setTimeout(() => {
                        window.location.href = 'entries.php';
                    }, 1500);
                }
            } else {
                status.innerText = "✘ " + result.message;
                status.className = "status-msg error";
                if (!isAutoSave) alert("Error: " + result.message);
            }

        } catch (error) {
            console.error('Error:', error);
            status.innerText = "✘ Server connection failed.";
            status.className = "status-msg error";
        } finally {
            btn.disabled = false;
            btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                    <polyline points="7 3 7 8 15 8"></polyline>
                </svg> Sync to Dashboard`;
        }
    }

    // Initial fetch
    if (apiUrl) {
        fetchSheet();
        setInterval(fetchSheet, 5000);
        setInterval(() => saveToDatabase(true), 10000);
    }
</script>
</body>
</html>
