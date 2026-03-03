<?php
require_once 'auth_check.php';
$applicant_id = getApplicantId($conn, $_SESSION['user_id']);

// Get all interviews for this applicant
$q = "SELECT i.*, j.title as job_title, bp.company_name, a.status as app_status
      FROM interviews i 
      JOIN applications a ON i.application_id = a.id 
      JOIN job_posts j ON a.job_id = j.id 
      JOIN business_profiles bp ON j.business_id = bp.id 
      WHERE a.applicant_id = $applicant_id
      ORDER BY i.schedule_date ASC, i.schedule_time ASC";
$result = mysqli_query($conn, $q);

$upcoming = [];
$past = [];
while ($row = mysqli_fetch_assoc($result)) {
    if ($row['schedule_date'] >= date('Y-m-d') && $row['status'] === 'scheduled') {
        $upcoming[] = $row;
    } else {
        $past[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interview Schedule - Applicant</title>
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

    <main class="lg:ml-64 pt-16 lg:pt-0 min-h-screen">
        <div class="p-6 lg:p-8">
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-800">Interview Schedule</h1>
                <p class="text-gray-500 mt-1">Your upcoming and past interviews</p>
            </div>

            <!-- Upcoming Interviews -->
            <div class="mb-8">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-calendar-check text-accent mr-2"></i>Upcoming Interviews (<?= count($upcoming) ?>)
                </h2>

                <?php if (empty($upcoming)): ?>
                    <div class="bg-white rounded-2xl shadow-sm p-8 text-center">
                        <i class="fas fa-calendar text-gray-300 text-4xl mb-3"></i>
                        <p class="text-gray-500">No upcoming interviews scheduled</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($upcoming as $int): ?>
                        <div class="bg-white rounded-2xl shadow-sm p-6 border-l-4 border-accent">
                            <div class="flex items-start justify-between">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($int['job_title']) ?></h3>
                                    <p class="text-sm text-gray-500"><?= htmlspecialchars($int['company_name']) ?></p>
                                </div>
                                <span class="px-3 py-1 bg-accent/10 text-accent rounded-full text-xs font-medium">Scheduled</span>
                            </div>
                            <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="flex items-center gap-2 text-sm text-gray-600">
                                    <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-calendar text-primary text-xs"></i>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-400">Date</p>
                                        <p class="font-medium"><?= date('F d, Y', strtotime($int['schedule_date'])) ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 text-sm text-gray-600">
                                    <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-clock text-accent text-xs"></i>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-400">Time</p>
                                        <p class="font-medium"><?= date('h:i A', strtotime($int['schedule_time'])) ?></p>
                                    </div>
                                </div>
                                <?php if ($int['location']): ?>
                                <div class="flex items-center gap-2 text-sm text-gray-600">
                                    <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-map-marker-alt text-yellow-500 text-xs"></i>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-400">Location</p>
                                        <p class="font-medium"><?= htmlspecialchars($int['location']) ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php if ($int['notes']): ?>
                            <div class="mt-3 p-3 bg-gray-50 rounded-lg">
                                <p class="text-xs text-gray-500 mb-1">Notes:</p>
                                <p class="text-sm text-gray-600"><?= htmlspecialchars($int['notes']) ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Past Interviews -->
            <?php if (!empty($past)): ?>
            <div>
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-history text-gray-400 mr-2"></i>Past Interviews (<?= count($past) ?>)
                </h2>
                <div class="space-y-3">
                    <?php foreach ($past as $int): ?>
                    <div class="bg-white rounded-2xl shadow-sm p-4 opacity-75">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-800"><?= htmlspecialchars($int['job_title']) ?></p>
                                <p class="text-xs text-gray-500"><?= htmlspecialchars($int['company_name']) ?> &middot; <?= date('M d, Y', strtotime($int['schedule_date'])) ?> at <?= date('h:i A', strtotime($int['schedule_time'])) ?></p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-medium
                                <?= $int['status'] === 'completed' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                <?= ucfirst($int['status']) ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
