<?php
require_once 'auth_check.php';
$business_id = getBusinessId($conn, $_SESSION['user_id']);

$success = '';
$error = '';

// Handle status toggle
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $job_id = (int)$_GET['toggle'];
    $job_res = mysqli_query($conn, "SELECT status FROM job_posts WHERE id = $job_id AND business_id = $business_id");
    $job_row = mysqli_fetch_assoc($job_res);
    if ($job_row) {
        $new_status = $job_row['status'] === 'open' ? 'closed' : 'open';
        mysqli_query($conn, "UPDATE job_posts SET status = '$new_status' WHERE id = $job_id AND business_id = $business_id");
        $success = 'Job status updated to ' . $new_status . '.';
    }
}

// Handle job deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM job_posts WHERE id = $del_id AND business_id = $business_id");
    $success = 'Job post deleted successfully.';
}

// Handle job update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_job_id'])) {
    $edit_id = (int)$_POST['edit_job_id'];
    $title = mysqli_real_escape_string($conn, trim($_POST['title']));
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));
    $requirements = mysqli_real_escape_string($conn, trim($_POST['requirements']));
    $skills_needed = mysqli_real_escape_string($conn, trim($_POST['skills_needed']));
    $location = mysqli_real_escape_string($conn, trim($_POST['location']));
    $salary_min = !empty($_POST['salary_min']) ? (float)$_POST['salary_min'] : 'NULL';
    $salary_max = !empty($_POST['salary_max']) ? (float)$_POST['salary_max'] : 'NULL';
    $job_type = mysqli_real_escape_string($conn, $_POST['job_type']);

    $q = "UPDATE job_posts SET title='$title', description='$description', requirements='$requirements', 
          skills_needed='$skills_needed', location='$location', salary_min=$salary_min, salary_max=$salary_max, job_type='$job_type' 
          WHERE id=$edit_id AND business_id=$business_id";
    if (mysqli_query($conn, $q)) {
        $success = 'Job updated successfully!';
    } else {
        $error = 'Failed to update job.';
    }
}

// Get editing job if requested
$editing_job = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $result = mysqli_query($conn, "SELECT * FROM job_posts WHERE id = $edit_id AND business_id = $business_id");
    $editing_job = mysqli_fetch_assoc($result);
}

// Get all jobs for this business
$q = "SELECT j.*, 
      (SELECT COUNT(*) FROM applications WHERE job_id = j.id) as app_count
      FROM job_posts j 
      WHERE j.business_id = $business_id 
      ORDER BY j.created_at DESC";
$result = mysqli_query($conn, $q);
$jobs = [];
while ($row = mysqli_fetch_assoc($result)) {
    $jobs[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Jobs - Business Owner</title>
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
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Manage Jobs</h1>
                    <p class="text-gray-500 mt-1">Edit, open/close, or delete your job postings</p>
                </div>
                <a href="post-job.php" class="bg-accent hover:bg-emerald-600 text-white font-medium py-2.5 px-5 rounded-lg transition shadow-sm">
                    <i class="fas fa-plus mr-2"></i>Post New Job
                </a>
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

            <!-- Edit Form -->
            <?php if ($editing_job): ?>
            <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Edit Job</h2>
                <form method="POST">
                    <input type="hidden" name="edit_job_id" value="<?= $editing_job['id'] ?>">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Job Title</label>
                            <input type="text" name="title" required value="<?= htmlspecialchars($editing_job['title']) ?>"
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                            <input type="text" name="location" value="<?= htmlspecialchars($editing_job['location'] ?? '') ?>"
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea name="description" rows="4" required
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"><?= htmlspecialchars($editing_job['description']) ?></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Requirements</label>
                        <textarea name="requirements" rows="3"
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"><?= htmlspecialchars($editing_job['requirements'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Skills Needed</label>
                        <input type="text" name="skills_needed" value="<?= htmlspecialchars($editing_job['skills_needed'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Job Type</label>
                            <select name="job_type" class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                                <option value="full-time" <?= $editing_job['job_type'] === 'full-time' ? 'selected' : '' ?>>Full Time</option>
                                <option value="part-time" <?= $editing_job['job_type'] === 'part-time' ? 'selected' : '' ?>>Part Time</option>
                                <option value="contract" <?= $editing_job['job_type'] === 'contract' ? 'selected' : '' ?>>Contract</option>
                                <option value="freelance" <?= $editing_job['job_type'] === 'freelance' ? 'selected' : '' ?>>Freelance</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Min Salary</label>
                            <input type="number" name="salary_min" step="0.01" value="<?= $editing_job['salary_min'] ?>"
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Max Salary</label>
                            <input type="number" name="salary_max" step="0.01" value="<?= $editing_job['salary_max'] ?>"
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <button type="submit" class="bg-primary hover:bg-blue-600 text-white font-medium py-2.5 px-6 rounded-lg transition">
                            <i class="fas fa-save mr-2"></i>Save Changes
                        </button>
                        <a href="manage-jobs.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2.5 px-6 rounded-lg transition">Cancel</a>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- Jobs List -->
            <?php if (empty($jobs)): ?>
                <div class="bg-white rounded-2xl shadow-sm p-12 text-center">
                    <i class="fas fa-briefcase text-gray-300 text-5xl mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">No Jobs Posted</h3>
                    <p class="text-gray-500 mb-4">Start by posting your first job listing.</p>
                    <a href="post-job.php" class="inline-flex items-center bg-accent hover:bg-emerald-600 text-white font-medium py-2.5 px-6 rounded-lg transition">
                        <i class="fas fa-plus mr-2"></i>Post a Job
                    </a>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($jobs as $job): ?>
                    <div class="bg-white rounded-2xl shadow-sm p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    <h3 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($job['title']) ?></h3>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium <?= $job['status'] === 'open' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                        <?= ucfirst($job['status']) ?>
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-4 text-sm text-gray-500">
                                    <?php if ($job['location']): ?>
                                        <span><i class="fas fa-map-marker-alt mr-1"></i><?= htmlspecialchars($job['location']) ?></span>
                                    <?php endif; ?>
                                    <span><i class="fas fa-clock mr-1"></i><?= ucfirst(str_replace('-', ' ', $job['job_type'])) ?></span>
                                    <span><i class="fas fa-users mr-1"></i><?= $job['app_count'] ?> applicants</span>
                                    <?php if ($job['salary_min'] || $job['salary_max']): ?>
                                        <span><i class="fas fa-money-bill mr-1"></i>
                                            <?php if ($job['salary_min'] && $job['salary_max']): ?>
                                                ₱<?= number_format($job['salary_min']) ?> - ₱<?= number_format($job['salary_max']) ?>
                                            <?php elseif ($job['salary_min']): ?>
                                                From ₱<?= number_format($job['salary_min']) ?>
                                            <?php else: ?>
                                                Up to ₱<?= number_format($job['salary_max']) ?>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                    <span><i class="fas fa-calendar mr-1"></i>Posted <?= date('M d, Y', strtotime($job['created_at'])) ?></span>
                                </div>
                                <?php if ($job['skills_needed']): ?>
                                    <div class="flex flex-wrap gap-1.5 mt-3">
                                        <?php foreach (explode(',', $job['skills_needed']) as $skill): ?>
                                            <span class="px-2 py-0.5 bg-blue-50 text-blue-600 rounded-full text-xs"><?= htmlspecialchars(trim($skill)) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="flex gap-2 mt-4 pt-4 border-t border-gray-100">
                            <a href="?edit=<?= $job['id'] ?>" class="px-4 py-2 bg-blue-50 text-primary rounded-lg text-sm font-medium hover:bg-blue-100 transition">
                                <i class="fas fa-edit mr-1"></i>Edit
                            </a>
                            <a href="view-applicants.php?job_id=<?= $job['id'] ?>" class="px-4 py-2 bg-green-50 text-accent rounded-lg text-sm font-medium hover:bg-green-100 transition">
                                <i class="fas fa-users mr-1"></i>Applicants (<?= $job['app_count'] ?>)
                            </a>
                            <a href="?toggle=<?= $job['id'] ?>" class="px-4 py-2 <?= $job['status'] === 'open' ? 'bg-yellow-50 text-yellow-600 hover:bg-yellow-100' : 'bg-green-50 text-green-600 hover:bg-green-100' ?> rounded-lg text-sm font-medium transition">
                                <i class="fas fa-<?= $job['status'] === 'open' ? 'times-circle' : 'check-circle' ?> mr-1"></i>
                                <?= $job['status'] === 'open' ? 'Close' : 'Reopen' ?>
                            </a>
                            <a href="?delete=<?= $job['id'] ?>" onclick="return confirm('Delete this job? All applications will be removed too.')"
                                class="px-4 py-2 bg-red-50 text-red-600 rounded-lg text-sm font-medium hover:bg-red-100 transition">
                                <i class="fas fa-trash mr-1"></i>Delete
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
