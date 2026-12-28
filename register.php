<?php
/**
 * Registration Page
 * Modern split-screen auth layout matching MbokaHub brand palette
 */
require_once "includes/db_connect.php";
$categories = $pdo->query("SELECT * FROM categories ORDER BY name_en ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Create Account | MbokaHub</title>
    <link rel="icon" type="image/png" href="assets/images/mbokahub-logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            -webkit-tap-highlight-color: transparent;
            background-color: #f8fafc;
            background-image:
                radial-gradient(ellipse 75% 45% at 85% 0%, rgba(0, 82, 165, 0.08), transparent 65%),
                radial-gradient(ellipse 55% 40% at 95% 95%, rgba(249, 115, 22, 0.08), transparent 65%),
                radial-gradient(rgba(148, 163, 184, 0.25) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 24px 24px;
        }
        .vibrant-orange { background: linear-gradient(135deg, #F97316 0%, #EA580C 100%); }
        .vibrant-blue { background: linear-gradient(135deg, #0A2A5E 0%, #0052A5 100%); }
    </style>
</head>
<body class="min-h-screen text-slate-900 antialiased">

    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">

        <!-- Photo Showcase Panel (Compact banner on mobile, full left split on desktop) -->
        <aside class="flex lg:col-span-5 relative bg-[#0A2A5E] text-white overflow-hidden flex-col justify-between p-5 sm:p-8 lg:p-10 xl:p-14 min-h-[210px] sm:min-h-[240px] lg:sticky lg:top-0 lg:h-screen">
            <!-- Background Photo -->
            <img src="https://images.unsplash.com/photo-1581094794329-c8112a89af12?q=80&w=1600&auto=format&fit=crop"
                 alt="TVET Technician at Work"
                 class="absolute inset-0 w-full h-full object-cover opacity-55">
            <!-- Brand Gradient Overlay -->
            <div class="absolute inset-0 bg-gradient-to-t from-[#0A2A5E] via-[#0A2A5E]/65 to-[#0052A5]/45"></div>
            <div class="absolute -bottom-24 -right-24 w-80 h-80 rounded-full bg-orange-500/25 blur-3xl pointer-events-none"></div>

            <!-- Top Brand Pill -->
            <div class="relative z-10 flex items-center justify-between">
                <a href="index.php" class="inline-flex items-center bg-white/95 backdrop-blur-md px-3 py-2 lg:px-4 lg:py-2.5 rounded-xl lg:rounded-2xl shadow-xl hover:scale-105 transition-transform">
                    <img src="assets/images/mbokahub-logo.png" alt="MbokaHub" class="h-7 sm:h-8 lg:h-9 w-auto object-contain">
                </a>
                <a href="index.php" class="text-xs font-bold text-white/90 hover:text-white transition-colors flex items-center gap-1.5 bg-white/10 backdrop-blur-sm px-3 py-1.5 rounded-full">
                    <i class="fas fa-arrow-left text-[10px]"></i>
                    <span class="lg:hidden">Home</span>
                    <span class="hidden lg:inline">Marketplace</span>
                </a>
            </div>

            <!-- Bottom Editorial Copy -->
            <div class="relative z-10 max-w-md mt-6 lg:mt-0">
                <span class="inline-flex items-center gap-2 px-3 py-1 lg:px-3.5 lg:py-1.5 rounded-full bg-orange-500/25 border border-orange-400/40 text-orange-300 text-[10px] lg:text-[11px] font-extrabold uppercase tracking-wider mb-2.5 lg:mb-5">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-400"></span>
                    Join MbokaHub Today
                </span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold leading-[1.12] tracking-tight mb-1 lg:mb-4">
                    Build your reputation. <span class="text-orange-400 italic">Get hired</span> faster.
                </h2>
                <p class="hidden lg:block text-blue-100/90 text-sm xl:text-base leading-relaxed mb-8">
                    Whether you're looking for trusted artisans or showcasing your TVET trade portfolio, your journey starts here.
                </p>

                <div class="hidden lg:block space-y-3 pt-6 border-t border-white/15 text-xs font-semibold text-blue-100">
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center text-orange-400"><i class="fas fa-briefcase"></i></span>
                        <span>Post jobs or bid on live projects across Kenya</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center text-orange-400"><i class="fas fa-file-pdf"></i></span>
                        <span>Auto-generated Pro Portfolio &amp; PDF Resume for Fundis</span>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Right Form Panel -->
        <main class="lg:col-span-7 flex items-center justify-center p-4 sm:p-8 md:p-10">
            <div class="w-full max-w-lg py-2 lg:py-4">

                <!-- Heading -->
                <div class="mb-6">
                    <span class="inline-block text-[11px] font-extrabold uppercase tracking-widest text-orange-600 bg-orange-50 px-3 py-1 rounded-full border border-orange-200/70 mb-3">
                        Free Account
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0A2A5E] tracking-tight">Create your MbokaHub account</h1>
                    <p class="text-slate-500 text-sm font-medium mt-1">Join thousands of clients, Fundis, and contractors.</p>
                </div>

                <!-- Register Card -->
                <div class="bg-white p-6 sm:p-8 rounded-3xl shadow-xl shadow-blue-900/5 border border-slate-100">
                    <form action="process_register.php" method="POST" class="space-y-4">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">First Name</label>
                                <input type="text" name="first_name" required placeholder="e.g. Samuel"
                                       class="w-full bg-slate-50 rounded-xl px-4 py-3 text-sm font-medium text-slate-900 border-2 border-transparent focus:bg-white focus:border-[#0052A5]/40 focus:outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Last Name</label>
                                <input type="text" name="last_name" required placeholder="e.g. Kamau"
                                       class="w-full bg-slate-50 rounded-xl px-4 py-3 text-sm font-medium text-slate-900 border-2 border-transparent focus:bg-white focus:border-[#0052A5]/40 focus:outline-none transition-all">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Username</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm font-bold">@</span>
                                    <input type="text" name="user_name" id="user_name" required placeholder="samuel.kamau"
                                           class="w-full bg-slate-50 rounded-xl pl-9 pr-4 py-3 text-sm font-medium text-slate-900 border-2 border-transparent focus:bg-white focus:border-[#0052A5]/40 focus:outline-none transition-all">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Email Address</label>
                                <input type="email" name="email" required placeholder="you@example.com"
                                       class="w-full bg-slate-50 rounded-xl px-4 py-3 text-sm font-medium text-slate-900 border-2 border-transparent focus:bg-white focus:border-[#0052A5]/40 focus:outline-none transition-all">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">I am joining as a...</label>
                            <select name="role" id="role-select" onchange="toggleCategory()"
                                    class="w-full bg-slate-50 rounded-xl px-4 py-3 text-sm font-semibold text-slate-900 border-2 border-transparent focus:bg-white focus:border-[#0052A5]/40 focus:outline-none transition-all cursor-pointer">
                                <option value="hirer">Hirer (I want to hire Fundis)</option>
                                <option value="fundi">Fundi (I am a skilled worker)</option>
                                <option value="contractor">Contractor (Professional Entity)</option>
                            </select>
                        </div>

                        <!-- Category selection (Only for Fundis) -->
                        <div id="category-container" class="hidden">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">My Primary Trade / Specialty</label>
                            <select name="category_id" class="w-full bg-orange-50/60 rounded-xl px-4 py-3 text-sm font-semibold text-slate-900 border-2 border-orange-200/70 focus:bg-white focus:border-orange-400 focus:outline-none transition-all cursor-pointer">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo (int)$cat['id']; ?>"><?php echo htmlspecialchars($cat['name_en']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Password</label>
                                <div class="relative">
                                    <input id="reg-password" type="password" name="password" required placeholder="Create password"
                                           class="w-full bg-slate-50 rounded-xl pl-4 pr-10 py-3 text-sm font-medium text-slate-900 border-2 border-transparent focus:bg-white focus:border-[#0052A5]/40 focus:outline-none transition-all">
                                    <button type="button" onclick="togglePass('reg-password', this)" aria-label="Toggle password visibility"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#0A2A5E] p-1">
                                        <i class="fas fa-eye text-xs"></i>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Confirm Password</label>
                                <div class="relative">
                                    <input id="reg-confirm" type="password" name="confirm_password" required placeholder="Repeat password"
                                           class="w-full bg-slate-50 rounded-xl pl-4 pr-10 py-3 text-sm font-medium text-slate-900 border-2 border-transparent focus:bg-white focus:border-[#0052A5]/40 focus:outline-none transition-all">
                                    <button type="button" onclick="togglePass('reg-confirm', this)" aria-label="Toggle confirm password visibility"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#0A2A5E] p-1">
                                        <i class="fas fa-eye text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="w-full vibrant-orange text-white py-3.5 sm:py-4 rounded-xl font-bold text-sm sm:text-base shadow-lg shadow-orange-500/25 hover:opacity-95 active:scale-[0.99] transition-all flex items-center justify-center gap-2 mt-2">
                            <span>Create Account</span>
                            <i class="fas fa-arrow-right text-xs"></i>
                        </button>
                    </form>

                    <div class="mt-6 pt-6 border-t border-slate-100 text-center">
                        <p class="text-slate-500 text-xs sm:text-sm font-medium">
                            Already have an account?
                            <a href="login.php" class="text-[#0052A5] font-bold hover:text-orange-600 hover:underline ml-1">Sign In Instead</a>
                        </p>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        const firstNameInput = document.getElementsByName('first_name')[0];
        const lastNameInput = document.getElementsByName('last_name')[0];
        const userNameInput = document.getElementById('user_name');

        function suggestUsername() {
            const fname = firstNameInput.value.trim().toLowerCase().replace(/[^a-z0-9]/g, '');
            const lname = lastNameInput.value.trim().toLowerCase().replace(/[^a-z0-9]/g, '');
            if (fname && lname && !userNameInput.dataset.edited) {
                userNameInput.value = `${fname}.${lname}${Math.floor(Math.random() * 99)}`;
            }
        }

        firstNameInput.addEventListener('input', suggestUsername);
        lastNameInput.addEventListener('input', suggestUsername);
        userNameInput.addEventListener('input', () => {
            userNameInput.dataset.edited = "true";
        });

        function toggleCategory() {
            const role = document.getElementById('role-select').value;
            const container = document.getElementById('category-container');
            container.classList.toggle('hidden', role !== 'fundi');
        }
        toggleCategory();

        function togglePass(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
</body>
</html>
