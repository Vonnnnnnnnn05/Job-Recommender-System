<?php
require_once 'auth_check.php';

// Stats
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'applicant'");
$total_applicants = mysqli_fetch_assoc($res)['total'];

$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'business_owner'");
$total_businesses = mysqli_fetch_assoc($res)['total'];

$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM job_posts");
$total_jobs = mysqli_fetch_assoc($res)['total'];

$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM applications");
$total_applications = mysqli_fetch_assoc($res)['total'];

$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM job_posts WHERE status = 'open'");
$open_jobs = mysqli_fetch_assoc($res)['total'];

$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM interviews WHERE status = 'scheduled'");
$scheduled_interviews = mysqli_fetch_assoc($res)['total'];

// Recent users
$recent_users = [];
$result = mysqli_query($conn, "SELECT u.*, 
    CASE WHEN u.role = 'business_owner' THEN (SELECT company_name FROM business_profiles WHERE user_id = u.id) ELSE NULL END as company_name
    FROM users u ORDER BY u.created_at DESC LIMIT 5");
while ($row = mysqli_fetch_assoc($result)) {
    $recent_users[] = $row;
}

// Recent applications
$recent_apps = [];
$result = mysqli_query($conn, "SELECT a.*, j.title as job_title, bp.company_name, u.name as applicant_name 
    FROM applications a 
    JOIN job_posts j ON a.job_id = j.id 
    JOIN business_profiles bp ON j.business_id = bp.id 
    JOIN applicant_profiles ap ON a.applicant_id = ap.id 
    JOIN users u ON ap.user_id = u.id 
    ORDER BY a.created_at DESC LIMIT 5");
while ($row = mysqli_fetch_assoc($result)) {
    $recent_apps[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: { colors: { primary: '#2F80ED', secondary: '#E5E7EB', accent: '#10B981' } } }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-secondary min-h-screen">
    <?php include '../sidebar/admin.php'; ?>

    <main class="lg:ml-64 pt-16 lg:pt-0 min-h-screen">
        <div class="p-6 lg:p-8">
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-800">Admin Dashboard</h1>
                <p class="text-gray-500 mt-1">System overview and management</p>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Total Applicants</p>
                            <p class="text-3xl font-bold text-gray-800 mt-1"><?= $total_applicants ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-users text-primary text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Business Owners</p>
                            <p class="text-3xl font-bold text-gray-800 mt-1"><?= $total_businesses ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-building text-accent text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Total Jobs</p>
                            <p class="text-3xl font-bold text-gray-800 mt-1"><?= $total_jobs ?></p>
                        </div>
                        <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-briefcase text-yellow-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Open Jobs</p>
                            <p class="text-3xl font-bold text-accent mt-1"><?= $open_jobs ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-door-open text-accent text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Total Applications</p>
                            <p class="text-3xl font-bold text-gray-800 mt-1"><?= $total_applications ?></p>
                        </div>
                        <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-file-alt text-purple-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Scheduled Interviews</p>
                            <p class="text-3xl font-bold text-primary mt-1"><?= $scheduled_interviews ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-calendar-alt text-primary text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Users -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">Recent Users</h2>
                        <a href="manage-users.php" class="text-sm text-primary hover:underline">View All</a>
                    </div>
                    <?php if (empty($recent_users)): ?>
                        <div class="text-center py-8 text-gray-400">
                            <i class="fas fa-users text-4xl mb-3"></i>
                            <p>No users yet</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($recent_users as $user): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 bg-blue-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-<?= $user['role'] === 'business_owner' ? 'building' : ($user['role'] === 'admin' ? 'shield-alt' : 'user') ?> text-primary text-xs"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($user['name']) ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($user['email']) ?></p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium
                                    <?php
                                    switch($user['role']) {
                                        case 'admin': echo 'bg-red-100 text-red-700'; break;
                                        case 'business_owner': echo 'bg-blue-100 text-blue-700'; break;
                                        default: echo 'bg-green-100 text-green-700'; break;
                                    }
                                    ?>">
                                    <?= ucfirst(str_replace('_', ' ', $user['role'])) ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Recent Applications -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">Recent Applications</h2>
                        <a href="manage-jobs.php" class="text-sm text-primary hover:underline">View All</a>
                    </div>
                    <?php if (empty($recent_apps)): ?>
                        <div class="text-center py-8 text-gray-400">
                            <i class="fas fa-file-alt text-4xl mb-3"></i>
                            <p>No applications yet</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($recent_apps as $app): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                                <div>
                                    <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($app['applicant_name']) ?></p>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars($app['job_title']) ?> at <?= htmlspecialchars($app['company_name']) ?></p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium
                                    <?php
                                    switch($app['status']) {
                                        case 'pending': echo 'bg-yellow-100 text-yellow-700'; break;
                                        case 'reviewed': echo 'bg-blue-100 text-blue-700'; break;
                                        case 'approved': echo 'bg-green-100 text-green-700'; break;
                                        case 'declined': echo 'bg-red-100 text-red-700'; break;
                                        case 'interview': echo 'bg-purple-100 text-purple-700'; break;
                                    }
                                    ?>">
                                    <?= ucfirst($app['status']) ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
