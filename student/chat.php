<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$sessions = getChatSessions($userId);
$currentSessionId = intval($_GET['session'] ?? 0);
$messages = [];
$currentSession = null;

if ($currentSessionId) {
    $messages = getChatMessages($currentSessionId, $userId);
    foreach ($sessions as $s) {
        if ($s['id'] == $currentSessionId) { $currentSession = $s; break; }
    }
}

$categories = getCategories();
$pageTitle = 'AI Chat - AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head.php'; ?>
    <style>
        .chat-container { height: calc(100vh - 200px); min-height: 500px; }
        .messages-area { overflow-y: auto; }
        .msg-user { background: linear-gradient(135deg, #667eea, #764ba2); }
        .msg-ai { background: #f3f4f6; color: #1f2937; }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../includes/student_nav.php'; ?>

    <div class="container mx-auto px-4 py-4">
        <div class="chat-container bg-white rounded-2xl shadow-lg flex overflow-hidden">
            <!-- Sidebar -->
            <div class="w-80 border-r border-gray-200 flex flex-col">
                <div class="p-4 border-b">
                    <button onclick="document.getElementById('new-chat-modal').classList.remove('hidden')" class="w-full bg-blue-500 hover:bg-blue-600 text-white py-2 rounded-lg text-sm transition">
                        <i class="fas fa-plus mr-1"></i>New Chat
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto">
                    <?php foreach ($sessions as $s): ?>
                    <a href="chat.php?session=<?php echo $s['id']; ?>" class="block p-3 border-b hover:bg-gray-50 transition <?php echo ($currentSessionId == $s['id']) ? 'bg-blue-50 border-l-4 border-l-blue-500' : ''; ?>">
                        <p class="font-medium text-gray-800 text-sm truncate"><?php echo htmlspecialchars($s['title']); ?></p>
                        <p class="text-xs text-gray-500 mt-1"><?php echo date('M j, g:i A', strtotime($s['created_at'])); ?></p>
                    </a>
                    <?php endforeach; ?>
                    <?php if (empty($sessions)): ?>
                    <p class="p-4 text-gray-400 text-sm text-center">No conversations yet</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Chat Area -->
            <div class="flex-1 flex flex-col">
                <?php if ($currentSessionId && $currentSession): ?>
                <div class="p-4 border-b bg-gray-50">
                    <h3 class="font-bold text-gray-800"><?php echo htmlspecialchars($currentSession['title']); ?></h3>
                    <?php if ($currentSession['category_name']): ?>
                    <span class="text-xs text-gray-500"><?php echo htmlspecialchars($currentSession['category_name']); ?> - <?php echo htmlspecialchars($currentSession['subject_name'] ?? ''); ?></span>
                    <?php endif; ?>
                </div>

                <div class="flex-1 messages-area p-4 space-y-4" id="messages">
                    <?php foreach ($messages as $msg): ?>
                    <div class="flex <?php echo $msg['role'] === 'user' ? 'justify-end' : 'justify-start'; ?>">
                        <div class="max-w-lg px-4 py-3 rounded-2xl text-sm <?php echo $msg['role'] === 'user' ? 'msg-user text-white' : 'msg-ai'; ?>">
                            <?php echo nl2br(htmlspecialchars($msg['content'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="p-4 border-t">
                    <form id="chat-form" class="flex gap-2">
                        <input type="text" id="chat-input" placeholder="Type your message..." class="flex-1 px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500" autocomplete="off">
                        <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-xl transition">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
                <?php else: ?>
                <div class="flex-1 flex items-center justify-center">
                    <div class="text-center">
                        <i class="fas fa-comments text-gray-300 text-5xl mb-4"></i>
                        <h3 class="text-xl font-bold text-gray-700 mb-2">Start a conversation</h3>
                        <p class="text-gray-500">Select a chat or create a new one</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- New Chat Modal -->
    <div id="new-chat-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-2xl p-6 w-96">
            <h3 class="text-xl font-bold text-gray-800 mb-4">New Chat</h3>
            <form method="POST" action="chat_api.php">
                <input type="hidden" name="action" value="create_session">
                <div class="mb-3">
                    <input type="text" name="title" placeholder="Chat title (e.g., Physics Doubts)" class="w-full px-3 py-2 border border-gray-300 rounded-lg" required>
                </div>
                <div class="mb-3">
                    <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        <option value="">General Chat</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-blue-500 hover:bg-blue-600 text-white py-2 rounded-lg transition">Create</button>
                    <button type="button" onclick="document.getElementById('new-chat-modal').classList.add('hidden')" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 py-2 rounded-lg transition">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($currentSessionId): ?>
    <script>
    // Scroll to bottom
    var messagesDiv = document.getElementById('messages');
    messagesDiv.scrollTop = messagesDiv.scrollHeight;

    document.getElementById('chat-form').addEventListener('submit', function(e) {
        e.preventDefault();
        var input = document.getElementById('chat-input');
        var message = input.value.trim();
        if (!message) return;

        // Add user message
        var userDiv = document.createElement('div');
        userDiv.className = 'flex justify-end';
        userDiv.innerHTML = '<div class="max-w-lg px-4 py-3 rounded-2xl text-sm msg-user text-white">' + message.replace(/</g, '&lt;') + '</div>';
        messagesDiv.appendChild(userDiv);
        input.value = '';
        messagesDiv.scrollTop = messagesDiv.scrollHeight;

        // Add loading
        var loadDiv = document.createElement('div');
        loadDiv.className = 'flex justify-start';
        loadDiv.id = 'loading-msg';
        loadDiv.innerHTML = '<div class="max-w-lg px-4 py-3 rounded-2xl text-sm msg-ai"><i class="fas fa-spinner fa-spin mr-1"></i>Thinking...</div>';
        messagesDiv.appendChild(loadDiv);
        messagesDiv.scrollTop = messagesDiv.scrollHeight;

        fetch('chat_api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=send_message&session_id=<?php echo $currentSessionId; ?>&content=' + encodeURIComponent(message)
        }).then(r => r.json()).then(data => {
            document.getElementById('loading-msg').remove();
            var aiDiv = document.createElement('div');
            aiDiv.className = 'flex justify-start';
            aiDiv.innerHTML = '<div class="max-w-lg px-4 py-3 rounded-2xl text-sm msg-ai">' + (data.response || data.error || 'Error').replace(/\n/g, '<br>').replace(/</g, '&lt;') + '</div>';
            messagesDiv.appendChild(aiDiv);
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        }).catch(() => {
            document.getElementById('loading-msg').remove();
        });
    });
    </script>
    <?php endif; ?>
</body>
</html>
