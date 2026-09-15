<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Get user profile
$stmt = $conn->prepare("SELECT u.*, up.points, up.level, up.streak_days, up.badges FROM users u LEFT JOIN user_points up ON u.id = up.user_id WHERE u.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();

$total_q_stmt = $conn->prepare("SELECT COUNT(*) as c FROM questions WHERE user_id = ?");
$total_q_stmt->bind_param("i", $user_id);
$total_q_stmt->execute();
$total_q = $total_q_stmt->get_result()->fetch_assoc()['c'];

$bookmark_count = getBookmarkCount($user_id);

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_profile') {
        $name  = sanitizeInput($_POST['name']);
        $phone = sanitizeInput($_POST['phone']);
        if (empty($name)) {
            $error = 'Name cannot be empty';
        } else {
            $upStmt = $conn->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
            $upStmt->bind_param("ssi", $name, $phone, $user_id);
            if ($upStmt->execute()) {
                $_SESSION['name'] = $name;
                $success = 'Profile updated successfully!';
                $profile['name'] = $name;
                $profile['phone'] = $phone;
            } else {
                $error = 'Failed to update profile.';
            }
        }
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'];
        $new     = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        $pwStmt  = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $pwStmt->bind_param("i", $user_id);
        $pwStmt->execute();
        $pwHash = $pwStmt->get_result()->fetch_assoc()['password'];
        if (!verifyPassword($current, $pwHash)) {
            $error = 'Current password is incorrect';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters';
        } elseif ($new !== $confirm) {
            $error = 'Passwords do not match';
        } else {
            $newHash = hashPassword($new);
            $updPw = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $updPw->bind_param("si", $newHash, $user_id);
            if ($updPw->execute()) {
                $success = 'Password changed successfully!';
            } else {
                $error = 'Failed to change password.';
            }
        }
    }
}

$pageTitle = 'Profile — AI Learning Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include '../includes/head.php'; ?></head>
<body>
<?php include '../includes/student_nav.php'; ?>

<div class="container main-content">
    <div class="page-header">
        <div>
            <div class="breadcrumb"><a href="dashboard.php">Home</a><i class="fas fa-chevron-right"></i> Profile</div>
            <h1>My <span>Profile</span></h1>
        </div>
    </div>

    <?php if ($success): ?><div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:300px 1fr;gap:2rem;">
        <!-- Left: Stats Card -->
        <div>
            <div class="card text-center mb-3 animate-slideUp">
                <div class="card-body">
                    <!-- Avatar -->
                    <div style="width:80px;height:80px;border-radius:50%;background:var(--grad-purple);display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:800;margin:0 auto 1rem;box-shadow:0 0 30px rgba(124,58,237,0.5);border:3px solid rgba(124,58,237,0.4);">
                        <?php echo strtoupper(substr($profile['name'],0,1)); ?>
                    </div>
                    <h2 style="font-size:1.25rem;margin-bottom:0.25rem;"><?php echo htmlspecialchars($profile['name']); ?></h2>
                    <p style="color:var(--text-muted);font-size:0.875rem;"><?php echo htmlspecialchars($profile['email']); ?></p>
                    <div style="margin:1rem 0;"><span class="badge badge-purple">Student</span></div>
                    <div class="separator"></div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">
                        <div style="background:rgba(124,58,237,0.1);border-radius:var(--radius-md);padding:0.75rem;">
                            <div style="font-size:1.25rem;font-weight:800;color:var(--neon-purple-lt);"><?php echo number_format($profile['points'] ?? 0); ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted);">Points</div>
                        </div>
                        <div style="background:rgba(6,182,212,0.1);border-radius:var(--radius-md);padding:0.75rem;">
                            <div style="font-size:1.25rem;font-weight:800;color:var(--neon-cyan-lt);"><?php echo $profile['level'] ?? 1; ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted);">Level</div>
                        </div>
                        <div style="background:rgba(249,115,22,0.1);border-radius:var(--radius-md);padding:0.75rem;">
                            <div style="font-size:1.25rem;font-weight:800;color:var(--neon-orange);"><?php echo $profile['streak_days'] ?? 0; ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted);">Streak</div>
                        </div>
                        <div style="background:rgba(16,185,129,0.1);border-radius:var(--radius-md);padding:0.75rem;">
                            <div style="font-size:1.25rem;font-weight:800;color:#6ee7b7;"><?php echo $total_q; ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted);">Questions</div>
                        </div>
                    </div>
                    <div class="separator"></div>
                    <div style="text-align:left;font-size:0.8125rem;color:var(--text-muted);">
                        <div style="margin-bottom:0.4rem;"><i class="fas fa-phone" style="width:16px;color:var(--neon-purple-lt);"></i> <?php echo $profile['phone'] ?: 'Not set'; ?></div>
                        <div><i class="fas fa-calendar" style="width:16px;color:var(--neon-purple-lt);"></i> Joined <?php echo date('M Y', strtotime($profile['created_at'])); ?></div>
                    </div>
                </div>
            </div>

            <!-- Bookmarks Card -->
            <div class="card animate-slideUp delay-1">
                <div class="card-body text-center">
                    <i class="fas fa-bookmark" style="font-size:2rem;color:var(--neon-pink-lt);margin-bottom:0.5rem;"></i>
                    <div style="font-size:1.5rem;font-weight:800;color:var(--neon-pink-lt);"><?php echo $bookmark_count; ?></div>
                    <div style="font-size:0.875rem;color:var(--text-muted);margin-bottom:0.75rem;">Saved Questions</div>
                    <a href="bookmarks.php" class="btn btn-pink btn-sm btn-full"><i class="fas fa-eye"></i> View Bookmarks</a>
                </div>
            </div>
        </div>

        <!-- Right: Forms -->
        <div>
            <!-- Tabs -->
            <div class="tabs mb-3">
                <button class="tab active" onclick="switchTab('profile',this)"><i class="fas fa-user"></i> Edit Profile</button>
                <button class="tab" onclick="switchTab('password',this)"><i class="fas fa-lock"></i> Change Password</button>
                <button class="tab" onclick="switchTab('stats',this)"><i class="fas fa-chart-bar"></i> Activity</button>
            </div>

            <!-- Profile Tab -->
            <div id="tab-profile" class="tab-content active">
                <div class="card animate-slideUp">
                    <div class="card-header"><h3><i class="fas fa-edit" style="color:var(--neon-purple-lt);margin-right:0.5rem;"></i>Edit Profile</h3></div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="grid-2">
                                <div class="form-group">
                                    <label class="form-label"><i class="fas fa-user"></i>Full Name</label>
                                    <div class="form-control-icon">
                                        <i class="fas fa-user form-icon"></i>
                                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($profile['name']); ?>" required>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label"><i class="fas fa-envelope"></i>Email</label>
                                    <div class="form-control-icon">
                                        <i class="fas fa-envelope form-icon"></i>
                                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($profile['email']); ?>" disabled style="opacity:0.6;">
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fas fa-phone"></i>Phone Number</label>
                                <div class="form-control-icon">
                                    <i class="fas fa-phone form-icon"></i>
                                    <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($profile['phone'] ?? ''); ?>" placeholder="+91 9999999999">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Password Tab -->
            <div id="tab-password" class="tab-content">
                <div class="card animate-slideUp">
                    <div class="card-header"><h3><i class="fas fa-lock" style="color:var(--neon-cyan-lt);margin-right:0.5rem;"></i>Change Password</h3></div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="change_password">
                            <div class="form-group">
                                <label class="form-label"><i class="fas fa-key"></i>Current Password</label>
                                <div class="form-control-icon">
                                    <i class="fas fa-key form-icon"></i>
                                    <input type="password" name="current_password" class="form-control" required placeholder="Your current password">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fas fa-lock"></i>New Password</label>
                                <div class="form-control-icon">
                                    <i class="fas fa-lock form-icon"></i>
                                    <input type="password" name="new_password" class="form-control" required placeholder="Min. 6 characters">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label"><i class="fas fa-check"></i>Confirm New Password</label>
                                <div class="form-control-icon">
                                    <i class="fas fa-check form-icon"></i>
                                    <input type="password" name="confirm_password" class="form-control" required placeholder="Re-enter new password">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-cyan"><i class="fas fa-shield-alt"></i> Update Password</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Stats Tab -->
            <div id="tab-stats" class="tab-content">
                <div class="card animate-slideUp">
                    <div class="card-header"><h3><i class="fas fa-chart-bar" style="color:var(--neon-green);margin-right:0.5rem;"></i>Activity Summary</h3></div>
                    <div class="card-body">
                        <div class="grid-3">
                            <div style="text-align:center;padding:1.25rem;background:rgba(124,58,237,0.08);border-radius:var(--radius-md);border:1px solid rgba(124,58,237,0.15);">
                                <i class="fas fa-question-circle" style="font-size:1.75rem;color:var(--neon-purple-lt);margin-bottom:0.5rem;"></i>
                                <div style="font-size:1.5rem;font-weight:800;"><?php echo $total_q; ?></div>
                                <div style="font-size:0.8rem;color:var(--text-muted);">Questions Asked</div>
                            </div>
                            <div style="text-align:center;padding:1.25rem;background:rgba(16,185,129,0.08);border-radius:var(--radius-md);border:1px solid rgba(16,185,129,0.15);">
                                <i class="fas fa-bookmark" style="font-size:1.75rem;color:#6ee7b7;margin-bottom:0.5rem;"></i>
                                <div style="font-size:1.5rem;font-weight:800;"><?php echo $bookmark_count; ?></div>
                                <div style="font-size:0.8rem;color:var(--text-muted);">Bookmarks</div>
                            </div>
                            <div style="text-align:center;padding:1.25rem;background:rgba(245,158,11,0.08);border-radius:var(--radius-md);border:1px solid rgba(245,158,11,0.15);">
                                <i class="fas fa-fire" style="font-size:1.75rem;color:#fcd34d;margin-bottom:0.5rem;"></i>
                                <div style="font-size:1.5rem;font-weight:800;"><?php echo $profile['streak_days'] ?? 0; ?></div>
                                <div style="font-size:0.8rem;color:var(--text-muted);">Day Streak</div>
                            </div>
                        </div>
                        <div class="separator"></div>
                        <div style="text-align:center;padding:1rem;">
                            <a href="my_analytics.php" class="btn btn-green"><i class="fas fa-chart-line"></i> View Full Analytics</a>
                            <a href="history.php" class="btn btn-outline" style="margin-left:0.5rem;"><i class="fas fa-history"></i> View History</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
function switchTab(id, btn) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + id).classList.add('active');
    btn.classList.add('active');
}
</script>
</body>
</html>