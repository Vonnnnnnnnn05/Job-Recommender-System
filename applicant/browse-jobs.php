<?php
require_once 'auth_check.php';
$applicant_id = getApplicantId($conn, $_SESSION['user_id']);

// Search & filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$type_filter = isset($_GET['type']) ? mysqli_real_escape_string($conn, $_GET['type']) : '';

$where = "j.status = 'open'";
if ($search) {
    $where .= " AND (j.title LIKE '%$search%' OR j.description LIKE '%$search%' OR bp.company_name LIKE '%$search%' OR j.location LIKE '%$search%' OR j.skills_needed LIKE '%$search%')";
}
if ($type_filter) {
    $where .= " AND j.job_type = '$type_filter'";
}

$q = "SELECT j.*, bp.company_name, bp.logo,
      (SELECT COUNT(*) FROM applications WHERE job_id = j.id AND applicant_id = " . ($applicant_id ?? 0) . ") as already_applied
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
    <title>Browse Jobs - Applicant</title>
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
                <h1 class="text-2xl font-bold text-gray-800">Browse Jobs</h1>
                <p class="text-gray-500 mt-1">Explore available job openings</p>
            </div>

            <!-- Search / Filter -->
            <form method="GET" class="bg-white rounded-2xl shadow-sm p-4 mb-6">
                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                            class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Search jobs, companies, locations, skills...">
                    </div>
                    <select name="type" class="px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary">
                        <option value="">All Types</option>
                        <option value="full-time" <?= $type_filter === 'full-time' ? 'selected' : '' ?>>Full-time</option>
                        <option value="part-time" <?= $type_filter === 'part-time' ? 'selected' : '' ?>>Part-time</option>
                        <option value="contract" <?= $type_filter === 'contract' ? 'selected' : '' ?>>Contract</option>
                        <option value="freelance" <?= $type_filter === 'freelance' ? 'selected' : '' ?>>Freelance</option>
                    </select>
                    <button type="submit" class="bg-primary hover:bg-blue-600 text-white px-6 py-3 rounded-lg transition font-medium">
                        <i class="fas fa-search mr-2"></i>Search
                    </button>
                </div>
            </form>

            <!-- Results Count -->
            <p class="text-sm text-gray-500 mb-4"><?= count($jobs) ?> job(s) found</p>

            <!-- Job Listings -->
            <?php if (empty($jobs)): ?>
                <div class="bg-white rounded-2xl shadow-sm p-12 text-center">
                    <i class="fas fa-search text-gray-300 text-5xl mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">No Jobs Found</h3>
                    <p class="text-gray-500">Try adjusting your search criteria</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($jobs as $job): ?>
                    <div class="bg-white rounded-2xl shadow-sm p-6 hover:shadow-md transition">
                        <div class="flex items-start justify-between">
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-building text-primary"></i>
                                </div>
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($job['title']) ?></h3>
                                    <p class="text-sm text-gray-500"><?= htmlspecialchars($job['company_name']) ?></p>
                                    <div class="flex flex-wrap items-center gap-3 mt-2 text-xs text-gray-500">
                                        <?php if ($job['location']): ?>
                                            <span><i class="fas fa-map-marker-alt mr-1"></i><?= htmlspecialchars($job['location']) ?></span>
                                        <?php endif; ?>
                                        <span class="px-2 py-0.5 bg-blue-100 text-primary rounded-full"><?= ucfirst(str_replace('-', ' ', $job['job_type'])) ?></span>
                                        <?php if ($job['salary_min'] && $job['salary_max']): ?>
                                            <span><i class="fas fa-peso-sign mr-1"></i><?= number_format($job['salary_min']) ?> - <?= number_format($job['salary_max']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p class="text-sm text-gray-600 mt-3"><?= htmlspecialchars(substr($job['description'], 0, 200)) ?><?= strlen($job['description']) > 200 ? '...' : '' ?></p>

                        <?php if ($job['skills_needed']): ?>
                        <div class="flex flex-wrap gap-1.5 mt-3">
                            <?php foreach (array_slice(explode(',', $job['skills_needed']), 0, 5) as $skill): ?>
                                <span class="px-2 py-0.5 bg-gray-100 text-gray-600 rounded-full text-xs"><?= htmlspecialchars(trim($skill)) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <div class="flex items-center justify-between mt-4 pt-4 border-t border-gray-100">
                            <span class="text-xs text-gray-400">Posted <?= date('M d, Y', strtotime($job['created_at'])) ?></span>
                            <?php if ($job['already_applied'] > 0): ?>
                                <span class="px-4 py-2 bg-gray-100 text-gray-500 rounded-lg text-sm font-medium">Already Applied</span>
                            <?php else: ?>
                                <a href="apply.php?job_id=<?= $job['id'] ?>" class="px-4 py-2 bg-accent hover:bg-emerald-600 text-white rounded-lg text-sm font-medium transition">
                                    <i class="fas fa-paper-plane mr-1"></i>Apply Now
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
