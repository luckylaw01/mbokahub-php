<?php
/**
 * MbokaHub - Main Dashboard
 * Bilingual Artisan & TVET Marketplace
 */
require_once 'includes/db_connect.php';
require_once 'includes/translations.php';
require_once 'includes/rating_helper.php';
session_start();

// Handle Language Switching
if (isset($_GET['lang'])) {
    $_SESSION['current_lang'] = $_GET['lang'] === 'sw' ? 'sw' : 'en';
}
$current_lang = $_SESSION['current_lang'] ?? 'en';
$t = $lang[$current_lang];

// Check for Remember Me cookie if not logged in
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];
    try {
        $stmt = $pdo->prepare("SELECT id, user_name, role, first_name, last_name FROM users WHERE remember_token = ? LIMIT 1");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['user_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['first_name'] . ' ' . $user['last_name'];
        }
    } catch (PDOException $e) {
        // Silently fail cookie login
    }
}

// Current User State
$is_logged_in = isset($_SESSION['user_id']);
$user_id = $is_logged_in ? (int)$_SESSION['user_id'] : 0;
$user_name = $is_logged_in ? $_SESSION['name'] : '';
$user_role = $is_logged_in ? $_SESSION['role'] : 'hirer';

// Initial Dashboard View logic
$initial_view = ($user_role === 'fundi' || $user_role === 'contractor') ? 'work' : 'hire';

// Redirect Admin to their specialized dashboard
if ($user_role === 'admin') {
    header("Location: admin/index.php");
    exit();
}

// Search & Filter inputs
$search = trim($_GET['search'] ?? '');
$category_filter = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : null;

// Fetch Categories
try {
    $categories = $pdo->query("SELECT id, name_en, name_sw, icon_class FROM categories ORDER BY id ASC")->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Fetch Active Stories (Last 24 hours)
try {
    $stories = $pdo->query("
        SELECT s.id, s.media_url, s.type, s.is_verified, u.first_name
        FROM stories s
        JOIN users u ON s.user_id = u.id
        WHERE s.expires_at > CURRENT_TIMESTAMP
        ORDER BY s.created_at DESC
        LIMIT 10
    ")->fetchAll();
} catch (PDOException $e) {
    $stories = [];
}

// Fetch Top Fundis for Hirer View
$fundis_feed = [];
try {
    $query = "
        SELECT u.id AS user_id, u.first_name, u.last_name, u.user_name,
               f.location, f.rating, f.review_count, f.avatar_url, f.is_verified, f.tvet_level, f.bio,
               c.icon_class, IFNULL(c.name_" . ($current_lang === 'sw' ? 'sw' : 'en') . ", 'Artisan') AS specialization
        FROM users u
        JOIN fundi_profiles f ON u.id = f.user_id
        LEFT JOIN categories c ON f.category_id = c.id
        WHERE u.role = 'fundi'
    ";
    $params = [];
    if ($search !== '') {
        $query .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR f.bio LIKE ? OR f.location LIKE ?)";
        $like = "%$search%";
        $params = [$like, $like, $like, $like];
    }
    if ($category_filter !== null) {
        $query .= " AND f.category_id = ?";
        $params[] = $category_filter;
    }
    $query .= " ORDER BY f.is_verified DESC, f.rating DESC LIMIT 9";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $fundis_feed = $stmt->fetchAll();
} catch (PDOException $e) {
    $fundis_feed = [];
}

// Fetch Open Jobs for Work View
$jobs_feed = [];
try {
    $stmt = $pdo->prepare("
        SELECT j.id, j.title, j.description, j.location, j.budget_range, j.urgency, j.created_at,
               c.name_en AS category_name, c.icon_class,
               (SELECT id FROM job_bids WHERE job_id = j.id AND fundi_id = ? LIMIT 1) AS user_bid_id
        FROM jobs j
        JOIN categories c ON j.category_id = c.id
        WHERE j.status = 'open'
        ORDER BY j.created_at DESC
        LIMIT 8
    ");
    $stmt->execute([$user_id]);
    $jobs_feed = $stmt->fetchAll();
} catch (PDOException $e) {
    $jobs_feed = [];
}

// Fundi Dashboard Metrics (real data when logged in as fundi)
$fundi_stats = ['open_jobs' => count($jobs_feed), 'my_bids' => 0, 'rating' => '5.0', 'reviews' => 0];
if ($is_logged_in && ($user_role === 'fundi' || $user_role === 'contractor')) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM job_bids WHERE fundi_id = ?");
        $stmt->execute([$user_id]);
        $fundi_stats['my_bids'] = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT rating, review_count FROM fundi_profiles WHERE user_id = ? LIMIT 1");
        $stmt->execute([$user_id]);
        $fp = $stmt->fetch();
        if ($fp) {
            $fundi_stats['rating'] = $fp['rating'] ? number_format((float)$fp['rating'], 1) : 'New';
            $fundi_stats['reviews'] = (int)$fp['review_count'];
        }
    } catch (PDOException $e) {
        // Fallback to defaults
    }
}

$page_title = "Find Your Expert Fundi";
include 'includes/header.php';
?>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-5 md:py-8">

        <?php if ($is_logged_in): ?>
        <!-- Personalized Greeting -->
        <div class="mb-6 md:mb-8 bg-gradient-to-r from-[#0A2A5E] via-[#0052A5] to-[#F97316] rounded-3xl p-5 sm:p-7 md:p-8 text-white relative overflow-hidden shadow-xl shadow-blue-900/15">
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl sm:text-3xl md:text-4xl font-black tracking-tight">
                        Habari, <?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?>!
                    </h2>
                    <p class="text-blue-100 font-medium text-xs sm:text-sm mt-1">
                        Karibu back to your MbokaHub workspace.
                    </p>
                </div>
                <div class="bg-white/15 backdrop-blur-md px-4 py-2.5 rounded-2xl border border-white/20 w-fit">
                    <p class="text-[10px] uppercase tracking-widest text-orange-200 font-bold"><?php echo date("l, d M Y"); ?></p>
                    <p class="text-sm font-extrabold text-white"><?php echo ($user_role === 'fundi' || $user_role === 'contractor') ? 'Expert Dashboard' : 'Client Dashboard'; ?></p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Compact Spotlights & Role Switcher Row -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6 md:mb-8">
            <!-- Spotlights Strip -->
            <section class="flex items-center gap-3 overflow-x-auto no-scrollbar py-1">
                <div class="flex-shrink-0 flex items-center gap-2 pr-2 border-r border-slate-200">
                    <span class="vibrant-gradient w-1.5 h-5 rounded-full"></span>
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#0A2A5E]">Spotlights</span>
                </div>

                <?php if ($is_logged_in): ?>
                <a href="profile.php" class="flex-shrink-0 flex items-center gap-2 bg-white hover:bg-orange-50 border border-slate-200/80 hover:border-orange-300 px-3 py-1.5 rounded-full transition-colors group">
                    <span class="w-7 h-7 rounded-full bg-orange-50 flex items-center justify-center text-orange-500 group-hover:bg-orange-500 group-hover:text-white transition-colors">
                        <i class="fas fa-plus text-xs"></i>
                    </span>
                    <span class="text-xs font-bold text-slate-700">Add Story</span>
                </a>
                <?php endif; ?>

                <?php if (empty($stories)): ?>
                <div class="flex-shrink-0 flex items-center gap-2.5 bg-white border border-blue-100 shadow-sm px-3 py-1.5 rounded-full">
                    <div class="w-7 h-7 rounded-full p-0.5 vibrant-gradient">
                        <img src="https://ui-avatars.com/api/?name=Mboka+Hub&background=0A2A5E&color=fff&size=64"
                             width="28" height="28" alt="MbokaHub"
                             class="w-full h-full rounded-full object-cover">
                    </div>
                    <span class="text-xs font-bold text-[#0A2A5E]">Welcome to MbokaHub!</span>
                </div>
                <?php else: ?>
                    <?php foreach ($stories as $story): ?>
                    <div class="flex-shrink-0 flex items-center gap-2 bg-white border border-slate-100 shadow-sm px-2.5 py-1.5 rounded-full cursor-pointer hover:border-orange-300 transition-colors">
                        <div class="w-7 h-7 p-0.5 rounded-full <?php echo $story['type'] === 'fundi_work' ? 'vibrant-gradient' : 'bg-gradient-to-tr from-orange-500 to-amber-400'; ?>">
                            <img src="<?php echo htmlspecialchars($story['media_url']); ?>"
                                 width="28" height="28" loading="lazy"
                                 onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($story['first_name']); ?>&background=0052A5&color=fff&size=64'"
                                 alt="<?php echo htmlspecialchars($story['first_name']); ?>"
                                 class="w-full h-full rounded-full object-cover">
                        </div>
                        <span class="text-xs font-bold text-slate-700 max-w-[90px] truncate"><?php echo htmlspecialchars($story['first_name']); ?></span>
                        <?php if (!empty($story['is_verified'])): ?>
                        <i class="fas fa-check-circle text-[#0052A5] text-[10px]"></i>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <!-- Role Switcher -->
            <div class="flex-shrink-0 self-start lg:self-auto bg-white shadow-sm border border-slate-200/80 rounded-full p-1 flex items-center gap-1">
                <button id="btn-hire" onclick="switchView('hire')"
                        class="px-4 sm:px-6 py-2 rounded-full font-bold text-xs sm:text-sm whitespace-nowrap transition-all flex items-center gap-2 <?php echo $initial_view === 'hire' ? 'bg-slate-900 text-white shadow-lg' : 'text-slate-500 hover:bg-slate-100'; ?>">
                    <i class="fas fa-search text-[11px]"></i>
                    <?php echo $t['btn_hire']; ?>
                </button>
                <button id="btn-work" onclick="switchView('work')"
                        class="px-4 sm:px-6 py-2 rounded-full font-bold text-xs sm:text-sm whitespace-nowrap transition-all flex items-center gap-2 <?php echo $initial_view === 'work' ? 'bg-slate-900 text-white shadow-lg' : 'text-slate-500 hover:bg-slate-100'; ?>">
                    <i class="fas fa-briefcase text-[11px]"></i>
                    <?php echo $t['btn_work']; ?>
                </button>
            </div>
        </div>

        <!-- Hirer View -->
        <div id="hirer-view" class="<?php echo $initial_view === 'work' ? 'hidden' : ''; ?>">
            <!-- Hero / Search Banner with Blended Photo Slider -->
            <section class="relative mb-8 md:mb-12">
                <div class="relative bg-white p-5 sm:p-8 lg:p-10 rounded-3xl md:rounded-[2.5rem] shadow-xl shadow-blue-900/5 border border-blue-100/80 overflow-hidden">
                    <!-- Vivid Dual-Tone Gradient Mesh -->
                    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_left,rgba(0,82,165,0.10),transparent_50%),radial-gradient(circle_at_bottom_right,rgba(249,115,22,0.12),transparent_50%)]"></div>

                    <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-center">
                        <!-- Left: Headline, Search & Quick Chips -->
                        <div class="lg:col-span-7 text-center lg:text-left">
                            <h2 class="text-3xl sm:text-4xl xl:text-5xl font-extrabold mb-3 tracking-tight text-[#0A2A5E] leading-[1.12]">
                                <?php echo $t['hero_title']; ?>
                            </h2>
                            <p class="text-slate-600 text-xs sm:text-sm md:text-base font-medium mb-5 md:mb-6 max-w-xl mx-auto lg:mx-0">
                                Connect with verified plumbers, electricians, carpenters, and skilled technicians across Kenya.
                            </p>

                            <form action="index.php" method="GET" onsubmit="event.preventDefault(); triggerHomeLiveSearch();" class="relative flex items-center bg-slate-50/90 p-1.5 sm:p-2 rounded-2xl border border-slate-200/90 focus-within:border-[#0052A5]/50 focus-within:bg-white focus-within:shadow-lg focus-within:shadow-blue-500/10 transition-all">
                                <div class="relative flex-1 flex items-center">
                                    <i class="fas fa-search absolute left-4 text-[#0052A5] text-sm"></i>
                                    <input type="text" id="home-search-input" name="search" autocomplete="off"
                                           placeholder="<?php echo $t['search_placeholder']; ?>"
                                           value="<?php echo htmlspecialchars($search); ?>"
                                           class="w-full bg-transparent pl-11 pr-10 py-3 text-sm md:text-base font-medium text-slate-800 placeholder:text-slate-400 focus:outline-none">
                                    <span id="home-search-spinner" class="hidden absolute right-3 text-[#0052A5] text-sm">
                                        <i class="fas fa-circle-notch fa-spin"></i>
                                    </span>
                                    <button type="button" id="home-search-clear" onclick="clearHomeSearch()" aria-label="Clear search"
                                            class="<?php echo $search === '' ? 'hidden' : ''; ?> absolute right-3 w-6 h-6 rounded-full bg-slate-200/80 hover:bg-orange-500 hover:text-white text-slate-600 flex items-center justify-center text-[10px] transition-colors">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </form>

                            <!-- Category Filter Chips & Post Job CTA -->
                            <div class="mt-4 flex flex-wrap items-center justify-center lg:justify-start gap-2">
                                <a href="index.php"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition-all <?php echo ($category_filter === null && $search === '') ? 'bg-[#0A2A5E] text-white border-[#0A2A5E] shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-orange-400 hover:text-orange-600'; ?>">
                                    <i class="fas fa-th-large text-[11px] <?php echo ($category_filter === null && $search === '') ? 'text-orange-400' : 'text-[#0052A5]'; ?>"></i>
                                    All
                                </a>

                                <?php foreach ($categories as $quick_cat): ?>
                                <a href="index.php?category=<?php echo (int)$quick_cat['id']; ?>"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border transition-all <?php echo ($category_filter === (int)$quick_cat['id']) ? 'bg-[#0052A5] text-white border-[#0052A5] shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-orange-400 hover:text-orange-600'; ?>">
                                    <i class="fas <?php echo htmlspecialchars($quick_cat['icon_class']); ?> text-[11px] <?php echo ($category_filter === (int)$quick_cat['id']) ? 'text-orange-300' : 'text-[#0052A5]'; ?>"></i>
                                    <?php echo htmlspecialchars($quick_cat['name_' . $current_lang]); ?>
                                </a>
                                <?php endforeach; ?>

                                <?php if ($category_filter !== null || $search !== ''): ?>
                                <a href="index.php" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold text-rose-600 bg-rose-50 border border-rose-200/70 hover:bg-rose-100 transition-colors">
                                    <i class="fas fa-times text-[10px]"></i> Clear
                                </a>
                                <?php endif; ?>

                                <?php if ($is_logged_in && $_SESSION['role'] === 'hirer'): ?>
                                <button onclick="openPostJobWizard()" class="inline-flex items-center gap-1.5 vibrant-blue text-white px-4 py-1.5 rounded-full font-bold text-xs shadow-md shadow-blue-900/20 hover:opacity-95 transition-all">
                                    <i class="fas fa-plus-circle text-orange-400"></i>
                                    <?php echo $t['post_job']; ?>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Right: Blended Photo Slider (Responsive on Mobile & Desktop) -->
                        <div class="lg:col-span-5">
                            <div id="hero-slider" class="relative h-52 sm:h-64 lg:h-[340px] rounded-2xl md:rounded-3xl overflow-hidden bg-[#0A2A5E] shadow-xl shadow-blue-950/15 border border-slate-200/60 group">
                                <!-- Slide 1 -->
                                <div class="hero-slide absolute inset-0 transition-opacity duration-700 opacity-100">
                                    <img src="https://images.unsplash.com/photo-1504307651254-35680f356dfd?q=80&w=1200&auto=format&fit=crop"
                                         alt="Masonry & Construction Experts"
                                         class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#0A2A5E]/90 via-[#0A2A5E]/20 to-transparent"></div>
                                    <div class="absolute bottom-4 left-4 right-16 text-white">
                                        <span class="inline-block text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-orange-500 text-white mb-1">Masonry &amp; Build</span>
                                        <p class="text-sm sm:text-base font-extrabold leading-snug">TVET-Certified Builders &amp; Contractors</p>
                                    </div>
                                </div>

                                <!-- Slide 2 -->
                                <div class="hero-slide absolute inset-0 transition-opacity duration-700 opacity-0 pointer-events-none">
                                    <img src="https://images.unsplash.com/photo-1621905252507-b35492cc74b4?q=80&w=1200&auto=format&fit=crop"
                                         loading="lazy" alt="Licensed Electrical Technicians"
                                         class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#0A2A5E]/90 via-[#0A2A5E]/20 to-transparent"></div>
                                    <div class="absolute bottom-4 left-4 right-16 text-white">
                                        <span class="inline-block text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-[#0052A5] text-white mb-1">Electrical</span>
                                        <p class="text-sm sm:text-base font-extrabold leading-snug">Safe, Licensed Wiring &amp; Solar Pros</p>
                                    </div>
                                </div>

                                <!-- Slide 3 -->
                                <div class="hero-slide absolute inset-0 transition-opacity duration-700 opacity-0 pointer-events-none">
                                    <img src="https://images.unsplash.com/photo-1585704032915-c3400ca199e7?q=80&w=1200&auto=format&fit=crop"
                                         loading="lazy" alt="Precision Plumbing"
                                         class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#0A2A5E]/90 via-[#0A2A5E]/20 to-transparent"></div>
                                    <div class="absolute bottom-4 left-4 right-16 text-white">
                                        <span class="inline-block text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-orange-500 text-white mb-1">Plumbing</span>
                                        <p class="text-sm sm:text-base font-extrabold leading-snug">Fast Repairs &amp; Modern Piping</p>
                                    </div>
                                </div>

                                <!-- Slide 4 -->
                                <div class="hero-slide absolute inset-0 transition-opacity duration-700 opacity-0 pointer-events-none">
                                    <img src="https://images.unsplash.com/photo-1530124566582-a618bc2615dc?q=80&w=1200&auto=format&fit=crop"
                                         loading="lazy" alt="Master Carpentry"
                                         class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#0A2A5E]/90 via-[#0A2A5E]/20 to-transparent"></div>
                                    <div class="absolute bottom-4 left-4 right-16 text-white">
                                        <span class="inline-block text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-[#0052A5] text-white mb-1">Carpentry</span>
                                        <p class="text-sm sm:text-base font-extrabold leading-snug">Custom Woodwork &amp; Cabinetry</p>
                                    </div>
                                </div>

                                <!-- Top Verified Badge -->
                                <div class="absolute top-3 left-3 z-10 bg-white/95 backdrop-blur-md px-3 py-1 rounded-full shadow-md flex items-center gap-1.5 text-[10px] font-extrabold text-[#0A2A5E]">
                                    <i class="fas fa-shield-check text-[#0052A5]"></i>
                                    Verified Artisans
                                </div>

                                <!-- Slider Controls -->
                                <div class="absolute bottom-4 right-3 z-10 flex items-center gap-1.5">
                                    <button type="button" onclick="moveHeroSlide(-1)" aria-label="Previous slide"
                                            class="w-7 h-7 rounded-full bg-white/20 hover:bg-orange-500 text-white backdrop-blur-md flex items-center justify-center transition-colors">
                                        <i class="fas fa-chevron-left text-[10px]"></i>
                                    </button>
                                    <button type="button" onclick="moveHeroSlide(1)" aria-label="Next slide"
                                            class="w-7 h-7 rounded-full bg-white/20 hover:bg-orange-500 text-white backdrop-blur-md flex items-center justify-center transition-colors">
                                        <i class="fas fa-chevron-right text-[10px]"></i>
                                    </button>
                                </div>

                                <!-- Slide Dots -->
                                <div class="absolute top-3.5 right-3.5 z-10 flex items-center gap-1" id="hero-slider-dots">
                                    <button type="button" onclick="goHeroSlide(0)" aria-label="Slide 1" class="w-4 h-1.5 rounded-full bg-orange-500 transition-all"></button>
                                    <button type="button" onclick="goHeroSlide(1)" aria-label="Slide 2" class="w-1.5 h-1.5 rounded-full bg-white/60 transition-all"></button>
                                    <button type="button" onclick="goHeroSlide(2)" aria-label="Slide 3" class="w-1.5 h-1.5 rounded-full bg-white/60 transition-all"></button>
                                    <button type="button" onclick="goHeroSlide(3)" aria-label="Slide 4" class="w-1.5 h-1.5 rounded-full bg-white/60 transition-all"></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Discover Fundis (Active Feed) -->
            <section class="mb-10 md:mb-14">
                <div class="flex items-center justify-between mb-5 px-1">
                    <div>
                        <h3 class="text-lg md:text-2xl font-extrabold text-[#0A2A5E] tracking-tight flex items-center gap-2.5">
                            <span class="w-1.5 h-6 rounded-full vibrant-blue"></span>
                            <?php echo $t['top_experts']; ?>
                        </h3>
                        <p id="fundi-feed-subtitle" class="text-xs text-slate-500 font-medium mt-0.5 <?php echo ($search !== '' || $category_filter !== null) ? '' : 'hidden'; ?>">Showing <?php echo count($fundis_feed); ?> matching expert(s)</p>
                    </div>
                    <a href="search.php" class="px-3.5 py-2 bg-white rounded-xl border border-slate-200/80 shadow-sm text-xs font-bold text-[#0A2A5E] hover:text-orange-600 hover:border-orange-300 transition-all flex items-center gap-1.5">
                        <i class="fas fa-sliders text-xs text-orange-500"></i> Filter
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6" id="fundi-feed">
                    <?php if (empty($fundis_feed)): ?>
                        <div class="col-span-full py-12 text-center bg-white rounded-3xl border-2 border-dashed border-slate-200">
                            <i class="fas fa-user-tie text-3xl text-slate-300 mb-3"></i>
                            <p class="text-slate-600 text-sm font-bold">No matching experts found.</p>
                            <a href="index.php" class="inline-block mt-3 text-xs font-bold text-[#0052A5] hover:text-orange-600 hover:underline">Reset filters</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($fundis_feed as $fundi):
                            $full_name = trim($fundi['first_name'] . ' ' . $fundi['last_name']);
                            $initials = strtoupper(substr($fundi['first_name'], 0, 1) . substr($fundi['last_name'], 0, 1));
                            $raw_avatar = trim((string)($fundi['avatar_url'] ?? ''));
                            $avatar_src = $raw_avatar !== '' ? ltrim(preg_replace('#^/?mbokahub(-php)?/#i', '', $raw_avatar), '/') : '';
                            $has_avatar = $avatar_src !== '';
                            $raw_tvet = trim((string)($fundi['tvet_level'] ?? ''));
                            $show_tvet = ($raw_tvet !== '' && strtolower($raw_tvet) !== 'none');
                        ?>
                        <div onclick="openFundiModal(<?php echo (int)$fundi['user_id']; ?>)"
                             class="bg-white rounded-2xl md:rounded-3xl border border-slate-100 shadow-sm hover:border-blue-200 hover:shadow-xl hover:shadow-blue-900/10 hover:-translate-y-0.5 transition-all cursor-pointer group flex flex-col h-full overflow-hidden">

                            <?php if ($has_avatar): ?>
                            <!-- Big Photo Header with Name Overlaid in Front -->
                            <div class="relative h-48 sm:h-52 w-full bg-[#0A2A5E] overflow-hidden shrink-0">
                                <img src="<?php echo htmlspecialchars($avatar_src); ?>"
                                     loading="lazy"
                                     onerror="this.parentElement.style.display='none'; this.parentElement.nextElementSibling.style.display='flex';"
                                     alt="<?php echo htmlspecialchars($full_name); ?>"
                                     class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500">
                                <div class="absolute inset-0 bg-gradient-to-t from-[#0A2A5E]/95 via-[#0A2A5E]/35 to-transparent"></div>

                                <?php if (!empty($fundi['is_verified'])): ?>
                                <span class="absolute top-3 right-3 bg-[#0052A5]/90 backdrop-blur-sm text-white px-2.5 py-1 rounded-full text-[10px] font-bold flex items-center gap-1 shadow-md">
                                    <i class="fas fa-check-circle text-orange-300"></i> <?php echo $t['verified']; ?>
                                </span>
                                <?php endif; ?>

                                <div class="absolute inset-x-0 bottom-0 p-4 text-white">
                                    <div class="flex items-center gap-1.5 mb-0.5">
                                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-orange-400">
                                            <?php echo htmlspecialchars($fundi['specialization']); ?>
                                        </span>
                                        <?php if ($show_tvet): ?>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white/15 text-blue-100 capitalize backdrop-blur-sm">
                                            <?php echo htmlspecialchars($raw_tvet); ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    <h4 class="font-extrabold text-lg leading-tight truncate group-hover:text-orange-300 transition-colors">
                                        <?php echo htmlspecialchars($full_name); ?>
                                    </h4>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Fallback / No-Photo Header -->
                            <div class="<?php echo $has_avatar ? 'hidden' : 'flex'; ?> items-start gap-3.5 p-5 pb-0 mb-3">
                                <div class="relative shrink-0">
                                    <div class="w-[52px] h-[52px] vibrant-gradient rounded-2xl flex items-center justify-center text-white text-base font-bold shadow-sm">
                                        <?php echo htmlspecialchars($initials); ?>
                                    </div>
                                    <?php if (!empty($fundi['is_verified'])): ?>
                                    <span class="absolute -bottom-1 -right-1 w-5 h-5 bg-[#0052A5] text-white rounded-full flex items-center justify-center text-[10px] ring-2 ring-white" title="<?php echo $t['verified']; ?>">
                                        <i class="fas fa-check"></i>
                                    </span>
                                    <?php endif; ?>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <h4 class="font-bold text-base text-[#0A2A5E] group-hover:text-[#0052A5] transition-colors truncate">
                                        <?php echo htmlspecialchars($full_name); ?>
                                    </h4>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                        <span class="text-[11px] font-extrabold uppercase text-orange-600 tracking-wide">
                                            <?php echo htmlspecialchars($fundi['specialization']); ?>
                                        </span>
                                        <?php if ($show_tvet): ?>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 text-[#0052A5] capitalize">
                                            <?php echo htmlspecialchars($raw_tvet); ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Card Body -->
                            <div class="p-5 <?php echo $has_avatar ? 'pt-4' : 'pt-1'; ?> flex flex-col flex-1">
                                <div class="mb-3 flex items-center gap-1.5">
                                    <?php echo renderRating($fundi['rating']); ?>
                                    <?php if (!empty($fundi['review_count'])): ?>
                                    <span class="text-[11px] text-slate-400 font-semibold">(<?php echo (int)$fundi['review_count']; ?>)</span>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($fundi['bio'])): ?>
                                <p class="text-xs text-slate-500 line-clamp-2 mb-4 leading-relaxed">
                                    <?php echo htmlspecialchars($fundi['bio']); ?>
                                </p>
                                <?php endif; ?>

                                <div class="flex flex-wrap items-center gap-2 text-slate-600 text-xs font-medium mt-auto mb-4">
                                    <span class="bg-orange-50/70 text-orange-700 px-2.5 py-1 rounded-lg flex items-center gap-1.5">
                                        <i class="fas fa-location-dot text-orange-500"></i>
                                        <?php echo htmlspecialchars($fundi['location'] ?: 'Kenya'); ?>
                                    </span>
                                    <?php if (!empty($fundi['is_verified'])): ?>
                                    <span class="bg-blue-50 text-[#0052A5] px-2.5 py-1 rounded-lg flex items-center gap-1.5">
                                        <i class="fas fa-certificate text-[#0052A5]"></i>
                                        <?php echo $t['verified']; ?>
                                    </span>
                                    <?php endif; ?>
                                </div>

                                <button type="button" onclick="event.stopPropagation(); openFundiModal(<?php echo (int)$fundi['user_id']; ?>)"
                                        class="w-full py-2.5 md:py-3 bg-[#0A2A5E] text-white rounded-xl font-bold text-xs md:text-sm hover:bg-orange-500 transition-colors shadow-sm">
                                    <?php echo $t['view_portfolio']; ?>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <!-- Fundi View (Work Dashboard) -->
        <div id="fundi-view" class="<?php echo $initial_view === 'hire' ? 'hidden' : ''; ?>">
            <!-- Fundi Stats Row -->
            <section class="grid grid-cols-1 sm:grid-cols-3 gap-4 md:gap-6 mb-8">
                <div class="vibrant-blue p-6 rounded-3xl shadow-lg shadow-blue-900/20 text-white relative overflow-hidden">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 bg-white/15 rounded-xl flex items-center justify-center">
                            <i class="fas fa-briefcase text-base text-orange-300"></i>
                        </div>
                        <h4 class="font-bold uppercase tracking-wider text-xs text-blue-100"><?php echo $t['active_jobs']; ?></h4>
                    </div>
                    <p class="text-3xl font-black"><?php echo (int)$fundi_stats['open_jobs']; ?></p>
                    <p class="text-xs text-blue-100 font-medium mt-1">Open opportunities now</p>
                </div>

                <div class="vibrant-orange p-6 rounded-3xl shadow-lg shadow-orange-500/20 text-white relative overflow-hidden">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center">
                            <i class="fas fa-paper-plane text-base text-white"></i>
                        </div>
                        <h4 class="font-bold uppercase tracking-wider text-xs text-orange-100">My Proposals</h4>
                    </div>
                    <p class="text-3xl font-black"><?php echo (int)$fundi_stats['my_bids']; ?></p>
                    <p class="text-xs text-orange-100 font-medium mt-1">Submitted job bids</p>
                </div>

                <div class="bg-gradient-to-br from-[#0284c7] to-[#0052A5] p-6 rounded-3xl shadow-lg shadow-sky-600/20 text-white relative overflow-hidden">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center">
                            <i class="fas fa-star text-base text-amber-300"></i>
                        </div>
                        <h4 class="font-bold uppercase tracking-wider text-xs text-sky-100"><?php echo $t['trust_index']; ?></h4>
                    </div>
                    <p class="text-3xl font-black"><?php echo htmlspecialchars((string)$fundi_stats['rating']); ?></p>
                    <p class="text-xs text-sky-100 font-medium mt-1">Based on <?php echo (int)$fundi_stats['reviews']; ?> reviews</p>
                </div>
            </section>

            <!-- Job Pipeline / Requests -->
            <section class="bg-white rounded-3xl p-5 sm:p-8 border border-slate-100 shadow-sm">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg md:text-2xl font-extrabold text-[#0A2A5E]"><?php echo $t['new_requests']; ?></h3>
                    <a href="jobs.php" class="bg-blue-50 text-[#0052A5] px-4 py-2 rounded-full font-bold text-xs hover:bg-[#0052A5] hover:text-white transition-colors">
                        Browse All Jobs
                    </a>
                </div>

                <div class="space-y-4">
                    <?php if (empty($jobs_feed)): ?>
                        <div class="py-12 text-center bg-slate-50 rounded-2xl border-2 border-dashed border-slate-200">
                            <i class="fas fa-hammer text-3xl text-slate-300 mb-3"></i>
                            <p class="text-slate-500 text-sm font-bold">No open jobs available right now.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($jobs_feed as $job): ?>
                        <div class="group flex flex-col p-4 sm:p-6 rounded-2xl bg-slate-50 border border-slate-100 hover:border-orange-300 hover:bg-white hover:shadow-md transition-all">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-3">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 bg-white rounded-2xl shadow-sm flex items-center justify-center shrink-0">
                                        <i class="fas <?php echo htmlspecialchars($job['icon_class']); ?> text-xl text-[#0052A5]"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <h5 class="font-bold text-base md:text-lg text-[#0A2A5E] truncate"><?php echo htmlspecialchars($job['title']); ?></h5>
                                            <?php if ($job['urgency'] === 'emergency'): ?>
                                                <span class="bg-rose-100 text-rose-600 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase"><?php echo $t['emergency']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-slate-500 text-xs font-medium flex flex-wrap items-center gap-2">
                                            <span><i class="fas fa-location-dot text-orange-500 mr-1"></i><?php echo htmlspecialchars($job['location']); ?></span>
                                            <span class="text-slate-300">&bull;</span>
                                            <span><i class="fas fa-wallet text-[#0052A5] mr-1"></i>KES <?php echo htmlspecialchars($job['budget_range']); ?></span>
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2.5 shrink-0">
                                    <button onclick="openJobModal(<?php echo (int)$job['id']; ?>)"
                                            class="flex-1 md:flex-none bg-white border border-slate-200 text-[#0A2A5E] px-4 py-2.5 rounded-xl font-bold text-xs hover:bg-[#0A2A5E] hover:text-white transition-all">
                                        <?php echo $t['view_details']; ?>
                                    </button>
                                    <?php if (!empty($job['user_bid_id'])): ?>
                                        <button disabled class="flex-1 md:flex-none bg-slate-200 text-slate-500 px-5 py-2.5 rounded-xl font-bold text-xs cursor-not-allowed">
                                            <i class="fas fa-check-circle mr-1"></i>Applied
                                        </button>
                                    <?php else: ?>
                                        <button onclick="openJobModal(<?php echo (int)$job['id']; ?>)"
                                                class="flex-1 md:flex-none vibrant-orange text-white px-5 py-2.5 rounded-xl font-bold text-xs shadow-sm hover:opacity-95 transition-all">
                                            <?php echo $t['place_bid']; ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed line-clamp-2">
                                <?php echo htmlspecialchars($job['description']); ?>
                            </p>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>

    </main>

    <!-- Global Detailed Modal (Fundi/Job) -->
    <div id="info-modal" class="fixed inset-0 z-[100] hidden">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" onclick="closeModal()"></div>
        <div class="absolute bottom-0 md:bottom-auto md:top-1/2 md:left-1/2 md:-translate-x-1/2 md:-translate-y-1/2 w-full md:max-w-2xl bg-white rounded-t-3xl md:rounded-3xl shadow-2xl overflow-hidden">
            <div id="modal-content" class="p-6 sm:p-8 md:p-10 max-h-[90vh] overflow-y-auto no-scrollbar">
                <!-- Content injected via JS -->
            </div>
            <button onclick="closeModal()" aria-label="Close modal" class="absolute top-5 right-5 w-9 h-9 bg-slate-100 rounded-full flex items-center justify-center text-slate-500 hover:bg-rose-500 hover:text-white transition-all">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <!-- Job Post Wizard Template (Hidden) -->
    <template id="job-wizard-template">
        <div class="space-y-6" id="post-job-form">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-black text-[#0A2A5E]">Post a Job</h2>
                <div class="flex gap-1" id="wizard-steps-indicator">
                    <div class="w-8 h-1.5 rounded-full bg-orange-500"></div>
                    <div class="w-8 h-1.5 rounded-full bg-slate-200"></div>
                    <div class="w-8 h-1.5 rounded-full bg-slate-200"></div>
                </div>
            </div>

            <!-- Step 1: Basic Info -->
            <div id="step-1" class="wizard-step">
                <p class="text-xs font-bold text-orange-600 uppercase tracking-widest mb-1">Step 1 of 3</p>
                <h3 class="text-lg font-bold mb-4">What do you need help with?</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-400 mb-1.5">Job Title</label>
                        <input type="text" id="job-title" placeholder="e.g. Fix leaking sink in kitchen"
                               class="w-full bg-slate-50 border-2 border-transparent focus:border-[#0052A5]/30 rounded-xl p-4 text-sm font-semibold outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-400 mb-1.5">Category</label>
                        <select id="job-category" class="w-full bg-slate-50 border-2 border-transparent focus:border-[#0052A5]/30 rounded-xl p-4 text-sm font-semibold outline-none transition-all cursor-pointer">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo (int)$cat['id']; ?>"><?php echo htmlspecialchars($cat['name_en']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Step 2: Details & Urgency -->
            <div id="step-2" class="wizard-step hidden">
                <p class="text-xs font-bold text-orange-600 uppercase tracking-widest mb-1">Step 2 of 3</p>
                <h3 class="text-lg font-bold mb-4">How urgent is it?</h3>
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <label class="cursor-pointer group">
                            <input type="radio" name="urgency" value="standard" checked class="hidden peer">
                            <div class="p-4 rounded-xl border-2 border-slate-100 bg-white peer-checked:border-[#0052A5] peer-checked:bg-blue-50/40 transition-all text-center">
                                <i class="fas fa-clock text-lg text-slate-300 group-hover:text-[#0052A5] mb-2"></i>
                                <p class="text-sm font-bold">Standard</p>
                                <p class="text-[11px] text-slate-400 font-medium">Within a week</p>
                            </div>
                        </label>
                        <label class="cursor-pointer group">
                            <input type="radio" name="urgency" value="emergency" class="hidden peer">
                            <div class="p-4 rounded-xl border-2 border-slate-100 bg-white peer-checked:border-orange-500 peer-checked:bg-orange-50/40 transition-all text-center">
                                <i class="fas fa-bolt text-lg text-slate-300 group-hover:text-orange-500 mb-2"></i>
                                <p class="text-sm font-bold">Emergency</p>
                                <p class="text-[11px] text-slate-400 font-medium">ASAP / 24hrs</p>
                            </div>
                        </label>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-400 mb-1.5">Describe the issue</label>
                        <textarea id="job-description" rows="4" placeholder="Be descriptive to get more accurate bids..."
                                  class="w-full bg-slate-50 border-2 border-transparent focus:border-[#0052A5]/30 rounded-xl p-4 text-sm font-semibold outline-none transition-all resize-none"></textarea>
                    </div>
                </div>
            </div>

            <!-- Step 3: Location & Budget -->
            <div id="step-3" class="wizard-step hidden">
                <p class="text-xs font-bold text-orange-600 uppercase tracking-widest mb-1">Step 3 of 3</p>
                <h3 class="text-lg font-bold mb-4">Where and how much?</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-400 mb-1.5">Location</label>
                        <input type="text" id="job-location" placeholder="e.g. Rongai, Nairobi"
                               class="w-full bg-slate-50 border-2 border-transparent focus:border-[#0052A5]/30 rounded-xl p-4 text-sm font-semibold outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-400 mb-1.5">Budget Range (KES)</label>
                        <input type="text" id="job-budget" placeholder="e.g. 500 - 1500"
                               class="w-full bg-slate-50 border-2 border-transparent focus:border-[#0052A5]/30 rounded-xl p-4 text-sm font-semibold outline-none transition-all font-mono">
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button id="wizard-prev" onclick="handleWizardPrev()" class="hidden flex-1 bg-slate-100 text-slate-700 py-3.5 rounded-xl font-bold text-sm hover:bg-slate-200 transition-all">
                    Back
                </button>
                <button id="wizard-next" onclick="handleWizardNext()" class="flex-[2] bg-[#0A2A5E] text-white py-3.5 rounded-xl font-bold text-sm hover:bg-[#0052A5] transition-all">
                    Continue
                </button>
                <button id="wizard-submit" onclick="submitJobRequest()" class="hidden flex-[2] vibrant-orange text-white py-3.5 rounded-xl font-bold text-sm hover:opacity-95 transition-all">
                    Post My Job
                </button>
            </div>
        </div>
    </template>

    <script>
        (function () {
            const slides = document.querySelectorAll('#hero-slider .hero-slide');
            const dots = document.querySelectorAll('#hero-slider-dots button');
            if (!slides.length) return;
            let idx = 0;
            let timer = null;

            function show(n) {
                idx = (n + slides.length) % slides.length;
                slides.forEach((s, i) => {
                    s.classList.toggle('opacity-100', i === idx);
                    s.classList.toggle('opacity-0', i !== idx);
                    s.classList.toggle('pointer-events-none', i !== idx);
                });
                dots.forEach((d, i) => {
                    d.className = i === idx
                        ? 'w-4 h-1.5 rounded-full bg-orange-500 transition-all'
                        : 'w-1.5 h-1.5 rounded-full bg-white/60 transition-all';
                });
            }

            window.moveHeroSlide = function (delta) {
                show(idx + delta);
                resetTimer();
            };
            window.goHeroSlide = function (n) {
                show(n);
                resetTimer();
            };
            function resetTimer() {
                if (timer) clearInterval(timer);
                timer = setInterval(() => show(idx + 1), 4500);
            }
            resetTimer();
        })();

        // Live Search on Homepage
        (function () {
            const input = document.getElementById('home-search-input');
            const feed = document.getElementById('fundi-feed');
            const subtitle = document.getElementById('fundi-feed-subtitle');
            const spinner = document.getElementById('home-search-spinner');
            const clearBtn = document.getElementById('home-search-clear');
            if (!input || !feed) return;

            const initialFeedHTML = feed.innerHTML;
            const initialSubtitleHTML = subtitle ? subtitle.textContent : '';
            const initialSubtitleHidden = subtitle ? subtitle.classList.contains('hidden') : true;
            let debounceTimer = null;

            function esc(str) {
                return String(str || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
            }

            function renderStars(rating) {
                const r = Math.round(Number(rating) || 0);
                let html = '<div class="flex items-center gap-0.5 text-amber-400 text-xs">';
                for (let i = 1; i <= 5; i++) {
                    html += `<i class="${i <= r ? 'fas' : 'far'} fa-star"></i>`;
                }
                return html + '</div>';
            }

            function renderArtisanCards(artisans) {
                if (!artisans.length) {
                    feed.innerHTML = `
                        <div class="col-span-full py-12 text-center bg-white rounded-3xl border-2 border-dashed border-slate-200">
                            <i class="fas fa-user-tie text-3xl text-slate-300 mb-3"></i>
                            <p class="text-slate-600 text-sm font-bold">No matching experts found.</p>
                            <button type="button" onclick="clearHomeSearch()" class="inline-block mt-3 text-xs font-bold text-[#0052A5] hover:text-orange-600 hover:underline">Reset search</button>
                        </div>`;
                    return;
                }

                feed.innerHTML = artisans.map(f => {
                    const fullName = `${f.first_name || ''} ${f.last_name || ''}`.trim();
                    const initials = ((f.first_name || '')[0] || '') + ((f.last_name || '')[0] || '');
                    const rawAvatar = (f.avatar_url || '').trim().replace(/^\/?mbokahub(-php)?\//i, '').replace(/^\/+/, '');
                    const hasAvatar = rawAvatar !== '';
                    const tvet = (f.tvet_level || '').trim();
                    const showTvet = tvet !== '' && tvet.toLowerCase() !== 'none';
                    const isVerified = Number(f.is_verified) === 1;

                    return `
                    <div onclick="openFundiModal(${Number(f.id)})"
                         class="bg-white rounded-2xl md:rounded-3xl border border-slate-100 shadow-sm hover:border-blue-200 hover:shadow-xl hover:shadow-blue-900/10 hover:-translate-y-0.5 transition-all cursor-pointer group flex flex-col h-full overflow-hidden">
                        ${hasAvatar ? `
                        <div class="relative h-48 sm:h-52 w-full bg-[#0A2A5E] overflow-hidden shrink-0">
                            <img src="${esc(rawAvatar)}" loading="lazy"
                                 onerror="this.parentElement.style.display='none'; this.parentElement.nextElementSibling.style.display='flex';"
                                 alt="${esc(fullName)}"
                                 class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500">
                            <div class="absolute inset-0 bg-gradient-to-t from-[#0A2A5E]/95 via-[#0A2A5E]/35 to-transparent"></div>
                            ${isVerified ? `<span class="absolute top-3 right-3 bg-[#0052A5]/90 backdrop-blur-sm text-white px-2.5 py-1 rounded-full text-[10px] font-bold flex items-center gap-1 shadow-md"><i class="fas fa-check-circle text-orange-300"></i> Verified</span>` : ''}
                            <div class="absolute inset-x-0 bottom-0 p-4 text-white">
                                <div class="flex items-center gap-1.5 mb-0.5">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-orange-400">${esc(f.specialty || 'Artisan')}</span>
                                    ${showTvet ? `<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white/15 text-blue-100 capitalize backdrop-blur-sm">${esc(tvet)}</span>` : ''}
                                </div>
                                <h4 class="font-extrabold text-lg leading-tight truncate group-hover:text-orange-300 transition-colors">${esc(fullName)}</h4>
                            </div>
                        </div>` : ''}

                        <div class="${hasAvatar ? 'hidden' : 'flex'} items-start gap-3.5 p-5 pb-0 mb-3">
                            <div class="relative shrink-0">
                                <div class="w-[52px] h-[52px] vibrant-gradient rounded-2xl flex items-center justify-center text-white text-base font-bold shadow-sm">${esc(initials.toUpperCase())}</div>
                                ${isVerified ? `<span class="absolute -bottom-1 -right-1 w-5 h-5 bg-[#0052A5] text-white rounded-full flex items-center justify-center text-[10px] ring-2 ring-white"><i class="fas fa-check"></i></span>` : ''}
                            </div>
                            <div class="min-w-0 flex-1">
                                <h4 class="font-bold text-base text-[#0A2A5E] group-hover:text-[#0052A5] transition-colors truncate">${esc(fullName)}</h4>
                                <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                    <span class="text-[11px] font-extrabold uppercase text-orange-600 tracking-wide">${esc(f.specialty || 'Artisan')}</span>
                                    ${showTvet ? `<span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 text-[#0052A5] capitalize">${esc(tvet)}</span>` : ''}
                                </div>
                            </div>
                        </div>

                        <div class="p-5 ${hasAvatar ? 'pt-4' : 'pt-1'} flex flex-col flex-1">
                            <div class="mb-3 flex items-center gap-1.5">
                                ${renderStars(f.rating)}
                                ${Number(f.review_count) > 0 ? `<span class="text-[11px] text-slate-400 font-semibold">(${Number(f.review_count)})</span>` : ''}
                            </div>
                            ${f.bio ? `<p class="text-xs text-slate-500 line-clamp-2 mb-4 leading-relaxed">${esc(f.bio)}</p>` : ''}
                            <div class="flex flex-wrap items-center gap-2 text-slate-600 text-xs font-medium mt-auto mb-4">
                                <span class="bg-orange-50/70 text-orange-700 px-2.5 py-1 rounded-lg flex items-center gap-1.5">
                                    <i class="fas fa-location-dot text-orange-500"></i> ${esc(f.location || 'Kenya')}
                                </span>
                                ${isVerified ? `<span class="bg-blue-50 text-[#0052A5] px-2.5 py-1 rounded-lg flex items-center gap-1.5"><i class="fas fa-certificate text-[#0052A5]"></i> Verified</span>` : ''}
                            </div>
                            <button type="button" onclick="event.stopPropagation(); openFundiModal(${Number(f.id)})"
                                    class="w-full py-2.5 md:py-3 bg-[#0A2A5E] text-white rounded-xl font-bold text-xs md:text-sm hover:bg-orange-500 transition-colors shadow-sm">
                                <?php echo $t['view_portfolio']; ?>
                            </button>
                        </div>
                    </div>`;
                }).join('');
            }

            window.triggerHomeLiveSearch = function () {
                const q = input.value.trim();
                if (clearBtn) clearBtn.classList.toggle('hidden', q === '');
                if (q === '') {
                    feed.innerHTML = initialFeedHTML;
                    if (subtitle) {
                        subtitle.textContent = initialSubtitleHTML;
                        subtitle.classList.toggle('hidden', initialSubtitleHidden);
                    }
                    return;
                }

                if (spinner) spinner.classList.remove('hidden');
                if (clearBtn) clearBtn.classList.add('hidden');

                fetch(`ajax/live_search.php?type=artisans&q=${encodeURIComponent(q)}&t=${Date.now()}`)
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            const artisans = data.artisans || [];
                            renderArtisanCards(artisans);
                            if (subtitle) {
                                subtitle.textContent = `Showing ${artisans.length} matching expert(s)`;
                                subtitle.classList.remove('hidden');
                            }
                        }
                    })
                    .catch(err => console.error('Live search error:', err))
                    .finally(() => {
                        if (spinner) spinner.classList.add('hidden');
                        if (clearBtn && input.value.trim() !== '') clearBtn.classList.remove('hidden');
                    });
            };

            window.clearHomeSearch = function () {
                input.value = '';
                triggerHomeLiveSearch();
                input.focus();
            };

            input.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(triggerHomeLiveSearch, 220);
            });
        })();
    </script>

<?php include 'includes/footer.php'; ?>
