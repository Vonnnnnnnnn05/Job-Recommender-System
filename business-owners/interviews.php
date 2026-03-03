<?php
require_once 'auth_check.php';
$business_id = getBusinessId($conn, $_SESSION['user_id']);

$success = '';
$error = '';

// Handle scheduling interview
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_id'])) {
    $app_id = (int)$_POST['app_id'];
    $schedule_date = mysqli_real_escape_string($conn, $_POST['schedule_date']);
    $schedule_time = mysqli_real_escape_string($conn, $_POST['schedule_time']);
    $location = mysqli_real_escape_string($conn, trim($_POST['location']));
    $notes = mysqli_real_escape_string($conn, trim($_POST['notes']));

    // Verify this application belongs to a job owned by this business
    $check = mysqli_query($conn, "SELECT a.id FROM applications a JOIN job_posts j ON a.job_id = j.id WHERE a.id = $app_id AND j.business_id = $business_id");
    if (mysqli_num_rows($check) > 0) {
        $q = "INSERT INTO interviews (application_id, schedule_date, schedule_time, location, notes) VALUES ($app_id, '$schedule_date', '$schedule_time', '$location', '$notes')";
        if (mysqli_query($conn, $q)) {
            // Update application status to interview
            mysqli_query($conn, "UPDATE applications SET status = 'interview' WHERE id = $app_id");
            $success = 'Interview scheduled successfully!';
        } else {
            $error = 'Failed to schedule interview.';
        }
    } else {
        $error = 'Invalid application.';
    }
}

// Handle interview status update
if (isset($_GET['mark']) && isset($_GET['iid'])) {
    $iid = (int)$_GET['iid'];
    $mark = mysqli_real_escape_string($conn, $_GET['mark']);
    if (in_array($mark, ['completed', 'cancelled'])) {
        $check = mysqli_query($conn, "SELECT i.id FROM interviews i JOIN applications a ON i.application_id = a.id JOIN job_posts j ON a.job_id = j.id WHERE i.id = $iid AND j.business_id = $business_id");
        if (mysqli_num_rows($check) > 0) {
            mysqli_query($conn, "UPDATE interviews SET status = '$mark' WHERE id = $iid");
            $success = 'Interview marked as ' . $mark . '.';
        }
    }
}

// Check if scheduling for a specific application
$schedule_app_id = isset($_GET['schedule']) ? (int)$_GET['schedule'] : 0;
$schedule_app = null;
if ($schedule_app_id) {
    $result = mysqli_query($conn, "SELECT a.id, j.title as job_title, u.name as applicant_name 
        FROM applications a 
        JOIN job_posts j ON a.job_id = j.id 
        JOIN applicant_profiles ap ON a.applicant_id = ap.id 
        JOIN users u ON ap.user_id = u.id 
        WHERE a.id = $schedule_app_id AND j.business_id = $business_id");
    $schedule_app = mysqli_fetch_assoc($result);
}

// Get all interviews for this business
$q = "SELECT i.*, j.title as job_title, u.name as applicant_name, a.id as app_id
      FROM interviews i 
      JOIN applications a ON i.application_id = a.id 
      JOIN job_posts j ON a.job_id = j.id 
      JOIN applicant_profiles ap ON a.applicant_id = ap.id 
      JOIN users u ON ap.user_id = u.id 
      WHERE j.business_id = $business_id
      ORDER BY i.schedule_date DESC, i.schedule_time DESC";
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
    <title>Interviews - Business Owner</title>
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
                <h1 class="text-2xl font-bold text-gray-800">Interviews</h1>
                <p class="text-gray-500 mt-1">Schedule and manage interviews</p>
            </div>

            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg mb-6 text-sm">
                    <i class="fas fa-check-circle mr-2"></i><?= $success ?>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg mb-6 text-sm">
                    <i class="fas fa-exclamation-circle mr-2"></i><?= $error ?>
                </div>
            <?php endif; ?>

            <!-- Schedule Interview Form -->
            <?php if ($schedule_app): ?>
            <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-calendar-plus text-primary mr-2"></i>Schedule Interview
                </h2>
                <p class="text-sm text-gray-500 mb-4">
                    Scheduling for <strong><?= htmlspecialchars($schedule_app['applicant_name']) ?></strong> 
                    &mdash; <?= htmlspecialchars($schedule_app['job_title']) ?>
                </p>
                <form method="POST">
                    <input type="hidden" name="app_id" value="<?= $schedule_app['id'] ?>">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date <span class="text-red-500">*</span></label>
                            <input type="date" name="schedule_date" required min="<?= date('Y-m-d') ?>"
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Time <span class="text-red-500">*</span></label>
                            <input type="time" name="schedule_time" required
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Location / Meeting Link</label>
                        <input type="text" name="location"
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="e.g. Office Room 3, Zoom link, Google Meet...">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                        <textarea name="notes" rows="2"
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Any instructions or notes for the applicant..."></textarea>
                    </div>
                    <div class="flex gap-3">
                        <button type="submit" class="bg-primary hover:bg-blue-600 text-white font-medium py-2.5 px-6 rounded-lg transition">
                            <i class="fas fa-calendar-check mr-2"></i>Schedule Interview
                        </button>
                        <a href="interviews.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2.5 px-6 rounded-lg transition">Cancel</a>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- Upcoming Interviews -->
            <div class="mb-8">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-clock text-primary mr-2"></i>Upcoming Interviews (<?= count($upcoming) ?>)
                </h2>

                <?php if (empty($upcoming)): ?>
                    <div class="bg-white rounded-2xl shadow-sm p-8 text-center text-gray-400">
                        <i class="fas fa-calendar-times text-4xl mb-3"></i>
                        <p>No upcoming interviews</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($upcoming as $interview): ?>
                        <div class="bg-white rounded-2xl shadow-sm p-6">
                            <div class="flex items-start justify-between">
                                <div>
                                    <h3 class="text-base font-semibold text-gray-800"><?= htmlspecialchars($interview['applicant_name']) ?></h3>
                                    <p class="text-sm text-primary"><?= htmlspecialchars($interview['job_title']) ?></p>
                                    <div class="flex flex-wrap items-center gap-4 mt-2 text-sm text-gray-500">
                                        <span><i class="fas fa-calendar mr-1"></i><?= date('M d, Y', strtotime($interview['schedule_date'])) ?></span>
                                        <span><i class="fas fa-clock mr-1"></i><?= date('g:i A', strtotime($interview['schedule_time'])) ?></span>
                                        <?php if ($interview['location']): ?>
                                            <span><i class="fas fa-map-marker-alt mr-1"></i><?= htmlspecialchars($interview['location']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($interview['notes']): ?>
                                        <p class="text-sm text-gray-500 mt-2"><i class="fas fa-sticky-note mr-1"></i><?= htmlspecialchars($interview['notes']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-medium">Scheduled</span>
                            </div>
                            <div class="flex gap-2 mt-4 pt-3 border-t border-gray-100">
                                <a href="?mark=completed&iid=<?= $interview['id'] ?>" class="px-3 py-1.5 bg-green-50 text-green-600 rounded-lg text-xs font-medium hover:bg-green-100 transition">
                                    <i class="fas fa-check mr-1"></i>Mark Completed
                                </a>
                                <a href="?mark=cancelled&iid=<?= $interview['id'] ?>" class="px-3 py-1.5 bg-red-50 text-red-600 rounded-lg text-xs font-medium hover:bg-red-100 transition">
                                    <i class="fas fa-times mr-1"></i>Cancel
                                </a>
                            </div>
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
                    <?php foreach ($past as $interview): ?>
                    <div class="bg-white rounded-2xl shadow-sm p-5 opacity-75">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-800"><?= htmlspecialchars($interview['applicant_name']) ?></p>
                                <p class="text-sm text-gray-500"><?= htmlspecialchars($interview['job_title']) ?> &bull; <?= date('M d, Y', strtotime($interview['schedule_date'])) ?> at <?= date('g:i A', strtotime($interview['schedule_time'])) ?></p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-medium <?= $interview['status'] === 'completed' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                <?= ucfirst($interview['status']) ?>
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
