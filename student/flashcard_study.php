<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$review = isset($_GET['review']);
$subjectId = intval($_GET['subject_id'] ?? 0);

if ($review) {
    $cards = getFlashcardsForReview($userId);
} elseif ($subjectId) {
    $cards = getUserFlashcards($userId, $subjectId);
} else {
    $cards = getUserFlashcards($userId);
}

$pageTitle = 'Study Flashcards - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <style>
        .flip-card { perspective: 1000px; height: 300px; cursor: pointer; }
        .flip-card-inner { position: relative; width: 100%; height: 100%; transition: transform 0.6s; transform-style: preserve-3d; }
        .flip-card.flipped .flip-card-inner { transform: rotateY(180deg); }
        .flip-card-front, .flip-card-back { position: absolute; width: 100%; height: 100%; backface-visibility: hidden; border-radius: 1rem; display: flex; align-items: center; justify-content: center; padding: 2rem; text-align: center; }
        .flip-card-front { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .flip-card-back { background: white; border: 2px solid #e5e7eb; transform: rotateY(180deg); color: #1f2937; }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8 max-w-2xl">
        <div class="flex items-center justify-between mb-6">
            <a href="flashcards.php" class="text-blue-500 hover:text-blue-700"><i class="fas fa-arrow-left mr-1"></i>Back</a>
            <span class="text-gray-600 font-medium" id="progress">Card <span id="current-num">1</span> of <?php echo count($cards); ?></span>
        </div>

        <?php if (count($cards) > 0): ?>
        <!-- Progress Bar -->
        <div class="w-full bg-gray-200 rounded-full h-2 mb-6">
            <div id="progress-bar" class="bg-blue-500 h-2 rounded-full transition-all" style="width: <?php echo (1/max(count($cards),1))*100; ?>%"></div>
        </div>

        <!-- Card -->
        <div class="flip-card mb-6" id="flashcard" onclick="flipCard()">
            <div class="flip-card-inner">
                <div class="flip-card-front">
                    <div>
                        <p class="text-sm opacity-75 mb-2">QUESTION</p>
                        <p class="text-xl font-bold" id="card-front"></p>
                    </div>
                </div>
                <div class="flip-card-back">
                    <div>
                        <p class="text-sm text-gray-400 mb-2">ANSWER</p>
                        <p class="text-lg" id="card-back"></p>
                    </div>
                </div>
            </div>
        </div>

        <p class="text-center text-gray-500 text-sm mb-4" id="flip-hint">Click the card to flip</p>

        <!-- Rating Buttons -->
        <div class="flex gap-3 justify-center" id="rating-btns" style="display:none;">
            <p class="w-full text-center text-gray-600 text-sm mb-2">How well did you know this?</p>
            <button onclick="rateCard('hard')" class="flex-1 bg-red-500 hover:bg-red-600 text-white py-3 rounded-xl font-medium transition">Hard</button>
            <button onclick="rateCard('medium')" class="flex-1 bg-yellow-500 hover:bg-yellow-600 text-white py-3 rounded-xl font-medium transition">Medium</button>
            <button onclick="rateCard('easy')" class="flex-1 bg-green-500 hover:bg-green-600 text-white py-3 rounded-xl font-medium transition">Easy</button>
        </div>

        <!-- Completion -->
        <div id="complete-box" class="hidden text-center py-12 bg-white rounded-2xl shadow-lg">
            <i class="fas fa-check-circle text-green-500 text-5xl mb-4"></i>
            <h3 class="text-2xl font-bold text-gray-800 mb-2">Session Complete!</h3>
            <p class="text-gray-600 mb-4">You reviewed all cards in this session.</p>
            <a href="flashcards.php" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg transition">Back to Flashcards</a>
        </div>

        <?php else: ?>
        <div class="text-center py-16 bg-white rounded-2xl shadow-lg">
            <i class="fas fa-layer-group text-gray-300 text-5xl mb-4"></i>
            <h3 class="text-xl font-bold text-gray-700 mb-2">No cards to study</h3>
            <a href="flashcards.php" class="text-blue-500 hover:text-blue-700">Go create some flashcards</a>
        </div>
        <?php endif; ?>
    </div>
    <?php include '../includes/footer.php'; ?>

    <script>
    var cards = <?php echo json_encode(array_values($cards)); ?>;
    var currentIndex = 0;
    var isFlipped = false;

    function showCard() {
        if (currentIndex >= cards.length) {
            document.getElementById('flashcard').style.display = 'none';
            document.getElementById('flip-hint').style.display = 'none';
            document.getElementById('rating-btns').style.display = 'none';
            document.getElementById('complete-box').classList.remove('hidden');
            return;
        }
        document.getElementById('card-front').textContent = cards[currentIndex].front_text;
        document.getElementById('card-back').textContent = cards[currentIndex].back_text;
        document.getElementById('flashcard').classList.remove('flipped');
        document.getElementById('rating-btns').style.display = 'none';
        document.getElementById('flip-hint').style.display = 'block';
        document.getElementById('current-num').textContent = currentIndex + 1;
        document.getElementById('progress-bar').style.width = ((currentIndex + 1) / cards.length * 100) + '%';
        isFlipped = false;
    }

    function flipCard() {
        document.getElementById('flashcard').classList.toggle('flipped');
        isFlipped = !isFlipped;
        if (isFlipped) {
            document.getElementById('rating-btns').style.display = 'flex';
            document.getElementById('flip-hint').style.display = 'none';
        }
    }

    function rateCard(difficulty) {
        var cardId = cards[currentIndex].id;
        fetch('flashcard_api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=review&flashcard_id=' + cardId + '&difficulty=' + difficulty
        });
        currentIndex++;
        showCard();
    }

    if (cards.length > 0) showCard();
    </script>
</body>
</html>
