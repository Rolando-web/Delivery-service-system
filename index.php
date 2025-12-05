<?php
require_once 'config/config.php';
require_once 'config/database.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('/admin/dashboard.php');
    } else {
        redirect('/user/dashboard.php');
    }
}

$database = new Database();
$db = $database->getConnection();

// Get featured services
$query = "SELECT * FROM delivery_services WHERE status = 'available' LIMIT 6";
$stmt = $db->query($query);
$services = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/uploads/favicon.svg">
    <link rel="alternate icon" href="/uploads/webicon.png" type="image/png">
    <title><?php echo SITE_NAME; ?> - Fast & Convenient Delivery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap');
        
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, h4, h5, h6, .logo-text { font-family: 'Poppins', sans-serif; }
        
        .hero-section {
            background-image: linear-gradient(135deg, rgba(0,0,0,0.7), rgba(0,0,0,0.5)), 
                              url('https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?w=1920');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }
        
        .card-hover { transition: all 0.3s ease; }
        .card-hover:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(220,38,38,0.15); }
        
        .float-animation { animation: float 3s ease-in-out infinite; }
        @keyframes float { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-15px); } }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-md fixed w-full z-50 top-0">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <div class="flex items-center space-x-3">
                    <div class="bg-red-600 p-3 rounded-xl">
                        <i class="fas fa-shipping-fast text-white text-xl"></i>
                    </div>
                    <span class="text-2xl font-bold text-red-600"><?php echo SITE_NAME; ?></span>
                </div>
                <div class="hidden md:flex items-center space-x-6">
                    <a href="#home" class="text-gray-600 hover:text-red-600 font-medium">Home</a>
                    <a href="#services" class="text-gray-600 hover:text-red-600 font-medium">Services</a>
                    <a href="#features" class="text-gray-600 hover:text-red-600 font-medium">Features</a>
                    <a href="about.php" class="text-gray-600 hover:text-red-600 font-medium">About</a>
                    <a href="auth/login.php" class="text-red-600 font-semibold">Login</a>
                    <a href="auth/register.php" class="bg-red-600 text-white px-5 py-2 rounded-lg hover:bg-red-700 transition">Get Started</a>
                </div>
                <button id="mobile-menu-btn" class="md:hidden text-gray-600"><i class="fas fa-bars text-xl"></i></button>
            </div>
        </div>
        <div id="mobile-menu" class="hidden md:hidden bg-white border-t px-4 py-4 space-y-3">
            <a href="#home" class="block text-gray-600 hover:text-red-600">Home</a>
            <a href="#services" class="block text-gray-600 hover:text-red-600">Services</a>
            <a href="auth/login.php" class="block text-red-600 font-semibold">Login</a>
            <a href="auth/register.php" class="block bg-red-600 text-white px-4 py-2 rounded-lg text-center">Get Started</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section min-h-screen flex items-center pt-20">
        <div class="max-w-7xl mx-auto px-4 py-20">
            <div class="grid lg:grid-cols-2 gap-12 items-center">
                <div class="text-center lg:text-left">
                    <span class="inline-block bg-red-600 text-white px-4 py-1 rounded-full text-sm mb-6">��� #1 Delivery Service</span>
                    <h1 class="text-4xl md:text-6xl font-bold text-white mb-6 leading-tight">
                        Fast & Convenient<br><span class="text-red-400">Delivery Service</span>
                    </h1>
                    <p class="text-lg text-gray-300 mb-8 max-w-lg">
                        Schedule deliveries in seconds. Real-time tracking, secure payments, and 24/7 support for all your delivery needs.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                        <a href="auth/register.php" class="bg-red-600 text-white px-8 py-4 rounded-xl hover:bg-red-700 transition text-lg font-semibold shadow-lg">
                            <i class="fas fa-rocket mr-2"></i>Book Now
                        </a>
                        <a href="#services" class="bg-white/10 backdrop-blur text-white border border-white/30 px-8 py-4 rounded-xl hover:bg-white/20 transition text-lg">
                            <i class="fas fa-play-circle mr-2"></i>View Services
                        </a>
                    </div>
                    <div class="grid grid-cols-3 gap-4 mt-10">
                        <div class="bg-white/10 backdrop-blur rounded-lg p-4 text-center">
                            <p class="text-2xl font-bold text-white">500+</p>
                            <p class="text-gray-300 text-sm">Deliveries</p>
                        </div>
                        <div class="bg-white/10 backdrop-blur rounded-lg p-4 text-center">
                            <p class="text-2xl font-bold text-white">98%</p>
                            <p class="text-gray-300 text-sm">Satisfaction</p>
                        </div>
                        <div class="bg-white/10 backdrop-blur rounded-lg p-4 text-center">
                            <p class="text-2xl font-bold text-white">24/7</p>
                            <p class="text-gray-300 text-sm">Support</p>
                        </div>
                    </div>
                </div>
                <div class="hidden lg:block">
                    <div class="relative float-animation">
                        <img src="https://images.unsplash.com/photo-1566576912321-d58ddd7a6088?w=500" class="rounded-2xl shadow-2xl" alt="Delivery">
                        <div class="absolute -bottom-4 -left-4 bg-white p-4 rounded-xl shadow-lg">
                            <div class="flex items-center gap-3">
                                <div class="bg-green-100 p-2 rounded-full"><i class="fas fa-check text-green-600"></i></div>
                                <div><p class="font-semibold text-gray-800">Package Delivered!</p><p class="text-xs text-gray-500">Just now</p></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section id="features" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-14">
                <span class="bg-red-100 text-red-600 px-4 py-1 rounded-full text-sm font-medium">FEATURES</span>
                <h2 class="text-3xl md:text-4xl font-bold text-gray-800 mt-4">Why Choose <?php echo SITE_NAME; ?>?</h2>
            </div>
            <div class="grid md:grid-cols-3 gap-8">
                <?php
                $features = [
                    ['icon' => 'fa-bolt', 'title' => 'Fast Delivery', 'desc' => 'Express delivery within hours, not days'],
                    ['icon' => 'fa-shield-alt', 'title' => 'Secure & Safe', 'desc' => 'Insured packages handled with care'],
                    ['icon' => 'fa-map-marked-alt', 'title' => 'Real-Time Tracking', 'desc' => 'Track your delivery live on map'],
                    ['icon' => 'fa-tags', 'title' => 'Affordable Rates', 'desc' => 'Transparent pricing, no hidden fees'],
                    ['icon' => 'fa-headset', 'title' => '24/7 Support', 'desc' => 'Customer support always available'],
                    ['icon' => 'fa-calendar-check', 'title' => 'Flexible Schedule', 'desc' => 'Choose your preferred time slot'],
                ];
                foreach ($features as $f): ?>
                <div class="card-hover bg-gray-50 p-6 rounded-xl border border-gray-100">
                    <div class="bg-red-100 w-14 h-14 rounded-xl flex items-center justify-center mb-4">
                        <i class="fas <?php echo $f['icon']; ?> text-red-600 text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-2"><?php echo $f['title']; ?></h3>
                    <p class="text-gray-600"><?php echo $f['desc']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Services -->
    <section id="services" class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-14">
                <span class="bg-red-100 text-red-600 px-4 py-1 rounded-full text-sm font-medium">SERVICES</span>
                <h2 class="text-3xl md:text-4xl font-bold text-gray-800 mt-4">Our Delivery Options</h2>
            </div>
            <div class="grid md:grid-cols-3 gap-6">
                <?php foreach ($services as $service): ?>
                <div class="card-hover bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
                    <div class="bg-gradient-to-r from-red-600 to-red-500 p-5">
                        <i class="fas fa-truck text-white text-3xl"></i>
                        <span class="ml-2 bg-white/20 text-white text-xs px-2 py-1 rounded"><?php echo $service['service_type']; ?></span>
                    </div>
                    <div class="p-5">
                        <h3 class="text-lg font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($service['service_name']); ?></h3>
                        <p class="text-gray-600 text-sm mb-4"><?php echo htmlspecialchars($service['description']); ?></p>
                        <div class="flex justify-between items-center pt-3 border-t">
                            <span class="text-2xl font-bold text-red-600"><?php echo formatCurrency($service['price_per_window']); ?></span>
                            <span class="text-xs text-gray-500">per delivery</span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-10">
                <a href="auth/register.php" class="inline-block bg-red-600 text-white px-8 py-3 rounded-xl hover:bg-red-700 transition font-semibold">
                    <i class="fas fa-plus mr-2"></i>Book a Delivery
                </a>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="py-16 bg-red-600">
        <div class="max-w-4xl mx-auto px-4 text-center">
            <h2 class="text-3xl font-bold text-white mb-4">Ready to Get Started?</h2>
            <p class="text-red-100 mb-8">Join thousands of satisfied customers using <?php echo SITE_NAME; ?></p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="auth/register.php" class="bg-white text-red-600 px-8 py-3 rounded-xl font-semibold hover:bg-gray-100 transition">Create Account</a>
                <a href="auth/login.php" class="border-2 border-white text-white px-8 py-3 rounded-xl font-semibold hover:bg-white hover:text-red-600 transition">Login</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-gray-400 py-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid md:grid-cols-4 gap-8">
                <div>
                    <div class="flex items-center space-x-2 mb-4">
                        <div class="bg-red-600 p-2 rounded-lg"><i class="fas fa-shipping-fast text-white"></i></div>
                        <span class="text-xl font-bold text-white"><?php echo SITE_NAME; ?></span>
                    </div>
                    <p class="text-sm">Fast, reliable delivery service for all your needs.</p>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-4">Quick Links</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="#home" class="hover:text-red-400">Home</a></li>
                        <li><a href="#services" class="hover:text-red-400">Services</a></li>
                        <li><a href="about.php" class="hover:text-red-400">About Us</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-4">Support</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="support.php" class="hover:text-red-400">Help Center</a></li>
                        <li><a href="terms.php" class="hover:text-red-400">Terms & Privacy</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-4">Contact</h4>
                    <ul class="space-y-2 text-sm">
                        <li><i class="fas fa-envelope mr-2 text-red-500"></i>support@pikigo.com</li>
                        <li><i class="fas fa-phone mr-2 text-red-500"></i>+63 912 345 6789</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800 mt-10 pt-6 text-center text-sm">
                <p>&copy; 2025 <?php echo SITE_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        document.getElementById('mobile-menu-btn').addEventListener('click', function() {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        });
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) target.scrollIntoView({ behavior: 'smooth' });
            });
        });
    </script>
</body>
</html>
