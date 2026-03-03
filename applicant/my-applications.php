<?php
require_once 'auth_check.php';
$applicant_id = getApplicantId($conn, $_SESSION['user_id']);

$success = '';

// Handle additional requirement upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_id'])) {
    $app_id = (int)$_POST['app_id'];
    
    // Verify this application belongs to the user
    $check = mysqli_query($conn, "SELECT id FROM applications WHERE id = $app_id AND applicant_id = $applicant_id");
    if (mysqli_num_rows($check) > 0 && isset($_FILES['requirement'])) {
        $upload_dir = '../uploads/requirements/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        if ($_FILES['requirement']['error'] === UPLOAD_ERR_OK) {
            $original_name = $_FILES['requirement']['name'];
            $ext = pathinfo($original_name, PATHINFO_EXTENSION);
            $filename = 'req_' . $app_id . '_' . time() . '.' . $ext;
            $file_type = $_FILES['requirement']['type'];
            
            if (move_uploaded_file($_FILES['requirement']['tmp_name'], $upload_dir . $filename)) {
                $original_name_esc = mysqli_real_escape_string($conn, $original_name);
                $file_type_esc = mysqli_real_escape_string($conn, $file_type);
                mysqli_query($conn, "INSERT INTO requirements (application_id, file_name, file_path, file_type) VALUES ($app_id, '$original_name_esc', '$filename', '$file_type_esc')");
                $success = 'Requirement uploaded successfully!';
            }
        }
    }
}

// Get applications
$filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$where = "a.applicant_id = $applicant_id";
if ($filter) $where .= " AND a.status = '$filter'";

$q = "SELECT a.*, j.title as job_title, j.location, j.job_type, bp.company_name,
      (SELECT COUNT(*) FROM requirements WHERE application_id = a.id) as req_count,
      (SELECT comment FROM feedback f WHERE f.application_id = a.id ORDER BY f.created_at DESC LIMIT 1) as latest_feedback
      FROM applications a 
      JOIN job_posts j ON a.job_id = j.id 
      JOIN business_profiles bp ON j.business_id = bp.id 
      WHERE $where
      ORDER BY a.created_at DESC";
$result = mysqli_query($conn, $q);
$applications = [];
while ($row = mysqli_fetch_assoc($result)) {
    $applications[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications - Applicant</title>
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
                <h1 class="text-2xl font-bold text-gray-800">My Applications</h1>
                <p class="text-gray-500 mt-1">Track your job applications</p>
            </div>

            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg mb-6 text-sm">
                    <i class="fas fa-check-circle mr-2"></i><?= $success ?>
                </div>
            <?php endif; ?>

            <!-- Filter Tabs -->
            <div class="flex flex-wrap gap-2 mb-6">
                <?php 
                $statuses = ['' => 'All', 'pending' => 'Pending', 'reviewed' => 'Reviewed', 'approved' => 'Approved', 'declined' => 'Declined', 'interview' => 'Interview'];
                foreach ($statuses as $key => $label): 
                    $active = ($filter === $key) ? 'bg-primary text-white' : 'bg-white text-gray-600 hover:bg-gray-50';
                ?>
                <a href="?status=<?= $key ?>" class="px-4 py-2 rounded-lg text-sm font-medium <?= $active ?> transition shadow-sm"><?= $label ?></a>
                <?php endforeach; ?>
            </div>

            <?php if (empty($applications)): ?>
                <div class="bg-white rounded-2xl shadow-sm p-12 text-center">
                    <i class="fas fa-inbox text-gray-300 text-5xl mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">No Applications</h3>
                    <p class="text-gray-500 mb-4">You haven't applied to any jobs yet.</p>
                    <a href="browse-jobs.php" class="inline-flex items-center bg-primary hover:bg-blue-600 text-white font-medium py-2.5 px-6 rounded-lg transition">
                        <i class="fas fa-search mr-2"></i>Browse Jobs
                    </a>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($applications as $app): ?>
                    <div class="bg-white rounded-2xl shadow-sm p-6">
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($app['job_title']) ?></h3>
                                <p class="text-sm text-gray-500"><?= htmlspecialchars($app['company_name']) ?></p>
                                <div class="flex items-center gap-3 mt-2 text-xs text-gray-500">
                                    <?php if ($app['location']): ?>
                                        <span><i class="fas fa-map-marker-alt mr-1"></i><?= htmlspecialchars($app['location']) ?></span>
                                    <?php endif; ?>
                                    <span><i class="fas fa-clock mr-1"></i>Applied <?= date('M d, Y', strtotime($app['created_at'])) ?></span>
                                </div>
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

                        <?php if ($app['cover_letter']): ?>
                        <div class="mt-3 p-3 bg-gray-50 rounded-lg">
                            <p class="text-xs text-gray-500 mb-1">Cover Letter:</p>
                            <p class="text-sm text-gray-600"><?= htmlspecialchars(substr($app['cover_letter'], 0, 200)) ?></p>
                        </div>
                        <?php endif; ?>

                        <?php if ($app['latest_feedback']): ?>
                        <div class="mt-3 p-3 bg-blue-50 rounded-lg">
                            <p class="text-xs text-primary mb-1"><i class="fas fa-comment mr-1"></i>Feedback from employer:</p>
                            <p class="text-sm text-gray-700"><?= htmlspecialchars($app['latest_feedback']) ?></p>
                        </div>
                        <?php endif; ?>

                        <!-- Requirements & Upload -->
                        <div class="mt-4 pt-4 border-t border-gray-100">
                            <div class="flex items-center justify-between mb-2">
                                <p class="text-sm font-medium text-gray-700">
                                    <i class="fas fa-paperclip mr-1"></i>Requirements (<?= $app['req_count'] ?> files)
                                </p>
                                <button onclick="document.getElementById('upload-<?= $app['id'] ?>').classList.toggle('hidden')" 
                                    class="text-primary text-sm hover:underline">
                                    <i class="fas fa-plus mr-1"></i>Add File
                                </button>
                            </div>
                            
                            <!-- Upload Form -->
                            <form method="POST" enctype="multipart/form-data" id="upload-<?= $app['id'] ?>" class="hidden mt-2 flex gap-2">
                                <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                <input type="file" name="requirement" required class="flex-1 text-sm text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-primary/10 file:text-primary file:text-xs">
                                <button type="submit" class="px-4 py-2 bg-accent text-white rounded-lg text-sm hover:bg-emerald-600 transition">Upload</button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
