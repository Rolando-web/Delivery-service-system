<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || isAdmin()) { redirect('/auth/login.php'); }

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();

// Mark as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $nid = (int)($_POST['notif_id'] ?? 0);
    $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE WHERE id = :id AND user_id = :user_id");
    $stmt->bindParam(':id', $nid);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    redirect('/user/notifications.php');
}

$stmt = $db->prepare("SELECT id, type, message, delivery_id, is_read, created_at FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$rows = $stmt->fetchAll();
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
</head>
<body class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-3xl mx-auto px-4">
        <div class="mb-6">
            <a href="dashboard.php" class="text-gray-500 hover:text-red-600 text-sm"><i class="fas fa-arrow-left mr-1"></i>Back to Dashboard</a>
        </div>
        <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
            <div class="bg-red-600 text-white p-6">
                <h2 class="text-2xl font-bold"><i class="fas fa-bell mr-3"></i>Notifications</h2>
                <p class="text-red-100 mt-1">Updates about your deliveries</p>
            </div>
            <div class="p-6">
                <?php if (empty($rows)): ?>
                    <p class="text-center text-gray-500 py-6">No notifications yet.</p>
                <?php else: ?>
                    <ul class="divide-y divide-gray-100">
                        <?php foreach ($rows as $n): ?>
                        <li class="py-4 flex items-start gap-3 <?php echo $n['is_read'] ? '' : 'bg-red-50/50'; ?>">
                            <div>
                                <i class="fas fa-info-circle text-red-600"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm text-gray-800"><?php echo htmlspecialchars($n['message']); ?></p>
                                <p class="text-xs text-gray-400 mt-1">Ref: #<?php echo (int)$n['delivery_id']; ?> • <?php echo formatDateTime($n['created_at']); ?></p>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="notif_id" value="<?php echo (int)$n['id']; ?>">
                                <button name="mark_read" class="px-3 py-1 text-xs rounded <?php echo $n['is_read'] ? 'bg-gray-100 text-gray-600' : 'bg-green-600 text-white'; ?>">
                                    <?php echo $n['is_read'] ? 'Read' : 'Mark as Read'; ?>
                                </button>
                            </form>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
