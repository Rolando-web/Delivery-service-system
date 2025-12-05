<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || isAdmin()) { redirect('/auth/login.php'); }

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();
$delivery_id = $_GET['id'] ?? 0;

$query = "SELECT d.*, ds.service_name as service_name, u.name as user_name, u.email
          FROM deliveries d
          LEFT JOIN delivery_services ds ON d.service_id = ds.id
          LEFT JOIN users u ON d.user_id = u.id
          WHERE d.id = :id AND d.user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $delivery_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    setFlashMessage('error', 'Delivery not found');
    redirect('/user/dashboard.php');
}
$delivery = $stmt->fetch();

$pickup = $delivery['pickup_address'];
$dropoff = $delivery['dropoff_address'];
$status = $delivery['status'];
$courierName = $delivery['courier_name'] ?? null;
$courierPhone = $delivery['courier_phone'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Track Delivery #<?php echo $delivery_id; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .status-badge { border-radius: 9999px; padding: 6px 12px; font-weight: 600; }
    </style>
</head>
<body class="min-h-screen py-8" style="background: url('/uploads/track-bg.jpg') center/cover fixed no-repeat, linear-gradient(180deg, rgba(248,250,252,0.92), rgba(248,250,252,0.92));">
    <div class="max-w-3xl mx-auto px-4">
        <div class="mb-6">
            <a href="view-delivery.php?id=<?php echo $delivery_id; ?>" class="text-gray-500 hover:text-red-600 text-sm">
                <i class="fas fa-arrow-left mr-1"></i>Back to Delivery
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="bg-red-600 px-6 py-6 text-center text-white">
                <div class="flex justify-center items-center gap-2 mb-2">
                    <i class="fas fa-location-dot text-2xl"></i>
                    <span class="text-2xl font-bold">Track Delivery</span>
                </div>
                <p class="text-red-100 text-sm">Live route and status</p>
            </div>

            <div class="p-6 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <h3 class="font-semibold text-gray-800 mb-2"><i class="fas fa-circle-dot text-green-600 mr-2"></i>Pickup</h3>
                        <p class="text-gray-700"><?php echo htmlspecialchars($pickup); ?></p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <h3 class="font-semibold text-gray-800 mb-2"><i class="fas fa-location-dot text-red-600 mr-2"></i>Dropoff</h3>
                        <p class="text-gray-700"><?php echo htmlspecialchars($dropoff); ?></p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span class="text-gray-500">Current Status:</span>
                    <?php
                        $badgeClass = 'bg-gray-100 text-gray-700';
                        $badgeText = strtoupper($status);
                        if ($status === 'pending') { $badgeClass = 'bg-yellow-100 text-yellow-700'; }
                        elseif ($status === 'approved') { $badgeClass = 'bg-blue-100 text-blue-700'; }
                        elseif ($status === 'paid') { $badgeClass = 'bg-green-100 text-green-700'; }
                        elseif ($status === 'cancelled') { $badgeClass = 'bg-red-100 text-red-700'; }
                    ?>
                    <span class="status-badge <?php echo $badgeClass; ?>">
                        <i class="fas fa-truck mr-2"></i><?php echo $badgeText; ?>
                    </span>
                </div>

                <?php if ($courierName || $courierPhone): ?>
                <div class="bg-gray-50 rounded-lg p-4">
                    <h3 class="font-semibold text-gray-800 mb-2"><i class="fas fa-user-tie text-red-600 mr-2"></i>Courier</h3>
                    <p class="text-gray-700">Name: <?php echo htmlspecialchars($courierName ?: 'Assigned soon'); ?></p>
                    <p class="text-gray-700">Phone: <?php echo htmlspecialchars($courierPhone ?: 'N/A'); ?></p>
                </div>
                <?php endif; ?>

                <!-- Timeline -->
                <div class="bg-white rounded-lg p-4 border border-gray-100">
                    <h3 class="font-semibold text-gray-800 mb-3"><i class="fas fa-timeline text-red-600 mr-2"></i>Timeline</h3>
                    <div class="flex items-center gap-4">
                        <?php
                        $steps = [
                            ['key' => 'pending', 'label' => 'Pending'],
                            ['key' => 'approved', 'label' => 'Approved'],
                            ['key' => 'paid', 'label' => 'Paid']
                        ];
                        foreach ($steps as $i => $s) {
                            $done = false;
                            if ($status === 'pending') { $done = ($s['key'] === 'pending'); }
                            elseif ($status === 'approved') { $done = in_array($s['key'], ['pending','approved']); }
                            elseif ($status === 'paid') { $done = true; }
                            echo '<div class="flex items-center">';
                            echo '<span class="inline-block w-3 h-3 rounded-full '.($done?'bg-green-500':'bg-gray-300').'"></span>';
                            echo '<span class="ml-2 text-sm '.($done?'text-green-700':'text-gray-600').'">'.$s['label'].'</span>';
                            echo '</div>';
                            if ($i < count($steps)-1) echo '<div class="text-gray-300">—</div>';
                        }
                        ?>
                    </div>
                </div>

                <!-- Simple route note -->
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-sm text-gray-600"><i class="fas fa-route mr-2 text-red-600"></i>Route: Pickup to Dropoff.</p>
                </div>

                <div class="flex gap-4">
                    <a href="download-receipt.php?id=<?php echo $delivery_id; ?>" class="flex-1 bg-gray-100 text-gray-700 py-3 rounded-lg hover:bg-gray-200 font-medium text-center">
                        <i class="fas fa-file-invoice mr-2"></i>View Receipt
                    </a>
                    <a href="dashboard.php" class="flex-1 bg-red-600 text-white py-3 rounded-lg hover:bg-red-700 transition font-medium text-center">
                        Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

<!-- No scripts: simplified static tracking view -->
</body>
</html>
