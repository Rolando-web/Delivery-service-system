<?php
require_once '../config/config.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $errors = [];
    
    if (empty($name)) { $errors[] = "Name is required"; }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = "Valid email is required"; }
    if (empty($password) || strlen($password) < 6) { $errors[] = "Password must be at least 6 characters"; }
    
    if (empty($errors)) {
        try {
            $database = new Database();
            $db = $database->getConnection();
            $query = "SELECT id FROM users WHERE email = :email";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) { $errors[] = "Email already registered"; }
            else {
                $query = "INSERT INTO users (name, email, password, phone, role) VALUES (:name, :email, :password, :phone, 'user')";
                $stmt = $db->prepare($query);
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':password', $hashed);
                $stmt->bindParam(':phone', $phone);
                if ($stmt->execute()) {
                    setFlashMessage('success', 'Registration successful! Please login.');
                    redirect('/auth/login.php');
                } else { $errors[] = "Registration failed."; }
            }
        } catch (PDOException $e) { error_log($e->getMessage()); $errors[] = "An error occurred."; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Register - <?php echo SITE_NAME; ?></title>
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
        <img src="https://images.unsplash.com/photo-1566576912321-d58ddd7a6088?w=1200" 
             class="absolute inset-0 w-full h-full object-cover" alt="Delivery">
        <div class="absolute inset-0 bg-gradient-to-br from-red-600/80 to-red-900/90"></div>
        <div class="relative z-10 flex flex-col justify-center p-12 text-white">
            <div class="flex items-center space-x-3 mb-8">
                <div class="bg-white/20 backdrop-blur p-3 rounded-xl">
                    <i class="fas fa-shipping-fast text-2xl"></i>
                </div>
                <span class="text-3xl font-bold"><?php echo SITE_NAME; ?></span>
            </div>
            <h1 class="text-4xl font-bold mb-4">Join <?php echo SITE_NAME; ?> Today!</h1>
            <p class="text-red-100 text-lg mb-8">Create your account and start booking deliveries in minutes.</p>
            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <div class="bg-white/20 p-2 rounded-lg"><i class="fas fa-box"></i></div>
                    <span>Book deliveries instantly</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="bg-white/20 p-2 rounded-lg"><i class="fas fa-map-marker-alt"></i></div>
                    <span>Track packages in real-time</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="bg-white/20 p-2 rounded-lg"><i class="fas fa-wallet"></i></div>
                    <span>Multiple payment options</span>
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
                <div class="text-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">Create Account</h2>
                    <p class="text-gray-500 mt-1">Start your delivery journey</p>
                </div>

                <?php if (!empty($errors)): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <?php foreach ($errors as $error): ?>
                        <p><i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"><i class="fas fa-user"></i></span>
                                <input type="text" name="name" required
                                    class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                                    placeholder="John Doe" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"><i class="fas fa-envelope"></i></span>
                                <input type="email" name="email" required
                                    class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                                    placeholder="you@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"><i class="fas fa-phone"></i></span>
                                <input type="tel" name="phone"
                                    class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                                    placeholder="+63 9XX XXX XXXX" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"><i class="fas fa-lock"></i></span>
                                <input type="password" name="password" required minlength="6"
                                    class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                                    placeholder="••••••••">
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
                        </div>

                        <button type="submit" class="w-full bg-red-600 text-white py-3 rounded-xl font-semibold hover:bg-red-700 transition shadow-lg shadow-red-200">
                            <i class="fas fa-user-plus mr-2"></i>Create Account
                        </button>
                    </div>
                </form>

                <div class="mt-6 text-center">
                    <p class="text-gray-600">Already have an account? 
                        <a href="login.php" class="text-red-600 font-semibold hover:text-red-700">Sign In</a>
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
