<?php
$page_title = "Admin Panel - KasiConnect";
include 'header.php';

// Auth Guard for Admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    // If not admin, redirect to normal dashboard or login
    header('Location: dashboard.php');
    exit;
}

// Process Deletions
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'delete_user' && isset($_GET['uid'])) {
        $uid = intval($_GET['uid']);
        if ($pdo && !isset($_SESSION['is_mock_user'])) {
            try {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$uid]);
                header('Location: admin_dashboard.php?user_deleted=1');
                exit;
            } catch (PDOException $e) {}
        } else {
            unset($_SESSION['mock_users'][$uid]);
            // Also clean up their skills
            foreach ($_SESSION['mock_skills'] as $k => $v) {
                if ($v['user_id'] == $uid) unset($_SESSION['mock_skills'][$k]);
            }
            header('Location: admin_dashboard.php?user_deleted=1');
            exit;
        }
    } elseif ($_GET['action'] === 'delete_skill' && isset($_GET['skill_id'])) {
        $sid = intval($_GET['skill_id']);
        if ($pdo && !isset($_SESSION['is_mock_user'])) {
            try {
                $stmt = $pdo->prepare("DELETE FROM skills WHERE id = ?");
                $stmt->execute([$sid]);
                header('Location: admin_dashboard.php?skill_deleted=1');
                exit;
            } catch (PDOException $e) {}
        } else {
            unset($_SESSION['mock_skills'][$sid]);
            header('Location: admin_dashboard.php?skill_deleted=1');
            exit;
        }
    }
}

// Fetch all users
$all_users = [];
if ($pdo && !isset($_SESSION['is_mock_user'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM users ORDER BY created_at DESC");
        $stmt->execute();
        $all_users = $stmt->fetchAll();
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}
if (!$pdo || isset($_SESSION['is_mock_user']) || !empty($db_error) || empty($all_users)) {
    // Mock Mode Fetch
    $all_users = array_values($_SESSION['mock_users']);
}

// Fetch all skills
$all_skills = [];
if ($pdo && !isset($_SESSION['is_mock_user'])) {
    try {
        $stmt = $pdo->prepare("SELECT s.*, u.name as owner_name FROM skills s JOIN users u ON s.user_id = u.id ORDER BY s.created_at DESC");
        $stmt->execute();
        $all_skills = $stmt->fetchAll();
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}
if (!$pdo || isset($_SESSION['is_mock_user']) || !empty($db_error) || empty($all_skills)) {
    // Mock Mode Fetch
    $all_skills = array_values($_SESSION['mock_skills']);
}
?>

<div class="container dashboard-container">
    <header class="dashboard-header" style="background: linear-gradient(135deg, var(--clr-primary), #6366f1);">
        <div class="user-profile-summary">
            <div>
                <h1 class="profile-name" style="color: white;">Admin Panel</h1>
                <div class="profile-meta" style="color: rgba(255, 255, 255, 0.9);">
                    <span>Platform Overview & Moderation</span>
                </div>
            </div>
        </div>
    </header>

    <?php if (isset($_GET['user_deleted']) || isset($_GET['skill_deleted'])): ?>
        <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #ef4444; padding: 16px 24px; border-radius: var(--border-radius-md); font-weight: 600; font-size: 0.95rem; margin-bottom: 30px; display: flex; align-items: center; justify-content: space-between;">
            <span>🗑️ Item successfully deleted.</span>
            <button onclick="this.parentElement.style.display='none'" style="background: transparent; color: inherit; font-size: 1.2rem; cursor: pointer;">&times;</button>
        </div>
    <?php endif; ?>

    <div class="dashboard-grid">
        <!-- Users Section -->
        <section class="dashboard-section" style="grid-column: 1 / -1;">
            <h2 class="dashboard-section-title">
                Registered Users
                <span style="background: rgba(16, 185, 129, 0.1); color: var(--clr-secondary); font-size: 0.8rem; padding: 4px 10px; border-radius: 20px; font-weight: 700;"><?php echo count($all_users); ?></span>
            </h2>
            
            <div style="overflow-x: auto; margin-top: 10px;">
                <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; text-align: left;">
                            <th style="padding: 12px 16px; font-weight: 600; color: #475569;">ID</th>
                            <th style="padding: 12px 16px; font-weight: 600; color: #475569;">Name</th>
                            <th style="padding: 12px 16px; font-weight: 600; color: #475569;">Email</th>
                            <th style="padding: 12px 16px; font-weight: 600; color: #475569;">Role</th>
                            <th style="padding: 12px 16px; font-weight: 600; color: #475569;">Location</th>
                            <th style="padding: 12px 16px; font-weight: 600; color: #475569; text-align: center;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_users as $user): ?>
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="padding: 12px 16px; color: #64748b;">#<?php echo htmlspecialchars($user['id']); ?></td>
                                <td style="padding: 12px 16px; font-weight: 500;"><?php echo htmlspecialchars($user['name']); ?></td>
                                <td style="padding: 12px 16px;"><?php echo htmlspecialchars($user['email']); ?></td>
                                <td style="padding: 12px 16px; text-transform: capitalize;">
                                    <?php 
                                        $u_role = isset($user['role']) ? $user['role'] : 'buyer';
                                        $role_color = $u_role === 'admin' ? 'var(--clr-primary)' : ($u_role === 'seller' ? 'var(--clr-secondary)' : '#64748b');
                                    ?>
                                    <span style="color: <?php echo $role_color; ?>; font-weight: bold;"><?php echo htmlspecialchars($u_role); ?></span>
                                </td>
                                <td style="padding: 12px 16px;"><?php echo htmlspecialchars($user['township']); ?></td>
                                <td style="padding: 12px 16px; text-align: center;">
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <a href="admin_dashboard.php?action=delete_user&uid=<?php echo $user['id']; ?>" style="color: #ef4444; font-size: 0.85rem; font-weight: 600;" onclick="return confirm('Delete this user and all their skills completely?');">Delete</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Skills Section -->
        <section class="dashboard-section" style="grid-column: 1 / -1;">
            <h2 class="dashboard-section-title">
                All Skills Listed
                <span style="background: rgba(245, 166, 35, 0.1); color: #f5a623; font-size: 0.8rem; padding: 4px 10px; border-radius: 20px; font-weight: 700;"><?php echo count($all_skills); ?></span>
            </h2>

            <div class="listings-grid">
                <?php foreach ($all_skills as $skill): ?>
                    <div class="skill-card">
                        <div class="skill-card-body" style="padding-bottom: 24px;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                                <span class="skill-tag"><?php echo htmlspecialchars($skill['category']); ?></span>
                                <span style="font-size: 0.8rem; color: var(--clr-text-muted);">ID: <?php echo htmlspecialchars($skill['id']); ?></span>
                            </div>
                            <h3 class="skill-title"><?php echo htmlspecialchars($skill['title']); ?></h3>
                            <div style="font-size: 0.85rem; color: var(--clr-primary); font-weight: 600; margin-bottom: 12px;">
                                By: <?php echo htmlspecialchars($skill['owner_name']); ?>
                            </div>
                            <p class="skill-description" style="max-height: 60px; overflow: hidden;"><?php echo htmlspecialchars($skill['description']); ?></p>
                            
                            <div class="trade-exchange-box" style="margin-bottom: 0;">
                                <div class="trade-exchange-title">
                                    <span>Trading For:</span>
                                </div>
                                <div class="trade-exchange-desc"><?php echo htmlspecialchars($skill['trade_for']); ?></div>
                            </div>
                            <div style="margin-top: 15px; text-align: right;">
                                <a href="admin_dashboard.php?action=delete_skill&skill_id=<?php echo $skill['id']; ?>" class="btn btn--secondary btn-sm" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.2);" onclick="return confirm('Delete this listing as Admin?');">Delete Skill</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</div>

<?php include 'footer.php'; ?>
