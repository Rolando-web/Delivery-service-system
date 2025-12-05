<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || isAdmin()) { redirect('/auth/login.php'); }

$database = new Database();
$db = $database->getConnection();
$user_id = getUserId();
$delivery_id = $_GET['id'] ?? 0;

$query = "SELECT d.* FROM deliveries d WHERE d.id = :delivery_id AND d.user_id = :user_id AND d.status = 'paid'";
$stmt = $db->prepare($query);
$stmt->bindParam(':delivery_id', $delivery_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

if ($stmt->rowCount() == 0) { setFlashMessage('error', 'Delivery not found'); redirect('/user/dashboard.php'); }
$delivery = $stmt->fetch();

$query = "SELECT * FROM feedback WHERE delivery_id = :delivery_id AND user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':delivery_id', $delivery_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$existing = $stmt->fetch();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rating = (int)$_POST['rating'] ?? 0;
    $comment = sanitizeInput($_POST['comment'] ?? '');
    
    if ($rating < 1 || $rating > 5) { $errors[] = "Select a rating 1-5"; }
    
    if (empty($errors)) {
        try {
            if ($existing) {
                $query = "UPDATE feedback SET rating = :rating, comment = :comment WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':rating', $rating);
                $stmt->bindParam(':comment', $comment);
                $stmt->bindParam(':id', $existing['id']);
            } else {
                $query = "INSERT INTO feedback (delivery_id, user_id, rating, comment) VALUES (:delivery_id, :user_id, :rating, :comment)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':delivery_id', $delivery_id);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':rating', $rating);
                $stmt->bindParam(':comment', $comment);
            }
            if ($stmt->execute()) {
                setFlashMessage('success', 'Thank you for your feedback!');
                redirect('/user/download-receipt.php?id=' . $delivery_id);
            }
        } catch (PDOException $e) { $errors[] = "Error submitting feedback"; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/uploads/webicon.png" sizes="32x32">
    <title>Feedback - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .star { color: #d1d5db; cursor: pointer; transition: all 0.2s; font-size: 2rem; }
        .star:hover, .star.active { color: #fbbf24; transform: scale(1.1); }
    </style>
</head>
<body class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-xl mx-auto px-4">
        <div class="mb-6">
            <a href="dashboard.php" class="text-gray-500 hover:text-red-600 text-sm"><i class="fas fa-arrow-left mr-1"></i>Back</a>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-8 border border-gray-100">
            <div class="text-center mb-8">
                <div class="bg-green-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check-circle text-green-600 text-3xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-800">Delivery Completed!</h2>
                <p class="text-gray-500 mt-1">Order #<?php echo $delivery['id']; ?></p>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?php foreach ($errors as $error): ?><p><?php echo $error; ?></p><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" id="feedbackForm">
                <div class="text-center mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">Rate Your Experience</h3>
                    <div class="flex justify-center gap-2" id="starRating">
                        <span class="star" data-rating="1">★</span>
                        <span class="star" data-rating="2">★</span>
                        <span class="star" data-rating="3">★</span>
                        <span class="star" data-rating="4">★</span>
                        <span class="star" data-rating="5">★</span>
                    </div>
                    <input type="hidden" name="rating" id="ratingInput" value="<?php echo $existing['rating'] ?? ''; ?>" required>
                    <p id="ratingText" class="text-sm text-gray-500 mt-2"></p>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Your Feedback (Optional)</label>
                    <textarea name="comment" rows="4" class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent"
                              placeholder="Share your experience..."><?php echo htmlspecialchars($existing['comment'] ?? ''); ?></textarea>
                </div>

                <div class="flex gap-4">
                    <button type="submit" class="flex-1 bg-red-600 text-white py-3 rounded-lg hover:bg-red-700 transition font-medium">
                        <i class="fas fa-paper-plane mr-2"></i><?php echo $existing ? 'Update' : 'Submit'; ?> Feedback
                    </button>
                    <a href="download-receipt.php?id=<?php echo $delivery_id; ?>" class="flex-1 text-center bg-gray-100 text-gray-700 py-3 rounded-lg hover:bg-gray-200 font-medium">
                        Skip
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const stars = document.querySelectorAll('.star');
        const ratingInput = document.getElementById('ratingInput');
        const labels = {1:'Poor', 2:'Fair', 3:'Good', 4:'Very Good', 5:'Excellent'};
        
        function updateStars(rating) {
            stars.forEach(s => s.classList.toggle('active', s.dataset.rating <= rating));
            document.getElementById('ratingText').textContent = labels[rating] || '';
        }
        
        stars.forEach(star => {
            star.addEventListener('click', () => { ratingInput.value = star.dataset.rating; updateStars(star.dataset.rating); });
            star.addEventListener('mouseenter', () => updateStars(star.dataset.rating));
        });
        
        document.getElementById('starRating').addEventListener('mouseleave', () => updateStars(ratingInput.value));
        if (ratingInput.value) updateStars(ratingInput.value);
    </script>
</body>
</html>
