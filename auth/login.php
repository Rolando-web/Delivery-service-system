<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (isLoggedIn()) {
    if (isAdmin()) { redirect('/admin/dashboard.php'); }
    else { redirect('/user/dashboard.php'); }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    $errors = [];
    
    if (empty($email) || empty($password)) {
        $errors[] = "Email and password are required";
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            $query = "SELECT id, name, email, password, role FROM users WHERE email = :email";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $user = $stmt->fetch();
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    if ($remember) { setcookie('user_email', $email, time() + (86400 * 30), '/'); }
                    setFlashMessage('success', 'Welcome back, ' . $user['name'] . '!');
                    if ($user['role'] === 'admin') { redirect('/admin/dashboard.php'); }
                    else { redirect('/user/dashboard.php'); }
                } else { $errors[] = "Invalid email or password"; }
            } else { $errors[] = "Invalid email or password"; }
        } catch (PDOException $e) { error_log($e->getMessage()); $errors[] = "An error occurred."; }
    }
}
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="min-h-screen flex">
    <!-- Left Side - Image -->
    <div class="hidden lg:flex lg:w-1/2 relative">
        <img src="https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?w=1200" 
             class="absolute inset-0 w-full h-full object-cover" alt="Delivery">
        <div class="absolute inset-0 bg-gradient-to-br from-red-600/80 to-red-900/90"></div>
        <div class="relative z-10 flex flex-col justify-center p-12 text-white">
            <div class="flex items-center space-x-3 mb-8">
                <div class="bg-white/20 backdrop-blur p-3 rounded-xl">
                    <i class="fas fa-shipping-fast text-2xl"></i>
                </div>
                <span class="text-3xl font-bold"><?php echo SITE_NAME; ?></span>
            </div>
            <h1 class="text-4xl font-bold mb-4">Welcome Back!</h1>
            <p class="text-red-100 text-lg mb-8">Login to manage your deliveries, track packages, and access your dashboard.</p>
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <div class="bg-white/20 p-2 rounded-lg"><i class="fas fa-truck"></i></div>
                    <span>Real-time package tracking</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="bg-white/20 p-2 rounded-lg"><i class="fas fa-clock"></i></div>
                    <span>24/7 customer support</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="bg-white/20 p-2 rounded-lg"><i class="fas fa-shield-alt"></i></div>
                    <span>Secure & insured deliveries</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Side - Form -->
    <div class="w-full lg:w-1/2 flex items-center justify-center p-8 bg-gray-50">
        <div class="w-full max-w-md">
            <!-- Mobile Logo -->
            <div class="lg:hidden flex items-center justify-center space-x-3 mb-8">
                <div class="bg-red-600 p-3 rounded-xl">
                    <i class="fas fa-shipping-fast text-white text-xl"></i>
                </div>
                <span class="text-2xl font-bold text-red-600"><?php echo SITE_NAME; ?></span>
            </div>

            <div class="bg-white rounded-2xl shadow-xl p-8">
                <div class="text-center mb-8">
                    <h2 class="text-2xl font-bold text-gray-800">Sign In</h2>
                    <p class="text-gray-500 mt-1">Access your account</p>
                </div>

                <?php if ($flash && $flash['type'] === 'success'): ?>
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
                    <i class="fas fa-check-circle mr-2"></i><?php echo $flash['message']; ?>
                </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <?php foreach ($errors as $error): ?>
                        <p><i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                                    <i class="fas fa-envelope"></i>
                                </span>
                                <input type="email" name="email" required
                                    class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent transition"
                                    placeholder="your@email.com"
                                    value="<?php echo htmlspecialchars($_COOKIE['user_email'] ?? $_POST['email'] ?? ''); ?>">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input type="password" name="password" required
                                    class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent transition"
                                    placeholder="••••••••">
                            </div>
                        </div>

                        <div class="flex items-center justify-between">
                            <label class="flex items-center">
                                <input type="checkbox" name="remember" class="w-4 h-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                                <span class="ml-2 text-sm text-gray-600">Remember me</span>
                            </label>
                            <a href="forgot-password.php" class="text-sm text-red-600 hover:text-red-700 font-medium">Forgot Password?</a>
                        </div>

                        <button type="submit" class="w-full bg-red-600 text-white py-3 rounded-xl font-semibold hover:bg-red-700 transition shadow-lg shadow-red-200">
                            <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                        </button>
                    </div>
                </form>

                <div class="mt-6 text-center">
                    <p class="text-gray-600">Don't have an account? 
                        <a href="register.php" class="text-red-600 font-semibold hover:text-red-700">Sign Up</a>
                    </p>
                </div>
            </div>

            <div class="mt-6 text-center">
                <a href="../index.php" class="text-gray-500 hover:text-red-600 text-sm">
                    <i class="fas fa-arrow-left mr-1"></i>Back to Home
                </a>
            </div>
        </div>
    </div>
</body>
</html>
