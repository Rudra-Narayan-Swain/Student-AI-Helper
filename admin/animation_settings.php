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
    $animation_type = sanitizeInput($_POST['animation_type']);
    $api_key = sanitizeInput($_POST['api_key']);
    $template_settings = sanitizeInput($_POST['template_settings']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if (empty($animation_type)) {
        $errors[] = "Animation type is required";
    }
    
    if (empty($errors)) {
        // Check if there's already an active setting
        if ($is_active) {
            $stmt = $conn->prepare("UPDATE animation_settings SET is_active = 0");
            $stmt->execute();
        }
        
        // Check if we're updating or inserting
        $stmt = $conn->prepare("SELECT id FROM animation_settings LIMIT 1");
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Update existing record
            $stmt = $conn->prepare("UPDATE animation_settings SET animation_type = ?, api_key = ?, template_settings = ?, is_active = ? WHERE id = 1");
            $stmt->bind_param("sssi", $animation_type, $api_key, $template_settings, $is_active);
        } else {
            // Insert new record
            $stmt = $conn->prepare("INSERT INTO animation_settings (animation_type, api_key, template_settings, is_active) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $animation_type, $api_key, $template_settings, $is_active);
        }
        
        if ($stmt->execute()) {
            $success = "Animation settings updated successfully!";
        } else {
            $errors[] = "Failed to update animation settings. Please try again.";
        }
    }
}

// Get current animation settings
$stmt = $conn->prepare("SELECT * FROM animation_settings LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();
$current_settings = null;

if ($result->num_rows > 0) {
    $current_settings = $result->fetch_assoc();
}
?>

<?php $pageTitle = 'Animation Settings - Admin Panel'; ?>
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
                <h2 class="text-2xl font-bold text-gray-800">Animation Settings</h2>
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
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="animation_type">Animation Type</label>
                    <select id="animation_type" name="animation_type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        <option value="">Select Animation Type</option>
                        <option value="css" <?php echo ($current_settings && $current_settings['animation_type'] == 'css') ? 'selected' : ''; ?>>CSS Animations</option>
                        <option value="js" <?php echo ($current_settings && $current_settings['animation_type'] == 'js') ? 'selected' : ''; ?>>JavaScript Animations</option>
                        <option value="svg" <?php echo ($current_settings && $current_settings['animation_type'] == 'svg') ? 'selected' : ''; ?>>SVG Animations</option>
                        <option value="lottie" <?php echo ($current_settings && $current_settings['animation_type'] == 'lottie') ? 'selected' : ''; ?>>Lottie Animations</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="api_key">API Key (if applicable)</label>
                    <input type="password" id="api_key" name="api_key" value="<?php echo $current_settings ? htmlspecialchars($current_settings['api_key']) : ''; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="template_settings">Template Settings (JSON)</label>
                    <textarea id="template_settings" name="template_settings" rows="5" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder='{"duration": 5000, "easing": "ease-in-out"}'><?php echo $current_settings ? htmlspecialchars($current_settings['template_settings']) : ''; ?></textarea>
                </div>
                
                <div class="mb-6 flex items-center">
                    <input id="is_active" name="is_active" type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded" <?php echo ($current_settings && $current_settings['is_active']) ? 'checked' : ''; ?>>
                    <label for="is_active" class="ml-2 block text-sm text-gray-700">Set as active animation engine</label>
                </div>
                
                <button type="submit" class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    Save Settings
                </button>
            </form>
        </div>
    </div>
</body>
</html>