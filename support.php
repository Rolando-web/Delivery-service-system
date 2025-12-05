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
    <title>Support & FAQ - <?php echo SITE_NAME; ?></title>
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
                    <a href="auth/login.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">Login</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto px-4 py-12">
        <!-- Header -->
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-800 mb-4">Support & FAQ</h1>
            <p class="text-xl text-gray-600">Find answers to commonly asked questions</p>
        </div>

        <!-- Contact Cards -->
        <div class="grid md:grid-cols-3 gap-6 mb-12">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-center">
                <div class="bg-red-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-phone text-red-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-800 mb-2">Call Us</h3>
                <p class="text-gray-600 mb-2">24/7 Customer Support</p>
                <p class="text-red-600 font-semibold">+63 912 345 6789</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-center">
                <div class="bg-red-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-envelope text-red-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-800 mb-2">Email Us</h3>
                <p class="text-gray-600 mb-2">Response within 24 hours</p>
                <p class="text-red-600 font-semibold">support@pixigo.com</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-center">
                <div class="bg-red-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-comments text-red-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-800 mb-2">Live Chat</h3>
                <p class="text-gray-600 mb-2">Chat with our team</p>
                <p class="text-red-600 font-semibold">Available 9AM-9PM</p>
            </div>
        </div>

        <!-- FAQ Section -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-8">Frequently Asked Questions</h2>
            
            <div class="space-y-6">
                <!-- General -->
                <div>
                    <h3 class="text-xl font-bold text-red-600 mb-4"><i class="fas fa-question-circle mr-2"></i>General Questions</h3>
                    
                    <div class="space-y-4">
                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">How do I book a delivery?</h4>
                            <p class="text-gray-600">Create an account, browse our services, select your preferred delivery type, fill in the pickup and delivery details, and submit your booking. You'll receive instant confirmation.</p>
                        </div>

                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">What areas do you serve?</h4>
                            <p class="text-gray-600">We currently serve Metro Manila and nearby provinces. Enter your addresses during booking to check availability.</p>
                        </div>

                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">How fast can you deliver?</h4>
                            <p class="text-gray-600">We offer Express (same-day), Standard (1-2 days), and Economy (3-5 days) delivery options depending on your needs and budget.</p>
                        </div>
                    </div>
                </div>

                <!-- Booking -->
                <div>
                    <h3 class="text-xl font-bold text-red-600 mb-4 mt-8"><i class="fas fa-calendar-check mr-2"></i>Booking & Scheduling</h3>
                    
                    <div class="space-y-4">
                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">Can I schedule a delivery for later?</h4>
                            <p class="text-gray-600">Yes! You can schedule deliveries up to 30 days in advance. Select your preferred date and time window during booking.</p>
                        </div>

                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">What is a delivery window?</h4>
                            <p class="text-gray-600">A delivery window is the time frame (e.g., 9AM-12PM) when our courier will pick up or deliver your package. This ensures flexibility while guaranteeing service.</p>
                        </div>

                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">Can I cancel or reschedule?</h4>
                            <p class="text-gray-600">Yes, you can cancel or reschedule your delivery from your dashboard before the courier is dispatched. Cancellation fees may apply for late cancellations.</p>
                        </div>
                    </div>
                </div>

                <!-- Payment -->
                <div>
                    <h3 class="text-xl font-bold text-red-600 mb-4 mt-8"><i class="fas fa-credit-card mr-2"></i>Payment & Pricing</h3>
                    
                    <div class="space-y-4">
                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">What payment methods do you accept?</h4>
                            <p class="text-gray-600">We accept Cash on Delivery (COD), GCash, and PayMaya. Online payments require admin verification before the delivery is finalized.</p>
                        </div>

                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">How is the delivery cost calculated?</h4>
                            <p class="text-gray-600">Pricing is based on service type, delivery windows, distance, and package size. You'll see the total cost before confirming your booking.</p>
                        </div>

                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">When do I pay?</h4>
                            <p class="text-gray-600">Payment is required after your delivery is approved by admin. For COD, pay the courier upon delivery. For online payments, pay before dispatch.</p>
                        </div>
                    </div>
                </div>

                <!-- Tracking -->
                <div>
                    <h3 class="text-xl font-bold text-red-600 mb-4 mt-8"><i class="fas fa-map-marker-alt mr-2"></i>Tracking & Delivery</h3>
                    
                    <div class="space-y-4">
                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">How do I track my delivery?</h4>
                            <p class="text-gray-600">Log in to your account and go to Dashboard > Track Delivery. You'll see real-time status updates and courier information.</p>
                        </div>

                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">Will I receive notifications?</h4>
                            <p class="text-gray-600">Yes! You'll receive notifications when your booking is approved, when payment is confirmed, and when the courier is on the way.</p>
                        </div>

                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">What if nobody is home during delivery?</h4>
                            <p class="text-gray-600">Our courier will contact you. You can arrange for someone else to receive it or reschedule the delivery for another time.</p>
                        </div>
                    </div>
                </div>

                <!-- Safety -->
                <div>
                    <h3 class="text-xl font-bold text-red-600 mb-4 mt-8"><i class="fas fa-shield-alt mr-2"></i>Safety & Security</h3>
                    
                    <div class="space-y-4">
                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">Are my packages insured?</h4>
                            <p class="text-gray-600">All deliveries include basic insurance. Premium insurance is available for high-value items. Contact support for details.</p>
                        </div>

                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">What items cannot be delivered?</h4>
                            <p class="text-gray-600">We cannot transport illegal items, hazardous materials, perishable goods without proper packaging, or items over 50kg without special arrangements.</p>
                        </div>

                        <div class="border-l-4 border-red-600 pl-4">
                            <h4 class="font-semibold text-gray-800 mb-2">How do I report an issue?</h4>
                            <p class="text-gray-600">Contact us immediately via phone, email, or through the Feedback section in your dashboard. We take all concerns seriously and respond promptly.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Still Need Help -->
        <div class="mt-12 bg-gradient-to-r from-red-600 to-red-700 rounded-xl shadow-lg p-8 text-center text-white">
            <h2 class="text-2xl font-bold mb-4">Still Need Help?</h2>
            <p class="mb-6 text-red-100">Our support team is here for you 24/7</p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <button onclick="openCallModal()" class="bg-white text-red-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition">
                    <i class="fas fa-phone mr-2"></i>Call Support
                </button>
                <button onclick="openEmailModal()" class="bg-white/20 backdrop-blur text-white border border-white/30 px-6 py-3 rounded-lg font-semibold hover:bg-white/30 transition">
                    <i class="fas fa-envelope mr-2"></i>Email Us
                </button>
            </div>
        </div>
    </div>

    <!-- Call Modal -->
    <div id="callModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full">
            <div class="bg-red-600 text-white p-6 rounded-t-xl">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="text-xl font-bold">Request a Call Back</h3>
                        <p class="text-red-100 text-sm mt-1">We'll call you within 15 minutes</p>
                    </div>
                    <button onclick="closeCallModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>
            
            <form id="callForm" class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Your Name</label>
                    <input type="text" name="name" required
                           class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                           placeholder="John Doe">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                    <input type="tel" name="phone" required
                           class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                           placeholder="09123456789">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Best Time to Call</label>
                    <select name="time" required
                            class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        <option value="">Select time...</option>
                        <option value="asap">As soon as possible</option>
                        <option value="morning">Morning (9AM - 12PM)</option>
                        <option value="afternoon">Afternoon (12PM - 5PM)</option>
                        <option value="evening">Evening (5PM - 9PM)</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Brief Description (Optional)</label>
                    <textarea name="description" rows="3"
                              class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                              placeholder="What do you need help with?"></textarea>
                </div>
                
                <div id="callFormMessage" class="hidden"></div>
                
                <div class="flex gap-3">
                    <button type="submit" class="flex-1 bg-red-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-red-700 transition">
                        <i class="fas fa-phone mr-2"></i>Request Call Back
                    </button>
                    <button type="button" onclick="closeCallModal()" class="px-6 py-3 rounded-lg border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50 transition">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Email Modal -->
    <div id="emailModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto">
            <div class="bg-red-600 text-white p-6 rounded-t-xl">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="text-xl font-bold">Contact Support</h3>
                        <p class="text-red-100 text-sm mt-1">We'll respond within 24 hours</p>
                    </div>
                    <button onclick="closeEmailModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>
            
            <form id="contactForm" class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Your Name</label>
                    <input type="text" name="name" required
                           class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                           placeholder="John Doe">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                    <input type="email" name="email" required
                           class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                           placeholder="john@example.com">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                    <input type="text" name="subject" required
                           class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                           placeholder="How can we help you?">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Message</label>
                    <textarea name="message" rows="5" required
                              class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                              placeholder="Please describe your issue or question..."></textarea>
                </div>
                
                <div id="formMessage" class="hidden"></div>
                
                <div class="flex gap-3">
                    <button type="submit" class="flex-1 bg-red-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-red-700 transition">
                        <i class="fas fa-paper-plane mr-2"></i>Send Message
                    </button>
                    <button type="button" onclick="closeEmailModal()" class="px-6 py-3 rounded-lg border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50 transition">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCallModal() {
            document.getElementById('callModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeCallModal() {
            document.getElementById('callModal').classList.add('hidden');
            document.body.style.overflow = 'auto';
            document.getElementById('callForm').reset();
            document.getElementById('callFormMessage').classList.add('hidden');
        }

        function openEmailModal() {
            document.getElementById('emailModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeEmailModal() {
            document.getElementById('emailModal').classList.add('hidden');
            document.body.style.overflow = 'auto';
            document.getElementById('contactForm').reset();
            document.getElementById('formMessage').classList.add('hidden');
        }

        document.getElementById('callForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const messageDiv = document.getElementById('callFormMessage');
            
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Requesting...';
            
            setTimeout(() => {
                messageDiv.className = 'p-4 rounded-lg bg-green-50 border border-green-200 text-green-700';
                messageDiv.textContent = '✓ Call back requested! Our team will contact you shortly.';
                messageDiv.classList.remove('hidden');
                
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-phone mr-2"></i>Request Call Back';
                
                setTimeout(() => {
                    closeCallModal();
                }, 2000);
            }, 1500);
        });

        document.getElementById('contactForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const messageDiv = document.getElementById('formMessage');
            
            // Simulate form submission
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';
            
            // Simulate API call
            setTimeout(() => {
                messageDiv.className = 'p-4 rounded-lg bg-green-50 border border-green-200 text-green-700';
                messageDiv.textContent = '✓ Message sent successfully! We\'ll get back to you soon.';
                messageDiv.classList.remove('hidden');
                
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i>Send Message';
                
                // Close modal after 2 seconds
                setTimeout(() => {
                    closeEmailModal();
                }, 2000);
            }, 1500);
        });

        // Close modal on outside click
        document.getElementById('callModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCallModal();
            }
        });

        document.getElementById('emailModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEmailModal();
            }
        });

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (!document.getElementById('callModal').classList.contains('hidden')) {
                    closeCallModal();
                }
                if (!document.getElementById('emailModal').classList.contains('hidden')) {
                    closeEmailModal();
                }
            }
        });
    </script>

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
