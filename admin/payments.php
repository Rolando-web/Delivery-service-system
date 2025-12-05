<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) { redirect('/auth/login.php'); }

$database = new Database();
$db = $database->getConnection();

// Approve/Reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentId = (int)($_POST['payment_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($paymentId && in_array($action, ['approve','reject'])) {
        try {
            $db->beginTransaction();
            // Get payment + delivery id
            $stmt = $db->prepare("SELECT id, delivery_id FROM payments WHERE id = :id AND payment_status = 'pending'");
            $stmt->bindParam(':id', $paymentId);
            $stmt->execute();
            $pay = $stmt->fetch();
            if (!$pay) { throw new Exception('Payment not found'); }

            if ($action === 'approve') {
                // Mark payment completed
                $stmt = $db->prepare("UPDATE payments SET payment_status = 'completed' WHERE id = :id");
                $stmt->bindParam(':id', $paymentId);
                $stmt->execute();
                // Mark delivery paid
                $stmt = $db->prepare("UPDATE deliveries SET payment_status = 'paid', status = 'paid' WHERE id = :delivery_id");
                $stmt->bindParam(':delivery_id', $pay['delivery_id']);
                $stmt->execute();
                // Notify user of approval
                $stmt = $db->prepare("INSERT INTO notifications (user_id, admin_id, type, message, delivery_id, is_read) VALUES (:user_id, :admin_id, 'payment_approved', 'Your payment has been approved', :delivery_id, FALSE)");
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->bindParam(':admin_id', $_SESSION['user_id']);
                $stmt->bindParam(':delivery_id', $pay['delivery_id']);
                $stmt->execute();
            } else {
                // Mark payment failed
                $stmt = $db->prepare("UPDATE payments SET payment_status = 'failed' WHERE id = :id");
                $stmt->bindParam(':id', $paymentId);
                $stmt->execute();
                // Notify user of rejection
                $stmt = $db->prepare("INSERT INTO notifications (user_id, admin_id, type, message, delivery_id, is_read) VALUES (:user_id, :admin_id, 'payment_rejected', 'Your payment was rejected. Please resubmit.', :delivery_id, FALSE)");
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->bindParam(':admin_id', $_SESSION['user_id']);
                $stmt->bindParam(':delivery_id', $pay['delivery_id']);
                $stmt->execute();
            }
            $db->commit();
            setFlashMessage('success', 'Payment ' . ($action === 'approve' ? 'approved' : 'rejected'));
        } catch (Exception $e) {
            $db->rollBack();
            setFlashMessage('error', 'Action failed');
        }
        redirect('/admin/payments.php');
    }
}

// List pending payments
$stmt = $db->query("SELECT p.id, p.delivery_id, p.amount, p.payment_method, p.transaction_id, p.payment_date,
                           d.user_id, d.pickup_address, d.dropoff_address
                    FROM payments p
                    JOIN deliveries d ON p.delivery_id = d.id
                    WHERE p.payment_status = 'pending'
                    ORDER BY p.payment_date DESC");
$rows = $stmt->fetchAll();

// List payment history (completed and failed)
$stmtHistory = $db->query("SELECT p.id, p.delivery_id, p.amount, p.payment_method, p.transaction_id, p.payment_date, p.payment_status,
                           d.user_id, d.pickup_address, d.dropoff_address
                    FROM payments p
                    JOIN deliveries d ON p.delivery_id = d.id
                    WHERE p.payment_status IN ('completed', 'failed')
                    ORDER BY p.payment_date DESC
                    LIMIT 50");
$historyRows = $stmtHistory->fetchAll();
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Pending Payments - <?php echo SITE_NAME; ?></title>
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
            <a href="payments.php" class="flex items-center px-3 py-2 rounded-lg text-white bg-red-700/50 font-semibold">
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
        <div class="max-w-6xl mx-auto px-4">
            <div class="mb-6">
                <a href="dashboard.php" class="text-gray-500 hover:text-red-600 text-sm"><i class="fas fa-arrow-left mr-1"></i>Back to Dashboard</a>
            </div>

            <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
                <div class="bg-red-600 text-white p-6">
                    <h2 class="text-2xl font-bold"><i class="fas fa-receipt mr-3"></i>Pending Payments</h2>
                    <p class="text-red-100 mt-1">Verify proofs and approve or reject</p>
                </div>
            <?php if ($flash): ?>
            <div class="m-6 <?php echo $flash['type']==='success'?'bg-green-50 border border-green-200 text-green-700':'bg-red-50 border border-red-200 text-red-700'; ?> px-4 py-3 rounded-lg">
                <p><?php echo htmlspecialchars($flash['message']); ?></p>
            </div>
            <?php endif; ?>
            <div class="p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500">
                                <th class="py-2">ID</th>
                                <th class="py-2">Delivery</th>
                                <th class="py-2">Amount</th>
                                <th class="py-2">Method</th>
                                <th class="py-2">Proof</th>
                                <th class="py-2">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                            <tr class="border-t">
                                <td class="py-3">#<?php echo $r['id']; ?></td>
                                <td class="py-3">#<?php echo $r['delivery_id']; ?></td>
                                <td class="py-3 font-semibold text-red-600"><?php echo formatCurrency($r['amount']); ?></td>
                                <td class="py-3">
                                    <?php 
                                    $method = $r['payment_method'];
                                    // If empty, try to extract from transaction_id
                                    if (empty($method) && strpos($r['transaction_id'], '_TXN') !== false) {
                                        $method = explode('_TXN', $r['transaction_id'])[0];
                                    } elseif ($method === 'online') {
                                        $method = 'GCASH/PAYMAYA';
                                    }
                                    echo strtoupper($method);
                                    ?>
                                </td>
                                <td class="py-3">
                                    <?php if (strpos($r['transaction_id'], '/uploads/payments/') === 0): ?>
                                        <a href="..<?php echo htmlspecialchars($r['transaction_id']); ?>" target="_blank" class="text-blue-600 hover:underline">
                                            <i class="fas fa-image mr-1"></i>View Image
                                        </a>
                                    <?php elseif (strpos($r['transaction_id'], 'IMG:') === 0): 
                                        $path = substr($r['transaction_id'], 4);
                                    ?>
                                        <a class="text-blue-600 hover:underline" target="_blank" href="<?php echo htmlspecialchars($path); ?>">
                                            <i class="fas fa-image mr-1"></i>View Receipt
                                        </a>
                                    <?php else: ?>
                                        <span class="text-gray-500 italic text-sm">No image uploaded</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="payment_id" value="<?php echo (int)$r['id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button class="px-3 py-2 rounded bg-green-600 text-white hover:bg-green-700"><i class="fas fa-check mr-1"></i>Approve</button>
                                    </form>
                                    <form method="POST" class="inline ml-2">
                                        <input type="hidden" name="payment_id" value="<?php echo (int)$r['id']; ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button class="px-3 py-2 rounded bg-gray-200 text-gray-800 hover:bg-gray-300"><i class="fas fa-times mr-1"></i>Reject</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (empty($rows)): ?>
                    <p class="text-center text-gray-500 py-6">No pending payments.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Payment History -->
        <div class="max-w-6xl mx-auto px-4 mt-8">
            <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
                <div class="bg-gradient-to-r from-gray-600 to-gray-700 text-white p-6">
                    <h2 class="text-2xl font-bold"><i class="fas fa-history mr-3"></i>Payment History</h2>
                    <p class="text-gray-100 mt-1">Recently completed and rejected payments</p>
                </div>
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-500">
                                    <th class="py-2">ID</th>
                                    <th class="py-2">Delivery</th>
                                    <th class="py-2">Amount</th>
                                    <th class="py-2">Method</th>
                                    <th class="py-2">Date</th>
                                    <th class="py-2">Status</th>
                                    <th class="py-2">Proof</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historyRows as $h): ?>
                                <tr class="border-t">
                                    <td class="py-3">#<?php echo $h['id']; ?></td>
                                    <td class="py-3">#<?php echo $h['delivery_id']; ?></td>
                                    <td class="py-3 font-semibold text-red-600"><?php echo formatCurrency($h['amount']); ?></td>
                                    <td class="py-3">
                                        <?php 
                                        $method = $h['payment_method'];
                                        if (empty($method) && strpos($h['transaction_id'], '_TXN') !== false) {
                                            $method = explode('_TXN', $h['transaction_id'])[0];
                                        } elseif ($method === 'online') {
                                            $method = 'GCASH/PAYMAYA';
                                        }
                                        echo strtoupper($method);
                                        ?>
                                    </td>
                                    <td class="py-3 text-gray-600"><?php echo date('M j, Y g:i A', strtotime($h['payment_date'])); ?></td>
                                    <td class="py-3">
                                        <?php if ($h['payment_status'] === 'completed'): ?>
                                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                                <i class="fas fa-check-circle mr-1"></i>Approved
                                            </span>
                                        <?php else: ?>
                                            <span class="px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                                <i class="fas fa-times-circle mr-1"></i>Rejected
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3">
                                        <?php if (strpos($h['transaction_id'], '/uploads/payments/') === 0): ?>
                                            <a href="..<?php echo htmlspecialchars($h['transaction_id']); ?>" target="_blank" class="text-blue-600 hover:underline text-xs">
                                                <i class="fas fa-image mr-1"></i>View
                                            </a>
                                        <?php else: ?>
                                            <span class="text-gray-400 italic text-xs">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (empty($historyRows)): ?>
                        <p class="text-center text-gray-500 py-6">No payment history yet.</p>
                    <?php endif; ?>
                </div>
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
