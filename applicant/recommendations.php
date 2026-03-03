<?php
require_once 'auth_check.php';
$profile = getApplicantProfile($conn, $_SESSION['user_id']);
$applicant_id = getApplicantId($conn, $_SESSION['user_id']);

// Get applicant skills
$skills = array_map('trim', explode(',', strtolower($profile['skills'] ?? '')));
$skills = array_filter($skills);

// Build recommendation query - match jobs where skills_needed overlaps with applicant skills
$recommended_jobs = [];
if (!empty($skills)) {
    $conditions = [];
    foreach ($skills as $skill) {
        $skill = mysqli_real_escape_string($conn, $skill);
        $conditions[] = "LOWER(j.skills_needed) LIKE '%$skill%'";
        $conditions[] = "LOWER(j.title) LIKE '%$skill%'";
        $conditions[] = "LOWER(j.description) LIKE '%$skill%'";
    }
    $where = implode(' OR ', $conditions);
    
    $q = "SELECT j.*, bp.company_name, bp.logo,
          (SELECT COUNT(*) FROM applications WHERE job_id = j.id AND applicant_id = " . ($applicant_id ?? 0) . ") as already_applied
          FROM job_posts j 
          JOIN business_profiles bp ON j.business_id = bp.id 
          WHERE j.status = 'open' AND ($where)
          ORDER BY j.created_at DESC";
    $result = mysqli_query($conn, $q);
    while ($row = mysqli_fetch_assoc($result)) {
        // Calculate match score
        $job_skills = array_map('trim', explode(',', strtolower($row['skills_needed'] ?? '')));
        $match_count = count(array_intersect($skills, $job_skills));
        $total_needed = count(array_filter($job_skills));
        $row['match_score'] = $total_needed > 0 ? round(($match_count / $total_needed) * 100) : 0;
        $row['matched_skills'] = array_intersect($skills, $job_skills);
        $recommended_jobs[] = $row;
    }
    
    // Sort by match score descending
    usort($recommended_jobs, function($a, $b) {
        return $b['match_score'] - $a['match_score'];
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recommendations - Applicant</title>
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
                <h1 class="text-2xl font-bold text-gray-800">Recommended Jobs</h1>
                <p class="text-gray-500 mt-1">Jobs matching your skills and profile</p>
            </div>

            <?php if (empty($skills)): ?>
                <div class="bg-white rounded-2xl shadow-sm p-12 text-center">
                    <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-exclamation-triangle text-yellow-500 text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">No Skills Added</h3>
                    <p class="text-gray-500 mb-4">Please add your skills in your profile so we can recommend relevant jobs for you.</p>
                    <a href="profile.php" class="inline-flex items-center bg-primary hover:bg-blue-600 text-white font-medium py-2.5 px-6 rounded-lg transition">
                        <i class="fas fa-user-edit mr-2"></i>Update Profile
                    </a>
                </div>
            <?php elseif (empty($recommended_jobs)): ?>
                <div class="bg-white rounded-2xl shadow-sm p-12 text-center">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-search text-gray-400 text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">No Matching Jobs Found</h3>
                    <p class="text-gray-500 mb-4">No jobs currently match your skills. Try updating your profile or browse all jobs.</p>
                    <a href="browse-jobs.php" class="inline-flex items-center bg-primary hover:bg-blue-600 text-white font-medium py-2.5 px-6 rounded-lg transition">
                        <i class="fas fa-search mr-2"></i>Browse All Jobs
                    </a>
                </div>
            <?php else: ?>
                <!-- Skills Tags -->
                <div class="bg-white rounded-2xl shadow-sm p-4 mb-6">
                    <p class="text-sm text-gray-500 mb-2">Your skills:</p>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($skills as $skill): ?>
                            <span class="px-3 py-1 bg-primary/10 text-primary rounded-full text-sm font-medium"><?= htmlspecialchars(ucfirst($skill)) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Job Cards -->
                <div class="space-y-4">
                    <?php foreach ($recommended_jobs as $job): ?>
                    <div class="bg-white rounded-2xl shadow-sm p-6 hover:shadow-md transition">
                        <div class="flex items-start justify-between">
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center flex-shrink-0">
                                    <?php if ($job['logo']): ?>
                                        <img src="../uploads/logos/<?= $job['logo'] ?>" class="w-full h-full object-cover rounded-xl">
                                    <?php else: ?>
                                        <i class="fas fa-building text-primary"></i>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($job['title']) ?></h3>
                                    <p class="text-sm text-gray-500"><?= htmlspecialchars($job['company_name']) ?></p>
                                    <div class="flex flex-wrap items-center gap-3 mt-2 text-xs text-gray-500">
                                        <?php if ($job['location']): ?>
                                            <span><i class="fas fa-map-marker-alt mr-1"></i><?= htmlspecialchars($job['location']) ?></span>
                                        <?php endif; ?>
                                        <span><i class="fas fa-briefcase mr-1"></i><?= ucfirst(str_replace('-', ' ', $job['job_type'])) ?></span>
                                        <?php if ($job['salary_min'] && $job['salary_max']): ?>
                                            <span><i class="fas fa-peso-sign mr-1"></i><?= number_format($job['salary_min']) ?> - <?= number_format($job['salary_max']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-bold 
                                    <?= $job['match_score'] >= 70 ? 'bg-green-100 text-green-700' : ($job['match_score'] >= 40 ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-100 text-gray-600') ?>">
                                    <i class="fas fa-star text-xs"></i>
                                    <?= $job['match_score'] ?>% Match
                                </div>
                            </div>
                        </div>

                        <p class="text-sm text-gray-600 mt-3 line-clamp-2"><?= htmlspecialchars(substr($job['description'], 0, 200)) ?>...</p>

                        <!-- Matched Skills -->
                        <?php if (!empty($job['matched_skills'])): ?>
                        <div class="flex flex-wrap gap-1.5 mt-3">
                            <?php foreach ($job['matched_skills'] as $ms): ?>
                                <span class="px-2 py-0.5 bg-green-100 text-green-700 rounded-full text-xs"><?= htmlspecialchars(ucfirst($ms)) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <div class="flex items-center justify-between mt-4 pt-4 border-t border-gray-100">
                            <span class="text-xs text-gray-400"><?= date('M d, Y', strtotime($job['created_at'])) ?></span>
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
