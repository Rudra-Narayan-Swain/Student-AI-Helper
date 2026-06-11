<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

if (isAdmin()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$question_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$question = null;
$error_message = '';
$retry_message = '';

if ($question_id > 0) {
    // Handle retry request
    if (isset($_GET['retry']) && $_GET['retry'] == '1') {
        $stmt = $conn->prepare("SELECT q.*, u.id as owner_id FROM questions q JOIN users u ON q.user_id = u.id WHERE q.id = ?");
        $stmt->bind_param("i", $question_id);
        $stmt->execute();
        $retryQ = $stmt->get_result()->fetch_assoc();

        if ($retryQ && $retryQ['owner_id'] == $_SESSION['user_id']) {
            $aiSettings = getAISettings();
            if ($aiSettings) {
                try {
                    $aiResponse = callAI($retryQ['question_text'], $aiSettings);
                    $animationData = generateAnimationData($aiResponse);

                    $aiResponseJson = json_encode($aiResponse);
                    $animationDataJson = json_encode($animationData);

                    $upd = $conn->prepare("UPDATE questions SET ai_response = ?, animation_data = ? WHERE id = ?");
                    $upd->bind_param("ssi", $aiResponseJson, $animationDataJson, $question_id);
                    $upd->execute();
                    $retry_message = 'success';
                } catch (Exception $e) {
                    $retry_message = 'AI processing failed: ' . $e->getMessage();
                }
            } else {
                $retry_message = 'AI settings not configured. Please contact administrator.';
            }
        }
        // Redirect to remove retry param from URL
        header("Location: view_answer.php?id=" . $question_id);
        exit();
    }

    $stmt = $conn->prepare("SELECT q.*, c.name as category_name, s.name as subject_name, u.name as user_name
                           FROM questions q
                           JOIN categories c ON q.category_id = c.id
                           JOIN subjects s ON q.subject_id = s.id
                           JOIN users u ON q.user_id = u.id
                           WHERE q.id = ?");
    if ($stmt === false) {
        $error_message = "Database error: " . $conn->error;
    } else {
        $stmt->bind_param("i", $question_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $question = $result->fetch_assoc();
        } else {
            $error_message = "Question not found.";
        }
    }
}

if (!$question && empty($error_message)) {
    $error_message = "Question not found.";
}

// Auto-process AI if question exists but has no AI response
if ($question && empty($question['ai_response'])) {
    $aiSettings = getAISettings();
    if ($aiSettings) {
        try {
            $aiResponse = callAI($question['question_text'], $aiSettings);
            $animationData = generateAnimationData($aiResponse);
            
            $aiResponseJson = json_encode($aiResponse);
            $animationDataJson = json_encode($animationData);
            
            $upd = $conn->prepare("UPDATE questions SET ai_response = ?, animation_data = ? WHERE id = ?");
            $upd->bind_param("ssi", $aiResponseJson, $animationDataJson, $question_id);
            $upd->execute();
            
            // Refresh the question data
            $stmt = $conn->prepare("SELECT q.*, c.name as category_name, s.name as subject_name, u.name as user_name
                           FROM questions q
                           JOIN categories c ON q.category_id = c.id
                           JOIN subjects s ON q.subject_id = s.id
                           JOIN users u ON q.user_id = u.id
                           WHERE q.id = ?");
            $stmt->bind_param("i", $question_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows == 1) {
                $question = $result->fetch_assoc();
            }
        } catch (Exception $e) {
            // Silently fail - show the question without AI response
            error_log("Auto AI processing failed: " . $e->getMessage());
        }
    }
}

// Check if user owns this question for bookmarking
$canBookmark = ($question && $question['user_id'] == $_SESSION['user_id']);
?>

<?php $pageTitle = 'Answer - AI Learning Platform'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <style>
        .student-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .answer-card {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }
        .animation-container {
            width: 100%;
            height: 400px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }
        .animated-element {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            animation: bounce 2s infinite;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-30px) scale(1.1); }
        }
        .pulse-ring {
            position: absolute;
            width: 100px;
            height: 100px;
            border: 2px solid rgba(102, 126, 234, 0.5);
            border-radius: 50%;
            animation: pulse-ring 2s infinite;
        }
        @keyframes pulse-ring {
            0% { transform: scale(0.5); opacity: 0; }
            50% { opacity: 1; }
            100% { transform: scale(1.5); opacity: 0; }
        }
        .section-card {
            transition: all 0.3s ease;
            border-radius: 15px;
            overflow: hidden;
        }
        .section-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .floating-shape {
            position: absolute;
            border-radius: 50%;
            opacity: 0.1;
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }
        .progress-bar {
            height: 6px;
            border-radius: 3px;
            overflow: hidden;
            background-color: #e2e8f0;
        }
        .progress-fill {
            height: 100%;
            border-radius: 3px;
            transition: width 0.5s ease;
        }
        
        /* Dynamic Animation Styles */
        .animation-scene {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
            width: 100%;
            height: 100%;
            position: relative;
        }
        
        /* Circle Animation */
        .anim-circle {
            border-radius: 50%;
            animation: bounce 2s infinite ease-in-out;
        }
        
        /* Rectangle Animation */
        .anim-rectangle {
            border-radius: 8px;
            animation: slide 3s infinite ease-in-out;
        }
        
        /* Triangle Animation */
        .anim-triangle {
            width: 0;
            height: 0;
            animation: float 3s infinite ease-in-out;
        }
        
        /* Math Element */
        .math-element {
            font-size: 24px;
            font-weight: bold;
            padding: 10px 20px;
            background: rgba(255,255,255,0.9);
            border-radius: 8px;
            animation: fadeInOut 3s infinite;
        }
        
        /* Vector Animation */
        .anim-vector {
            width: 100px;
            height: 4px;
            position: relative;
            animation: moveRight 2s infinite ease-in-out;
        }
        .vector-arrow {
            position: absolute;
            right: -10px;
            top: -6px;
            width: 0;
            height: 0;
            border-left: 15px solid currentColor;
            border-top: 8px solid transparent;
            border-bottom: 8px solid transparent;
        }
        
        /* Particle Animation */
        .particle {
            width: 15px;
            height: 15px;
            border-radius: 50%;
            position: absolute;
            animation: scatter 2s infinite ease-out;
        }
        
        /* Wave Animation */
        .wave-container {
            position: relative;
            width: 200px;
            height: 60px;
            overflow: hidden;
        }
        .wave {
            position: absolute;
            width: 200%;
            height: 100%;
            animation: wave 2s linear infinite;
            opacity: 0.7;
            border-radius: 40%;
        }
        
        /* Molecule Animation */
        .molecule {
            position: relative;
            width: 120px;
            height: 120px;
        }
        .atom {
            position: absolute;
            border-radius: 50%;
        }
        .nucleus {
            width: 30px;
            height: 30px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            animation: pulse 1.5s infinite;
        }
        .electron {
            width: 20px;
            height: 20px;
            animation: orbit 2s linear infinite;
        }
        
        /* Cell Animation */
        .cell {
            width: 100px;
            height: 100px;
            border: 4px solid;
            border-radius: 20px;
            position: relative;
            background: rgba(255,255,255,0.3);
            animation: cellPulse 3s infinite;
        }
        .cell-nucleus {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            animation: pulse 2s infinite;
        }
        
        /* DNA Helix Animation */
        .dna-helix {
            position: relative;
            width: 60px;
            height: 150px;
        }
        .dna-strand {
            position: absolute;
            width: 10px;
            height: 100%;
            background: var(--strand-color);
            animation: helix 2s infinite ease-in-out;
        }
        .strand-1 {
            left: 10px;
            animation-delay: 0s;
        }
        .strand-2 {
            right: 10px;
            animation-delay: 1s;
        }
        
        /* Keyframe Animations */
        @keyframes bounce {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-30px) scale(1.1); }
        }
        @keyframes slide {
            0%, 100% { transform: translateX(-20px); }
            50% { transform: translateX(20px); }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(10deg); }
        }
        @keyframes fadeInOut {
            0%, 100% { opacity: 0.7; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.05); }
        }
        @keyframes moveRight {
            0%, 100% { transform: translateX(-30px); }
            50% { transform: translateX(30px); }
        }
        @keyframes scatter {
            0% { transform: translate(0, 0); opacity: 1; }
            100% { transform: translate(var(--tx, 50px), var(--ty, -50px)); opacity: 0; }
        }
        @keyframes wave {
            0% { transform: translateX(-50%); }
            100% { transform: translateX(0%); }
        }
        @keyframes pulse {
            0%, 100% { transform: translate(-50%, -50%) scale(1); }
            50% { transform: translate(-50%, -50%) scale(1.2); }
        }
        @keyframes orbit {
            0% { transform: rotate(0deg) translateX(40px) rotate(0deg); }
            100% { transform: rotate(360deg) translateX(40px) rotate(-360deg); }
        }
        @keyframes cellPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        @keyframes helix {
            0%, 100% { height: 100%; }
            50% { height: 60%; }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Floating shapes -->
    <div class="floating-shape w-64 h-64 bg-blue-300 top-20 left-10"></div>
    <div class="floating-shape w-48 h-48 bg-purple-300 bottom-20 right-10"></div>
    <div class="floating-shape w-32 h-32 bg-pink-300 top-1/3 right-1/4"></div>
    
    <?php include '../includes/student_nav.php'; ?>

    <!-- Breadcrumb -->
    <div class="container mx-auto px-4 py-4">
        <nav class="text-sm text-gray-600">
            <ol class="list-none p-0 inline-flex">
                <li class="flex items-center">
                    <a href="dashboard.php" class="text-blue-600 hover:text-blue-800">
                        <i class="fas fa-home mr-1"></i>Dashboard
                    </a>
                    <span class="mx-2">/</span>
                </li>
                <li class="flex items-center">
                    <a href="#" class="text-blue-600 hover:text-blue-800">Questions</a>
                    <span class="mx-2">/</span>
                </li>
                <li class="flex items-center">
                    <span class="text-gray-500">Answer</span>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-6xl mx-auto">
            <?php if (!empty($error_message)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 p-6 rounded-lg mb-8">
                <div class="flex">
                    <i class="fas fa-exclamation-triangle text-red-500 text-xl mr-3 mt-1"></i>
                    <div>
                        <h3 class="font-bold text-red-800">Error</h3>
                        <p class="text-red-700 mt-1"><?php echo htmlspecialchars($error_message); ?></p>
                        <div class="mt-4">
                            <a href="dashboard.php" class="inline-flex items-center px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">
                                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="text-center mb-8 animate__animated animate__fadeInDown">
                <h2 class="text-3xl font-bold text-gray-800 mb-2">AI-Powered Answer</h2>
                <p class="text-gray-600">Your question has been processed with animated explanation</p>
                
                <!-- Progress Indicator -->
                <div class="mt-4 max-w-md mx-auto">
                    <div class="flex justify-between text-sm text-gray-600 mb-2">
                        <span>Understanding</span>
                        <span>Processing</span>
                        <span>Explaining</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill bg-green-500" style="width: 100%"></div>
                    </div>
                </div>
            </div>
            
            <div class="answer-card animate__animated animate__fadeInUp">
                <div class="p-8">
                    <!-- Question Details -->
                    <div class="mb-8 p-6 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-2xl border border-blue-100">
                        <div class="flex flex-wrap justify-between items-center mb-4">
                            <div class="flex items-center">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                    <i class="fas fa-tags mr-1"></i>
                                    <?php echo htmlspecialchars($question['category_name']); ?>
                                </span>
                                <span class="mx-2 text-gray-400">/</span>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-purple-100 text-purple-800">
                                    <i class="fas fa-book mr-1"></i>
                                    <?php echo htmlspecialchars($question['subject_name']); ?>
                                </span>
                            </div>
                            <div class="flex items-center text-sm text-gray-500">
                                <span class="mr-4">
                                    <i class="fas fa-user mr-1"></i>
                                    Asked by: <?php echo htmlspecialchars($question['user_name']); ?>
                                </span>
                                <span>
                                    <i class="fas fa-clock mr-1"></i>
                                    <?php echo date('M j, Y g:i A', strtotime($question['created_at'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="mt-4">
                            <h3 class="text-lg font-bold text-gray-800 mb-2 flex items-center">
                                <i class="fas fa-question-circle text-blue-500 mr-2"></i>Question
                            </h3>
                            <p class="text-gray-800 bg-white p-4 rounded-lg border border-gray-200">
                                <?php echo nl2br(htmlspecialchars($question['question_text'])); ?>
                            </p>
                        </div>
                    </div>
                    
                    <!-- AI Answer Sections -->
                    <?php if (!empty($question['ai_response'])): 
                        $aiResponse = json_decode($question['ai_response'], true);
                        
                        // Check if this is an error response
                        $isError = isset($aiResponse['explanation']) && (
                            strpos($aiResponse['explanation'], 'Error calling AI API') !== false ||
                            strpos($aiResponse['explanation'], 'AI settings not configured') !== false
                        );
                    ?>
                        <?php if ($isError): ?>
                            <div class="bg-red-50 border-l-4 border-red-500 p-6 rounded-lg mb-8">
                                <div class="flex">
                                    <i class="fas fa-exclamation-triangle text-red-500 text-xl mr-3 mt-1"></i>
                                    <div>
                                        <h3 class="font-bold text-red-800">AI Processing Error</h3>
                                        <p class="text-red-700 mt-1"><?php echo nl2br(htmlspecialchars($aiResponse['explanation'])); ?></p>
                                        
                                        <?php if (strpos($aiResponse['explanation'], 'HTTP error 429') !== false): ?>
                                            <div class="mt-4 p-4 bg-red-100 rounded-lg">
                                                <h4 class="font-bold text-red-800 mb-2">Quota Exceeded - Possible Solutions:</h4>
                                                <ul class="list-disc list-inside text-red-700 space-y-1">
                                                    <li>Check your billing details and upgrade your plan if needed</li>
                                                    <li>Wait for your quota to reset (usually at the start of the next billing cycle)</li>
                                                    <li>Try using a different model which has lower costs</li>
                                                    <li>Contact your AI provider support for assistance</li>
                                                    <li>Contact your system administrator to update AI settings</li>
                                                </ul>
                                            </div>
                                        <?php elseif (strpos($aiResponse['explanation'], 'credit balance') !== false): ?>
                                            <div class="mt-4 p-4 bg-red-100 rounded-lg">
                                                <h4 class="font-bold text-red-800 mb-2">Insufficient Credits - Possible Solutions:</h4>
                                                <ul class="list-disc list-inside text-red-700 space-y-1">
                                                    <li>Go to Plans & Billing to upgrade or purchase credits</li>
                                                    <li>Try using a different AI provider with available credits</li>
                                                    <li>Contact your system administrator to update billing information</li>
                                                </ul>
                                            </div>
                                        <?php elseif (strpos($aiResponse['explanation'], 'AI settings not configured') !== false): ?>
                                            <div class="mt-4 p-4 bg-yellow-100 rounded-lg">
                                                <h4 class="font-bold text-yellow-800 mb-2">AI Not Configured</h4>
                                                <p class="text-yellow-700">Please contact your system administrator to configure AI settings.</p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="mt-4">
                                            <a href="ask_question.php" class="inline-flex items-center px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">
                                                <i class="fas fa-redo mr-2"></i>Try Again
                                            </a>
                                            <a href="dashboard.php" class="inline-flex items-center px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600 ml-2">
                                                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                                <!-- Explanation Section -->
                                <div class="section-card bg-gradient-to-br from-green-50 to-emerald-50 p-6 rounded-2xl border border-green-100">
                                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                                        <i class="fas fa-lightbulb text-green-500 mr-2"></i>AI Explanation
                                    </h3>
                                    <div class="bg-white p-4 rounded-lg border border-green-200">
                                        <p class="text-gray-700"><?php echo htmlspecialchars($aiResponse['explanation']); ?></p>
                                    </div>
                                </div>
                                
                                <!-- Steps Section -->
                                <?php if (!empty($aiResponse['steps'])): ?>
                                <div class="section-card bg-gradient-to-br from-yellow-50 to-amber-50 p-6 rounded-2xl border border-yellow-100">
                                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                                        <i class="fas fa-list-ol text-yellow-500 mr-2"></i>Step-by-Step Solution
                                    </h3>
                                    <div class="bg-white p-4 rounded-lg border border-yellow-200">
                                        <ol class="list-decimal list-inside space-y-3">
                                            <?php foreach ($aiResponse['steps'] as $step): ?>
                                                <li class="text-gray-700 pl-2"><?php echo htmlspecialchars($step); ?></li>
                                            <?php endforeach; ?>
                                        </ol>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Examples Section -->
                                <?php if (!empty($aiResponse['examples'])): ?>
                                <div class="section-card bg-gradient-to-br from-purple-50 to-fuchsia-50 p-6 rounded-2xl border border-purple-100">
                                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                                        <i class="fas fa-flask text-purple-500 mr-2"></i>Examples & Applications
                                    </h3>
                                    <div class="bg-white p-4 rounded-lg border border-purple-200">
                                        <p class="text-gray-700"><?php echo htmlspecialchars($aiResponse['examples']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Concepts Section -->
                                <?php if (!empty($aiResponse['concepts'])): ?>
                                <div class="section-card bg-gradient-to-br from-indigo-50 to-violet-50 p-6 rounded-2xl border border-indigo-100">
                                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                                        <i class="fas fa-project-diagram text-indigo-500 mr-2"></i>Related Concepts
                                    </h3>
                                    <div class="bg-white p-4 rounded-lg border border-indigo-200">
                                        <p class="text-gray-700"><?php echo htmlspecialchars($aiResponse['concepts']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="bg-yellow-50 border-l-4 border-yellow-500 p-6 rounded-lg mb-8">
                            <div class="flex">
                                <i class="fas fa-exclamation-circle text-yellow-500 text-xl mr-3 mt-1"></i>
                                <div>
                                    <h3 class="font-bold text-yellow-800">AI Response Not Available</h3>
                                    <p class="text-yellow-700 mt-1">The AI could not process this question previously. Click below to retry.</p>
                                    <div class="mt-4">
                                        <a href="view_answer.php?id=<?php echo $question['id']; ?>&retry=1" class="inline-flex items-center px-5 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
                                            <i class="fas fa-redo mr-2"></i>Retry AI Processing
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Animation Section -->
                    <div class="mb-8">
                        <h3 class="text-2xl font-bold text-gray-800 mb-6 text-center flex items-center justify-center">
                            <i class="fas fa-film text-purple-500 mr-2"></i>Animated Explanation
                        </h3>
                        <?php if (!empty($question['animation_data'])): 
                            $animationData = json_decode($question['animation_data'], true);
                        
                            // Check for errors
                            $isError = isset($animationData['type']) && $animationData['type'] === 'error';
                            $isInfo = isset($animationData['type']) && $animationData['type'] === 'info';
                            
                            // Get animation elements
                            $elements = isset($animationData['data']) ? json_decode($animationData['data'], true) : [];
                            $animationType = isset($animationData['type']) ? $animationData['type'] : 'css';
                            ?>
                            <div class="animation-container">
                                <div class="relative">
                                    <?php if ($isError): ?>
                                        <div class="text-center text-red-500">
                                            <i class="fas fa-exclamation-triangle text-4xl mb-2"></i>
                                            <p class="text-lg">Animation Error</p>
                                            <p class="text-sm mt-2">We couldn't generate an animation for this response.</p>
                                        </div>
                                    <?php elseif ($isInfo): ?>
                                        <div class="text-center text-blue-500">
                                            <i class="fas fa-info-circle text-4xl mb-2"></i>
                                            <p class="text-lg">Information</p>
                                            <p class="text-sm mt-2">Animation system ready</p>
                                        </div>
                                    <?php else: ?>
                                        <!-- Dynamic Animation Display -->
                                        <div id="dynamic-animation" class="animation-scene">
                                            <?php 
                                            // Render different animations based on animation type and elements
                                            if (!empty($elements) && isset($elements['elements'])): 
                                                foreach ($elements['elements'] as $element): 
                                                    $type = isset($element['type']) ? $element['type'] : 'circle';
                                                    $color = isset($element['color']) ? $element['color'] : '#3b82f6';
                                                    $size = isset($element['size']) ? $element['size'] : 50;
                                                    $content = isset($element['content']) ? $element['content'] : '';
                                                    
                                                    // Render different element types
                                                    if ($type === 'equation' || $type === 'formula'):
                                            ?>
                                                <div class="math-element" style="color: <?php echo $color; ?>;">
                                                    <?php echo htmlspecialchars($content); ?>
                                                </div>
                                            <?php elseif ($type === 'circle'): ?>
                                                <div class="anim-circle" style="width: <?php echo $size; ?>px; height: <?php echo $size; ?>px; background: <?php echo $color; ?>;"></div>
                                            <?php elseif ($type === 'rectangle'): ?>
                                                <div class="anim-rectangle" style="width: <?php echo isset($element['width']) ? $element['width'] : 100; ?>px; height: <?php echo isset($element['height']) ? $element['height'] : 50; ?>px; background: <?php echo $color; ?>;"></div>
                                            <?php elseif ($type === 'triangle'): ?>
                                                <div class="anim-triangle" style="border-left: <?php echo $size/2; ?>px solid transparent; border-right: <?php echo $size/2; ?>px solid transparent; border-bottom: <?php echo $size; ?>px solid <?php echo $color; ?>;"></div>
                                            <?php elseif ($type === 'vector'): ?>
                                                <div class="anim-vector" style="background: <?php echo $color; ?>;">
                                                    <div class="vector-arrow"></div>
                                                </div>
                                            <?php elseif ($type === 'particle'): 
                                                $count = isset($element['count']) ? $element['count'] : 5;
                                                for($i=0; $i<$count; $i++):
                                            ?>
                                                <div class="particle" style="background: <?php echo $color; ?>; animation-delay: <?php echo $i * 0.2; ?>s;"></div>
                                            <?php endfor; 
                                                    elseif ($type === 'wave'): 
                                            ?>
                                                <div class="wave-container">
                                                    <div class="wave" style="background: <?php echo $color; ?>;"></div>
                                                </div>
                                            <?php elseif ($type === 'molecule'): 
                                                $atoms = isset($element['atoms']) ? $element['atoms'] : 3;
                                            ?>
                                                <div class="molecule">
                                                    <div class="atom nucleus" style="background: <?php echo $color; ?>;"></div>
                                                    <?php for($i=0; $i<$atoms; $i++): ?>
                                                    <div class="atom electron" style="background: <?php echo $color ?>; animation-delay: <?php echo $i * 1.2; ?>s;"></div>
                                                    <?php endfor; ?>
                                                </div>
                                            <?php elseif ($type === 'cell'): ?>
                                                <div class="cell" style="border-color: <?php echo $color; ?>;">
                                                    <?php if (isset($element['nucleus']) && $element['nucleus']): ?>
                                                    <div class="cell-nucleus" style="background: <?php echo $color; ?>;"></div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php elseif ($type === 'dna'): 
                                                $strands = isset($element['strands']) ? $element['strands'] : 2;
                                            ?>
                                                <div class="dna-helix" style="--strand-color: <?php echo $color; ?>;">
                                                    <div class="dna-strand strand-1"></div>
                                                    <div class="dna-strand strand-2"></div>
                                                </div>
                                            <?php else: ?>
                                                <!-- Default generic circle -->
                                                <div class="animated-element" style="background: linear-gradient(135deg, <?php echo $color; ?> 0%, <?php echo $color; ?>aa 100%);"></div>
                                                <div class="pulse-ring"></div>
                                                <div class="pulse-ring" style="animation-delay: 0.5s;"></div>
                                                <div class="pulse-ring" style="animation-delay: 1s;"></div>
                                            <?php endif; 
                                                endforeach; 
                                            else: ?>
                                                <!-- Default animation when no elements -->
                                                <div class="animated-element"></div>
                                                <div class="pulse-ring"></div>
                                                <div class="pulse-ring" style="animation-delay: 0.5s;"></div>
                                                <div class="pulse-ring" style="animation-delay: 1s;"></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if (!$isError && !$isInfo): ?>
                            <div class="text-center bg-purple-50 p-4 rounded-lg border border-purple-200">
                                <p class="text-purple-800">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    This animation helps visualize the concept. The elements animate to show how the concepts work together.
                                </p>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="bg-yellow-50 border-l-4 border-yellow-500 p-6 rounded-lg">
                                <div class="flex">
                                    <i class="fas fa-cog fa-spin text-yellow-500 text-xl mr-3 mt-1"></i>
                                    <div>
                                        <h3 class="font-bold text-yellow-800">Generating Animation</h3>
                                        <p class="text-yellow-700 mt-1">Your animated explanation is being generated. Please check back later.</p>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Action Buttons -->
                    <?php $isBookmarked = isBookmarked($_SESSION['user_id'], $question['id']); ?>
                    <div class="flex flex-wrap justify-center gap-4 pt-6 border-t border-gray-200">
                        <?php if ($canBookmark): ?>
                        <button id="bookmark-btn" onclick="toggleBookmark(<?php echo $question['id']; ?>)" class="<?php echo $isBookmarked ? 'bg-yellow-500 hover:bg-yellow-600' : 'bg-blue-500 hover:bg-blue-600'; ?> text-white px-6 py-3 rounded-full flex items-center transition duration-300 transform hover:scale-105">
                            <i class="fas fa-bookmark mr-2"></i><span id="bookmark-text"><?php echo $isBookmarked ? 'Bookmarked' : 'Bookmark This'; ?></span>
                        </button>
                        <?php endif; ?>
                        <a href="export_pdf.php?id=<?php echo $question['id']; ?>" target="_blank" class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-full flex items-center transition duration-300 transform hover:scale-105">
                            <i class="fas fa-file-pdf mr-2"></i>Export PDF
                        </a>
                        <a href="ask_question.php" class="bg-purple-500 hover:bg-purple-600 text-white px-6 py-3 rounded-full flex items-center transition duration-300 transform hover:scale-105">
                            <i class="fas fa-plus-circle mr-2"></i>Ask Another Question
                        </a>
                    </div>
                    <script>
                    function toggleBookmark(qId) {
                        fetch('toggle_bookmark.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: 'question_id=' + qId
                        }).then(r => r.json()).then(data => {
                            var btn = document.getElementById('bookmark-btn');
                            var txt = document.getElementById('bookmark-text');
                            if (data.bookmarked) {
                                btn.className = btn.className.replace('bg-blue-500 hover:bg-blue-600', 'bg-yellow-500 hover:bg-yellow-600');
                                txt.textContent = 'Bookmarked';
                            } else {
                                btn.className = btn.className.replace('bg-yellow-500 hover:bg-yellow-600', 'bg-blue-500 hover:bg-blue-600');
                                txt.textContent = 'Bookmark This';
                            }
                        });
                    }
                    </script>
                </div>
            </div>
            
            <!-- Related Questions -->
            <div class="mt-12 bg-white rounded-2xl shadow-lg p-6 animate__animated animate__fadeInUp animate__delay-1s">
                <h3 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-question-circle text-blue-500 mr-2"></i>Related Questions
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200 hover:border-blue-300 transition duration-200 cursor-pointer">
                        <h4 class="font-medium text-gray-800">How does photosynthesis work?</h4>
                        <div class="mt-2 text-sm text-gray-600">
                            <span class="inline-block bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs mr-2">Biology</span>
                            <span class="text-xs text-gray-500">2 hours ago</span>
                        </div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200 hover:border-blue-300 transition duration-200 cursor-pointer">
                        <h4 class="font-medium text-gray-800">What is Newton's third law?</h4>
                        <div class="mt-2 text-sm text-gray-600">
                            <span class="inline-block bg-purple-100 text-purple-800 px-2 py-1 rounded text-xs mr-2">Physics</span>
                            <span class="text-xs text-gray-500">1 day ago</span>
                        </div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200 hover:border-blue-300 transition duration-200 cursor-pointer">
                        <h4 class="font-medium text-gray-800">Solve this quadratic equation</h4>
                        <div class="mt-2 text-sm text-gray-600">
                            <span class="inline-block bg-green-100 text-green-800 px-2 py-1 rounded text-xs mr-2">Mathematics</span>
                            <span class="text-xs text-gray-500">3 days ago</span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        // Add animation to cards on scroll
        document.addEventListener('DOMContentLoaded', function() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate__animated', 'animate__fadeInUp');
                    }
                });
            }, {
                threshold: 0.1
            });
            
            document.querySelectorAll('.section-card').forEach(card => {
                observer.observe(card);
            });
        });
    </script>
</body>
</html>