<?php
require_once 'auth_check.php';
$profile = getBusinessProfile($conn, $_SESSION['user_id']);
$business_id = getBusinessId($conn, $_SESSION['user_id']);

// Stats
$total_jobs = 0;
$total_applicants = 0;
$pending_applicants = 0;
$scheduled_interviews = 0;

if ($business_id) {
    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM job_posts WHERE business_id = $business_id");
    $total_jobs = mysqli_fetch_assoc($res)['total'];

    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM applications a JOIN job_posts j ON a.job_id = j.id WHERE j.business_id = $business_id");
    $total_applicants = mysqli_fetch_assoc($res)['total'];

    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM applications a JOIN job_posts j ON a.job_id = j.id WHERE j.business_id = $business_id AND a.status = 'pending'");
    $pending_applicants = mysqli_fetch_assoc($res)['total'];

    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM interviews i JOIN applications a ON i.application_id = a.id JOIN job_posts j ON a.job_id = j.id WHERE j.business_id = $business_id AND i.status = 'scheduled'");
    $scheduled_interviews = mysqli_fetch_assoc($res)['total'];
}

// Recent applicants
$recent_applicants = [];
if ($business_id) {
    $q = "SELECT a.*, j.title as job_title, u.name as applicant_name, ap.phone 
          FROM applications a 
          JOIN job_posts j ON a.job_id = j.id 
          JOIN applicant_profiles ap ON a.applicant_id = ap.id 
          JOIN users u ON ap.user_id = u.id
          WHERE j.business_id = $business_id 
          ORDER BY a.created_at DESC LIMIT 5";
    $result = mysqli_query($conn, $q);
    while ($row = mysqli_fetch_assoc($result)) {
        $recent_applicants[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Business Owner</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: { colors: { primary: '#2F80ED', secondary: '#E5E7EB', accent: '#10B981' } } }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-secondary min-h-screen">
    <?php include '../sidebar/business-owners.php'; ?>

    <main class="lg:ml-64 pt-16 lg:pt-0 min-h-screen">
        <div class="p-6 lg:p-8">
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-800">Welcome, <?= htmlspecialchars($profile['company_name'] ?? $_SESSION['user_name']) ?>!</h1>
                <p class="text-gray-500 mt-1">Manage your jobs and applicants</p>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Total Jobs</p>
                            <p class="text-3xl font-bold text-gray-800 mt-1"><?= $total_jobs ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-briefcase text-primary text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Total Applicants</p>
                            <p class="text-3xl font-bold text-gray-800 mt-1"><?= $total_applicants ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-users text-accent text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Pending Review</p>
                            <p class="text-3xl font-bold text-yellow-500 mt-1"><?= $pending_applicants ?></p>
                        </div>
                        <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-clock text-yellow-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Interviews</p>
                            <p class="text-3xl font-bold text-primary mt-1"><?= $scheduled_interviews ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-calendar-alt text-primary text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Applicants -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">Recent Applicants</h2>
                        <a href="view-applicants.php" class="text-sm text-primary hover:underline">View All</a>
                    </div>
                    <?php if (empty($recent_applicants)): ?>
                        <div class="text-center py-8 text-gray-400">
                            <i class="fas fa-users text-4xl mb-3"></i>
                            <p>No applicants yet</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($recent_applicants as $app): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 bg-blue-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-user text-primary text-xs"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($app['applicant_name']) ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($app['job_title']) ?></p>
                                    </div>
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

                <!-- Quick Actions -->
                <div class="space-y-4">
                    <a href="post-job.php" class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition flex items-center gap-4">
                        <div class="w-12 h-12 bg-accent/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-plus-circle text-accent text-xl"></i>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-800">Post a New Job</p>
                            <p class="text-sm text-gray-500">Create a job listing</p>
                        </div>
                    </a>
                    <a href="manage-jobs.php" class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition flex items-center gap-4">
                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-list text-primary text-xl"></i>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-800">Manage Jobs</p>
                            <p class="text-sm text-gray-500">Edit or close job posts</p>
                        </div>
                    </a>
                    <a href="view-applicants.php" class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition flex items-center gap-4">
                        <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-user-check text-yellow-500 text-xl"></i>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-800">Review Applicants</p>
                            <p class="text-sm text-gray-500">Approve, decline, or interview</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
