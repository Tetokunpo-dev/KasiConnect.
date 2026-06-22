<?php
$page_title = "My Dashboard - KasiConnect";
include 'header.php';

// Auth Guard
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$success_msg = '';

// Check for status parameters
if (isset($_GET['posted'])) {
    $success_msg = "🎉 Your skill listing has been posted successfully!";
} elseif (isset($_GET['request_sent'])) {
    $success_msg = "✉️ Your trade proposal has been sent to the listing owner! They will contact you shortly.";
} elseif (isset($_GET['status_updated'])) {
    $success_msg = "✔️ Trade request status has been updated.";
} elseif (isset($_GET['skill_deleted'])) {
    $success_msg = "🗑️ Your skill listing has been removed.";
}

// 1. Process Actions (Accept / Decline)
if (isset($_GET['action']) && isset($_GET['req_id'])) {
    $action = $_GET['action'];
    $req_id = intval($_GET['req_id']);
    
    if ($action === 'accept' || $action === 'decline') {
        $new_status = ($action === 'accept') ? 'accepted' : 'declined';
        
        if ($pdo && !isset($_SESSION['is_mock_user'])) {
            // Verify ownership of the skill for the request before updating
            try {
                $stmt = $pdo->prepare("SELECT tr.id 
                                       FROM trade_requests tr
                                       JOIN skills s ON tr.skill_id = s.id
                                       WHERE tr.id = ? AND s.user_id = ?");
                $stmt->execute([$req_id, $user_id]);
                if ($stmt->fetch()) {
                    // Authorized to update
                    $update_stmt = $pdo->prepare("UPDATE trade_requests SET status = ? WHERE id = ?");
                    $update_stmt->execute([$new_status, $req_id]);
                    header('Location: dashboard.php?status_updated=1');
                    exit;
                }
            } catch (PDOException $e) {
                $db_error = $e->getMessage();
            }
        } else {
            // Mock Mode Action Update
            if (isset($_SESSION['mock_requests'][$req_id])) {
                $req = $_SESSION['mock_requests'][$req_id];
                // Resolve skill owner
                $skill_id = $req['skill_id'];
                if (isset($_SESSION['mock_skills'][$skill_id]) && $_SESSION['mock_skills'][$skill_id]['user_id'] == $user_id) {
                    $_SESSION['mock_requests'][$req_id]['status'] = $new_status;
                    header('Location: dashboard.php?status_updated=1');
                    exit;
                }
            }
        }
    }
}

// 1.5 Process Skill Deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete_skill' && isset($_GET['skill_id'])) {
    $skill_to_delete = intval($_GET['skill_id']);
    if ($pdo && !isset($_SESSION['is_mock_user'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM skills WHERE id = ? AND user_id = ?");
            $stmt->execute([$skill_to_delete, $user_id]);
            header('Location: dashboard.php?skill_deleted=1');
            exit;
        } catch (PDOException $e) {
            $db_error = $e->getMessage();
        }
    } else {
        if (isset($_SESSION['mock_skills'][$skill_to_delete]) && $_SESSION['mock_skills'][$skill_to_delete]['user_id'] == $user_id) {
            unset($_SESSION['mock_skills'][$skill_to_delete]);
            header('Location: dashboard.php?skill_deleted=1');
            exit;
        }
    }
}

// 2. Fetch User Skills
$my_skills = [];
if ($pdo && !isset($_SESSION['is_mock_user'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM skills WHERE user_id = ? ORDER BY id DESC");
        $stmt->execute([$user_id]);
        $my_skills = $stmt->fetchAll();
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
} else {
    // Mock Mode Fetch
    $my_skills = array_filter($_SESSION['mock_skills'], function($skill) use ($user_id) {
        return $skill['user_id'] == $user_id;
    });
}

// 3. Fetch Incoming Trade Proposals
$incoming_requests = [];
if ($pdo && !isset($_SESSION['is_mock_user'])) {
    try {
        $stmt = $pdo->prepare("SELECT tr.*, s.title as skill_title, u.name as sender_name 
                               FROM trade_requests tr
                               JOIN skills s ON tr.skill_id = s.id
                               JOIN users u ON tr.sender_id = u.id
                               WHERE s.user_id = ?
                               ORDER BY tr.id DESC");
        $stmt->execute([$user_id]);
        $incoming_requests = $stmt->fetchAll();
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
} else {
    // Mock Mode Fetch Incoming
    foreach ($_SESSION['mock_requests'] as $req) {
        $s_id = $req['skill_id'];
        if (isset($_SESSION['mock_skills'][$s_id]) && $_SESSION['mock_skills'][$s_id]['user_id'] == $user_id) {
            $incoming_requests[] = $req;
        }
    }
    // Reverse array to show newest first
    $incoming_requests = array_reverse($incoming_requests);
}

// 4. Fetch Outgoing Trade Proposals
$outgoing_requests = [];
if ($pdo && !isset($_SESSION['is_mock_user'])) {
    try {
        $stmt = $pdo->prepare("SELECT tr.*, s.title as skill_title, u.name as owner_name 
                               FROM trade_requests tr
                               JOIN skills s ON tr.skill_id = s.id
                               JOIN users u ON s.user_id = u.id
                               WHERE tr.sender_id = ?
                               ORDER BY tr.id DESC");
        $stmt->execute([$user_id]);
        $outgoing_requests = $stmt->fetchAll();
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
} else {
    // Mock Mode Fetch Outgoing
    foreach ($_SESSION['mock_requests'] as $req) {
        if ($req['sender_id'] == $user_id) {
            // Find owner name
            $s_id = $req['skill_id'];
            $owner_name = 'Kasi Partner';
            if (isset($_SESSION['mock_skills'][$s_id])) {
                $owner_name = $_SESSION['mock_skills'][$s_id]['owner_name'];
            }
            $req['owner_name'] = $owner_name;
            $outgoing_requests[] = $req;
        }
    }
    $outgoing_requests = array_reverse($outgoing_requests);
}
?>

<div class="container dashboard-container">
    
    <!-- Toast Message Banner -->
    <?php if (!empty($success_msg)): ?>
        <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid var(--clr-secondary); color: var(--clr-secondary); padding: 16px 24px; border-radius: var(--border-radius-md); font-weight: 600; font-size: 0.95rem; margin-bottom: 30px; display: flex; align-items: center; justify-content: space-between;">
            <span><?php echo $success_msg; ?></span>
            <button onclick="this.parentElement.style.display='none'" style="background: transparent; color: inherit; font-size: 1.2rem; cursor: pointer;">&times;</button>
        </div>
    <?php endif; ?>

    <!-- User Details Header -->
    <header class="dashboard-header">
        <div class="user-profile-summary">
            <div class="profile-avatar">
                <?php 
                $initials = '';
                $words = explode(' ', $_SESSION['user_name']);
                foreach ($words as $w) { $initials .= strtoupper($w[0]); }
                echo substr($initials, 0, 2);
                ?>
            </div>
            <div>
                <h1 class="profile-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h1>
                <div class="profile-meta">
                    <span>📍 <?php echo htmlspecialchars($_SESSION['user_township']); ?></span>
                    <span style="margin: 0 8px;">•</span>
                    <span>📧 <?php echo htmlspecialchars($_SESSION['user_email']); ?></span>
                    <span style="margin: 0 8px;">•</span>
                    <span style="text-transform: capitalize; font-weight: bold; color: var(--clr-primary);">👤 <?php echo isset($_SESSION['user_role']) ? htmlspecialchars($_SESSION['user_role']) : 'Buyer'; ?></span>
                </div>
            </div>
        </div>
        <a href="post_skill.php" class="btn btn--primary" id="btn-dash-post-top">Post a Skill</a>
    </header>

    <!-- Dashboard Content Layout -->
    <div class="dashboard-grid">
        
        <!-- Section: Incoming Proposals -->
        <section class="dashboard-section" id="incoming-proposals">
            <h2 class="dashboard-section-title">
                Incoming Proposals Received
                <span style="background: rgba(245, 166, 35, 0.1); color: var(--clr-primary); font-size: 0.8rem; padding: 4px 10px; border-radius: 20px; font-weight: 700;"><?php echo count($incoming_requests); ?></span>
            </h2>
            
            <?php if (empty($incoming_requests)): ?>
                <p style="color: var(--clr-text-muted); font-size: 0.95rem; font-style: italic;">No barter requests received yet. Share your skills on groups to attract trading partners!</p>
            <?php else: ?>
                <?php foreach ($incoming_requests as $req): ?>
                    <div class="request-card" id="incoming-req-<?php echo $req['id']; ?>">
                        <div class="request-header">
                            <div>
                                <span class="request-sender">Proposal from <?php echo htmlspecialchars($req['sender_name']); ?></span>
                                <div style="font-size: 0.85rem; color: var(--clr-text-muted); margin-top: 4px;">
                                    For your skill: <strong><?php echo htmlspecialchars($req['skill_title']); ?></strong>
                                </div>
                            </div>
                            <div>
                                <span class="request-badge request-badge--<?php echo $req['status']; ?>"><?php echo htmlspecialchars($req['status']); ?></span>
                            </div>
                        </div>
                        
                        <p class="request-body">
                            <strong>Proposed Trade:</strong><br>
                            <?php echo nl2br(htmlspecialchars($req['proposed_trade_desc'])); ?>
                        </p>
                        
                        <!-- requester details only visible if pending / accepted -->
                        <div style="font-size: 0.85rem; background: rgba(15, 23, 42, 0.2); padding: 10px 14px; border-radius: 4px; margin-bottom: 16px; border-left: 3px solid var(--clr-primary);">
                            <strong>Contact Details:</strong> <?php echo htmlspecialchars($req['contact_details']); ?>
                        </div>

                        <?php if ($req['status'] === 'pending'): ?>
                            <div class="request-actions">
                                <a href="dashboard.php?action=accept&req_id=<?php echo $req['id']; ?>" class="btn btn--primary btn-sm" id="btn-accept-<?php echo $req['id']; ?>">Accept Trade</a>
                                <a href="dashboard.php?action=decline&req_id=<?php echo $req['id']; ?>" class="btn btn--secondary btn-sm" style="color: var(--clr-accent); border-color: rgba(239, 68, 68, 0.2);" id="btn-decline-<?php echo $req['id']; ?>">Decline</a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- Section: Outgoing Proposals -->
        <section class="dashboard-section" id="outgoing-proposals">
            <h2 class="dashboard-section-title">
                My Outgoing Trade Proposals
                <span style="background: rgba(16, 185, 129, 0.1); color: var(--clr-secondary); font-size: 0.8rem; padding: 4px 10px; border-radius: 20px; font-weight: 700;"><?php echo count($outgoing_requests); ?></span>
            </h2>
            
            <?php if (empty($outgoing_requests)): ?>
                <p style="color: var(--clr-text-muted); font-size: 0.95rem; font-style: italic;">You haven't sent any barter requests yet. Browse skills on the homepage to find trades!</p>
            <?php else: ?>
                <?php foreach ($outgoing_requests as $req): ?>
                    <div class="request-card" id="outgoing-req-<?php echo $req['id']; ?>">
                        <div class="request-header">
                            <div>
                                <span class="request-sender">Sent to: <?php echo htmlspecialchars($req['owner_name']); ?></span>
                                <div style="font-size: 0.85rem; color: var(--clr-text-muted); margin-top: 4px;">
                                    For listing: <strong><?php echo htmlspecialchars($req['skill_title']); ?></strong>
                                </div>
                            </div>
                            <div>
                                <span class="request-badge request-badge--<?php echo $req['status']; ?>"><?php echo htmlspecialchars($req['status']); ?></span>
                            </div>
                        </div>
                        
                        <p class="request-body">
                            <strong>Your Proposal:</strong><br>
                            <?php echo nl2br(htmlspecialchars($req['proposed_trade_desc'])); ?>
                        </p>
                        
                        <?php if ($req['status'] === 'accepted'): ?>
                            <div style="font-size: 0.85rem; background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 12px; border-radius: var(--border-radius-sm); border: 1px solid rgba(16, 185, 129, 0.2);">
                                <strong>🎉 Trade Accepted!</strong> Please use their provided contact details to arrange logistics.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- Section: My Skills Grid -->
        <section class="dashboard-section" id="my-skills">
            <h2 class="dashboard-section-title">
                My Skills Offered
                <span style="background: rgba(255, 255, 255, 0.05); color: #fff; font-size: 0.8rem; padding: 4px 10px; border-radius: 20px; font-weight: 700;"><?php echo count($my_skills); ?></span>
            </h2>
            
            <?php if (empty($my_skills)): ?>
                <div style="text-align: center; padding: 40px 20px;">
                    <p style="color: var(--clr-text-muted); font-size: 0.95rem; font-style: italic; margin-bottom: 20px;">You are not offering any skills yet.</p>
                    <a href="post_skill.php" class="btn btn--primary" id="btn-dash-post-empty">Post Your First Skill</a>
                </div>
            <?php else: ?>
                <div class="listings-grid">
                    <?php foreach ($my_skills as $skill): ?>
                        <div class="skill-card" id="my-skill-<?php echo $skill['id']; ?>">
                            <div class="skill-card-body" style="padding-bottom: 24px;">
                                <span class="skill-tag"><?php echo htmlspecialchars($skill['category']); ?></span>
                                <h3 class="skill-title"><?php echo htmlspecialchars($skill['title']); ?></h3>
                                <p class="skill-description"><?php echo htmlspecialchars($skill['description']); ?></p>
                                
                                <div class="trade-exchange-box" style="margin-bottom: 0;">
                                    <div class="trade-exchange-title">
                                        <span>Looking For:</span>
                                    </div>
                                    <div class="trade-exchange-desc"><?php echo htmlspecialchars($skill['trade_for']); ?></div>
                                </div>
                                <div style="margin-top: 15px; text-align: right;">
                                    <a href="dashboard.php?action=delete_skill&skill_id=<?php echo $skill['id']; ?>" class="btn btn--secondary btn-sm" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.2);" onclick="return confirm('Are you sure you want to delete this skill?');">Delete Skill</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php include 'footer.php'; ?>
