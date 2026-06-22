<?php
$page_title = "Skill Details - KasiConnect";
include 'header.php';

$skill_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$skill = null;

// Fetch skill details
if ($pdo && !isset($_SESSION['is_mock_user'])) {
    try {
        $stmt = $pdo->prepare("SELECT s.*, u.name as owner_name, u.email as owner_email, u.phone as owner_phone 
                               FROM skills s 
                               JOIN users u ON s.user_id = u.id 
                               WHERE s.id = ?");
        $stmt->execute([$skill_id]);
        $skill = $stmt->fetch();
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

// Fallback to mock session details
if (!$pdo || isset($_SESSION['is_mock_user']) || !$skill) {
    if (isset($_SESSION['mock_skills'][$skill_id])) {
        $skill = $_SESSION['mock_skills'][$skill_id];
        
        // Find owner details
        $owner_id = $skill['user_id'];
        if (isset($_SESSION['mock_users'][$owner_id])) {
            $owner = $_SESSION['mock_users'][$owner_id];
            $skill['owner_email'] = $owner['email'];
            $skill['owner_phone'] = $owner['phone'];
        } else {
            $skill['owner_email'] = 'info@kasiconnect.co.za';
            $skill['owner_phone'] = '0712345678';
        }
    }
}

if (!$skill) {
    echo "<div class='container' style='padding: 120px 24px; text-align: center;'>
            <h2>Listing Not Found</h2>
            <p style='color: var(--clr-text-muted); margin: 16px 0;'>The skill trade you are looking for does not exist or has been removed.</p>
            <a href='index.php' class='btn btn--primary'>Go Back Home</a>
          </div>";
    include 'footer.php';
    exit;
}

$error = '';
$success = '';

// Handle trade request form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_trade'])) {
    if (!isset($_SESSION['user_id'])) {
        $error = "You must be signed in to submit a trade proposal.";
    } else {
        $proposed_trade_desc = trim($_POST['proposed_trade_desc']);
        $contact_details = trim($_POST['contact_details']);

        if (empty($proposed_trade_desc) || empty($contact_details)) {
            $error = "Please fill in all proposal fields.";
        } else {
            if ($pdo && !isset($_SESSION['is_mock_user'])) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO trade_requests (skill_id, sender_id, proposed_trade_desc, contact_details) VALUES (?, ?, ?, ?)");
                    $stmt->execute([
                        $skill_id,
                        $_SESSION['user_id'],
                        $proposed_trade_desc,
                        $contact_details
                    ]);
                    header('Location: dashboard.php?request_sent=1');
                    exit;
                } catch (PDOException $e) {
                    $error = "Database Error: " . $e->getMessage();
                }
            } else {
                // Mock Mode (Session append)
                $new_req_id = count($_SESSION['mock_requests']) + 1;
                $_SESSION['mock_requests'][$new_req_id] = [
                    'id' => $new_req_id,
                    'skill_id' => $skill_id,
                    'sender_id' => $_SESSION['user_id'],
                    'sender_name' => $_SESSION['user_name'],
                    'skill_title' => $skill['title'],
                    'proposed_trade_desc' => $proposed_trade_desc,
                    'contact_details' => $contact_details,
                    'status' => 'pending',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                header('Location: dashboard.php?request_sent=1');
                exit;
            }
        }
    }
}

$is_owner = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $skill['user_id'];
?>

<div class="detail-container container">
    <div class="detail-grid">
        <!-- Main Details -->
        <main class="detail-main" id="details-main-card">
            <div style="margin-bottom: 24px;">
                <span class="skill-tag"><?php echo htmlspecialchars($skill['category']); ?></span>
                <h1 style="font-size: 2.2rem; color: #fff; margin-top: 8px; margin-bottom: 12px;"><?php echo htmlspecialchars($skill['title']); ?></h1>
                
                <div class="detail-meta-row">
                    <span style="color: var(--clr-primary); font-weight: 600;">📍 Township: <?php echo htmlspecialchars($skill['township']); ?></span>
                    <span style="color: var(--clr-text-muted);">|</span>
                    <span style="color: var(--clr-text-muted);">Posted by: <?php echo htmlspecialchars($skill['owner_name']); ?></span>
                </div>
            </div>

            <div class="detail-desc-title">Service Description</div>
            <p class="detail-desc-content"><?php echo nl2br(htmlspecialchars($skill['description'])); ?></p>

            <div class="trade-exchange-box" style="padding: 24px; border-width: 2px; background: rgba(245, 166, 35, 0.02); border-color: rgba(245, 166, 35, 0.2);">
                <div class="trade-exchange-title" style="font-size: 0.95rem; margin-bottom: 10px;">
                    <span>🔁 What I want in exchange:</span>
                </div>
                <div class="trade-exchange-desc" style="font-size: 1.1rem; color: #fff;"><?php echo htmlspecialchars($skill['trade_for']); ?></div>
            </div>
        </main>

        <!-- Sidebar / Contact Actions -->
        <div class="detail-sidebar">
            <!-- Request Trade Box -->
            <div class="sidebar-box" id="proposal-box">
                <?php if ($is_owner): ?>
                    <h3 class="sidebar-box-title">Manage Your Listing</h3>
                    <p style="font-size: 0.9rem; color: var(--clr-text-muted); line-height: 1.5; margin-bottom: 20px;">This is your skill listing. You can view all received barter proposals from other users directly in your dashboard.</p>
                    <a href="dashboard.php" class="btn btn--primary" style="width: 100%; justify-content: center;">Go to Dashboard</a>
                
                <?php else: ?>
                    <h3 class="sidebar-box-title" style="color: var(--clr-primary);">Propose a Barter Trade</h3>
                    
                    <?php if (!empty($error)): ?>
                        <div class="form-error" style="display: block; margin-bottom: 15px;">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <form action="skill_details.php?id=<?php echo $skill_id; ?>" method="POST">
                            <div class="form-group">
                                <label class="form-label" for="proposed_trade_desc">What skill can you offer Sipho?</label>
                                <textarea name="proposed_trade_desc" id="proposed_trade_desc" class="form-input" rows="4" placeholder="e.g. Hi! I see you need maths tutoring. I am a retired teacher and can offer 2 hours of algebra lessons to your son..." required></textarea>
                            </div>

                            <div class="form-group" style="margin-bottom: 24px;">
                                <label class="form-label" for="contact_details">Your Contact Details</label>
                                <input type="text" name="contact_details" id="contact_details" class="form-input" placeholder="e.g. Call or WhatsApp me on 0725556789" required>
                            </div>

                            <button type="submit" name="submit_trade" class="btn btn--primary" style="width: 100%; justify-content: center;" id="btn-propose-submit">Send Trade Proposal</button>
                        </form>
                    <?php else: ?>
                        <p style="font-size: 0.9rem; color: var(--clr-text-muted); line-height: 1.5; margin-bottom: 24px;">
                            You must be signed into KasiConnect to propose a trade. Sign in now to barter!
                        </p>
                        <a href="login.php" class="btn btn--primary" style="width: 100%; justify-content: center; margin-bottom: 12px;">Sign In</a>
                        <a href="register.php" class="btn btn--secondary" style="width: 100%; justify-content: center;">Create Account</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <!-- User Trust / Community Guidelines -->
            <div class="sidebar-box" style="background: rgba(16, 185, 129, 0.02); border-color: rgba(16, 185, 129, 0.15);">
                <h3 class="sidebar-box-title" style="color: var(--clr-secondary); font-size: 1rem; display: flex; align-items: center; gap: 8px;">
                    🛡️ Kasi Barter Safety
                </h3>
                <ul style="font-size: 0.8rem; color: var(--clr-text-muted); padding-left: 16px; line-height: 1.6;">
                    <li style="margin-bottom: 8px;">Trade in open public spaces (e.g. township malls, schools, library halls).</li>
                    <li style="margin-bottom: 8px;">Verify references of other traders if doing in-house repairs.</li>
                    <li style="margin-bottom: 0;">Never exchange money—KasiConnect is 100% cashless!</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
