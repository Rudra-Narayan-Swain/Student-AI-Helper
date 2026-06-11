<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireLogin();

if (!isAdmin()) {
    header("Location: ../student/dashboard.php");
    exit();
}

$errors = [];
$success = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $api_provider = sanitizeInput($_POST['api_provider']);
    $api_key = sanitizeInput($_POST['api_key']);
    $model_name = sanitizeInput($_POST['model_name']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if (empty($api_provider)) {
        $errors[] = "API provider is required";
    }
    
    if (empty($api_key)) {
        $errors[] = "API key is required";
    }
    
    if (empty($model_name)) {
        $errors[] = "Model name is required";
    }
    
    if (empty($errors)) {
        // Check if there's already an active setting
        if ($is_active) {
            $stmt = $conn->prepare("UPDATE ai_settings SET is_active = 0");
            $stmt->execute();
        }
        
        // Check if we're updating or inserting
        $stmt = $conn->prepare("SELECT id FROM ai_settings LIMIT 1");
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Update existing record
            $stmt = $conn->prepare("UPDATE ai_settings SET api_provider = ?, api_key = ?, model_name = ?, is_active = ? WHERE id = 1");
            $stmt->bind_param("sssi", $api_provider, $api_key, $model_name, $is_active);
        } else {
            // Insert new record
            $stmt = $conn->prepare("INSERT INTO ai_settings (api_provider, api_key, model_name, is_active) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $api_provider, $api_key, $model_name, $is_active);
        }
        
        if ($stmt->execute()) {
            $success = "AI settings updated successfully!";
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

if ($result->num_rows > 0) {
    $current_settings = $result->fetch_assoc();
}
?>

<?php $pageTitle = 'AI Settings - Admin Panel'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/admin_nav.php'; ?>

    <!-- Main Content -->
    <div class="container mx-auto py-8">
        <div class="bg-white rounded-lg shadow-md p-6 max-w-3xl mx-auto">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800">AI Model Settings</h2>
            </div>
            
            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <ul class="list-disc pl-5">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="api_provider">API Provider</label>
                    <select id="api_provider" name="api_provider" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        <option value="">Select Provider</option>
                        <option value="openai" <?php echo ($current_settings && $current_settings['api_provider'] == 'openai') ? 'selected' : ''; ?>>OpenAI</option>
                        <option value="gemini" <?php echo ($current_settings && $current_settings['api_provider'] == 'gemini') ? 'selected' : ''; ?>>Gemini</option>
                        <option value="claude" <?php echo ($current_settings && $current_settings['api_provider'] == 'claude') ? 'selected' : ''; ?>>Claude</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="api_key">API Key</label>
                    <input type="password" id="api_key" name="api_key" value="<?php echo $current_settings ? htmlspecialchars($current_settings['api_key']) : ''; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="model_name">Model Name</label>
                    <input type="text" id="model_name" name="model_name" value="<?php echo $current_settings ? htmlspecialchars($current_settings['model_name']) : ''; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="e.g., gpt-3.5-turbo, gemini-pro" required>
                    <p class="mt-1 text-sm text-gray-600">
                        <strong>Examples:</strong><br>
                        <strong>OpenAI:</strong> gpt-4o-mini (recommended), gpt-4o, gpt-4-turbo<br>
                        <strong>Gemini:</strong> gemini-2.0-flash (recommended), gemini-2.5-flash, gemini-2.5-pro<br>
                        <strong>Claude:</strong> claude-3-haiku-20240307, claude-3-5-sonnet-20241022
                    </p>
                </div>
                
                <div class="mb-6 flex items-center">
                    <input id="is_active" name="is_active" type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded" <?php echo ($current_settings && $current_settings['is_active']) ? 'checked' : ''; ?>>
                    <label for="is_active" class="ml-2 block text-sm text-gray-700">Set as active AI model</label>
                </div>
                
                <button type="submit" class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    Save Settings
                </button>
            </form>
        </div>
    </div>
</body>
</html>