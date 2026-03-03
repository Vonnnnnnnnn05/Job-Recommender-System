<?php
session_start();
require_once 'conn.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];

    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $error = 'All fields are required.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif (!in_array($role, ['applicant', 'business_owner'])) {
        $error = 'Invalid role selected.';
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
                
                $success = 'Registration successful! You can now sign in.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - RecoSystem</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#2F80ED',
                        secondary: '#E5E7EB',
                        accent: '#10B981',
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-secondary min-h-screen flex items-center justify-center py-8">
    <div class="w-full max-w-md">
        <!-- Logo / Brand -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-primary rounded-2xl mb-4">
                <i class="fas fa-briefcase text-white text-2xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800">RecoSystem</h1>
            <p class="text-gray-500 mt-1">Create your account</p>
        </div>

        <!-- Register Card -->
        <div class="bg-white rounded-2xl shadow-lg p-8">
            <h2 class="text-xl font-semibold text-gray-800 mb-6">Register</h2>

            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg mb-4 text-sm">
                    <i class="fas fa-exclamation-circle mr-2"></i><?= $error ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg mb-4 text-sm">
                    <i class="fas fa-check-circle mr-2"></i><?= $success ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="registerForm">
                <!-- Role Selection -->
                <div class="mb-5">
                    <label class="block text-sm font-medium text-gray-700 mb-3">I am a:</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="relative cursor-pointer">
                            <input type="radio" name="role" value="applicant" class="peer sr-only" required 
                                <?= (isset($_POST['role']) && $_POST['role'] === 'applicant') ? 'checked' : '' ?>>
                            <div class="border-2 border-gray-200 rounded-xl p-4 text-center peer-checked:border-primary peer-checked:bg-blue-50 transition">
                                <i class="fas fa-user text-2xl text-gray-400 peer-checked:text-primary mb-2"></i>
                                <p class="text-sm font-medium text-gray-700">Job Applicant</p>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="role" value="business_owner" class="peer sr-only"
                                <?= (isset($_POST['role']) && $_POST['role'] === 'business_owner') ? 'checked' : '' ?>>
                            <div class="border-2 border-gray-200 rounded-xl p-4 text-center peer-checked:border-primary peer-checked:bg-blue-50 transition">
                                <i class="fas fa-building text-2xl text-gray-400 peer-checked:text-primary mb-2"></i>
                                <p class="text-sm font-medium text-gray-700">Business Owner</p>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-user"></i>
                        </span>
                        <input type="text" name="name" required
                            value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                            class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Enter your full name">
                    </div>
                </div>

                <!-- Company Name (shown only for business owners) -->
                <div class="mb-4 hidden" id="companyField">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Company Name</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-building"></i>
                        </span>
                        <input type="text" name="company_name"
                            value="<?= htmlspecialchars($_POST['company_name'] ?? '') ?>"
                            class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Enter your company name">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" name="email" required
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                            class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Enter your email">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" name="password" required minlength="6"
                            class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Minimum 6 characters">
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Confirm Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" name="confirm_password" required
                            class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition"
                            placeholder="Re-enter your password">
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-accent hover:bg-emerald-600 text-white font-semibold py-3 rounded-lg transition duration-200 shadow-md hover:shadow-lg">
                    <i class="fas fa-user-plus mr-2"></i>Create Account
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-gray-500 text-sm">Already have an account?
                    <a href="index.php" class="text-primary hover:text-blue-600 font-medium">Sign in</a>
                </p>
            </div>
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

        // Check initial state
        const checked = document.querySelector('input[name="role"]:checked');
        if (checked && checked.value === 'business_owner') {
            companyField.classList.remove('hidden');
        }
    </script>
</body>
</html>
