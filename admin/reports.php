<?php
require_once 'auth_check.php';

// Applications by status
$status_stats = [];
$result = mysqli_query($conn, "SELECT status, COUNT(*) as total FROM applications GROUP BY status");
while ($row = mysqli_fetch_assoc($result)) {
    $status_stats[$row['status']] = $row['total'];
}

// Jobs by type
$type_stats = [];
$result = mysqli_query($conn, "SELECT job_type, COUNT(*) as total FROM job_posts GROUP BY job_type");
while ($row = mysqli_fetch_assoc($result)) {
    $type_stats[$row['job_type']] = $row['total'];
}

// Monthly registrations (last 6 months)
$monthly_users = [];
$result = mysqli_query($conn, "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as total FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month ASC");
while ($row = mysqli_fetch_assoc($result)) {
    $monthly_users[] = $row;
}

// Monthly applications (last 6 months)
$monthly_apps = [];
$result = mysqli_query($conn, "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as total FROM applications WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month ASC");
while ($row = mysqli_fetch_assoc($result)) {
    $monthly_apps[] = $row;
}

// Top companies by applications
$top_companies = [];
$result = mysqli_query($conn, "SELECT bp.company_name, COUNT(a.id) as app_count, COUNT(DISTINCT j.id) as job_count
    FROM applications a 
    JOIN job_posts j ON a.job_id = j.id 
    JOIN business_profiles bp ON j.business_id = bp.id 
    GROUP BY bp.id ORDER BY app_count DESC LIMIT 5");
while ($row = mysqli_fetch_assoc($result)) {
    $top_companies[] = $row;
}

// Top skills in demand
$all_skills = [];
$result = mysqli_query($conn, "SELECT skills_needed FROM job_posts WHERE skills_needed IS NOT NULL AND skills_needed != ''");
while ($row = mysqli_fetch_assoc($result)) {
    $skills = array_map('trim', explode(',', strtolower($row['skills_needed'])));
    foreach ($skills as $skill) {
        if ($skill) {
            $all_skills[$skill] = ($all_skills[$skill] ?? 0) + 1;
        }
    }
}
arsort($all_skills);
$top_skills = array_slice($all_skills, 0, 10, true);

// Interview stats
$interview_stats = [];
$result = mysqli_query($conn, "SELECT status, COUNT(*) as total FROM interviews GROUP BY status");
while ($row = mysqli_fetch_assoc($result)) {
    $interview_stats[$row['status']] = $row['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin</title>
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
                <h1 class="text-2xl font-bold text-gray-800">Reports & Analytics</h1>
                <p class="text-gray-500 mt-1">System-wide statistics and insights</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                <!-- Application Status Breakdown -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-chart-pie text-primary mr-2"></i>Applications by Status
                    </h2>
                    <?php if (empty($status_stats)): ?>
                        <p class="text-gray-400 text-center py-8">No application data yet</p>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php 
                            $total_apps = array_sum($status_stats);
                            $status_colors = [
                                'pending' => ['bg-yellow-100', 'bg-yellow-500', 'text-yellow-700'],
                                'reviewed' => ['bg-blue-100', 'bg-blue-500', 'text-blue-700'],
                                'approved' => ['bg-green-100', 'bg-green-500', 'text-green-700'],
                                'declined' => ['bg-red-100', 'bg-red-500', 'text-red-700'],
                                'interview' => ['bg-purple-100', 'bg-purple-500', 'text-purple-700'],
                            ];
                            foreach ($status_stats as $status => $count): 
                                $pct = $total_apps > 0 ? round(($count / $total_apps) * 100) : 0;
                                $colors = $status_colors[$status] ?? ['bg-gray-100', 'bg-gray-500', 'text-gray-700'];
                            ?>
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="font-medium <?= $colors[2] ?>"><?= ucfirst($status) ?></span>
                                    <span class="text-gray-500"><?= $count ?> (<?= $pct ?>%)</span>
                                </div>
                                <div class="w-full <?= $colors[0] ?> rounded-full h-2.5">
                                    <div class="<?= $colors[1] ?> h-2.5 rounded-full" style="width: <?= $pct ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Jobs by Type -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-briefcase text-primary mr-2"></i>Jobs by Type
                    </h2>
                    <?php if (empty($type_stats)): ?>
                        <p class="text-gray-400 text-center py-8">No job data yet</p>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php 
                            $total_jobs = array_sum($type_stats);
                            $type_colors = [
                                'full-time' => 'bg-blue-500',
                                'part-time' => 'bg-green-500',
                                'contract' => 'bg-yellow-500',
                                'freelance' => 'bg-purple-500',
                            ];
                            foreach ($type_stats as $type => $count): 
                                $pct = $total_jobs > 0 ? round(($count / $total_jobs) * 100) : 0;
                                $bar_color = $type_colors[$type] ?? 'bg-gray-500';
                            ?>
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="font-medium text-gray-700"><?= ucfirst(str_replace('-', ' ', $type)) ?></span>
                                    <span class="text-gray-500"><?= $count ?> (<?= $pct ?>%)</span>
                                </div>
                                <div class="w-full bg-gray-100 rounded-full h-2.5">
                                    <div class="<?= $bar_color ?> h-2.5 rounded-full" style="width: <?= $pct ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                <!-- Monthly User Registrations -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-user-plus text-accent mr-2"></i>Monthly Registrations (Last 6 Months)
                    </h2>
                    <?php if (empty($monthly_users)): ?>
                        <p class="text-gray-400 text-center py-8">No data yet</p>
                    <?php else: ?>
                        <div class="space-y-2">
                            <?php 
                            $max_users = max(array_column($monthly_users, 'total'));
                            foreach ($monthly_users as $mu): 
                                $pct = $max_users > 0 ? round(($mu['total'] / $max_users) * 100) : 0;
                            ?>
                            <div class="flex items-center gap-3">
                                <span class="text-sm text-gray-500 w-20"><?= date('M Y', strtotime($mu['month'] . '-01')) ?></span>
                                <div class="flex-1 bg-gray-100 rounded-full h-6">
                                    <div class="bg-primary h-6 rounded-full flex items-center justify-end pr-2" style="width: <?= max($pct, 10) ?>%">
                                        <span class="text-xs text-white font-medium"><?= $mu['total'] ?></span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Monthly Applications -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-file-alt text-purple-500 mr-2"></i>Monthly Applications (Last 6 Months)
                    </h2>
                    <?php if (empty($monthly_apps)): ?>
                        <p class="text-gray-400 text-center py-8">No data yet</p>
                    <?php else: ?>
                        <div class="space-y-2">
                            <?php 
                            $max_apps = max(array_column($monthly_apps, 'total'));
                            foreach ($monthly_apps as $ma): 
                                $pct = $max_apps > 0 ? round(($ma['total'] / $max_apps) * 100) : 0;
                            ?>
                            <div class="flex items-center gap-3">
                                <span class="text-sm text-gray-500 w-20"><?= date('M Y', strtotime($ma['month'] . '-01')) ?></span>
                                <div class="flex-1 bg-gray-100 rounded-full h-6">
                                    <div class="bg-accent h-6 rounded-full flex items-center justify-end pr-2" style="width: <?= max($pct, 10) ?>%">
                                        <span class="text-xs text-white font-medium"><?= $ma['total'] ?></span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                <!-- Top Companies -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-building text-primary mr-2"></i>Top Companies by Applications
                    </h2>
                    <?php if (empty($top_companies)): ?>
                        <p class="text-gray-400 text-center py-8">No data yet</p>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($top_companies as $i => $company): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                                <div class="flex items-center gap-3">
                                    <span class="w-8 h-8 bg-primary/10 rounded-full flex items-center justify-center text-primary font-bold text-sm"><?= $i + 1 ?></span>
                                    <div>
                                        <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($company['company_name']) ?></p>
                                        <p class="text-xs text-gray-500"><?= $company['job_count'] ?> jobs posted</p>
                                    </div>
                                </div>
                                <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-medium"><?= $company['app_count'] ?> applications</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Top Skills in Demand -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-star text-yellow-500 mr-2"></i>Top Skills in Demand
                    </h2>
                    <?php if (empty($top_skills)): ?>
                        <p class="text-gray-400 text-center py-8">No data yet</p>
                    <?php else: ?>
                        <div class="flex flex-wrap gap-2">
                            <?php 
                            $max_skill = max($top_skills);
                            foreach ($top_skills as $skill => $count): 
                                $size = $max_skill > 0 ? round(($count / $max_skill) * 100) : 0;
                                if ($size > 66) $classes = 'bg-primary text-white text-sm px-4 py-2';
                                elseif ($size > 33) $classes = 'bg-blue-100 text-blue-700 text-sm px-3 py-1.5';
                                else $classes = 'bg-gray-100 text-gray-600 text-xs px-3 py-1.5';
                            ?>
                            <span class="<?= $classes ?> rounded-full font-medium"><?= htmlspecialchars(ucfirst($skill)) ?> (<?= $count ?>)</span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Interview Stats -->
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-calendar-check text-accent mr-2"></i>Interview Statistics
                </h2>
                <?php if (empty($interview_stats)): ?>
                    <p class="text-gray-400 text-center py-8">No interview data yet</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="text-center p-4 bg-blue-50 rounded-xl">
                            <p class="text-3xl font-bold text-primary"><?= $interview_stats['scheduled'] ?? 0 ?></p>
                            <p class="text-sm text-gray-600 mt-1">Scheduled</p>
                        </div>
                        <div class="text-center p-4 bg-green-50 rounded-xl">
                            <p class="text-3xl font-bold text-accent"><?= $interview_stats['completed'] ?? 0 ?></p>
                            <p class="text-sm text-gray-600 mt-1">Completed</p>
                        </div>
                        <div class="text-center p-4 bg-red-50 rounded-xl">
                            <p class="text-3xl font-bold text-red-500"><?= $interview_stats['cancelled'] ?? 0 ?></p>
                            <p class="text-sm text-gray-600 mt-1">Cancelled</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
