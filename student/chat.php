<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();
if (isAdmin()) { header("Location: ../admin/dashboard.php"); exit(); }

$userId = $_SESSION['user_id'];
$userName = $_SESSION['name'] ?? 'Student';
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
$pageTitle = 'AI Chat — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php include '../includes/head.php'; ?>
<style>
/* ═══ CHAT PAGE STYLES ═══ */
.chat-layout { display:grid; grid-template-columns:280px 1fr; height:calc(100vh - 72px); overflow:hidden; }

/* ── Sidebar ── */
.chat-sidebar {
    background:rgba(6,6,15,0.6); border-right:1px solid var(--border);
    display:flex; flex-direction:column; overflow:hidden;
}
.sidebar-header { padding:1.25rem 1rem; border-bottom:1px solid var(--border); }
.chat-list { flex:1; overflow-y:auto; padding:0.5rem; }
.chat-item {
    display:flex; align-items:center; gap:0.75rem;
    padding:0.75rem 0.85rem; border-radius:var(--radius-md);
    cursor:pointer; transition:all 0.2s; text-decoration:none;
    margin-bottom:0.25rem; position:relative;
}
.chat-item:hover { background:rgba(124,58,237,0.08); }
.chat-item.active { background:rgba(124,58,237,0.15); border:1px solid rgba(124,58,237,0.3); }
.chat-item-icon { width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0; font-size:0.875rem; }
.chat-item-title { font-size:0.8125rem; font-weight:600; color:var(--text-primary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.chat-item-time { font-size:0.7rem; color:var(--text-muted); }
.chat-item .delete-btn { position:absolute; right:0.5rem; top:50%; transform:translateY(-50%); opacity:0; transition:opacity 0.2s; }
.chat-item:hover .delete-btn { opacity:1; }

/* ── Main Chat ── */
.chat-main { display:flex; flex-direction:column; overflow:hidden; position:relative; }
.chat-header {
    padding:1rem 1.5rem; border-bottom:1px solid var(--border);
    display:flex; align-items:center; justify-content:space-between;
    background:rgba(6,6,15,0.4); backdrop-filter:blur(12px);
}
.chat-header-info { display:flex; align-items:center; gap:0.75rem; }
.chat-header-avatar { width:40px; height:40px; border-radius:12px; background:var(--grad-purple); display:flex; align-items:center; justify-content:center; font-size:1.1rem; box-shadow:0 4px 12px rgba(124,58,237,0.4); }

/* Messages */
.messages-wrap { flex:1; overflow-y:auto; padding:1.5rem; scroll-behavior:smooth; }
.msg-row { display:flex; gap:0.75rem; margin-bottom:1.25rem; max-width:85%; animation:msgIn 0.3s ease; }
.msg-row.user { margin-left:auto; flex-direction:row-reverse; }
@keyframes msgIn { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:none} }

.msg-avatar { width:32px; height:32px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:0.75rem; flex-shrink:0; font-weight:700; }
.msg-row.ai .msg-avatar { background:rgba(124,58,237,0.15); color:var(--neon-purple-lt); border:1px solid rgba(124,58,237,0.3); }
.msg-row.user .msg-avatar { background:rgba(6,182,212,0.15); color:var(--neon-cyan-lt); border:1px solid rgba(6,182,212,0.3); }

.msg-bubble {
    padding:0.85rem 1.1rem; border-radius:16px; font-size:0.9rem; line-height:1.65;
    position:relative; word-wrap:break-word;
}
.msg-row.ai .msg-bubble {
    background:var(--glass-bg); border:1px solid var(--border);
    border-top-left-radius:4px; color:var(--text-primary);
}
.msg-row.user .msg-bubble {
    background:linear-gradient(135deg,rgba(124,58,237,0.35),rgba(6,182,212,0.2));
    border:1px solid rgba(124,58,237,0.35);
    border-top-right-radius:4px; color:var(--text-primary);
}
.msg-time { font-size:0.65rem; color:var(--text-muted); margin-top:0.35rem; }
.msg-row.user .msg-time { text-align:right; }

/* Typing indicator */
.typing-indicator { display:flex; align-items:center; gap:0.4rem; padding:0.85rem 1.1rem; }
.typing-dot { width:7px; height:7px; border-radius:50%; background:var(--neon-purple-lt); animation:typingBounce 1.4s infinite; }
.typing-dot:nth-child(2) { animation-delay:0.2s; }
.typing-dot:nth-child(3) { animation-delay:0.4s; }
@keyframes typingBounce { 0%,60%,100%{transform:translateY(0);opacity:0.4} 30%{transform:translateY(-6px);opacity:1} }

/* Input bar */
.chat-input-bar {
    padding:1rem 1.5rem; border-top:1px solid var(--border);
    background:rgba(6,6,15,0.5); backdrop-filter:blur(12px);
}
.chat-input-wrap {
    display:flex; align-items:flex-end; gap:0.75rem;
    background:var(--glass-bg); border:1px solid var(--border);
    border-radius:16px; padding:0.5rem 0.75rem; transition:border-color 0.2s;
}
.chat-input-wrap:focus-within { border-color:var(--neon-purple); box-shadow:0 0 0 3px rgba(124,58,237,0.15); }
.chat-textarea {
    flex:1; background:transparent; border:none; outline:none;
    color:var(--text-primary); font-size:0.9rem; font-family:inherit;
    resize:none; min-height:24px; max-height:120px; line-height:1.5;
    padding:0.35rem 0;
}
.chat-textarea::placeholder { color:var(--text-muted); }
.chat-send-btn {
    width:40px; height:40px; border-radius:12px; border:none;
    background:var(--grad-purple); color:#fff; cursor:pointer;
    display:flex; align-items:center; justify-content:center;
    font-size:1rem; flex-shrink:0; transition:all 0.2s;
    box-shadow:0 4px 12px rgba(124,58,237,0.4);
}
.chat-send-btn:hover { transform:scale(1.08); box-shadow:0 6px 20px rgba(124,58,237,0.6); }
.chat-send-btn:disabled { opacity:0.4; cursor:default; transform:none; }

/* Quick suggestions */
.suggestions { display:flex; gap:0.5rem; flex-wrap:wrap; margin-top:0.75rem; }
.suggest-chip {
    padding:0.4rem 0.85rem; border-radius:100px; font-size:0.75rem; font-weight:600;
    background:rgba(124,58,237,0.1); border:1px solid rgba(124,58,237,0.2);
    color:var(--neon-purple-lt); cursor:pointer; transition:all 0.2s;
}
.suggest-chip:hover { background:rgba(124,58,237,0.2); border-color:rgba(124,58,237,0.4); }

/* Welcome empty state */
.chat-welcome { flex:1; display:flex; align-items:center; justify-content:center; }
.welcome-inner { text-align:center; max-width:440px; animation:slideUp 0.5s ease; }
.welcome-icon { font-size:4rem; margin-bottom:1.5rem; display:block; }
.welcome-inner h2 { font-size:1.5rem; font-weight:800; margin-bottom:0.75rem; }
.welcome-inner p { color:var(--text-muted); font-size:0.9375rem; line-height:1.6; margin-bottom:2rem; }

/* Responsive */
@media(max-width:768px){
    .chat-layout { grid-template-columns:1fr; }
    .chat-sidebar { display:none; position:fixed; inset:0; z-index:200; width:100%; }
    .chat-sidebar.open { display:flex; }
}
</style>
</head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="chat-layout">
    <!-- ═══ SIDEBAR ═══ -->
    <div class="chat-sidebar" id="chatSidebar">
        <div class="sidebar-header">
            <button class="btn btn-primary btn-full" id="newChatBtn" style="border-radius:12px;">
                <i class="fas fa-plus"></i> New Chat
            </button>
        </div>
        <div style="padding:0.5rem 1rem 0.25rem;">
            <div style="font-size:0.7rem;font-weight:700;color:var(--text-muted);letter-spacing:0.05em;text-transform:uppercase;">Conversations</div>
        </div>
        <div class="chat-list" id="chatList">
            <?php if (empty($sessions)): ?>
            <div style="padding:2rem 1rem;text-align:center;">
                <i class="fas fa-comments" style="font-size:2rem;color:var(--text-muted);opacity:0.3;margin-bottom:0.5rem;display:block;"></i>
                <p style="font-size:0.8125rem;color:var(--text-muted);">No conversations yet</p>
            </div>
            <?php else: ?>
            <?php
            $itemColors = ['rgba(124,58,237,0.15)','rgba(6,182,212,0.15)','rgba(16,185,129,0.15)','rgba(236,72,153,0.15)','rgba(245,158,11,0.15)'];
            $itemTextColors = ['var(--neon-purple-lt)','var(--neon-cyan-lt)','#6ee7b7','var(--neon-pink-lt)','#fcd34d'];
            foreach ($sessions as $si => $s):
                $ci = $si % count($itemColors);
                $isActive = ($currentSessionId == $s['id']);
            ?>
            <a href="chat.php?session=<?php echo $s['id']; ?>" class="chat-item <?php echo $isActive ? 'active' : ''; ?>">
                <div class="chat-item-icon" style="background:<?php echo $itemColors[$ci]; ?>;color:<?php echo $itemTextColors[$ci]; ?>;">
                    <i class="fas fa-comment-dots"></i>
                </div>
                <div style="flex:1;min-width:0;">
                    <div class="chat-item-title"><?php echo htmlspecialchars($s['title']); ?></div>
                    <div class="chat-item-time"><?php echo date('M j, g:i A', strtotime($s['created_at'])); ?></div>
                </div>
                <?php if ($isActive): ?>
                <div style="width:6px;height:6px;border-radius:50%;background:var(--neon-green);box-shadow:0 0 8px var(--neon-green);flex-shrink:0;"></div>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div style="padding:0.75rem 1rem;border-top:1px solid var(--border);">
            <a href="dashboard.php" class="btn btn-ghost btn-full btn-sm" style="border-radius:10px;"><i class="fas fa-arrow-left"></i> Dashboard</a>
        </div>
    </div>

    <!-- ═══ MAIN CHAT ═══ -->
    <div class="chat-main">
        <?php if ($currentSessionId && $currentSession): ?>
        <!-- Chat Header -->
        <div class="chat-header">
            <div class="chat-header-info">
                <button class="btn btn-ghost btn-sm btn-icon" id="mobileSidebarBtn" style="display:none;"><i class="fas fa-bars"></i></button>
                <div class="chat-header-avatar"><i class="fas fa-robot"></i></div>
                <div>
                    <div style="font-weight:700;font-size:0.9375rem;"><?php echo htmlspecialchars($currentSession['title']); ?></div>
                    <div style="font-size:0.75rem;color:var(--text-muted);display:flex;align-items:center;gap:0.35rem;">
                        <span style="width:6px;height:6px;border-radius:50%;background:var(--neon-green);display:inline-block;"></span>
                        AI Online
                        <?php if (!empty($currentSession['category_name'])): ?>
                         · <?php echo htmlspecialchars($currentSession['category_name']); ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div style="display:flex;gap:0.5rem;">
                <button class="btn btn-ghost btn-sm btn-icon" onclick="clearChat()" title="Clear messages"><i class="fas fa-broom"></i></button>
            </div>
        </div>

        <!-- Messages Area -->
        <div class="messages-wrap" id="messagesWrap">
            <!-- AI Welcome -->
            <div class="msg-row ai">
                <div class="msg-avatar"><i class="fas fa-robot"></i></div>
                <div>
                    <div class="msg-bubble">
                        👋 Hi <strong><?php echo htmlspecialchars($userName); ?></strong>! I'm your AI study tutor. Ask me anything about your subjects — I'll explain step by step. What would you like to study today?
                    </div>
                    <div class="msg-time">AI Tutor</div>
                </div>
            </div>

            <?php foreach ($messages as $msg):
                $isUser = ($msg['role'] === 'user');
            ?>
            <div class="msg-row <?php echo $isUser ? 'user' : 'ai'; ?>">
                <div class="msg-avatar">
                    <?php echo $isUser ? strtoupper(substr($userName,0,1)) : '<i class="fas fa-robot"></i>'; ?>
                </div>
                <div>
                    <div class="msg-bubble"><?php echo nl2br(htmlspecialchars($msg['content'])); ?></div>
                    <div class="msg-time"><?php echo $isUser ? 'You' : 'AI'; ?> · <?php echo date('g:i A', strtotime($msg['created_at'])); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Input Bar -->
        <div class="chat-input-bar">
            <form id="chatForm" autocomplete="off">
                <div class="chat-input-wrap">
                    <textarea id="chatInput" class="chat-textarea" placeholder="Ask anything... e.g. 'Explain photosynthesis step by step'" rows="1"></textarea>
                    <button type="submit" class="chat-send-btn" id="sendBtn" title="Send message">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </form>
            <div class="suggestions" id="suggestions">
                <?php
                $chips = ['Explain Newton\'s Laws','What is mitosis?','Solve: 2x + 5 = 15','Define democracy','Chemical bonding basics'];
                foreach ($chips as $ch): ?>
                <span class="suggest-chip" onclick="useSuggestion(this)"><?php echo $ch; ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <?php else: ?>
        <!-- Welcome Screen -->
        <div class="chat-welcome">
            <div class="welcome-inner">
                <span class="welcome-icon">🤖</span>
                <h2>Start a conversation</h2>
                <p>Create a new chat session to begin asking questions. The AI will explain concepts step by step with detailed answers.</p>
                <button class="btn btn-primary btn-lg" id="welcomeNewChat" style="border-radius:100px;padding:0.85rem 2.5rem;">
                    <i class="fas fa-plus"></i> New Conversation
                </button>
                <div class="suggestions" style="justify-content:center;margin-top:2rem;">
                    <span class="suggest-chip">📚 Physics</span>
                    <span class="suggest-chip">🧪 Chemistry</span>
                    <span class="suggest-chip">🧬 Biology</span>
                    <span class="suggest-chip">📐 Maths</span>
                    <span class="suggest-chip">📖 History</span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- New Chat Modal -->
<div class="modal-overlay" id="newChatModal">
    <div class="modal" style="max-width:420px;">
        <div class="modal-header">
            <h3><i class="fas fa-comment-medical" style="color:var(--neon-purple-lt);margin-right:0.5rem;"></i>New Chat</h3>
            <button class="btn btn-ghost btn-sm btn-icon" onclick="closeMod('newChatModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="chat_api.php" id="newChatForm">
            <input type="hidden" name="action" value="create_session">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-heading"></i>Chat Title *</label>
                    <input type="text" name="title" class="form-control" placeholder='e.g. "Physics Doubts" or "NEET Prep Chat"' required>
                </div>
                <div class="form-group">
                    <label class="form-label"><i class="fas fa-tags"></i>Category (optional)</label>
                    <select name="category_id" class="form-control">
                        <option value="">General Chat</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeMod('newChatModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Start Chat</button>
            </div>
        </form>
    </div>
</div>

<script>
/* ═══ CHAT JS ═══ */
const sessionId = <?php echo $currentSessionId ?: 0; ?>;
const userName = <?php echo json_encode($userName); ?>;
const messagesWrap = document.getElementById('messagesWrap');

// ── Modal ──
function openMod(id) { document.getElementById(id).classList.add('open'); }
function closeMod(id) { document.getElementById(id).classList.remove('open'); }
document.getElementById('newChatBtn').onclick = () => openMod('newChatModal');
document.getElementById('welcomeNewChat')?.addEventListener('click', () => openMod('newChatModal'));

// ── Auto-resize textarea ──
const chatInput = document.getElementById('chatInput');
if (chatInput) {
    chatInput.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    });
    chatInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            document.getElementById('chatForm').dispatchEvent(new Event('submit'));
        }
    });
}

// ── Scroll to bottom ──
function scrollBottom() {
    if (messagesWrap) messagesWrap.scrollTop = messagesWrap.scrollHeight;
}
scrollBottom();

// ── Suggestion chips ──
function useSuggestion(el) {
    if (!chatInput) return;
    chatInput.value = el.textContent;
    chatInput.focus();
    chatInput.dispatchEvent(new Event('input'));
    document.getElementById('suggestions').style.display = 'none';
}

// ── Send message ──
if (sessionId && document.getElementById('chatForm')) {
    document.getElementById('chatForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const msg = chatInput.value.trim();
        if (!msg) return;

        // Hide suggestions
        const sug = document.getElementById('suggestions');
        if (sug) sug.style.display = 'none';

        // Add user bubble
        addMessage('user', msg);
        chatInput.value = '';
        chatInput.style.height = 'auto';
        const sendBtn = document.getElementById('sendBtn');
        sendBtn.disabled = true;

        // Add typing indicator
        const typingId = addTypingIndicator();

        try {
            const resp = await fetch('chat_api.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=send_message&session_id=${sessionId}&content=${encodeURIComponent(msg)}`
            });
            const data = await resp.json();
            removeTypingIndicator(typingId);

            const aiText = data.response || data.error || 'Sorry, something went wrong.';
            addMessage('ai', aiText);
        } catch (err) {
            removeTypingIndicator(typingId);
            addMessage('ai', '⚠️ Network error. Please try again.');
        }

        sendBtn.disabled = false;
        chatInput.focus();
    });
}

function addMessage(role, text) {
    const row = document.createElement('div');
    row.className = `msg-row ${role}`;
    const avatarContent = role === 'user'
        ? userName.charAt(0).toUpperCase()
        : '<i class="fas fa-robot"></i>';
    const label = role === 'user' ? 'You' : 'AI';
    const now = new Date().toLocaleTimeString('en-US', {hour:'numeric',minute:'2-digit'});

    // Sanitize and format
    const safe = text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    const formatted = safe.replace(/\n/g, '<br>');

    row.innerHTML = `
        <div class="msg-avatar">${avatarContent}</div>
        <div>
            <div class="msg-bubble">${formatted}</div>
            <div class="msg-time">${label} · ${now}</div>
        </div>
    `;
    messagesWrap.appendChild(row);
    scrollBottom();
}

function addTypingIndicator() {
    const id = 'typing-' + Date.now();
    const row = document.createElement('div');
    row.className = 'msg-row ai';
    row.id = id;
    row.innerHTML = `
        <div class="msg-avatar"><i class="fas fa-robot"></i></div>
        <div>
            <div class="msg-bubble typing-indicator">
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
            </div>
            <div class="msg-time">AI is thinking...</div>
        </div>
    `;
    messagesWrap.appendChild(row);
    scrollBottom();
    return id;
}

function removeTypingIndicator(id) {
    const el = document.getElementById(id);
    if (el) el.remove();
}

function clearChat() {
    if (!confirm('Clear all messages in this view? (This only clears the display)')) return;
    const rows = messagesWrap.querySelectorAll('.msg-row');
    rows.forEach((r, i) => { if (i > 0) r.remove(); }); // Keep welcome msg
}

// ── Mobile sidebar toggle ──
const mobileSidebarBtn = document.getElementById('mobileSidebarBtn');
if (mobileSidebarBtn) {
    if (window.innerWidth <= 768) mobileSidebarBtn.style.display = 'inline-flex';
    mobileSidebarBtn.onclick = () => document.getElementById('chatSidebar').classList.toggle('open');
}
</script>
</body>
</html>
