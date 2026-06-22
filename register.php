<?php
$page_title = "Register - KasiConnect";
include 'header.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

$name = '';
$email = '';
$phone = '';
$township = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $township = trim($_POST['township']);
    $role = isset($_POST['role']) ? $_POST['role'] : 'buyer';
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // PHP Backend Validation (good student practice)
    if (empty($name) || empty($email) || empty($phone) || empty($township) || empty($password)) {
        $error = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        if ($pdo) {
            // Database is connected
            try {
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = "This email is already registered.";
                } else {
                    // Hash password and insert
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, township, role) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $email, $hashed_password, $phone, $township, $role]);
                    
                    $success = "Registration successful! You can now log in.";
                    // Log the user in automatically
                    $_SESSION['user_id'] = $pdo->lastInsertId();
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_township'] = $township;
                    $_SESSION['user_role'] = $role;
                    
                    header('Location: dashboard.php?registered=1');
                    exit;
                }
            } catch (PDOException $e) {
                // If table doesn't exist (e.g. SQLSTATE 42S02), fall back to session mock registration!
                if ($e->getCode() === '42S02' || strpos($e->getMessage(), 'doesn\'t exist') !== false) {
                    $email_exists = false;
                    foreach ($_SESSION['mock_users'] as $user) {
                        if (strtolower($user['email']) === strtolower($email)) {
                            $email_exists = true;
                            break;
                        }
                    }

                    if ($email_exists) {
                        $error = "This email is already registered in the session demo.";
                    } else {
                        $new_id = count($_SESSION['mock_users']) + 1;
                        $_SESSION['mock_users'][$new_id] = [
                            'id' => $new_id,
                            'name' => $name,
                            'email' => $email,
                            'password' => $password, // Store as text for easy demo representation
                            'phone' => $phone,
                            'township' => $township,
                            'role' => $role
                        ];

                        $_SESSION['user_id'] = $new_id;
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_email'] = $email;
                        $_SESSION['user_township'] = $township;
                        $_SESSION['user_role'] = $role;
                        $_SESSION['is_mock_user'] = true;

                        header('Location: dashboard.php?registered=1');
                        exit;
                    }
                } else {
                    $error = "Database Error: " . $e->getMessage();
                }
            }
        } else {
            // Mock Mode Active (Session fallback)
            $email_exists = false;
            foreach ($_SESSION['mock_users'] as $user) {
                if (strtolower($user['email']) === strtolower($email)) {
                    $email_exists = true;
                    break;
                }
            }

            if ($email_exists) {
                $error = "This email is already registered in the session demo.";
            } else {
                $new_id = count($_SESSION['mock_users']) + 1;
                $_SESSION['mock_users'][$new_id] = [
                    'id' => $new_id,
                    'name' => $name,
                    'email' => $email,
                    'password' => $password, // Store as text for easy demo representation
                    'phone' => $phone,
                    'township' => $township,
                    'role' => $role
                ];

                $_SESSION['user_id'] = $new_id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_township'] = $township;
                $_SESSION['user_role'] = $role;

                header('Location: dashboard.php?registered=1');
                exit;
            }
        }
    }
}

$townships_list = ['Soweto', 'Khayelitsha', 'Umlazi', 'Alexandra', 'Mitchells Plain', 'Tembisa', 'Mamelodi'];
?>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <h2 class="auth-title">Create Kasi Account</h2>
            <p class="auth-subtitle">Join the barter community. Or already have an account? <a href="login.php">Sign In</a></p>
        </div>

        <!-- Dynamic server/client-side error alerts -->
        <div class="form-error" id="auth-error" <?php echo !empty($error) ? 'style="display:block;"' : ''; ?>>
            <?php echo $error; ?>
        </div>

        <form action="register.php" method="POST" id="register-form">
            <div class="form-group">
                <label class="form-label" for="role">Account Type</label>
                <select name="role" id="role" class="form-input" required>
                    <option value="seller">Seller (Offer Skills)</option>
                    <option value="buyer">Buyer (Look for Skills)</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="name">Full Name</label>
                <input type="text" name="name" id="name" class="form-input" placeholder="e.g. Sipho Ndlovu" value="<?php echo htmlspecialchars($name); ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-input" placeholder="e.g. sipho@example.com" value="<?php echo htmlspecialchars($email); ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="phone">Phone Number</label>
                    <input type="tel" name="phone" id="phone" class="form-input" placeholder="e.g. 0712345678" value="<?php echo htmlspecialchars($phone); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="township">Your Kasi (Township)</label>
                    <select name="township" id="township" class="form-input" required>
                        <option value="">Select Township</option>
                        <?php foreach ($townships_list as $town): ?>
                            <option value="<?php echo $town; ?>" <?php echo $township === $town ? 'selected' : ''; ?>><?php echo $town; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" name="password" id="password" class="form-input" placeholder="Min. 6 characters" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="confirm_password">Confirm Password</label>
                <input type="password" name="confirm_password" id="confirm_password" class="form-input" placeholder="Repeat password" required>
            </div>

            <button type="submit" class="btn btn--primary auth-btn" id="btn-register-submit">Register Account</button>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
