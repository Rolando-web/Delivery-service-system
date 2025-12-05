<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('/auth/login.php');
}

$database = new Database();
$db = $database->getConnection();

// Get all feedback with delivery and user details
$query = "SELECT f.*, d.id as delivery_id, d.delivery_type, d.delivery_date, 
          u.name as user_name, u.email as user_email
          FROM feedback f
          JOIN deliveries d ON f.delivery_id = d.id
          JOIN users u ON f.user_id = u.id
          ORDER BY f.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$feedbacks = $stmt->fetchAll();

// Calculate statistics
$total_feedback = count($feedbacks);
$avg_rating = 0;
$rating_counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];

if ($total_feedback > 0) {
    $total_rating = 0;
    foreach ($feedbacks as $feedback) {
        $total_rating += $feedback['rating'];
        $rating_counts[$feedback['rating']]++;
    }
    $avg_rating = $total_rating / $total_feedback;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Customer Feedback - <?php echo SITE_NAME; ?></title>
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
            <a href="feedback.php" class="flex items-center px-3 py-2 rounded-lg text-white bg-red-700/50 font-semibold">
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
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-4xl font-serif font-bold text-red-900">Customer Feedback</h1>
            <p class="text-gray-600 mt-2">Review customer ratings and comments</p>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center">
                    <div class="bg-blue-100 p-4 rounded-lg">
                        <i class="fas fa-comments text-blue-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-gray-500 text-sm">Total Feedback</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $total_feedback; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center">
                    <div class="bg-yellow-100 p-4 rounded-lg">
                        <i class="fas fa-star text-yellow-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-gray-500 text-sm">Average Rating</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo number_format($avg_rating, 1); ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center">
                    <div class="bg-green-100 p-4 rounded-lg">
                        <i class="fas fa-thumbs-up text-green-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-gray-500 text-sm">5-Star Reviews</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $rating_counts[5]; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center">
                    <div class="bg-red-100 p-4 rounded-lg">
                        <i class="fas fa-thumbs-down text-red-600 text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-gray-500 text-sm">1-2 Star Reviews</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $rating_counts[1] + $rating_counts[2]; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rating Distribution -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Rating Distribution</h3>
            <div class="space-y-3">
                <?php for ($i = 5; $i >= 1; $i--): 
                    $percentage = $total_feedback > 0 ? ($rating_counts[$i] / $total_feedback) * 100 : 0;
                ?>
                <div class="flex items-center gap-4">
                    <div class="flex items-center w-24">
                        <span class="font-semibold text-gray-700"><?php echo $i; ?> Star</span>
                    </div>
                    <div class="flex-1 bg-gray-200 rounded-full h-6 overflow-hidden">
                        <div class="bg-yellow-500 h-full rounded-full transition-all duration-500" 
                             style="width: <?php echo $percentage; ?>%"></div>
                    </div>
                    <span class="text-gray-600 w-20 text-right"><?php echo $rating_counts[$i]; ?> (<?php echo number_format($percentage, 1); ?>%)</span>
                </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Feedback List -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-xl font-bold text-gray-800 mb-6">Customer Reviews</h3>

            <?php if (empty($feedbacks)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-comment-slash text-gray-400 text-6xl mb-4"></i>
                    <p class="text-gray-500 text-lg">No feedback received yet</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($feedbacks as $feedback): ?>
                    <div class="border-2 border-gray-200 rounded-lg p-6 hover:border-amber-300 transition">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    <div class="bg-amber-100 w-10 h-10 rounded-full flex items-center justify-center">
                                        <i class="fas fa-user text-amber-700"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-gray-800"><?php echo htmlspecialchars($feedback['user_name']); ?></h4>
                                        <p class="text-sm text-gray-500"><?php echo htmlspecialchars($feedback['user_email']); ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 mb-2">
                                    <div class="flex">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $feedback['rating'] ? 'text-yellow-500' : 'text-gray-300'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="text-sm text-gray-500">
                                        <?php echo formatDate($feedback['created_at']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="inline-block bg-blue-100 text-blue-800 text-xs px-3 py-1 rounded-full">
                                    Delivery #<?php echo $feedback['delivery_id']; ?>
                                </span>
                                <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($feedback['delivery_type']); ?></p>
                            </div>
                        </div>

                        <?php if (!empty($feedback['comment'])): ?>
                        <div class="bg-gray-50 rounded-lg p-4 border-l-4 border-amber-500">
                            <p class="text-gray-700 leading-relaxed"><?php echo nl2br(htmlspecialchars($feedback['comment'])); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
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
