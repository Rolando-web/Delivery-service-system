<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || isAdmin()) { redirect('/auth/login.php'); }

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();
$delivery_id = $_GET['id'] ?? 0;

// Check if payment already exists (pending or completed)
$checkQuery = "SELECT COUNT(*) as count FROM payments WHERE delivery_id = :delivery_id";
$checkStmt = $db->prepare($checkQuery);
$checkStmt->bindParam(':delivery_id', $delivery_id);
$checkStmt->execute();
$paymentExists = $checkStmt->fetch()['count'] > 0;

if ($paymentExists) {
    setFlashMessage('error', 'Payment already submitted for this delivery');
    redirect('/user/dashboard.php');
}

$query = "SELECT d.*, ds.service_name FROM deliveries d JOIN delivery_services ds ON d.service_id = ds.id
          WHERE d.id = :delivery_id AND d.user_id = :user_id AND d.status = 'approved' AND d.payment_status = 'unpaid'";
$stmt = $db->prepare($query);
$stmt->bindParam(':delivery_id', $delivery_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

if ($stmt->rowCount() == 0) { setFlashMessage('error', 'Invalid delivery or already paid'); redirect('/user/dashboard.php'); }
$delivery = $stmt->fetch();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_option = $_POST['payment_option'] ?? '';
    $payment_method = $payment_option; // Store the actual selected method (cash, gcash, paymaya)

    if (empty($payment_option)) { $errors[] = "Please select a payment method"; }

    $receiptPath = null;
    
    // Handle image upload for online payments (optional)
    if ($payment_method !== 'cash' && !empty($_FILES['payment_proof']['name'])) {
        $file = $_FILES['payment_proof'];
        $allowed = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        
        if ($file['error'] === UPLOAD_ERR_OK) {
            if (in_array($file['type'], $allowed) && $file['size'] <= 5000000) { // 5MB max
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $safeName = 'payment_' . $delivery_id . '_' . time() . '.' . $ext;
                $uploadDir = BASE_PATH . '/uploads/payments/';
                
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }
                
                $target = $uploadDir . $safeName;
                if (move_uploaded_file($file['tmp_name'], $target)) {
                    $receiptPath = '/uploads/payments/' . $safeName;
                }
                // Don't add error if upload fails - it's optional
            }
        }
    }

    // Always proceed - this is just an as-if payment
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Generate simple transaction ID
            $transaction_id = strtoupper($payment_option) . '_TXN' . time() . rand(1000, 9999);
            if ($receiptPath) {
                $transaction_id = $receiptPath; // Store image path as transaction_id
            }
            
            // Determine payment status based on method
            // Cash on Delivery = completed (no admin approval needed)
            // GCash/PayMaya = pending (requires admin approval)
            $payment_status = ($payment_option === 'cash') ? 'completed' : 'pending';

            $query = "INSERT INTO payments (delivery_id, amount, payment_method, payment_status, transaction_id) 
                     VALUES (:delivery_id, :amount, :payment_method, :payment_status, :transaction_id)";
            $stmt = $db->prepare($query);
            $stmt->bindValue(':delivery_id', $delivery_id);
            $stmt->bindValue(':amount', $delivery['total_cost']);
            $stmt->bindValue(':payment_method', $payment_option); // Use $payment_option directly
            $stmt->bindValue(':payment_status', $payment_status);
            $stmt->bindValue(':transaction_id', $transaction_id);
            $stmt->execute();

            // If cash, mark delivery as paid immediately
            if ($payment_option === 'cash') {
                $updateDelivery = "UPDATE deliveries SET payment_status = 'paid', status = 'paid' WHERE id = :delivery_id";
                $stmt = $db->prepare($updateDelivery);
                $stmt->bindParam(':delivery_id', $delivery_id);
                $stmt->execute();
                
                $successMsg = 'Payment confirmed! Cash on delivery selected.';
            } else {
                // For online payments, notify admins for approval
                $message = 'Payment proof submitted for delivery #' . $delivery_id;
                $notif = "INSERT INTO notifications (admin_id, type, message, delivery_id, is_read)
                          SELECT id, 'payment_pending', :message, :delivery_id, FALSE
                          FROM users WHERE role = 'admin'";
                $ns = $db->prepare($notif);
                $ns->bindParam(':message', $message);
                $ns->bindParam(':delivery_id', $delivery_id);
                $ns->execute();
                
                $successMsg = 'Payment submitted! Awaiting admin verification of your proof.';
            }

            $db->commit();
            $_SESSION['show_feedback'] = true;
            $_SESSION['feedback_delivery_id'] = $delivery_id;
            redirect('/user/dashboard.php');
        } catch (PDOException $e) {
            $db->rollBack();
            $errors[] = "Payment submission failed: " . $e->getMessage();
            error_log('Payment insert error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Payment - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="min-h-screen py-8 bg-gradient-to-r from-red-100 to-red-50">
    <div class="max-w-4xl mx-auto px-4">
        <div class="mb-6">
            <a href="dashboard.php" class="text-gray-500 hover:text-red-600 text-sm"><i class="fas fa-arrow-left mr-1"></i>Back</a>
        </div>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
            <div class="bg-red-600 text-white p-6">
                <h2 class="text-2xl font-bold"><i class="fas fa-credit-card mr-3"></i>Payment</h2>
                <p class="text-red-100 mt-1">Complete payment for delivery #<?php echo $delivery['id']; ?></p>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="m-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                <?php foreach ($errors as $error): ?><p><?php echo $error; ?></p><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="p-6">
                <div class="grid lg:grid-cols-2 gap-8">
                    <!-- Delivery Info -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 mb-4">Delivery Details</h3>
                        <div class="space-y-3">
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <p class="text-xs text-gray-500">Service</p>
                                <p class="font-semibold"><?php echo htmlspecialchars($delivery['delivery_type']); ?></p>
                            </div>
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <p class="text-xs text-gray-500">Date</p>
                                <p class="font-semibold"><?php echo formatDate($delivery['delivery_date']); ?> at <?php echo date('h:i A', strtotime($delivery['delivery_time'])); ?></p>
                            </div>
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <p class="text-xs text-gray-500">From</p>
                                <p class="font-semibold text-sm"><?php echo htmlspecialchars($delivery['pickup_address']); ?></p>
                            </div>
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <p class="text-xs text-gray-500">To</p>
                                <p class="font-semibold text-sm"><?php echo htmlspecialchars($delivery['dropoff_address']); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Form -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 mb-4">Payment Method</h3>
                        
                        <div class="bg-red-50 border border-red-200 rounded-xl p-6 mb-6">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-700 font-medium">Total Amount</span>
                                <span class="text-3xl font-bold text-red-600"><?php echo formatCurrency($delivery['total_cost']); ?></span>
                            </div>
                        </div>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="space-y-3 mb-6">
                                <label class="flex items-center p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:border-red-300 transition has-[:checked]:border-red-500 has-[:checked]:bg-red-50">
                                    <input type="radio" name="payment_option" value="cash" class="w-5 h-5 text-red-600" required>
                                    <div class="ml-4 flex items-center gap-3">
                                        <i class="fas fa-money-bill-wave text-green-600 text-xl"></i>
                                        <div>
                                            <p class="font-semibold">Cash on Delivery</p>
                                            <p class="text-xs text-gray-500">Pay when package arrives</p>
                                        </div>
                                    </div>
                                </label>
                                <label class="flex items-center p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:border-red-300 transition has-[:checked]:border-red-500 has-[:checked]:bg-red-50">
                                    <input type="radio" name="payment_option" value="gcash" class="w-5 h-5 text-red-600">
                                    <div class="ml-4 flex items-center gap-3">
                                        <i class="fas fa-mobile-alt text-blue-600 text-xl"></i>
                                        <div>
                                            <p class="font-semibold">GCash</p>
                                            <p class="text-xs text-gray-500">Pay via GCash</p>
                                        </div>
                                    </div>
                                </label>
                                <label class="flex items-center p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:border-red-300 transition has-[:checked]:border-red-500 has-[:checked]:bg-red-50">
                                    <input type="radio" name="payment_option" value="paymaya" class="w-5 h-5 text-red-600">
                                    <div class="ml-4 flex items-center gap-3">
                                        <i class="fas fa-wallet text-purple-600 text-xl"></i>
                                        <div>
                                            <p class="font-semibold">PayMaya</p>
                                            <p class="text-xs text-gray-500">Pay via PayMaya</p>
                                        </div>
                                    </div>
                                </label>
                            </div>

                            <!-- Payment Proof Upload -->
                            <div id="proofUpload" class="hidden bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6">
                                <label class="block text-sm font-semibold text-gray-700 mb-3">
                                    <i class="fas fa-image text-blue-600 mr-2"></i>Upload Payment Screenshot/Reference
                                </label>
                                <input type="file" name="payment_proof" accept="image/*" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                <p class="text-xs text-gray-500 mt-2">
                                    <i class="fas fa-info-circle mr-1"></i>Upload a clear screenshot of your payment confirmation (JPG, PNG - Max 5MB)
                                </p>
                            </div>

                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                                <p class="text-sm text-blue-700"><i class="fas fa-info-circle mr-2"></i>Admin will verify your payment selection and confirm once received.</p>
                            </div>

                            <button type="submit" class="w-full bg-red-600 text-white py-4 rounded-xl font-semibold hover:bg-red-700 transition shadow-sm">
                                <i class="fas fa-lock mr-2"></i>Complete Payment
                            </button>
                            <p class="text-xs text-gray-500 text-center mt-4">
                                <i class="fas fa-shield-alt mr-1"></i>Secure payment processing
                            </p>
                        </form>
                        
                        <script>
                            const paymentOptions = document.querySelectorAll('input[name="payment_option"]');
                            const proofUpload = document.getElementById('proofUpload');
                            
                            paymentOptions.forEach(option => {
                                option.addEventListener('change', function() {
                                    if (this.value === 'gcash' || this.value === 'paymaya') {
                                        proofUpload.classList.remove('hidden');
                                    } else {
                                        proofUpload.classList.add('hidden');
                                    }
                                });
                            });
                        </script>
                    </div>
                </div>
            </div>
        </div>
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
                <input type="hidden" name="delivery_id" value="<?php echo $delivery_id; ?>">
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-3">Rate Your Experience</label>
                    <div class="flex justify-center space-x-2">
                        <input type="radio" name="rating" value="5" id="star5" class="hidden peer/5" required>
                        <label for="star5" class="cursor-pointer text-3xl text-gray-300 hover:text-yellow-400 peer-checked/5:text-yellow-400">★</label>
                        
                        <input type="radio" name="rating" value="4" id="star4" class="hidden peer/4">
                        <label for="star4" class="cursor-pointer text-3xl text-gray-300 hover:text-yellow-400 peer-checked/4:text-yellow-400">★</label>
                        
                        <input type="radio" name="rating" value="3" id="star3" class="hidden peer/3">
                        <label for="star3" class="cursor-pointer text-3xl text-gray-300 hover:text-yellow-400 peer-checked/3:text-yellow-400">★</label>
                        
                        <input type="radio" name="rating" value="2" id="star2" class="hidden peer/2">
                        <label for="star2" class="cursor-pointer text-3xl text-gray-300 hover:text-yellow-400 peer-checked/2:text-yellow-400">★</label>
                        
                        <input type="radio" name="rating" value="1" id="star1" class="hidden peer/1">
                        <label for="star1" class="cursor-pointer text-3xl text-gray-300 hover:text-yellow-400 peer-checked/1:text-yellow-400">★</label>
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
                    if (i >= stars.length - index - 1) {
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
            window.location.href = 'dashboard.php';
        }

        <?php if (isset($_SESSION['show_feedback']) && $_SESSION['show_feedback']): ?>
            document.getElementById('feedbackModal').classList.remove('hidden');
            <?php unset($_SESSION['show_feedback']); ?>
        <?php endif; ?>
    </script>
</body>
</html>
