<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('/auth/login.php');
}

$database = new Database();
$db = $database->getConnection();
$admin_id = getUserId();

// Mark notification as read if action requested
if (isset($_GET['read']) && $_GET['read']) {
    $notif_id = $_GET['read'];
    $query = "UPDATE notifications SET is_read = TRUE WHERE id = :id AND admin_id IS NOT NULL";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $notif_id);
    $stmt->execute();
}

// Mark all as read
if (isset($_POST['mark_all_read'])) {
    $query = "UPDATE notifications SET is_read = TRUE WHERE admin_id IS NOT NULL";
    $db->query($query);
    setFlashMessage('success', 'All notifications marked as read');
    redirect('/admin/notifications.php');
}

// Get all notifications
$query = "SELECT n.*, d.id as delivery_id, u.name as user_name
          FROM notifications n
          LEFT JOIN deliveries d ON n.delivery_id = d.id
          LEFT JOIN users u ON d.user_id = u.id
          WHERE n.admin_id IS NOT NULL
          ORDER BY n.created_at DESC";
$stmt = $db->query($query);
$notifications = $stmt->fetchAll();

// Count unread
$query = "SELECT COUNT(*) as count FROM notifications WHERE admin_id IS NOT NULL AND is_read = FALSE";
$stmt = $db->query($query);
$unread_count = $stmt->fetch()['count'];

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Notifications - <?php echo SITE_NAME; ?></title>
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
            <a href="notifications.php" class="flex items-center px-3 py-2 rounded-lg text-white bg-red-700/50 font-semibold">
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

        <?php if ($flash): ?>
        <div class="mb-6 px-4 py-3 rounded-lg <?php echo $flash['type'] === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'; ?>">
            <?php echo $flash['message']; ?>
        </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-xl p-8">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-3xl font-serif font-bold text-amber-900">Notifications</h2>
                    <p class="text-gray-600 mt-1">
                        <?php echo $unread_count; ?> unread notification<?php echo $unread_count != 1 ? 's' : ''; ?>
                    </p>
                </div>
                <?php if ($unread_count > 0): ?>
                <form method="POST">
                    <button type="submit" name="mark_all_read" class="bg-amber-600 text-white px-4 py-2 rounded-lg hover:bg-amber-700">
                        <i class="fas fa-check-double mr-2"></i>Mark All Read
                    </button>
                </form>
                <?php endif; ?>
            </div>

            <?php if (empty($notifications)): ?>
            <div class="text-center py-12">
                <i class="fas fa-bell-slash text-gray-300 text-6xl mb-4"></i>
                <p class="text-gray-500 text-lg">No notifications yet</p>
            </div>
            <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($notifications as $notif): ?>
                <div class="border rounded-lg p-4 <?php echo !$notif['is_read'] ? 'bg-amber-50 border-amber-200' : 'bg-gray-50 border-gray-200'; ?> hover:shadow-md transition">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center mb-2">
                                <?php
                                $icon_map = [
                                    'new_delivery' => 'fa-truck text-blue-600',
                                    'delivery_cancelled' => 'fa-times-circle text-red-600',
                                    'payment_received' => 'fa-dollar-sign text-green-600'
                                ];
                                $icon = $icon_map[$notif['type']] ?? 'fa-bell text-gray-600';
                                ?>
                                <i class="fas <?php echo $icon; ?> text-xl mr-3"></i>
                                <div>
                                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($notif['message']); ?></p>
                                    <?php if ($notif['user_name']): ?>
                                    <p class="text-sm text-gray-600">Customer: <?php echo htmlspecialchars($notif['user_name']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <p class="text-xs text-gray-500 ml-10">
                                <i class="fas fa-clock mr-1"></i><?php echo formatDateTime($notif['created_at']); ?>
                            </p>
                        </div>
                        
                        <div class="flex items-center space-x-2 ml-4">
                            <?php if ($notif['delivery_id']): ?>
                            <a href="view-delivery.php?id=<?php echo $notif['delivery_id']; ?>" 
                               class="text-amber-600 hover:text-amber-800 text-sm font-medium">
                                View <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                            <?php endif; ?>
                            
                            <?php if (!$notif['is_read']): ?>
                            <a href="?read=<?php echo $notif['id']; ?>" 
                               class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fas fa-check"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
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
