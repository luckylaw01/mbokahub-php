<?php
/**
 * Login Page
 * Modern split-screen auth layout matching MbokaHub brand palette
 */
$registered_success = isset($_GET['registered']) && $_GET['registered'] === 'success';
$login_error = isset($_GET['error']) && $_GET['error'] === 'invalid';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Sign In | MbokaHub</title>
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
        input[type="checkbox"]:checked + div {
            background-color: #0052A5;
            border-color: #0052A5;
        }
        input[type="checkbox"]:checked + div i {
            opacity: 1;
        }
    </style>
</head>
<body class="min-h-screen text-slate-900 antialiased">

    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">

        <!-- Photo Showcase Panel (Compact banner on mobile, full left split on desktop) -->
        <aside class="flex lg:col-span-5 xl:col-span-6 relative bg-[#0A2A5E] text-white overflow-hidden flex-col justify-between p-5 sm:p-8 lg:p-10 xl:p-14 min-h-[210px] sm:min-h-[240px] lg:min-h-screen">
            <!-- Background Photo -->
            <img src="https://images.unsplash.com/photo-1504307651254-35680f356dfd?q=80&w=1600&auto=format&fit=crop"
                 alt="Skilled Kenyan Artisan"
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
                    <span class="hidden lg:inline">Back to Marketplace</span>
                </a>
            </div>

            <!-- Bottom Editorial Copy -->
            <div class="relative z-10 max-w-lg mt-6 lg:mt-0">
                <span class="inline-flex items-center gap-2 px-3 py-1 lg:px-3.5 lg:py-1.5 rounded-full bg-orange-500/25 border border-orange-400/40 text-orange-300 text-[10px] lg:text-[11px] font-extrabold uppercase tracking-wider mb-2.5 lg:mb-5">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-400"></span>
                    Kenya's TVET &amp; Artisan Hub
                </span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl xl:text-5xl font-extrabold leading-[1.12] tracking-tight mb-1 lg:mb-4">
                    Trusted craftsmanship, <span class="text-orange-400 italic">one click</span> away.
                </h2>
                <p class="hidden lg:block text-blue-100/90 text-sm xl:text-base leading-relaxed mb-8">
                    Sign in to manage your projects, hire verified Fundis across Kenya, or showcase your TVET-certified skills.
                </p>

                <div class="hidden lg:grid grid-cols-3 gap-3 pt-6 border-t border-white/15 text-xs font-semibold text-blue-100">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-shield-check text-orange-400"></i>
                        <span>Verified Pros</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-bolt text-orange-400"></i>
                        <span>Fast Hiring</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-award text-orange-400"></i>
                        <span>TVET Ready</span>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Right Form Panel -->
        <main class="lg:col-span-7 xl:col-span-6 flex items-center justify-center p-4 sm:p-8 md:p-12">
            <div class="w-full max-w-md">

                <!-- Heading -->
                <div class="mb-6">
                    <span class="inline-block text-[11px] font-extrabold uppercase tracking-widest text-orange-600 bg-orange-50 px-3 py-1 rounded-full border border-orange-200/70 mb-3">
                        Welcome Back
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0A2A5E] tracking-tight">Sign in to your account</h1>
                    <p class="text-slate-500 text-sm font-medium mt-1">Enter your credentials to access your MbokaHub dashboard.</p>
                </div>

                <!-- Feedback Messages -->
                <?php if ($registered_success): ?>
                    <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl text-xs sm:text-sm font-bold flex items-center gap-3">
                        <i class="fas fa-check-circle text-emerald-500 text-base"></i>
                        <span>Registration successful! Please sign in below.</span>
                    </div>
                <?php endif; ?>

                <?php if ($login_error): ?>
                    <div class="mb-5 bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-2xl text-xs sm:text-sm font-bold flex items-center gap-3">
                        <i class="fas fa-exclamation-circle text-rose-500 text-base"></i>
                        <span>Invalid email or password. Please try again.</span>
                    </div>
                <?php endif; ?>

                <!-- Login Card -->
                <div class="bg-white p-6 sm:p-8 rounded-3xl shadow-xl shadow-blue-900/5 border border-slate-100">
                    <form action="process_login.php" method="POST" class="space-y-5">

                        <div>
                            <label for="login-email" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Email Address</label>
                            <div class="relative">
                                <i class="fas fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                <input id="login-email" type="email" name="email" required placeholder="you@example.com"
                                       class="w-full bg-slate-50 rounded-xl pl-11 pr-4 py-3.5 text-sm font-medium text-slate-900 border-2 border-transparent focus:bg-white focus:border-[#0052A5]/40 focus:outline-none transition-all">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="login-password" class="block text-xs font-bold uppercase tracking-wider text-slate-500">Password</label>
                                <a href="#" class="text-xs font-bold text-[#0052A5] hover:text-orange-600 transition-colors">Forgot password?</a>
                            </div>
                            <div class="relative">
                                <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                <input id="login-password" type="password" name="password" required placeholder="Enter your password"
                                       class="w-full bg-slate-50 rounded-xl pl-11 pr-11 py-3.5 text-sm font-medium text-slate-900 border-2 border-transparent focus:bg-white focus:border-[#0052A5]/40 focus:outline-none transition-all">
                                <button type="button" onclick="togglePass('login-password', this)" aria-label="Toggle password visibility"
                                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#0A2A5E] p-1">
                                    <i class="fas fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Remember Me -->
                        <div class="flex items-center justify-between pt-1">
                            <label class="flex items-center cursor-pointer group">
                                <input type="checkbox" name="remember_me" class="sr-only">
                                <div class="w-5 h-5 border-2 border-slate-300 rounded-md flex items-center justify-center transition-all group-hover:border-[#0052A5] bg-white">
                                    <i class="fas fa-check text-[10px] text-white opacity-0 transition-opacity"></i>
                                </div>
                                <span class="ml-2.5 text-xs sm:text-sm font-semibold text-slate-600 group-hover:text-[#0A2A5E]">Keep me signed in</span>
                            </label>
                        </div>

                        <button type="submit" class="w-full vibrant-orange text-white py-3.5 sm:py-4 rounded-xl font-bold text-sm sm:text-base shadow-lg shadow-orange-500/25 hover:opacity-95 active:scale-[0.99] transition-all flex items-center justify-center gap-2">
                            <span>Sign In</span>
                            <i class="fas fa-arrow-right text-xs"></i>
                        </button>
                    </form>

                    <div class="mt-6 pt-6 border-t border-slate-100 text-center">
                        <p class="text-slate-500 text-xs sm:text-sm font-medium">
                            New to MbokaHub?
                            <a href="register.php" class="text-[#0052A5] font-bold hover:text-orange-600 hover:underline ml-1">Create an Account</a>
                        </p>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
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
