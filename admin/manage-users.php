<?php
require_once 'auth_check.php';

$success = '';
$error = '';

// Handle add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $error = 'All fields are required.';
    } elseif (!in_array($role, ['admin', 'applicant', 'business_owner'])) {
        $error = 'Invalid role selected.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        // Check if email exists
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
        if (mysqli_num_rows($check) > 0) {
            $error = 'Email already registered.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $query = "INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$hashed_password', '$role')";

            if (mysqli_query($conn, $query)) {
                $user_id = mysqli_insert_id($conn);

                // Create profile based on role
                if ($role === 'applicant') {
                    mysqli_query($conn, "INSERT INTO applicant_profiles (user_id) VALUES ($user_id)");
                } elseif ($role === 'business_owner') {
                    $company_name = mysqli_real_escape_string($conn, trim($_POST['company_name'] ?? $name . "'s Company"));
                    mysqli_query($conn, "INSERT INTO business_profiles (user_id, company_name) VALUES ($user_id, '$company_name')");
                }

                $success = ucfirst(str_replace('_', ' ', $role)) . ' account created successfully!';
            } else {
                $error = 'Failed to create user. Please try again.';
            }
        }
    }
}

// Handle status toggle
if (isset($_GET['toggle_status']) && isset($_GET['uid'])) {
    $uid = (int)$_GET['uid'];
    $new_status = $_GET['toggle_status'] === 'active' ? 'inactive' : 'active';
    if ($uid != $_SESSION['user_id']) { // Don't allow admin to deactivate themselves
        mysqli_query($conn, "UPDATE users SET status = '$new_status' WHERE id = $uid");
        $success = 'User status updated successfully.';
    } else {
        $error = 'You cannot change your own status.';
    }
}

// Handle user deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    if ($del_id != $_SESSION['user_id']) {
        mysqli_query($conn, "DELETE FROM users WHERE id = $del_id");
        $success = 'User deleted successfully.';
    } else {
        $error = 'You cannot delete your own account.';
    }
}

// Search & filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$role_filter = isset($_GET['role']) ? mysqli_real_escape_string($conn, $_GET['role']) : '';

$where = "1=1";
if ($search) {
    $where .= " AND (u.name LIKE '%$search%' OR u.email LIKE '%$search%')";
}
if ($role_filter) {
    $where .= " AND u.role = '$role_filter'";
}

$q = "SELECT u.*, 
    CASE WHEN u.role = 'business_owner' THEN (SELECT company_name FROM business_profiles WHERE user_id = u.id) ELSE NULL END as company_name
    FROM users u WHERE $where ORDER BY u.created_at DESC";
$result = mysqli_query($conn, $q);
$users = [];
while ($row = mysqli_fetch_assoc($result)) {
    $users[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin</title>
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
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Manage Users</h1>
                    <p class="text-gray-500 mt-1">View and manage all system users</p>
                </div>
                <button onclick="document.getElementById('addUserModal').classList.remove('hidden')" 
                    class="bg-accent hover:bg-emerald-600 text-white font-medium py-2.5 px-5 rounded-lg transition shadow-sm">
                    <i class="fas fa-user-plus mr-2"></i>Add User
                </button>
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

            <!-- Search / Filter -->
            <form method="GET" class="bg-white rounded-2xl shadow-sm p-4 mb-6">
                <div class="flex flex-col md:flex-row gap-3">
                    <div class="flex-1 relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                            class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Search by name or email...">
                    </div>
                    <select name="role" class="px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition">
                        <option value="">All Roles</option>
                        <option value="admin" <?= $role_filter === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="applicant" <?= $role_filter === 'applicant' ? 'selected' : '' ?>>Applicant</option>
                        <option value="business_owner" <?= $role_filter === 'business_owner' ? 'selected' : '' ?>>Business Owner</option>
                    </select>
                    <button type="submit" class="bg-primary hover:bg-blue-600 text-white px-6 py-2.5 rounded-lg transition font-medium">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </form>

            <p class="text-sm text-gray-500 mb-4"><?= count($users) ?> user(s) found</p>

            <!-- Users Table -->
            <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-6 py-3 text-left font-medium">User</th>
                                <th class="px-6 py-3 text-left font-medium">Email</th>
                                <th class="px-6 py-3 text-left font-medium">Role</th>
                                <th class="px-6 py-3 text-left font-medium">Status</th>
                                <th class="px-6 py-3 text-left font-medium">Joined</th>
                                <th class="px-6 py-3 text-center font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                                        <i class="fas fa-users text-4xl mb-3"></i>
                                        <p>No users found</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 bg-blue-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-<?= $user['role'] === 'business_owner' ? 'building' : ($user['role'] === 'admin' ? 'shield-alt' : 'user') ?> text-primary text-xs"></i>
                                            </div>
                                            <div>
                                                <p class="font-medium text-gray-800"><?= htmlspecialchars($user['name']) ?></p>
                                                <?php if ($user['company_name']): ?>
                                                    <p class="text-xs text-gray-500"><?= htmlspecialchars($user['company_name']) ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($user['email']) ?></td>
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium
                                            <?php
                                            switch($user['role']) {
                                                case 'admin': echo 'bg-red-100 text-red-700'; break;
                                                case 'business_owner': echo 'bg-blue-100 text-blue-700'; break;
                                                default: echo 'bg-green-100 text-green-700'; break;
                                            }
                                            ?>">
                                            <?= ucfirst(str_replace('_', ' ', $user['role'])) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-medium <?= $user['status'] === 'active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                            <?= ucfirst($user['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-500"><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                                    <td class="px-6 py-4 text-center">
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <a href="?toggle_status=<?= $user['status'] ?>&uid=<?= $user['id'] ?>" 
                                                class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-medium <?= $user['status'] === 'active' ? 'bg-yellow-100 text-yellow-700 hover:bg-yellow-200' : 'bg-green-100 text-green-700 hover:bg-green-200' ?> transition mr-1"
                                                title="<?= $user['status'] === 'active' ? 'Deactivate' : 'Activate' ?>">
                                                <i class="fas fa-<?= $user['status'] === 'active' ? 'ban' : 'check' ?> mr-1"></i>
                                                <?= $user['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                            </a>
                                            <a href="?delete=<?= $user['id'] ?>" 
                                                onclick="return confirm('Are you sure you want to delete this user? This cannot be undone.')"
                                                class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-medium bg-red-100 text-red-700 hover:bg-red-200 transition">
                                                <i class="fas fa-trash mr-1"></i>Delete
                                            </a>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400">Current user</span>
                                        <?php endif; ?>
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

    <!-- Add User Modal -->
    <div id="addUserModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-800"><i class="fas fa-user-plus text-primary mr-2"></i>Add New User</h2>
                <button onclick="document.getElementById('addUserModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 transition">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form method="POST" class="p-6">
                <input type="hidden" name="add_user" value="1">

                <!-- Role Selection -->
                <div class="mb-5">
                    <label class="block text-sm font-medium text-gray-700 mb-3">Role <span class="text-red-500">*</span></label>
                    <div class="grid grid-cols-3 gap-3">
                        <label class="relative cursor-pointer">
                            <input type="radio" name="role" value="applicant" class="peer sr-only" required checked>
                            <div class="border-2 border-gray-200 rounded-xl p-3 text-center peer-checked:border-primary peer-checked:bg-blue-50 transition">
                                <i class="fas fa-user text-xl text-gray-400 peer-checked:text-primary mb-1"></i>
                                <p class="text-xs font-medium text-gray-700">Applicant</p>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="role" value="business_owner" class="peer sr-only">
                            <div class="border-2 border-gray-200 rounded-xl p-3 text-center peer-checked:border-primary peer-checked:bg-blue-50 transition">
                                <i class="fas fa-building text-xl text-gray-400 peer-checked:text-primary mb-1"></i>
                                <p class="text-xs font-medium text-gray-700">Business</p>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="role" value="admin" class="peer sr-only">
                            <div class="border-2 border-gray-200 rounded-xl p-3 text-center peer-checked:border-primary peer-checked:bg-blue-50 transition">
                                <i class="fas fa-shield-alt text-xl text-gray-400 peer-checked:text-primary mb-1"></i>
                                <p class="text-xs font-medium text-gray-700">Admin</p>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Full Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required
                        class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                        placeholder="Enter full name">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email <span class="text-red-500">*</span></label>
                    <input type="email" name="email" required
                        class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                        placeholder="Enter email address">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Password <span class="text-red-500">*</span></label>
                    <input type="password" name="password" required minlength="6"
                        class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                        placeholder="Minimum 6 characters">
                </div>

                <!-- Company Name (shown only for business owners) -->
                <div class="mb-4 hidden" id="companyField">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Company Name <span class="text-red-500">*</span></label>
                    <input type="text" name="company_name"
                        class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                        placeholder="Enter company name">
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit"
                        class="flex-1 bg-accent hover:bg-emerald-600 text-white font-semibold py-3 rounded-lg transition shadow-md hover:shadow-lg">
                        <i class="fas fa-user-plus mr-2"></i>Create User
                    </button>
                    <button type="button" onclick="document.getElementById('addUserModal').classList.add('hidden')"
                        class="px-6 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg transition">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Show/hide company name field based on role selection
        const roleInputs = document.querySelectorAll('input[name="role"]');
        const companyField = document.getElementById('companyField');
        
        roleInputs.forEach(input => {
            input.addEventListener('change', function() {
                if (this.value === 'business_owner') {
                    companyField.classList.remove('hidden');
                    companyField.querySelector('input').required = true;
                } else {
                    companyField.classList.add('hidden');
                    companyField.querySelector('input').required = false;
                }
            });
        });

        // Auto-open modal if there was an error from form submission
        <?php if ($error && isset($_POST['add_user'])): ?>
            document.getElementById('addUserModal').classList.remove('hidden');
        <?php endif; ?>
    </script>
</body>
</html>
