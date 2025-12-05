<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || isAdmin()) { redirect('/auth/login.php'); }

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();

$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

$query = "SELECT d.*, ds.service_name, ds.service_type, p.payment_method, p.payment_status as payment_completed
          FROM deliveries d
          LEFT JOIN delivery_services ds ON d.service_id = ds.id
          LEFT JOIN payments p ON d.id = p.delivery_id
          WHERE d.user_id = :user_id";

if ($status_filter !== 'all') { $query .= " AND d.status = :status"; }
if (!empty($search)) { $query .= " AND (d.delivery_type LIKE :search OR d.pickup_address LIKE :search OR d.dropoff_address LIKE :search)"; }
$query .= " ORDER BY d.created_at DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
if ($status_filter !== 'all') { $stmt->bindParam(':status', $status_filter); }
if (!empty($search)) { $search_param = "%$search%"; $stmt->bindParam(':search', $search_param); }
$stmt->execute();
$deliveries = $stmt->fetchAll();

$query = "SELECT name, email FROM users WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$user = $stmt->fetch();

$query = "SELECT COUNT(*) as total, SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
          SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
          SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid,
          SUM(total_cost) as total_spent FROM deliveries WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$stats = $stmt->fetch();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/svg+xml" href="/uploads/favicon.svg">
    <link rel="alternate icon" href="/uploads/webicon.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-r from-red-100 to-red-50">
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
                    <a href="services.php" class="text-gray-600 hover:text-red-600 flex items-center gap-2">
                        <i class="fas fa-th-large"></i>Services
                    </a>
                    <a href="dashboard.php" class="text-red-600 font-semibold flex items-center gap-2">
                        <i class="fas fa-tachometer-alt"></i>Dashboard
                    </a>
                    <a href="profile.php" class="text-gray-600 hover:text-red-600 flex items-center gap-2">
                        <i class="fas fa-user-circle"></i><?php echo htmlspecialchars($user['name']); ?>
                    </a>
                    <a href="notifications.php" class="text-gray-600 hover:text-red-600">
                        <i class="fas fa-bell"></i>
                    </a>
                    <a href="../auth/logout.php" class="text-gray-500 hover:text-red-600">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">My Deliveries</h1>
                <p class="text-gray-500 mt-1">Track and manage your delivery bookings</p>
            </div>
            <a href="book-delivery.php" class="mt-4 md:mt-0 inline-flex items-center bg-red-600 text-white px-5 py-2.5 rounded-lg hover:bg-red-700 transition font-medium shadow-sm">
                <i class="fas fa-plus mr-2"></i>New Booking
            </a>
        </div>

        <?php if ($flash): ?>
        <div class="mb-6 px-4 py-3 rounded-lg <?php echo $flash['type'] === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-2"></i>
            <?php echo $flash['message']; ?>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Total</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total'] ?? 0; ?></p>
                    </div>
                    <div class="bg-blue-100 p-3 rounded-lg"><i class="fas fa-box text-blue-600"></i></div>
                </div>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Pending</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['pending'] ?? 0; ?></p>
                    </div>
                    <div class="bg-yellow-100 p-3 rounded-lg"><i class="fas fa-clock text-yellow-600"></i></div>
                </div>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Completed</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['paid'] ?? 0; ?></p>
                    </div>
                    <div class="bg-green-100 p-3 rounded-lg"><i class="fas fa-check-circle text-green-600"></i></div>
                </div>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Total Spent</p>
                        <p class="text-2xl font-bold text-red-600"><?php echo formatCurrency($stats['total_spent'] ?? 0); ?></p>
                    </div>
                    <div class="bg-red-100 p-3 rounded-lg"><i class="fas fa-peso-sign text-red-600"></i></div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100 mb-6">
            <form method="GET" class="flex flex-col sm:flex-row gap-3">
                <select name="status" onchange="this.form.submit()" class="px-4 py-2 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
                <div class="flex-1 flex gap-2">
                    <input type="text" name="search" placeholder="Search deliveries..." value="<?php echo htmlspecialchars($search); ?>" 
                           class="flex-1 px-4 py-2 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent">
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
        </div>

        <!-- Deliveries List -->
        <?php if (empty($deliveries)): ?>
        <div class="bg-white rounded-xl shadow-sm p-12 text-center border border-gray-100">
            <div class="bg-gray-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-box-open text-gray-400 text-3xl"></i>
            </div>
            <h3 class="text-xl font-semibold text-gray-700 mb-2">No Deliveries Found</h3>
            <p class="text-gray-500 mb-6">Start by booking your first delivery</p>
            <a href="book-delivery.php" class="inline-block bg-red-600 text-white px-6 py-2.5 rounded-lg hover:bg-red-700 transition">
                <i class="fas fa-plus mr-2"></i>Book Delivery
            </a>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">ID</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Service</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Route</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Cost</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($deliveries as $delivery): 
                        $status_styles = [
                            'pending' => 'bg-yellow-50 text-yellow-700 border-yellow-200',
                            'approved' => 'bg-blue-50 text-blue-700 border-blue-200',
                            'rejected' => 'bg-red-50 text-red-700 border-red-200',
                            'paid' => 'bg-green-50 text-green-700 border-green-200',
                            'cancelled' => 'bg-gray-50 text-gray-700 border-gray-200'
                        ];
                        $style = $status_styles[$delivery['status']] ?? $status_styles['pending'];
                        ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 text-sm font-semibold text-gray-800">#<?php echo $delivery['id']; ?></td>
                            <td class="px-6 py-4 text-sm text-gray-700"><?php echo htmlspecialchars($delivery['delivery_type']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <?php echo formatDate($delivery['delivery_date']); ?><br>
                                <span class="text-xs text-gray-400"><?php echo date('h:i A', strtotime($delivery['delivery_time'])); ?></span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-circle text-green-500 text-xs"></i>
                                    <span class="truncate max-w-[100px]" title="<?php echo htmlspecialchars($delivery['pickup_address']); ?>"><?php echo htmlspecialchars(substr($delivery['pickup_address'], 0, 20)); ?>...</span>
                                </div>
                                <div class="flex items-center gap-2 mt-1">
                                    <i class="fas fa-circle text-red-500 text-xs"></i>
                                    <span class="truncate max-w-[100px]" title="<?php echo htmlspecialchars($delivery['dropoff_address']); ?>"><?php echo htmlspecialchars(substr($delivery['dropoff_address'], 0, 20)); ?>...</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm font-bold text-red-600"><?php echo formatCurrency($delivery['total_cost']); ?></td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 rounded-full text-xs font-medium border <?php echo $style; ?>">
                                    <?php echo ucfirst($delivery['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2">
                                    <?php if ($delivery['status'] === 'approved' && $delivery['payment_status'] === 'unpaid'): ?>
                                    <a href="payment.php?id=<?php echo $delivery['id']; ?>" class="p-2 bg-green-100 text-green-600 rounded-lg hover:bg-green-200 transition" title="Pay Now">
                                        <i class="fas fa-credit-card"></i>
                                    </a>
                                    <?php endif; ?>
                                    <?php if ($delivery['status'] === 'paid'): ?>
                                    <a href="download-receipt.php?id=<?php echo $delivery['id']; ?>" class="p-2 bg-blue-100 text-blue-600 rounded-lg hover:bg-blue-200 transition" title="Receipt">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <?php endif; ?>
                                    <a href="view-delivery.php?id=<?php echo $delivery['id']; ?>" class="p-2 bg-gray-100 text-gray-600 rounded-lg hover:bg-gray-200 transition" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="track-delivery.php?id=<?php echo $delivery['id']; ?>" class="p-2 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition" title="Track">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </a>
                                    <?php if ($delivery['status'] === 'pending'): ?>
                                    <a href="cancel-delivery.php?id=<?php echo $delivery['id']; ?>" onclick="return confirm('Cancel this delivery?')" class="p-2 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition" title="Cancel">
                                        <i class="fas fa-times"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Feedback Modal -->
    <div id="feedbackModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-8 transform transition-all">
            <div class="text-center mb-6">
                <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check-circle text-green-600 text-4xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Payment Submitted!</h3>
                <p class="text-gray-600">How was your experience?</p>
            </div>

            <form method="POST" action="feedback.php" class="space-y-6">
                <input type="hidden" name="delivery_id" value="<?php echo $_SESSION['feedback_delivery_id'] ?? 0; ?>">
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-3">Rate Your Experience</label>
                    <div class="flex justify-center space-x-2">
                        <input type="radio" name="rating" value="1" id="star1" class="hidden peer/1" required>
                        <label for="star1" class="cursor-pointer text-3xl text-gray-300 hover:text-yellow-400 peer-checked/1:text-yellow-400">★</label>
                        
                        <input type="radio" name="rating" value="2" id="star2" class="hidden peer/2">
                        <label for="star2" class="cursor-pointer text-3xl text-gray-300 hover:text-yellow-400 peer-checked/2:text-yellow-400">★</label>
                        
                        <input type="radio" name="rating" value="3" id="star3" class="hidden peer/3">
                        <label for="star3" class="cursor-pointer text-3xl text-gray-300 hover:text-yellow-400 peer-checked/3:text-yellow-400">★</label>
                        
                        <input type="radio" name="rating" value="4" id="star4" class="hidden peer/4">
                        <label for="star4" class="cursor-pointer text-3xl text-gray-300 hover:text-yellow-400 peer-checked/4:text-yellow-400">★</label>
                        
                        <input type="radio" name="rating" value="5" id="star5" class="hidden peer/5">
                        <label for="star5" class="cursor-pointer text-3xl text-gray-300 hover:text-yellow-400 peer-checked/5:text-yellow-400">★</label>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Share Your Feedback (Optional)</label>
                    <textarea name="comment" rows="4" 
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent resize-none"
                              placeholder="Tell us about your experience..."></textarea>
                </div>

                <div class="flex gap-3">
                    <button type="button" onclick="skipFeedback()" 
                            class="flex-1 px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 font-semibold transition">
                        Skip
                    </button>
                    <button type="submit" 
                            class="flex-1 px-6 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold transition">
                        Submit Feedback
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Star rating functionality
        const stars = document.querySelectorAll('label[for^="star"]');
        stars.forEach((star, index) => {
            star.addEventListener('click', function() {
                stars.forEach((s, i) => {
                    if (i <= index) {
                        s.classList.add('text-yellow-400');
                        s.classList.remove('text-gray-300');
                    } else {
                        s.classList.remove('text-yellow-400');
                        s.classList.add('text-gray-300');
                    }
                });
            });
        });

        function skipFeedback() {
            document.getElementById('feedbackModal').classList.add('hidden');
            window.location.href = 'dashboard.php';
        }

        <?php if (isset($_SESSION['show_feedback']) && $_SESSION['show_feedback']): ?>
            document.getElementById('feedbackModal').classList.remove('hidden');
            <?php unset($_SESSION['show_feedback']); ?>
        <?php endif; ?>
    </script>
</body>
</html>
