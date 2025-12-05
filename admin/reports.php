<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('/auth/login.php');
}

$database = new Database();
$db = $database->getConnection();

// Get date range from filters
$date_from = $_GET['date_from'] ?? date('Y-m-01'); // First day of current month
$date_to = $_GET['date_to'] ?? date('Y-m-d'); // Today
$report_type = $_GET['report_type'] ?? 'overview';

// Overall Statistics
$query = "SELECT 
          COUNT(*) as total_deliveries,
          SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_deliveries,
          SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_deliveries,
          SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as completed_deliveries,
          SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_deliveries,
          SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_deliveries,
          SUM(CASE WHEN payment_status = 'paid' THEN total_cost ELSE 0 END) as total_revenue,
          AVG(CASE WHEN payment_status = 'paid' THEN total_cost ELSE NULL END) as average_order_value
          FROM deliveries 
          WHERE created_at BETWEEN :date_from AND :date_to";
$stmt = $db->prepare($query);
$stmt->bindParam(':date_from', $date_from);
$stmt->bindParam(':date_to', $date_to);
$stmt->execute();
$stats = $stmt->fetch();

// Revenue by Service Type
$query = "SELECT ds.service_name, ds.service_type,
          COUNT(d.id) as total_bookings,
          SUM(CASE WHEN d.payment_status = 'paid' THEN d.total_cost ELSE 0 END) as revenue
          FROM deliveries d
          JOIN delivery_services ds ON d.service_id = ds.id
          WHERE d.created_at BETWEEN :date_from AND :date_to
          GROUP BY ds.id, ds.service_name, ds.service_type
          ORDER BY revenue DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':date_from', $date_from);
$stmt->bindParam(':date_to', $date_to);
$stmt->execute();
$service_revenue = $stmt->fetchAll();

// Top Customers
$query = "SELECT u.name, u.email,
          COUNT(d.id) as total_orders,
          SUM(CASE WHEN d.payment_status = 'paid' THEN d.total_cost ELSE 0 END) as total_spent
          FROM deliveries d
          JOIN users u ON d.user_id = u.id
          WHERE d.created_at BETWEEN :date_from AND :date_to
          GROUP BY u.id, u.name, u.email
          ORDER BY total_spent DESC
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->bindParam(':date_from', $date_from);
$stmt->bindParam(':date_to', $date_to);
$stmt->execute();
$top_customers = $stmt->fetchAll();

// Daily Revenue Trend (Last 30 days or selected range)
$query = "SELECT DATE(created_at) as order_date,
          COUNT(*) as orders_count,
          SUM(CASE WHEN payment_status = 'paid' THEN total_cost ELSE 0 END) as daily_revenue
          FROM deliveries
          WHERE created_at BETWEEN :date_from AND :date_to
          GROUP BY DATE(created_at)
          ORDER BY order_date DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':date_from', $date_from);
$stmt->bindParam(':date_to', $date_to);
$stmt->execute();
$daily_trends = $stmt->fetchAll();

// Payment Methods Distribution
$query = "SELECT p.payment_method,
          COUNT(*) as count,
          SUM(p.amount) as total_amount
          FROM payments p
          JOIN deliveries d ON p.delivery_id = d.id
          WHERE p.payment_date BETWEEN :date_from AND :date_to
          GROUP BY p.payment_method";
$stmt = $db->prepare($query);
$stmt->bindParam(':date_from', $date_from);
$stmt->bindParam(':date_to', $date_to);
$stmt->execute();
$payment_methods = $stmt->fetchAll();

// Customer Feedback Statistics
$query = "SELECT 
          COUNT(*) as total_feedback,
          AVG(rating) as average_rating,
          SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
          SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
          SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
          SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
          SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
          FROM feedback f
          JOIN deliveries d ON f.delivery_id = d.id
          WHERE f.created_at BETWEEN :date_from AND :date_to";
$stmt = $db->prepare($query);
$stmt->bindParam(':date_from', $date_from);
$stmt->bindParam(':date_to', $date_to);
$stmt->execute();
$feedback_stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Reports - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #F5F0EB 0%, #EDE0D4 100%);
        }
        .coffee-sidebar {
            background: linear-gradient(180deg, #dc2626 0%, #b91c1c 100%);
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white;
            }
        }
    </style>
</head>
<body class="min-h-screen">
    <!-- Mobile Topbar -->
    <header class="bg-stone-800 shadow-lg md:hidden no-print">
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
    <div id="sidebar-backdrop" class="fixed inset-0 bg-black/50 z-20 hidden md:hidden no-print"></div>

    <!-- Sidebar -->
    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 w-64 coffee-sidebar shadow-xl z-30 transform -translate-x-full md:translate-x-0 transition-transform duration-200 no-print">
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
            <a href="reports.php" class="flex items-center px-3 py-2 rounded-lg text-white bg-red-700/50 font-semibold">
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
        <div class="mb-8 no-print">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-4xl font-serif font-bold text-red-900">Reports & Analytics</h1>
                    <p class="text-gray-600 mt-2">Generate and view system reports</p>
                </div>
                <button onclick="window.print()" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-print mr-2"></i>Print Report
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8 no-print">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>" 
                           class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>" 
                           class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Report Type</label>
                    <select name="report_type" class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-amber-500">
                        <option value="overview" <?php echo $report_type === 'overview' ? 'selected' : ''; ?>>Overview</option>
                        <option value="revenue" <?php echo $report_type === 'revenue' ? 'selected' : ''; ?>>Revenue</option>
                        <option value="customers" <?php echo $report_type === 'customers' ? 'selected' : ''; ?>>Customers</option>
                        <option value="feedback" <?php echo $report_type === 'feedback' ? 'selected' : ''; ?>>Feedback</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-gradient-to-r from-amber-600 to-amber-800 text-white px-6 py-2 rounded-lg hover:from-amber-700 hover:to-amber-900 transition">
                        <i class="fas fa-filter mr-2"></i>Apply Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Report Header (Visible in Print) -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <div class="text-center mb-4">
                <h2 class="text-2xl font-bold text-amber-900"><?php echo SITE_NAME; ?></h2>
                <p class="text-gray-600">Business Report</p>
                <p class="text-sm text-gray-500">Period: <?php echo formatDate($date_from); ?> to <?php echo formatDate($date_to); ?></p>
            </div>
        </div>

        <!-- Overview Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Total Deliveries</p>
                        <p class="text-3xl font-bold text-gray-800"><?php echo $stats['total_deliveries']; ?></p>
                    </div>
                    <div class="bg-blue-100 p-4 rounded-lg">
                        <i class="fas fa-box text-blue-600 text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Completed</p>
                        <p class="text-3xl font-bold text-green-600"><?php echo $stats['completed_deliveries']; ?></p>
                    </div>
                    <div class="bg-green-100 p-4 rounded-lg">
                        <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Total Revenue</p>
                        <p class="text-3xl font-bold text-amber-900"><?php echo formatCurrency($stats['total_revenue'] ?? 0); ?></p>
                    </div>
                    <div class="bg-amber-100 p-4 rounded-lg">
                        <i class="fas fa-money-bill-wave text-amber-600 text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Avg Order Value</p>
                        <p class="text-3xl font-bold text-purple-600"><?php echo formatCurrency($stats['average_order_value'] ?? 0); ?></p>
                    </div>
                    <div class="bg-purple-100 p-4 rounded-lg">
                        <i class="fas fa-chart-line text-purple-600 text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status Breakdown -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Delivery Status Breakdown</h3>
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Pending</span>
                        <span class="font-bold text-yellow-600"><?php echo $stats['pending_deliveries']; ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Approved</span>
                        <span class="font-bold text-green-600"><?php echo $stats['approved_deliveries']; ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Completed</span>
                        <span class="font-bold text-blue-600"><?php echo $stats['completed_deliveries']; ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Rejected</span>
                        <span class="font-bold text-red-600"><?php echo $stats['rejected_deliveries']; ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Cancelled</span>
                        <span class="font-bold text-gray-600"><?php echo $stats['cancelled_deliveries']; ?></span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Payment Methods</h3>
                <?php if (empty($payment_methods)): ?>
                    <p class="text-gray-500 text-center py-8">No payment data available</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($payment_methods as $method): ?>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <i class="fas fa-<?php echo $method['payment_method'] === 'cash' ? 'money-bill' : 'credit-card'; ?> text-amber-600 mr-3"></i>
                                <span class="text-gray-600 capitalize"><?php echo htmlspecialchars($method['payment_method']); ?></span>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-gray-800"><?php echo formatCurrency($method['total_amount']); ?></p>
                                <p class="text-xs text-gray-500"><?php echo $method['count']; ?> transactions</p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Revenue by Service Type -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Revenue by Service Type</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Service</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Bookings</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Revenue</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">% of Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php 
                        $total_revenue = $stats['total_revenue'] ?? 1;
                        foreach ($service_revenue as $service): 
                            $percentage = $total_revenue > 0 ? ($service['revenue'] / $total_revenue) * 100 : 0;
                        ?>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900"><?php echo htmlspecialchars($service['service_name']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars($service['service_type']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-900"><?php echo $service['total_bookings']; ?></td>
                            <td class="px-6 py-4 text-sm font-bold text-amber-900"><?php echo formatCurrency($service['revenue']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-600"><?php echo number_format($percentage, 1); ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Customers -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Top 10 Customers</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Rank</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Customer</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Total Orders</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Total Spent</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php 
                        $rank = 1;
                        foreach ($top_customers as $customer): 
                        ?>
                        <tr>
                            <td class="px-6 py-4 text-sm font-bold text-amber-700">#<?php echo $rank++; ?></td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900"><?php echo htmlspecialchars($customer['name']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars($customer['email']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-900"><?php echo $customer['total_orders']; ?></td>
                            <td class="px-6 py-4 text-sm font-bold text-amber-900"><?php echo formatCurrency($customer['total_spent']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Customer Feedback Summary -->
        <?php if ($feedback_stats && $feedback_stats['total_feedback'] > 0): ?>
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Customer Feedback Summary</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <div class="text-center mb-4">
                        <p class="text-5xl font-bold text-amber-900"><?php echo number_format($feedback_stats['average_rating'], 1); ?></p>
                        <p class="text-gray-600">Average Rating</p>
                        <div class="flex justify-center mt-2">
                            <?php 
                            $avg_rating = round($feedback_stats['average_rating']);
                            for ($i = 1; $i <= 5; $i++): 
                            ?>
                                <i class="fas fa-star <?php echo $i <= $avg_rating ? 'text-yellow-500' : 'text-gray-300'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
                <div>
                    <div class="space-y-2">
                        <?php for ($i = 5; $i >= 1; $i--): 
                            $count = $feedback_stats[$i === 5 ? 'five_star' : ($i === 4 ? 'four_star' : ($i === 3 ? 'three_star' : ($i === 2 ? 'two_star' : 'one_star')))];
                            $percentage = ($count / $feedback_stats['total_feedback']) * 100;
                        ?>
                        <div class="flex items-center gap-2">
                            <span class="text-sm text-gray-600 w-12"><?php echo $i; ?> Star</span>
                            <div class="flex-1 bg-gray-200 rounded-full h-4">
                                <div class="bg-yellow-500 h-4 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                            <span class="text-sm text-gray-600 w-16 text-right"><?php echo $count; ?> (<?php echo number_format($percentage, 1); ?>%)</span>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Daily Trends -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Daily Revenue Trend</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Orders</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($daily_trends as $trend): ?>
                        <tr>
                            <td class="px-6 py-4 text-sm text-gray-900"><?php echo formatDate($trend['order_date']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-900"><?php echo $trend['orders_count']; ?></td>
                            <td class="px-6 py-4 text-sm font-bold text-amber-900"><?php echo formatCurrency($trend['daily_revenue']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Report Footer -->
        <div class="bg-white rounded-xl shadow-lg p-6 text-center">
            <p class="text-gray-600">Report Generated: <?php echo date('F d, Y h:i A'); ?></p>
            <p class="text-sm text-gray-500 mt-2"><?php echo SITE_NAME; ?> - Business Analytics System</p>
        </div>
    </div>

    <script>
        // Auto-adjust print layout
        window.onbeforeprint = function() {
            document.title = "<?php echo SITE_NAME; ?> - Report <?php echo date('Y-m-d'); ?>";
        };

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
