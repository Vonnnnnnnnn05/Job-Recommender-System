<?php
session_start();
require_once 'conn.php';

// Redirect already-authenticated users to their dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
        exit();
    } elseif ($_SESSION['role'] === 'applicant') {
        header("Location: applicant/dashboard.php");
        exit();
    } elseif ($_SESSION['role'] === 'business_owner') {
        header("Location: business-owners/dashboard.php");
        exit();
    }
}

$login_error = '';
$register_error = '';
$register_success = '';
$active_modal = ''; // 'login' | 'register' | ''

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'login') {
        $active_modal = 'login';
        $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        $query = "SELECT * FROM users WHERE email = '$email' AND status = 'active'";
        $result = mysqli_query($conn, $query);

        if ($result && mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'admin') header("Location: admin/dashboard.php");
                elseif ($user['role'] === 'applicant') header("Location: applicant/dashboard.php");
                elseif ($user['role'] === 'business_owner') header("Location: business-owners/dashboard.php");
                exit();
            } else {
                $login_error = 'Invalid email or password.';
            }
        } else {
            $login_error = 'Invalid email or password.';
        }
    } elseif ($action === 'register') {
        $active_modal = 'register';
        $name = mysqli_real_escape_string($conn, trim($_POST['name'] ?? ''));
        $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $role = $_POST['role'] ?? '';

        if (empty($name) || empty($email) || empty($password) || empty($role)) {
            $register_error = 'All fields are required.';
        } elseif ($password !== $confirm_password) {
            $register_error = 'Passwords do not match.';
        } elseif (strlen($password) < 6) {
            $register_error = 'Password must be at least 6 characters.';
        } elseif (!in_array($role, ['applicant', 'business_owner'])) {
            $register_error = 'Invalid role selected.';
        } else {
            $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
            if ($check && mysqli_num_rows($check) > 0) {
                $register_error = 'Email already registered.';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query = "INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$hashed_password', '$role')";

                if (mysqli_query($conn, $query)) {
                    $user_id = mysqli_insert_id($conn);

                    if ($role === 'applicant') {
                        mysqli_query($conn, "INSERT INTO applicant_profiles (user_id) VALUES ($user_id)");
                    } elseif ($role === 'business_owner') {
                        $company_name = mysqli_real_escape_string($conn, trim($_POST['company_name'] ?? $name . "'s Company"));
                        if ($company_name === '') {
                            $company_name = mysqli_real_escape_string($conn, $name . "'s Company");
                        }
                        mysqli_query($conn, "INSERT INTO business_profiles (user_id, company_name) VALUES ($user_id, '$company_name')");
                    }

                    $register_success = 'Registration successful! You can now sign in.';
                    $active_modal = 'login';
                } else {
                    $register_error = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

// Fetch live public stats and featured open jobs (graceful fallback if DB is not yet imported)
$stats = [
    'open_jobs' => 0,
    'companies' => 0,
    'applicants' => 0,
];
$featured_jobs = [];

if ($conn) {
    if ($res = @mysqli_query($conn, "SELECT COUNT(*) AS total FROM job_posts WHERE status = 'open'")) {
        $stats['open_jobs'] = (int)(mysqli_fetch_assoc($res)['total'] ?? 0);
    }
    if ($res = @mysqli_query($conn, "SELECT COUNT(*) AS total FROM business_profiles")) {
        $stats['companies'] = (int)(mysqli_fetch_assoc($res)['total'] ?? 0);
    }
    if ($res = @mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'applicant' AND status = 'active'")) {
        $stats['applicants'] = (int)(mysqli_fetch_assoc($res)['total'] ?? 0);
    }

    $jobs_query = "SELECT j.id, j.title, j.description, j.skills_needed, j.location, j.salary_min, j.salary_max, j.job_type, j.created_at, bp.company_name
                   FROM job_posts j
                   JOIN business_profiles bp ON j.business_id = bp.id
                   WHERE j.status = 'open'
                   ORDER BY j.created_at DESC
                   LIMIT 6";
    if ($jobs_res = @mysqli_query($conn, $jobs_query)) {
        while ($row = mysqli_fetch_assoc($jobs_res)) {
            $featured_jobs[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RecoSystem — Job Recommendation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#2F80ED',
                        secondary: '#E5E7EB',
                        accent: '#10B981',
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-gray-50 text-gray-800 antialiased">

    <!-- Sticky Navigation -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-secondary">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="index.php" class="flex items-center gap-3">
                <div class="w-10 h-10 bg-primary rounded-xl flex items-center justify-center shadow-sm">
                    <i class="fas fa-briefcase text-white text-lg"></i>
                </div>
                <div>
                    <span class="text-xl font-bold text-gray-800 tracking-tight">RecoSystem</span>
                    <span class="hidden sm:inline-block ml-2 text-xs font-medium px-2.5 py-0.5 rounded-full bg-blue-50 text-primary">Job Matching</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-gray-600">
                <a href="#featured-jobs" class="hover:text-primary transition">Featured Jobs</a>
                <a href="#how-it-works" class="hover:text-primary transition">How It Works</a>
                <a href="#for-roles" class="hover:text-primary transition">For Talent &amp; Employers</a>
            </nav>

            <div class="flex items-center gap-3">
                <button type="button" onclick="openModal('login')"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-gray-700 hover:text-primary border border-secondary hover:border-primary/40 bg-white rounded-xl transition">
                    <i class="fas fa-sign-in-alt text-xs"></i>
                    <span>Sign In</span>
                </button>
                <button type="button" onclick="openModal('register')"
                    class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-primary hover:bg-blue-600 rounded-xl shadow-sm transition">
                    <i class="fas fa-user-plus text-xs"></i>
                    <span>Register</span>
                </button>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="bg-gradient-to-b from-blue-50/70 via-white to-gray-50 border-b border-secondary">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-22 text-center">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-50 border border-blue-100 text-primary text-xs font-semibold mb-6">
                <span class="w-2 h-2 rounded-full bg-accent"></span>
                Skill-Based Job Recommendation System
            </div>

            <h1 class="text-4xl sm:text-5xl font-extrabold text-gray-800 tracking-tight leading-tight max-w-3xl mx-auto">
                Find roles that actually match your <span class="text-primary">skills</span>.
            </h1>

            <p class="text-lg text-gray-500 max-w-2xl mx-auto mt-5 leading-relaxed">
                RecoSystem connects job seekers with growing companies using skill-based recommendations, streamlined applications, and built-in interview scheduling.
            </p>

            <div class="flex flex-wrap items-center justify-center gap-4 mt-8">
                <a href="#featured-jobs"
                    class="inline-flex items-center gap-2 px-5 py-3 text-primary hover:text-blue-700 font-semibold transition">
                    <span>Browse Open Jobs</span>
                    <i class="fas fa-arrow-down text-xs"></i>
                </a>
            </div>

            <!-- Live Platform Stats -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 max-w-3xl mx-auto mt-12">
                <div class="bg-white rounded-2xl border border-secondary p-5 shadow-sm">
                    <p class="text-3xl font-bold text-primary"><?= $stats['open_jobs'] ?></p>
                    <p class="text-sm text-gray-500 mt-1">Open Positions</p>
                </div>
                <div class="bg-white rounded-2xl border border-secondary p-5 shadow-sm">
                    <p class="text-3xl font-bold text-accent"><?= $stats['companies'] ?></p>
                    <p class="text-sm text-gray-500 mt-1">Hiring Companies</p>
                </div>
                <div class="bg-white rounded-2xl border border-secondary p-5 shadow-sm">
                    <p class="text-3xl font-bold text-gray-800"><?= $stats['applicants'] ?></p>
                    <p class="text-sm text-gray-500 mt-1">Active Applicants</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Open Jobs -->
    <section id="featured-jobs" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-primary">Opportunities</span>
                <h2 class="text-3xl font-bold text-gray-800 mt-1">Latest Open Positions</h2>
                <p class="text-gray-500 mt-1">Sign in or register as an applicant to get personalized skill-match scores and apply.</p>
            </div>
            <button type="button" onclick="openModal('register')"
                class="inline-flex items-center gap-2 text-sm font-semibold text-primary hover:text-blue-700 transition">
                <span>Create profile to apply</span>
                <i class="fas fa-arrow-right"></i>
            </button>
        </div>

        <?php if (!empty($featured_jobs)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($featured_jobs as $job): ?>
                    <?php
                        $skills = array_filter(array_map('trim', explode(',', $job['skills_needed'] ?? '')));
                        $type_colors = [
                            'full-time' => 'bg-blue-50 text-primary border-blue-200',
                            'part-time' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'contract'  => 'bg-purple-50 text-purple-700 border-purple-200',
                            'freelance' => 'bg-emerald-50 text-accent border-emerald-200',
                        ];
                        $badge_class = $type_colors[$job['job_type']] ?? 'bg-gray-100 text-gray-700 border-secondary';
                    ?>
                    <div class="bg-white rounded-2xl border border-secondary p-6 shadow-sm hover:shadow-md hover:border-primary/40 transition flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border <?= $badge_class ?>">
                                    <?= htmlspecialchars(ucwords(str_replace('-', ' ', $job['job_type']))) ?>
                                </span>
                                <?php if ($job['salary_min'] && $job['salary_max']): ?>
                                    <span class="text-xs font-semibold text-accent bg-emerald-50 px-2.5 py-1 rounded-full">
                                        ₱<?= number_format((float)$job['salary_min']) ?> – ₱<?= number_format((float)$job['salary_max']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <h3 class="text-lg font-bold text-gray-800 leading-snug"><?= htmlspecialchars($job['title']) ?></h3>
                            <p class="text-sm font-medium text-primary mt-1 flex items-center gap-1.5">
                                <i class="fas fa-building text-xs"></i>
                                <?= htmlspecialchars($job['company_name']) ?>
                            </p>

                            <?php if (!empty($job['location'])): ?>
                                <p class="text-xs text-gray-500 mt-1.5 flex items-center gap-1.5">
                                    <i class="fas fa-location-dot"></i>
                                    <?= htmlspecialchars($job['location']) ?>
                                </p>
                            <?php endif; ?>

                            <p class="text-sm text-gray-600 mt-3">
                                <?= htmlspecialchars(mb_strimwidth($job['description'], 0, 120, '...')) ?>
                            </p>

                            <?php if (!empty($skills)): ?>
                                <div class="flex flex-wrap gap-1.5 mt-4">
                                    <?php foreach (array_slice($skills, 0, 4) as $skill): ?>
                                        <span class="text-xs px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 font-medium">
                                            <?= htmlspecialchars($skill) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mt-5 pt-4 border-t border-gray-100 flex items-center justify-between">
                            <span class="text-xs text-gray-400">
                                Posted <?= date('M d, Y', strtotime($job['created_at'])) ?>
                            </span>
                            <button type="button" onclick="openModal('login')"
                                class="text-sm font-semibold text-primary hover:text-blue-700 inline-flex items-center gap-1">
                                Apply <i class="fas fa-chevron-right text-xs"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl border border-dashed border-secondary p-10 text-center">
                <i class="fas fa-briefcase text-gray-300 text-4xl mb-3"></i>
                <p class="text-gray-600 font-medium">No open jobs are listed yet.</p>
                <p class="text-sm text-gray-400 mt-1">Import <code class="bg-gray-100 px-1.5 py-0.5 rounded">db/reco.sql</code> or sign in as a business owner to post your first job.</p>
            </div>
        <?php endif; ?>
    </section>

    <!-- How It Works -->
    <section id="how-it-works" class="bg-white border-y border-secondary py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <span class="text-xs font-semibold uppercase tracking-wider text-primary">Workflow</span>
                <h2 class="text-3xl font-bold text-gray-800 mt-1">How RecoSystem Works</h2>
                <p class="text-gray-500 mt-2">From profile creation to scheduled interviews in three straightforward steps.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="p-6 rounded-2xl bg-gray-50 border border-secondary">
                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-primary flex items-center justify-center font-bold text-lg mb-4">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800 mb-2">1. Build Your Profile</h3>
                    <p class="text-sm text-gray-600 leading-relaxed">
                        Register as an applicant or business owner. Applicants list their skills and upload resumes; employers publish their company profile.
                    </p>
                </div>

                <div class="p-6 rounded-2xl bg-gray-50 border border-secondary">
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-accent flex items-center justify-center font-bold text-lg mb-4">
                        <i class="fas fa-wand-magic-sparkles"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800 mb-2">2. Get Smart Matches</h3>
                    <p class="text-sm text-gray-600 leading-relaxed">
                        Our recommendation engine compares applicant skills against job requirements so candidates immediately see their best-fit roles.
                    </p>
                </div>

                <div class="p-6 rounded-2xl bg-gray-50 border border-secondary">
                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-primary flex items-center justify-center font-bold text-lg mb-4">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800 mb-2">3. Interview &amp; Hire</h3>
                    <p class="text-sm text-gray-600 leading-relaxed">
                        Submit applications and requirements, schedule interviews, and exchange structured employer feedback—all in one place.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Role Highlights -->
    <section id="for-roles" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="bg-white rounded-2xl border border-secondary p-8 shadow-sm">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-primary text-xs font-semibold mb-4">
                    <i class="fas fa-user-tie"></i> For Job Seekers
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">Discover jobs tailored to your skills</h3>
                <ul class="space-y-2.5 text-sm text-gray-600 mb-6">
                    <li class="flex items-center gap-2.5"><i class="fas fa-check text-accent"></i> Skill-matched job recommendations</li>
                    <li class="flex items-center gap-2.5"><i class="fas fa-check text-accent"></i> One-click applications with requirement uploads</li>
                    <li class="flex items-center gap-2.5"><i class="fas fa-check text-accent"></i> Live application status &amp; interview schedule tracking</li>
                </ul>
                <button type="button" onclick="openModal('register', 'applicant')"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-primary hover:text-blue-700">
                    Register as Applicant <i class="fas fa-arrow-right text-xs"></i>
                </button>
            </div>

            <div class="bg-white rounded-2xl border border-secondary p-8 shadow-sm">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 text-accent text-xs font-semibold mb-4">
                    <i class="fas fa-building"></i> For Business Owners
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">Hire faster with organized pipelines</h3>
                <ul class="space-y-2.5 text-sm text-gray-600 mb-6">
                    <li class="flex items-center gap-2.5"><i class="fas fa-check text-accent"></i> Post &amp; manage open roles with required skill tags</li>
                    <li class="flex items-center gap-2.5"><i class="fas fa-check text-accent"></i> Review applicant profiles, resumes &amp; attachments</li>
                    <li class="flex items-center gap-2.5"><i class="fas fa-check text-accent"></i> Schedule interviews and leave candidate feedback</li>
                </ul>
                <button type="button" onclick="openModal('register', 'business_owner')"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-accent hover:text-emerald-700">
                    Register as Business Owner <i class="fas fa-arrow-right text-xs"></i>
                </button>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-white border-t border-secondary py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2.5 text-gray-800 font-semibold">
                <div class="w-8 h-8 bg-primary rounded-lg flex items-center justify-center">
                    <i class="fas fa-briefcase text-white text-sm"></i>
                </div>
                <span>RecoSystem</span>
                <span class="text-gray-400 font-normal text-sm">&mdash; Job Recommendation System</span>
            </div>
            <div class="flex items-center gap-6 text-sm text-gray-500">
                <a href="#featured-jobs" class="hover:text-primary transition">Featured Jobs</a>
                <a href="#how-it-works" class="hover:text-primary transition">How It Works</a>
                <button type="button" onclick="openModal('login')" class="hover:text-primary transition">Sign In</button>
                <button type="button" onclick="openModal('register')" class="hover:text-primary transition">Register</button>
            </div>
        </div>
    </footer>

    <!-- SIGN IN MODAL -->
    <div id="login-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-sm p-4"
         onclick="handleBackdropClick(event, 'login')">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-7 sm:p-8 relative border border-secondary" onclick="event.stopPropagation()">
            <button type="button" onclick="closeModals()" aria-label="Close modal"
                class="absolute top-4 right-4 w-9 h-9 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center transition">
                <i class="fas fa-times"></i>
            </button>

            <div class="flex items-center gap-3 mb-6">
                <div class="w-11 h-11 rounded-xl bg-primary text-white flex items-center justify-center shadow-sm">
                    <i class="fas fa-briefcase text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-800">Sign In</h2>
                    <p class="text-xs text-gray-500">Welcome back to RecoSystem</p>
                </div>
            </div>

            <?php if ($login_error): ?>
                <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl mb-4 text-sm flex items-center gap-2">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($login_error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($register_success): ?>
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-4 text-sm flex items-center gap-2">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($register_success) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="action" value="login">

                <div class="mb-4">
                    <label for="login-email" class="block text-sm font-medium text-gray-700 mb-1.5">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input id="login-email" type="email" name="email" required
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                            class="w-full pl-10 pr-4 py-3 border border-secondary rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition text-sm"
                            placeholder="Enter your email">
                    </div>
                </div>

                <div class="mb-5">
                    <label for="login-password" class="block text-sm font-medium text-gray-700 mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input id="login-password" type="password" name="password" required
                            class="w-full pl-10 pr-4 py-3 border border-secondary rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition text-sm"
                            placeholder="Enter your password">
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-primary hover:bg-blue-600 text-white font-semibold py-3 rounded-xl transition duration-200 shadow-md hover:shadow-lg">
                    <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                </button>
            </form>

            <!-- Quick Demo Accounts Helper -->
            <div class="mt-5 pt-4 border-t border-gray-100">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-2">Quick Demo Fill</p>
                <div class="grid grid-cols-3 gap-2 text-xs">
                    <button type="button" onclick="fillDemo('juan@example.com', 'demo123')"
                        class="px-2.5 py-2 rounded-lg bg-gray-50 hover:bg-blue-50 text-gray-700 hover:text-primary border border-secondary font-medium transition">
                        Applicant
                    </button>
                    <button type="button" onclick="fillDemo('hr@techflow.ph', 'demo123')"
                        class="px-2.5 py-2 rounded-lg bg-gray-50 hover:bg-blue-50 text-gray-700 hover:text-primary border border-secondary font-medium transition">
                        Employer
                    </button>
                    <button type="button" onclick="fillDemo('admin@reco.com', 'admin123')"
                        class="px-2.5 py-2 rounded-lg bg-gray-50 hover:bg-blue-50 text-gray-700 hover:text-primary border border-secondary font-medium transition">
                        Admin
                    </button>
                </div>
            </div>

            <div class="mt-5 text-center">
                <p class="text-gray-500 text-sm">Don't have an account?
                    <button type="button" onclick="openModal('register')" class="text-primary hover:text-blue-600 font-semibold">
                        Register here
                    </button>
                </p>
            </div>
        </div>
    </div>

    <!-- REGISTER MODAL -->
    <div id="register-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-sm p-4 overflow-y-auto"
         onclick="handleBackdropClick(event, 'register')">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-7 sm:p-8 relative border border-secondary my-8" onclick="event.stopPropagation()">
            <button type="button" onclick="closeModals()" aria-label="Close modal"
                class="absolute top-4 right-4 w-9 h-9 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center transition">
                <i class="fas fa-times"></i>
            </button>

            <div class="flex items-center gap-3 mb-6">
                <div class="w-11 h-11 rounded-xl bg-accent text-white flex items-center justify-center shadow-sm">
                    <i class="fas fa-user-plus text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-800">Create Account</h2>
                    <p class="text-xs text-gray-500">Join RecoSystem as an applicant or employer</p>
                </div>
            </div>

            <?php if ($register_error): ?>
                <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl mb-4 text-sm flex items-center gap-2">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($register_error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="action" value="register">

                <!-- Role Selection -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">I am registering as</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="cursor-pointer">
                            <input type="radio" name="role" value="applicant" class="peer hidden"
                                <?= (($_POST['role'] ?? 'applicant') === 'applicant') ? 'checked' : '' ?>
                                onchange="toggleCompanyField(this.value)">
                            <div class="p-3 border-2 border-secondary rounded-xl text-center peer-checked:border-primary peer-checked:bg-blue-50 transition">
                                <i class="fas fa-user-tie text-primary text-lg mb-1 block"></i>
                                <span class="text-sm font-semibold text-gray-700">Applicant</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="role" value="business_owner" class="peer hidden"
                                <?= (($_POST['role'] ?? '') === 'business_owner') ? 'checked' : '' ?>
                                onchange="toggleCompanyField(this.value)">
                            <div class="p-3 border-2 border-secondary rounded-xl text-center peer-checked:border-primary peer-checked:bg-blue-50 transition">
                                <i class="fas fa-building text-accent text-lg mb-1 block"></i>
                                <span class="text-sm font-semibold text-gray-700">Business Owner</span>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="mb-3.5">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                    <input type="text" name="name" required
                        value="<?= htmlspecialchars(($_POST['action'] ?? '') === 'register' ? ($_POST['name'] ?? '') : '') ?>"
                        class="w-full px-4 py-2.5 border border-secondary rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition text-sm"
                        placeholder="Juan Dela Cruz">
                </div>

                <div id="company-field" class="mb-3.5 hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Company Name</label>
                    <input type="text" name="company_name"
                        value="<?= htmlspecialchars($_POST['company_name'] ?? '') ?>"
                        class="w-full px-4 py-2.5 border border-secondary rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition text-sm"
                        placeholder="Acme Tech Corp">
                </div>

                <div class="mb-3.5">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                    <input type="email" name="email" required
                        value="<?= htmlspecialchars(($_POST['action'] ?? '') === 'register' ? ($_POST['email'] ?? '') : '') ?>"
                        class="w-full px-4 py-2.5 border border-secondary rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition text-sm"
                        placeholder="you@example.com">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <input type="password" name="password" required minlength="6"
                            class="w-full px-4 py-2.5 border border-secondary rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition text-sm"
                            placeholder="Min. 6 chars">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Confirm</label>
                        <input type="password" name="confirm_password" required minlength="6"
                            class="w-full px-4 py-2.5 border border-secondary rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition text-sm"
                            placeholder="Repeat password">
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-primary hover:bg-blue-600 text-white font-semibold py-3 rounded-xl transition duration-200 shadow-md hover:shadow-lg">
                    <i class="fas fa-user-plus mr-2"></i>Create Account
                </button>
            </form>

            <div class="mt-5 text-center">
                <p class="text-gray-500 text-sm">Already have an account?
                    <button type="button" onclick="openModal('login')" class="text-primary hover:text-blue-600 font-semibold">
                        Sign in here
                    </button>
                </p>
            </div>
        </div>
    </div>

    <script>
        function openModal(type, defaultRole) {
            closeModals();
            const modal = document.getElementById(type + '-modal');
            if (!modal) return;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');

            if (type === 'register' && defaultRole) {
                const radio = modal.querySelector('input[name="role"][value="' + defaultRole + '"]');
                if (radio) {
                    radio.checked = true;
                    toggleCompanyField(defaultRole);
                }
            }

            const firstInput = modal.querySelector('input:not([type="hidden"]):not([type="radio"])');
            if (firstInput) {
                setTimeout(() => firstInput.focus(), 100);
            }
        }

        function closeModals() {
            ['login-modal', 'register-modal'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.classList.add('hidden');
                    el.classList.remove('flex');
                }
            });
            document.body.classList.remove('overflow-hidden');
        }

        function handleBackdropClick(event, type) {
            if (event.target.id === type + '-modal') {
                closeModals();
            }
        }

        function toggleCompanyField(role) {
            const companyField = document.getElementById('company-field');
            if (!companyField) return;
            const input = companyField.querySelector('input');
            if (role === 'business_owner') {
                companyField.classList.remove('hidden');
                if (input) input.required = true;
            } else {
                companyField.classList.add('hidden');
                if (input) input.required = false;
            }
        }

        function fillDemo(email, password) {
            document.getElementById('login-email').value = email;
            document.getElementById('login-password').value = password;
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeModals();
        });

        // Initialize company field visibility & reopen modal if server returned an error/message
        (function init() {
            const checkedRole = document.querySelector('#register-modal input[name="role"]:checked');
            if (checkedRole) {
                toggleCompanyField(checkedRole.value);
            }
            const activeModal = <?= json_encode($active_modal) ?>;
            if (activeModal) {
                openModal(activeModal);
            }
        })();
    </script>
</body>
</html>
