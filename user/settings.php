<?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$message = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $company_name = $_POST['company_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $logo_text = $_POST['logo_text'] ?? '';
    
    $logo_path = $user['logo_path'] ?? '';
    
    // Handle logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = "../uploads/user_logos/";
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $new_filename = "user_logo_" . $user_id . "_" . time() . "." . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)) {
            $logo_path = "uploads/user_logos/" . $new_filename;
            
            // Delete old logo if exists
            if ($user['logo_path'] && file_exists("../" . $user['logo_path'])) {
                unlink("../" . $user['logo_path']);
            }
        }
    }
    
    // Update user information
    // Try with logo_text column first
    $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, company_name = ?, phone = ?, address = ?, logo_path = ?, logo_text = ? WHERE id = ?");
    
    if ($stmt === false) {
        // Fallback: Update without logo_text if column doesn't exist
        $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, company_name = ?, phone = ?, address = ?, logo_path = ? WHERE id = ?");
        if ($stmt === false) {
            $message = "<div class='error-message'>✗ Database error: " . htmlspecialchars($conn->error) . "</div>";
        } else {
            $stmt->bind_param("ssssssi", $username, $email, $company_name, $phone, $address, $logo_path, $user_id);
            
            if ($stmt->execute()) {
                $message = "<div class='success-message'>✓ Settings updated successfully!</div>";
                
                // Update session
                $_SESSION['username'] = $username;
                
                // Reload user data
                $reload_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $reload_stmt->bind_param("i", $user_id);
                $reload_stmt->execute();
                $user = $reload_stmt->get_result()->fetch_assoc();
                $reload_stmt->close();
            } else {
                $message = "<div class='error-message'>✗ Error updating settings. Please try again.</div>";
            }
            $stmt->close();
        }
    } else {
        $stmt->bind_param("sssssssi", $username, $email, $company_name, $phone, $address, $logo_path, $logo_text, $user_id);
        
        if ($stmt->execute()) {
            $message = "<div class='success-message'>✓ Settings updated successfully!</div>";
            
            // Update session
            $_SESSION['username'] = $username;
            
            // Reload user data
            $reload_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $reload_stmt->bind_param("i", $user_id);
            $reload_stmt->execute();
            $user = $reload_stmt->get_result()->fetch_assoc();
            $reload_stmt->close();
        } else {
            $message = "<div class='error-message'>✗ Error updating settings. Please try again.</div>";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Settings - PMEX eForms Suite</title>
    <link rel="stylesheet" href="../assets/css/admin.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        .settings-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .page-header {
            margin-bottom: 30px;
            animation: slideDown 0.6s ease;
        }
        
        .page-header h1 {
            font-size: 32px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .page-header h1 i {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 28px;
        }
        
        .page-header p {
            color: rgba(255, 255, 255, 0.6);
            font-size: 15px;
            margin-left: 40px;
        }
        
        .settings-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
            backdrop-filter: blur(20px);
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 0;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: fadeInUp 0.7s ease;
        }
        
        .settings-tabs {
            display: flex;
            background: rgba(0, 0, 0, 0.2);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 0;
        }
        
        .tab-btn {
            flex: 1;
            padding: 20px;
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.6);
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .tab-btn:hover {
            color: rgba(255, 255, 255, 0.9);
            background: rgba(255, 255, 255, 0.03);
        }
        
        .tab-btn.active {
            color: #fff;
            background: rgba(102, 126, 234, 0.15);
        }
        
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 3px 3px 0 0;
        }
        
        .tab-content {
            padding: 35px;
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        .logo-upload-zone {
            background: rgba(255, 255, 255, 0.03);
            border: 2px dashed rgba(255, 255, 255, 0.2);
            border-radius: 16px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            margin-bottom: 25px;
        }
        
        .logo-upload-zone:hover {
            border-color: rgba(102, 126, 234, 0.5);
            background: rgba(102, 126, 234, 0.05);
        }
        
        .logo-upload-zone.has-image {
            border-style: solid;
            border-color: rgba(102, 126, 234, 0.3);
        }
        
        .current-logo {
            margin-bottom: 20px;
        }
        
        .logo-display {
            position: relative;
            display: inline-block;
        }
        
        .logo-display img {
            max-width: 250px;
            max-height: 120px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s ease;
        }
        
        .logo-display:hover img {
            transform: scale(1.05);
        }
        
        .upload-icon {
            font-size: 48px;
            color: rgba(255, 255, 255, 0.3);
            margin-bottom: 15px;
        }
        
        .upload-text {
            color: rgba(255, 255, 255, 0.7);
            font-size: 15px;
            margin-bottom: 8px;
        }
        
        .upload-hint {
            color: rgba(255, 255, 255, 0.4);
            font-size: 13px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 10px;
        }
        
        .form-group label i {
            color: rgba(102, 126, 234, 0.8);
            font-size: 16px;
        }
        
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            color: #fff;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .form-group input[type="text"]:focus,
        .form-group input[type="email"]:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: rgba(102, 126, 234, 0.5);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-group small {
            display: block;
            color: rgba(255, 255, 255, 0.5);
            font-size: 12px;
            margin-top: 6px;
        }
        
        .info-card {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border: 1px solid rgba(102, 126, 234, 0.2);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 25px;
            display: flex;
            gap: 12px;
        }
        
        .info-card i {
            color: #667eea;
            font-size: 20px;
            margin-top: 2px;
        }
        
        .info-card-content {
            flex: 1;
        }
        
        .info-card-title {
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        
        .info-card-text {
            color: rgba(255, 255, 255, 0.7);
            font-size: 13px;
            line-height: 1.5;
        }
        
        .form-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            padding-top: 25px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .form-btn {
            padding: 12px 28px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-save {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            border: none;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }
        
        .btn-cancel {
            background: rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
        }
        
        .success-message {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(5, 150, 105, 0.15));
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #10b981;
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.5s ease;
        }
        
        .success-message::before {
            content: '\f058';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 20px;
        }
        
        .error-message {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.15), rgba(220, 38, 38, 0.15));
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.5s ease;
        }
        
        .error-message::before {
            content: '\f06a';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 20px;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .settings-tabs {
                flex-direction: column;
            }
            
            .tab-btn.active::after {
                height: 100%;
                width: 3px;
                left: 0;
                right: auto;
                top: 0;
                bottom: 0;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .form-btn {
                width: 100%;
                justify-content: center;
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
            <div class="settings-container">
                <div class="page-header">
                    <h1>
                        <i class="fas fa-cog"></i>
                        Account Settings
                    </h1>
                    <p>Manage your profile, company information, and branding</p>
                </div>
                
                <?= $message ?>
                
                <div class="settings-card">
                    <div class="settings-tabs">
                        <button class="tab-btn active" onclick="switchTab('logo')">
                            <i class="fas fa-image"></i> Logo & Branding
                        </button>
                        <button class="tab-btn" onclick="switchTab('profile')">
                            <i class="fas fa-user"></i> Profile
                        </button>
                        <button class="tab-btn" onclick="switchTab('company')">
                            <i class="fas fa-building"></i> Company Info
                        </button>
                    </div>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <!-- Logo & Branding Tab -->
                        <div id="tab-logo" class="tab-content active">
                            <div class="info-card">
                                <i class="fas fa-info-circle"></i>
                                <div class="info-card-content">
                                    <div class="info-card-title">Logo Guidelines</div>
                                    <div class="info-card-text">
                                        Upload a high-quality logo (PNG or JPG). Recommended size: 400x200 pixels. 
                                        Your logo will appear on all printed forms and documents.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="logo-upload-zone <?= !empty($user['logo_path']) ? 'has-image' : '' ?>" onclick="document.getElementById('logo').click()">
                                <?php if (!empty($user['logo_path']) && file_exists("../" . $user['logo_path'])): ?>
                                    <div class="current-logo">
                                        <div class="logo-display">
                                            <img src="../<?= htmlspecialchars($user['logo_path']) ?>" alt="Current Logo" id="currentLogoImg">
                                        </div>
                                        <p style="color: rgba(255,255,255,0.5); margin-top: 15px; font-size: 13px;">
                                            <i class="fas fa-check-circle" style="color: #10b981;"></i> Current Logo
                                        </p>
                                    </div>
                                <?php else: ?>
                                    <i class="fas fa-cloud-upload-alt upload-icon"></i>
                                    <div class="upload-text">Click to upload your company logo</div>
                                    <div class="upload-hint">or drag and drop your file here</div>
                                <?php endif; ?>
                                
                                <input type="file" id="logo" name="logo" accept="image/*" style="display: none;" onchange="previewLogo(this)">
                            </div>
                            
                            <div id="logoPreview" style="text-align: center; margin-bottom: 20px; display: none;">
                                <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 12px; padding: 20px; display: inline-block;">
                                    <img id="previewImg" style="max-width: 250px; max-height: 120px; border-radius: 8px;" alt="New Logo Preview">
                                    <p style="color: #10b981; margin-top: 12px; font-size: 13px;">
                                        <i class="fas fa-sparkles"></i> New Logo Preview
                                    </p>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="logo_text">
                                    <i class="fas fa-text-width"></i>
                                    Logo Text / Company Tagline
                                </label>
                                <textarea id="logo_text" name="logo_text" rows="3" placeholder="e.g., Your Trusted Healthcare Partner"><?= htmlspecialchars($user['logo_text'] ?? '') ?></textarea>
                                <small>
                                    <i class="fas fa-lightbulb"></i> 
                                    This text will be displayed alongside your logo on all printed forms and documents.
                                </small>
                            </div>
                        </div>
                        
                        <!-- Profile Tab -->
                        <div id="tab-profile" class="tab-content">
                            <div class="info-card">
                                <i class="fas fa-user-circle"></i>
                                <div class="info-card-content">
                                    <div class="info-card-title">Personal Information</div>
                                    <div class="info-card-text">
                                        Keep your personal details up to date for better communication and system notifications.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="username">
                                        <i class="fas fa-user"></i>
                                        Full Name
                                    </label>
                                    <input type="text" id="username" name="username" required value="<?= htmlspecialchars($user['username'] ?? '') ?>" placeholder="Enter your full name">
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">
                                        <i class="fas fa-envelope"></i>
                                        Email Address
                                    </label>
                                    <input type="email" id="email" name="email" required value="<?= htmlspecialchars($user['email'] ?? '') ?>" placeholder="your.email@example.com">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">
                                    <i class="fas fa-phone"></i>
                                    Phone Number
                                </label>
                                <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="+1 (555) 000-0000">
                                <small>
                                    <i class="fas fa-info-circle"></i> 
                                    Include country code for international numbers
                                </small>
                            </div>
                        </div>
                        
                        <!-- Company Info Tab -->
                        <div id="tab-company" class="tab-content">
                            <div class="info-card">
                                <i class="fas fa-building"></i>
                                <div class="info-card-content">
                                    <div class="info-card-title">Company Details</div>
                                    <div class="info-card-text">
                                        Your company information will be used across all forms and reports generated by the system.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="company_name">
                                    <i class="fas fa-building"></i>
                                    Company Name
                                </label>
                                <input type="text" id="company_name" name="company_name" value="<?= htmlspecialchars($user['company_name'] ?? '') ?>" placeholder="Enter your company name">
                            </div>
                            
                            <div class="form-group">
                                <label for="address">
                                    <i class="fas fa-map-marker-alt"></i>
                                    Company Address
                                </label>
                                <textarea id="address" name="address" rows="4" placeholder="Enter complete company address including street, city, state, and postal code"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                                <small>
                                    <i class="fas fa-info-circle"></i> 
                                    This address will appear on printed forms and official documents
                                </small>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="form-actions">
                            <a href="dashboard.php" class="form-btn btn-cancel">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="form-btn btn-save">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>

<script>
// Tab switching functionality
function switchTab(tabName) {
    // Remove active class from all tabs and contents
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
    
    // Add active class to clicked tab and corresponding content
    event.target.closest('.tab-btn').classList.add('active');
    document.getElementById('tab-' + tabName).classList.add('active');
}

// Logo preview functionality
function previewLogo(input) {
    const preview = document.getElementById('logoPreview');
    const previewImg = document.getElementById('previewImg');
    const uploadZone = document.querySelector('.logo-upload-zone');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.style.display = 'block';
            uploadZone.classList.add('has-image');
            
            // Hide current logo when new one is selected
            const currentLogo = document.querySelector('.current-logo');
            if (currentLogo) {
                currentLogo.style.display = 'none';
            }
        }
        
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.display = 'none';
        uploadZone.classList.remove('has-image');
    }
}

// Drag and drop functionality
const uploadZone = document.querySelector('.logo-upload-zone');

if (uploadZone) {
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        uploadZone.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        uploadZone.addEventListener(eventName, () => {
            uploadZone.style.borderColor = 'rgba(102, 126, 234, 0.8)';
            uploadZone.style.background = 'rgba(102, 126, 234, 0.1)';
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        uploadZone.addEventListener(eventName, () => {
            uploadZone.style.borderColor = 'rgba(255, 255, 255, 0.2)';
            uploadZone.style.background = 'rgba(255, 255, 255, 0.03)';
        }, false);
    });

    uploadZone.addEventListener('drop', function(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        
        if (files.length > 0) {
            document.getElementById('logo').files = files;
            previewLogo(document.getElementById('logo'));
        }
    }, false);
}

// Auto-hide success/error messages after 5 seconds
setTimeout(function() {
    const messages = document.querySelectorAll('.success-message, .error-message');
    messages.forEach(msg => {
        msg.style.transition = 'opacity 0.5s ease';
        msg.style.opacity = '0';
        setTimeout(() => msg.remove(), 500);
    });
}, 5000);
</script>

<script src="../assets/js/admin.js"></script>
</body>
</html>