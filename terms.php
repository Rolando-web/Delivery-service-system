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
    <title>Terms & Privacy Policy - <?php echo SITE_NAME; ?></title>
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
                    <a href="about.php" class="text-gray-600 hover:text-red-600">About</a>
                    <a href="support.php" class="text-gray-600 hover:text-red-600">Support</a>
                    <a href="auth/login.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">Login</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-5xl mx-auto px-4 py-12">
        <!-- Header -->
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-800 mb-4">Terms & Privacy Policy</h1>
            <p class="text-gray-600">Last updated: December 4, 2025</p>
        </div>

        <!-- Tab Navigation -->
        <div class="flex justify-center gap-4 mb-8">
            <button onclick="showTab('terms')" id="terms-tab" class="px-6 py-3 rounded-lg font-semibold bg-red-600 text-white">
                Terms of Service
            </button>
            <button onclick="showTab('privacy')" id="privacy-tab" class="px-6 py-3 rounded-lg font-semibold bg-gray-200 text-gray-700 hover:bg-gray-300">
                Privacy Policy
            </button>
        </div>

        <!-- Terms of Service -->
        <div id="terms-content" class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Terms of Service</h2>
            
            <div class="prose max-w-none text-gray-600 space-y-6">
                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">1. Acceptance of Terms</h3>
                    <p>By accessing and using <?php echo SITE_NAME; ?> services, you accept and agree to be bound by the terms and provision of this agreement. If you do not agree to abide by the above, please do not use this service.</p>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">2. Service Description</h3>
                    <p><?php echo SITE_NAME; ?> provides delivery and logistics services connecting customers with professional couriers. We facilitate the booking, tracking, and payment processing for delivery services.</p>
                    <ul class="list-disc pl-6 mt-2 space-y-1">
                        <li>Express, Standard, and Economy delivery options</li>
                        <li>Real-time tracking and notifications</li>
                        <li>Secure payment processing</li>
                        <li>Customer support</li>
                    </ul>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">3. User Responsibilities</h3>
                    <p>You agree to:</p>
                    <ul class="list-disc pl-6 mt-2 space-y-1">
                        <li>Provide accurate and complete information when booking deliveries</li>
                        <li>Ensure packages comply with prohibited items list</li>
                        <li>Be available at pickup/delivery locations during scheduled windows</li>
                        <li>Pay all applicable fees and charges</li>
                        <li>Not use the service for illegal purposes</li>
                        <li>Maintain the security of your account credentials</li>
                    </ul>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">4. Prohibited Items</h3>
                    <p>The following items cannot be transported through our service:</p>
                    <ul class="list-disc pl-6 mt-2 space-y-1">
                        <li>Illegal drugs, weapons, or contraband</li>
                        <li>Hazardous materials or explosives</li>
                        <li>Perishable goods without proper packaging</li>
                        <li>Live animals</li>
                        <li>Stolen property or items violating intellectual property rights</li>
                        <li>Items exceeding size/weight restrictions without prior approval</li>
                    </ul>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">5. Pricing and Payment</h3>
                    <p>All prices are displayed in Philippine Peso (PHP). Payment is required after booking approval. We accept Cash on Delivery, GCash, and PayMaya. Prices may change without notice. You are responsible for any bank or transaction fees.</p>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">6. Cancellation and Refunds</h3>
                    <p>You may cancel bookings before courier dispatch. Cancellations after dispatch may incur fees. Refunds are processed within 7-14 business days. We reserve the right to refuse service or cancel bookings at our discretion.</p>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">7. Liability and Insurance</h3>
                    <p>Basic insurance is included. We are not liable for damages due to improper packaging, prohibited items, force majeure, or acts beyond our control. Maximum liability is limited to the declared package value or PHP 5,000, whichever is lower.</p>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">8. Dispute Resolution</h3>
                    <p>Any disputes shall be resolved through good-faith negotiation. If unresolved, disputes will be subject to the jurisdiction of Philippine courts.</p>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">9. Changes to Terms</h3>
                    <p>We reserve the right to modify these terms at any time. Continued use of the service after changes constitutes acceptance of the modified terms.</p>
                </section>
            </div>
        </div>

        <!-- Privacy Policy -->
        <div id="privacy-content" class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 hidden">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Privacy Policy</h2>
            
            <div class="prose max-w-none text-gray-600 space-y-6">
                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">1. Information We Collect</h3>
                    <p>We collect information you provide directly to us:</p>
                    <ul class="list-disc pl-6 mt-2 space-y-1">
                        <li><strong>Account Information:</strong> Name, email, phone number, password</li>
                        <li><strong>Delivery Information:</strong> Pickup and delivery addresses, package details</li>
                        <li><strong>Payment Information:</strong> Payment method, transaction IDs (we do not store full credit card numbers)</li>
                        <li><strong>Usage Data:</strong> Service usage, preferences, feedback</li>
                        <li><strong>Technical Data:</strong> IP address, browser type, device information</li>
                    </ul>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">2. How We Use Your Information</h3>
                    <p>We use collected information to:</p>
                    <ul class="list-disc pl-6 mt-2 space-y-1">
                        <li>Provide, maintain, and improve our services</li>
                        <li>Process and complete deliveries</li>
                        <li>Send booking confirmations, updates, and notifications</li>
                        <li>Process payments and prevent fraud</li>
                        <li>Respond to your requests and provide customer support</li>
                        <li>Analyze usage patterns and improve user experience</li>
                        <li>Comply with legal obligations</li>
                    </ul>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">3. Information Sharing</h3>
                    <p>We share your information only in these circumstances:</p>
                    <ul class="list-disc pl-6 mt-2 space-y-1">
                        <li><strong>Couriers:</strong> We share necessary delivery information with assigned couriers</li>
                        <li><strong>Service Providers:</strong> Payment processors, hosting services, analytics providers</li>
                        <li><strong>Legal Requirements:</strong> When required by law or to protect rights and safety</li>
                        <li><strong>Business Transfers:</strong> In case of merger, acquisition, or asset sale</li>
                    </ul>
                    <p class="mt-2">We do NOT sell your personal information to third parties.</p>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">4. Data Security</h3>
                    <p>We implement security measures to protect your information:</p>
                    <ul class="list-disc pl-6 mt-2 space-y-1">
                        <li>Encrypted data transmission (HTTPS/SSL)</li>
                        <li>Password hashing and secure authentication</li>
                        <li>Regular security audits and updates</li>
                        <li>Restricted access to personal data</li>
                        <li>Secure database storage</li>
                    </ul>
                    <p class="mt-2">However, no method of transmission over the Internet is 100% secure. We cannot guarantee absolute security.</p>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">5. Your Rights</h3>
                    <p>You have the right to:</p>
                    <ul class="list-disc pl-6 mt-2 space-y-1">
                        <li><strong>Access:</strong> Request a copy of your personal data</li>
                        <li><strong>Correction:</strong> Update or correct inaccurate information</li>
                        <li><strong>Deletion:</strong> Request deletion of your account and data</li>
                        <li><strong>Objection:</strong> Object to certain data processing</li>
                        <li><strong>Portability:</strong> Request your data in a portable format</li>
                    </ul>
                    <p class="mt-2">To exercise these rights, contact us at support@pixigo.com</p>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">6. Cookies and Tracking</h3>
                    <p>We use cookies and similar technologies to:</p>
                    <ul class="list-disc pl-6 mt-2 space-y-1">
                        <li>Maintain your login session</li>
                        <li>Remember your preferences</li>
                        <li>Analyze site usage and performance</li>
                        <li>Provide personalized experience</li>
                    </ul>
                    <p class="mt-2">You can control cookies through your browser settings.</p>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">7. Data Retention</h3>
                    <p>We retain your information for as long as your account is active or as needed to provide services. After account deletion, we may retain certain data for legal compliance, dispute resolution, and fraud prevention.</p>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">8. Children's Privacy</h3>
                    <p>Our services are not directed to individuals under 18. We do not knowingly collect personal information from children. If we learn we have collected information from a child, we will delete it promptly.</p>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">9. Changes to Privacy Policy</h3>
                    <p>We may update this Privacy Policy from time to time. We will notify you of significant changes via email or prominent notice on our website. Continued use after changes indicates acceptance.</p>
                </section>

                <section>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">10. Contact Us</h3>
                    <p>For privacy-related questions or concerns:</p>
                    <ul class="list-none mt-2 space-y-1">
                        <li><strong>Email:</strong> support@pixigo.com</li>
                        <li><strong>Phone:</strong> +63 912 345 6789</li>
                        <li><strong>Address:</strong> Metro Manila, Philippines</li>
                    </ul>
                </section>
            </div>
        </div>

        <!-- Contact CTA -->
        <div class="mt-8 bg-red-50 border border-red-200 rounded-xl p-6 text-center">
            <p class="text-gray-700 mb-4">
                <i class="fas fa-info-circle text-red-600 mr-2"></i>
                Have questions about our terms or privacy practices?
            </p>
            <a href="support.php" class="inline-block bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 transition font-semibold">
                Contact Support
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

    <script>
        function showTab(tab) {
            const termsContent = document.getElementById('terms-content');
            const privacyContent = document.getElementById('privacy-content');
            const termsTab = document.getElementById('terms-tab');
            const privacyTab = document.getElementById('privacy-tab');

            if (tab === 'terms') {
                termsContent.classList.remove('hidden');
                privacyContent.classList.add('hidden');
                termsTab.classList.add('bg-red-600', 'text-white');
                termsTab.classList.remove('bg-gray-200', 'text-gray-700');
                privacyTab.classList.add('bg-gray-200', 'text-gray-700');
                privacyTab.classList.remove('bg-red-600', 'text-white');
            } else {
                privacyContent.classList.remove('hidden');
                termsContent.classList.add('hidden');
                privacyTab.classList.add('bg-red-600', 'text-white');
                privacyTab.classList.remove('bg-gray-200', 'text-gray-700');
                termsTab.classList.add('bg-gray-200', 'text-gray-700');
                termsTab.classList.remove('bg-red-600', 'text-white');
            }
        }
    </script>
</body>
</html>
