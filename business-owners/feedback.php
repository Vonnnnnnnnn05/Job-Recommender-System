<?php
require_once 'auth_check.php';
$business_id = getBusinessId($conn, $_SESSION['user_id']);

$success = '';
$error = '';

// Handle feedback submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $app_id = (int)$_POST['app_id'];
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : null;
    $comment = mysqli_real_escape_string($conn, trim($_POST['comment']));

    // Verify this application belongs to a job owned by this business
    $check = mysqli_query($conn, "SELECT a.id FROM applications a JOIN job_posts j ON a.job_id = j.id WHERE a.id = $app_id AND j.business_id = $business_id");
    if (mysqli_num_rows($check) > 0) {
        $rating_sql = $rating ? $rating : 'NULL';
        $q = "INSERT INTO feedback (application_id, business_id, rating, comment) VALUES ($app_id, $business_id, $rating_sql, '$comment')";
        if (mysqli_query($conn, $q)) {
            $success = 'Feedback submitted successfully!';
        } else {
            $error = 'Failed to submit feedback.';
        }
    } else {
        $error = 'Invalid application.';
    }
}

// Check if giving feedback for a specific application
$target_app_id = isset($_GET['app_id']) ? (int)$_GET['app_id'] : 0;
$target_app = null;
if ($target_app_id) {
    $result = mysqli_query($conn, "SELECT a.id, j.title as job_title, u.name as applicant_name 
        FROM applications a 
        JOIN job_posts j ON a.job_id = j.id 
        JOIN applicant_profiles ap ON a.applicant_id = ap.id 
        JOIN users u ON ap.user_id = u.id 
        WHERE a.id = $target_app_id AND j.business_id = $business_id");
    $target_app = mysqli_fetch_assoc($result);
}

// Get all feedback given by this business
$q = "SELECT f.*, a.id as app_id, j.title as job_title, u.name as applicant_name
      FROM feedback f 
      JOIN applications a ON f.application_id = a.id 
      JOIN job_posts j ON a.job_id = j.id 
      JOIN applicant_profiles ap ON a.applicant_id = ap.id 
      JOIN users u ON ap.user_id = u.id 
      WHERE f.business_id = $business_id
      ORDER BY f.created_at DESC";
$result = mysqli_query($conn, $q);
$feedbacks = [];
while ($row = mysqli_fetch_assoc($result)) {
    $feedbacks[] = $row;
}

// Get applications without feedback for quick feedback
$q_no_fb = "SELECT a.id, j.title as job_title, u.name as applicant_name, a.status
    FROM applications a 
    JOIN job_posts j ON a.job_id = j.id 
    JOIN applicant_profiles ap ON a.applicant_id = ap.id 
    JOIN users u ON ap.user_id = u.id 
    WHERE j.business_id = $business_id 
    AND a.id NOT IN (SELECT application_id FROM feedback WHERE business_id = $business_id)
    ORDER BY a.created_at DESC";
$result_no_fb = mysqli_query($conn, $q_no_fb);
$no_feedback = [];
while ($row = mysqli_fetch_assoc($result_no_fb)) {
    $no_feedback[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - Business Owner</title>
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
                <h1 class="text-2xl font-bold text-gray-800">Feedback</h1>
                <p class="text-gray-500 mt-1">Provide feedback to applicants</p>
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

            <!-- Give Feedback Form -->
            <?php if ($target_app): ?>
            <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-comment-dots text-primary mr-2"></i>Give Feedback
                </h2>
                <p class="text-sm text-gray-500 mb-4">
                    Feedback for <strong><?= htmlspecialchars($target_app['applicant_name']) ?></strong> 
                    &mdash; <?= htmlspecialchars($target_app['job_title']) ?>
                </p>
                <form method="POST">
                    <input type="hidden" name="app_id" value="<?= $target_app['id'] ?>">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Rating</label>
                        <div class="flex gap-2" id="rating-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="rating" value="<?= $i ?>" class="sr-only peer">
                                <i class="fas fa-star text-2xl text-gray-300 peer-checked:text-yellow-400 hover:text-yellow-400 transition star-icon" data-value="<?= $i ?>"></i>
                            </label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Comment</label>
                        <textarea name="comment" rows="3" required
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Provide constructive feedback for the applicant..."></textarea>
                    </div>

                    <div class="flex gap-3">
                        <button type="submit" class="bg-primary hover:bg-blue-600 text-white font-medium py-2.5 px-6 rounded-lg transition">
                            <i class="fas fa-paper-plane mr-2"></i>Submit Feedback
                        </button>
                        <a href="feedback.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2.5 px-6 rounded-lg transition">Cancel</a>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Applications Needing Feedback -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-exclamation-circle text-yellow-500 mr-2"></i>Needs Feedback (<?= count($no_feedback) ?>)
                    </h2>
                    <?php if (empty($no_feedback)): ?>
                        <div class="text-center py-8 text-gray-400">
                            <i class="fas fa-check-circle text-4xl mb-3"></i>
                            <p>All applicants have been given feedback!</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3 max-h-96 overflow-y-auto">
                            <?php foreach ($no_feedback as $nf): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                                <div>
                                    <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($nf['applicant_name']) ?></p>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars($nf['job_title']) ?></p>
                                </div>
                                <a href="?app_id=<?= $nf['id'] ?>" class="px-3 py-1.5 bg-primary/10 text-primary rounded-lg text-xs font-medium hover:bg-primary/20 transition">
                                    <i class="fas fa-comment mr-1"></i>Give Feedback
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Previous Feedback -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-history text-gray-400 mr-2"></i>Previous Feedback (<?= count($feedbacks) ?>)
                    </h2>
                    <?php if (empty($feedbacks)): ?>
                        <div class="text-center py-8 text-gray-400">
                            <i class="fas fa-comment-slash text-4xl mb-3"></i>
                            <p>No feedback given yet</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3 max-h-96 overflow-y-auto">
                            <?php foreach ($feedbacks as $fb): ?>
                            <div class="p-3 bg-gray-50 rounded-xl">
                                <div class="flex items-center justify-between mb-1">
                                    <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($fb['applicant_name']) ?></p>
                                    <?php if ($fb['rating']): ?>
                                        <div class="flex gap-0.5">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star text-xs <?= $i <= $fb['rating'] ? 'text-yellow-400' : 'text-gray-300' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-gray-500 mb-1"><?= htmlspecialchars($fb['job_title']) ?></p>
                                <p class="text-sm text-gray-600"><?= htmlspecialchars($fb['comment']) ?></p>
                                <p class="text-xs text-gray-400 mt-1"><?= date('M d, Y', strtotime($fb['created_at'])) ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Star rating interaction
        document.querySelectorAll('.star-icon').forEach(star => {
            star.addEventListener('click', function() {
                const val = this.dataset.value;
                document.querySelectorAll('.star-icon').forEach(s => {
                    s.classList.toggle('text-yellow-400', s.dataset.value <= val);
                    s.classList.toggle('text-gray-300', s.dataset.value > val);
                });
            });
        });
    </script>
</body>
</html>
