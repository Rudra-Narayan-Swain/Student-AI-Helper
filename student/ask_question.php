<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

$user_id   = $_SESSION['user_id'];
$categories = getCategories();

// Load subjects if category chosen
$selectedCat = intval($_GET['category'] ?? 0);
$subjects = $selectedCat ? getSubjectsByCategory($selectedCat) : [];

$errors = []; $success = false; $questionId = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catId    = intval($_POST['category_id']);
    $subId    = intval($_POST['subject_id']);
    $qText    = trim($_POST['question_text'] ?? '');
    $selectedCat = $catId;

    if (!$catId)  $errors[] = "Please select a category";
    if (!$subId)  $errors[] = "Please select a subject";
    if (empty($qText)) $errors[] = "Please enter your question";
    if (strlen($qText) < 10) $errors[] = "Question is too short (min 10 characters)";

    $imageFile = null;
    if (isset($_FILES['question_image']) && $_FILES['question_image']['size'] > 0) {
        $allowedTypes = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($_FILES['question_image']['type'], $allowedTypes)) {
            $errors[] = "Invalid image type. Use JPG, PNG, GIF, or WebP.";
        } elseif ($_FILES['question_image']['size'] > 5*1024*1024) {
            $errors[] = "Image too large (max 5MB)";
        } else {
            $uploadDir = '../uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $imgName = uniqid() . '_' . basename($_FILES['question_image']['name']);
            if (move_uploaded_file($_FILES['question_image']['tmp_name'], $uploadDir . $imgName)) {
                $imageFile = $imgName;
            }
        }
    }

    if (empty($errors)) {
        $questionId = saveQuestion($user_id, $catId, $subId, $qText, $imageFile);
        if ($questionId) {
            awardPoints($user_id, POINTS_ASK_QUESTION, 'question_asked');

            // Get AI settings & call AI (wrapped in try-catch so save still works if AI fails)
            try {
                $settings = getAISettings();
                if ($settings) {
                    $aiResult = callAI($qText, $settings);
                    $aiRespJson = json_encode($aiResult);
                    $upStmt = $conn->prepare("UPDATE questions SET ai_response = ? WHERE id = ?");
                    $upStmt->bind_param("si", $aiRespJson, $questionId);
                    $upStmt->execute();
                }
            } catch (Exception $e) {
                // AI failed but question is saved — view_answer.php will offer retry
                error_log("AI call failed for question $questionId: " . $e->getMessage());
            }

            header("Location: view_answer.php?id=$questionId");
            exit();
        } else {
            $errors[] = "Failed to save question. Please try again.";
        }
    }
}

$pageTitle = 'Ask Question — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?></head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="container main-content" style="max-width:800px;margin:0 auto;">
    <div class="page-header">
        <div>
            <div class="breadcrumb"><a href="dashboard.php">Home</a><i class="fas fa-chevron-right"></i> Ask AI</div>
            <h1>Ask <span>AI Tutor</span></h1>
        </div>
        <div class="badge badge-purple" style="font-size:0.875rem;padding:0.5rem 1rem;">
            <i class="fas fa-robot"></i> AI Powered
        </div>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert-error mb-3">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo implode('<br>', $errors); ?>
    </div>
    <?php endif; ?>

    <!-- Tips Card -->
    <div class="card mb-3" style="background:rgba(6,182,212,0.07);border-color:rgba(6,182,212,0.2);">
        <div class="card-body" style="padding:1rem 1.5rem;">
            <div style="display:flex;align-items:flex-start;gap:0.75rem;">
                <span style="font-size:1.5rem;">💡</span>
                <div>
                    <div style="font-weight:700;color:var(--neon-cyan-lt);margin-bottom:0.25rem;">Tips for better answers</div>
                    <div style="font-size:0.8125rem;color:var(--text-muted);display:flex;gap:1rem;flex-wrap:wrap;">
                        <span><i class="fas fa-check" style="color:var(--neon-green);"></i> Be specific and clear</span>
                        <span><i class="fas fa-check" style="color:var(--neon-green);"></i> Include context</span>
                        <span><i class="fas fa-check" style="color:var(--neon-green);"></i> Mention the topic/chapter</span>
                        <span><i class="fas fa-check" style="color:var(--neon-green);"></i> Upload an image if needed</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ask Form -->
    <div class="card card-glow animate-slideUp">
        <div class="card-header">
            <h3><i class="fas fa-graduation-cap" style="color:var(--neon-purple-lt);margin-right:0.5rem;"></i>Your Question</h3>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data" id="askForm">
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-tags"></i>Category *</label>
                        <select name="category_id" id="category_id" class="form-control" required>
                            <option value="">Choose category...</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($selectedCat == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="fas fa-book"></i>Subject *</label>
                        <select name="subject_id" id="subject_id" class="form-control" required>
                            <option value="">Choose subject...</option>
                            <?php foreach ($subjects as $sub): ?>
                            <option value="<?php echo $sub['id']; ?>" <?php echo (isset($_POST['subject_id']) && $_POST['subject_id'] == $sub['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($sub['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fas fa-question-circle"></i>Your Question *</label>
                    <div style="position:relative;">
                        <textarea name="question_text" id="question_text" class="form-control"
                            placeholder="Type your question here in detail... e.g. 'Can you explain Newton's second law of motion with a real-life example?'"
                            required style="min-height:160px;padding-bottom:2.5rem;"><?php echo isset($_POST['question_text']) ? htmlspecialchars($_POST['question_text']) : ''; ?></textarea>
                        <div style="position:absolute;bottom:0.75rem;right:1rem;font-size:0.75rem;color:var(--text-muted);" id="charCount">0 / 2000</div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label"><i class="fas fa-image"></i>Upload Image (optional)</label>
                    <div id="dropzone" style="border:2px dashed var(--border);border-radius:var(--radius-md);padding:2rem;text-align:center;cursor:pointer;transition:all var(--transition);" onclick="document.getElementById('imageInput').click()">
                        <i class="fas fa-cloud-upload-alt" style="font-size:2rem;color:var(--text-muted);margin-bottom:0.5rem;"></i>
                        <p style="color:var(--text-muted);font-size:0.875rem;">Click to upload or drag & drop<br><span style="font-size:0.75rem;">JPG, PNG, GIF, WebP — Max 5MB</span></p>
                        <div id="imagePreview"></div>
                    </div>
                    <input type="file" name="question_image" id="imageInput" accept="image/*" style="display:none;" onchange="previewImage(event)">
                </div>

                <button type="submit" class="btn btn-primary btn-full btn-lg" id="submitBtn">
                    <i class="fas fa-paper-plane"></i> Ask AI Tutor &mdash; Get Instant Answer
                </button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
// Category → Subject loader
document.getElementById('category_id').addEventListener('change', function() {
    const catId = this.value;
    const subSel = document.getElementById('subject_id');
    subSel.innerHTML = '<option value="">Loading...</option>';
    if (!catId) { subSel.innerHTML = '<option value="">Choose subject...</option>'; return; }
    fetch('get_subjects.php?category_id=' + catId)
        .then(r => r.json())
        .then(data => {
            subSel.innerHTML = '<option value="">Choose subject...</option>';
            data.forEach(s => {
                const o = document.createElement('option');
                o.value = s.id; o.textContent = s.name;
                subSel.appendChild(o);
            });
        });
});

// Char counter
const ta = document.getElementById('question_text');
const cc = document.getElementById('charCount');
ta.addEventListener('input', function() {
    cc.textContent = this.value.length + ' / 2000';
    if (this.value.length > 1800) cc.style.color = 'var(--neon-pink)';
    else cc.style.color = 'var(--text-muted)';
});

// Drag & drop styling
const dz = document.getElementById('dropzone');
dz.addEventListener('dragover', e => { e.preventDefault(); dz.style.borderColor='var(--neon-purple)'; dz.style.background='rgba(124,58,237,0.07)'; });
dz.addEventListener('dragleave', () => { dz.style.borderColor='var(--border)'; dz.style.background=''; });
dz.addEventListener('drop', e => {
    e.preventDefault();
    dz.style.borderColor='var(--border)'; dz.style.background='';
    const file = e.dataTransfer.files[0];
    if (file && file.type.startsWith('image/')) {
        document.getElementById('imageInput').files = e.dataTransfer.files;
        showPreview(file);
    }
});

function previewImage(e) { showPreview(e.target.files[0]); }
function showPreview(file) {
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(ev) {
        document.getElementById('imagePreview').innerHTML =
            '<img src="'+ev.target.result+'" style="max-height:150px;border-radius:8px;margin-top:0.75rem;">';
    };
    reader.readAsDataURL(file);
}

document.getElementById('askForm').addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<i class="fas fa-circle-notch animate-spin"></i> Getting Answer from AI...';
    btn.disabled = true;
});
</script>
</body>
</html>