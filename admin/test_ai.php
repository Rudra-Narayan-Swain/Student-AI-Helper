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

if ($result->num_rows > 0) {
    $current_settings = $result->fetch_assoc();
}
?>

<?php $pageTitle = 'Test AI Connection - Admin Panel'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/admin_nav.php'; ?>

    <!-- Main Content -->
    <div class="container mx-auto py-8">
        <div class="bg-white rounded-lg shadow-md p-6 max-w-4xl mx-auto">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800">Test AI Connection</h2>
                <a href="ai_settings.php" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">
                    <i class="fas fa-cog mr-2"></i>AI Settings
                </a>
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
            
            <?php if ($current_settings): ?>
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                    <h3 class="font-bold text-blue-800 mb-2">Current AI Settings</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="bg-white p-3 rounded border">
                            <span class="text-sm text-gray-600">Provider</span>
                            <div class="font-medium"><?php echo htmlspecialchars($current_settings['api_provider']); ?></div>
                        </div>
                        <div class="bg-white p-3 rounded border">
                            <span class="text-sm text-gray-600">Model</span>
                            <div class="font-medium"><?php echo htmlspecialchars($current_settings['model_name']); ?></div>
                        </div>
                        <div class="bg-white p-3 rounded border">
                            <span class="text-sm text-gray-600">Status</span>
                            <div class="font-medium">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    Active
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 text-sm text-blue-700">
                        <strong>Model Name Guidance:</strong><br>
                        <strong>OpenAI:</strong> gpt-3.5-turbo, gpt-4, gpt-4-turbo<br>
                        <strong>Gemini:</strong> gemini-pro, gemini-1.5-pro<br>
                        <strong>Claude:</strong> claude-3-haiku-20240307, claude-3-sonnet-20240229
                    </div>
                </div>
            <?php else: ?>
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                    <div class="flex">
                        <i class="fas fa-exclamation-triangle text-yellow-500 text-xl mr-3 mt-1"></i>
                        <div>
                            <h3 class="font-bold text-yellow-800">AI Not Configured</h3>
                            <p class="text-yellow-700 mt-1">Please configure AI settings before testing the connection.</p>
                            <a href="ai_settings.php" class="mt-2 inline-block bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded text-sm">
                                Configure AI Settings
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="mb-8">
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="test_prompt">
                        <i class="fas fa-comment-alt text-blue-500 mr-2"></i>Test Prompt
                    </label>
                    <textarea 
                        id="test_prompt" 
                        name="test_prompt" 
                        rows="4" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Enter a test question to send to the AI..."><?php echo isset($_POST['test_prompt']) ? htmlspecialchars($_POST['test_prompt']) : 'Explain the process of photosynthesis in simple terms.'; ?></textarea>
                    <p class="mt-2 text-sm text-gray-600">
                        <i class="fas fa-lightbulb text-yellow-500 mr-1"></i>
                        This will send a request to your configured AI provider to test the connection. Make sure you have entered a valid model name in AI Settings.
                    </p>
                </div>
                
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 px-4 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 flex items-center justify-center" <?php echo !$current_settings ? 'disabled' : ''; ?>>
                    <i class="fas fa-paper-plane mr-2"></i>
                    Test AI Connection
                </button>
            </form>
            
            <?php if ($testResult): ?>
                <div class="border-t border-gray-200 pt-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-robot text-green-500 mr-2"></i>AI Response
                    </h3>
                    
                    <div class="bg-gray-50 rounded-lg p-6 mb-6">
                        <h4 class="font-bold text-gray-800 mb-3 flex items-center">
                            <i class="fas fa-lightbulb text-yellow-500 mr-2"></i>Explanation
                        </h4>
                        <div class="bg-white p-4 rounded border">
                            <p class="text-gray-700 whitespace-pre-wrap"><?php echo htmlspecialchars($testResult['explanation']); ?></p>
                        </div>
                    </div>
                    
                    <?php if (!empty($testResult['steps'])): ?>
                    <div class="bg-gray-50 rounded-lg p-6 mb-6">
                        <h4 class="font-bold text-gray-800 mb-3 flex items-center">
                            <i class="fas fa-list-ol text-blue-500 mr-2"></i>Steps
                        </h4>
                        <div class="bg-white p-4 rounded border">
                            <ol class="list-decimal list-inside space-y-2">
                                <?php foreach ($testResult['steps'] as $step): ?>
                                    <li class="text-gray-700"><?php echo htmlspecialchars($step); ?></li>
                                <?php endforeach; ?>
                            </ol>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($testResult['examples'])): ?>
                    <div class="bg-gray-50 rounded-lg p-6 mb-6">
                        <h4 class="font-bold text-gray-800 mb-3 flex items-center">
                            <i class="fas fa-flask text-purple-500 mr-2"></i>Examples
                        </h4>
                        <div class="bg-white p-4 rounded border">
                            <p class="text-gray-700 whitespace-pre-wrap"><?php echo htmlspecialchars($testResult['examples']); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($testResult['concepts'])): ?>
                    <div class="bg-gray-50 rounded-lg p-6">
                        <h4 class="font-bold text-gray-800 mb-3 flex items-center">
                            <i class="fas fa-project-diagram text-indigo-500 mr-2"></i>Related Concepts
                        </h4>
                        <div class="bg-white p-4 rounded border">
                            <p class="text-gray-700 whitespace-pre-wrap"><?php echo htmlspecialchars($testResult['concepts']); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>