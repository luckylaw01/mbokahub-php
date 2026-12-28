<?php
/**
 * Publicly Sharable Portfolio Page for Fundis
 * URL structure: mbokahub-php/fundi/portfolio/index.php?id=1
 */
require_once "../../includes/db_connect.php";
require_once "../../includes/translations.php";
require_once "../../includes/rating_helper.php";
session_start();

// 1. Identification
if (!isset($_GET['id'])) {
    die("Profile not specified.");
}
$view_user_id = (int)$_GET['id'];

// 2. Fetch Comprehensive Profile Data
try {
    $stmt = $pdo->prepare("
        SELECT u.first_name, u.last_name, u.created_at AS user_created,
               f.*, c.name_en AS cat_name, c.icon_class
        FROM users u
        JOIN fundi_profiles f ON u.id = f.user_id
        LEFT JOIN categories c ON f.category_id = c.id
        WHERE u.id = ? AND u.role = 'fundi'
    ");
    $stmt->execute([$view_user_id]);
    $fundi = $stmt->fetch();

    if (!$fundi) {
        die("Fundi profile not found.");
    }

    // Fetch Gallery
    $stmt = $pdo->prepare("SELECT * FROM portfolio_items WHERE user_id = ? ORDER BY completion_date DESC");
    $stmt->execute([$view_user_id]);
    $gallery = $stmt->fetchAll();

    // Fetch Experience
    $stmt = $pdo->prepare("SELECT * FROM experiences WHERE user_id = ? ORDER BY start_date DESC");
    $stmt->execute([$view_user_id]);
    $experiences = $stmt->fetchAll();

    // Fetch Certs
    $stmt = $pdo->prepare("SELECT * FROM certifications WHERE user_id = ? ORDER BY issue_date DESC");
    $stmt->execute([$view_user_id]);
    $certs = $stmt->fetchAll();

    // Fetch Gigs (Active & Completed)
    $stmt = $pdo->prepare("SELECT * FROM gigs WHERE user_id = ? ORDER BY is_active DESC, created_at DESC");
    $stmt->execute([$view_user_id]);
    $gigs = $stmt->fetchAll();
} catch (PDOException $e) {
    die("System error: " . $e->getMessage());
}

$full_name = trim($fundi['first_name'] . ' ' . $fundi['last_name']);
$initials = strtoupper(substr($fundi['first_name'], 0, 1) . substr($fundi['last_name'], 0, 1));
$raw_avatar = trim($fundi['avatar_url'] ?? '');
$profile_pic = $raw_avatar !== '' ? "../../" . ltrim($raw_avatar, '/') : '';
$location = $fundi['location'] ?: 'Kenya';
$category_name = $fundi['cat_name'] ?: 'Pro Artisan';
$raw_tvet = trim((string)($fundi['tvet_level'] ?? ''));
$tvet_level = ($raw_tvet !== '' && strtolower($raw_tvet) !== 'none') ? ucfirst($raw_tvet) : 'Certified Artisan';
$rating_val = $fundi['rating'] ? number_format((float)$fundi['rating'], 1) : 'New';
$review_count = (int)($fundi['review_count'] ?? 0);
$resume_url = "../../generate_resume.php?id=" . $view_user_id;

function resolvePortfolioImageUrl($raw_url) {
    $url = trim((string)$raw_url);
    if ($url === '') return '';
    if (preg_match('#^https?://#i', $url)) return $url;
    // Strip leading slashes or legacy project folder prefixes if stored in DB
    $url = ltrim($url, '/');
    $url = preg_replace('#^mbokahub(-php)?/#i', '', $url);
    return '../../' . $url;
}

$projects_json = [];
foreach ($gallery as $item) {
    $raw_date = $item['completion_date'] ?? '';
    $ts = $raw_date ? strtotime($raw_date) : false;
    $projects_json[] = [
        'id' => (int)($item['id'] ?? 0),
        'title' => (string)($item['title'] ?? 'Untitled Project'),
        'description' => (string)($item['description'] ?? ''),
        'image_url' => resolvePortfolioImageUrl($item['image_url'] ?? ''),
        'year' => $ts ? date('Y', $ts) : '',
        'date_formatted' => $ts ? date('M j, Y', $ts) : 'Completed',
    ];
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?php echo htmlspecialchars($full_name); ?> | MbokaHub Portfolio</title>
    <link rel="icon" type="image/png" href="../../assets/images/mbokahub-logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdn.tailwindcss.com">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            -webkit-tap-highlight-color: transparent;
            background-color: #f8fafc;
            background-image:
                radial-gradient(ellipse 75% 45% at 15% 0%, rgba(0, 82, 165, 0.08), transparent 65%),
                radial-gradient(ellipse 55% 40% at 90% 10%, rgba(249, 115, 22, 0.08), transparent 65%),
                radial-gradient(rgba(148, 163, 184, 0.25) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 24px 24px;
        }
        .blueprint-grid {
            background-image:
                linear-gradient(to right, rgba(0, 82, 165, 0.06) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(0, 82, 165, 0.06) 1px, transparent 1px);
            background-size: 28px 28px;
        }
        .vibrant-gradient { background: linear-gradient(135deg, #0A2A5E 0%, #0052A5 50%, #F97316 100%); }
        .vibrant-orange { background: linear-gradient(135deg, #F97316 0%, #EA580C 100%); }
        .vibrant-blue { background: linear-gradient(135deg, #0A2A5E 0%, #0052A5 100%); }
    </style>
</head>
<body class="text-slate-900 antialiased selection:bg-orange-500/20 selection:text-[#0A2A5E]">

    <!-- Sticky Navigation -->
    <header class="sticky top-0 z-50 bg-white/90 backdrop-blur-xl border-b border-slate-200/70">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 md:h-20 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="../../index.php" class="flex items-center group" title="Back to MbokaHub">
                    <img src="../../assets/images/mbokahub-logo.png" alt="MbokaHub" class="h-10 md:h-12 w-auto object-contain mix-blend-multiply group-hover:scale-105 transition-transform">
                </a>
                <span class="hidden sm:inline-block text-[10px] font-extrabold uppercase tracking-widest px-2.5 py-1 rounded-full bg-orange-50 text-orange-600 border border-orange-200/60">Pro Portfolio</span>
            </div>

            <nav class="hidden md:flex items-center gap-7 text-xs font-bold text-slate-600">
                <a href="#projects" class="hover:text-[#0052A5] transition-colors">Portfolio</a>
                <a href="#journey" class="hover:text-[#0052A5] transition-colors">Career Journey</a>
                <a href="#gigs" class="hover:text-[#0052A5] transition-colors">Services</a>
                <a href="#certs" class="hover:text-[#0052A5] transition-colors">Certifications</a>
            </nav>

            <div class="flex items-center gap-3">
                <span class="hidden lg:inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500">
                    <i class="fas fa-location-dot text-orange-500"></i>
                    <?php echo htmlspecialchars($location); ?>
                </span>
                <a href="#hire" class="vibrant-orange text-white px-4 sm:px-5 py-2.5 rounded-xl text-xs font-bold shadow-md shadow-orange-500/20 hover:opacity-95 active:scale-95 transition-all flex items-center gap-2">
                    <i class="fas fa-envelope text-[11px]"></i>
                    Hire Me
                </a>
            </div>
        </div>
    </header>

    <main>
        <!-- Split Editorial Hero Section -->
        <section class="relative overflow-hidden border-b border-slate-200/70 bg-white/70">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 md:py-16 lg:py-20">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">

                    <!-- Left Column: Editorial Intro -->
                    <div class="lg:col-span-7 relative z-10">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200/80 text-[11px] font-extrabold uppercase tracking-wider mb-5">
                            <i class="fas <?php echo htmlspecialchars($fundi['icon_class'] ?: 'fa-hammer'); ?> text-orange-500"></i>
                            Certified <?php echo htmlspecialchars($category_name); ?>
                        </div>

                        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-[#0A2A5E] tracking-tight leading-[1.08] mb-5">
                            I build with <span class="text-[#F97316] italic">Precision</span>,<br>
                            here in <span class="relative inline-block">
                                <?php echo htmlspecialchars($location); ?>
                                <span class="absolute left-0 -bottom-1 w-full h-1.5 rounded-full bg-gradient-to-r from-[#0052A5] to-[#F97316]"></span>
                            </span>.
                        </h1>

                        <p class="text-slate-600 text-sm sm:text-base md:text-lg leading-relaxed max-w-2xl mb-8">
                            <?php echo htmlspecialchars($fundi['bio'] ?: "Hardworking " . $category_name . " committed to delivering high-quality workmanship, safety standards, and reliable service."); ?>
                        </p>

                        <!-- Action Buttons -->
                        <div class="flex flex-wrap items-center gap-3 mb-8">
                            <a href="#hire" class="vibrant-orange text-white px-6 py-3.5 rounded-xl font-bold text-xs sm:text-sm uppercase tracking-wider shadow-lg shadow-orange-500/25 hover:opacity-95 active:scale-[0.98] transition-all inline-flex items-center gap-2">
                                Send Request <i class="fas fa-arrow-right text-xs"></i>
                            </a>
                            <a href="#projects" onclick="viewGalleryFirst(event)" class="bg-white border border-slate-200 text-[#0A2A5E] px-6 py-3.5 rounded-xl font-bold text-xs sm:text-sm uppercase tracking-wider hover:border-[#0052A5] hover:text-[#0052A5] transition-all">
                                View Gallery
                            </a>
                            <a href="<?php echo htmlspecialchars($resume_url); ?>" target="_blank" class="vibrant-blue text-white px-6 py-3.5 rounded-xl font-bold text-xs sm:text-sm uppercase tracking-wider shadow-md shadow-blue-900/15 hover:opacity-95 transition-all inline-flex items-center gap-2">
                                <i class="fas fa-file-pdf text-orange-300"></i> Resume
                            </a>
                        </div>

                        <!-- Trust & Credentials Strip -->
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 pt-5 border-t border-slate-200/80 text-xs font-semibold text-slate-600">
                            <span class="inline-flex items-center gap-1.5">
                                <i class="fas fa-check-circle text-[#0052A5]"></i>
                                <?php echo htmlspecialchars($tvet_level); ?>
                            </span>
                            <span class="text-slate-300">&bull;</span>
                            <span class="inline-flex items-center gap-1.5">
                                <i class="fas fa-star text-amber-500"></i>
                                <?php echo htmlspecialchars($rating_val); ?> (<?php echo $review_count; ?> reviews)
                            </span>
                            <span class="text-slate-300">&bull;</span>
                            <span class="inline-flex items-center gap-1.5">
                                <i class="fas fa-location-dot text-orange-500"></i>
                                Based in <?php echo htmlspecialchars($location); ?>
                            </span>
                            <span class="text-slate-300">&bull;</span>
                            <span class="inline-flex items-center gap-1.5">
                                <i class="fas fa-layer-group text-[#0052A5]"></i>
                                <?php echo count($gallery); ?> Showcased Projects
                            </span>
                        </div>
                    </div>

                    <!-- Right Column: Architectural Portrait Showcase -->
                    <div class="lg:col-span-5 relative">
                        <div class="relative rounded-3xl overflow-hidden bg-[#0A2A5E] p-6 sm:p-8 shadow-2xl shadow-blue-950/20">
                            <!-- Subtle blueprint pattern overlay -->
                            <div class="absolute inset-0 blueprint-grid opacity-30 pointer-events-none"></div>
                            <div class="absolute -top-12 -right-12 w-44 h-44 rounded-full bg-orange-500/20 blur-2xl pointer-events-none"></div>

                            <!-- Portrait Frame -->
                            <div class="relative z-10 aspect-[4/4] max-w-sm mx-auto rounded-2xl overflow-hidden border-2 border-white/20 bg-gradient-to-br from-[#0052A5] to-[#0A2A5E] shadow-xl">
                                <?php if ($profile_pic !== ''): ?>
                                    <img src="<?php echo htmlspecialchars($profile_pic); ?>"
                                         alt="<?php echo htmlspecialchars($full_name); ?>"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                         class="w-full h-full object-cover">
                                    <div class="hidden w-full h-full vibrant-gradient flex-col items-center justify-center text-white p-6 text-center">
                                        <span class="text-6xl font-black tracking-tight mb-2"><?php echo htmlspecialchars($initials); ?></span>
                                        <span class="text-xs font-bold uppercase tracking-widest text-blue-100"><?php echo htmlspecialchars($category_name); ?></span>
                                    </div>
                                <?php else: ?>
                                    <div class="w-full h-full vibrant-gradient flex flex-col items-center justify-center text-white p-6 text-center">
                                        <span class="text-6xl font-black tracking-tight mb-2"><?php echo htmlspecialchars($initials); ?></span>
                                        <span class="text-xs font-bold uppercase tracking-widest text-blue-100"><?php echo htmlspecialchars($category_name); ?></span>
                                    </div>
                                <?php endif; ?>

                                <!-- Available Pill -->
                                <div class="absolute top-3.5 left-3.5 bg-white/95 backdrop-blur-md px-3 py-1.5 rounded-full shadow-md flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span class="text-[11px] font-bold text-[#0A2A5E]">Available for Hire</span>
                                </div>

                                <?php if (!empty($fundi['is_verified'])): ?>
                                <div class="absolute top-3.5 right-3.5 bg-[#0052A5] text-white px-3 py-1.5 rounded-full shadow-md flex items-center gap-1.5 text-[11px] font-bold">
                                    <i class="fas fa-shield-check"></i> Verified
                                </div>
                                <?php endif; ?>

                                <!-- Nameplate -->
                                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/90 via-slate-950/50 to-transparent p-4 pt-10 text-white">
                                    <h2 class="text-lg font-extrabold leading-tight"><?php echo htmlspecialchars($full_name); ?></h2>
                                    <p class="text-xs text-orange-300 font-semibold"><?php echo htmlspecialchars($category_name); ?> &bull; <?php echo htmlspecialchars($location); ?></p>
                                </div>
                            </div>

                            <!-- Mini Project Thumbnails Strip (from Gallery if available) -->
                            <?php if (!empty($gallery)): ?>
                            <div class="relative z-10 mt-4 grid grid-cols-3 gap-2.5 max-w-sm mx-auto">
                                <?php foreach (array_slice($projects_json, 0, 3) as $tIdx => $thumb): ?>
                                <button type="button" onclick="openProjectModal(<?php echo $tIdx; ?>)" class="aspect-[4/3] rounded-xl overflow-hidden border border-white/20 bg-slate-800 hover:scale-105 transition-transform relative">
                                    <img src="<?php echo htmlspecialchars($thumb['image_url']); ?>"
                                         loading="lazy" alt="<?php echo htmlspecialchars($thumb['title']); ?>"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                         class="w-full h-full object-cover">
                                    <div class="hidden w-full h-full items-center justify-center text-white/50 text-xs">
                                        <i class="fas fa-image"></i>
                                    </div>
                                </button>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- Main Content Area -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 py-12 md:py-16">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">

                <!-- Left 8 Cols: Projects & Career Journey -->
                <div class="lg:col-span-8 space-y-14">

                    <!-- Project Gallery -->
                    <div id="projects">
                        <div class="flex items-center justify-between mb-6">
                            <div>
                                <h2 class="text-2xl md:text-3xl font-extrabold text-[#0A2A5E] tracking-tight flex items-center gap-2.5">
                                    <span class="w-1.5 h-7 rounded-full vibrant-orange"></span>
                                    Featured Works
                                </h2>
                                <p class="text-xs text-slate-500 font-medium mt-1 ml-4">Verified completed projects &amp; craftsmanship</p>
                            </div>
                            <span class="text-xs font-bold px-3 py-1 rounded-full bg-blue-50 text-[#0052A5]">
                                <?php echo count($gallery); ?> Projects
                            </span>
                        </div>

                        <?php if (empty($gallery)): ?>
                            <div class="p-12 bg-white rounded-3xl border-2 border-dashed border-slate-200 flex flex-col items-center justify-center text-slate-400">
                                <i class="fas fa-images text-4xl mb-3 text-slate-300"></i>
                                <p class="font-bold text-xs uppercase tracking-widest">No projects showcased yet</p>
                            </div>
                        <?php else: ?>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <?php foreach ($projects_json as $pIdx => $item): ?>
                                <article onclick="openProjectModal(<?php echo $pIdx; ?>)"
                                         role="button" tabindex="0"
                                         onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openProjectModal(<?php echo $pIdx; ?>);}"
                                         class="group cursor-pointer bg-white p-3.5 rounded-3xl border border-slate-100 shadow-sm hover:shadow-xl hover:shadow-blue-900/10 hover:border-orange-300 hover:-translate-y-0.5 transition-all duration-300 flex flex-col">
                                    <div class="aspect-[4/3] rounded-2xl overflow-hidden mb-4 bg-slate-100 relative">
                                        <?php if ($item['image_url'] !== ''): ?>
                                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>"
                                             loading="lazy" alt="<?php echo htmlspecialchars($item['title']); ?>"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                        <div class="hidden w-full h-full items-center justify-center flex-col gap-2 text-slate-400 bg-gradient-to-br from-slate-100 to-blue-50">
                                            <i class="fas fa-image text-3xl text-[#0052A5]/40"></i>
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Preview Unavailable</span>
                                        </div>
                                        <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center flex-col gap-2 text-slate-400 bg-gradient-to-br from-slate-100 to-blue-50">
                                            <i class="fas fa-image text-3xl text-[#0052A5]/40"></i>
                                        </div>
                                        <?php endif; ?>
                                        <span class="absolute bottom-2.5 right-2.5 opacity-0 group-hover:opacity-100 transition-opacity bg-[#0A2A5E]/90 text-white text-[10px] font-bold uppercase tracking-wider px-3 py-1.5 rounded-full backdrop-blur-sm">
                                            <i class="fas fa-expand-alt mr-1"></i> View Details
                                        </span>
                                    </div>
                                    <div class="px-2 pb-2 flex-1 flex flex-col">
                                        <div class="flex justify-between items-start gap-2 mb-1.5">
                                            <h3 class="font-bold text-lg text-[#0A2A5E] group-hover:text-[#0052A5] transition-colors"><?php echo htmlspecialchars($item['title']); ?></h3>
                                            <?php if ($item['year'] !== ''): ?>
                                            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-orange-50 text-orange-600 shrink-0">
                                                <?php echo htmlspecialchars($item['year']); ?>
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-slate-500 text-xs sm:text-sm line-clamp-2 leading-relaxed"><?php echo htmlspecialchars($item['description']); ?></p>
                                    </div>
                                </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Experience Timeline -->
                    <div id="journey">
                        <div class="mb-6">
                            <h2 class="text-2xl md:text-3xl font-extrabold text-[#0A2A5E] tracking-tight flex items-center gap-2.5">
                                <span class="w-1.5 h-7 rounded-full vibrant-blue"></span>
                                Career Journey
                            </h2>
                            <p class="text-xs text-slate-500 font-medium mt-1 ml-4">Work history and field experience</p>
                        </div>

                        <?php if (empty($experiences)): ?>
                            <div class="p-10 bg-white rounded-3xl border border-slate-100 text-center text-slate-400 text-xs font-bold uppercase tracking-widest">
                                Experience details coming soon
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($experiences as $exp): ?>
                                <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm hover:border-blue-200 transition-all flex flex-col sm:flex-row gap-5">
                                    <div class="w-12 h-12 rounded-2xl bg-blue-50 text-[#0052A5] flex items-center justify-center text-lg shrink-0">
                                        <i class="fas fa-briefcase"></i>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                            <h4 class="text-lg font-extrabold text-[#0A2A5E]"><?php echo htmlspecialchars($exp['role']); ?></h4>
                                            <span class="text-[11px] font-bold text-slate-500 bg-slate-100 px-3 py-1 rounded-full">
                                                <?php echo date("M Y", strtotime($exp['start_date'])); ?> – <?php echo $exp['end_date'] ? date("M Y", strtotime($exp['end_date'])) : "Present"; ?>
                                            </span>
                                        </div>
                                        <p class="text-xs font-bold text-orange-600 uppercase tracking-wider mb-2.5"><?php echo htmlspecialchars($exp['company']); ?></p>
                                        <p class="text-slate-600 leading-relaxed text-sm"><?php echo htmlspecialchars($exp['description']); ?></p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right 4 Cols: Sidebar -->
                <aside class="lg:col-span-4 space-y-8">

                    <!-- Quick Hiring Card -->
                    <div id="hire" class="vibrant-blue p-7 rounded-3xl text-white shadow-xl shadow-blue-950/20 relative overflow-hidden">
                        <div class="absolute -top-10 -right-10 w-32 h-32 bg-orange-500/25 rounded-full blur-2xl pointer-events-none"></div>
                        <span class="inline-block text-[10px] font-extrabold uppercase tracking-widest px-2.5 py-1 rounded-full bg-white/15 text-orange-300 mb-3">Direct Booking</span>
                        <h3 class="text-2xl font-extrabold mb-2 relative z-10">Ready to start?</h3>
                        <p class="text-blue-100 text-sm mb-6 relative z-10 leading-relaxed">
                            Available for new projects in <?php echo htmlspecialchars($location); ?>. Send a request or download my full CV.
                        </p>
                        <div class="space-y-3 relative z-10">
                            <a href="../../index.php" class="block w-full py-3.5 vibrant-orange text-white text-center rounded-xl font-bold text-xs uppercase tracking-wider shadow-lg shadow-orange-500/25 hover:opacity-95 transition-all">
                                Send a Direct Request
                            </a>
                            <a href="<?php echo htmlspecialchars($resume_url); ?>" target="_blank" class="w-full py-3.5 bg-white text-[#0A2A5E] text-center rounded-xl font-bold text-xs uppercase tracking-wider hover:bg-slate-100 transition-all flex items-center justify-center gap-2">
                                <i class="fas fa-file-pdf text-orange-500"></i> Download Resume (PDF)
                            </a>
                        </div>
                    </div>

                    <!-- Verified Certs -->
                    <div id="certs" class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
                        <h3 class="text-lg font-extrabold text-[#0A2A5E] mb-4 flex items-center gap-2">
                            <i class="fas fa-award text-orange-500"></i> Certifications
                        </h3>
                        <?php if (empty($certs)): ?>
                            <p class="text-xs text-slate-400 font-semibold">No certifications listed yet.</p>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($certs as $cert): ?>
                                <div class="bg-blue-50/60 p-4 rounded-2xl border border-blue-100 flex items-start gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-white text-[#0052A5] flex items-center justify-center shrink-0 shadow-sm">
                                        <i class="fas fa-graduation-cap text-sm"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="font-bold text-[#0A2A5E] text-sm leading-snug"><?php echo htmlspecialchars($cert['title']); ?></h4>
                                        <p class="text-[11px] font-bold text-orange-600 uppercase tracking-wider mt-0.5"><?php echo htmlspecialchars($cert['institution']); ?></p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Productized Gigs / Services -->
                    <div id="gigs" class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
                        <h3 class="text-lg font-extrabold text-[#0A2A5E] mb-4 flex items-center gap-2">
                            <i class="fas fa-tools text-[#0052A5]"></i> Services &amp; Rates
                        </h3>
                        <?php if (empty($gigs)): ?>
                            <p class="text-xs text-slate-400 font-semibold">Contact directly for custom quotes.</p>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($gigs as $gig): ?>
                                <div class="p-3.5 rounded-2xl border border-slate-100 bg-slate-50/70 hover:bg-white hover:border-orange-300 hover:shadow-md transition-all flex items-center gap-3.5">
                                    <div class="w-12 h-12 bg-white rounded-xl flex items-center justify-center shrink-0 overflow-hidden border border-slate-100">
                                        <?php if (!empty($gig['image_url'])): ?>
                                            <img src="../../<?php echo htmlspecialchars($gig['image_url']); ?>" loading="lazy" alt="" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <i class="fas fa-wrench text-[#0052A5]"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-sm font-bold text-[#0A2A5E] truncate"><?php echo htmlspecialchars($gig['title']); ?></h4>
                                        <div class="flex items-center justify-between mt-0.5">
                                            <span class="text-xs font-extrabold text-orange-600">KSh <?php echo number_format((float)$gig['price_amount']); ?></span>
                                            <?php if (!$gig['is_active']): ?>
                                                <span class="text-[9px] px-2 py-0.5 bg-blue-50 text-[#0052A5] rounded-full font-bold uppercase">Completed</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </aside>
            </div>
        </section>
    </main>

    <footer class="bg-white border-t border-slate-200/70 py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <a href="../../index.php" class="flex items-center">
                <img src="../../assets/images/mbokahub-logo.png" alt="MbokaHub" class="h-9 w-auto object-contain mix-blend-multiply">
            </a>
            <p class="text-slate-400 text-xs font-semibold">&copy; <?php echo date('Y'); ?> MbokaHub Technologies. All rights reserved.</p>
        </div>
    </footer>

    <!-- Project Details Modal with Prev/Next Navigation -->
    <div id="project-modal" class="fixed inset-0 z-[120] hidden" role="dialog" aria-modal="true" aria-labelledby="pm-title">
        <div class="absolute inset-0 bg-[#0A2A5E]/75 backdrop-blur-sm" onclick="closeProjectModal()"></div>
        <div class="relative z-10 min-h-full flex items-center justify-center p-3 sm:p-6 pointer-events-none">
            <div class="pointer-events-auto w-full max-w-3xl bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200/80 flex flex-col max-h-[92vh]">
                <!-- Modal Image Header -->
                <div class="relative bg-slate-900 aspect-[16/10] sm:aspect-[16/9] shrink-0 overflow-hidden">
                    <img id="pm-image" src="" alt="" class="w-full h-full object-cover"
                         onerror="this.classList.add('hidden'); document.getElementById('pm-image-fallback').classList.remove('hidden');">
                    <div id="pm-image-fallback" class="hidden w-full h-full flex flex-col items-center justify-center text-slate-400 bg-gradient-to-br from-[#0A2A5E] to-slate-900">
                        <i class="fas fa-image text-4xl text-white/30 mb-2"></i>
                        <span class="text-xs font-bold uppercase tracking-widest text-white/50">No Preview Image</span>
                    </div>

                    <!-- Close Button -->
                    <button type="button" onclick="closeProjectModal()" aria-label="Close modal"
                            class="absolute top-4 right-4 w-10 h-10 rounded-full bg-slate-950/60 hover:bg-rose-500 text-white flex items-center justify-center backdrop-blur-md transition-colors">
                        <i class="fas fa-times"></i>
                    </button>

                    <!-- Counter Pill -->
                    <div id="pm-counter" class="absolute top-4 left-4 bg-slate-950/60 backdrop-blur-md text-white text-[11px] font-bold px-3 py-1.5 rounded-full">
                        1 / 1
                    </div>

                    <!-- Prev / Next Image Overlay Buttons -->
                    <button type="button" id="pm-prev-overlay" onclick="navigateProject(-1)" aria-label="Previous project"
                            class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 hover:bg-orange-500 hover:text-white text-[#0A2A5E] shadow-lg flex items-center justify-center transition-all">
                        <i class="fas fa-chevron-left text-sm"></i>
                    </button>
                    <button type="button" id="pm-next-overlay" onclick="navigateProject(1)" aria-label="Next project"
                            class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 hover:bg-orange-500 hover:text-white text-[#0A2A5E] shadow-lg flex items-center justify-center transition-all">
                        <i class="fas fa-chevron-right text-sm"></i>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-5 sm:p-8 overflow-y-auto flex-1">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                        <h3 id="pm-title" class="text-xl sm:text-2xl font-extrabold text-[#0A2A5E]"></h3>
                        <span id="pm-date" class="text-xs font-bold px-3 py-1 rounded-full bg-orange-50 text-orange-600 border border-orange-200/70"></span>
                    </div>
                    <p id="pm-description" class="text-slate-600 text-sm sm:text-base leading-relaxed whitespace-pre-line"></p>
                </div>

                <!-- Modal Footer Navigation -->
                <div class="px-5 sm:px-8 py-4 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-2">
                        <button type="button" id="pm-prev-btn" onclick="navigateProject(-1)"
                                class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-[#0A2A5E] hover:border-[#0052A5] hover:text-[#0052A5] text-xs font-bold transition-all flex items-center gap-1.5">
                            <i class="fas fa-arrow-left text-[11px]"></i> Previous
                        </button>
                        <button type="button" id="pm-next-btn" onclick="navigateProject(1)"
                                class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-[#0A2A5E] hover:border-[#0052A5] hover:text-[#0052A5] text-xs font-bold transition-all flex items-center gap-1.5">
                            Next <i class="fas fa-arrow-right text-[11px]"></i>
                        </button>
                    </div>
                    <a href="#hire" onclick="closeProjectModal()" class="vibrant-orange text-white px-5 py-2.5 rounded-xl text-xs font-bold shadow-sm hover:opacity-95 transition-all">
                        Request Similar Work
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        const portfolioProjects = <?php echo json_encode($projects_json, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        let currentProjectIndex = 0;

        function viewGalleryFirst(e) {
            if (e) e.preventDefault();
            const projectsSection = document.getElementById('projects');
            if (projectsSection) {
                projectsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            if (portfolioProjects.length > 0) {
                setTimeout(() => openProjectModal(0), 250);
            }
        }

        function openProjectModal(index) {
            if (!portfolioProjects.length) return;
            currentProjectIndex = (index + portfolioProjects.length) % portfolioProjects.length;
            renderProjectModal();
            document.getElementById('project-modal').classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeProjectModal() {
            document.getElementById('project-modal').classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function navigateProject(delta) {
            if (portfolioProjects.length <= 1) return;
            currentProjectIndex = (currentProjectIndex + delta + portfolioProjects.length) % portfolioProjects.length;
            renderProjectModal();
        }

        function renderProjectModal() {
            const p = portfolioProjects[currentProjectIndex];
            const img = document.getElementById('pm-image');
            const fallback = document.getElementById('pm-image-fallback');

            if (p.image_url) {
                img.src = p.image_url;
                img.alt = p.title;
                img.classList.remove('hidden');
                fallback.classList.add('hidden');
            } else {
                img.classList.add('hidden');
                fallback.classList.remove('hidden');
            }

            document.getElementById('pm-title').textContent = p.title;
            document.getElementById('pm-date').textContent = p.date_formatted;
            document.getElementById('pm-description').textContent = p.description || 'No additional description provided.';
            document.getElementById('pm-counter').textContent = `${currentProjectIndex + 1} / ${portfolioProjects.length}`;

            const hasMultiple = portfolioProjects.length > 1;
            ['pm-prev-overlay', 'pm-next-overlay', 'pm-prev-btn', 'pm-next-btn'].forEach(id => {
                document.getElementById(id).classList.toggle('hidden', !hasMultiple);
            });
        }

        document.addEventListener('keydown', function (e) {
            const modal = document.getElementById('project-modal');
            if (modal.classList.contains('hidden')) return;
            if (e.key === 'Escape') closeProjectModal();
            if (e.key === 'ArrowLeft') navigateProject(-1);
            if (e.key === 'ArrowRight') navigateProject(1);
        });
    </script>

</body>
</html>
