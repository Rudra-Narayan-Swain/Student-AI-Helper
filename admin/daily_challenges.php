<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (!isAdmin()) { header("Location: ../student/dashboard.php"); exit(); }

$categories = getCategories();
$success = '';
$error = '';

// Handle manual creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_challenge'])) {
    $categoryId = intval($_POST['category_id']);
    $subjectId = intval($_POST['subject_id']);
    $questionText = sanitizeInput($_POST['question_text']);
    $optA = sanitizeInput($_POST['option_a']);
    $optB = sanitizeInput($_POST['option_b']);
    $optC = sanitizeInput($_POST['option_c']);
    $optD = sanitizeInput($_POST['option_d']);
    $correct = $_POST['correct_option'];
    $explanation = sanitizeInput($_POST['explanation']);
    $date = $_POST['challenge_date'];

    if ($categoryId && $subjectId && $questionText && $optA && $optB && $optC && $optD && $correct && $date) {
        $stmt = $conn->prepare("INSERT INTO daily_challenges (category_id, subject_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, challenge_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissssssss", $categoryId, $subjectId, $questionText, $optA, $optB, $optC, $optD, $correct, $explanation, $date);
        if ($stmt->execute()) {
            $success = 'Challenge created for ' . $date;
        } else {
            $error = 'Error: A challenge may already exist for this date.';
        }
    } else {
        $error = 'All fields are required';
    }
}

// Handle AI auto-generate
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['auto_generate'])) {
    $categoryId = intval($_POST['gen_category_id']);
    $subjectId = intval($_POST['gen_subject_id']);
    $date = $_POST['gen_date'];
    if ($categoryId && $subjectId && $date) {
        $result = generateDailyChallenge($categoryId, $subjectId, $date);
        if ($result) {
            $success = 'AI generated a challenge for ' . $date;
        } else {
            $error = 'Failed to generate challenge. Check AI settings.';
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $deleteId = intval($_GET['delete']);
    $conn->query("DELETE FROM daily_challenges WHERE id = {$deleteId}");
    header("Location: daily_challenges.php");
    exit();
}

// Fetch challenges
$challengesResult = $conn->query("SELECT dc.*, c.name as category_name, s.name as subject_name FROM daily_challenges dc JOIN categories c ON dc.category_id = c.id JOIN subjects s ON dc.subject_id = s.id ORDER BY dc.challenge_date DESC LIMIT 30");
$challenges = ($challengesResult !== false) ? $challengesResult->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Daily Challenges - Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-gray-50">
    <?php include '../includes/admin_nav.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <h2 class="text-3xl font-bold text-gray-800 mb-6"><i class="fas fa-bolt text-yellow-500 mr-2"></i>Daily Challenges</h2>

        <?php if ($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Challenges List -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                    <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Question</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($challenges as $ch): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm font-medium <?php echo ($ch['challenge_date'] === date('Y-m-d')) ? 'text-blue-600' : 'text-gray-900'; ?>"><?php echo date('M j', strtotime($ch['challenge_date'])); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-700"><?php echo htmlspecialchars(substr($ch['question_text'], 0, 60)); ?>...</td>
                                <td class="px-4 py-3 text-sm text-gray-500"><?php echo htmlspecialchars($ch['category_name']); ?></td>
                                <td class="px-4 py-3 text-sm">
                                    <a href="daily_challenges.php?delete=<?php echo $ch['id']; ?>" onclick="return confirm('Delete this challenge?')" class="text-red-500 hover:text-red-700"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Forms -->
            <div class="space-y-6">
                <!-- AI Generate -->
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <h3 class="font-bold text-gray-800 mb-4"><i class="fas fa-magic text-purple-500 mr-2"></i>Auto Generate</h3>
                    <form method="POST">
                        <input type="hidden" name="auto_generate" value="1">
                        <div class="mb-3">
                            <select name="gen_category_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
                                <option value="">Category</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <select name="gen_subject_id" id="gen-sub" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
                                <option value="">Subject</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <input type="date" name="gen_date" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
                        </div>
                        <button type="submit" class="w-full bg-purple-500 hover:bg-purple-600 text-white py-2 rounded-lg text-sm transition">Generate with AI</button>
                    </form>
                </div>

                <!-- Manual Create -->
                <div class="bg-white rounded-2xl shadow-lg p-6">
                    <h3 class="font-bold text-gray-800 mb-4"><i class="fas fa-plus text-blue-500 mr-2"></i>Manual Create</h3>
                    <form method="POST">
                        <input type="hidden" name="create_challenge" value="1">
                        <select name="category_id" class="w-full px-3 py-2 border rounded-lg text-sm mb-2" required>
                            <option value="">Category</option>
                            <?php foreach ($categories as $cat): ?><option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option><?php endforeach; ?>
                        </select>
                        <select name="subject_id" class="w-full px-3 py-2 border rounded-lg text-sm mb-2" required>
                            <option value="">Subject</option>
                        </select>
                        <input type="date" name="challenge_date" class="w-full px-3 py-2 border rounded-lg text-sm mb-2" required>
                        <textarea name="question_text" rows="2" placeholder="Question" class="w-full px-3 py-2 border rounded-lg text-sm mb-2" required></textarea>
                        <input name="option_a" placeholder="Option A" class="w-full px-3 py-2 border rounded-lg text-sm mb-1" required>
                        <input name="option_b" placeholder="Option B" class="w-full px-3 py-2 border rounded-lg text-sm mb-1" required>
                        <input name="option_c" placeholder="Option C" class="w-full px-3 py-2 border rounded-lg text-sm mb-1" required>
                        <input name="option_d" placeholder="Option D" class="w-full px-3 py-2 border rounded-lg text-sm mb-2" required>
                        <select name="correct_option" class="w-full px-3 py-2 border rounded-lg text-sm mb-2" required>
                            <option value="a">Correct: A</option><option value="b">Correct: B</option><option value="c">Correct: C</option><option value="d">Correct: D</option>
                        </select>
                        <textarea name="explanation" rows="2" placeholder="Explanation" class="w-full px-3 py-2 border rounded-lg text-sm mb-2"></textarea>
                        <button type="submit" class="w-full bg-blue-500 hover:bg-blue-600 text-white py-2 rounded-lg text-sm transition">Create Challenge</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
