<?php
require_once 'auth_check.php';
$profile = getApplicantProfile($conn, $_SESSION['user_id']);
$applicant_id = getApplicantId($conn, $_SESSION['user_id']);

$success = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $address = mysqli_real_escape_string($conn, trim($_POST['address']));
    $skills = mysqli_real_escape_string($conn, trim($_POST['skills']));
    $bio = mysqli_real_escape_string($conn, trim($_POST['bio']));
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));

    // Update user name
    mysqli_query($conn, "UPDATE users SET name = '$name' WHERE id = {$_SESSION['user_id']}");
    $_SESSION['user_name'] = $name;

    // Handle resume upload
    $resume_sql = '';
    if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/resumes/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $ext = pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION);
        $allowed = ['pdf', 'doc', 'docx'];
        if (in_array(strtolower($ext), $allowed)) {
            $filename = 'resume_' . $applicant_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['resume']['tmp_name'], $upload_dir . $filename)) {
                $resume_sql = ", resume = '$filename'";
            }
        } else {
            $error = 'Resume must be PDF, DOC, or DOCX.';
        }
    }

    // Handle profile picture upload
    $pic_sql = '';
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/profile_pics/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array(strtolower($ext), $allowed)) {
            $filename = 'pic_' . $applicant_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_dir . $filename)) {
                $pic_sql = ", profile_pic = '$filename'";
            }
        } else {
            $error = 'Profile picture must be JPG, PNG, or GIF.';
        }
    }

    if (!$error) {
        $query = "UPDATE applicant_profiles SET phone = '$phone', address = '$address', skills = '$skills', bio = '$bio' $resume_sql $pic_sql WHERE user_id = {$_SESSION['user_id']}";
        if (mysqli_query($conn, $query)) {
            $success = 'Profile updated successfully!';
            $profile = getApplicantProfile($conn, $_SESSION['user_id']);
        } else {
            $error = 'Failed to update profile.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Applicant</title>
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
                <h1 class="text-2xl font-bold text-gray-800">My Profile</h1>
                <p class="text-gray-500 mt-1">Update your information and skills</p>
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

            <form method="POST" enctype="multipart/form-data" class="max-w-3xl">
                <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Personal Information</h2>
                    
                    <!-- Profile Picture -->
                    <div class="flex items-center gap-6 mb-6">
                        <div class="w-20 h-20 bg-blue-100 rounded-full flex items-center justify-center overflow-hidden">
                            <?php if ($profile['profile_pic']): ?>
                                <img src="../uploads/profile_pics/<?= $profile['profile_pic'] ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <i class="fas fa-user text-primary text-2xl"></i>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Profile Picture</label>
                            <input type="file" name="profile_pic" accept="image/*" class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-primary/10 file:text-primary file:font-medium hover:file:bg-primary/20">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($profile['name'] ?? '') ?>" required
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                            <input type="email" value="<?= htmlspecialchars($profile['email'] ?? '') ?>" disabled
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg bg-gray-50 text-gray-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                            <input type="text" name="phone" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>"
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                                placeholder="Enter phone number">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                            <input type="text" name="address" value="<?= htmlspecialchars($profile['address'] ?? '') ?>"
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                                placeholder="Enter address">
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Skills & About</h2>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Skills <span class="text-gray-400">(comma separated)</span></label>
                        <input type="text" name="skills" value="<?= htmlspecialchars($profile['skills'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="e.g. PHP, JavaScript, Customer Service, Data Entry">
                        <p class="text-xs text-gray-400 mt-1">These skills are used for job recommendations</p>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Bio / About Me</label>
                        <textarea name="bio" rows="4"
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Tell us about yourself..."><?= htmlspecialchars($profile['bio'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Resume</h2>
                    <?php if ($profile['resume']): ?>
                        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-xl mb-4">
                            <i class="fas fa-file-pdf text-red-500 text-lg"></i>
                            <span class="text-sm text-gray-700"><?= $profile['resume'] ?></span>
                            <a href="../uploads/resumes/<?= $profile['resume'] ?>" target="_blank" class="text-primary text-sm hover:underline ml-auto">View</a>
                        </div>
                    <?php endif; ?>
                    <input type="file" name="resume" accept=".pdf,.doc,.docx" class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-primary/10 file:text-primary file:font-medium hover:file:bg-primary/20">
                    <p class="text-xs text-gray-400 mt-2">Accepted formats: PDF, DOC, DOCX</p>
                </div>

                <button type="submit" class="bg-primary hover:bg-blue-600 text-white font-semibold py-3 px-8 rounded-lg transition shadow-md hover:shadow-lg">
                    <i class="fas fa-save mr-2"></i>Save Profile
                </button>
            </form>
        </div>
    </main>
</body>
</html>
