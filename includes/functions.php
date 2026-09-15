<?php
require_once __DIR__ . '/db.php';

// Function to log system actions
function logAction($userId, $action, $details = '') {
    global $conn;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $conn->prepare("INSERT INTO system_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isss", $userId, $action, $details, $ip);
        $stmt->execute();
    }
}

// Function to get all categories
function getCategories() {
    global $conn;
    $sql = "SELECT * FROM categories WHERE status = 1";
    $result = $conn->query($sql);
    $categories = [];
    
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
    }
    
    return $categories;
}

// Function to get subjects by category
function getSubjectsByCategory($categoryId) {
    global $conn;
    $sql = "SELECT * FROM subjects WHERE category_id = ? AND status = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $categoryId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $subjects = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $subjects[] = $row;
        }
    }
    
    return $subjects;
}

// Function to get user questions
function getUserQuestions($userId) {
    global $conn;
    $sql = "SELECT q.*, c.name as category_name, s.name as subject_name 
            FROM questions q 
            JOIN categories c ON q.category_id = c.id
            JOIN subjects s ON q.subject_id = s.id
            WHERE q.user_id = ?
            ORDER BY q.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $questions = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $questions[] = $row;
        }
    }
    
    return $questions;
}

// Function to save question — returns insert_id on success, false on failure
function saveQuestion($userId, $categoryId, $subjectId, $questionText, $questionImage = null) {
    global $conn;
    $sql = "INSERT INTO questions (user_id, category_id, subject_id, question_text, question_image) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param("iiiss", $userId, $categoryId, $subjectId, $questionText, $questionImage);
    $result = $stmt->execute();
    if ($result) {
        $insertId = $conn->insert_id;
        logAction($userId, 'question_asked', 'Question: ' . substr($questionText, 0, 100));
        return $insertId;
    }
    return false;
}

// Function to get AI settings
function getAISettings() {
    global $conn;
    $sql = "SELECT * FROM ai_settings WHERE is_active = 1 LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

// Function to call AI API
function callAI($prompt, $settings) {
    if (!$settings) {
        return [
            'explanation' => 'AI settings not configured. Please contact administrator.',
            'steps' => [],
            'examples' => '',
            'concepts' => ''
        ];
    }
    
    $provider = $settings['api_provider'];
    $apiKey = $settings['api_key'];
    $modelName = $settings['model_name'];
    
    // Validate model name
    if (empty($modelName) || strtolower($modelName) === $provider) {
        return [
            'explanation' => 'Invalid model name configured. Please check AI settings and enter a valid model name (e.g., gpt-3.5-turbo for OpenAI).',
            'steps' => [],
            'examples' => '',
            'concepts' => ''
        ];
    }
    
    // Enhanced prompt for better AI responses with clear structure
    $enhancedPrompt = "You are an expert educational tutor helping students understand complex topics. 

Please provide a comprehensive answer to the following question with this EXACT structure:

1. EXPLANATION: [A clear, detailed explanation of the concept - 2-3 paragraphs]

2. STEPS: [If applicable, provide step-by-step solution]
- Step 1: [description]
- Step 2: [description]
- Step 3: [description]
- Step 4: [description]

3. EXAMPLES: [Provide 1-2 practical examples that illustrate the concept]

4. CONCEPTS: [List 3-5 related key concepts or terms that the student should understand]

Question: " . $prompt . "

Remember to be educational, patient, and use simple language suitable for students.";
    
    try {
        switch ($provider) {
            case 'openai':
                return callOpenAI($enhancedPrompt, $apiKey, $modelName);
            case 'gemini':
                return callGemini($enhancedPrompt, $apiKey, $modelName);
            case 'claude':
                return callClaude($enhancedPrompt, $apiKey, $modelName);
            default:
                return [
                    'explanation' => 'Unsupported AI provider: ' . $provider,
                    'steps' => [],
                    'examples' => '',
                    'concepts' => ''
                ];
        }
    } catch (Exception $e) {
        $errorMessage = $e->getMessage();
        $isQuotaError = strpos($errorMessage, 'HTTP error 429') !== false || strpos($errorMessage, 'credit balance') !== false;
        $isModelNotFound = strpos($errorMessage, 'HTTP error 404') !== false;

        // Try fallback model for quota errors OR model-not-found errors
        if ($isQuotaError || $isModelNotFound) {
            // Try fallback model for OpenAI
            if ($provider === 'openai' && $modelName !== 'gpt-4o-mini') {
                try {
                    $fallbackModel = 'gpt-4o-mini';
                    return callOpenAI($enhancedPrompt, $apiKey, $fallbackModel);
                } catch (Exception $fallbackException) {
                    return [
                        'explanation' => 'Error calling AI API: ' . $errorMessage . '. Fallback to gpt-4o-mini also failed: ' . $fallbackException->getMessage() . '. Please check your AI settings and API key.',
                        'steps' => [],
                        'examples' => '',
                        'concepts' => ''
                    ];
                }
            }
            // Try fallback model for Claude
            elseif ($provider === 'claude') {
                try {
                    $fallbackModel = 'claude-3-haiku-20240307';
                    return callClaude($enhancedPrompt, $apiKey, $fallbackModel);
                } catch (Exception $fallbackException) {
                    return [
                        'explanation' => 'Error calling AI API: ' . $errorMessage . '. Fallback to claude-3-haiku also failed: ' . $fallbackException->getMessage() . '. Please check your AI settings and API key.',
                        'steps' => [],
                        'examples' => '',
                        'concepts' => ''
                    ];
                }
            }
            // Try fallback model for Gemini
            elseif ($provider === 'gemini' && $modelName !== 'gemini-3.6-flash') {
                try {
                    $fallbackModel = 'gemini-3.6-flash';
                    return callGemini($enhancedPrompt, $apiKey, $fallbackModel);
                } catch (Exception $fallbackException) {
                    return [
                        'explanation' => 'Error calling AI API: ' . $errorMessage . '. Fallback to gemini-2.5-flash also failed: ' . $fallbackException->getMessage() . '. Please check your AI settings and API key.',
                        'steps' => [],
                        'examples' => '',
                        'concepts' => ''
                    ];
                }
            }
        }

        // For all other errors, return the error message
        return [
            'explanation' => 'Error calling AI API: ' . $errorMessage . '. Please check your AI settings and API key.',
            'steps' => [],
            'examples' => '',
            'concepts' => ''
        ];
    }
}

// Function to call OpenAI API
function callOpenAI($prompt, $apiKey, $modelName) {
    $url = 'https://api.openai.com/v1/chat/completions';
    
    $data = [
        'model' => $modelName,
        'messages' => [
            [
                'role' => 'system',
                'content' => 'You are an educational AI assistant helping students understand complex topics. Provide clear, structured explanations.'
            ],
            [
                'role' => 'user',
                'content' => $prompt
            ]
        ],
        'temperature' => 0.7,
        'max_tokens' => 1000
    ];
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ];
    
    $response = makeApiCall($url, $data, $headers);
    
    if (isset($response['error'])) {
        throw new Exception($response['error']['message']);
    }
    
    if (!isset($response['choices'][0]['message']['content'])) {
        throw new Exception('Invalid response from OpenAI API');
    }
    
    $content = $response['choices'][0]['message']['content'];
    return parseAIResponse($content);
}

// Function to call Gemini API
function callGemini($prompt, $apiKey, $modelName) {
    // Clean model name: strip spaces, parentheses, commas — take only the first valid token
    $modelName = trim($modelName);
    // If user entered something like "gemini-2.0-flash (recommended), gemini-2.5-flash"
    // extract just the first model name before any space or comma
    if (preg_match('/^([a-zA-Z0-9._\-]+)/', $modelName, $m)) {
        $modelName = $m[1];
    }
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $modelName . ':generateContent?key=' . urlencode($apiKey);
    
    $data = [
        'contents' => [
            [
                'parts' => [
                    [
                        'text' => "You are an educational AI assistant helping students understand complex topics. Provide clear, structured explanations.\n\n" . $prompt
                    ]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 1000
        ]
    ];
    
    $headers = [
        'Content-Type: application/json'
    ];
    
    $response = makeApiCall($url, $data, $headers);
    
    if (isset($response['error'])) {
        throw new Exception($response['error']['message']);
    }
    
    if (!isset($response['candidates'][0]['content']['parts'][0]['text'])) {
        throw new Exception('Invalid response from Gemini API');
    }
    
    $content = $response['candidates'][0]['content']['parts'][0]['text'];
    return parseAIResponse($content);
}

// Function to call Claude API
function callClaude($prompt, $apiKey, $modelName) {
    $url = 'https://api.anthropic.com/v1/messages';
    
    // Validate and correct model name if needed
    $validModelNames = [
        'claude-3-5-sonnet-20240620',
        'claude-3-opus-20240229',
        'claude-3-sonnet-20240229',
        'claude-3-haiku-20240307'
    ];
    
    if (!in_array($modelName, $validModelNames)) {
        // Try to map common invalid names to valid ones
        $modelMap = [
            'claude-sonnet 4.5' => 'claude-3-5-sonnet-20240620',
            'claude-sonnet-4.5' => 'claude-3-5-sonnet-20240620',
            'claude-5' => 'claude-3-5-sonnet-20240620',
            'claude-4.5' => 'claude-3-5-sonnet-20240620'
        ];
        
        if (isset($modelMap[$modelName])) {
            $modelName = $modelMap[$modelName];
        } else {
            // Default to a known valid model
            $modelName = 'claude-3-5-sonnet-20240620';
        }
    }
    
    $data = [
        'model' => $modelName,
        'messages' => [
            [
                'role' => 'user',
                'content' => "You are an educational AI assistant helping students understand complex topics. Provide clear, structured explanations.\n\n" . $prompt
            ]
        ],
        'max_tokens' => 1000,
        'temperature' => 0.7
    ];
    
    $headers = [
        'Content-Type: application/json',
        'x-api-key: ' . $apiKey,
        'anthropic-version: 2023-06-01'
    ];
    
    $response = makeApiCall($url, $data, $headers);
    
    if (isset($response['error'])) {
        throw new Exception($response['error']['message']);
    }
    
    if (!isset($response['content'][0]['text'])) {
        throw new Exception('Invalid response from Claude API');
    }
    
    $content = $response['content'][0]['text'];
    return parseAIResponse($content);
}

// Generic function to make API calls
function makeApiCall($url, $data, $headers) {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new Exception('cURL error: ' . $error);
    }
    
    curl_close($ch);
    
    $decodedResponse = json_decode($response, true);
    
    if ($httpCode >= 400) {
        $errorMessage = $decodedResponse['error']['message'] ?? 'Unknown error';
        
        // Provide specific guidance for common errors
        if ($httpCode == 429) {
            $errorMessage .= ". This usually means you've exceeded your API quota. Possible solutions: 
1. Check your billing details and upgrade your plan if needed
2. Wait for your quota to reset (usually at the start of the next billing cycle)
3. Try using a different model which has lower costs
4. Contact your system administrator to update AI settings
5. Contact your AI provider support for assistance";
        } elseif ($httpCode == 401) {
            $errorMessage .= ". This usually means your API key is invalid or missing. Please check your AI settings.";
        } elseif ($httpCode == 404) {
            $errorMessage .= ". This usually means the model name is incorrect or you don't have access to it. Please check your AI settings.";
        } elseif ($httpCode == 400 && strpos($errorMessage, 'credit balance') !== false) {
            $errorMessage .= ". This means your account doesn't have enough credits to use the API. Please go to Plans & Billing to upgrade or purchase credits.";
        }
        
        throw new Exception('HTTP error ' . $httpCode . ': ' . $errorMessage);
    }
    
    return $decodedResponse;
}

// Function to parse AI response into structured format
function parseAIResponse($content) {
    $explanation = '';
    $steps = [];
    $examples = '';
    $concepts = '';
    
    // Try to extract sections using multiple patterns
    
    // Extract EXPLANATION
    if (preg_match('/EXPLANATION:\s*([\s\S]*?)(?=STEPS:|EXAMPLES:|CONCEPTS:|$)/i', $content, $matches)) {
        $explanation = trim($matches[1]);
    } elseif (preg_match('/Explanation:\s*([\s\S]*?)(?=Steps:|Examples:|Concepts:|$)/i', $content, $matches)) {
        $explanation = trim($matches[1]);
    }
    
    // Extract STEPS
    if (preg_match('/STEPS:\s*([\s\S]*?)(?=EXAMPLES:|CONCEPTS:|$)/i', $content, $matches)) {
        $stepsText = $matches[1];
        // Extract individual steps
        preg_match_all('/(?:^|\n)\s*-\s*(.+?)(?=\n\s*-|\n\n|$)/s', $stepsText, $stepMatches);
        if (!empty($stepMatches[1])) {
            $steps = array_map('trim', $stepMatches[1]);
        }
        // Also try numbered format
        if (empty($steps)) {
            preg_match_all('/(?:^|\n)\s*\d+\.\s*(.+?)(?=\n\s*\d+\.|\n\n|$)/s', $stepsText, $stepMatches);
            if (!empty($stepMatches[1])) {
                $steps = array_map('trim', $stepMatches[1]);
            }
        }
    } elseif (preg_match('/Steps?:\s*([\s\S]*?)(?=Examples:|Concepts:|$)/i', $content, $matches)) {
        $stepsText = $matches[1];
        preg_match_all('/(?:^|\n)\s*\d+\.\s*(.+?)(?=\n\s*\d+\.|\n\n|$)/s', $stepsText, $stepMatches);
        if (!empty($stepMatches[1])) {
            $steps = array_map('trim', $stepMatches[1]);
        }
    }
    
    // Extract EXAMPLES
    if (preg_match('/EXAMPLES:\s*([\s\S]*?)(?=CONCEPTS:|$)/i', $content, $matches)) {
        $examples = trim($matches[1]);
    } elseif (preg_match('/Examples?:\s*([\s\S]*?)(?=Concepts?:|$)/i', $content, $matches)) {
        $examples = trim($matches[1]);
    }
    
    // Extract CONCEPTS
    if (preg_match('/CONCEPTS:\s*([\s\S]*?)$/i', $content, $matches)) {
        $concepts = trim($matches[1]);
    } elseif (preg_match('/Concepts?:\s*([\s\S]*?)$/i', $content, $matches)) {
        $concepts = trim($matches[1]);
    }
    
    // If we couldn't parse structured data, use fallback
    if (empty($explanation)) {
        $explanation = $content;
    }
    
    // If we still don't have steps, create some generic ones
    if (empty($steps)) {
        $steps = [
            'Understand the problem or concept thoroughly',
            'Identify the key principles or formulas involved',
            'Apply the relevant methods to solve or explain',
            'Review and verify your understanding'
        ];
    }
    
    // Clean up explanation - remove extra whitespace
    $explanation = preg_replace('/\s+/', ' ', $explanation);
    
    return [
        'explanation' => $explanation ?: 'No explanation provided.',
        'steps' => $steps,
        'examples' => $examples ?: 'No examples provided.',
        'concepts' => $concepts ?: 'No related concepts provided.'
    ];
}

// =====================================================
// GAMIFICATION CONSTANTS
// =====================================================
define('POINTS_ASK_QUESTION', 5);
define('POINTS_COMPLETE_QUIZ', 10);
define('POINTS_DAILY_CHALLENGE', 15);
define('POINTS_DAILY_CHALLENGE_CORRECT', 25);
define('POINTS_CREATE_NOTE', 3);
define('POINTS_CREATE_FLASHCARD', 2);
define('POINTS_FORUM_POST', 5);
define('POINTS_FORUM_REPLY', 3);

// =====================================================
// BOOKMARK FUNCTIONS
// =====================================================

function toggleBookmark($userId, $questionId) {
    global $conn;
    if (isBookmarked($userId, $questionId)) {
        $stmt = $conn->prepare("DELETE FROM bookmarks WHERE user_id = ? AND question_id = ?");
        $stmt->bind_param("ii", $userId, $questionId);
        $stmt->execute();
        return ['bookmarked' => false];
    } else {
        $stmt = $conn->prepare("INSERT INTO bookmarks (user_id, question_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $userId, $questionId);
        $stmt->execute();
        return ['bookmarked' => true];
    }
}

function isBookmarked($userId, $questionId) {
    global $conn;
    ensureAllTablesExist();
    
    $stmt = $conn->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND question_id = ?");
    if ($stmt === false) {
        error_log("Prepare failed in isBookmarked: " . $conn->error);
        return false;
    }
    $stmt->bind_param("ii", $userId, $questionId);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function getUserBookmarks($userId, $limit = 20, $offset = 0) {
    global $conn;
    ensureAllTablesExist();
    
    $stmt = $conn->prepare("SELECT q.*, c.name as category_name, s.name as subject_name, b.created_at as bookmarked_at
        FROM bookmarks b
        JOIN questions q ON b.question_id = q.id
        JOIN categories c ON q.category_id = c.id
        JOIN subjects s ON q.subject_id = s.id
        WHERE b.user_id = ? ORDER BY b.created_at DESC LIMIT ? OFFSET ?");
    if ($stmt === false) {
        error_log("Prepare failed in getUserBookmarks: " . $conn->error);
        return [];
    }
    $stmt->bind_param("iii", $userId, $limit, $offset);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getBookmarkCount($userId) {
    global $conn;
    ensureAllTablesExist();
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookmarks WHERE user_id = ?");
    if ($stmt === false) {
        error_log("Prepare failed in getBookmarkCount: " . $conn->error);
        return 0;
    }
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result ? $result['count'] : 0;
}

// =====================================================
// QUIZ FUNCTIONS
// =====================================================

function generateQuiz($userId, $categoryId, $subjectId, $title, $numQuestions = 10, $timeLimit = 600) {
    global $conn;

    // Create quiz record
    $stmt = $conn->prepare("INSERT INTO quizzes (user_id, category_id, subject_id, title, total_questions, time_limit) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiisii", $userId, $categoryId, $subjectId, $title, $numQuestions, $timeLimit);
    $stmt->execute();
    $quizId = $conn->insert_id;

    // Get subject name for AI prompt
    $subStmt = $conn->prepare("SELECT s.name as subject_name, c.name as category_name FROM subjects s JOIN categories c ON s.category_id = c.id WHERE s.id = ?");
    $subStmt->bind_param("i", $subjectId);
    $subStmt->execute();
    $subData = $subStmt->get_result()->fetch_assoc();

    $prompt = "Generate exactly {$numQuestions} multiple choice questions for {$subData['category_name']} - {$subData['subject_name']}.
Return ONLY a valid JSON array. Each object must have: question, option_a, option_b, option_c, option_d, correct_option (a/b/c/d), explanation.
Example: [{\"question\":\"What is 2+2?\",\"option_a\":\"3\",\"option_b\":\"4\",\"option_c\":\"5\",\"option_d\":\"6\",\"correct_option\":\"b\",\"explanation\":\"2+2=4\"}]
Return ONLY the JSON array, no other text.";

    $settings = getAISettings();
    $aiResult = callAIForJSON($prompt, $settings);

    if (is_array($aiResult) && count($aiResult) > 0) {
        foreach ($aiResult as $q) {
            $qStmt = $conn->prepare("INSERT INTO quiz_questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $correct = strtolower(substr($q['correct_option'] ?? 'a', 0, 1));
            if (!in_array($correct, ['a','b','c','d'])) $correct = 'a';
            $qStmt->bind_param("isssssss", $quizId, $q['question'], $q['option_a'], $q['option_b'], $q['option_c'], $q['option_d'], $correct, $q['explanation']);
            $qStmt->execute();
        }
    } else {
        // Generate fallback questions
        for ($i = 1; $i <= $numQuestions; $i++) {
            $qText = "Sample question {$i} for {$subData['subject_name']}";
            $qStmt = $conn->prepare("INSERT INTO quiz_questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES (?, ?, 'Option A', 'Option B', 'Option C', 'Option D', 'a', 'AI was unable to generate this question. Please try again.')");
            $qStmt->bind_param("is", $quizId, $qText);
            $qStmt->execute();
        }
    }

    return $quizId;
}

function getQuiz($quizId, $userId) {
    global $conn;
    $stmt = $conn->prepare("SELECT q.*, c.name as category_name, s.name as subject_name FROM quizzes q JOIN categories c ON q.category_id = c.id JOIN subjects s ON q.subject_id = s.id WHERE q.id = ? AND q.user_id = ?");
    $stmt->bind_param("ii", $quizId, $userId);
    $stmt->execute();
    $quiz = $stmt->get_result()->fetch_assoc();
    if (!$quiz) return null;

    $qStmt = $conn->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY id");
    $qStmt->bind_param("i", $quizId);
    $qStmt->execute();
    $quiz['questions'] = $qStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    return $quiz;
}

function submitQuizAnswer($quizId, $questionId, $answer, $userId) {
    global $conn;
    // Verify ownership
    $check = $conn->prepare("SELECT q.id FROM quiz_questions qq JOIN quizzes q ON qq.quiz_id = q.id WHERE qq.id = ? AND q.id = ? AND q.user_id = ?");
    $check->bind_param("iii", $questionId, $quizId, $userId);
    $check->execute();
    if ($check->get_result()->num_rows === 0) return false;

    $stmt = $conn->prepare("UPDATE quiz_questions SET user_answer = ? WHERE id = ? AND quiz_id = ?");
    $stmt->bind_param("sii", $answer, $questionId, $quizId);
    return $stmt->execute();
}

function completeQuiz($quizId, $userId) {
    global $conn;
    $stmt = $conn->prepare("SELECT COUNT(*) as correct FROM quiz_questions WHERE quiz_id = ? AND user_answer = correct_option");
    $stmt->bind_param("i", $quizId);
    $stmt->execute();
    $score = $stmt->get_result()->fetch_assoc()['correct'];

    $update = $conn->prepare("UPDATE quizzes SET score = ?, status = 'completed', completed_at = NOW() WHERE id = ? AND user_id = ?");
    $update->bind_param("iii", $score, $quizId, $userId);
    $update->execute();

    awardPoints($userId, POINTS_COMPLETE_QUIZ, 'quiz_completed');
    return $score;
}

function getUserQuizzes($userId) {
    global $conn;
    $stmt = $conn->prepare("SELECT q.*, c.name as category_name, s.name as subject_name FROM quizzes q JOIN categories c ON q.category_id = c.id JOIN subjects s ON q.subject_id = s.id WHERE q.user_id = ? ORDER BY q.created_at DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getQuizResults($quizId, $userId) {
    return getQuiz($quizId, $userId);
}

// =====================================================
// AI CHAT FUNCTIONS
// =====================================================

function createChatSession($userId, $categoryId = null, $subjectId = null, $title = 'New Chat') {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO chat_sessions (user_id, category_id, subject_id, title) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiis", $userId, $categoryId, $subjectId, $title);
    $stmt->execute();
    return $conn->insert_id;
}

function getChatSessions($userId) {
    global $conn;
    $stmt = $conn->prepare("SELECT cs.*, c.name as category_name, s.name as subject_name FROM chat_sessions cs LEFT JOIN categories c ON cs.category_id = c.id LEFT JOIN subjects s ON cs.subject_id = s.id WHERE cs.user_id = ? ORDER BY cs.created_at DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getChatMessages($sessionId, $userId) {
    global $conn;
    // Verify ownership
    $check = $conn->prepare("SELECT id FROM chat_sessions WHERE id = ? AND user_id = ?");
    $check->bind_param("ii", $sessionId, $userId);
    $check->execute();
    if ($check->get_result()->num_rows === 0) return [];

    $stmt = $conn->prepare("SELECT * FROM chat_messages WHERE session_id = ? ORDER BY created_at ASC");
    $stmt->bind_param("i", $sessionId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function sendChatMessage($sessionId, $userId, $content) {
    global $conn;
    // Save user message
    $stmt = $conn->prepare("INSERT INTO chat_messages (user_id, session_id, role, content) VALUES (?, ?, 'user', ?)");
    $stmt->bind_param("iis", $userId, $sessionId, $content);
    $stmt->execute();

    // Get last 10 messages for context
    $histStmt = $conn->prepare("SELECT role, content FROM chat_messages WHERE session_id = ? ORDER BY created_at DESC LIMIT 10");
    $histStmt->bind_param("i", $sessionId);
    $histStmt->execute();
    $history = array_reverse($histStmt->get_result()->fetch_all(MYSQLI_ASSOC));

    // Build context prompt
    $contextPrompt = "You are an educational AI assistant. Here is the conversation so far:\n\n";
    foreach ($history as $msg) {
        $role = $msg['role'] === 'user' ? 'Student' : 'Assistant';
        $contextPrompt .= "{$role}: {$msg['content']}\n\n";
    }
    $contextPrompt .= "Please respond to the student's latest message helpfully and clearly.";

    $settings = getAISettings();
    $aiResponse = callAI($contextPrompt, $settings);
    $aiText = $aiResponse['explanation'] ?? 'Sorry, I could not generate a response.';

    // Save AI response
    $aiStmt = $conn->prepare("INSERT INTO chat_messages (user_id, session_id, role, content) VALUES (?, ?, 'assistant', ?)");
    $aiStmt->bind_param("iis", $userId, $sessionId, $aiText);
    $aiStmt->execute();

    return $aiText;
}

// =====================================================
// NOTES FUNCTIONS
// =====================================================

function createNote($userId, $subjectId, $title, $content) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO notes (user_id, subject_id, title, content) VALUES (?, ?, ?, ?)");
    $subId = $subjectId ?: null;
    $stmt->bind_param("iiss", $userId, $subId, $title, $content);
    $stmt->execute();
    awardPoints($userId, POINTS_CREATE_NOTE, 'note_created');
    return $conn->insert_id;
}

function updateNote($noteId, $userId, $title, $content) {
    global $conn;
    $stmt = $conn->prepare("UPDATE notes SET title = ?, content = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ssii", $title, $content, $noteId, $userId);
    return $stmt->execute();
}

function deleteNote($noteId, $userId) {
    global $conn;
    $stmt = $conn->prepare("DELETE FROM notes WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $noteId, $userId);
    return $stmt->execute();
}

function getNote($noteId, $userId) {
    global $conn;
    $stmt = $conn->prepare("SELECT n.*, s.name as subject_name FROM notes n LEFT JOIN subjects s ON n.subject_id = s.id WHERE n.id = ? AND n.user_id = ?");
    $stmt->bind_param("ii", $noteId, $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getUserNotes($userId, $subjectId = null) {
    global $conn;
    if ($subjectId) {
        $stmt = $conn->prepare("SELECT n.*, s.name as subject_name FROM notes n LEFT JOIN subjects s ON n.subject_id = s.id WHERE n.user_id = ? AND n.subject_id = ? ORDER BY n.updated_at DESC");
        $stmt->bind_param("ii", $userId, $subjectId);
    } else {
        $stmt = $conn->prepare("SELECT n.*, s.name as subject_name FROM notes n LEFT JOIN subjects s ON n.subject_id = s.id WHERE n.user_id = ? ORDER BY n.updated_at DESC");
        $stmt->bind_param("i", $userId);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function summarizeNote($noteId, $userId) {
    global $conn;
    $note = getNote($noteId, $userId);
    if (!$note) return 'Note not found.';

    $prompt = "Summarize the following study note in 3-5 bullet points:\n\nTitle: {$note['title']}\n\n{$note['content']}";
    $settings = getAISettings();
    $result = callAI($prompt, $settings);
    return $result['explanation'] ?? 'Could not generate summary.';
}

// =====================================================
// STUDY PLANNER FUNCTIONS
// =====================================================

function createStudyPlan($userId, $categoryId, $examDate, $title) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO study_plans (user_id, category_id, exam_date, title) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $userId, $categoryId, $examDate, $title);
    $stmt->execute();
    $planId = $conn->insert_id;

    // Get subjects for this category
    $subjects = getSubjectsByCategory($categoryId);
    $subjectNames = array_column($subjects, 'name');
    $subjectIds = array_column($subjects, 'id');

    $daysUntilExam = max(1, (int)((strtotime($examDate) - time()) / 86400));

    $prompt = "Create a study schedule for {$title}. Exam date: {$examDate}. Days remaining: {$daysUntilExam}. Subjects: " . implode(', ', $subjectNames) . ".
Return ONLY a valid JSON array of tasks. Each task: {\"subject\":\"SubjectName\",\"topic\":\"TopicName\",\"day_offset\":1}
day_offset is the number of days from today (1 = tomorrow). Spread tasks evenly across all days.
Generate about " . min($daysUntilExam * 2, 30) . " tasks. Return ONLY JSON array.";

    $settings = getAISettings();
    $tasks = callAIForJSON($prompt, $settings);

    if (is_array($tasks) && count($tasks) > 0) {
        $today = date('Y-m-d');
        foreach ($tasks as $task) {
            $subjectIndex = array_search($task['subject'] ?? '', $subjectNames);
            $sId = ($subjectIndex !== false) ? $subjectIds[$subjectIndex] : $subjectIds[0];
            $scheduledDate = date('Y-m-d', strtotime($today . ' + ' . ($task['day_offset'] ?? 1) . ' days'));
            $topic = $task['topic'] ?? 'Study session';

            $tStmt = $conn->prepare("INSERT INTO study_plan_tasks (plan_id, subject_id, topic, scheduled_date) VALUES (?, ?, ?, ?)");
            $tStmt->bind_param("iiss", $planId, $sId, $topic, $scheduledDate);
            $tStmt->execute();
        }
    } else {
        // Fallback: spread subjects across days
        $taskCount = 0;
        for ($day = 1; $day <= min($daysUntilExam, 14); $day++) {
            $sIdx = $taskCount % count($subjectIds);
            $scheduledDate = date('Y-m-d', strtotime("+{$day} days"));
            $topic = "Study {$subjectNames[$sIdx]} - Day {$day}";
            $tStmt = $conn->prepare("INSERT INTO study_plan_tasks (plan_id, subject_id, topic, scheduled_date) VALUES (?, ?, ?, ?)");
            $tStmt->bind_param("iiss", $planId, $subjectIds[$sIdx], $topic, $scheduledDate);
            $tStmt->execute();
            $taskCount++;
        }
    }

    return $planId;
}

function getStudyPlan($planId, $userId) {
    global $conn;
    $stmt = $conn->prepare("SELECT sp.*, c.name as category_name FROM study_plans sp JOIN categories c ON sp.category_id = c.id WHERE sp.id = ? AND sp.user_id = ?");
    $stmt->bind_param("ii", $planId, $userId);
    $stmt->execute();
    $plan = $stmt->get_result()->fetch_assoc();
    if (!$plan) return null;

    $tStmt = $conn->prepare("SELECT spt.*, s.name as subject_name FROM study_plan_tasks spt JOIN subjects s ON spt.subject_id = s.id WHERE spt.plan_id = ? ORDER BY spt.scheduled_date, spt.id");
    $tStmt->bind_param("i", $planId);
    $tStmt->execute();
    $plan['tasks'] = $tStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    return $plan;
}

function getUserStudyPlans($userId) {
    global $conn;
    ensureAllTablesExist();
    
    $stmt = $conn->prepare("SELECT sp.*, c.name as category_name,
        (SELECT COUNT(*) FROM study_plan_tasks WHERE plan_id = sp.id) as total_tasks,
        (SELECT COUNT(*) FROM study_plan_tasks WHERE plan_id = sp.id AND status = 'completed') as completed_tasks
        FROM study_plans sp JOIN categories c ON sp.category_id = c.id WHERE sp.user_id = ? ORDER BY sp.created_at DESC");
    if ($stmt === false) {
        error_log("Prepare failed in getUserStudyPlans: " . $conn->error);
        return [];
    }
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function toggleTaskStatus($taskId, $userId) {
    global $conn;
    // Verify ownership
    $check = $conn->prepare("SELECT spt.status FROM study_plan_tasks spt JOIN study_plans sp ON spt.plan_id = sp.id WHERE spt.id = ? AND sp.user_id = ?");
    $check->bind_param("ii", $taskId, $userId);
    $check->execute();
    $result = $check->get_result()->fetch_assoc();
    if (!$result) return false;

    $newStatus = ($result['status'] === 'completed') ? 'pending' : 'completed';
    $stmt = $conn->prepare("UPDATE study_plan_tasks SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $newStatus, $taskId);
    $stmt->execute();
    return $newStatus;
}

function updateTaskNotes($taskId, $userId, $notes) {
    global $conn;
    $check = $conn->prepare("SELECT spt.id FROM study_plan_tasks spt JOIN study_plans sp ON spt.plan_id = sp.id WHERE spt.id = ? AND sp.user_id = ?");
    $check->bind_param("ii", $taskId, $userId);
    $check->execute();
    if ($check->get_result()->num_rows === 0) return false;

    $stmt = $conn->prepare("UPDATE study_plan_tasks SET notes = ? WHERE id = ?");
    $stmt->bind_param("si", $notes, $taskId);
    return $stmt->execute();
}

// =====================================================
// FLASHCARD FUNCTIONS
// =====================================================

function createFlashcard($userId, $subjectId, $front, $back, $difficulty = 'medium') {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO flashcards (user_id, subject_id, front_text, back_text, difficulty) VALUES (?, ?, ?, ?, ?)");
    $subId = $subjectId ?: null;
    $stmt->bind_param("iisss", $userId, $subId, $front, $back, $difficulty);
    $stmt->execute();
    awardPoints($userId, POINTS_CREATE_FLASHCARD, 'flashcard_created');
    return $conn->insert_id;
}

function generateFlashcards($userId, $subjectId, $topic, $count = 10) {
    global $conn;
    $subStmt = $conn->prepare("SELECT name FROM subjects WHERE id = ?");
    $subStmt->bind_param("i", $subjectId);
    $subStmt->execute();
    $subName = $subStmt->get_result()->fetch_assoc()['name'] ?? 'General';

    $prompt = "Generate exactly {$count} flashcards for studying {$subName} - {$topic}.
Return ONLY a valid JSON array. Each object: {\"front\":\"Question or term\",\"back\":\"Answer or definition\"}
Return ONLY the JSON array.";

    $settings = getAISettings();
    $cards = callAIForJSON($prompt, $settings);
    $created = [];

    if (is_array($cards)) {
        foreach ($cards as $card) {
            if (isset($card['front']) && isset($card['back'])) {
                $id = createFlashcard($userId, $subjectId, $card['front'], $card['back']);
                $created[] = $id;
            }
        }
    }
    return $created;
}

function getUserFlashcards($userId, $subjectId = null) {
    global $conn;
    if ($subjectId) {
        $stmt = $conn->prepare("SELECT f.*, s.name as subject_name FROM flashcards f LEFT JOIN subjects s ON f.subject_id = s.id WHERE f.user_id = ? AND f.subject_id = ? ORDER BY f.created_at DESC");
        $stmt->bind_param("ii", $userId, $subjectId);
    } else {
        $stmt = $conn->prepare("SELECT f.*, s.name as subject_name FROM flashcards f LEFT JOIN subjects s ON f.subject_id = s.id WHERE f.user_id = ? ORDER BY f.created_at DESC");
        $stmt->bind_param("i", $userId);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getFlashcardsForReview($userId) {
    global $conn;
    $stmt = $conn->prepare("SELECT f.*, s.name as subject_name FROM flashcards f LEFT JOIN subjects s ON f.subject_id = s.id WHERE f.user_id = ? AND (f.next_review IS NULL OR f.next_review <= CURDATE()) ORDER BY f.next_review ASC, f.created_at ASC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function updateFlashcardReview($flashcardId, $userId, $difficulty) {
    global $conn;
    $check = $conn->prepare("SELECT id FROM flashcards WHERE id = ? AND user_id = ?");
    $check->bind_param("ii", $flashcardId, $userId);
    $check->execute();
    if ($check->get_result()->num_rows === 0) return false;

    $days = ($difficulty === 'easy') ? 7 : (($difficulty === 'medium') ? 3 : 1);
    $stmt = $conn->prepare("UPDATE flashcards SET difficulty = ?, next_review = DATE_ADD(CURDATE(), INTERVAL ? DAY), review_count = review_count + 1 WHERE id = ?");
    $stmt->bind_param("sii", $difficulty, $days, $flashcardId);
    return $stmt->execute();
}

// =====================================================
// DAILY CHALLENGE FUNCTIONS
// =====================================================

function getTodayChallenge() {
    global $conn;
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT dc.*, c.name as category_name, s.name as subject_name FROM daily_challenges dc JOIN categories c ON dc.category_id = c.id JOIN subjects s ON dc.subject_id = s.id WHERE dc.challenge_date = ?");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function hasAttemptedChallenge($userId, $challengeId) {
    global $conn;
    $stmt = $conn->prepare("SELECT id FROM daily_challenge_attempts WHERE user_id = ? AND challenge_id = ?");
    $stmt->bind_param("ii", $userId, $challengeId);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function getChallengeAttempt($userId, $challengeId) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM daily_challenge_attempts WHERE user_id = ? AND challenge_id = ?");
    $stmt->bind_param("ii", $userId, $challengeId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function submitChallengeAttempt($userId, $challengeId, $answer) {
    global $conn;
    $cStmt = $conn->prepare("SELECT correct_option, explanation FROM daily_challenges WHERE id = ?");
    $cStmt->bind_param("i", $challengeId);
    $cStmt->execute();
    $challenge = $cStmt->get_result()->fetch_assoc();

    $isCorrect = ($answer === $challenge['correct_option']) ? 1 : 0;

    $stmt = $conn->prepare("INSERT INTO daily_challenge_attempts (user_id, challenge_id, user_answer, is_correct) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iisi", $userId, $challengeId, $answer, $isCorrect);
    $stmt->execute();

    $points = $isCorrect ? POINTS_DAILY_CHALLENGE_CORRECT : POINTS_DAILY_CHALLENGE;
    awardPoints($userId, $points, 'daily_challenge');

    return ['is_correct' => (bool)$isCorrect, 'correct_option' => $challenge['correct_option'], 'explanation' => $challenge['explanation']];
}

function generateDailyChallenge($categoryId, $subjectId, $date = null) {
    global $conn;
    $date = $date ?: date('Y-m-d');

    $subStmt = $conn->prepare("SELECT s.name as subject_name, c.name as category_name FROM subjects s JOIN categories c ON s.category_id = c.id WHERE s.id = ?");
    $subStmt->bind_param("i", $subjectId);
    $subStmt->execute();
    $data = $subStmt->get_result()->fetch_assoc();

    $prompt = "Generate 1 challenging multiple choice question for {$data['category_name']} - {$data['subject_name']}.
Return ONLY valid JSON: {\"question\":\"...\",\"option_a\":\"...\",\"option_b\":\"...\",\"option_c\":\"...\",\"option_d\":\"...\",\"correct_option\":\"a\",\"explanation\":\"...\"}
Return ONLY the JSON object.";

    $settings = getAISettings();
    $result = callAIForJSON($prompt, $settings);

    if (is_array($result) && isset($result['question'])) {
        $correct = strtolower(substr($result['correct_option'] ?? 'a', 0, 1));
        if (!in_array($correct, ['a','b','c','d'])) $correct = 'a';

        $stmt = $conn->prepare("INSERT INTO daily_challenges (category_id, subject_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, challenge_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissssssss", $categoryId, $subjectId, $result['question'], $result['option_a'], $result['option_b'], $result['option_c'], $result['option_d'], $correct, $result['explanation'], $date);
        $stmt->execute();
        return $conn->insert_id;
    }
    return false;
}

// =====================================================
// DISCUSSION FUNCTIONS
// =====================================================

function createDiscussion($userId, $categoryId, $subjectId, $title, $content) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO discussions (user_id, category_id, subject_id, title, content) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiss", $userId, $categoryId, $subjectId, $title, $content);
    $stmt->execute();
    awardPoints($userId, POINTS_FORUM_POST, 'forum_post');
    return $conn->insert_id;
}

function getDiscussions($categoryId = null, $page = 1, $perPage = 10) {
    global $conn;
    $offset = ($page - 1) * $perPage;

    if ($categoryId) {
        $stmt = $conn->prepare("SELECT d.*, u.name as author_name, c.name as category_name, s.name as subject_name, (SELECT COUNT(*) FROM discussion_replies WHERE discussion_id = d.id) as reply_count FROM discussions d JOIN users u ON d.user_id = u.id JOIN categories c ON d.category_id = c.id JOIN subjects s ON d.subject_id = s.id WHERE d.category_id = ? AND d.status = 'active' ORDER BY d.created_at DESC LIMIT ? OFFSET ?");
        $stmt->bind_param("iii", $categoryId, $perPage, $offset);
    } else {
        $stmt = $conn->prepare("SELECT d.*, u.name as author_name, c.name as category_name, s.name as subject_name, (SELECT COUNT(*) FROM discussion_replies WHERE discussion_id = d.id) as reply_count FROM discussions d JOIN users u ON d.user_id = u.id JOIN categories c ON d.category_id = c.id JOIN subjects s ON d.subject_id = s.id WHERE d.status = 'active' ORDER BY d.created_at DESC LIMIT ? OFFSET ?");
        $stmt->bind_param("ii", $perPage, $offset);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getDiscussionCount($categoryId = null) {
    global $conn;
    if ($categoryId) {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM discussions WHERE category_id = ? AND status = 'active'");
        $stmt->bind_param("i", $categoryId);
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM discussions WHERE status = 'active'");
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['count'];
}

function getDiscussion($discussionId) {
    global $conn;
    // Increment views
    $conn->prepare("UPDATE discussions SET views = views + 1 WHERE id = ?")->bind_param("i", $discussionId);
    $conn->query("UPDATE discussions SET views = views + 1 WHERE id = {$discussionId}");

    $stmt = $conn->prepare("SELECT d.*, u.name as author_name, c.name as category_name, s.name as subject_name FROM discussions d JOIN users u ON d.user_id = u.id JOIN categories c ON d.category_id = c.id JOIN subjects s ON d.subject_id = s.id WHERE d.id = ?");
    $stmt->bind_param("i", $discussionId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getDiscussionReplies($discussionId) {
    global $conn;
    $stmt = $conn->prepare("SELECT r.*, u.name as author_name FROM discussion_replies r JOIN users u ON r.user_id = u.id WHERE r.discussion_id = ? ORDER BY r.created_at ASC");
    $stmt->bind_param("i", $discussionId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function createReply($discussionId, $userId, $content) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO discussion_replies (discussion_id, user_id, content) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $discussionId, $userId, $content);
    $stmt->execute();
    awardPoints($userId, POINTS_FORUM_REPLY, 'forum_reply');
    return $conn->insert_id;
}

function voteReply($replyId, $direction) {
    global $conn;
    $change = ($direction === 'up') ? 1 : -1;
    $stmt = $conn->prepare("UPDATE discussion_replies SET votes = votes + ? WHERE id = ?");
    $stmt->bind_param("ii", $change, $replyId);
    return $stmt->execute();
}

// =====================================================
// GAMIFICATION FUNCTIONS
// =====================================================

function ensureAllTablesExist() {
    global $conn;
    
    // Tables that need to be created if they don't exist
    $tables = [
        'user_points' => "CREATE TABLE IF NOT EXISTS `user_points` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `points` int(11) NOT NULL DEFAULT 0,
            `level` int(11) NOT NULL DEFAULT 1,
            `streak_days` int(11) NOT NULL DEFAULT 0,
            `last_activity` date DEFAULT NULL,
            `badges` text DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_user` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'bookmarks' => "CREATE TABLE IF NOT EXISTS `bookmarks` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `question_id` int(11) NOT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_bookmark` (`user_id`, `question_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'notes' => "CREATE TABLE IF NOT EXISTS `notes` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `subject_id` int(11) DEFAULT NULL,
            `title` varchar(255) NOT NULL,
            `content` longtext NOT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'quizzes' => "CREATE TABLE IF NOT EXISTS `quizzes` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `category_id` int(11) NOT NULL,
            `subject_id` int(11) NOT NULL,
            `title` varchar(255) NOT NULL,
            `total_questions` int(11) NOT NULL DEFAULT 10,
            `score` int(11) DEFAULT NULL,
            `time_limit` int(11) NOT NULL DEFAULT 600,
            `status` enum('pending','completed') NOT NULL DEFAULT 'pending',
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `completed_at` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'study_plans' => "CREATE TABLE IF NOT EXISTS `study_plans` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `title` varchar(255) NOT NULL DEFAULT 'My Study Plan',
            `exam_date` date NOT NULL,
            `category_id` int(11) NOT NULL,
            `status` enum('active','completed') NOT NULL DEFAULT 'active',
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'study_plan_tasks' => "CREATE TABLE IF NOT EXISTS `study_plan_tasks` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `plan_id` int(11) NOT NULL,
            `subject_id` int(11) NOT NULL,
            `topic` varchar(255) NOT NULL,
            `scheduled_date` date NOT NULL,
            `status` enum('pending','completed') NOT NULL DEFAULT 'pending',
            `notes` text DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'flashcards' => "CREATE TABLE IF NOT EXISTS `flashcards` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `subject_id` int(11) DEFAULT NULL,
            `front_text` text NOT NULL,
            `back_text` text NOT NULL,
            `difficulty` enum('easy','medium','hard') NOT NULL DEFAULT 'medium',
            `next_review` date DEFAULT NULL,
            `review_count` int(11) NOT NULL DEFAULT 0,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'daily_challenges' => "CREATE TABLE IF NOT EXISTS `daily_challenges` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `category_id` int(11) NOT NULL,
            `subject_id` int(11) NOT NULL,
            `question_text` text NOT NULL,
            `option_a` varchar(500) NOT NULL,
            `option_b` varchar(500) NOT NULL,
            `option_c` varchar(500) NOT NULL,
            `option_d` varchar(500) NOT NULL,
            `correct_option` enum('a','b','c','d') NOT NULL,
            `explanation` text DEFAULT NULL,
            `challenge_date` date NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_challenge_date` (`challenge_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'discussions' => "CREATE TABLE IF NOT EXISTS `discussions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `category_id` int(11) NOT NULL,
            `subject_id` int(11) NOT NULL,
            `title` varchar(255) NOT NULL,
            `content` text NOT NULL,
            `views` int(11) NOT NULL DEFAULT 0,
            `status` enum('active','closed','flagged') NOT NULL DEFAULT 'active',
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'chat_sessions' => "CREATE TABLE IF NOT EXISTS `chat_sessions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `category_id` int(11) DEFAULT NULL,
            `subject_id` int(11) DEFAULT NULL,
            `title` varchar(255) NOT NULL DEFAULT 'New Chat',
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'chat_messages' => "CREATE TABLE IF NOT EXISTS `chat_messages` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `session_id` int(11) NOT NULL,
            `role` enum('user','assistant') NOT NULL,
            `content` text NOT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'quiz_questions' => "CREATE TABLE IF NOT EXISTS `quiz_questions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `quiz_id` int(11) NOT NULL,
            `question_text` text NOT NULL,
            `option_a` varchar(500) NOT NULL,
            `option_b` varchar(500) NOT NULL,
            `option_c` varchar(500) NOT NULL,
            `option_d` varchar(500) NOT NULL,
            `correct_option` enum('a','b','c','d') NOT NULL,
            `user_answer` enum('a','b','c','d') DEFAULT NULL,
            `explanation` text DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'daily_challenge_attempts' => "CREATE TABLE IF NOT EXISTS `daily_challenge_attempts` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `challenge_id` int(11) NOT NULL,
            `user_answer` enum('a','b','c','d') NOT NULL,
            `is_correct` tinyint(1) NOT NULL DEFAULT 0,
            `attempted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'discussion_replies' => "CREATE TABLE IF NOT EXISTS `discussion_replies` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `discussion_id` int(11) NOT NULL,
            `user_id` int(11) NOT NULL,
            `content` text NOT NULL,
            `votes` int(11) NOT NULL DEFAULT 0,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        'user_settings' => "CREATE TABLE IF NOT EXISTS `user_settings` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `theme` enum('light','dark') NOT NULL DEFAULT 'light',
            `language` enum('en','hi') NOT NULL DEFAULT 'en',
            `notifications_email` tinyint(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_user_settings` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];
    
    foreach ($tables as $tableName => $createSQL) {
        $result = $conn->query("SHOW TABLES LIKE '{$tableName}'");
        if ($result->num_rows === 0) {
            $conn->query($createSQL);
        }
    }
}

function ensureUserPointsTable() {
    global $conn;
    $result = $conn->query("SHOW TABLES LIKE 'user_points'");
    if ($result->num_rows === 0) {
        $conn->query("CREATE TABLE IF NOT EXISTS `user_points` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `points` int(11) NOT NULL DEFAULT 0,
            `level` int(11) NOT NULL DEFAULT 1,
            `streak_days` int(11) NOT NULL DEFAULT 0,
            `last_activity` date DEFAULT NULL,
            `badges` text DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_user` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}

function initUserPoints($userId) {
    global $conn;
    ensureUserPointsTable();
    
    $stmt = $conn->prepare("INSERT IGNORE INTO user_points (user_id) VALUES (?)");
    if ($stmt === false) {
        error_log("Prepare failed in initUserPoints: " . $conn->error);
        return false;
    }
    $stmt->bind_param("i", $userId);
    return $stmt->execute();
}

function awardPoints($userId, $points, $action = '') {
    global $conn;
    ensureAllTablesExist();
    initUserPoints($userId);

    // Atomic update
    $stmt = $conn->prepare("UPDATE user_points SET points = points + ?, last_activity = CURDATE() WHERE user_id = ?");
    if ($stmt === false) {
        error_log("Prepare failed in awardPoints: " . $conn->error);
        return false;
    }
    $stmt->bind_param("ii", $points, $userId);
    $stmt->execute();

    // Update level (every 100 points = 1 level)
    $conn->query("UPDATE user_points SET level = GREATEST(1, FLOOR(points / 100) + 1) WHERE user_id = {$userId}");

    // Update streak
    updateStreak($userId);

    logAction($userId, $action, "Awarded {$points} points");
}

function getUserPoints($userId) {
    global $conn;
    ensureUserPointsTable();
    initUserPoints($userId);
    $stmt = $conn->prepare("SELECT * FROM user_points WHERE user_id = ?");
    if ($stmt === false) {
        error_log("Prepare failed in getUserPoints: " . $conn->error);
        return ['points' => 0, 'level' => 1, 'streak_days' => 0];
    }
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc() ?: ['points' => 0, 'level' => 1, 'streak_days' => 0];
}

function getLeaderboard($limit = 20) {
    global $conn;
    ensureUserPointsTable();
    $stmt = $conn->prepare("SELECT up.*, u.name FROM user_points up JOIN users u ON up.user_id = u.id ORDER BY up.points DESC LIMIT ?");
    if ($stmt === false) {
        error_log("Prepare failed in getLeaderboard: " . $conn->error);
        return [];
    }
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function updateStreak($userId) {
    global $conn;
    ensureUserPointsTable();
    
    $stmt = $conn->prepare("SELECT last_activity, streak_days FROM user_points WHERE user_id = ?");
    if ($stmt === false) {
        error_log("Prepare failed in updateStreak: " . $conn->error);
        return;
    }
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();

    if (!$data) return;

    $today = date('Y-m-d');
    $lastActivity = $data['last_activity'];

    if ($lastActivity === $today) return; // Already counted today

    $yesterday = date('Y-m-d', strtotime('-1 day'));
    if ($lastActivity === $yesterday) {
        $newStreak = $data['streak_days'] + 1;
    } else {
        $newStreak = 1; // Reset streak
    }

    $upd = $conn->prepare("UPDATE user_points SET streak_days = ?, last_activity = ? WHERE user_id = ?");
    $upd->bind_param("isi", $newStreak, $today, $userId);
    $upd->execute();
}

function checkAndAwardBadge($userId, $badgeKey) {
    global $conn;
    $stmt = $conn->prepare("SELECT badges FROM user_points WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();

    $badges = json_decode($data['badges'] ?? '[]', true) ?: [];
    if (!in_array($badgeKey, $badges)) {
        $badges[] = $badgeKey;
        $badgesJson = json_encode($badges);
        $upd = $conn->prepare("UPDATE user_points SET badges = ? WHERE user_id = ?");
        $upd->bind_param("si", $badgesJson, $userId);
        $upd->execute();
    }
}

// =====================================================
// SEARCH FUNCTIONS
// =====================================================

function searchQuestions($userId, $query, $limit = 20) {
    global $conn;
    // Try FULLTEXT first, fallback to LIKE
    if (strlen($query) >= 4) {
        $stmt = $conn->prepare("SELECT q.*, c.name as category_name, s.name as subject_name FROM questions q JOIN categories c ON q.category_id = c.id JOIN subjects s ON q.subject_id = s.id WHERE q.user_id = ? AND MATCH(q.question_text) AGAINST(? IN BOOLEAN MODE) ORDER BY q.created_at DESC LIMIT ?");
        $stmt->bind_param("isi", $userId, $query, $limit);
        $stmt->execute();
        $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        if (count($results) > 0) return $results;
    }

    // Fallback to LIKE
    $likeQuery = '%' . $query . '%';
    $stmt = $conn->prepare("SELECT q.*, c.name as category_name, s.name as subject_name FROM questions q JOIN categories c ON q.category_id = c.id JOIN subjects s ON q.subject_id = s.id WHERE q.user_id = ? AND (q.question_text LIKE ? OR q.ai_response LIKE ?) ORDER BY q.created_at DESC LIMIT ?");
    $stmt->bind_param("issi", $userId, $likeQuery, $likeQuery, $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// =====================================================
// USER SETTINGS FUNCTIONS
// =====================================================

function getUserSettings($userId) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM user_settings WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result ?: ['theme' => 'light', 'language' => 'en', 'notifications_email' => 1];
}

function updateUserSettings($userId, $settings) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO user_settings (user_id, theme, language, notifications_email) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE theme = VALUES(theme), language = VALUES(language), notifications_email = VALUES(notifications_email)");
    $theme = $settings['theme'] ?? 'light';
    $lang = $settings['language'] ?? 'en';
    $notif = $settings['notifications_email'] ?? 1;
    $stmt->bind_param("issi", $userId, $theme, $lang, $notif);
    return $stmt->execute();
}

// =====================================================
// AI JSON HELPER
// =====================================================

function callAIForJSON($prompt, $settings) {
    if (!$settings) return null;

    $result = callAI($prompt, $settings);
    $text = $result['explanation'] ?? '';

    // Try to extract JSON from the response
    // First try direct decode
    $decoded = json_decode($text, true);
    if ($decoded !== null) return $decoded;

    // Try to find JSON array or object in the text
    if (preg_match('/\[[\s\S]*\]/', $text, $matches)) {
        $decoded = json_decode($matches[0], true);
        if ($decoded !== null) return $decoded;
    }
    if (preg_match('/\{[\s\S]*\}/', $text, $matches)) {
        $decoded = json_decode($matches[0], true);
        if ($decoded !== null) return $decoded;
    }

    return null;
}

// Function to generate animation data
function generateAnimationData($aiResponse) {
    // Extract key concepts from AI response for animation
    $allText = '';
    
    // Combine all AI response text for concept detection
    if (isset($aiResponse['explanation']) && !empty($aiResponse['explanation'])) {
        $allText .= $aiResponse['explanation'] . ' ';
    }
    if (isset($aiResponse['concepts']) && !empty($aiResponse['concepts'])) {
        $allText .= $aiResponse['concepts'] . ' ';
    }
    if (isset($aiResponse['steps']) && !empty($aiResponse['steps'])) {
        $allText .= implode(' ', $aiResponse['steps']) . ' ';
    }
    if (isset($aiResponse['examples']) && !empty($aiResponse['examples'])) {
        $allText .= $aiResponse['examples'];
    }
    
    $allText = strtolower($allText);
    $concepts = [];
    
    // Detect educational domains from the content
    if (preg_match('/\b(math|equation|formula|calculate|algebra|geometry|calculus|derivative|integral|probability|statistics|number|formula)\b/', $allText)) {
        $concepts[] = 'math';
    }
    if (preg_match('/\b(physics|force|energy|velocity|acceleration|motion|gravity|momentum|wave|light|sound|thermodynamics|electric|magnetic)\b/', $allText)) {
        $concepts[] = 'physics';
    }
    if (preg_match('/\b(chemistry|reaction|molecule|atom|electron|proton|chemical|bond|acid|base|organic|inorganic|element|compound)\b/', $allText)) {
        $concepts[] = 'chemistry';
    }
    if (preg_match('/\b(biology|cell|dna|rna|protein|organ|organism|gene|evolution|photosynthesis|respiration|circulatory|digestive|immune)\b/', $allText)) {
        $concepts[] = 'biology';
    }
    if (preg_match('/\b(programming|code|algorithm|function|variable|loop|class|object|array|string|number|boolean|computer|software|database|query)\b/', $allText)) {
        $concepts[] = 'computer_science';
    }
    if (preg_match('/\b(history|war|king|queen|empire|civilization|ancient|medieval|modern|revolution|independence|country|nation)\b/', $allText)) {
        $concepts[] = 'history';
    }
    if (preg_match('/\b(geography|mountain|river|ocean|continent|country|capital|climate|weather|map|region|border)\b/', $allText)) {
        $concepts[] = 'geography';
    }
    if (preg_match('/\b(grammar|sentence|verb|noun|adjective|adverb|pronoun|preposition|conjunction|paragraph|essay|writing|reading)\b/', $allText)) {
        $concepts[] = 'language';
    }
    
    // If no specific concepts found, use a generic animation
    if (empty($concepts)) {
        $concepts[] = 'generic';
    }
    
    // Generate animation based on the first detected concept
    $animationType = $concepts[0];
    
    switch ($animationType) {
        case 'math':
            return [
                'type' => 'css',
                'data' => json_encode([
                    'duration' => 6000,
                    'elements' => [
                        ['type' => 'equation', 'color' => '#3b82f6', 'content' => 'f(x) = mx + b'],
                        ['type' => 'circle', 'color' => '#10b981', 'size' => 40],
                        ['type' => 'circle', 'color' => '#8b5cf6', 'size' => 30]
                    ],
                    'animations' => ['fade', 'slide', 'bounce']
                ])
            ];
        case 'physics':
            return [
                'type' => 'css',
                'data' => json_encode([
                    'duration' => 6000,
                    'elements' => [
                        ['type' => 'vector', 'color' => '#ef4444', 'direction' => 'right'],
                        ['type' => 'particle', 'color' => '#f59e0b', 'count' => 5],
                        ['type' => 'wave', 'color' => '#8b5cf6', 'frequency' => 2]
                    ],
                    'animations' => ['move', 'pulse', 'oscillate']
                ])
            ];
        case 'chemistry':
            return [
                'type' => 'css',
                'data' => json_encode([
                    'duration' => 6000,
                    'elements' => [
                        ['type' => 'molecule', 'color' => '#ec4899', 'atoms' => 3],
                        ['type' => 'circle', 'color' => '#06b6d4', 'size' => 25],
                        ['type' => 'circle', 'color' => '#f97316', 'size' => 20]
                    ],
                    'animations' => ['rotate', 'pulse', 'bounce']
                ])
            ];
        case 'biology':
            return [
                'type' => 'css',
                'data' => json_encode([
                    'duration' => 6000,
                    'elements' => [
                        ['type' => 'cell', 'color' => '#10b981', 'nucleus' => true],
                        ['type' => 'dna', 'color' => '#f43f5e', 'strands' => 2],
                        ['type' => 'circle', 'color' => '#8b5cf6', 'size' => 35]
                    ],
                    'animations' => ['pulse', 'divide', 'circulate']
                ])
            ];
        case 'computer_science':
            return [
                'type' => 'css',
                'data' => json_encode([
                    'duration' => 6000,
                    'elements' => [
                        ['type' => 'rectangle', 'color' => '#3b82f6', 'width' => 80, 'height' => 40],
                        ['type' => 'rectangle', 'color' => '#10b981', 'width' => 60, 'height' => 30],
                        ['type' => 'rectangle', 'color' => '#8b5cf6', 'width' => 100, 'height' => 25],
                        ['type' => 'circle', 'color' => '#f59e0b', 'size' => 20]
                    ],
                    'animations' => ['slide', 'fade', 'bounce']
                ])
            ];
        case 'history':
        case 'geography':
        case 'language':
            return [
                'type' => 'css',
                'data' => json_encode([
                    'duration' => 6000,
                    'elements' => [
                        ['type' => 'circle', 'color' => '#3b82f6', 'size' => 50],
                        ['type' => 'circle', 'color' => '#10b981', 'size' => 40],
                        ['type' => 'circle', 'color' => '#8b5cf6', 'size' => 30],
                        ['type' => 'circle', 'color' => '#f59e0b', 'size' => 25]
                    ],
                    'animations' => ['fade', 'bounce', 'float']
                ])
            ];
        default:
            return [
                'type' => 'css',
                'data' => json_encode([
                    'duration' => 5000,
                    'elements' => [
                        ['type' => 'circle', 'color' => '#3b82f6', 'size' => 50],
                        ['type' => 'rectangle', 'color' => '#ef4444', 'width' => 100, 'height' => 50],
                        ['type' => 'triangle', 'color' => '#10b981', 'size' => 60]
                    ],
                    'animations' => ['fade', 'bounce', 'rotate']
                ])
            ];
    }
}
?>