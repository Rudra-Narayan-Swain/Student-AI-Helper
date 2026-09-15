<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

if (!isAdmin()) {
    header("Location: ../student/dashboard.php");
    exit();
}

$errors = [];
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $api_provider = sanitizeInput($_POST['api_provider']);
    $api_key = sanitizeInput($_POST['api_key']);
    $raw_model_name = sanitizeInput($_POST['model_name']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Clean model name: if user pasted multiple or descriptions, extract only first token
    $tokens = preg_split('/[\s,\(\)]+/', trim($raw_model_name));
    $model_name = !empty($tokens[0]) ? $tokens[0] : trim($raw_model_name);
    
    // Validation
    if (empty($api_provider)) {
        $errors[] = "API Provider is required";
    }
    
    if (empty($api_key)) {
        $errors[] = "API Key is required";
    }
    
    if (empty($model_name)) {
        $errors[] = "Model Name is required";
    }
    
    // If no errors, update settings
    if (empty($errors)) {
        // If this model is set as active, deactivate others
        if ($is_active) {
            $conn->query("UPDATE ai_settings SET is_active = 0");
        }
        
        // Check if settings exist
        $check = $conn->query("SELECT id FROM ai_settings LIMIT 1");
        
        if ($check && $check->num_rows > 0) {
            // Update existing settings
            $stmt = $conn->prepare("UPDATE ai_settings SET api_provider = ?, api_key = ?, model_name = ?, is_active = ?, updated_at = NOW() WHERE id = (SELECT id FROM (SELECT id FROM ai_settings LIMIT 1) as t)");
            $stmt->bind_param("sssi", $api_provider, $api_key, $model_name, $is_active);
        } else {
            // Insert new settings
            $stmt = $conn->prepare("INSERT INTO ai_settings (api_provider, api_key, model_name, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
            $stmt->bind_param("sssi", $api_provider, $api_key, $model_name, $is_active);
        }
        
        if ($stmt->execute()) {
            $success = "AI settings updated successfully!";
            if (function_exists('logAction')) {
                logAction($conn, 'admin_update_ai_settings', "Updated AI settings for provider: $api_provider ($model_name)");
            }
        } else {
            $errors[] = "Failed to update AI settings. Please try again.";
        }
    }
}

// Get current AI settings
$stmt = $conn->prepare("SELECT * FROM ai_settings LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();
$current_settings = null;

if ($result && $result->num_rows > 0) {
    $current_settings = $result->fetch_assoc();
}

$pageTitle = 'AI Settings — Admin Panel';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php $cssPath = '../assets/css/style.css'; include '../includes/head.php'; ?>
    <style>
        .form-label { display: block; font-weight: 600; font-size: 0.875rem; color: #cbd5e1; margin-bottom: 0.5rem; }
        .form-input {
            width: 100%;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.12);
            color: #f1f5f9;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: var(--transition);
            outline: none;
        }
        .form-input:focus {
            border-color: var(--neon-purple);
            box-shadow: 0 0 0 3px rgba(124,58,237,0.25);
            background: rgba(255,255,255,0.08);
        }
        .preset-btn {
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.12);
            color: #94a3b8;
            padding: 0.35rem 0.75rem;
            border-radius: 8px;
            font-size: 0.78rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        .preset-btn:hover {
            background: rgba(124,58,237,0.2);
            color: #c4b5fd;
            border-color: rgba(124,58,237,0.4);
        }
    </style>
</head>
<body>
    <?php include '../includes/admin_nav.php'; ?>

    <div class="container main-content">
        <!-- Hero -->
        <div style="background: linear-gradient(135deg, #1a0a2e, #0d1b3e, #0a1628); border-radius: 1.25rem; padding: 2rem 2.25rem; margin-bottom: 1.75rem; border: 1px solid rgba(6,182,212,0.2); box-shadow: 0 0 40px rgba(6,182,212,0.08);" class="animate-slideUp">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.5rem;">
                        <span style="padding: 0.25rem 0.75rem; background: rgba(6,182,212,0.15); border: 1px solid rgba(6,182,212,0.35); border-radius: 100px; font-size: 0.72rem; font-weight: 700; color: #67e8f9;">
                            <i class="fas fa-robot"></i> AI CONFIGURATION
                        </span>
                        <span style="padding: 0.25rem 0.75rem; background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.25); border-radius: 100px; font-size: 0.72rem; font-weight: 700; color: #6ee7b7;">
                            <i class="fas fa-circle" style="font-size: 0.45rem;"></i> <?php echo ($current_settings && $current_settings['is_active']) ? 'Active' : 'Standby'; ?>
                        </span>
                    </div>
                    <h1 style="font-size: 1.75rem; margin-bottom: 0.3rem;">AI Model <span style="background: var(--grad-cyan); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Settings</span> 🤖</h1>
                    <p style="color: var(--text-muted); font-size: 0.9rem;">Manage API keys, model providers, and tune learning assistance</p>
                </div>
                <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    <a href="test_ai.php" class="btn btn-primary btn-sm"><i class="fas fa-vial"></i> Test Connection</a>
                    <a href="dashboard.php" class="btn btn-ghost btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
                </div>
            </div>
        </div>

        <div style="max-width: 800px; margin: 0 auto;">
            <?php if (!empty($errors)): ?>
                <div style="background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.3); border-radius: 12px; padding: 1rem 1.25rem; margin-bottom: 1.5rem; color: #fca5a5;" class="animate-slideUp">
                    <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; margin-bottom: 0.5rem;">
                        <i class="fas fa-exclamation-triangle"></i> Configuration Errors:
                    </div>
                    <ul style="padding-left: 1.25rem; list-style-type: disc;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div style="background: rgba(16,185,129,0.15); border: 1px solid rgba(16,185,129,0.3); border-radius: 12px; padding: 1rem 1.25rem; margin-bottom: 1.5rem; color: #6ee7b7; display: flex; align-items: center; justify-content: space-between;" class="animate-slideUp">
                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                        <i class="fas fa-check-circle" style="font-size: 1.2rem;"></i>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                    <a href="test_ai.php" class="btn btn-sm btn-cyan" style="border-radius: 8px;">Run Test &rarr;</a>
                </div>
            <?php endif; ?>

            <div class="card animate-slideUp">
                <div class="card-header" style="display: flex; align-items: center; justify-content: space-between;">
                    <h3><i class="fas fa-sliders-h" style="color: var(--neon-purple-lt); margin-right: 0.5rem;"></i>Model Credentials</h3>
                    <?php if ($current_settings): ?>
                        <span class="badge badge-purple">Current: <?php echo htmlspecialchars($current_settings['api_provider']); ?> (<?php echo htmlspecialchars($current_settings['model_name']); ?>)</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <!-- Provider -->
                        <div style="margin-bottom: 1.25rem;">
                            <label class="form-label" for="api_provider"><i class="fas fa-server" style="color: #a855f7; margin-right: 0.35rem;"></i>API Provider</label>
                            <select id="api_provider" name="api_provider" class="form-input" required onchange="updateModelPresets(this.value)">
                                <option value="">-- Select AI Provider --</option>
                                <option value="gemini" <?php echo ($current_settings && $current_settings['api_provider'] == 'gemini') ? 'selected' : ''; ?>>Google Gemini (Recommended)</option>
                                <option value="openai" <?php echo ($current_settings && $current_settings['api_provider'] == 'openai') ? 'selected' : ''; ?>>OpenAI</option>
                                <option value="claude" <?php echo ($current_settings && $current_settings['api_provider'] == 'claude') ? 'selected' : ''; ?>>Anthropic Claude</option>
                            </select>
                        </div>

                        <!-- API Key -->
                        <div style="margin-bottom: 1.25rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                <label class="form-label" for="api_key" style="margin-bottom: 0;"><i class="fas fa-key" style="color: #06b6d4; margin-right: 0.35rem;"></i>API Key</label>
                                <button type="button" onclick="toggleKeyVisibility()" style="background: none; border: none; color: #94a3b8; font-size: 0.8rem; cursor: pointer;">
                                    <i class="fas fa-eye" id="eyeIcon"></i> Show Key
                                </button>
                            </div>
                            <input type="password" id="api_key" name="api_key" value="<?php echo $current_settings ? htmlspecialchars($current_settings['api_key']) : ''; ?>" class="form-input" placeholder="Paste your API key here..." required autocomplete="off">
                        </div>

                        <!-- Model Name -->
                        <div style="margin-bottom: 1.25rem;">
                            <label class="form-label" for="model_name"><i class="fas fa-microchip" style="color: #10b981; margin-right: 0.35rem;"></i>Model Identifier</label>
                            <input type="text" id="model_name" name="model_name" value="<?php echo $current_settings ? htmlspecialchars($current_settings['model_name']) : ''; ?>" class="form-input" placeholder="e.g. gemini-3.6-flash" required>
                            
                            <!-- Quick Presets -->
                            <div style="margin-top: 0.75rem;">
                                <span style="font-size: 0.78rem; color: #64748b; margin-right: 0.5rem;">Quick Presets:</span>
                                <div style="display: inline-flex; gap: 0.4rem; flex-wrap: wrap; margin-top: 0.35rem;" id="presetContainer">
                                    <button type="button" class="preset-btn" onclick="applyPreset('gemini', 'gemini-3.6-flash')">gemini-3.6-flash (Newest)</button>
                                    <button type="button" class="preset-btn" onclick="applyPreset('gemini', 'gemini-2.0-flash-lite')">gemini-2.0-flash-lite</button>
                                    <button type="button" class="preset-btn" onclick="applyPreset('openai', 'gpt-4o-mini')">gpt-4o-mini</button>
                                    <button type="button" class="preset-btn" onclick="applyPreset('openai', 'gpt-4o')">gpt-4o</button>
                                    <button type="button" class="preset-btn" onclick="applyPreset('claude', 'claude-3-5-sonnet-20241022')">claude-3-5-sonnet</button>
                                </div>
                            </div>
                        </div>

                        <!-- Active Toggle -->
                        <div style="margin-bottom: 1.75rem; display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1rem; background: rgba(255,255,255,0.03); border-radius: 10px; border: 1px solid rgba(255,255,255,0.06);">
                            <input id="is_active" name="is_active" type="checkbox" style="width: 18px; height: 18px; accent-color: #7c3aed; cursor: pointer;" <?php echo ($current_settings && $current_settings['is_active']) ? 'checked' : ''; ?>>
                            <label for="is_active" style="cursor: pointer; font-size: 0.9rem; color: #e2e8f0; font-weight: 500;">
                                Enable this model as the primary learning engine for student queries
                            </label>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 0.85rem; font-size: 1rem;">
                            <i class="fas fa-save" style="margin-right: 0.5rem;"></i> Save AI Settings
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    function toggleKeyVisibility() {
        var input = document.getElementById('api_key');
        var icon = document.getElementById('eyeIcon');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    function applyPreset(provider, model) {
        document.getElementById('api_provider').value = provider;
        document.getElementById('model_name').value = model;
    }
    </script>
</body>
</html>