<!-- Business Owner Sidebar -->
<aside id="sidebar" class="fixed top-0 left-0 h-full w-64 bg-white shadow-lg z-40 transform -translate-x-full lg:translate-x-0 transition-transform duration-300">
    <!-- Brand -->
    <div class="flex items-center gap-3 px-6 py-5 border-b border-gray-100">
        <div class="w-10 h-10 bg-primary rounded-xl flex items-center justify-center">
            <i class="fas fa-briefcase text-white text-sm"></i>
        </div>
        <div>
            <h1 class="text-lg font-bold text-gray-800">RecoSystem</h1>
            <p class="text-xs text-gray-400">Business Panel</p>
        </div>
    </div>

    <!-- User Info -->
    <div class="px-6 py-4 border-b border-gray-100">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                <i class="fas fa-building text-primary text-sm"></i>
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-700"><?= htmlspecialchars($_SESSION['user_name']) ?></p>
                <p class="text-xs text-gray-400">Business Owner</p>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="px-4 py-4 space-y-1 overflow-y-auto" style="max-height: calc(100vh - 200px);">
        <?php
        $current_page = basename($_SERVER['PHP_SELF']);
        $nav_items = [
            ['dashboard.php', 'fas fa-home', 'Dashboard'],
            ['post-job.php', 'fas fa-plus-circle', 'Post a Job'],
            ['manage-jobs.php', 'fas fa-list', 'Manage Jobs'],
            ['view-applicants.php', 'fas fa-users', 'View Applicants'],
            ['interviews.php', 'fas fa-calendar-alt', 'Interviews'],
            ['feedback.php', 'fas fa-comment-dots', 'Feedback'],
            ['profile.php', 'fas fa-user-cog', 'Company Profile'],
        ];
        foreach ($nav_items as $item):
            $active = ($current_page === $item[0]) ? 'bg-blue-50 text-primary font-semibold' : 'text-gray-600 hover:bg-gray-50';
        ?>
        <a href="<?= $item[0] ?>" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm <?= $active ?> transition">
            <i class="<?= $item[1] ?> w-5 text-center"></i>
            <span><?= $item[2] ?></span>
        </a>
        <?php endforeach; ?>

        <div class="border-t border-gray-100 mt-4 pt-4">
            <a href="../logout.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm text-red-500 hover:bg-red-50 transition">
                <i class="fas fa-sign-out-alt w-5 text-center"></i>
                <span>Logout</span>
            </a>
        </div>
    </nav>
</aside>

<!-- Mobile overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black/40 z-30 hidden lg:hidden" onclick="toggleSidebar()"></div>

<!-- Top bar for mobile -->
<header class="lg:hidden fixed top-0 left-0 right-0 bg-white shadow-sm z-20 px-4 py-3 flex items-center justify-between">
    <button onclick="toggleSidebar()" class="text-gray-600 hover:text-primary">
        <i class="fas fa-bars text-xl"></i>
    </button>
    <span class="font-bold text-gray-800">RecoSystem</span>
    <div class="w-8"></div>
</header>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
}
</script>