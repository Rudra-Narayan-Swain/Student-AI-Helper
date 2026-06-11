<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$leaders = getLeaderboard(50);
$myPoints = getUserPoints($userId);
$pageTitle = 'Leaderboard - AI Learning Platform';

// Find user's rank
$myRank = 0;
foreach ($leaders as $idx => $l) {
    if ($l['user_id'] == $userId) { $myRank = $idx + 1; break; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-8 max-w-3xl">
        <h2 class="text-3xl font-bold text-gray-800 mb-6"><i class="fas fa-trophy text-yellow-500 mr-2"></i>Leaderboard</h2>

        <!-- My Stats -->
        <div class="bg-gradient-to-r from-blue-500 to-purple-600 rounded-2xl shadow-lg p-6 text-white mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm">Your Rank</p>
                    <p class="text-4xl font-bold">#<?php echo $myRank ?: '-'; ?></p>
                </div>
                <div class="text-center">
                    <p class="text-blue-100 text-sm">Points</p>
                    <p class="text-3xl font-bold"><?php echo $myPoints['points'] ?? 0; ?></p>
                </div>
                <div class="text-center">
                    <p class="text-blue-100 text-sm">Level</p>
                    <p class="text-3xl font-bold"><?php echo $myPoints['level'] ?? 1; ?></p>
                </div>
                <div class="text-center">
                    <p class="text-blue-100 text-sm">Streak</p>
                    <p class="text-3xl font-bold"><?php echo $myPoints['streak_days'] ?? 0; ?> <span class="text-lg">days</span></p>
                </div>
            </div>
        </div>

        <!-- Leaderboard Table -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <?php foreach ($leaders as $idx => $leader):
                $rank = $idx + 1;
                $isMe = ($leader['user_id'] == $userId);
                $badges = json_decode($leader['badges'] ?? '[]', true) ?: [];
            ?>
            <div class="flex items-center p-4 border-b hover:bg-gray-50 transition <?php echo $isMe ? 'bg-blue-50' : ''; ?>">
                <div class="w-12 text-center">
                    <?php if ($rank <= 3): ?>
                    <span class="text-2xl"><?php echo ['', '🥇', '🥈', '🥉'][$rank]; ?></span>
                    <?php else: ?>
                    <span class="text-lg font-bold text-gray-400">#<?php echo $rank; ?></span>
                    <?php endif; ?>
                </div>
                <div class="flex-1 ml-3">
                    <p class="font-bold text-gray-800 <?php echo $isMe ? 'text-blue-600' : ''; ?>"><?php echo htmlspecialchars($leader['name']); ?> <?php echo $isMe ? '(You)' : ''; ?></p>
                    <div class="flex items-center gap-2 text-xs text-gray-500">
                        <span>Level <?php echo $leader['level']; ?></span>
                        <span>|</span>
                        <span><i class="fas fa-fire text-orange-400"></i> <?php echo $leader['streak_days']; ?> days</span>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-xl font-bold text-gray-800"><?php echo number_format($leader['points']); ?></p>
                    <p class="text-xs text-gray-500">points</p>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($leaders)): ?>
            <div class="text-center py-12">
                <i class="fas fa-trophy text-gray-300 text-4xl mb-3"></i>
                <p class="text-gray-500">No activity yet. Start learning to earn points!</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
