<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('/auth/login.php');
}

$database = new Database();
$db = $database->getConnection();

// Get all services
$query = "SELECT * FROM delivery_services ORDER BY service_name";
$stmt = $db->query($query);
$services = $stmt->fetchAll();

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $service_name = sanitizeInput($_POST['service_name']);
        $service_type = sanitizeInput($_POST['service_type']);
        $price = $_POST['price_per_window'];
        $description = sanitizeInput($_POST['description']);
        $status = $_POST['status'] ?? 'available';
        
        if ($action === 'add') {
            $query = "INSERT INTO delivery_services (service_name, service_type, price_per_window, description, status) 
                     VALUES (:service_name, :service_type, :price, :description, :status)";
        } else {
            $id = $_POST['service_id'];
            $query = "UPDATE delivery_services SET service_name = :service_name, service_type = :service_type, 
                     price_per_window = :price, description = :description, status = :status WHERE id = :id";
        }
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':service_name', $service_name);
        $stmt->bindParam(':service_type', $service_type);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':status', $status);
        
        if ($action === 'edit') {
            $stmt->bindParam(':id', $id);
        }
        
        if ($stmt->execute()) {
            setFlashMessage('success', 'Service ' . ($action === 'add' ? 'added' : 'updated') . ' successfully');
            redirect('/admin/services.php');
        }
    } elseif ($action === 'delete') {
        $id = $_POST['service_id'];
        $query = "DELETE FROM delivery_services WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            setFlashMessage('success', 'Service deleted successfully');
            redirect('/admin/services.php');
        }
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
    <title>Manage Services - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #F5F0EB 0%, #EDE0D4 100%);
        }
        .coffee-sidebar {
            background: linear-gradient(180deg, #dc2626 0%, #b91c1c 100%);
        }
    </style>
</head>
<body class="min-h-screen">
    <!-- Mobile Topbar -->
    <header class="bg-stone-800 shadow-lg md:hidden">
        <div class="px-4 py-3 flex items-center justify-between">
            <button id="mobile-menu-btn" class="p-2 rounded-md text-amber-200 hover:bg-stone-700 focus:outline-none">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <div class="flex items-center">
                <i class="fas fa-gear text-amber-300 text-xl mr-2"></i>
                <span class="text-lg font-serif font-bold text-amber-100">Admin Panel</span>
            </div>
            <span class="text-stone-300 text-sm"><i class="fas fa-user-shield"></i></span>
        </div>
    </header>

    <!-- Sidebar Backdrop -->
    <div id="sidebar-backdrop" class="fixed inset-0 bg-black/50 z-20 hidden md:hidden"></div>

    <!-- Sidebar -->
    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 w-64 coffee-sidebar shadow-xl z-30 transform -translate-x-full md:translate-x-0 transition-transform duration-200">
        <div class="h-16 px-4 flex items-center border-b border-red-700">
            <i class="fas fa-gear text-white text-2xl mr-2"></i>
            <span class="text-xl font-serif font-bold text-white">Admin Panel</span>
        </div>
        <nav class="px-4 py-6 space-y-1">
            <a href="dashboard.php" class="flex items-center px-3 py-2 rounded-lg text-red-100 hover:bg-red-700/50 hover:text-white">
                <i class="fas fa-tachometer-alt mr-3"></i><span>Dashboard</span>
            </a>
            <a href="services.php" class="flex items-center px-3 py-2 rounded-lg text-white bg-red-700/50 font-semibold">
                <i class="fas fa-truck mr-3"></i><span>Services</span>
            </a>
            <a href="feedback.php" class="flex items-center px-3 py-2 rounded-lg text-red-100 hover:bg-red-700/50 hover:text-white">
                <i class="fas fa-star mr-3"></i><span>Feedback</span>
            </a>
            <a href="reports.php" class="flex items-center px-3 py-2 rounded-lg text-red-100 hover:bg-red-700/50 hover:text-white">
                <i class="fas fa-chart-bar mr-3"></i><span>Reports</span>
            </a>
            <a href="users.php" class="flex items-center px-3 py-2 rounded-lg text-red-100 hover:bg-red-700/50 hover:text-white">
                <i class="fas fa-users mr-3"></i><span>Users</span>
            </a>
            <a href="payments.php" class="flex items-center px-3 py-2 rounded-lg text-red-100 hover:bg-red-700/50 hover:text-white">
                <i class="fas fa-money-check-alt mr-3"></i><span>Payments</span>
            </a>
            <a href="notifications.php" class="flex items-center px-3 py-2 rounded-lg text-red-100 hover:bg-red-700/50 hover:text-white">
                <i class="fas fa-bell mr-3"></i><span>Notifications</span>
            </a>
        </nav>
        <div class="absolute bottom-0 left-0 right-0 px-4 py-4 border-t border-red-700">
            <a href="../auth/logout.php" class="w-full flex items-center justify-center px-3 py-2 rounded-lg bg-white text-red-600 hover:bg-red-50">
                <i class="fas fa-sign-out-alt mr-2"></i>Logout
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="md:ml-64 p-10">

        <?php if ($flash): ?>
        <div class="mb-6 px-4 py-3 rounded-lg <?php echo $flash['type'] === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'; ?>">
            <?php echo $flash['message']; ?>
        </div>
        <?php endif; ?>

        <!-- Trust Banner -->
        <div class="bg-gradient-to-r from-red-100 to-red-50 rounded-2xl shadow-sm p-8 mb-6 border border-red-200">
            <div class="flex flex-col md:flex-row items-center gap-6">
                <div class="flex-shrink-0">
                    <div class="w-32 h-32 bg-red-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-shield-alt text-6xl text-red-600"></i>
                    </div>
                </div>
                <div class="flex-1 text-center md:text-left">
                    <h2 class="text-3xl font-bold mb-3 text-red-800">Your Packages in Safe Hands</h2>
                    <p class="text-red-700 text-lg mb-4">Professional courier service with real-time tracking, secure handling, and timely delivery guaranteed.</p>
                    <div class="flex flex-wrap gap-4 justify-center md:justify-start text-red-800">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-check-circle text-2xl text-red-600"></i>
                            <span class="font-semibold">Professional Handling</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fas fa-check-circle text-2xl text-red-600"></i>
                            <span class="font-semibold">Real-time Tracking</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fas fa-check-circle text-2xl text-red-600"></i>
                            <span class="font-semibold">Secure Delivery</span>
                        </div>
                    </div>
                </div>
                <div class="flex-shrink-0 hidden lg:block">
                    <div class="w-40 h-40 bg-red-200 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-truck-fast text-7xl text-red-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-xl p-8 mb-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-3xl font-serif font-bold text-red-900">Delivery Services</h2>
                <button onclick="openModal()" class="bg-gradient-to-r from-red-600 to-red-800 text-white px-6 py-3 rounded-lg hover:from-red-700 hover:to-red-900 transition shadow-lg">
                    <i class="fas fa-plus mr-2"></i>Add Service
                </button>
            </div>

            <!-- Services Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($services as $service): 
                    // Map service types to icons
                    $iconMap = [
                        'Express' => 'fa-bolt',
                        'Standard' => 'fa-box',
                        'Scheduled' => 'fa-calendar-check',
                        'Special' => 'fa-star',
                        'Bulk' => 'fa-boxes-stacked'
                    ];
                    $icon = $iconMap[$service['service_type']] ?? 'fa-truck';
                    $badgeColor = match($service['service_type']) {
                        'Express' => 'bg-red-500',
                        'Standard' => 'bg-blue-500',
                        'Special' => 'bg-purple-500',
                        'Scheduled' => 'bg-orange-500',
                        'Bulk' => 'bg-green-500',
                        default => 'bg-gray-500'
                    };
                ?>
                <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-xl transition-shadow">
                    <!-- Service Header with Icon -->
                    <div class="relative bg-gradient-to-r from-red-100 to-red-50 p-6 border-b border-red-200">
                        <div class="absolute top-4 right-4">
                            <span class="<?php echo $badgeColor; ?> text-white text-xs font-bold px-3 py-1 rounded-full">
                                <?php echo htmlspecialchars($service['service_type']); ?>
                            </span>
                        </div>
                        <div class="flex items-center gap-3 mb-2">
                            <div class="w-16 h-16 bg-red-200 rounded-full flex items-center justify-center">
                                <i class="fas <?php echo $icon; ?> text-3xl text-red-600"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm text-red-700 font-semibold">Trusted couriers</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Service Details -->
                    <div class="p-6">
                        <h3 class="text-xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($service['service_name']); ?></h3>
                        <p class="text-gray-600 text-sm mb-4"><?php echo htmlspecialchars($service['description']); ?></p>
                        
                        <!-- Features -->
                        <div class="space-y-2 mb-4">
                            <div class="flex items-center gap-2 text-sm text-gray-700">
                                <i class="fas fa-check-circle text-green-500"></i>
                                <span>Professional Handling</span>
                            </div>
                            <div class="flex items-center gap-2 text-sm text-gray-700">
                                <i class="fas fa-check-circle text-green-500"></i>
                                <span>Real-time Tracking</span>
                            </div>
                            <div class="flex items-center gap-2 text-sm text-gray-700">
                                <i class="fas fa-check-circle text-green-500"></i>
                                <span>Secure Delivery</span>
                            </div>
                        </div>
                        
                        <!-- Price and Status -->
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <p class="text-3xl font-bold text-red-600"><?php echo formatCurrency($service['price_per_window']); ?></p>
                                <p class="text-xs text-gray-500">per delivery</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $service['status'] === 'available' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                <?php echo ucfirst($service['status']); ?>
                            </span>
                        </div>
                        
                        <!-- Actions -->
                        <div class="flex gap-2">
                            <button onclick='editService(<?php echo json_encode($service); ?>)' class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition text-sm font-semibold">
                                <i class="fas fa-edit mr-1"></i>Edit
                            </button>
                            <form method="POST" class="flex-1" onsubmit="return confirm('Delete this service?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                <button type="submit" class="w-full bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition text-sm font-semibold">
                                    <i class="fas fa-trash mr-1"></i>Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div id="serviceModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-2xl p-8 max-w-2xl w-full mx-4">
            <h3 id="modalTitle" class="text-2xl font-bold text-red-900 mb-6">Add Service</h3>
            <form method="POST" id="serviceForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="service_id" id="serviceId">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Service Name</label>
                        <input type="text" name="service_name" id="serviceName" required
                               class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Service Type</label>
                        <select name="service_type" id="serviceType" required
                                class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500">
                            <option value="Express">Express</option>
                            <option value="Standard">Standard</option>
                            <option value="Scheduled">Scheduled</option>
                            <option value="Special">Special</option>
                            <option value="Bulk">Bulk</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Price per Window</label>
                        <input type="number" name="price_per_window" id="price" step="0.01" required
                               class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select name="status" id="status"
                                class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500">
                            <option value="available">Available</option>
                            <option value="unavailable">Unavailable</option>
                        </select>
                    </div>
                </div>
                
                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" id="description" rows="3" required
                              class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500"></textarea>
                </div>
                
                <div class="flex gap-4 mt-6">
                    <button type="submit" class="flex-1 bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 font-semibold">
                        Save Service
                    </button>
                    <button type="button" onclick="closeModal()" class="flex-1 bg-gray-300 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-400 font-semibold">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('serviceModal').classList.remove('hidden');
            document.getElementById('modalTitle').textContent = 'Add Service';
            document.getElementById('formAction').value = 'add';
            document.getElementById('serviceForm').reset();
        }

        function closeModal() {
            document.getElementById('serviceModal').classList.add('hidden');
        }

        function editService(service) {
            document.getElementById('serviceModal').classList.remove('hidden');
            document.getElementById('modalTitle').textContent = 'Edit Service';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('serviceId').value = service.id;
            document.getElementById('serviceName').value = service.service_name;
            document.getElementById('serviceType').value = service.service_type;
            document.getElementById('price').value = service.price_per_window;
            document.getElementById('description').value = service.description;
            document.getElementById('status').value = service.status;
        }

        // Close modal on outside click
        document.getElementById('serviceModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Sidebar toggle
        (function() {
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const btn = document.getElementById('mobile-menu-btn');
            function open() { sidebar.classList.remove('-translate-x-full'); backdrop.classList.remove('hidden'); }
            function close() { sidebar.classList.add('-translate-x-full'); backdrop.classList.add('hidden'); }
            btn && btn.addEventListener('click', () => sidebar.classList.contains('-translate-x-full') ? open() : close());
            backdrop && backdrop.addEventListener('click', close);
            document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
        })();
    </script>
    </div>
</body>
</html>
