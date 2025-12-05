<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('/auth/login.php');
}

$database = new Database();
$db = $database->getConnection();

$delivery_id = $_GET['id'] ?? 0;

// Get delivery details with payment info
$query = "SELECT d.*, u.name as user_name, u.email as user_email, u.phone as user_phone,
          ds.service_name, p.payment_method, p.transaction_id, p.payment_date
          FROM deliveries d
          JOIN users u ON d.user_id = u.id
          JOIN delivery_services ds ON d.service_id = ds.id
          LEFT JOIN payments p ON d.id = p.delivery_id
          WHERE d.id = :delivery_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':delivery_id', $delivery_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    setFlashMessage('error', 'Delivery not found');
    redirect('/admin/dashboard.php');
}

$delivery = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>View Delivery - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #FEF2F2 0%, #FEE2E2 100%);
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
                <i class="fas fa-mug-hot text-amber-300 text-xl mr-2"></i>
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
            <a href="services.php" class="flex items-center px-3 py-2 rounded-lg text-red-100 hover:bg-red-700/50 hover:text-white">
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
    <div class="md:ml-64 py-8">
    <div class="max-w-4xl mx-auto px-4">

        <div class="bg-white rounded-2xl shadow-xl p-8">
            <div class="flex justify-between items-start mb-8">
                <div>
                    <h2 class="text-3xl font-serif font-bold text-amber-900">Delivery #<?php echo $delivery['id']; ?></h2>
                    <p class="text-gray-600 mt-2">Complete delivery information</p>
                </div>
                <?php
                $status_colors = [
                    'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
                    'approved' => 'bg-green-100 text-green-800 border-green-300',
                    'rejected' => 'bg-red-100 text-red-800 border-red-300',
                    'paid' => 'bg-blue-100 text-blue-800 border-blue-300',
                    'cancelled' => 'bg-gray-100 text-gray-800 border-gray-300'
                ];
                $status_color = $status_colors[$delivery['status']] ?? 'bg-gray-100 text-gray-800';
                ?>
                <span class="px-4 py-2 rounded-full text-sm font-semibold border-2 <?php echo $status_color; ?>">
                    <?php echo ucfirst($delivery['status']); ?>
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-4">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-500 mb-1">Customer Information</p>
                        <p class="font-semibold text-lg"><?php echo htmlspecialchars($delivery['user_name']); ?></p>
                        <p class="text-gray-700"><?php echo htmlspecialchars($delivery['user_email']); ?></p>
                        <p class="text-gray-700"><?php echo htmlspecialchars($delivery['user_phone']); ?></p>
                    </div>

                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-500 mb-1">Service Type</p>
                        <p class="font-semibold text-lg"><?php echo htmlspecialchars($delivery['delivery_type']); ?></p>
                    </div>

                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-500 mb-1">Schedule</p>
                        <p class="font-semibold"><?php echo formatDate($delivery['delivery_date']); ?></p>
                        <p class="text-gray-700"><?php echo date('h:i A', strtotime($delivery['delivery_time'])); ?></p>
                        <p class="text-sm text-gray-600">Window: <?php echo htmlspecialchars($delivery['window']); ?></p>
                    </div>

                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-500 mb-1">Total Cost</p>
                        <p class="text-2xl font-bold text-amber-900"><?php echo formatCurrency($delivery['total_cost']); ?></p>
                        <p class="text-sm text-gray-600">Payment Status: 
                            <span class="font-semibold <?php echo $delivery['payment_status'] === 'paid' ? 'text-green-600' : 'text-yellow-600'; ?>">
                                <?php echo ucfirst($delivery['payment_status']); ?>
                            </span>
                        </p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-500 mb-1">Pickup Address</p>
                        <p class="font-semibold"><?php echo htmlspecialchars($delivery['pickup_address']); ?></p>
                    </div>

                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-500 mb-1">Drop-off Address</p>
                        <p class="font-semibold"><?php echo htmlspecialchars($delivery['dropoff_address']); ?></p>
                    </div>

                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-500 mb-1">Package Details</p>
                        <p class="font-semibold"><?php echo htmlspecialchars($delivery['package_details']); ?></p>
                    </div>

                    <?php if (!empty($delivery['special_instructions'])): ?>
                    <div class="bg-blue-50 border border-blue-200 p-4 rounded-lg">
                        <p class="text-sm text-gray-500 mb-1">Special Instructions</p>
                        <p class="font-semibold"><?php echo htmlspecialchars($delivery['special_instructions']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($delivery['courier_name'])): ?>
            <div class="mt-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                <p class="text-sm text-gray-500 mb-1">Assigned Courier</p>
                <p class="font-semibold text-lg"><?php echo htmlspecialchars($delivery['courier_name']); ?></p>
                <p class="text-gray-700"><?php echo htmlspecialchars($delivery['courier_phone']); ?></p>
            </div>
            <?php endif; ?>

            <?php if (!empty($delivery['admin_notes'])): ?>
            <div class="mt-6 p-4 bg-amber-50 border border-amber-200 rounded-lg">
                <p class="text-sm text-gray-500 mb-1">Admin Notes</p>
                <p class="font-semibold"><?php echo htmlspecialchars($delivery['admin_notes']); ?></p>
            </div>
            <?php endif; ?>

            <?php if (!empty($delivery['transaction_id'])): ?>
            <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                <p class="text-sm text-gray-500 mb-3 font-semibold">Payment Information</p>
                <p class="font-semibold">Method: <?php echo ucfirst($delivery['payment_method']); ?></p>
                <?php if ($delivery['payment_status'] === 'paid'): ?>
                <p class="text-gray-700">Date Paid: <?php echo formatDateTime($delivery['payment_date']); ?></p>
                <?php endif; ?>
                
                <?php if (strpos($delivery['transaction_id'], '/uploads/payments/') === 0): ?>
                <div class="mt-3">
                    <p class="text-sm text-gray-600 mb-2">Payment Proof:</p>
                    <a href="..<?php echo htmlspecialchars($delivery['transaction_id']); ?>" target="_blank" class="inline-block">
                        <img src="..<?php echo htmlspecialchars($delivery['transaction_id']); ?>" 
                             alt="Payment Proof" 
                             class="max-w-xs rounded-lg border-2 border-gray-300 hover:border-red-500 transition cursor-pointer">
                    </a>
                    <p class="text-xs text-gray-500 mt-1"><i class="fas fa-external-link-alt mr-1"></i>Click to view full size</p>
                </div>
                <?php else: ?>
                <p class="text-gray-700">Reference: <?php echo htmlspecialchars($delivery['transaction_id']); ?></p>
                <?php endif; ?>
                
                <?php if ($delivery['payment_status'] === 'unpaid'): ?>
                <div class="mt-3">
                    <a href="payments.php" class="inline-block bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 text-sm font-semibold">
                        <i class="fas fa-check-circle mr-2"></i>Go to Payments to Approve
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="mt-8 flex gap-4">
                <?php if ($delivery['status'] === 'pending'): ?>
                <a href="manage-delivery.php?id=<?php echo $delivery['id']; ?>" class="flex-1 text-center bg-amber-600 text-white px-6 py-3 rounded-lg hover:bg-amber-700 font-semibold">
                    <i class="fas fa-edit mr-2"></i>Manage Delivery
                </a>
                <?php endif; ?>
                <a href="dashboard.php" class="flex-1 text-center bg-gray-300 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-400 font-semibold">
                    Back to Dashboard
                </a>
            </div>
        </div>
    </div>
    </div>

    <script>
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
</body>
</html>
