<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || isAdmin()) { redirect('/auth/login.php'); }

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();
$preselected_service_id = $_GET['service_id'] ?? '';

$query = "SELECT * FROM delivery_services WHERE status = 'available' ORDER BY service_name";
$stmt = $db->prepare($query);
$stmt->execute();
$services = $stmt->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $service_id = $_POST['service_id'] ?? '';
    $delivery_type = sanitizeInput($_POST['delivery_type']);
    $delivery_date = $_POST['delivery_date'];
    $delivery_time = $_POST['delivery_time'];
    $window = sanitizeInput($_POST['window']);
    $pickup_address = sanitizeInput($_POST['pickup_address']);
    $dropoff_address = sanitizeInput($_POST['dropoff_address']);
    $package_details = sanitizeInput($_POST['package_details']);
    $special_instructions = sanitizeInput($_POST['special_instructions'] ?? '');
    
    if (empty($service_id)) { $errors[] = "Please select a delivery service"; }
    if (empty($delivery_date)) { $errors[] = "Delivery date is required"; }
    elseif (strtotime($delivery_date) < strtotime('today')) { $errors[] = "Delivery date must be in the future"; }
    if (empty($delivery_time)) { $errors[] = "Delivery time is required"; }
    if (empty($pickup_address)) { $errors[] = "Pickup address is required"; }
    if (empty($dropoff_address)) { $errors[] = "Drop-off address is required"; }
    if (empty($package_details)) { $errors[] = "Package details are required"; }
    
    if (empty($errors)) {
        try {
            $query = "SELECT service_name, price_per_window FROM delivery_services WHERE id = :service_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':service_id', $service_id);
            $stmt->execute();
            $service = $stmt->fetch();
            
            if ($service) {
                $total_cost = $service['price_per_window'];
                $delivery_type = $service['service_name'];
                
                $query = "INSERT INTO deliveries (user_id, service_id, delivery_type, delivery_date, delivery_time, window, 
                          pickup_address, dropoff_address, package_details, special_instructions, total_cost, status, payment_status) 
                         VALUES (:user_id, :service_id, :delivery_type, :delivery_date, :delivery_time, :window, 
                          :pickup_address, :dropoff_address, :package_details, :special_instructions, :total_cost, 'pending', 'unpaid')";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':service_id', $service_id);
                $stmt->bindParam(':delivery_type', $delivery_type);
                $stmt->bindParam(':delivery_date', $delivery_date);
                $stmt->bindParam(':delivery_time', $delivery_time);
                $stmt->bindParam(':window', $window);
                $stmt->bindParam(':pickup_address', $pickup_address);
                $stmt->bindParam(':dropoff_address', $dropoff_address);
                $stmt->bindParam(':package_details', $package_details);
                $stmt->bindParam(':special_instructions', $special_instructions);
                $stmt->bindParam(':total_cost', $total_cost);
                
                if ($stmt->execute()) {
                    $delivery_id = $db->lastInsertId();
                    $query = "INSERT INTO notifications (admin_id, type, message, delivery_id, is_read) 
                             SELECT id, 'new_delivery', 'New delivery request received', :delivery_id, FALSE 
                             FROM users WHERE role = 'admin'";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':delivery_id', $delivery_id);
                    $stmt->execute();
                    
                    setFlashMessage('success', 'Delivery request submitted! Estimated cost: ' . formatCurrency($total_cost));
                    redirect('/user/dashboard.php');
                } else { $errors[] = "Failed to submit. Please try again."; }
            } else { $errors[] = "Invalid service selected"; }
        } catch (PDOException $e) { error_log($e->getMessage()); $errors[] = "An error occurred."; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Delivery - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-3">
                    <div class="bg-red-600 p-2 rounded-lg"><i class="fas fa-shipping-fast text-white"></i></div>
                    <span class="text-xl font-bold text-red-600"><?php echo SITE_NAME; ?></span>
                </div>
                <div class="flex items-center space-x-6">
                    <a href="services.php" class="text-gray-600 hover:text-red-600"><i class="fas fa-th-large mr-1"></i>Services</a>
                    <a href="dashboard.php" class="text-gray-600 hover:text-red-600"><i class="fas fa-tachometer-alt mr-1"></i>Dashboard</a>
                    <a href="../auth/logout.php" class="text-gray-500 hover:text-red-600"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="max-w-3xl mx-auto px-4 py-8">
        <div class="mb-6">
            <a href="dashboard.php" class="text-gray-500 hover:text-red-600 text-sm">
                <i class="fas fa-arrow-left mr-1"></i>Back to Dashboard
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-8 border border-gray-100">
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-gray-800">Book a Delivery</h2>
                <p class="text-gray-500 mt-1">Fill in the details for your delivery request</p>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?php foreach ($errors as $error): ?>
                    <p><i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" id="bookingForm">
                <div class="space-y-6">
                    <!-- Service Selection -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-truck text-red-600 mr-2"></i>Delivery Service
                        </label>
                        <select name="service_id" id="service_id" required onchange="updatePrice()"
                                class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent">
                            <option value="">Select a service...</option>
                            <?php foreach ($services as $service): ?>
                            <option value="<?php echo $service['id']; ?>" 
                                    data-price="<?php echo $service['price_per_window']; ?>"
                                    data-name="<?php echo htmlspecialchars($service['service_name']); ?>"
                                    <?php echo ($preselected_service_id == $service['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($service['service_name']); ?> - <?php echo formatCurrency($service['price_per_window']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="delivery_type" id="delivery_type">
                    </div>

                    <!-- Date and Time -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-calendar text-red-600 mr-2"></i>Delivery Date
                            </label>
                            <input type="date" name="delivery_date" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-clock text-red-600 mr-2"></i>Delivery Time
                            </label>
                            <input type="time" name="delivery_time" required
                                   class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent">
                        </div>
                    </div>

                    <!-- Time Window -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-hourglass-half text-red-600 mr-2"></i>Delivery Window
                        </label>
                        <select name="window" required class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent">
                            <option value="">Select time window...</option>
                            <option value="Morning (8AM - 12PM)">Morning (8AM - 12PM)</option>
                            <option value="Afternoon (12PM - 4PM)">Afternoon (12PM - 4PM)</option>
                            <option value="Evening (4PM - 8PM)">Evening (4PM - 8PM)</option>
                            <option value="Flexible">Flexible</option>
                        </select>
                    </div>

                    <!-- Addresses -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-map-marker-alt text-green-600 mr-2"></i>Pickup Address
                        </label>
                        <textarea name="pickup_address" required rows="2"
                                  class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                                  placeholder="Complete pickup address with landmark"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-map-marker-alt text-red-600 mr-2"></i>Drop-off Address
                        </label>
                        <textarea name="dropoff_address" required rows="2"
                                  class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                                  placeholder="Complete drop-off address with landmark"></textarea>
                    </div>

                    <!-- Package Details -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-box text-red-600 mr-2"></i>Package Details
                        </label>
                        <textarea name="package_details" required rows="3"
                                  class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                                  placeholder="Describe your package (size, weight, fragile items, etc.)"></textarea>
                    </div>

                    <!-- Special Instructions -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-comment text-red-600 mr-2"></i>Special Instructions (Optional)
                        </label>
                        <textarea name="special_instructions" rows="2"
                                  class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                                  placeholder="Any special handling requirements"></textarea>
                    </div>

                    <!-- Cost Display -->
                    <div class="bg-red-50 border border-red-200 rounded-xl p-6">
                        <div class="flex justify-between items-center">
                            <span class="text-lg font-medium text-gray-700">Estimated Cost:</span>
                            <span id="total_cost" class="text-3xl font-bold text-red-600">₱0.00</span>
                        </div>
                        <p class="text-sm text-gray-500 mt-2">
                            <i class="fas fa-info-circle mr-1"></i>Final cost will be confirmed by admin
                        </p>
                    </div>

                    <!-- Submit -->
                    <div class="flex gap-4">
                        <a href="dashboard.php" class="flex-1 text-center bg-gray-100 text-gray-700 py-3 rounded-lg hover:bg-gray-200 transition font-medium">
                            Cancel
                        </a>
                        <button type="submit" class="flex-1 bg-red-600 text-white py-3 rounded-lg hover:bg-red-700 transition font-medium shadow-sm">
                            <i class="fas fa-paper-plane mr-2"></i>Submit Request
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function updatePrice() {
            const select = document.getElementById('service_id');
            const option = select.options[select.selectedIndex];
            const price = option.getAttribute('data-price');
            const name = option.getAttribute('data-name');
            document.getElementById('delivery_type').value = name || '';
            document.getElementById('total_cost').textContent = price ? '₱' + parseFloat(price).toFixed(2) : '₱0.00';
        }
        document.addEventListener('DOMContentLoaded', updatePrice);
    </script>
</body>
</html>
