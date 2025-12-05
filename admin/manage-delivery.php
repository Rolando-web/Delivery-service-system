<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('/auth/login.php');
}

$database = new Database();
$db = $database->getConnection();

$delivery_id = $_GET['id'] ?? 0;

// Get delivery details
$query = "SELECT d.*, u.name as user_name, u.email as user_email, u.phone as user_phone,
          ds.service_name, ds.service_type
          FROM deliveries d
          JOIN users u ON d.user_id = u.id
          JOIN delivery_services ds ON d.service_id = ds.id
          WHERE d.id = :delivery_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':delivery_id', $delivery_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    setFlashMessage('error', 'Delivery not found');
    redirect('/admin/dashboard.php');
}

$delivery = $stmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        $db->beginTransaction();
        
        if ($action === 'approve') {
            $query = "UPDATE deliveries SET status = 'approved' WHERE id = :delivery_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':delivery_id', $delivery_id);
            $stmt->execute();
            
            // Notify user
            $message = "Your delivery request #$delivery_id has been approved!";
            $query = "INSERT INTO notifications (user_id, type, message, delivery_id, is_read) 
                     VALUES (:user_id, 'delivery_approved', :message, :delivery_id, FALSE)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $delivery['user_id']);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':delivery_id', $delivery_id);
            $stmt->execute();
            
            $db->commit();
            setFlashMessage('success', 'Delivery approved successfully');
            redirect('/admin/dashboard.php');
            
        } elseif ($action === 'reject') {
            $reason = sanitizeInput($_POST['reject_reason'] ?? 'Not specified');
            
            $query = "UPDATE deliveries SET status = 'rejected', admin_notes = :reason WHERE id = :delivery_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':reason', $reason);
            $stmt->bindParam(':delivery_id', $delivery_id);
            $stmt->execute();
            
            // Notify user
            $message = "Your delivery request #$delivery_id has been rejected. Reason: $reason";
            $query = "INSERT INTO notifications (user_id, type, message, delivery_id, is_read) 
                     VALUES (:user_id, 'delivery_rejected', :message, :delivery_id, FALSE)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $delivery['user_id']);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':delivery_id', $delivery_id);
            $stmt->execute();
            
            $db->commit();
            setFlashMessage('success', 'Delivery rejected');
            redirect('/admin/dashboard.php');
            
        } elseif ($action === 'assign_courier') {
            $courier_name = sanitizeInput($_POST['courier_name']);
            $courier_phone = sanitizeInput($_POST['courier_phone']);
            $notes = sanitizeInput($_POST['notes'] ?? '');
            
            if (empty($courier_name) || empty($courier_phone)) {
                $errors[] = "Courier name and phone are required";
            } else {
                $query = "UPDATE deliveries SET courier_name = :courier_name, courier_phone = :courier_phone, admin_notes = :notes 
                         WHERE id = :delivery_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':courier_name', $courier_name);
                $stmt->bindParam(':courier_phone', $courier_phone);
                $stmt->bindParam(':notes', $notes);
                $stmt->bindParam(':delivery_id', $delivery_id);
                $stmt->execute();
                
                // Notify user
                $message = "Courier assigned for delivery #$delivery_id: $courier_name";
                $query = "INSERT INTO notifications (user_id, type, message, delivery_id, is_read) 
                         VALUES (:user_id, 'courier_assigned', :message, :delivery_id, FALSE)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $delivery['user_id']);
                $stmt->bindParam(':message', $message);
                $stmt->bindParam(':delivery_id', $delivery_id);
                $stmt->execute();
                
                $db->commit();
                setFlashMessage('success', 'Courier assigned successfully');
                redirect('/admin/dashboard.php');
            }
        } elseif ($action === 'update_cost') {
            $new_cost = $_POST['total_cost'] ?? 0;
            
            if ($new_cost <= 0) {
                $errors[] = "Invalid cost amount";
            } else {
                $query = "UPDATE deliveries SET total_cost = :total_cost WHERE id = :delivery_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':total_cost', $new_cost);
                $stmt->bindParam(':delivery_id', $delivery_id);
                $stmt->execute();
                
                $db->commit();
                setFlashMessage('success', 'Cost updated successfully');
                
                // Refresh data
                header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . $delivery_id);
                exit();
            }
        } elseif ($action === 'mark_delivered') {
            $note = sanitizeInput($_POST['delivered_note'] ?? 'Drop-off confirmed');
            // Mark as delivered by updating admin notes and keeping status as 'paid' if already paid, else keep current status
            $query = "UPDATE deliveries SET admin_notes = CONCAT(IFNULL(admin_notes,''), '\n[Drop-off] ', :note), updated_at = CURRENT_TIMESTAMP WHERE id = :delivery_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':note', $note);
            $stmt->bindParam(':delivery_id', $delivery_id);
            $stmt->execute();

            // Notify user
            $message = "Your delivery #$delivery_id has been dropped off.";
            $query = "INSERT INTO notifications (user_id, admin_id, type, message, delivery_id, is_read) 
                     VALUES (:user_id, :admin_id, 'delivery_completed', :message, :delivery_id, FALSE)";
            $stmt = $db->prepare($query);
            $admin_id = $_SESSION['user_id'];
            $stmt->bindParam(':user_id', $delivery['user_id']);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':delivery_id', $delivery_id);
            $stmt->execute();

            $db->commit();
            setFlashMessage('success', 'Drop-off confirmed and user notified');
            // Refresh page to show updated notes
            header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . $delivery_id);
            exit();
        }
    } catch (PDOException $e) {
        $db->rollBack();
        error_log($e->getMessage());
        $errors[] = "An error occurred. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Manage Delivery - <?php echo SITE_NAME; ?></title>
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
    <header class="coffee-sidebar shadow-lg md:hidden">
        <div class="px-4 py-3 flex items-center justify-between">
            <button id="mobile-menu-btn" class="p-2 rounded-md text-red-100 hover:bg-red-700 focus:outline-none">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <div class="flex items-center">
                <i class="fas fa-gear text-white text-xl mr-2"></i>
                <span class="text-lg font-serif font-bold text-white">Admin Panel</span>
            </div>
            <span class="text-red-100 text-sm"><i class="fas fa-user-shield"></i></span>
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
    <div class="max-w-6xl mx-auto px-4">

        <?php if (!empty($errors)): ?>
        <div class="mb-6 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg">
            <ul class="list-disc list-inside">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Delivery Details -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-xl p-8">
                    <div class="flex justify-between items-start mb-6">
                        <div>
                            <h2 class="text-3xl font-serif font-bold text-amber-900">Delivery #<?php echo $delivery['id']; ?></h2>
                            <p class="text-gray-600 mt-2">Manage delivery request</p>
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

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div class="space-y-4">
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <p class="text-sm text-gray-500 mb-1">Customer</p>
                                <p class="font-semibold text-lg"><?php echo htmlspecialchars($delivery['user_name']); ?></p>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($delivery['user_email']); ?></p>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($delivery['user_phone']); ?></p>
                            </div>

                            <div class="bg-gray-50 p-4 rounded-lg">
                                <p class="text-sm text-gray-500 mb-1">Service Type</p>
                                <p class="font-semibold"><?php echo htmlspecialchars($delivery['delivery_type']); ?></p>
                            </div>

                            <div class="bg-gray-50 p-4 rounded-lg">
                                <p class="text-sm text-gray-500 mb-1">Date & Time</p>
                                <p class="font-semibold"><?php echo formatDate($delivery['delivery_date']); ?></p>
                                <p class="text-gray-700"><?php echo date('h:i A', strtotime($delivery['delivery_time'])); ?></p>
                                <p class="text-sm text-gray-600">Window: <?php echo htmlspecialchars($delivery['window']); ?></p>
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
                        </div>
                    </div>

                    <?php if (!empty($delivery['special_instructions'])): ?>
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                        <p class="text-sm text-gray-500 mb-1">Special Instructions</p>
                        <p class="font-semibold"><?php echo htmlspecialchars($delivery['special_instructions']); ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Update Cost -->
                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-6 mb-6">
                        <form method="POST" class="flex items-end gap-4">
                            <input type="hidden" name="action" value="update_cost">
                            <div class="flex-1">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Total Cost</label>
                                <input type="number" name="total_cost" step="0.01" value="<?php echo $delivery['total_cost']; ?>" required
                                       class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-amber-500">
                            </div>
                            <button type="submit" class="px-6 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-semibold">
                                Update Cost
                            </button>
                        </form>
                    </div>

                    <!-- Courier Assignment -->
                    <?php if ($delivery['status'] === 'approved' || $delivery['status'] === 'paid'): ?>
                    <div class="bg-green-50 border border-green-200 rounded-lg p-6">
                        <h3 class="text-lg font-bold mb-4">Assign Courier</h3>
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="action" value="assign_courier">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Courier Name</label>
                                <input type="text" name="courier_name" value="<?php echo htmlspecialchars($delivery['courier_name'] ?? ''); ?>" required
                                       class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-green-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Courier Phone</label>
                                <input type="tel" name="courier_phone" value="<?php echo htmlspecialchars($delivery['courier_phone'] ?? ''); ?>" required
                                       class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-green-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                                <textarea name="notes" rows="2"
                                          class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-green-500"><?php echo htmlspecialchars($delivery['admin_notes'] ?? ''); ?></textarea>
                            </div>
                            <button type="submit" class="w-full bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 font-semibold">
                                <i class="fas fa-user-check mr-2"></i>Assign Courier
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions Panel -->
            <div class="space-y-6">
                <!-- Quick Actions -->
                <?php if ($delivery['status'] === 'pending'): ?>
                <div class="bg-white rounded-2xl shadow-xl p-6">
                    <h3 class="text-lg font-bold mb-4">Quick Actions</h3>
                    
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="w-full bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 font-semibold">
                            <i class="fas fa-check mr-2"></i>Approve
                        </button>
                    </form>

                    <form method="POST" class="space-y-4 mt-4" onsubmit="return confirm('Are you sure you want to reject this delivery?')">
                        <input type="hidden" name="action" value="reject">
                        <button type="submit" class="w-full bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 font-semibold">
                            <i class="fas fa-times mr-2"></i>Reject
                        </button>
                              <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Rejection Reason</label>
                            <textarea name="reject_reason" rows="3" required
                                      class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500"
                                      placeholder="Please specify reason..."></textarea>
                        </div>
                    </form>
                </div>
                <?php endif; ?>

                <!-- Drop-off Confirmation -->
                <?php if (in_array($delivery['status'], ['approved','paid'])): ?>
                <div class="bg-white rounded-2xl shadow-xl p-6">
                    <h3 class="text-lg font-bold mb-4">Drop-off Confirmation</h3>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="mark_delivered">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Note (optional)</label>
                            <textarea name="delivered_note" rows="2" class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-red-500" placeholder="Any remarks about the drop-off..."></textarea>
                        </div>
                        <button type="submit" class="w-full bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 font-semibold">
                            <i class="fas fa-location-dot mr-2"></i>Confirm Drop-off
                        </button>
                    </form>
                    <p class="text-xs text-gray-500 mt-2">This records drop-off in notes and notifies the customer.</p>
                </div>
                <?php endif; ?>

                <!-- Timeline -->
                <div class="bg-white rounded-2xl shadow-xl p-6">
                    <h3 class="text-lg font-bold mb-4">Timeline</h3>
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <div class="bg-blue-100 p-2 rounded-full mr-3">
                                <i class="fas fa-plus text-blue-600"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-sm">Created</p>
                                <p class="text-xs text-gray-500"><?php echo formatDateTime($delivery['created_at']); ?></p>
                            </div>
                        </div>

                        <?php if ($delivery['status'] !== 'pending'): ?>
                        <div class="flex items-start">
                            <div class="bg-<?php echo $delivery['status'] === 'approved' || $delivery['status'] === 'paid' ? 'green' : 'red'; ?>-100 p-2 rounded-full mr-3">
                                <i class="fas fa-<?php echo $delivery['status'] === 'approved' || $delivery['status'] === 'paid' ? 'check' : 'times'; ?> text-<?php echo $delivery['status'] === 'approved' || $delivery['status'] === 'paid' ? 'green' : 'red'; ?>-600"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-sm"><?php echo ucfirst($delivery['status']); ?></p>
                                <p class="text-xs text-gray-500"><?php echo formatDateTime($delivery['updated_at']); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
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
