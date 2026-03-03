<?php
require_once 'auth_check.php';
$profile = getBusinessProfile($conn, $_SESSION['user_id']);
$business_id = getBusinessId($conn, $_SESSION['user_id']);

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = mysqli_real_escape_string($conn, trim($_POST['title']));
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));
    $requirements = mysqli_real_escape_string($conn, trim($_POST['requirements']));
    $skills_needed = mysqli_real_escape_string($conn, trim($_POST['skills_needed']));
    $location = mysqli_real_escape_string($conn, trim($_POST['location']));
    $salary_min = !empty($_POST['salary_min']) ? (float)$_POST['salary_min'] : 'NULL';
    $salary_max = !empty($_POST['salary_max']) ? (float)$_POST['salary_max'] : 'NULL';
    $job_type = mysqli_real_escape_string($conn, $_POST['job_type']);

    if (empty($title) || empty($description)) {
        $error = 'Job title and description are required.';
    } else {
        $q = "INSERT INTO job_posts (business_id, title, description, requirements, skills_needed, location, salary_min, salary_max, job_type) 
              VALUES ($business_id, '$title', '$description', '$requirements', '$skills_needed', '$location', $salary_min, $salary_max, '$job_type')";
        if (mysqli_query($conn, $q)) {
            $success = 'Job posted successfully!';
        } else {
            $error = 'Failed to post job. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post a Job - Business Owner</title>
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
                <h1 class="text-2xl font-bold text-gray-800">Post a New Job</h1>
                <p class="text-gray-500 mt-1">Create a job listing to find qualified applicants</p>
            </div>

            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg mb-6 text-sm">
                    <i class="fas fa-check-circle mr-2"></i><?= $success ?>
                    <a href="manage-jobs.php" class="underline ml-2">View your jobs</a>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg mb-6 text-sm">
                    <i class="fas fa-exclamation-circle mr-2"></i><?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="max-w-3xl">
                <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Job Details</h2>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Job Title <span class="text-red-500">*</span></label>
                        <input type="text" name="title" required
                            value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="e.g. Web Developer, Sales Manager">
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description <span class="text-red-500">*</span></label>
                        <textarea name="description" rows="5" required
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Describe the job role, responsibilities, and what you're looking for..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Requirements</label>
                        <textarea name="requirements" rows="3"
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="List the qualifications and requirements..."><?= htmlspecialchars($_POST['requirements'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Skills Needed <span class="text-gray-400">(comma separated)</span></label>
                        <input type="text" name="skills_needed"
                            value="<?= htmlspecialchars($_POST['skills_needed'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="e.g. PHP, JavaScript, Communication, Leadership">
                        <p class="text-xs text-gray-400 mt-1">These will be used to recommend this job to matching applicants</p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Additional Information</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                            <input type="text" name="location"
                                value="<?= htmlspecialchars($_POST['location'] ?? '') ?>"
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                                placeholder="e.g. Manila, Remote, Cebu City">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Job Type</label>
                            <select name="job_type" class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                                <option value="full-time" <?= ($_POST['job_type'] ?? '') === 'full-time' ? 'selected' : '' ?>>Full Time</option>
                                <option value="part-time" <?= ($_POST['job_type'] ?? '') === 'part-time' ? 'selected' : '' ?>>Part Time</option>
                                <option value="contract" <?= ($_POST['job_type'] ?? '') === 'contract' ? 'selected' : '' ?>>Contract</option>
                                <option value="freelance" <?= ($_POST['job_type'] ?? '') === 'freelance' ? 'selected' : '' ?>>Freelance</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Minimum Salary</label>
                            <input type="number" name="salary_min" step="0.01" min="0"
                                value="<?= htmlspecialchars($_POST['salary_min'] ?? '') ?>"
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                                placeholder="e.g. 15000">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Maximum Salary</label>
                            <input type="number" name="salary_max" step="0.01" min="0"
                                value="<?= htmlspecialchars($_POST['salary_max'] ?? '') ?>"
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                                placeholder="e.g. 30000">
                        </div>
                    </div>
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="bg-accent hover:bg-emerald-600 text-white font-semibold py-3 px-8 rounded-lg transition shadow-md hover:shadow-lg">
                        <i class="fas fa-plus-circle mr-2"></i>Post Job
                    </button>
                    <a href="manage-jobs.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-3 px-8 rounded-lg transition">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
