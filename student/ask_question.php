<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

if (isAdmin()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$errors = [];
$success = "";
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Get categories and subjects
$categories = getCategories();
$subjects = [];
if ($category_id > 0) {
    $subjects = getSubjectsByCategory($category_id);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_id = (int)$_POST['category'];
    $subject_id = (int)$_POST['subject'];
    $question_text = sanitizeInput($_POST['question']);
    
    // Validation
    if (empty($category_id)) {
        $errors[] = "Please select a category";
    }
    
    if (empty($subject_id)) {
        $errors[] = "Please select a subject";
    }
    
    if (empty($question_text)) {
        $errors[] = "Question text is required";
    }
    
    // Save question if no errors
    $user_id = $_SESSION['user_id'];
    if (empty($errors)) {
        if (saveQuestion($user_id, $category_id, $subject_id, $question_text)) {
            // Get the last inserted question ID
            $question_id = $conn->insert_id;
            
            // Process with AI and generate animation
            $aiSettings = getAISettings();
            if ($aiSettings) {
                try {
                    $aiResponse = callAI($question_text, $aiSettings);
                    $animationData = generateAnimationData($aiResponse);
                    
                    // Update question with AI response and animation data
                    $aiResponseJson = json_encode($aiResponse);
                    $animationDataJson = json_encode($animationData);
                    
                    $stmt = $conn->prepare("UPDATE questions SET ai_response = ?, animation_data = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $aiResponseJson, $animationDataJson, $question_id);
                    $stmt->execute();
                } catch (Exception $e) {
                    // Log error but don't stop the process
                    error_log("AI Processing Error: " . $e->getMessage());
                    
                    // Save error information in the database
                    $errorResponse = [
                        'explanation' => 'Sorry, we encountered an error while processing your question with AI. Our team has been notified. Please try again later.',
                        'steps' => [],
                        'examples' => '',
                        'concepts' => ''
                    ];
                    
                    $errorAnimation = [
                        'type' => 'error',
                        'data' => json_encode([
                            'message' => 'Error occurred during AI processing'
                        ])
                    ];
                    
                    $errorResponseJson = json_encode($errorResponse);
                    $errorAnimationJson = json_encode($errorAnimation);
                    
                    $stmt = $conn->prepare("UPDATE questions SET ai_response = ?, animation_data = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $errorResponseJson, $errorAnimationJson, $question_id);
                    $stmt->execute();
                }
            } else {
                // No AI settings configured
                $noConfigResponse = [
                    'explanation' => 'AI system is not yet configured. Please contact the administrator to set up AI settings.',
                    'steps' => [],
                    'examples' => '',
                    'concepts' => ''
                ];
                
                $noConfigAnimation = [
                    'type' => 'info',
                    'data' => json_encode([
                        'message' => 'AI not configured'
                    ])
                ];
                
                $noConfigResponseJson = json_encode($noConfigResponse);
                $noConfigAnimationJson = json_encode($noConfigAnimation);
                
                $stmt = $conn->prepare("UPDATE questions SET ai_response = ?, animation_data = ? WHERE id = ?");
                $stmt->bind_param("ssi", $noConfigResponseJson, $noConfigAnimationJson, $question_id);
                $stmt->execute();
            }
            
            // Award gamification points for asking a question
            initUserPoints($user_id);
            awardPoints($user_id, POINTS_ASK_QUESTION);
            updateStreak($user_id);
            checkAndAwardBadge($user_id, 'first_question');

            header("Location: view_answer.php?id=" . $question_id);
            exit();
        } else {
            $errors[] = "Failed to save question. Please try again.";
        }
    }
}
?>

<?php $pageTitle = 'Ask Question - AI Learning Platform'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <style>
        .student-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .form-card {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            transform-style: preserve-3d;
            perspective: 1000px;
        }
        .input-field:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.3);
        }
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        .category-option {
            transition: all 0.3s ease;
        }
        .category-option:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .error-container {
            animation: shake 0.5s ease-in-out;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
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
                    <span class="text-gray-500">Ask Question</span>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <div class="text-center mb-8 animate__animated animate__fadeInDown">
                <h2 class="text-3xl font-bold text-gray-800 mb-2">Ask Your Question</h2>
                <p class="text-gray-600">Get AI-powered animated explanations for your learning doubts</p>
            </div>
            
            <div class="form-card animate__animated animate__fadeInUp">
                <div class="p-8">
                    <?php if (!empty($errors)): ?>
                        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded error-container">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i>
                                <h3 class="font-bold text-red-800">Please correct the following errors:</h3>
                            </div>
                            <ul class="mt-2 text-red-700 text-sm space-y-1">
                                <?php foreach ($errors as $error): ?>
                                    <li class="flex items-start">
                                        <i class="fas fa-dot-circle text-red-400 mt-1 mr-2 text-xs"></i>
                                        <?php echo $error; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
                        <!-- Category Selection -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-3" for="category">
                                <i class="fas fa-tags text-blue-500 mr-2"></i>Select Category
                            </label>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                                <?php foreach ($categories as $category): ?>
                                    <div class="category-option bg-white border-2 border-gray-200 rounded-xl p-4 text-center cursor-pointer hover:border-blue-400 transition duration-300 <?php echo ($category_id == $category['id']) ? 'border-blue-500 bg-blue-50' : ''; ?>" 
                                         onclick="selectCategory(<?php echo $category['id']; ?>)">
                                        <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-2">
                                            <i class="fas fa-book text-blue-500"></i>
                                        </div>
                                        <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($category['name']); ?></h4>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <input type="hidden" id="category" name="category" value="<?php echo $category_id; ?>" required>
                        </div>
                        
                        <!-- Subject Selection -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-3" for="subject">
                                <i class="fas fa-book text-purple-500 mr-2"></i>Select Subject
                            </label>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3" id="subjects-container">
                                <?php if ($category_id > 0 && !empty($subjects)): ?>
                                    <?php foreach ($subjects as $subject): ?>
                                        <div class="subject-option bg-white border-2 border-gray-200 rounded-lg p-3 text-center cursor-pointer hover:border-purple-400 transition duration-300" 
                                             onclick="selectSubject(<?php echo $subject['id']; ?>)">
                                            <h5 class="font-medium text-gray-800"><?php echo htmlspecialchars($subject['name']); ?></h5>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="col-span-3 text-center py-8 text-gray-500">
                                        <i class="fas fa-info-circle text-2xl mb-2"></i>
                                        <p>Please select a category first to see available subjects</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" id="subject" name="subject" required>
                        </div>
                        
                        <!-- Question Text -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-3" for="question">
                                <i class="fas fa-question-circle text-green-500 mr-2"></i>Your Question
                            </label>
                            <div class="relative">
                                <textarea 
                                    id="question" 
                                    name="question" 
                                    rows="6" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 input-field transition duration-300"
                                    placeholder="Type your question here... Be as specific as possible for better AI explanation."
                                    required
                                ><?php echo isset($_POST['question']) ? htmlspecialchars($_POST['question']) : ''; ?></textarea>
                                <div class="absolute bottom-3 right-3 text-gray-400 text-sm">
                                    <span id="char-count">0</span>/500
                                </div>
                            </div>
                            <div class="mt-2 text-sm text-gray-500">
                                <i class="fas fa-lightbulb text-yellow-500 mr-1"></i>
                                Tip: Include specific details and context for more accurate AI responses
                            </div>
                        </div>
                        
                        <!-- Image Upload -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-3" for="image">
                                <i class="fas fa-image text-pink-500 mr-2"></i>Upload Image (Optional)
                            </label>
                            <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center transition duration-300 hover:border-blue-400">
                                <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-3"></i>
                                <p class="text-gray-600 mb-2">Drag & drop your image here or click to browse</p>
                                <p class="text-sm text-gray-500 mb-4">Supports JPG, PNG, GIF up to 5MB</p>
                                <input 
                                    type="file" 
                                    id="image" 
                                    name="image" 
                                    accept="image/*" 
                                    class="hidden"
                                >
                                <button 
                                    type="button" 
                                    class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg transition duration-300"
                                    onclick="document.getElementById('image').click()"
                                >
                                    <i class="fas fa-folder-open mr-2"></i>Choose File
                                </button>
                                <div id="file-name" class="mt-2 text-sm text-gray-600"></div>
                            </div>
                        </div>
                        
                        <!-- Submit Button -->
                        <div class="pt-4">
                            <button 
                                type="submit" 
                                class="w-full btn-submit text-white py-4 px-6 rounded-xl font-bold hover:shadow-lg transform transition duration-300 flex items-center justify-center"
                            >
                                <i class="fas fa-paper-plane mr-3"></i>
                                Submit Question & Get AI Explanation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Tips Section -->
            <div class="mt-8 bg-white rounded-2xl shadow-lg p-6 animate__animated animate__fadeInUp animate__delay-1s">
                <h3 class="text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-lightbulb text-yellow-500 mr-2"></i>How to Ask Effective Questions
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="flex items-start">
                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                            <span class="text-blue-600 font-bold">1</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-800">Be Specific</h4>
                            <p class="text-sm text-gray-600 mt-1">Include specific details about what you don't understand</p>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                            <span class="text-purple-600 font-bold">2</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-800">Provide Context</h4>
                            <p class="text-sm text-gray-600 mt-1">Mention what you've already tried or understood</p>
                        </div>
                    </div>
                    <div class="flex items-start">
                        <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                            <span class="text-green-600 font-bold">3</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-800">Use Examples</h4>
                            <p class="text-sm text-gray-600 mt-1">Include examples or scenarios to clarify your question</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        // Character counter for question textarea
        document.getElementById('question').addEventListener('input', function() {
            const charCount = this.value.length;
            document.getElementById('char-count').textContent = charCount;
            
            // Change color when approaching limit
            if (charCount > 450) {
                document.getElementById('char-count').className = 'text-red-500';
            } else if (charCount > 400) {
                document.getElementById('char-count').className = 'text-yellow-500';
            } else {
                document.getElementById('char-count').className = 'text-gray-400';
            }
        });
        
        // File input handler
        document.getElementById('image').addEventListener('change', function() {
            const fileName = this.files[0] ? this.files[0].name : '';
            document.getElementById('file-name').textContent = fileName;
        });
        
        // Category selection
        function selectCategory(categoryId) {
            // Remove selection from all categories
            document.querySelectorAll('.category-option').forEach(option => {
                option.classList.remove('border-blue-500', 'bg-blue-50');
                option.classList.add('border-gray-200');
            });
            
            // Add selection to clicked category
            event.currentTarget.classList.remove('border-gray-200');
            event.currentTarget.classList.add('border-blue-500', 'bg-blue-50');
            
            // Set hidden input value
            document.getElementById('category').value = categoryId;
            
            // Clear subject selection
            document.getElementById('subject').value = '';
            
            // Show loading for subjects
            const subjectsContainer = document.getElementById('subjects-container');
            subjectsContainer.innerHTML = '<div class="col-span-3 text-center py-8"><i class="fas fa-spinner fa-spin text-2xl text-blue-500"></i><p class="mt-2 text-gray-600">Loading subjects...</p></div>';
            
            // Make AJAX call to get subjects
            fetch('get_subjects.php?category_id=' + categoryId)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        subjectsContainer.innerHTML = '<div class="col-span-3 text-center py-8 text-red-500"><i class="fas fa-exclamation-circle text-2xl mb-2"></i><p>Error loading subjects: ' + data.error + '</p></div>';
                        return;
                    }
                    
                    if (data.length > 0) {
                        let subjectsHTML = '';
                        data.forEach(subject => {
                            subjectsHTML += `
                                <div class="subject-option bg-white border-2 border-gray-200 rounded-lg p-3 text-center cursor-pointer hover:border-purple-400 transition duration-300" 
                                     onclick="selectSubject(${subject.id})">
                                    <h5 class="font-medium text-gray-800">${subject.name}</h5>
                                </div>
                            `;
                        });
                        subjectsContainer.innerHTML = subjectsHTML;
                    } else {
                        subjectsContainer.innerHTML = '<div class="col-span-3 text-center py-8 text-gray-500"><i class="fas fa-info-circle text-2xl mb-2"></i><p>No subjects available for this category</p></div>';
                    }
                })
                .catch(error => {
                    subjectsContainer.innerHTML = '<div class="col-span-3 text-center py-8 text-red-500"><i class="fas fa-exclamation-circle text-2xl mb-2"></i><p>Error loading subjects. Please try again.</p></div>';
                    console.error('Error:', error);
                });
        }
        
        // Subject selection
        function selectSubject(subjectId) {
            // Remove selection from all subjects
            document.querySelectorAll('.subject-option').forEach(option => {
                option.classList.remove('border-purple-500', 'bg-purple-50');
                option.classList.add('border-gray-200');
            });
            
            // Add selection to clicked subject
            event.currentTarget.classList.remove('border-gray-200');
            event.currentTarget.classList.add('border-purple-500', 'bg-purple-50');
            
            // Set hidden input value
            document.getElementById('subject').value = subjectId;
        }
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const category = document.getElementById('category').value;
            const subject = document.getElementById('subject').value;
            const question = document.getElementById('question').value.trim();
            
            if (!category || !subject || !question) {
                e.preventDefault();
                // Add shake animation to form
                this.classList.add('animate__animated', 'animate__shakeX');
                setTimeout(() => {
                    this.classList.remove('animate__animated', 'animate__shakeX');
                }, 1000);
                
                // Scroll to first error
                if (!category) {
                    document.querySelector('.category-option').scrollIntoView({behavior: 'smooth', block: 'center'});
                } else if (!subject) {
                    document.getElementById('subjects-container').scrollIntoView({behavior: 'smooth', block: 'center'});
                } else if (!question) {
                    document.getElementById('question').scrollIntoView({behavior: 'smooth', block: 'center'});
                }
            }
        });
        
        // If category is already selected (from URL parameter), load subjects
        document.addEventListener('DOMContentLoaded', function() {
            const categoryId = document.getElementById('category').value;
            if (categoryId) {
                // Load subjects for the pre-selected category
                const subjectsContainer = document.getElementById('subjects-container');
                subjectsContainer.innerHTML = '<div class="col-span-3 text-center py-8"><i class="fas fa-spinner fa-spin text-2xl text-blue-500"></i><p class="mt-2 text-gray-600">Loading subjects...</p></div>';
                
                // Make AJAX call to get subjects
                fetch('get_subjects.php?category_id=' + categoryId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.error) {
                            subjectsContainer.innerHTML = '<div class="col-span-3 text-center py-8 text-red-500"><i class="fas fa-exclamation-circle text-2xl mb-2"></i><p>Error loading subjects: ' + data.error + '</p></div>';
                            return;
                        }
                        
                        if (data.length > 0) {
                            let subjectsHTML = '';
                            data.forEach(subject => {
                                subjectsHTML += `
                                    <div class="subject-option bg-white border-2 border-gray-200 rounded-lg p-3 text-center cursor-pointer hover:border-purple-400 transition duration-300" 
                                         onclick="selectSubject(${subject.id})">
                                        <h5 class="font-medium text-gray-800">${subject.name}</h5>
                                    </div>
                                `;
                            });
                            subjectsContainer.innerHTML = subjectsHTML;
                        } else {
                            subjectsContainer.innerHTML = '<div class="col-span-3 text-center py-8 text-gray-500"><i class="fas fa-info-circle text-2xl mb-2"></i><p>No subjects available for this category</p></div>';
                        }
                    })
                    .catch(error => {
                        subjectsContainer.innerHTML = '<div class="col-span-3 text-center py-8 text-red-500"><i class="fas fa-exclamation-circle text-2xl mb-2"></i><p>Error loading subjects. Please try again.</p></div>';
                        console.error('Error:', error);
                    });
            }
        });
    </script>
</body>
</html>