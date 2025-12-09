<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || isAdmin()) { redirect('/auth/login.php'); }

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();
$delivery_id = $_GET['id'] ?? 0;

$query = "SELECT d.*, ds.service_name as service_name, u.name as user_name, u.email, p.payment_method, p.transaction_id, p.payment_date as payment_date
          FROM deliveries d 
          LEFT JOIN delivery_services ds ON d.service_id = ds.id 
          LEFT JOIN users u ON d.user_id = u.id
          LEFT JOIN payments p ON d.id = p.delivery_id
          WHERE d.id = :id AND d.user_id = :user_id AND d.status = 'paid'";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $delivery_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    setFlashMessage('error', 'Receipt not available');
    redirect('/user/dashboard.php');
}
$delivery = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Receipt #<?php echo $delivery_id; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
            .receipt-card { box-shadow: none !important; border: none !important; }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-2xl mx-auto px-4">
        <div class="mb-6 no-print">
            <a href="dashboard.php" class="text-gray-500 hover:text-red-600 text-sm"><i class="fas fa-arrow-left mr-1"></i>Back to Dashboard</a>
        </div>

        <div class="receipt-card bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <!-- Header -->
            <div class="bg-red-600 px-6 py-6 text-center text-white">
                <div class="flex justify-center items-center gap-2 mb-2">
                    <i class="fas fa-truck text-2xl"></i>
                    <span class="text-2xl font-bold"><?php echo SITE_NAME; ?></span>
                </div>
                <p class="text-red-100 text-sm">Delivery Receipt</p>
            </div>

            <div class="p-6">
                <!-- Receipt Number -->
                <div class="text-center border-b border-dashed border-gray-200 pb-4 mb-4">
                    <p class="text-gray-500 text-sm">Receipt No.</p>
                    <p class="text-2xl font-bold text-gray-800">#<?php echo str_pad($delivery_id, 6, '0', STR_PAD_LEFT); ?></p>
                    <p class="text-gray-500 text-sm mt-1"><?php echo date('F d, Y h:i A', strtotime($delivery['payment_date'] ?? $delivery['created_at'])); ?></p>
                </div>

                <!-- Customer Info -->
                <div class="bg-gray-50 rounded-lg p-4 mb-4">
                    <h3 class="font-semibold text-gray-800 mb-2"><i class="fas fa-user mr-2 text-red-600"></i>Customer Details</h3>
                    <p class="text-gray-700"><?php echo htmlspecialchars($delivery['user_name']); ?></p>
                    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($delivery['email']); ?></p>
                </div>

                <!-- Delivery Details -->
                <div class="space-y-3 mb-4">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Service:</span>
                        <span class="font-medium text-gray-800"><?php echo htmlspecialchars($delivery['service_name']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Pickup:</span>
                        <span class="font-medium text-gray-800 text-right max-w-[60%]"><?php echo htmlspecialchars($delivery['pickup_address']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Delivery:</span>
                        <span class="font-medium text-gray-800 text-right max-w-[60%]"><?php echo htmlspecialchars($delivery['dropoff_address']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Package Details:</span>
                        <span class="font-medium text-gray-800 text-right max-w-[60%]"><?php echo htmlspecialchars($delivery['package_details'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Payment Method:</span>
                        <span class="font-medium text-gray-800">
                            <?php 
                            $method = $delivery['payment_method'];
                            // If empty, try to extract from transaction_id
                            if (empty($method) && !empty($delivery['transaction_id']) && strpos($delivery['transaction_id'], '_TXN') !== false) {
                                $method = explode('_TXN', $delivery['transaction_id'])[0];
                            } elseif (empty($method)) {
                                $method = 'CASH';
                            }
                            echo strtoupper($method);
                            ?>
                        </span>
                    </div>
                    <?php if ($delivery['transaction_id']): ?>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Transaction ID:</span>
                        <span class="font-medium text-gray-800"><?php echo $delivery['transaction_id']; ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Total -->
                <div class="border-t border-dashed border-gray-200 pt-4">
                    <div class="flex justify-between items-center">
                        <span class="text-lg font-semibold text-gray-800">Total Paid</span>
                        <span class="text-2xl font-bold text-red-600"><?php echo formatCurrency($delivery['total_cost']); ?></span>
                    </div>
                </div>

                <!-- Status Badge -->
                <div class="text-center mt-6">
                    <span class="inline-flex items-center px-4 py-2 bg-green-100 text-green-700 rounded-full font-semibold">
                        <i class="fas fa-check-circle mr-2"></i>PAID
                    </span>
                </div>

                <!-- Footer -->
                <div class="text-center text-gray-400 text-xs mt-6 pt-4 border-t border-gray-100">
                    <p>Thank you for choosing <?php echo SITE_NAME; ?>!</p>
                    <p class="mt-1">For support, contact us at support@pikigo.com</p>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex gap-4 mt-6 no-print">
            <button onclick="window.print()" class="flex-1 bg-red-600 text-white py-3 rounded-lg hover:bg-red-700 transition font-medium">
                <i class="fas fa-print mr-2"></i>Print Receipt
            </button>
            <a href="dashboard.php" class="flex-1 text-center bg-gray-100 text-gray-700 py-3 rounded-lg hover:bg-gray-200 font-medium">
                Back to Dashboard
            </a>
        </div>
    </div>
</body>
</html>
