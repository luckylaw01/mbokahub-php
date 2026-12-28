<?php
/**
 * Search Page - MbokaHub
 * Multi-entity, query-friendly live search for jobs and artisans.
 */
require_once 'includes/db_connect.php';
session_start();

$page_title = "Search Portal";
$current_lang = $_SESSION['current_lang'] ?? 'en';

if (!isset($t)) {
    require_once 'includes/translations.php';
    $t = $lang[$current_lang];
}

include 'includes/header.php';
?>

<main class="max-w-7xl mx-auto px-4 md:px-6 py-8 md:py-12">
    <!-- Search Header & Input -->
    <div class="max-w-3xl mx-auto text-center mb-6 md:mb-10">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-orange-50 text-orange-600 border border-orange-200/70 text-[10px] font-extrabold uppercase tracking-wider mb-3">
            <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
            Live Discovery
        </span>
        <h2 class="text-2xl sm:text-3xl md:text-4xl font-extrabold text-[#0A2A5E] mb-2 md:mb-3 tracking-tight">
            Search <span class="bg-gradient-to-r from-[#0052A5] to-[#F97316] bg-clip-text text-transparent">MbokaHub</span>
        </h2>
        <p class="text-slate-500 font-medium mb-5 md:mb-7 text-xs sm:text-sm md:text-base">Find open jobs, project requests, and TVET-certified experts instantly.</p>
        
        <div class="relative max-w-2xl mx-auto shadow-xl shadow-blue-900/5 rounded-2xl border-2 border-slate-200/80 bg-white focus-within:border-[#0052A5]/40 transition-all p-1.5 flex items-center gap-2">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-[#0052A5] text-base shrink-0">
                <i class="fas fa-search"></i>
            </div>
            <input type="text" id="live-search-input" autofocus placeholder="Search jobs, skills, or artisans..." 
                   class="flex-1 bg-transparent px-1 py-2.5 text-sm font-semibold text-slate-800 placeholder:text-slate-400 outline-none w-full">
            <span class="hidden sm:inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 pr-3 shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span> Live
            </span>
        </div>
    </div>

    <!-- Search Controls / Tabs -->
    <div class="flex justify-center mb-8 border-b border-slate-200/70 pb-4">
        <div class="bg-white p-1.5 rounded-2xl flex items-center gap-1 border border-slate-200/80 shadow-sm">
            <button onclick="setSearchType('all')" id="tab-all" class="px-4 sm:px-5 py-2 bg-[#0A2A5E] text-white shadow-sm font-bold text-xs uppercase tracking-wider rounded-xl transition-all">
                All Matches
            </button>
            <button onclick="setSearchType('jobs')" id="tab-jobs" class="px-4 sm:px-5 py-2 text-slate-500 hover:text-[#0A2A5E] font-bold text-xs uppercase tracking-wider rounded-xl transition-all">
                Open Jobs
            </button>
            <button onclick="setSearchType('artisans')" id="tab-artisans" class="px-4 sm:px-5 py-2 text-slate-500 hover:text-[#0A2A5E] font-bold text-xs uppercase tracking-wider rounded-xl transition-all">
                Artisans
            </button>
        </div>
    </div>

    <!-- Results Area -->
    <div id="search-initial-state" class="text-center py-12 md:py-16 bg-white rounded-3xl border border-slate-100 shadow-sm max-w-3xl mx-auto mb-16">
        <div class="w-16 h-16 bg-blue-50 text-[#0052A5] rounded-2xl flex items-center justify-center mx-auto mb-4 text-2xl">
            <i class="fas fa-search-plus"></i>
        </div>
        <h3 class="text-lg md:text-xl font-extrabold text-[#0A2A5E] mb-2">Type to Search</h3>
        <p class="text-slate-500 font-medium text-xs md:text-sm max-w-sm mx-auto leading-relaxed px-4">Start typing to search matching jobs, skills, locations, and verified experts in real-time.</p>
    </div>

    <div id="search-results-container" class="hidden">
        <!-- Dual Column Grid when showing all, single column when filtered -->
        <div id="results-grid" class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            <!-- Jobs Column -->
            <div id="jobs-column" class="space-y-4">
                <h3 class="text-lg sm:text-xl font-extrabold text-[#0A2A5E] flex items-center gap-2.5 px-1">
                    <span class="w-8 h-8 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center text-xs shadow-sm"><i class="fas fa-briefcase"></i></span>
                    Jobs &amp; Requests (<span id="jobs-count">0</span>)
                </h3>
                <div id="jobs-results-list" class="space-y-4">
                    <!-- Dynamic content -->
                </div>
            </div>

            <!-- Artisans Column -->
            <div id="artisans-column" class="space-y-4">
                <h3 class="text-lg sm:text-xl font-extrabold text-[#0A2A5E] flex items-center gap-2.5 px-1">
                    <span class="w-8 h-8 rounded-xl bg-blue-50 text-[#0052A5] flex items-center justify-center text-xs shadow-sm"><i class="fas fa-user-tie"></i></span>
                    Experts &amp; Fundis (<span id="artisans-count">0</span>)
                </h3>
                <div id="artisans-results-list" class="space-y-4">
                    <!-- Dynamic content -->
                </div>
            </div>

        </div>
    </div>
</main>

<!-- Live Search Logic -->
<script>
let currentSearchType = 'all';
let searchTimeout = null;

const searchInput = document.getElementById('live-search-input');
const initialState = document.getElementById('search-initial-state');
const resultsContainer = document.getElementById('search-results-container');
const jobsColumn = document.getElementById('jobs-column');
const artisansColumn = document.getElementById('artisans-column');
const resultsGrid = document.getElementById('results-grid');

const jobsList = document.getElementById('jobs-results-list');
const artisansList = document.getElementById('artisans-results-list');

const jobsCount = document.getElementById('jobs-count');
const artisansCount = document.getElementById('artisans-count');

searchInput.addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const query = this.value.trim();
    
    if (query.length === 0) {
        initialState.classList.remove('hidden');
        resultsContainer.classList.add('hidden');
        return;
    }
    
    searchTimeout = setTimeout(() => {
        performSearch();
    }, 250); // Debounce
});

function setSearchType(type) {
    currentSearchType = type;
    
    // Manage tab styles
    const tabs = ['all', 'jobs', 'artisans'];
    tabs.forEach(t => {
        const btn = document.getElementById('tab-' + t);
        if (t === type) {
            btn.className = "px-4 sm:px-5 py-2 bg-[#0A2A5E] text-white shadow-sm font-bold text-xs uppercase tracking-wider rounded-xl transition-all";
        } else {
            btn.className = "px-4 sm:px-5 py-2 text-slate-500 hover:text-[#0A2A5E] font-bold text-xs uppercase tracking-wider rounded-xl transition-all";
        }
    });

    // Layout configuration
    if (type === 'jobs') {
        jobsColumn.classList.remove('hidden');
        artisansColumn.classList.add('hidden');
        resultsGrid.className = "grid grid-cols-1 max-w-3xl mx-auto";
    } else if (type === 'artisans') {
        jobsColumn.classList.add('hidden');
        artisansColumn.classList.remove('hidden');
        resultsGrid.className = "grid grid-cols-1 max-w-3xl mx-auto";
    } else {
        jobsColumn.classList.remove('hidden');
        artisansColumn.classList.remove('hidden');
        resultsGrid.className = "grid grid-cols-1 lg:grid-cols-2 gap-8";
    }
    
    performSearch();
}

function performSearch() {
    const q = searchInput.value.trim();
    if (q.length === 0) return;

    fetch(`ajax/live_search.php?q=${encodeURIComponent(q)}&type=${currentSearchType}&t=${Date.now()}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderResults(data);
            } else {
                console.error(data.message);
            }
        })
        .catch(err => console.error('Live search error:', err));
}

function renderResults(data) {
    initialState.classList.add('hidden');
    resultsContainer.classList.remove('hidden');

    // 1. Render Jobs
    jobsList.innerHTML = '';
    const jobs = data.jobs || [];
    jobsCount.innerText = jobs.length;
    
    if (jobs.length === 0) {
        jobsList.innerHTML = `
            <div class="text-center p-8 bg-slate-50 rounded-[2rem] border border-slate-100 border-dashed">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">No matching jobs found</p>
            </div>
        `;
    } else {
        jobs.forEach(job => {
            const urgencyBadge = job.urgency === 'emergency' 
                ? '<span class="px-2 py-0.5 bg-rose-50 text-rose-600 rounded-lg text-[9px] font-black uppercase tracking-wider">Emergency</span>'
                : '<span class="px-2 py-0.5 bg-slate-100 text-slate-500 rounded-lg text-[9px] font-black uppercase tracking-wider">Standard</span>';
            
            jobsList.innerHTML += `
                <a href="get_job_details.php?id=${job.id}" class="block bg-white rounded-2xl border border-slate-100 p-4 sm:p-5 hover:border-orange-300 hover:shadow-lg transition-all shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0052A5]">${job.cat_name || 'General'}</span>
                        <div class="flex gap-2">${urgencyBadge}</div>
                    </div>
                    <h4 class="font-bold text-[#0A2A5E] mb-1.5 text-sm sm:text-base leading-snug">${job.title}</h4>
                    <p class="text-xs text-slate-500 font-medium mb-3 line-clamp-2">${job.description}</p>
                    <div class="flex items-center justify-between pt-2.5 border-t border-slate-100">
                        <span class="text-xs font-semibold text-slate-500 flex items-center gap-1.5">
                            <i class="fas fa-location-dot text-orange-500"></i> ${job.location || 'Remote/TBD'}
                        </span>
                        <span class="text-xs font-extrabold text-[#0A2A5E] bg-blue-50 px-3 py-1 rounded-lg">Ksh ${Number(job.budget_range).toLocaleString()}</span>
                    </div>
                </a>
            `;
        });
    }

    // 2. Render Artisans
    artisansList.innerHTML = '';
    const artisans = data.artisans || [];
    artisansCount.innerText = artisans.length;

    if (artisans.length === 0) {
        artisansList.innerHTML = `
            <div class="text-center p-8 bg-slate-50 rounded-[2rem] border border-slate-100 border-dashed">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">No matching experts found</p>
            </div>
        `;
    } else {
        artisans.forEach(art => {
            const avatar = art.avatar_url || 'assets/images/profiles/default.png';
            
            // Generate skills pills
            let skillsPills = '';
            if (art.skills) {
                const skillsArr = art.skills.split(',').map(s => s.trim()).slice(0, 3);
                skillsArr.forEach(skill => {
                    if (skill) {
                        skillsPills += `<span class="bg-slate-50 text-slate-500 px-2 py-0.5 rounded text-[8px] font-black border border-slate-100">${skill}</span>`;
                    }
                });
            }

            artisansList.innerHTML += `
                <a href="fundi/portfolio/index.php?id=${art.id}" class="block bg-white rounded-2xl border border-slate-100 p-4 sm:p-5 hover:border-blue-300 hover:shadow-lg transition-all shadow-sm">
                    <div class="flex items-start gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 overflow-hidden shrink-0 shadow-sm border border-slate-100">
                            <img src="${avatar}" loading="lazy" onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(art.first_name + ' ' + art.last_name)}&background=0A2A5E&color=fff'" class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between mb-0.5">
                                <h4 class="font-bold text-[#0A2A5E] text-sm sm:text-base truncate">${art.first_name} ${art.last_name}</h4>
                                <div class="flex items-center gap-1 text-amber-500 text-xs shrink-0 font-bold">
                                    <i class="fas fa-star"></i> ${Number(art.rating).toFixed(1)}
                                </div>
                            </div>
                            <p class="text-[11px] font-extrabold text-orange-600 uppercase tracking-wider mb-1.5">${art.specialty || 'Expert'}</p>
                            <p class="text-xs text-slate-500 line-clamp-2 mb-3 leading-relaxed">${art.bio || ''}</p>
                            
                            <div class="flex items-center justify-between pt-2.5 border-t border-slate-100">
                                <div class="flex gap-1.5 min-w-0 mr-2">${skillsPills}</div>
                                <span class="text-xs font-semibold text-slate-500 shrink-0">
                                    <i class="fas fa-location-dot text-orange-500 mr-1"></i>${art.location || 'Kenya'}
                                </span>
                            </div>
                        </div>
                    </div>
                </a>
            `;
        });
    }
}
</script>

<?php include 'includes/footer.php'; ?>
