<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$cards = getUserFlashcards($userId);
$dueCards = getFlashcardsForReview($userId);
$categories = getCategories();
$pageTitle = 'Flashcards - AI Learning Platform';

// Handle AI generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
    $subjectId = intval($_POST['subject_id']);
    $topic = sanitizeInput($_POST['topic']);
    $count = min(intval($_POST['count'] ?? 10), 20);
    if ($subjectId && $topic) {
        generateFlashcards($userId, $subjectId, $topic, $count);
        header("Location: flashcards.php");
        exit();
    }
}

// Handle manual creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_manual'])) {
    $front = sanitizeInput($_POST['front']);
    $back = sanitizeInput($_POST['back']);
    $subId = intval($_POST['subject_id'] ?? 0) ?: null;
    if ($front && $back) {
        createFlashcard($userId, $subId, $front, $back);
        header("Location: flashcards.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h2 class="text-3xl font-bold text-gray-800"><i class="fas fa-layer-group text-indigo-500 mr-2"></i>Flashcards</h2>
                <p class="text-gray-600 mt-1"><?php echo count($cards); ?> cards total | <?php echo count($dueCards); ?> due for review</p>
            </div>
            <?php if (count($dueCards) > 0): ?>
            <a href="flashcard_study.php?review=1" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition">
                <i class="fas fa-play mr-1"></i>Review Due Cards (<?php echo count($dueCards); ?>)
            </a>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Cards List -->
            <div class="lg:col-span-2">
                <?php if (count($cards) > 0): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach (array_slice($cards, 0, 20) as $card): ?>
                    <div class="bg-white rounded-xl shadow-md p-5 hover:shadow-lg transition">
                        <div class="flex justify-between items-start mb-2">
                            <span class="px-2 py-1 bg-indigo-100 text-indigo-700 text-xs rounded-full"><?php echo htmlspecialchars($card['subject_name'] ?? 'General'); ?></span>
                            <span class="text-xs text-gray-400"><?php echo $card['review_count']; ?> reviews</span>
                        </div>
                        <p class="font-medium text-gray-800 mb-2"><?php echo htmlspecialchars(substr($card['front_text'], 0, 100)); ?></p>
                        <p class="text-sm text-gray-500"><?php echo htmlspecialchars(substr($card['back_text'], 0, 80)); ?></p>
                        <div class="mt-3 flex justify-between items-center">
                            <span class="text-xs px-2 py-1 rounded-full <?php echo $card['difficulty'] === 'easy' ? 'bg-green-100 text-green-700' : ($card['difficulty'] === 'hard' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700'); ?>"><?php echo ucfirst($card['difficulty']); ?></span>
                            <a href="flashcard_study.php?subject_id=<?php echo $card['subject_id']; ?>" class="text-blue-500 hover:text-blue-700 text-sm">Study <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-16 bg-white rounded-2xl shadow-lg">
                    <i class="fas fa-layer-group text-gray-300 text-5xl mb-4"></i>
                    <h3 class="text-xl font-bold text-gray-700 mb-2">No flashcards yet</h3>
                    <p class="text-gray-500">Generate flashcards using AI or create them manually</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- AI Generate -->
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4"><i class="fas fa-magic text-purple-500 mr-2"></i>AI Generate</h3>
                    <form method="POST">
                        <input type="hidden" name="generate" value="1">
                        <div class="mb-3">
                            <select name="subject_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
                                <option value="">Select Subject</option>
                                <?php foreach ($categories as $cat): ?>
                                <optgroup label="<?php echo htmlspecialchars($cat['name']); ?>">
                                    <?php foreach (getSubjectsByCategory($cat['id']) as $sub): ?>
                                    <option value="<?php echo $sub['id']; ?>"><?php echo htmlspecialchars($sub['name']); ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <input type="text" name="topic" placeholder="Topic (e.g., Organic Chemistry)" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
                        </div>
                        <div class="mb-3">
                            <select name="count" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                <option value="5">5 cards</option>
                                <option value="10" selected>10 cards</option>
                                <option value="15">15 cards</option>
                            </select>
                        </div>
                        <button type="submit" class="w-full bg-purple-500 hover:bg-purple-600 text-white py-2 rounded-lg text-sm transition">
                            <i class="fas fa-robot mr-1"></i>Generate Cards
                        </button>
                    </form>
                </div>

                <!-- Manual Create -->
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4"><i class="fas fa-plus text-blue-500 mr-2"></i>Create Manually</h3>
                    <form method="POST">
                        <input type="hidden" name="create_manual" value="1">
                        <div class="mb-3">
                            <input type="text" name="front" placeholder="Front (Question/Term)" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
                        </div>
                        <div class="mb-3">
                            <textarea name="back" placeholder="Back (Answer/Definition)" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required></textarea>
                        </div>
                        <button type="submit" class="w-full bg-blue-500 hover:bg-blue-600 text-white py-2 rounded-lg text-sm transition">
                            <i class="fas fa-plus mr-1"></i>Add Card
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
