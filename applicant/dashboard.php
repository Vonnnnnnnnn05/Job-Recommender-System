<?php
require_once 'auth_check.php';
$profile = getApplicantProfile($conn, $_SESSION['user_id']);
$applicant_id = getApplicantId($conn, $_SESSION['user_id']);

// Stats
$total_applications = 0;
$pending_apps = 0;
$approved_apps = 0;
$interviews_count = 0;

if ($applicant_id) {
    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM applications WHERE applicant_id = $applicant_id");
    $total_applications = mysqli_fetch_assoc($res)['total'];

    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM applications WHERE applicant_id = $applicant_id AND status = 'pending'");
    $pending_apps = mysqli_fetch_assoc($res)['total'];

    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM applications WHERE applicant_id = $applicant_id AND status = 'approved'");
    $approved_apps = mysqli_fetch_assoc($res)['total'];

    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM interviews i JOIN applications a ON i.application_id = a.id WHERE a.applicant_id = $applicant_id AND i.status = 'scheduled'");
    $interviews_count = mysqli_fetch_assoc($res)['total'];
}

// Recent applications
$recent_apps = [];
if ($applicant_id) {
    $q = "SELECT a.*, j.title as job_title, bp.company_name 
          FROM applications a 
          JOIN job_posts j ON a.job_id = j.id 
          JOIN business_profiles bp ON j.business_id = bp.id 
          WHERE a.applicant_id = $applicant_id 
          ORDER BY a.created_at DESC LIMIT 5";
    $result = mysqli_query($conn, $q);
    while ($row = mysqli_fetch_assoc($result)) {
        $recent_apps[] = $row;
    }
}

// Upcoming interviews
$upcoming_interviews = [];
if ($applicant_id) {
    $q = "SELECT i.*, j.title as job_title, bp.company_name 
          FROM interviews i 
          JOIN applications a ON i.application_id = a.id 
          JOIN job_posts j ON a.job_id = j.id 
          JOIN business_profiles bp ON j.business_id = bp.id 
          WHERE a.applicant_id = $applicant_id AND i.status = 'scheduled' AND i.schedule_date >= CURDATE()
          ORDER BY i.schedule_date ASC LIMIT 5";
    $result = mysqli_query($conn, $q);
    while ($row = mysqli_fetch_assoc($result)) {
        $upcoming_interviews[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Applicant</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: { colors: { primary: '#2F80ED', secondary: '#E5E7EB', accent: '#10B981' } } }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-secondary min-h-screen">
    <?php include '../sidebar/applicant.php'; ?>

    <!-- Main Content -->
    <main class="lg:ml-64 pt-16 lg:pt-0 min-h-screen">
        <div class="p-6 lg:p-8">
            <!-- Header -->
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-800">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>!</h1>
                <p class="text-gray-500 mt-1">Here's your job search overview</p>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Total Applications</p>
                            <p class="text-3xl font-bold text-gray-800 mt-1"><?= $total_applications ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-file-alt text-primary text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Pending</p>
                            <p class="text-3xl font-bold text-yellow-500 mt-1"><?= $pending_apps ?></p>
                        </div>
                        <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-clock text-yellow-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Approved</p>
                            <p class="text-3xl font-bold text-accent mt-1"><?= $approved_apps ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-check-circle text-accent text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Interviews</p>
                            <p class="text-3xl font-bold text-primary mt-1"><?= $interviews_count ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-calendar-alt text-primary text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Applications -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">Recent Applications</h2>
                        <a href="my-applications.php" class="text-sm text-primary hover:underline">View All</a>
                    </div>
                    <?php if (empty($recent_apps)): ?>
                        <div class="text-center py-8 text-gray-400">
                            <i class="fas fa-inbox text-4xl mb-3"></i>
                            <p>No applications yet</p>
                            <a href="browse-jobs.php" class="text-primary text-sm hover:underline mt-2 inline-block">Browse Jobs</a>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($recent_apps as $app): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                                <div>
                                    <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($app['job_title']) ?></p>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars($app['company_name']) ?></p>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-medium 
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

                <!-- Upcoming Interviews -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">Upcoming Interviews</h2>
                        <a href="interview-schedule.php" class="text-sm text-primary hover:underline">View All</a>
                    </div>
                    <?php if (empty($upcoming_interviews)): ?>
                        <div class="text-center py-8 text-gray-400">
                            <i class="fas fa-calendar text-4xl mb-3"></i>
                            <p>No upcoming interviews</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($upcoming_interviews as $int): ?>
                            <div class="p-3 bg-gray-50 rounded-xl">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($int['job_title']) ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($int['company_name']) ?></p>
                                    </div>
                                    <span class="px-3 py-1 bg-primary/10 text-primary rounded-full text-xs font-medium">
                                        <?= date('M d', strtotime($int['schedule_date'])) ?>
                                    </span>
                                </div>
                                <div class="flex items-center gap-4 mt-2 text-xs text-gray-500">
                                    <span><i class="fas fa-clock mr-1"></i><?= date('h:i A', strtotime($int['schedule_time'])) ?></span>
                                    <?php if ($int['location']): ?>
                                    <span><i class="fas fa-map-marker-alt mr-1"></i><?= htmlspecialchars($int['location']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <a href="recommendations.php" class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition group text-center">
                    <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center mx-auto mb-3 group-hover:scale-110 transition">
                        <i class="fas fa-star text-yellow-500 text-xl"></i>
                    </div>
                    <p class="font-semibold text-gray-800">Recommendations</p>
                    <p class="text-xs text-gray-500 mt-1">Jobs matching your skills</p>
                </a>
                <a href="browse-jobs.php" class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition group text-center">
                    <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center mx-auto mb-3 group-hover:scale-110 transition">
                        <i class="fas fa-search text-primary text-xl"></i>
                    </div>
                    <p class="font-semibold text-gray-800">Browse Jobs</p>
                    <p class="text-xs text-gray-500 mt-1">Explore available positions</p>
                </a>
                <a href="profile.php" class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition group text-center">
                    <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center mx-auto mb-3 group-hover:scale-110 transition">
                        <i class="fas fa-user-edit text-accent text-xl"></i>
                    </div>
                    <p class="font-semibold text-gray-800">Update Profile</p>
                    <p class="text-xs text-gray-500 mt-1">Add skills & resume</p>
                </a>
            </div>
        </div>
    </main>
</body>
</html>
