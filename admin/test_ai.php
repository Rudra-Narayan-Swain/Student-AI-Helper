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
$testResult = null;

// Handle test submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $testPrompt = sanitizeInput($_POST['test_prompt']);
    
    if (empty($testPrompt)) {
        $errors[] = "Test prompt is required";
    }
    
    if (empty($errors)) {
        $aiSettings = getAISettings();
        
        if (!$aiSettings) {
            $errors[] = "AI settings not configured. Please configure AI settings first.";
        } else {
            try {
                $testResult = callAI($testPrompt, $aiSettings);
            } catch (Exception $e) {
                $errors[] = "Error testing AI: " . $e->getMessage();
            }
        }
    }
}

// Get current AI settings
$stmt = $conn->prepare("SELECT * FROM ai_settings WHERE is_active = 1 LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();
$current_settings = null;

if ($result && $result->num_rows > 0) {
    $current_settings = $result->fetch_assoc();
}

$pageTitle = 'Test AI Connection — Admin Panel';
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
            font-family: inherit;
        }
        .form-input:focus {
            border-color: var(--neon-cyan);
            box-shadow: 0 0 0 3px rgba(6,182,212,0.25);
            background: rgba(255,255,255,0.08);
        }
        .resp-card {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1rem;
        }
        .resp-title {
            font-weight: 700;
            font-size: 1rem;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
    </style>
</head>
<body>
    <?php include '../includes/admin_nav.php'; ?>

    <div class="container main-content">
        <!-- Hero -->
        <div style="background: linear-gradient(135deg, #1a0a2e, #0d1b3e, #0a1628); border-radius: 1.25rem; padding: 2rem 2.25rem; margin-bottom: 1.75rem; border: 1px solid rgba(124,58,237,0.2); box-shadow: 0 0 40px rgba(124,58,237,0.08);" class="animate-slideUp">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.5rem;">
                        <span style="padding: 0.25rem 0.75rem; background: rgba(124,58,237,0.15); border: 1px solid rgba(124,58,237,0.35); border-radius: 100px; font-size: 0.72rem; font-weight: 700; color: #c4b5fd;">
                            <i class="fas fa-vial"></i> DIAGNOSTICS
                        </span>
                        <span style="padding: 0.25rem 0.75rem; background: rgba(6,182,212,0.15); border: 1px solid rgba(6,182,212,0.35); border-radius: 100px; font-size: 0.72rem; font-weight: 700; color: #67e8f9;">
                            <i class="fas fa-plug"></i> Live Test
                        </span>
                    </div>
                    <h1 style="font-size: 1.75rem; margin-bottom: 0.3rem;">Test AI <span style="background: var(--grad-purple); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Connection</span> ⚡</h1>
                    <p style="color: var(--text-muted); font-size: 0.9rem;">Verify external API connectivity, latency, and response structuring</p>
                </div>
                <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    <a href="ai_settings.php" class="btn btn-ghost btn-sm"><i class="fas fa-cog"></i> AI Settings</a>
                    <a href="dashboard.php" class="btn btn-ghost btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
                </div>
            </div>
        </div>

        <div style="max-width: 860px; margin: 0 auto;">
            <?php if (!empty($errors)): ?>
                <div style="background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.3); border-radius: 12px; padding: 1rem 1.25rem; margin-bottom: 1.5rem; color: #fca5a5;" class="animate-slideUp">
                    <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; margin-bottom: 0.5rem;">
                        <i class="fas fa-exclamation-triangle"></i> Test Failed:
                    </div>
                    <ul style="padding-left: 1.25rem; list-style-type: disc;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Current Settings Card -->
            <?php if ($current_settings): ?>
                <div class="card mb-3 animate-slideUp">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <h3><i class="fas fa-info-circle" style="color: var(--neon-cyan-lt); margin-right: 0.5rem;"></i>Active Engine</h3>
                        <span class="badge badge-green"><i class="fas fa-check-circle" style="margin-right: 0.3rem;"></i>Ready</span>
                    </div>
                    <div class="card-body">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem;">
                            <div style="background: rgba(255,255,255,0.03); padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid rgba(255,255,255,0.06);">
                                <span style="font-size: 0.75rem; color: #94a3b8; text-transform: uppercase;">Provider</span>
                                <div style="font-weight: 700; color: #f1f5f9; font-size: 1.05rem;"><?php echo strtoupper(htmlspecialchars($current_settings['api_provider'])); ?></div>
                            </div>
                            <div style="background: rgba(255,255,255,0.03); padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid rgba(255,255,255,0.06);">
                                <span style="font-size: 0.75rem; color: #94a3b8; text-transform: uppercase;">Model</span>
                                <div style="font-weight: 700; color: #38bdf8; font-size: 1.05rem;"><?php echo htmlspecialchars($current_settings['model_name']); ?></div>
                            </div>
                            <div style="background: rgba(255,255,255,0.03); padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid rgba(255,255,255,0.06);">
                                <span style="font-size: 0.75rem; color: #94a3b8; text-transform: uppercase;">Last Updated</span>
                                <div style="font-weight: 500; color: #cbd5e1; font-size: 0.9rem;"><?php echo htmlspecialchars($current_settings['updated_at'] ?? 'N/A'); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="card mb-3" style="border-color: rgba(245,158,11,0.4); background: rgba(245,158,11,0.08);">
                    <div class="card-body" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <h3 style="color: #fcd34d; font-size: 1.1rem; margin-bottom: 0.25rem;"><i class="fas fa-exclamation-circle"></i> AI Not Configured</h3>
                            <p style="color: #cbd5e1; font-size: 0.875rem;">Please configure your API key before sending test requests.</p>
                        </div>
                        <a href="ai_settings.php" class="btn btn-warning btn-sm">Configure Settings &rarr;</a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Test Form -->
            <div class="card mb-3 animate-slideUp">
                <div class="card-header">
                    <h3><i class="fas fa-terminal" style="color: var(--neon-purple-lt); margin-right: 0.5rem;"></i>Send Test Query</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div style="margin-bottom: 1rem;">
                            <label class="form-label" for="test_prompt">Prompt or Student Question</label>
                            <textarea id="test_prompt" name="test_prompt" rows="3" class="form-input" placeholder="Type a prompt to verify AI output..." required><?php echo isset($_POST['test_prompt']) ? htmlspecialchars($_POST['test_prompt']) : 'Explain the difference between speed and velocity in simple terms.'; ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-cyan" style="width: 100%; justify-content: center; padding: 0.85rem;" <?php echo !$current_settings ? 'disabled' : ''; ?>>
                            <i class="fas fa-paper-plane" style="margin-right: 0.5rem;"></i> Send Test Request
                        </button>
                    </form>
                </div>
            </div>

            <!-- Test Result Display -->
            <?php if ($testResult): ?>
                <div class="card animate-slideUp" style="border-color: rgba(16,185,129,0.35);">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <h3 style="color: #6ee7b7;"><i class="fas fa-check-circle mr-2"></i> AI Response Generated</h3>
                        <span class="badge badge-green">Success</span>
                    </div>
                    <div class="card-body">
                        <!-- Explanation -->
                        <div class="resp-card">
                            <div class="resp-title" style="color: #fcd34d;">
                                <i class="fas fa-lightbulb"></i> Explanation
                            </div>
                            <div style="color: #f1f5f9; line-height: 1.7; white-space: pre-wrap; font-size: 0.95rem;">
                                <?php echo htmlspecialchars($testResult['explanation']); ?>
                            </div>
                        </div>

                        <!-- Steps -->
                        <?php if (!empty($testResult['steps']) && is_array($testResult['steps'])): ?>
                            <div class="resp-card">
                                <div class="resp-title" style="color: #38bdf8;">
                                    <i class="fas fa-list-ol"></i> Step-by-Step Breakdown
                                </div>
                                <ol style="padding-left: 1.5rem; color: #e2e8f0; display: flex; flex-direction: column; gap: 0.5rem;">
                                    <?php foreach ($testResult['steps'] as $step): ?>
                                        <li><?php echo htmlspecialchars($step); ?></li>
                                    <?php endforeach; ?>
                                </ol>
                            </div>
                        <?php endif; ?>

                        <!-- Examples -->
                        <?php if (!empty($testResult['examples'])): ?>
                            <div class="resp-card">
                                <div class="resp-title" style="color: #c4b5fd;">
                                    <i class="fas fa-flask"></i> Practical Examples
                                </div>
                                <div style="color: #f1f5f9; line-height: 1.7; white-space: pre-wrap;">
                                    <?php echo htmlspecialchars($testResult['examples']); ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Concepts -->
                        <?php if (!empty($testResult['concepts'])): ?>
                            <div class="resp-card">
                                <div class="resp-title" style="color: #f472b6;">
                                    <i class="fas fa-project-diagram"></i> Key Concepts
                                </div>
                                <div style="color: #f1f5f9; line-height: 1.7; white-space: pre-wrap;">
                                    <?php echo htmlspecialchars($testResult['concepts']); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>