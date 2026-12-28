<?php
/**
 * Jobs Exploration Page - MbokaHub
 * Multi-role view: Fundis find work, Hirers track projects.
 */
require_once 'includes/db_connect.php';
require_once 'includes/translations.php';
session_start();

// Auth Check (must run before any HTML output)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$page_title = "Explore Jobs";
include 'includes/header.php';

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Filters
$category_id = filter_input(INPUT_GET, 'category', FILTER_SANITIZE_NUMBER_INT);
$search = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_SPECIAL_CHARS);
$status_filter = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_SPECIAL_CHARS) ?: 'open';

// Fetch Categories for Filter
$categories = $pdo->query("SELECT * FROM categories ORDER BY name_en ASC")->fetchAll();

// Main Query Build
if ($user_role === 'fundi' || $user_role === 'contractor') {
    // Fundis see available jobs to bid on
    $sql = "SELECT j.*, u.first_name, u.last_name, c.name_en as cat_name, c.icon_class 
            FROM jobs j 
            JOIN users u ON j.user_id = u.id 
            LEFT JOIN categories c ON j.category_id = c.id 
            WHERE j.status = 'open'";
    
    $params = [];
    if ($category_id) {
        $sql .= " AND j.category_id = ?";
        $params[] = $category_id;
    }
    if ($search) {
        $sql .= " AND (j.title LIKE ? OR j.description LIKE ? OR j.location LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    $sql .= " ORDER BY j.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $jobs = $stmt->fetchAll();
} else {
    // Hirers see their own posted jobs
    $sql = "SELECT j.*, c.name_en as cat_name, c.icon_class, 
            (SELECT COUNT(*) FROM job_bids WHERE job_id = j.id) as bid_count
            FROM jobs j 
            LEFT JOIN categories c ON j.category_id = c.id 
            WHERE j.user_id = ?";
    
    $params = [$user_id];
    if ($status_filter && $status_filter !== 'all') {
        $sql .= " AND j.status = ?";
        $params[] = $status_filter;
    }
    $sql .= " ORDER BY j.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $jobs = $stmt->fetchAll();
}
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 md:py-10 mb-16">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6 md:mb-8">
        <div>
            <h2 class="text-2xl md:text-3xl font-extrabold text-[#0A2A5E] tracking-tight">
                <?php echo ($user_role === 'fundi') ? 'Available Projects' : 'My Project Suite'; ?>
            </h2>
            <p class="text-slate-500 font-medium flex items-center gap-2 mt-1 text-xs md:text-sm">
                <?php if ($user_role === 'fundi'): ?>
                    <span class="w-2 h-2 bg-orange-500 rounded-full"></span>
                    Browse jobs that match your expertise
                <?php else: ?>
                    Track your active requests and hirings
                <?php endif; ?>
            </p>
        </div>

        <?php if ($user_role === 'hirer'): ?>
        <a href="index.php" class="inline-flex items-center gap-2.5 px-5 py-3 bg-[#0A2A5E] text-white rounded-xl font-bold shadow-md hover:bg-[#0052A5] transition-all text-sm w-fit">
            <i class="fas fa-plus text-orange-400 text-xs"></i>
            Post New Job
        </a>
        <?php endif; ?>
    </div>

    <!-- Discovery Bar -->
    <div class="bg-white p-3 md:p-4 rounded-2xl shadow-sm border border-slate-200/80 mb-6 md:mb-8">
        <form class="flex flex-col md:flex-row gap-2.5 md:gap-3" method="GET">
            <div class="flex-1 relative">
                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-[#0052A5] text-sm"></i>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search projects..." class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-transparent focus:border-[#0052A5]/40 focus:bg-white rounded-xl text-slate-900 font-semibold placeholder:text-slate-400 outline-none transition-all text-sm">
            </div>
            
            <div class="md:w-64 relative">
                <select name="category" class="w-full pl-4 pr-10 py-3 bg-slate-50 border border-transparent focus:border-[#0052A5]/40 focus:bg-white rounded-xl text-slate-900 font-semibold appearance-none outline-none cursor-pointer text-sm">
                    <option value="">All Disciplines</option>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name_en']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs"></i>
            </div>

            <button type="submit" class="px-6 py-3 vibrant-orange text-white rounded-xl font-bold text-sm shadow-md shadow-orange-500/20 hover:opacity-95 transition-all">
                Filter
            </button>
        </form>
    </div>

    <!-- Jobs Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
        <?php if (empty($jobs)): ?>
            <div class="col-span-full py-12 md:py-16 text-center bg-white rounded-3xl border border-slate-100">
                <div class="w-16 h-16 bg-blue-50 text-[#0052A5] rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-folder-open text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-[#0A2A5E]">No projects found</h3>
                <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">Try adjusting your filters or search terms</p>
            </div>
        <?php else: ?>
            <?php foreach($jobs as $job): ?>
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-100 p-5 md:p-6 hover:border-blue-200 hover:shadow-xl hover:shadow-blue-900/5 transition-all group flex flex-col h-full">
                    <!-- Category Badge -->
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 bg-blue-50 text-[#0052A5] rounded-xl flex items-center justify-center group-hover:bg-[#0052A5] group-hover:text-white transition-colors">
                                <i class="fas <?php echo $job['icon_class'] ?: 'fa-briefcase'; ?> text-sm"></i>
                            </div>
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 truncate"><?php echo htmlspecialchars($job['cat_name'] ?: 'General'); ?></span>
                        </div>
                        <?php if($job['urgency'] === 'emergency'): ?>
                            <span class="bg-rose-50 text-rose-600 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase border border-rose-100">Emergency</span>
                        <?php endif; ?>
                    </div>

                    <h3 class="text-base md:text-lg font-extrabold text-[#0A2A5E] mb-2 leading-snug group-hover:text-[#0052A5] transition-colors line-clamp-2"><?php echo htmlspecialchars($job['title']); ?></h3>
                    <p class="text-slate-500 text-xs sm:text-sm font-medium line-clamp-2 mb-5"><?php echo htmlspecialchars($job['description']); ?></p>

                    <div class="mt-auto space-y-4">
                        <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                            <div>
                                <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Budget</p>
                                <p class="text-sm md:text-base font-extrabold text-[#0A2A5E]">Ksh <?php echo number_format($job['budget_range']); ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Location</p>
                                <p class="text-xs md:text-sm font-semibold text-slate-700 truncate max-w-[130px]"><?php echo htmlspecialchars($job['location']); ?></p>
                            </div>
                        </div>

                        <?php if ($user_role === 'fundi'): ?>
                            <a href="get_job_details.php?id=<?php echo $job['id']; ?>" class="block w-full text-center py-3 bg-[#0A2A5E] text-white rounded-xl font-bold text-xs md:text-sm hover:bg-orange-500 transition-all">
                                View &amp; Bid
                            </a>
                        <?php else: ?>
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-3 py-2 bg-slate-50 text-slate-600 rounded-xl text-xs font-bold border border-slate-200/70 capitalize">
                                    <?php echo str_replace('_', ' ', $job['status']); ?>
                                </span>
                                <a href="get_job_details.php?id=<?php echo $job['id']; ?>" class="flex-1 text-center px-4 py-2 bg-blue-50 text-[#0052A5] rounded-xl text-xs font-bold hover:bg-[#0052A5] hover:text-white transition-all">
                                    Manage (<?php echo $job['bid_count']; ?>)
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<?php include 'includes/footer.php'; ?>