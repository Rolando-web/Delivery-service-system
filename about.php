<?php
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/uploads/favicon.svg">
    <link rel="alternate icon" href="/uploads/webicon.png" type="image/png">
    <title>About Us - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-3">
                    <div class="bg-red-600 p-2 rounded-lg">
                        <i class="fas fa-shipping-fast text-white"></i>
                    </div>
                    <span class="text-xl font-bold text-red-600"><?php echo SITE_NAME; ?></span>
                </div>
                <div class="flex items-center space-x-6">
                    <a href="index.php" class="text-gray-600 hover:text-red-600">Home</a>
                    <a href="support.php" class="text-gray-600 hover:text-red-600">Support</a>
                    <a href="auth/login.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">Login</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto px-4 py-12">
        <!-- Header -->
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-800 mb-4">About <?php echo SITE_NAME; ?></h1>
            <p class="text-xl text-gray-600">Your trusted partner for fast and reliable delivery services</p>
        </div>

        <!-- Mission & Vision -->
        <div class="grid md:grid-cols-2 gap-8 mb-12">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">
                <div class="flex items-center gap-4 mb-4">
                    <div class="bg-red-100 p-4 rounded-lg">
                        <i class="fas fa-bullseye text-red-600 text-2xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800">Our Mission</h2>
                </div>
                <p class="text-gray-600 leading-relaxed">
                    To provide fast, reliable, and affordable delivery services that connect people and businesses across the Philippines. We strive to make every delivery seamless and stress-free.
                </p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">
                <div class="flex items-center gap-4 mb-4">
                    <div class="bg-red-100 p-4 rounded-lg">
                        <i class="fas fa-eye text-red-600 text-2xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800">Our Vision</h2>
                </div>
                <p class="text-gray-600 leading-relaxed">
                    To become the leading delivery service platform in the Philippines, known for innovation, reliability, and exceptional customer service in every delivery we handle.
                </p>
            </div>
        </div>

        <!-- Company Story -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 mb-12">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Our Story</h2>
            <div class="prose max-w-none text-gray-600">
                <p class="mb-4">
                    Founded in 2024, <?php echo SITE_NAME; ?> was born from a simple idea: to make deliveries easier, faster, and more reliable for everyone. We noticed the challenges people faced with traditional delivery services and set out to create a better solution.
                </p>
                <p class="mb-4">
                    Today, we serve thousands of customers across the Philippines, handling everything from documents to packages with the same level of care and professionalism. Our team of dedicated couriers and support staff work around the clock to ensure your deliveries arrive safely and on time.
                </p>
                <p>
                    We're more than just a delivery service – we're your logistics partner, committed to making your life easier one delivery at a time.
                </p>
            </div>
        </div>

        <!-- Values -->
        <div class="mb-12">
            <h2 class="text-2xl font-bold text-gray-800 mb-8 text-center">Our Core Values</h2>
            <div class="grid md:grid-cols-3 gap-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-center">
                    <div class="bg-red-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-bolt text-red-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Speed</h3>
                    <p class="text-gray-600">We value your time and ensure fast, efficient deliveries every time.</p>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-center">
                    <div class="bg-red-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-shield-alt text-red-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Reliability</h3>
                    <p class="text-gray-600">Your packages are safe with us. We handle every delivery with care.</p>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-center">
                    <div class="bg-red-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-heart text-red-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Customer First</h3>
                    <p class="text-gray-600">Your satisfaction is our priority. We're here to serve you 24/7.</p>
                </div>
            </div>
        </div>

        <!-- Stats -->
        <div class="bg-gradient-to-r from-red-600 to-red-700 rounded-xl shadow-lg p-8 mb-12">
            <div class="grid md:grid-cols-4 gap-8 text-center text-white">
                <div>
                    <div class="text-4xl font-bold mb-2">10K+</div>
                    <div class="text-red-100">Deliveries Completed</div>
                </div>
                <div>
                    <div class="text-4xl font-bold mb-2">5K+</div>
                    <div class="text-red-100">Happy Customers</div>
                </div>
                <div>
                    <div class="text-4xl font-bold mb-2">50+</div>
                    <div class="text-red-100">Trusted Couriers</div>
                </div>
                <div>
                    <div class="text-4xl font-bold mb-2">24/7</div>
                    <div class="text-red-100">Customer Support</div>
                </div>
            </div>
        </div>

        <!-- CTA -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">Ready to Get Started?</h2>
            <p class="text-gray-600 mb-6">Join thousands of satisfied customers who trust <?php echo SITE_NAME; ?> for their delivery needs.</p>
            <a href="auth/register.php" class="inline-block bg-red-600 text-white px-8 py-3 rounded-lg hover:bg-red-700 transition font-semibold">
                <i class="fas fa-rocket mr-2"></i>Create Account
            </a>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-8 mt-12">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <div class="flex items-center justify-center space-x-3 mb-4">
                <div class="bg-red-600 p-2 rounded-lg">
                    <i class="fas fa-shipping-fast text-white"></i>
                </div>
                <span class="text-xl font-bold"><?php echo SITE_NAME; ?></span>
            </div>
            <div class="flex justify-center space-x-6 mb-4">
                <a href="index.php" class="text-gray-400 hover:text-white">Home</a>
                <a href="about.php" class="text-gray-400 hover:text-white">About</a>
                <a href="support.php" class="text-gray-400 hover:text-white">Support</a>
                <a href="terms.php" class="text-gray-400 hover:text-white">Terms</a>
            </div>
            <p class="text-gray-400 text-sm">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
