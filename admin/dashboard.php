<?php
require_once '../config/config.php';
require_once '../config/database.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('/auth/login.php');
}

$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

// Get statistics
$query = "SELECT 
          COUNT(*) as total,
          SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
          SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
          SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid,
          SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
          SUM(total_cost) as total_revenue,
          SUM(CASE WHEN payment_status = 'paid' THEN total_cost ELSE 0 END) as paid_revenue
          FROM deliveries";
$stmt = $db->query($query);
$stats = $stmt->fetch();

// Count active services
$query = "SELECT COUNT(*) as count FROM delivery_services WHERE status = 'available'";
$stmt = $db->query($query);
$services_count = $stmt->fetch()['count'];

// Get unread notifications count
$query = "SELECT COUNT(*) as count FROM notifications WHERE admin_id IS NOT NULL AND is_read = FALSE";
$stmt = $db->query($query);
$unread_count = $stmt->fetch()['count'];

// Build deliveries query
$query = "SELECT d.*, u.name as user_name, u.email as user_email, u.phone as user_phone,
          ds.service_name, p.payment_method, p.payment_status as payment_completed
          FROM deliveries d
          JOIN users u ON d.user_id = u.id
          JOIN delivery_services ds ON d.service_id = ds.id
          LEFT JOIN payments p ON d.id = p.delivery_id
          WHERE 1=1";

if ($status_filter !== 'all') {
    $query .= " AND d.status = :status";
}

if (!empty($date_from)) {
    $query .= " AND d.delivery_date >= :date_from";
}

if (!empty($date_to)) {
    $query .= " AND d.delivery_date <= :date_to";
}

if (!empty($search)) {
    $query .= " AND (u.name LIKE :search OR u.email LIKE :search OR d.delivery_type LIKE :search)";
}

$query .= " ORDER BY d.created_at DESC LIMIT 50";

$stmt = $db->prepare($query);

if ($status_filter !== 'all') {
    $stmt->bindParam(':status', $status_filter);
}

if (!empty($date_from)) {
    $stmt->bindParam(':date_from', $date_from);
}

if (!empty($date_to)) {
    $stmt->bindParam(':date_to', $date_to);
}

if (!empty($search)) {
    $search_param = "%$search%";
    $stmt->bindParam(':search', $search_param);
}

$stmt->execute();
$deliveries = $stmt->fetchAll();

// Get recent notifications
$query = "SELECT n.*, d.id as delivery_id, u.name as user_name
          FROM notifications n
          LEFT JOIN deliveries d ON n.delivery_id = d.id
          LEFT JOIN users u ON d.user_id = u.id
          WHERE n.admin_id IS NOT NULL
          ORDER BY n.created_at DESC
          LIMIT 5";
$stmt = $db->query($query);
$notifications = $stmt->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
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
            <a href="dashboard.php" class="flex items-center px-3 py-2 rounded-lg text-white bg-red-700/50 font-semibold">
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
    <div class="md:ml-64 p-8">

    <div class="max-w-9xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-4xl font-serif font-bold text-red-900">Dashboard Overview</h1>
            <p class="text-gray-600 mt-2">Manage deliveries and monitor system performance</p>
        </div>

        <?php if ($flash): ?>
        <div class="mb-6 px-4 py-3 rounded-lg <?php echo $flash['type'] === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'; ?>">
            <?php echo $flash['message']; ?>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Total Deliveries</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $stats['total']; ?></p>
                    </div>
                    <i class="fas fa-box text-blue-500 text-3xl"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-yellow-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Pending Requests</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $stats['pending']; ?></p>
                    </div>
                    <i class="fas fa-clock text-yellow-500 text-3xl"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Completed</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $stats['paid']; ?></p>
                    </div>
                    <i class="fas fa-check-circle text-green-500 text-3xl"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-amber-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Total Revenue</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo formatCurrency($stats['paid_revenue'] ?? 0); ?></p>
                    </div>
                    <i class="fas fa-dollar-sign text-amber-500 text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <a href="services.php" class="bg-white rounded-xl shadow-md p-6 hover:shadow-xl transition">
                <div class="flex items-center">
                    <div class="bg-purple-100 p-4 rounded-lg mr-4">
                        <i class="fas fa-truck text-purple-600 text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-gray-500 text-sm">Delivery Services</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $services_count; ?></p>
                    </div>
                </div>
            </a>

            <a href="feedback.php" class="bg-white rounded-xl shadow-md p-6 hover:shadow-xl transition">
                <div class="flex items-center">
                    <div class="bg-yellow-100 p-4 rounded-lg mr-4">
                        <i class="fas fa-star text-yellow-600 text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-gray-500 text-sm">Customer Feedback</p>
                        <p class="text-2xl font-bold text-gray-800">View All</p>
                    </div>
                </div>
            </a>

            <a href="reports.php" class="bg-white rounded-xl shadow-md p-6 hover:shadow-xl transition">
                <div class="flex items-center">
                    <div class="bg-red-100 p-4 rounded-lg mr-4">
                        <i class="fas fa-chart-bar text-red-600 text-2xl"></i>
                    </div>
                    <div>
                        <p class="text-gray-500 text-sm">Reports</p>
                        <p class="text-2xl font-bold text-gray-800">Generate</p>
                    </div>
                </div>
            </a>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow-md p-6 mb-6">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <select name="status" class="px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-amber-500">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>

                <input type="date" name="date_from" value="<?php echo $date_from; ?>" placeholder="From Date" 
                       class="px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-amber-500">

                <input type="date" name="date_to" value="<?php echo $date_to; ?>" placeholder="To Date" 
                       class="px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-amber-500">

                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search..." 
                       class="px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-amber-500">

                <button type="submit" class="px-6 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-semibold">
                    <i class="fas fa-search mr-2"></i>Filter
                </button>
            </form>
        </div>

        <!-- Deliveries Table -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="p-6 border-b">
                <h3 class="text-xl font-bold text-gray-800">Recent Deliveries</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Client</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cost</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pay Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (empty($deliveries)): ?>
                        <tr>
                            <td colspan="9" class="px-6 py-8 text-center text-gray-500">
                                No deliveries found
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($deliveries as $delivery): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm font-medium">#<?php echo $delivery['id']; ?></td>
                            <td class="px-6 py-4 text-sm">
                                <div><?php echo htmlspecialchars($delivery['user_name']); ?></div>
                                <div class="text-gray-500"><?php echo htmlspecialchars($delivery['user_email']); ?></div>
                            </td>
                            <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($delivery['delivery_type']); ?></td>
                            <td class="px-6 py-4 text-sm"><?php echo formatDate($delivery['delivery_date']); ?></td>
                            <td class="px-6 py-4 text-sm font-semibold"><?php echo formatCurrency($delivery['total_cost']); ?></td>
                            <td class="px-6 py-4 text-sm">
                                <?php
                                $status_colors = [
                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                    'approved' => 'bg-green-100 text-green-800',
                                    'rejected' => 'bg-red-100 text-red-800',
                                    'paid' => 'bg-blue-100 text-blue-800',
                                    'cancelled' => 'bg-gray-100 text-gray-800'
                                ];
                                $status_color = $status_colors[$delivery['status']] ?? 'bg-gray-100 text-gray-800';
                                ?>
                                <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $status_color; ?>">
                                    <?php echo ucfirst($delivery['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $delivery['payment_status'] === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                    <?php echo ucfirst($delivery['payment_status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <?php if (!empty($delivery['payment_completed'])): ?>
                                    <?php if ($delivery['payment_completed'] === 'pending'): ?>
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-800">
                                            <i class="fas fa-clock mr-1"></i>Pending Approval
                                        </span>
                                    <?php elseif ($delivery['payment_completed'] === 'completed'): ?>
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                            <i class="fas fa-check-circle mr-1"></i>Approved
                                        </span>
                                    <?php elseif ($delivery['payment_completed'] === 'failed'): ?>
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                            <i class="fas fa-times-circle mr-1"></i>Rejected
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-gray-400 text-xs">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <div class="flex space-x-2">
                                    <a href="view-delivery.php?id=<?php echo $delivery['id']; ?>" class="text-blue-600 hover:text-blue-800" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($delivery['status'] === 'pending'): ?>
                                    <a href="manage-delivery.php?id=<?php echo $delivery['id']; ?>" class="text-green-600 hover:text-green-800" title="Manage">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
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
