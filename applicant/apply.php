<?php
require_once 'auth_check.php';
$applicant_id = getApplicantId($conn, $_SESSION['user_id']);

$success = '';
$error = '';

// Get job details
$job_id = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;
$job = null;

if ($job_id) {
    $q = "SELECT j.*, bp.company_name, bp.description as company_desc, bp.logo 
          FROM job_posts j 
          JOIN business_profiles bp ON j.business_id = bp.id 
          WHERE j.id = $job_id AND j.status = 'open'";
    $result = mysqli_query($conn, $q);
    $job = mysqli_fetch_assoc($result);
}

if (!$job) {
    header("Location: browse-jobs.php");
    exit();
}

// Check if already applied
$check = mysqli_query($conn, "SELECT id FROM applications WHERE applicant_id = $applicant_id AND job_id = $job_id");
$already_applied = mysqli_num_rows($check) > 0;

// Handle application submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$already_applied) {
    $cover_letter = mysqli_real_escape_string($conn, trim($_POST['cover_letter']));
    
    $q = "INSERT INTO applications (applicant_id, job_id, cover_letter) VALUES ($applicant_id, $job_id, '$cover_letter')";
    if (mysqli_query($conn, $q)) {
        $app_id = mysqli_insert_id($conn);
        
        // Handle file uploads (requirements)
        if (isset($_FILES['requirements'])) {
            $upload_dir = '../uploads/requirements/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            foreach ($_FILES['requirements']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['requirements']['error'][$key] === UPLOAD_ERR_OK) {
                    $original_name = $_FILES['requirements']['name'][$key];
                    $ext = pathinfo($original_name, PATHINFO_EXTENSION);
                    $filename = 'req_' . $app_id . '_' . time() . '_' . $key . '.' . $ext;
                    $file_type = $_FILES['requirements']['type'][$key];
                    
                    if (move_uploaded_file($tmp_name, $upload_dir . $filename)) {
                        $original_name_esc = mysqli_real_escape_string($conn, $original_name);
                        $file_type_esc = mysqli_real_escape_string($conn, $file_type);
                        mysqli_query($conn, "INSERT INTO requirements (application_id, file_name, file_path, file_type) VALUES ($app_id, '$original_name_esc', '$filename', '$file_type_esc')");
                    }
                }
            }
        }
        
        $success = 'Application submitted successfully!';
        $already_applied = true;
    } else {
        $error = 'Failed to submit application. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply - <?= htmlspecialchars($job['title']) ?></title>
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
            <!-- Back Button -->
            <a href="browse-jobs.php" class="inline-flex items-center text-gray-500 hover:text-primary mb-6 text-sm">
                <i class="fas fa-arrow-left mr-2"></i>Back to Jobs
            </a>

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

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Job Details -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
                        <div class="flex items-start gap-4 mb-6">
                            <div class="w-14 h-14 bg-blue-100 rounded-xl flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-building text-primary text-xl"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($job['title']) ?></h1>
                                <p class="text-gray-500"><?= htmlspecialchars($job['company_name']) ?></p>
                                <div class="flex flex-wrap items-center gap-3 mt-2 text-sm text-gray-500">
                                    <?php if ($job['location']): ?>
                                        <span><i class="fas fa-map-marker-alt mr-1"></i><?= htmlspecialchars($job['location']) ?></span>
                                    <?php endif; ?>
                                    <span class="px-2 py-0.5 bg-blue-100 text-primary rounded-full text-xs"><?= ucfirst(str_replace('-', ' ', $job['job_type'])) ?></span>
                                    <?php if ($job['salary_min'] && $job['salary_max']): ?>
                                        <span><i class="fas fa-peso-sign mr-1"></i><?= number_format($job['salary_min']) ?> - <?= number_format($job['salary_max']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-gray-100 pt-6">
                            <h3 class="font-semibold text-gray-800 mb-2">Job Description</h3>
                            <p class="text-gray-600 text-sm whitespace-pre-line"><?= htmlspecialchars($job['description']) ?></p>
                        </div>

                        <?php if ($job['requirements']): ?>
                        <div class="border-t border-gray-100 pt-6 mt-6">
                            <h3 class="font-semibold text-gray-800 mb-2">Requirements</h3>
                            <p class="text-gray-600 text-sm whitespace-pre-line"><?= htmlspecialchars($job['requirements']) ?></p>
                        </div>
                        <?php endif; ?>

                        <?php if ($job['skills_needed']): ?>
                        <div class="border-t border-gray-100 pt-6 mt-6">
                            <h3 class="font-semibold text-gray-800 mb-2">Skills Needed</h3>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach (explode(',', $job['skills_needed']) as $skill): ?>
                                    <span class="px-3 py-1 bg-primary/10 text-primary rounded-full text-sm"><?= htmlspecialchars(trim($skill)) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Application Form -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-2xl shadow-sm p-6 sticky top-6">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4">Apply for this Job</h2>

                        <?php if ($already_applied): ?>
                            <div class="text-center py-6">
                                <div class="w-14 h-14 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-check text-accent text-xl"></i>
                                </div>
                                <p class="font-semibold text-gray-800">Application Submitted</p>
                                <p class="text-sm text-gray-500 mt-1">You've already applied for this job</p>
                                <a href="my-applications.php" class="inline-block mt-4 text-primary text-sm hover:underline">View My Applications</a>
                            </div>
                        <?php else: ?>
                            <form method="POST" enctype="multipart/form-data">
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Cover Letter</label>
                                    <textarea name="cover_letter" rows="5" required
                                        class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition text-sm"
                                        placeholder="Tell the employer why you're a good fit for this role..."></textarea>
                                </div>

                                <div class="mb-6">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Upload Requirements</label>
                                    <input type="file" name="requirements[]" multiple
                                        class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-primary/10 file:text-primary file:font-medium hover:file:bg-primary/20">
                                    <p class="text-xs text-gray-400 mt-1">Resume, certificates, etc. (optional)</p>
                                </div>

                                <button type="submit" class="w-full bg-accent hover:bg-emerald-600 text-white font-semibold py-3 rounded-lg transition shadow-md">
                                    <i class="fas fa-paper-plane mr-2"></i>Submit Application
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
