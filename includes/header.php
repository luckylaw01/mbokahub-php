<?php
if (!isset($current_lang)) {
    $current_lang = $_SESSION['current_lang'] ?? 'en';
}
if (!isset($t)) {
    require_once 'translations.php';
    $t = $lang[$current_lang];
}
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $_SESSION['name'] ?? '';
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>MbokaHub - <?php echo $page_title ?? 'Artisan Marketplace'; ?></title>
    <link rel="icon" type="image/png" href="assets/images/mbokahub-logo.png">
    <!-- Preconnect to external CDNs for faster first paint -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdn.tailwindcss.com">
    <link rel="dns-prefetch" href="https://ui-avatars.com">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            -webkit-tap-highlight-color: transparent;
            background-color: #f8fafc;
            background-image:
                radial-gradient(ellipse 80% 45% at 20% -5%, rgba(0, 82, 165, 0.10), transparent 65%),
                radial-gradient(ellipse 60% 40% at 90% 10%, rgba(249, 115, 22, 0.10), transparent 65%),
                radial-gradient(rgba(148, 163, 184, 0.28) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 24px 24px;
        }
        .vibrant-gradient { background: linear-gradient(135deg, #0A2A5E 0%, #0052A5 48%, #F97316 100%); }
        .vibrant-orange { background: linear-gradient(135deg, #F97316 0%, #EA580C 100%); }
        .vibrant-blue { background: linear-gradient(135deg, #0A2A5E 0%, #0052A5 100%); }
        .glassmorphism { background: rgba(255, 255, 255, 0.78); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        
        @media (max-width: 768px) {
            .mobile-bottom-nav {
                position: fixed;
                bottom: 0.75rem;
                left: 0.75rem;
                right: 0.75rem;
                z-index: 100;
            }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen pb-24 md:pb-0 antialiased selection:bg-orange-500/20 selection:text-[#0A2A5E]">

    <!-- Global Header -->
    <header class="sticky top-0 z-50 bg-white/85 backdrop-blur-xl border-b border-slate-200/60">
        <div class="max-w-7xl mx-auto px-4 md:px-6 h-20 flex items-center justify-between">
            <!-- Left: Branding -->
            <div class="flex items-center gap-2 md:gap-3">
                <a href="index.php" class="flex items-center group">
                    <img src="assets/images/mbokahub-logo.png" alt="MbokaHub" class="h-11 md:h-13 w-auto object-contain mix-blend-multiply group-hover:scale-105 transition-transform">
                </a>
            </div>

            <!-- Center: Nav Pills -->
            <nav class="hidden md:flex bg-slate-100/90 p-1.5 rounded-[1.5rem] items-center gap-1 border border-slate-200/60">
                <a href="index.php" class="px-6 py-2 <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'bg-white shadow-sm text-[#0052A5] font-bold' : 'text-slate-500 hover:text-[#0A2A5E] font-medium'; ?> rounded-full transition-all"><?php echo $t['nav_home'] ?? 'Home'; ?></a>
                <a href="search.php" class="px-6 py-2 <?php echo basename($_SERVER['PHP_SELF']) === 'search.php' ? 'bg-white shadow-sm text-[#0052A5] font-bold' : 'text-slate-500 hover:text-[#0A2A5E] font-medium'; ?> rounded-full transition-all"><?php echo $t['nav_search'] ?? 'Search'; ?></a>
                <a href="jobs.php" class="px-6 py-2 <?php echo basename($_SERVER['PHP_SELF']) === 'jobs.php' ? 'bg-white shadow-sm text-[#0052A5] font-bold' : 'text-slate-500 hover:text-[#0A2A5E] font-medium'; ?> rounded-full transition-all">Jobs</a>
                <a href="profile.php" class="px-6 py-2 <?php echo basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'bg-white shadow-sm text-[#0052A5] font-bold' : 'text-slate-500 hover:text-[#0A2A5E] font-medium'; ?> rounded-full transition-all"><?php echo $t['nav_profile'] ?? 'Profile'; ?></a>
            </nav>

            <!-- Right: Actions -->
            <div class="flex items-center gap-2 md:gap-4">
                <a href="?lang=<?php echo $current_lang === 'en' ? 'sw' : 'en'; ?>" 
                   class="bg-[#0A2A5E] text-white px-4 md:px-5 py-2 md:py-2.5 rounded-full text-[10px] md:text-xs font-bold uppercase tracking-widest shadow-md flex items-center justify-center min-w-[3.5rem] hover:bg-orange-500 transition-all">
                    <?php echo strtoupper($current_lang); ?>
                </a>
                <?php if ($is_logged_in): ?>
                    <div class="flex items-center gap-2 md:gap-3 bg-slate-100 pl-3 md:pl-4 pr-1 md:pr-1.5 py-1 md:py-1.5 rounded-full border border-slate-200">
                        <span class="hidden sm:inline text-xs md:text-sm font-bold text-slate-700"><?php echo htmlspecialchars($user_name); ?></span>
                        <div class="w-7 h-7 md:w-8 md:h-8 vibrant-gradient rounded-full flex items-center justify-center text-white text-[10px] md:text-xs font-bold">
                            <?php echo substr($user_name, 0, 1); ?>
                        </div>
                        <a href="logout.php" class="text-slate-400 hover:text-rose-500 transition-colors ml-1 mr-1 md:mr-2" title="Logout">
                            <i class="fas fa-sign-out-alt text-xs md:text-sm"></i>
                        </a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="text-xs md:text-sm font-bold text-[#0A2A5E] hover:text-orange-500 transition-colors">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
