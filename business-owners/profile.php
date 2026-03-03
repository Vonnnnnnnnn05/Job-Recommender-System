<?php
require_once 'auth_check.php';
$profile = getBusinessProfile($conn, $_SESSION['user_id']);
$business_id = getBusinessId($conn, $_SESSION['user_id']);

$success = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name = mysqli_real_escape_string($conn, trim($_POST['company_name']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $address = mysqli_real_escape_string($conn, trim($_POST['address']));
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));

    // Update user name
    mysqli_query($conn, "UPDATE users SET name = '$name' WHERE id = {$_SESSION['user_id']}");
    $_SESSION['user_name'] = $name;

    // Handle logo upload
    $logo_sql = '';
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/logos/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array(strtolower($ext), $allowed)) {
            $filename = 'logo_' . $business_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_dir . $filename)) {
                $logo_sql = ", logo = '$filename'";
            }
        } else {
            $error = 'Logo must be JPG, PNG, or GIF.';
        }
    }

    if (!$error) {
        $query = "UPDATE business_profiles SET company_name = '$company_name', phone = '$phone', address = '$address', description = '$description' $logo_sql WHERE user_id = {$_SESSION['user_id']}";
        if (mysqli_query($conn, $query)) {
            $success = 'Profile updated successfully!';
            $profile = getBusinessProfile($conn, $_SESSION['user_id']);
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
    <title>Company Profile - Business Owner</title>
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
                <h1 class="text-2xl font-bold text-gray-800">Company Profile</h1>
                <p class="text-gray-500 mt-1">Update your company information</p>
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
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Company Information</h2>
                    
                    <!-- Company Logo -->
                    <div class="flex items-center gap-6 mb-6">
                        <div class="w-20 h-20 bg-blue-100 rounded-xl flex items-center justify-center overflow-hidden">
                            <?php if ($profile['logo']): ?>
                                <img src="../uploads/logos/<?= $profile['logo'] ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <i class="fas fa-building text-primary text-2xl"></i>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Company Logo</label>
                            <input type="file" name="logo" accept="image/*" class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-primary/10 file:text-primary file:font-medium hover:file:bg-primary/20">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Company Name</label>
                            <input type="text" name="company_name" value="<?= htmlspecialchars($profile['company_name'] ?? '') ?>" required
                                class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Contact Person Name</label>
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
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Address & Description</h2>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                        <input type="text" name="address" value="<?= htmlspecialchars($profile['address'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Enter company address">
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Company Description</label>
                        <textarea name="description" rows="5"
                            class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Tell applicants about your company..."><?= htmlspecialchars($profile['description'] ?? '') ?></textarea>
                    </div>
                </div>

                <button type="submit" class="bg-primary hover:bg-blue-600 text-white font-semibold py-3 px-8 rounded-lg transition shadow-md hover:shadow-lg">
                    <i class="fas fa-save mr-2"></i>Save Profile
                </button>
            </form>
        </div>
    </main>
</body>
</html>
