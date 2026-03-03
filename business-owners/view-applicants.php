<?php
require_once 'auth_check.php';
$business_id = getBusinessId($conn, $_SESSION['user_id']);

$success = '';

// Handle status update
if (isset($_GET['update_status']) && isset($_GET['app_id'])) {
    $app_id = (int)$_GET['app_id'];
    $new_status = mysqli_real_escape_string($conn, $_GET['update_status']);
    $allowed_statuses = ['pending', 'reviewed', 'approved', 'declined', 'interview'];
    
    if (in_array($new_status, $allowed_statuses)) {
        // Verify this application belongs to a job owned by this business
        $check = mysqli_query($conn, "SELECT a.id FROM applications a JOIN job_posts j ON a.job_id = j.id WHERE a.id = $app_id AND j.business_id = $business_id");
        if (mysqli_num_rows($check) > 0) {
            mysqli_query($conn, "UPDATE applications SET status = '$new_status' WHERE id = $app_id");
            $success = 'Application status updated to ' . $new_status . '.';
        }
    }
}

// Filter
$job_filter = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

$where = "j.business_id = $business_id";
if ($job_filter) $where .= " AND j.id = $job_filter";
if ($status_filter) $where .= " AND a.status = '$status_filter'";

// Get applicants
$q = "SELECT a.*, j.title as job_title, u.name as applicant_name, u.email as applicant_email, 
      ap.phone, ap.skills, ap.bio, ap.resume, ap.profile_pic,
      (SELECT COUNT(*) FROM requirements WHERE application_id = a.id) as req_count
      FROM applications a 
      JOIN job_posts j ON a.job_id = j.id 
      JOIN applicant_profiles ap ON a.applicant_id = ap.id 
      JOIN users u ON ap.user_id = u.id 
      WHERE $where
      ORDER BY a.created_at DESC";
$result = mysqli_query($conn, $q);
$applicants = [];
while ($row = mysqli_fetch_assoc($result)) {
    $applicants[] = $row;
}

// Get jobs list for filter
$jobs_result = mysqli_query($conn, "SELECT id, title FROM job_posts WHERE business_id = $business_id ORDER BY title ASC");
$my_jobs = [];
while ($row = mysqli_fetch_assoc($jobs_result)) {
    $my_jobs[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Applicants - Business Owner</title>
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
                <h1 class="text-2xl font-bold text-gray-800">View Applicants</h1>
                <p class="text-gray-500 mt-1">Review and manage job applications</p>
            </div>

            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg mb-6 text-sm">
                    <i class="fas fa-check-circle mr-2"></i><?= $success ?>
                </div>
            <?php endif; ?>

            <!-- Filters -->
            <form method="GET" class="bg-white rounded-2xl shadow-sm p-4 mb-6">
                <div class="flex flex-col md:flex-row gap-3">
                    <select name="job_id" class="flex-1 px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                        <option value="">All Jobs</option>
                        <?php foreach ($my_jobs as $mj): ?>
                            <option value="<?= $mj['id'] ?>" <?= $job_filter == $mj['id'] ? 'selected' : '' ?>><?= htmlspecialchars($mj['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status" class="px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                        <option value="">All Statuses</option>
                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="reviewed" <?= $status_filter === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                        <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approved</option>
                        <option value="declined" <?= $status_filter === 'declined' ? 'selected' : '' ?>>Declined</option>
                        <option value="interview" <?= $status_filter === 'interview' ? 'selected' : '' ?>>Interview</option>
                    </select>
                    <button type="submit" class="bg-primary hover:bg-blue-600 text-white px-6 py-2.5 rounded-lg transition font-medium">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </form>

            <p class="text-sm text-gray-500 mb-4"><?= count($applicants) ?> applicant(s) found</p>

            <?php if (empty($applicants)): ?>
                <div class="bg-white rounded-2xl shadow-sm p-12 text-center">
                    <i class="fas fa-users text-gray-300 text-5xl mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">No Applicants</h3>
                    <p class="text-gray-500">No one has applied to your jobs yet.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($applicants as $app): ?>
                    <div class="bg-white rounded-2xl shadow-sm p-6">
                        <div class="flex items-start gap-4">
                            <!-- Profile Picture -->
                            <div class="w-14 h-14 bg-blue-100 rounded-full flex items-center justify-center overflow-hidden flex-shrink-0">
                                <?php if ($app['profile_pic']): ?>
                                    <img src="../uploads/profile_pics/<?= $app['profile_pic'] ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <i class="fas fa-user text-primary text-xl"></i>
                                <?php endif; ?>
                            </div>

                            <div class="flex-1">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($app['applicant_name']) ?></h3>
                                        <p class="text-sm text-gray-500"><?= htmlspecialchars($app['applicant_email']) ?>
                                            <?php if ($app['phone']): ?> &bull; <?= htmlspecialchars($app['phone']) ?><?php endif; ?>
                                        </p>
                                        <p class="text-sm text-primary mt-1">Applied for: <strong><?= htmlspecialchars($app['job_title']) ?></strong></p>
                                        <p class="text-xs text-gray-400 mt-0.5">Applied on <?= date('M d, Y', strtotime($app['created_at'])) ?></p>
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

                                <?php if ($app['skills']): ?>
                                <div class="flex flex-wrap gap-1.5 mt-2">
                                    <?php foreach (explode(',', $app['skills']) as $skill): ?>
                                        <span class="px-2 py-0.5 bg-blue-50 text-blue-600 rounded-full text-xs"><?= htmlspecialchars(trim($skill)) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>

                                <?php if ($app['cover_letter']): ?>
                                <div class="mt-3 p-3 bg-gray-50 rounded-lg">
                                    <p class="text-xs text-gray-500 mb-1">Cover Letter:</p>
                                    <p class="text-sm text-gray-600"><?= htmlspecialchars($app['cover_letter']) ?></p>
                                </div>
                                <?php endif; ?>

                                <?php if ($app['bio']): ?>
                                <div class="mt-2 p-3 bg-gray-50 rounded-lg">
                                    <p class="text-xs text-gray-500 mb-1">About:</p>
                                    <p class="text-sm text-gray-600"><?= htmlspecialchars(substr($app['bio'], 0, 300)) ?></p>
                                </div>
                                <?php endif; ?>

                                <!-- Actions -->
                                <div class="flex flex-wrap gap-2 mt-4 pt-3 border-t border-gray-100">
                                    <?php if ($app['resume']): ?>
                                        <a href="../uploads/resumes/<?= $app['resume'] ?>" target="_blank" class="px-3 py-1.5 bg-gray-100 text-gray-700 rounded-lg text-xs font-medium hover:bg-gray-200 transition">
                                            <i class="fas fa-file-pdf mr-1"></i>View Resume
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($app['status'] === 'pending'): ?>
                                        <a href="?update_status=reviewed&app_id=<?= $app['id'] ?>&job_id=<?= $job_filter ?>&status=<?= $status_filter ?>" class="px-3 py-1.5 bg-blue-50 text-blue-600 rounded-lg text-xs font-medium hover:bg-blue-100 transition">
                                            <i class="fas fa-eye mr-1"></i>Mark Reviewed
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($app['status'] !== 'approved'): ?>
                                        <a href="?update_status=approved&app_id=<?= $app['id'] ?>&job_id=<?= $job_filter ?>&status=<?= $status_filter ?>" class="px-3 py-1.5 bg-green-50 text-green-600 rounded-lg text-xs font-medium hover:bg-green-100 transition">
                                            <i class="fas fa-check mr-1"></i>Approve
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($app['status'] !== 'declined'): ?>
                                        <a href="?update_status=declined&app_id=<?= $app['id'] ?>&job_id=<?= $job_filter ?>&status=<?= $status_filter ?>" class="px-3 py-1.5 bg-red-50 text-red-600 rounded-lg text-xs font-medium hover:bg-red-100 transition">
                                            <i class="fas fa-times mr-1"></i>Decline
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($app['status'] !== 'interview'): ?>
                                        <a href="interviews.php?schedule=<?= $app['id'] ?>" class="px-3 py-1.5 bg-purple-50 text-purple-600 rounded-lg text-xs font-medium hover:bg-purple-100 transition">
                                            <i class="fas fa-calendar-plus mr-1"></i>Schedule Interview
                                        </a>
                                    <?php endif; ?>

                                    <a href="feedback.php?app_id=<?= $app['id'] ?>" class="px-3 py-1.5 bg-yellow-50 text-yellow-600 rounded-lg text-xs font-medium hover:bg-yellow-100 transition">
                                        <i class="fas fa-comment mr-1"></i>Give Feedback
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
