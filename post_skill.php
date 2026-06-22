<?php
$page_title = "Post a Skill - KasiConnect";
include 'header.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

$title = '';
$category = '';
$description = '';
$trade_for = '';
$township = $_SESSION['user_township'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $category = trim($_POST['category']);
    $description = trim($_POST['description']);
    $trade_for = trim($_POST['trade_for']);
    $township = trim($_POST['township']);

    if (empty($title) || empty($category) || empty($description) || empty($trade_for) || empty($township)) {
        $error = "All fields are required.";
    } else {
        if ($pdo && !isset($_SESSION['is_mock_user'])) {
            // DB Write
            try {
                $stmt = $pdo->prepare("INSERT INTO skills (user_id, title, category, description, trade_for, township) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    $title,
                    $category,
                    $description,
                    $trade_for,
                    $township
                ]);
                header('Location: dashboard.php?posted=1');
                exit;
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        } else {
            // Mock Mode Write (Session append)
            $new_id = count($_SESSION['mock_skills']) + 1;
            $_SESSION['mock_skills'][$new_id] = [
                'id' => $new_id,
                'user_id' => $_SESSION['user_id'],
                'title' => $title,
                'category' => $category,
                'description' => $description,
                'trade_for' => $trade_for,
                'township' => $township,
                'status' => 'active',
                'owner_name' => $_SESSION['user_name']
            ];
            
            header('Location: dashboard.php?posted=1');
            exit;
        }
    }
}

$categories = [
    'Plumbing',
    'Sewing & Fashion',
    'Electrical & Repair',
    'Cooking & Baking',
    'Building & Construction',
    'Tech & Computers',
    'Education & Tutoring',
    'Gardening & Farming'
];

$townships_list = ['Soweto', 'Khayelitsha', 'Umlazi', 'Alexandra', 'Mitchells Plain', 'Tembisa', 'Mamelodi'];
?>

<div class="post-skill-container">
    <div class="form-card">
        <div style="margin-bottom: 30px;">
            <h2 style="font-size: 1.8rem; color: #fff; margin-bottom: 8px;">Post Your Skill</h2>
            <p style="color: var(--clr-text-muted); font-size: 0.95rem;">Describe what you are offering and what you'd like to get in exchange. Let the Kasi know your talent!</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="form-error" style="display: block;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="post_skill.php" method="POST">
            <div class="form-group">
                <label class="form-label" for="title">Skill Title / Offering</label>
                <input type="text" name="title" id="title" class="form-input" placeholder="e.g. Professional Hair Braiding, Maths Tutoring, Carpentry" value="<?php echo htmlspecialchars($title); ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="category">Category</label>
                    <select name="category" id="category" class="form-input" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat; ?>" <?php echo $category === $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="township">Township Location</label>
                    <select name="township" id="township" class="form-input" required>
                        <option value="">Select Township</option>
                        <?php foreach ($townships_list as $town): ?>
                            <option value="<?php echo $town; ?>" <?php echo $township === $town ? 'selected' : ''; ?>><?php echo $town; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Skill Description</label>
                <textarea name="description" id="description" class="form-input" rows="5" placeholder="Explain your experience, what exactly you can do, and any details (e.g. 'I bring my own tools, available on weekends...')" required><?php echo htmlspecialchars($description); ?></textarea>
            </div>

            <div class="form-group" style="margin-bottom: 30px;">
                <label class="form-label" for="trade_for" style="color: var(--clr-primary);">Looking For in Exchange (Barter Demand)</label>
                <input type="text" name="trade_for" id="trade_for" class="form-input" style="border-color: rgba(245, 166, 35, 0.3);" placeholder="e.g. English lessons for my son, Baking class, Fixing my back door geyser" value="<?php echo htmlspecialchars($trade_for); ?>" required>
                <small style="color: var(--clr-text-muted); display: block; margin-top: 6px; font-size: 0.8rem;">Be specific! This helps matching you with the right person.</small>
            </div>

            <div style="display: flex; gap: 16px; justify-content: flex-end;">
                <a href="dashboard.php" class="btn btn--secondary" id="btn-post-cancel">Cancel</a>
                <button type="submit" class="btn btn--primary" id="btn-post-submit">Post Listing</button>
            </div>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
