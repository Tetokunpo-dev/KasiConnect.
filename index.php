<?php
$page_title = "KasiConnect - Township Skill Barter Exchange";
include 'header.php';

// Prepare variables for filter inputs
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$selected_township = isset($_GET['township']) ? trim($_GET['township']) : '';
$selected_category = isset($_GET['category']) ? trim($_GET['category']) : '';

// 1. Retrieve Skills data
$skills_list = [];

if ($pdo) {
    // Database connection active
    try {
        $sql = "SELECT s.*, u.name as owner_name 
                FROM skills s 
                JOIN users u ON s.user_id = u.id 
                WHERE s.status = 'active'";
        
        $params = [];
        if (!empty($search_query)) {
            $sql .= " AND (s.title LIKE :search OR s.description LIKE :search OR s.trade_for LIKE :search)";
            $params['search'] = "%$search_query%";
        }
        if (!empty($selected_township)) {
            $sql .= " AND s.township = :township";
            $params['township'] = $selected_township;
        }
        if (!empty($selected_category)) {
            $sql .= " AND s.category = :category";
            $params['category'] = $selected_category;
        }
        
        $sql .= " ORDER BY s.id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $skills_list = $stmt->fetchAll();
    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
}

// 2. Fallback to mock session data if DB failed/skipped OR no listings returned from SQL
if (!$pdo || !empty($db_error) || empty($skills_list)) {
    $skills_list = $_SESSION['mock_skills'];
    
    // Apply filters to mock data in PHP (so the filters work even without database!)
    if (!empty($search_query)) {
        $skills_list = array_filter($skills_list, function($item) use ($search_query) {
            return stripos($item['title'], $search_query) !== false || 
                   stripos($item['description'], $search_query) !== false || 
                   stripos($item['trade_for'], $search_query) !== false;
        });
    }
    
    if (!empty($selected_township)) {
        $skills_list = array_filter($skills_list, function($item) use ($selected_township) {
            return strtolower($item['township']) === strtolower($selected_township);
        });
    }
    
    if (!empty($selected_category)) {
        $skills_list = array_filter($skills_list, function($item) use ($selected_category) {
            return strtolower($item['category']) === strtolower($selected_category);
        });
    }
}

// Categories list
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

// Townships list
$townships = ['Soweto', 'Khayelitsha', 'Umlazi', 'Alexandra', 'Mitchells Plain', 'Tembisa', 'Mamelodi'];
?>

<!-- Hero Section -->
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-content">
            <h1>Trade Skills.<br>Build Community.<br><span class="gradient-text">No Cash Needed.</span></h1>
            <p class="hero-subtitle">
                Join South Africa's premier township barter market. Exchange your expertise—from plumbing to coding, hair braiding to math tutoring—directly with neighbors in your Kasi.
            </p>
            
            <!-- Hero Search Console -->
            <div class="search-container">
                <form action="index.php" method="GET" class="search-form" id="hero-search-form">
                    <div class="search-field">
                        <!-- Search Icon SVG -->
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <input type="text" name="search" id="search-input" placeholder="Search skills (e.g. plumbing, sewing)..." value="<?php echo htmlspecialchars($search_query); ?>">
                    </div>
                    
                    <div class="search-field">
                        <!-- Map Pin SVG -->
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                        <select name="township" id="search-township">
                            <option value="">All Townships</option>
                            <?php foreach ($townships as $town): ?>
                                <option value="<?php echo $town; ?>" <?php echo $selected_township === $town ? 'selected' : ''; ?>><?php echo $town; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn--primary" id="search-submit">Search</button>
                </form>
            </div>
            
            <!-- Local Platform Stats -->
            <div class="hero-stats">
                <div class="stat-item">
                    <div class="stat-number">450+</div>
                    <div class="stat-label">Active Skills</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">12<span>+</span></div>
                    <div class="stat-label">Kasis Enrolled</div>
                </div>
                <div class="stat-item" style="border-right: none;">
                    <div class="stat-number">R0</div>
                    <div class="stat-label">Cash Spent</div>
                </div>
            </div>
        </div>
        
        <!-- Hero Interactive Visual Graphic -->
        <div class="hero-visual">
            <div class="visual-backdrop"></div>
            
            <div class="visual-card">
                <div class="visual-card-header">
                    <div class="visual-avatar">SN</div>
                    <div>
                        <div class="visual-card-title">Sipho (Soweto)</div>
                        <div class="visual-card-sub">Offers Plumbing Services</div>
                    </div>
                </div>
                <p style="font-size: 0.8rem; color: var(--clr-text-muted);">"I will clear your drain pipes or install copper valves."</p>
                <div class="visual-trade">
                    <div class="visual-trade-item">
                        <span class="visual-trade-label">Trading For:</span>
                        <span class="visual-trade-val">Maths Tutoring</span>
                    </div>
                </div>
            </div>
            
            <div class="visual-card-2">
                <div class="visual-card-header" style="margin-bottom: 8px;">
                    <div class="visual-avatar" style="background-color: var(--clr-secondary);">LM</div>
                    <div>
                        <div class="visual-card-title" style="font-size: 0.85rem;">Lerato (Khayelitsha)</div>
                    </div>
                </div>
                <div class="visual-trade" style="margin-top: 0; background: rgba(15, 23, 42, 0.8);">
                    <div class="visual-trade-item">
                        <span class="visual-trade-val" style="color: var(--clr-secondary);">Baking Classes</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Main Category Grid -->
<section class="section section-bg" id="categories">
    <div class="container">
        <div class="section-header">
            <span class="section-subtitle">What's Your Skill?</span>
            <h2 class="section-title">Popular Trade Categories</h2>
        </div>
        
        <div class="categories-grid">
            <?php 
            $cat_icons = [
                'Plumbing' => '💧',
                'Sewing & Fashion' => '🧵',
                'Electrical & Repair' => '⚡',
                'Cooking & Baking' => '🍲',
                'Building & Construction' => '🧱',
                'Tech & Computers' => '💻',
                'Education & Tutoring' => '📚',
                'Gardening & Farming' => '🌱'
            ];
            foreach ($categories as $cat): 
                $icon = isset($cat_icons[$cat]) ? $cat_icons[$cat] : '🛠️';
            ?>
                <a href="index.php?category=<?php echo urlencode($cat); ?>#explore-skills" class="category-card" data-category="<?php echo $cat; ?>" id="cat-card-<?php echo strtolower(str_replace(' & ', '-', $cat)); ?>" style="text-decoration: none; color: inherit;">
                    <div class="category-icon"><?php echo $icon; ?></div>
                    <div class="category-name"><?php echo $cat; ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Active Listings Layout: Filter + Grid -->
<section class="section" id="explore-skills">
    <div class="container">
        <div class="section-header" style="text-align: left; margin-bottom: 40px;">
            <span class="section-subtitle">Kasi Market</span>
            <h2 class="section-title">Explore Active Trades</h2>
        </div>
        
        <div class="listings-layout">
            <!-- Filter Sidebar -->
            <aside class="sidebar-card">
                <div class="sidebar-title">
                    <span>Filters</span>
                    <?php if(!empty($search_query) || !empty($selected_township) || !empty($selected_category)): ?>
                        <a href="index.php#explore-skills" class="clear-filters" id="clear-filters">Clear All</a>
                    <?php endif; ?>
                </div>
                
                <form action="index.php#explore-skills" method="GET">
                    <?php if (!empty($search_query)): ?>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                    <?php endif; ?>
                    
                    <div class="filter-group">
                        <label class="filter-label" for="filter-category">Skill Category</label>
                        <select name="category" id="filter-category" class="filter-select" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>" <?php echo $selected_category === $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label" for="filter-township">Township</label>
                        <select name="township" id="filter-township" class="filter-select" onchange="this.form.submit()">
                            <option value="">All Townships</option>
                            <?php foreach ($townships as $town): ?>
                                <option value="<?php echo $town; ?>" <?php echo $selected_township === $town ? 'selected' : ''; ?>><?php echo $town; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </aside>
            
            <!-- Listings Grid -->
            <div>
                <?php if (empty($skills_list)): ?>
                    <div style="text-align: center; padding: 60px 20px; border: 1px dashed var(--clr-border); border-radius: var(--border-radius-lg); background: rgba(255,255,255,0.01);">
                        <div style="font-size: 3rem; margin-bottom: 16px;">🔍</div>
                        <h3>No Trades Found</h3>
                        <p style="color: var(--clr-text-muted); margin-top: 8px;">We couldn't find any skills matching your selection. Try clearing filters or creating a new listing!</p>
                        <a href="post_skill.php" class="btn btn--primary" style="margin-top: 24px;">Post a Skill</a>
                    </div>
                <?php else: ?>
                    <div class="listings-grid">
                        <?php foreach ($skills_list as $skill): ?>
                            <article class="skill-card" data-category="<?php echo $skill['category']; ?>" data-township="<?php echo $skill['township']; ?>" id="skill-card-<?php echo $skill['id']; ?>">
                                <div class="skill-card-body">
                                    <span class="skill-tag"><?php echo htmlspecialchars($skill['category']); ?></span>
                                    <h3 class="skill-title"><?php echo htmlspecialchars($skill['title']); ?></h3>
                                    <p class="skill-description"><?php echo htmlspecialchars($skill['description']); ?></p>
                                    
                                    <div class="trade-exchange-box">
                                        <div class="trade-exchange-title">
                                            <span>🔁 Looking For:</span>
                                        </div>
                                        <div class="trade-exchange-desc"><?php echo htmlspecialchars($skill['trade_for']); ?></div>
                                    </div>
                                    
                                    <a href="skill_details.php?id=<?php echo $skill['id']; ?>" class="btn btn--secondary btn-sm" style="width: 100%; justify-content: center; margin-top: auto;" id="btn-view-<?php echo $skill['id']; ?>">View Details & Trade</a>
                                </div>
                                <div class="skill-card-footer">
                                    <div class="owner-info">
                                        <div class="owner-avatar">
                                            <?php 
                                            $initials = '';
                                            $words = explode(' ', $skill['owner_name']);
                                            foreach ($words as $w) { $initials .= strtoupper($w[0]); }
                                            echo substr($initials, 0, 2);
                                            ?>
                                        </div>
                                        <div>
                                            <div class="owner-name"><?php echo htmlspecialchars($skill['owner_name']); ?></div>
                                        </div>
                                    </div>
                                    <span class="township-badge"><?php echo htmlspecialchars($skill['township']); ?></span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section class="section section-bg" id="how-it-works">
    <div class="container">
        <div class="section-header">
            <span class="section-subtitle">Simple Barter Trade</span>
            <h2 class="section-title">How KasiConnect Works</h2>
        </div>
        
        <div class="steps-grid">
            <div class="step-card" id="step-1">
                <div class="step-number">1</div>
                <h3 class="step-title">Share Your Skill</h3>
                <p class="step-desc">List what you are good at: sewing, math lessons, home repairs, baking, hair styling, etc. It's completely free to post.</p>
            </div>
            
            <div class="step-card" id="step-2">
                <div class="step-number">2</div>
                <h3 class="step-title">State Your Needs</h3>
                <p class="step-desc">Specify exactly what skills or services you want to receive in return. You don't need a single Cent to trade.</p>
            </div>
            
            <div class="step-card" id="step-3">
                <div class="step-number">3</div>
                <h3 class="step-title">Barter & Exchange</h3>
                <p class="step-desc">Browse local listings, find a trade you like, click "Request Trade", negotiate coordinates, and exchange your value!</p>
            </div>
        </div>
    </div>
</section>

<!-- Stories/Testimonials -->
<section class="section" id="stories">
    <div class="container">
        <div class="section-header">
            <span class="section-subtitle">Real Kasi Success</span>
            <h2 class="section-title">Barter Success Stories</h2>
        </div>
        
        <div class="testimonials-grid">
            <div class="testimonial-card" id="story-1">
                <p class="testimonial-text">"My kitchen sink was leaking and causing damp problems. Sipho from Soweto came over and fixed it in 2 hours. In return, I sewed two beautiful school uniforms for his twins. We both got exactly what we needed without paying cash!"</p>
                <div class="testimonial-user">
                    <div class="testimonial-avatar">ZK</div>
                    <div>
                        <div class="testimonial-name">Zanele Khumalo</div>
                        <div class="testimonial-role">Dressmaker • Alexandra</div>
                        <span class="testimonial-badge">Traded with Sipho</span>
                    </div>
                </div>
            </div>
            
            <div class="testimonial-card" id="story-2">
                <p class="testimonial-text">"I wanted to build an online store for my bakery but could not afford a developer. I found Lerato on KasiConnect, who set up my site and social media. In return, I gave her 6 weekend baking lessons. An incredible barter!"</p>
                <div class="testimonial-user">
                    <div class="testimonial-avatar">TM</div>
                    <div>
                        <div class="testimonial-name">Thabo Maseko</div>
                        <div class="testimonial-role">Electrician • Umlazi</div>
                        <span class="testimonial-badge">Traded with Lerato</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call To Action -->
<section class="cta-section">
    <div class="container">
        <div class="cta-card" id="cta-block">
            <h2>Ready to Trade Your Talent?</h2>
            <p>Join thousands of township builders exchanging services, building networks, and developing their local economies cash-free.</p>
            <div class="cta-buttons">
                <a href="register.php" class="btn btn--primary" id="cta-join">Create Free Account</a>
                <a href="index.php#explore-skills" class="btn btn--secondary" id="cta-explore">Browse Skill Market</a>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
