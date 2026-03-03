<?php
require_once 'auth_check.php';

$success = '';

// Handle job status toggle
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $job_id = (int)$_GET['toggle'];
    $job_res = mysqli_query($conn, "SELECT status FROM job_posts WHERE id = $job_id");
    $job_row = mysqli_fetch_assoc($job_res);
    if ($job_row) {
        $new_status = $job_row['status'] === 'open' ? 'closed' : 'open';
        mysqli_query($conn, "UPDATE job_posts SET status = '$new_status' WHERE id = $job_id");
        $success = 'Job status updated to ' . $new_status . '.';
    }
}

// Handle job deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM job_posts WHERE id = $del_id");
    $success = 'Job post deleted successfully.';
}

// Search & filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

$where = "1=1";
if ($search) {
    $where .= " AND (j.title LIKE '%$search%' OR bp.company_name LIKE '%$search%' OR j.location LIKE '%$search%')";
}
if ($status_filter) {
    $where .= " AND j.status = '$status_filter'";
}

$q = "SELECT j.*, bp.company_name,
      (SELECT COUNT(*) FROM applications WHERE job_id = j.id) as app_count
      FROM job_posts j 
      JOIN business_profiles bp ON j.business_id = bp.id 
      WHERE $where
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
    <title>Manage Jobs - Admin</title>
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
                <h1 class="text-2xl font-bold text-gray-800">Manage Jobs</h1>
                <p class="text-gray-500 mt-1">View and manage all job postings</p>
            </div>

            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg mb-6 text-sm">
                    <i class="fas fa-check-circle mr-2"></i><?= $success ?>
                </div>
            <?php endif; ?>

            <!-- Search / Filter -->
            <form method="GET" class="bg-white rounded-2xl shadow-sm p-4 mb-6">
                <div class="flex flex-col md:flex-row gap-3">
                    <div class="flex-1 relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                            class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Search by title, company, or location...">
                    </div>
                    <select name="status" class="px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                        <option value="">All Status</option>
                        <option value="open" <?= $status_filter === 'open' ? 'selected' : '' ?>>Open</option>
                        <option value="closed" <?= $status_filter === 'closed' ? 'selected' : '' ?>>Closed</option>
                    </select>
                    <button type="submit" class="bg-primary hover:bg-blue-600 text-white px-6 py-2.5 rounded-lg transition font-medium">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </form>

            <p class="text-sm text-gray-500 mb-4"><?= count($jobs) ?> job(s) found</p>

            <!-- Jobs Table -->
            <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-6 py-3 text-left font-medium">Job Title</th>
                                <th class="px-6 py-3 text-left font-medium">Company</th>
                                <th class="px-6 py-3 text-left font-medium">Type</th>
                                <th class="px-6 py-3 text-left font-medium">Applications</th>
                                <th class="px-6 py-3 text-left font-medium">Status</th>
                                <th class="px-6 py-3 text-left font-medium">Posted</th>
                                <th class="px-6 py-3 text-center font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($jobs)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                                        <i class="fas fa-briefcase text-4xl mb-3"></i>
                                        <p>No jobs found</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($jobs as $job): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <p class="font-medium text-gray-800"><?= htmlspecialchars($job['title']) ?></p>
                                        <?php if ($job['location']): ?>
                                            <p class="text-xs text-gray-500"><i class="fas fa-map-marker-alt mr-1"></i><?= htmlspecialchars($job['location']) ?></p>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($job['company_name']) ?></td>
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-1 bg-blue-50 text-blue-600 rounded-full text-xs font-medium"><?= ucfirst(str_replace('-', ' ', $job['job_type'])) ?></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-gray-800 font-medium"><?= $job['app_count'] ?></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium <?= $job['status'] === 'open' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                            <?= ucfirst($job['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-500"><?= date('M d, Y', strtotime($job['created_at'])) ?></td>
                                    <td class="px-6 py-4 text-center">
                                        <a href="?toggle=<?= $job['id'] ?>" 
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-medium <?= $job['status'] === 'open' ? 'bg-yellow-100 text-yellow-700 hover:bg-yellow-200' : 'bg-green-100 text-green-700 hover:bg-green-200' ?> transition mr-1">
                                            <i class="fas fa-<?= $job['status'] === 'open' ? 'times-circle' : 'check-circle' ?> mr-1"></i>
                                            <?= $job['status'] === 'open' ? 'Close' : 'Reopen' ?>
                                        </a>
                                        <a href="?delete=<?= $job['id'] ?>" 
                                            onclick="return confirm('Are you sure you want to delete this job post? All related applications will be deleted too.')"
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-medium bg-red-100 text-red-700 hover:bg-red-200 transition">
                                            <i class="fas fa-trash mr-1"></i>Delete
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
