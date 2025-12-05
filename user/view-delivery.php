<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || isAdmin()) { redirect('/auth/login.php'); }

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();
$delivery_id = $_GET['id'] ?? 0;

$query = "SELECT d.*, u.name as user_name, u.email as user_email, u.phone as user_phone, ds.service_name, ds.service_type
          FROM deliveries d JOIN users u ON d.user_id = u.id JOIN delivery_services ds ON d.service_id = ds.id
          WHERE d.id = :delivery_id AND d.user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':delivery_id', $delivery_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

if ($stmt->rowCount() == 0) { setFlashMessage('error', 'Delivery not found'); redirect('/user/dashboard.php'); }
$delivery = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Delivery Details - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-3xl mx-auto px-4">
        <div class="mb-6">
            <a href="dashboard.php" class="text-gray-500 hover:text-red-600 text-sm">
                <i class="fas fa-arrow-left mr-1"></i>Back to Dashboard
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-8 border border-gray-100">
            <div class="flex justify-between items-start mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Delivery Details</h2>
                    <p class="text-gray-500 mt-1">Order #<?php echo $delivery['id']; ?></p>
                </div>
                <?php
                $status_styles = [
                    'pending' => 'bg-yellow-50 text-yellow-700 border-yellow-200',
                    'approved' => 'bg-blue-50 text-blue-700 border-blue-200',
                    'rejected' => 'bg-red-50 text-red-700 border-red-200',
                    'paid' => 'bg-green-50 text-green-700 border-green-200',
                    'cancelled' => 'bg-gray-50 text-gray-700 border-gray-200'
                ];
                $style = $status_styles[$delivery['status']] ?? $status_styles['pending'];
                ?>
                <span class="px-4 py-2 rounded-full text-sm font-medium border <?php echo $style; ?>">
                    <?php echo ucfirst($delivery['status']); ?>
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-4">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-xs text-gray-500 mb-1">Service Type</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($delivery['delivery_type']); ?></p>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-xs text-gray-500 mb-1">Date & Time</p>
                        <p class="font-semibold text-gray-800"><?php echo formatDate($delivery['delivery_date']); ?></p>
                        <p class="text-gray-600 text-sm"><?php echo date('h:i A', strtotime($delivery['delivery_time'])); ?> - <?php echo htmlspecialchars($delivery['window']); ?></p>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-xs text-gray-500 mb-1">Total Cost</p>
                        <p class="text-2xl font-bold text-red-600"><?php echo formatCurrency($delivery['total_cost']); ?></p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-xs text-gray-500 mb-1"><i class="fas fa-circle text-green-500 text-xs mr-1"></i>Pickup Address</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($delivery['pickup_address']); ?></p>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-xs text-gray-500 mb-1"><i class="fas fa-circle text-red-500 text-xs mr-1"></i>Drop-off Address</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($delivery['dropoff_address']); ?></p>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-xs text-gray-500 mb-1">Package Details</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($delivery['package_details']); ?></p>
                    </div>
                </div>
            </div>

            <?php if (!empty($delivery['courier_name'])): ?>
            <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                <p class="text-xs text-blue-600 mb-1">Assigned Courier</p>
                <p class="font-semibold text-blue-800"><?php echo htmlspecialchars($delivery['courier_name']); ?> - <?php echo htmlspecialchars($delivery['courier_phone']); ?></p>
            </div>
            <?php endif; ?>

            <?php if (!empty($delivery['admin_notes'])): ?>
            <div class="mt-4 p-4 bg-gray-50 border border-gray-200 rounded-lg">
                <p class="text-xs text-gray-500 mb-1">Admin Notes</p>
                <p class="text-gray-800"><?php echo htmlspecialchars($delivery['admin_notes']); ?></p>
            </div>
            <?php endif; ?>

            <div class="mt-8 flex gap-4">
                <?php if ($delivery['status'] === 'approved' && $delivery['payment_status'] === 'unpaid'): ?>
                <a href="payment.php?id=<?php echo $delivery['id']; ?>" class="flex-1 text-center bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 font-medium">
                    <i class="fas fa-credit-card mr-2"></i>Pay Now
                </a>
                <?php endif; ?>
                <?php if ($delivery['status'] === 'paid'): ?>
                <a href="download-receipt.php?id=<?php echo $delivery['id']; ?>" class="flex-1 text-center bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 font-medium">
                    <i class="fas fa-download mr-2"></i>Download Receipt
                </a>
                <?php endif; ?>
                <a href="track-delivery.php?id=<?php echo $delivery['id']; ?>" class="flex-1 text-center bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 font-medium">
                    <i class="fas fa-map-marker-alt mr-2"></i>Track Delivery
                </a>
                <a href="dashboard.php" class="flex-1 text-center bg-gray-100 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-200 font-medium">
                    Back
                </a>
            </div>
        </div>
    </div>
</body>
</html>
