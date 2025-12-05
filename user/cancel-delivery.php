<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || isAdmin()) { redirect('/auth/login.php'); }

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();
$delivery_id = $_GET['id'] ?? 0;

$query = "SELECT d.*, ds.service_name as service_name FROM deliveries d 
          LEFT JOIN delivery_services ds ON d.service_id = ds.id 
          WHERE d.id = :id AND d.user_id = :user_id AND d.status = 'pending'";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $delivery_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    setFlashMessage('error', 'Delivery not found or cannot be cancelled');
    redirect('/user/dashboard.php');
}
$delivery = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $reason = sanitizeInput($_POST['reason'] ?? '');
    $query = "UPDATE deliveries SET status = 'cancelled', notes = CONCAT(IFNULL(notes, ''), :reason) WHERE id = :id";
    $stmt = $db->prepare($query);
    $cancelNote = "\n[Cancelled by user: " . date('Y-m-d H:i') . "] " . $reason;
    $stmt->bindParam(':reason', $cancelNote);
    $stmt->bindParam(':id', $delivery_id);
    
    if ($stmt->execute()) {
        setFlashMessage('success', 'Delivery has been cancelled');
        redirect('/user/dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Cancel Delivery - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-xl mx-auto px-4">
        <div class="mb-6">
            <a href="view-delivery.php?id=<?php echo $delivery_id; ?>" class="text-gray-500 hover:text-red-600 text-sm">
                <i class="fas fa-arrow-left mr-1"></i>Back to Delivery
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="bg-red-600 px-6 py-8 text-center">
                <div class="bg-white/20 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-white text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-white">Cancel Delivery</h2>
                <p class="text-red-100">This action cannot be undone</p>
            </div>

            <div class="p-6">
                <div class="bg-gray-50 rounded-lg p-4 mb-6">
                    <h3 class="font-semibold text-gray-800 mb-3">Delivery Details</h3>
                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <span class="text-gray-500">Order ID:</span>
                            <span class="font-medium text-gray-800 ml-1">#<?php echo $delivery['id']; ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Service:</span>
                            <span class="font-medium text-gray-800 ml-1"><?php echo htmlspecialchars($delivery['service_name']); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">From:</span>
                            <span class="font-medium text-gray-800 ml-1"><?php echo htmlspecialchars($delivery['pickup_address']); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">To:</span>
                            <span class="font-medium text-gray-800 ml-1"><?php echo htmlspecialchars($delivery['dropoff_address']); ?></span>
                        </div>
                        <div class="col-span-2">
                            <span class="text-gray-500">Total:</span>
                            <span class="font-bold text-red-600 ml-1"><?php echo formatCurrency($delivery['total_cost']); ?></span>
                        </div>
                    </div>
                </div>

                <form method="POST">
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Reason for Cancellation (Optional)</label>
                        <textarea name="reason" rows="3" 
                            class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                            placeholder="Please tell us why you're cancelling..."></textarea>
                    </div>

                    <div class="flex gap-4">
                        <a href="view-delivery.php?id=<?php echo $delivery_id; ?>" 
                           class="flex-1 text-center py-3 border border-gray-300 rounded-lg hover:bg-gray-50 transition font-medium text-gray-700">
                            Keep Order
                        </a>
                        <button type="submit" 
                                class="flex-1 bg-red-600 text-white py-3 rounded-lg hover:bg-red-700 transition font-medium">
                            <i class="fas fa-times mr-2"></i>Confirm Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
