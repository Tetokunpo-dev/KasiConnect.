<?php
$page_title = "Sign In - KasiConnect";
include 'header.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        if ($pdo) {
            // Database mode
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    // Password matches
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_township'] = $user['township'];
                    $_SESSION['user_role'] = $user['role'];

                    header('Location: dashboard.php');
                    exit;
                } else {
                    // Fallback to mock session user check if database does not contain this user
                    $matched_user = null;
                    foreach ($_SESSION['mock_users'] as $mock_user) {
                        if (strtolower($mock_user['email']) === strtolower($email)) {
                            $matched_user = $mock_user;
                            break;
                        }
                    }
                    if ($matched_user && $password === 'password123') {
                        $_SESSION['user_id'] = $matched_user['id'];
                        $_SESSION['user_name'] = $matched_user['name'];
                        $_SESSION['user_email'] = $matched_user['email'];
                        $_SESSION['user_township'] = $matched_user['township'];
                        $_SESSION['user_role'] = isset($matched_user['role']) ? $matched_user['role'] : 'buyer';
                        $_SESSION['is_mock_user'] = true;

                        header('Location: dashboard.php');
                        exit;
                    } else {
                        $error = "Incorrect email or password.";
                    }
                }
            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        } else {
            // Mock Mode Fallback (Session matching)
            $matched_user = null;
            foreach ($_SESSION['mock_users'] as $user) {
                if (strtolower($user['email']) === strtolower($email)) {
                    $matched_user = $user;
                    break;
                }
            }

            // In demo mode, accept 'password123' for pre-seeded users OR the text stored during dynamic registration
            if ($matched_user && ($password === 'password123' || (isset($matched_user['password']) && $password === $matched_user['password']))) {
                $_SESSION['user_id'] = $matched_user['id'];
                $_SESSION['user_name'] = $matched_user['name'];
                $_SESSION['user_email'] = $matched_user['email'];
                $_SESSION['user_township'] = $matched_user['township'];
                $_SESSION['user_role'] = isset($matched_user['role']) ? $matched_user['role'] : 'buyer';
                $_SESSION['is_mock_user'] = true;

                header('Location: dashboard.php');
                exit;
            } else {
                $error = "Incorrect email or password. (Hint: Use pre-seeded email 'sipho@example.com' with password 'password123')";
            }
        }
    }
}
?>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <h2 class="auth-title">Welcome Back</h2>
            <p class="auth-subtitle">Sign in to manage your trades. Or need an account? <a href="register.php">Register Here</a></p>
        </div>

        <div class="form-error" <?php echo !empty($error) ? 'style="display:block;"' : ''; ?>>
            <?php echo $error; ?>
        </div>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-input" placeholder="e.g. sipho@example.com" value="<?php echo htmlspecialchars($email); ?>" required>
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <label class="form-label" for="password" style="margin-bottom: 0;">Password</label>
                </div>
                <input type="password" name="password" id="password" class="form-input" placeholder="Enter your password" required>
            </div>

            <button type="submit" class="btn btn--primary auth-btn" id="btn-login-submit">Sign In</button>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
