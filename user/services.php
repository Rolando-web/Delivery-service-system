<?php
require_once '../config/config.php';
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$query = "SELECT * FROM delivery_services WHERE status = 'available' ORDER BY service_name";
$stmt = $db->query($query);
$services = $stmt->fetchAll();

$user = null;
if (isLoggedIn()) {
    $query = "SELECT name FROM users WHERE id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/uploads/favicon.svg">
    <link rel="alternate icon" href="/uploads/webicon.png" type="image/png">
    <title>Services - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .card-hover { transition: all 0.3s ease; }
        .card-hover:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(220,38,38,0.15); }
    </style>
</head>
<body class="bg-red-50 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-3">
                    <div class="bg-red-600 p-2 rounded-lg">
                        <i class="fas fa-shipping-fast text-white"></i>
                    </div>
                    <span class="text-xl font-bold text-red-600"><?php echo SITE_NAME; ?></span>
                </div>
                <div class="hidden md:flex items-center space-x-6">
                    <?php if (isLoggedIn()): ?>
                        <a href="services.php" class="text-red-600 font-semibold flex items-center gap-2">
                            <i class="fas fa-th-large"></i>Services
                        </a>
                        <a href="dashboard.php" class="text-gray-600 hover:text-red-600 flex items-center gap-2">
                            <i class="fas fa-tachometer-alt"></i>Dashboard
                        </a>
                        <a href="profile.php" class="text-gray-600 hover:text-red-600 flex items-center gap-2">
                            <i class="fas fa-user-circle"></i><?php echo htmlspecialchars($user['name']); ?>
                        </a>
                        <a href="../auth/logout.php" class="text-gray-500 hover:text-red-600">
                            <i class="fas fa-sign-out-alt"></i>
                        </a>
                    <?php else: ?>
                        <a href="../auth/login.php" class="text-red-600 font-semibold">Login</a>
                        <a href="../auth/register.php" class="bg-red-600 text-white px-5 py-2 rounded-lg hover:bg-red-700">Get Started</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Banner -->
    <section class="relative overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-r from-red-700 via-red-600 to-red-700 opacity-95"></div>
        <img src="/uploads/banner-services.jpg" alt="Services Banner" class="w-full h-56 md:h-72 object-cover opacity-15">
        <div class="absolute inset-0 flex items-center">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
                <div class="text-white">
                    <span class="inline-flex items-center bg-white/20 backdrop-blur px-3 py-1 rounded-full text-xs font-semibold">
                        <i class="fas fa-truck mr-2"></i> Fast • Secure • Reliable
                    </span>
                    <h1 class="text-3xl md:text-5xl font-extrabold mt-4 leading-tight">Deliver Anything, Anytime</h1>
                    <p class="text-white/80 mt-2 max-w-2xl">From documents to bulk items — choose the best service that fits your schedule and budget.</p>
                    <div class="mt-6 flex gap-3">
                    </div>
                </div>
            </div>
        </div>
        <!-- Decorative waves -->
        <svg class="absolute bottom-0 left-0 w-full text-white" viewBox="0 0 1440 80" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 40l60 10c60 10 180 30 300 20s240-50 360-60 240 0 360 10 240 30 300 40v20H0z" opacity="0.5"></path>
            <path d="M0 60l60 10c60 10 180 30 300 20s240-50 360-60 240 0 360 10 240 30 300 40v10H0z" opacity="0.25"></path>
        </svg>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Header -->
        <div class="text-center mb-12">
            <span class="bg-red-100 text-red-600 px-4 py-1 rounded-full text-sm font-medium">OUR SERVICES</span>
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800 mt-4">Choose Your Delivery Service</h1>
            <p class="text-gray-500 mt-2 max-w-2xl mx-auto">Select from our range of delivery options tailored to meet your needs</p>
        </div>

        <!-- Services Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($services as $service): ?>
            <div class="card-hover bg-white rounded-2xl shadow-sm overflow-hidden border border-red-100">
                <div class="relative">
                    <div class="bg-gradient-to-r from-red-600 to-red-500 p-6 relative">
                    <div class="absolute top-4 right-4 bg-white/20 px-3 py-1 rounded-full text-white text-xs font-medium">
                        <?php echo htmlspecialchars($service['service_type']); ?>
                    </div>
                        <div class="flex items-center gap-3">
                            <?php if (!empty($service['image'])): ?>
                                <img src="<?php echo htmlspecialchars($service['image']); ?>" alt="<?php echo htmlspecialchars($service['service_name']); ?>" class="w-12 h-12 rounded-lg object-cover border border-white/30">
                            <?php else: ?>
                                <i class="fas fa-truck text-white text-4xl"></i>
                            <?php endif; ?>
                            <span class="text-white/90">Trusted couriers</span>
                        </div>
                    </div>
                </div>
                <div class="p-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($service['service_name']); ?></h3>
                    <p class="text-gray-600 text-sm mb-4 min-h-[48px]"><?php echo htmlspecialchars($service['description']); ?></p>
                    
                    <div class="space-y-2 mb-6">
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-check-circle text-green-500 mr-2"></i>Professional Handling
                        </div>
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-check-circle text-green-500 mr-2"></i>Real-time Tracking
                        </div>
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-check-circle text-green-500 mr-2"></i>Secure Delivery
                        </div>
                    </div>

                    <div class="pt-4 border-t border-red-100">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex-1">
                                <span class="text-2xl font-bold text-red-600"><?php echo formatCurrency($service['price_per_window']); ?></span>
                                <span class="text-xs text-gray-400 block">per delivery</span>
                            </div>
                            <div class="flex gap-2">
                                <button onclick='showDetails(<?php echo json_encode($service); ?>)' 
                                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-red-500 transition text-sm font-medium"
                                   title="View Details">
                                    <i class="fas fa-eye"></i><span>Details</span>
                                </button>
                                <a href="book-delivery.php?service_id=<?php echo $service['id']; ?>" 
                                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 transition text-sm font-medium"
                                   title="Book Service">
                                    <i class="fas fa-plus"></i><span>Book</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Features -->
        <div class="mt-16 bg-white rounded-2xl shadow-sm p-8 border border-red-100">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
                <div>
                    <div class="bg-red-100 w-14 h-14 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-bolt text-red-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800 mb-2">Fast Delivery</h3>
                    <p class="text-gray-600 text-sm">Quick and efficient delivery to your destination</p>
                </div>
                <div>
                    <div class="bg-red-100 w-14 h-14 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-shield-alt text-red-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800 mb-2">Safe & Secure</h3>
                    <p class="text-gray-600 text-sm">Your packages are insured and handled with care</p>
                </div>
                <div>
                    <div class="bg-red-100 w-14 h-14 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-headset text-red-600 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800 mb-2">24/7 Support</h3>
                    <p class="text-gray-600 text-sm">We're always here to help you</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Service Details Modal -->
    <div id="detailsModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-red-600 to-red-500 p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 id="modalServiceName" class="text-2xl font-bold"></h2>
                        <p id="modalServiceType" class="text-red-100 text-sm mt-1"></p>
                    </div>
                    <button onclick="closeDetails()" class="text-white/80 hover:text-white">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">Service Description</h3>
                    <p id="modalDescription" class="text-gray-600"></p>
                </div>
                
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">What's Included</h3>
                    <div class="space-y-3">
                        <div class="flex items-start gap-3">
                            <div class="bg-green-100 p-2 rounded-lg">
                                <i class="fas fa-hands-helping text-green-600"></i>
                            </div>
                            <div>
                                <h4 class="font-medium text-gray-800">Professional Handling</h4>
                                <p class="text-sm text-gray-600">Trained couriers handle your packages with care</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <div class="bg-blue-100 p-2 rounded-lg">
                                <i class="fas fa-map-marker-alt text-blue-600"></i>
                            </div>
                            <div>
                                <h4 class="font-medium text-gray-800">Real-time Tracking</h4>
                                <p class="text-sm text-gray-600">Track your delivery from pickup to drop-off</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <div class="bg-purple-100 p-2 rounded-lg">
                                <i class="fas fa-shield-alt text-purple-600"></i>
                            </div>
                            <div>
                                <h4 class="font-medium text-gray-800">Secure Delivery</h4>
                                <p class="text-sm text-gray-600">Insured packages with proof of delivery</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-red-50 rounded-xl p-4 mb-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Starting Price</p>
                            <p id="modalPrice" class="text-3xl font-bold text-red-600"></p>
                            <p class="text-xs text-gray-500">per delivery window</p>
                        </div>
                        <div class="text-right">
                            <span id="modalStatus" class="inline-block px-3 py-1 rounded-full text-xs font-semibold"></span>
                        </div>
                    </div>
                </div>

                <div class="flex gap-3">
                    <button onclick="closeDetails()" class="flex-1 px-6 py-3 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 font-medium">
                        Close
                    </button>
                    <a id="modalBookButton" href="#" class="flex-1 px-6 py-3 rounded-lg bg-red-600 text-white hover:bg-red-700 font-medium text-center">
                        <i class="fas fa-plus mr-2"></i>Book Now
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showDetails(service) {
            document.getElementById('modalServiceName').textContent = service.service_name;
            document.getElementById('modalServiceType').textContent = service.service_type + ' Service';
            document.getElementById('modalDescription').textContent = service.description;
            document.getElementById('modalPrice').textContent = '<?php echo substr(formatCurrency(0), 0, 1); ?>' + parseFloat(service.price_per_window).toFixed(2);
            
            const statusBadge = document.getElementById('modalStatus');
            if (service.status === 'available') {
                statusBadge.className = 'inline-block px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800';
                statusBadge.textContent = 'Available';
            } else {
                statusBadge.className = 'inline-block px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800';
                statusBadge.textContent = 'Unavailable';
            }
            
            document.getElementById('modalBookButton').href = 'book-delivery.php?service_id=' + service.id;
            document.getElementById('detailsModal').classList.remove('hidden');
        }

        function closeDetails() {
            document.getElementById('detailsModal').classList.add('hidden');
        }

        // Close modal on outside click
        document.getElementById('detailsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeDetails();
            }
        });

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeDetails();
            }
        });
    </script>
</body>
</html>
