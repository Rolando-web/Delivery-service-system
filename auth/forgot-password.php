<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (isLoggedIn()) { redirect(isAdmin() ? '/admin/dashboard.php' : '/user/dashboard.php'); }

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    
    if (empty($email)) { $errors[] = "Email is required"; }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = "Invalid email format"; }
    
    if (empty($errors)) {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT id, name FROM users WHERE email = :email";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            // In production, send reset email here
            $success = true;
        } else {
            // Don't reveal if email exists or not for security
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Reset Password - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-white min-h-screen">
    <div class="min-h-screen flex">
        <!-- Left Side - Image -->
        <div class="hidden lg:flex lg:w-1/2 relative bg-cover bg-center" style="background-image: url('https://images.unsplash.com/photo-1580674285054-bed31e145f59?ixlib=rb-4.0.3&auto=format&fit=crop&w=1470&q=80');">
            <div class="absolute inset-0 bg-gradient-to-br from-red-600/90 to-red-800/90"></div>
            <div class="relative z-10 flex flex-col justify-center items-center w-full px-12 text-white text-center">
                <i class="fas fa-truck text-6xl mb-6"></i>
                <h1 class="text-4xl font-bold mb-4"><?php echo SITE_NAME; ?></h1>
                <p class="text-xl text-red-100 mb-8">Fast & Reliable Delivery</p>
                <div class="space-y-4 max-w-md">
                    <div class="flex items-center gap-4 text-left bg-white/10 rounded-lg p-4 backdrop-blur-sm">
                        <i class="fas fa-shield-alt text-2xl"></i>
                        <div>
                            <h3 class="font-semibold">Secure Account Recovery</h3>
                            <p class="text-red-100 text-sm">We'll send you instructions to reset your password</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4 text-left bg-white/10 rounded-lg p-4 backdrop-blur-sm">
                        <i class="fas fa-headset text-2xl"></i>
                        <div>
                            <h3 class="font-semibold">24/7 Support</h3>
                            <p class="text-red-100 text-sm">Our team is here to help you anytime</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Form -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-8">
            <div class="w-full max-w-md">
                <!-- Mobile Logo -->
                <div class="lg:hidden text-center mb-8">
                    <div class="inline-flex items-center gap-2 text-red-600">
                        <i class="fas fa-truck text-3xl"></i>
                        <span class="text-2xl font-bold"><?php echo SITE_NAME; ?></span>
                    </div>
                </div>

                <div class="text-center mb-8">
                    <div class="bg-red-50 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-lock text-red-600 text-2xl"></i>
                    </div>
                    <h2 class="text-3xl font-bold text-gray-800">Forgot Password?</h2>
                    <p class="text-gray-500 mt-2">No worries, we'll send you reset instructions</p>
                </div>

                <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 rounded-lg p-6 text-center">
                    <div class="bg-green-100 w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-check text-green-600 text-xl"></i>
                    </div>
                    <h3 class="font-semibold text-green-800 mb-2">Check Your Email</h3>
                    <p class="text-green-700 text-sm mb-4">If an account exists with that email, we've sent password reset instructions.</p>
                    <a href="login.php" class="inline-block text-red-600 hover:text-red-700 font-medium">
                        <i class="fas fa-arrow-left mr-1"></i>Back to Login
                    </a>
                </div>
                <?php else: ?>

                <?php if (!empty($errors)): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <?php foreach ($errors as $error): ?><p class="text-sm"><?php echo $error; ?></p><?php endforeach; ?>
                </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <input type="email" name="email" required
                                class="w-full pl-12 pr-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent transition"
                                placeholder="Enter your email">
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-red-600 text-white py-3 rounded-lg hover:bg-red-700 transition font-semibold shadow-lg shadow-red-600/30">
                        <i class="fas fa-paper-plane mr-2"></i>Send Reset Link
                    </button>
                </form>

                <p class="text-center mt-8 text-gray-500">
                    Remember your password? 
                    <a href="login.php" class="text-red-600 hover:text-red-700 font-medium">Back to Login</a>
                </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
