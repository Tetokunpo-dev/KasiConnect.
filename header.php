<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';

// Initialize mock data in session if not already done (for fallback/demo purposes)
if (!isset($_SESSION['mock_users'])) {
    $_SESSION['mock_users'] = [
        1 => ['id' => 1, 'name' => 'Sipho Ndlovu', 'email' => 'sipho@example.com', 'phone' => '0712345678', 'township' => 'Soweto', 'role' => 'seller'],
        2 => ['id' => 2, 'name' => 'Lerato Mokwena', 'email' => 'lerato@example.com', 'phone' => '0823456789', 'township' => 'Khayelitsha', 'role' => 'seller'],
        3 => ['id' => 3, 'name' => 'Thabo Maseko', 'email' => 'thabo@example.com', 'phone' => '0634567890', 'township' => 'Umlazi', 'role' => 'buyer'],
        4 => ['id' => 4, 'name' => 'Zanele Khumalo', 'email' => 'zanele@example.com', 'phone' => '0745678901', 'township' => 'Alexandra', 'role' => 'admin'],
    ];
}
if (!isset($_SESSION['mock_skills'])) {
    $_SESSION['mock_skills'] = [
        1 => [
            'id' => 1, 'user_id' => 1, 'title' => 'Professional Plumbing Repairs', 'category' => 'Plumbing',
            'description' => 'I have 8 years of plumbing experience in Soweto. I can fix household leaks, install pipes, repair geysers, and clear blocked drains. High quality work guaranteed!',
            'trade_for' => 'Sewing and clothes mending for my children', 'township' => 'Soweto', 'status' => 'active', 'owner_name' => 'Sipho Ndlovu'
        ],
        2 => [
            'id' => 2, 'user_id' => 2, 'title' => 'Computer Literacy & Coding Basics', 'category' => 'Education & Tutoring',
            'description' => 'I offer basic computer literacy classes, including Word, Excel, and an introduction to HTML/CSS for school students. Perfect for grades 8-12.',
            'trade_for' => 'Baking lessons or fresh custom-made cakes', 'township' => 'Khayelitsha', 'status' => 'active', 'owner_name' => 'Lerato Mokwena'
        ],
        3 => [
            'id' => 3, 'user_id' => 3, 'title' => 'Electrical Wiring & DB Boards', 'category' => 'Electrical & Repair',
            'description' => 'Qualified electrician available for electrical wiring, installing lights, switches, and repairing DB board issues safely. I cover Umlazi and surrounding areas.',
            'trade_for' => 'Maths tutoring for my grade 10 son', 'township' => 'Umlazi', 'status' => 'active', 'owner_name' => 'Thabo Maseko'
        ],
        4 => [
            'id' => 4, 'user_id' => 4, 'title' => 'Custom Dressmaking & Hair Braiding', 'category' => 'Sewing & Fashion',
            'description' => 'I can make traditional dresses (Shweshwe), adjust uniforms, and do neat hair braiding (box braids, cornrows). Located in Alex, very flexible.',
            'trade_for' => 'Basic home electricity repair / fixing a socket', 'township' => 'Alexandra', 'status' => 'active', 'owner_name' => 'Zanele Khumalo'
        ],
        5 => [
            'id' => 5, 'user_id' => 1, 'title' => 'Bricklaying & Plastering', 'category' => 'Building & Construction',
            'description' => 'Professional bricklaying, wall construction, and smooth plastering. Let me help you build your backroom or extend your garage.',
            'trade_for' => 'Car service / mechanical repair', 'township' => 'Soweto', 'status' => 'active', 'owner_name' => 'Sipho Ndlovu'
        ],
        6 => [
            'id' => 6, 'user_id' => 2, 'title' => 'Traditional Catering & Cooking', 'category' => 'Cooking & Baking',
            'description' => 'I offer catering services for events, weddings, and small parties. Specializing in traditional African dishes, stews, chakalaka, and dumplings.',
            'trade_for' => 'Social media marketing & business card design', 'township' => 'Khayelitsha', 'status' => 'active', 'owner_name' => 'Lerato Mokwena'
        ],
    ];
}
if (!isset($_SESSION['mock_requests'])) {
    $_SESSION['mock_requests'] = [
        1 => [
            'id' => 1, 'skill_id' => 1, 'sender_id' => 4, 'sender_name' => 'Zanele Khumalo', 'skill_title' => 'Professional Plumbing Repairs',
            'proposed_trade_desc' => 'Hey Sipho! I can sew two custom outfits/dresses for your kids in exchange for you fixing my kitchen sink leakage.',
            'contact_details' => 'Call or WhatsApp Zanele at 0745678901', 'status' => 'pending', 'created_at' => date('Y-m-d H:i:s')
        ],
        2 => [
            'id' => 2, 'skill_id' => 4, 'sender_id' => 3, 'sender_name' => 'Thabo Maseko', 'skill_title' => 'Custom Dressmaking & Hair Braiding',
            'proposed_trade_desc' => 'Hi Zanele, I see you need home electricity repair. I can fix your wall socket and install a light fixture in exchange for some hair braiding for my sister.',
            'contact_details' => 'Call Thabo on 0634567890', 'status' => 'pending', 'created_at' => date('Y-m-d H:i:s')
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . " - KasiConnect" : "KasiConnect - Township Skill Barter Exchange"; ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="KasiConnect is South Africa's premier skill trading platform. Exchange plumbing, coding, sewing, and tutoring services in townships without using cash.">
    <meta name="keywords" content="skill trade, barter, south africa, township, soweto, khayelitsha, umlazi, alexandra, kasiconnect">
    
    <!-- Base Stylesheets -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- Demo Mode Notification Banner -->
    <?php if ($db_error): ?>
        <div style="background: linear-gradient(90deg, #d97706, #b45309); color: #fff; text-align: center; padding: 10px 24px; font-size: 0.85rem; font-family: 'Plus Jakarta Sans', sans-serif; position: relative; z-index: 1100; box-shadow: 0 2px 10px rgba(0,0,0,0.2);">
            <strong>Demo Mode Active:</strong> Database is offline (<?php echo htmlspecialchars($db_error); ?>). 
            Using local mock sessions so you can test all actions instantly without database setup. 
            <a href="schema.sql" style="text-decoration: underline; color: #fff; font-weight: 700; margin-left: 8px;">View SQL Schema</a>
        </div>
    <?php endif; ?>

    <!-- Sticky Navigation Header -->
    <header class="header">
        <div class="container navbar">
            <a href="index.php" class="logo" id="brand-logo">
                <div class="logo-icon">K</div>
                Kasi<span>Connect</span>
            </a>
            
            <ul class="nav-menu" id="nav-menu">
                <li><a href="index.php#how-it-works" class="nav-link">How It Works</a></li>
                <li><a href="index.php#explore-skills" class="nav-link">Browse Skills</a></li>
                <li><a href="index.php#stories" class="nav-link">Success Stories</a></li>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="dashboard.php" class="nav-link">My Dashboard</a></li>
                    <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <li><a href="admin_dashboard.php" class="nav-link" style="color: var(--clr-primary); font-weight: bold;">Admin Panel</a></li>
                    <?php endif; ?>
                    <li>
                        <div class="nav-buttons" style="display: flex; gap: 10px;">
                            <a href="post_skill.php" class="btn btn--primary btn-sm" id="nav-btn-post">Post a Skill</a>
                            <a href="logout.php" class="btn btn--secondary btn-sm" id="nav-btn-logout">Logout</a>
                        </div>
                    </li>
                <?php else: ?>
                    <li>
                        <div class="nav-buttons" style="display: flex; gap: 10px;">
                            <a href="login.php" class="btn btn--secondary btn-sm" id="nav-btn-login">Sign In</a>
                            <a href="register.php" class="btn btn--primary btn-sm" id="nav-btn-register">Register</a>
                        </div>
                    </li>
                <?php endif; ?>
            </ul>

            <!-- Mobile Navigation Toggle Button -->
            <button class="btn-mobile-nav" id="mobile-nav-toggle" aria-label="Toggle Menu">&#9776;</button>
        </div>
    </header>
