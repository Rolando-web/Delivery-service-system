<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) { redirect('/auth/login.php'); }

$database = new Database();
$db = $database->getConnection();
$errors = [];
$success = [];

// Handle actions: edit, reset_password, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);

    if ($action === 'edit') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $role = $_POST['role'] ?? 'user';
        if (!$user_id || $name === '' || $email === '') {
            $errors[] = 'Name and email are required.';
        } else {
            try {
                $stmt = $db->prepare('UPDATE users SET name = :name, email = :email, phone = :phone, role = :role WHERE id = :id');
                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':role' => $role,
                    ':id' => $user_id
                ]);
                $success[] = 'User updated successfully.';
            } catch (PDOException $e) {
                $errors[] = 'Failed to update user.';
                error_log('User update error: ' . $e->getMessage());
            }
        }
    } elseif ($action === 'reset_password') {
        $new_password = trim($_POST['new_password'] ?? '');
        if (!$user_id || $new_password === '') {
            $errors[] = 'New password is required.';
        } else {
            try {
                $hash = password_hash($new_password, PASSWORD_BCRYPT);
                $stmt = $db->prepare('UPDATE users SET password = :password WHERE id = :id');
                $stmt->execute([':password' => $hash, ':id' => $user_id]);
                $success[] = 'Password reset successfully.';
            } catch (PDOException $e) {
                $errors[] = 'Failed to reset password.';
                error_log('Password reset error: ' . $e->getMessage());
            }
        }
    } elseif ($action === 'delete') {
        if (!$user_id) {
            $errors[] = 'Invalid user.';
        } else {
            try {
                $stmt = $db->prepare('DELETE FROM users WHERE id = :id');
                $stmt->execute([':id' => $user_id]);
                $success[] = 'User deleted successfully.';
            } catch (PDOException $e) {
                $errors[] = 'Failed to delete user.';
                error_log('User delete error: ' . $e->getMessage());
            }
        }
    }
}

// Fetch all users
$stmt = $db->query("SELECT id, name, email, phone, role, created_at FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/uploads/favicon.svg">
    <link rel="alternate icon" href="/uploads/webicon.png" type="image/png">
    <title>Users - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .coffee-sidebar {
            background: linear-gradient(180deg, #dc2626 0%, #b91c1c 100%);
        }
    </style>
</head>
<body class="min-h-screen bg-gray-50">
    <!-- Mobile Header -->
    <header class="md:hidden coffee-sidebar border-b border-red-700 sticky top-0 z-10">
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
            <a href="users.php" class="flex items-center px-3 py-2 rounded-lg text-white bg-red-700/50 font-semibold">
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
    <div class="md:ml-64 p-10">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-4xl font-serif font-bold text-red-900">Users</h1>
            <p class="text-gray-600 mt-2">Manage user accounts: edit, reset password, delete.</p>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
            <?php foreach ($errors as $e): ?><p><?php echo htmlspecialchars($e); ?></p><?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
        <div class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
            <?php foreach ($success as $s): ?><p><?php echo htmlspecialchars($s); ?></p><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
            <div class="p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500">
                                <th class="py-3 px-4">ID</th>
                                <th class="py-3 px-4">Name</th>
                                <th class="py-3 px-4">Email</th>
                                <th class="py-3 px-4">Phone</th>
                                <th class="py-3 px-4">Role</th>
                                <th class="py-3 px-4">Created</th>
                                <th class="py-3 px-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                            <tr class="border-t">
                                <td class="py-3 px-4">#<?php echo $u['id']; ?></td>
                                <td class="py-3 px-4 font-medium"><?php echo htmlspecialchars($u['name']); ?></td>
                                <td class="py-3 px-4"><?php echo htmlspecialchars($u['email']); ?></td>
                                <td class="py-3 px-4"><?php echo htmlspecialchars($u['phone']); ?></td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-1 rounded-full text-xs <?php echo $u['role']==='admin'?'bg-purple-100 text-purple-700':'bg-blue-100 text-blue-700'; ?>">
                                        <?php echo htmlspecialchars($u['role']); ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4"><?php echo formatDate($u['created_at']); ?></td>
                                <td class="py-3 px-4">
                                    <div class="flex gap-2 flex-wrap">
                                        <!-- Edit -->
                                        <button class="px-3 py-2 bg-gray-100 hover:bg-gray-200 rounded-lg text-gray-700" onclick="openEdit(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($u['email'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($u['phone'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($u['role'], ENT_QUOTES); ?>')"><i class="fas fa-edit mr-1"></i>Edit</button>
                                        <!-- Reset Password -->
                                        <button class="px-3 py-2 bg-yellow-100 hover:bg-yellow-200 rounded-lg text-yellow-700" onclick="openReset(<?php echo $u['id']; ?>)"><i class="fas fa-key mr-1"></i>Reset Password</button>
                                        <!-- Delete -->
                                        <form method="POST" onsubmit="return confirm('Delete this user? This cannot be undone.')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" class="px-3 py-2 bg-red-100 hover:bg-red-200 rounded-lg text-red-700"><i class="fas fa-trash mr-1"></i>Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Edit Modal -->
        <div id="editModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center p-4">
            <div class="bg-white w-full max-w-lg rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-bold mb-4">Edit User</h3>
                <form method="POST" class="space-y-3">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div>
                        <label class="text-xs text-gray-500">Name</label>
                        <input type="text" name="name" id="edit_name" class="mt-1 w-full px-4 py-3 rounded-lg border" required>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500">Email</label>
                        <input type="email" name="email" id="edit_email" class="mt-1 w-full px-4 py-3 rounded-lg border" required>
                    </div>
                    <div>
                        <label class="text-xs text-gray-500">Phone</label>
                        <input type="text" name="phone" id="edit_phone" class="mt-1 w-full px-4 py-3 rounded-lg border">
                    </div>
                    <div>
                        <label class="text-xs text-gray-500">Role</label>
                        <select name="role" id="edit_role" class="mt-1 w-full px-4 py-3 rounded-lg border">
                            <option value="user">user</option>
                            <option value="admin">admin</option>
                        </select>
                    </div>
                    <div class="flex gap-2 justify-end pt-2">
                        <button type="button" class="px-4 py-2 rounded-lg bg-gray-100" onclick="closeEdit()">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-red-600 text-white">Save</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reset Password Modal -->
        <div id="resetModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center p-4">
            <div class="bg-white w-full max-w-md rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-bold mb-4">Reset Password</h3>
                <form method="POST" class="space-y-3">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="user_id" id="reset_user_id">
                    <div>
                        <label class="text-xs text-gray-500">New Password</label>
                        <input type="password" name="new_password" class="mt-1 w-full px-4 py-3 rounded-lg border" required>
                    </div>
                    <div class="flex gap-2 justify-end pt-2">
                        <button type="button" class="px-4 py-2 rounded-lg bg-gray-100" onclick="closeReset()">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-red-600 text-white">Reset</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <script>
    function openEdit(id, name, email, phone, role) {
        document.getElementById('edit_user_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_phone').value = phone;
        document.getElementById('edit_role').value = role;
        document.getElementById('editModal').classList.remove('hidden');
    }
    function closeEdit(){ document.getElementById('editModal').classList.add('hidden'); }

    function openReset(id){ document.getElementById('reset_user_id').value = id; document.getElementById('resetModal').classList.remove('hidden'); }
    function closeReset(){ document.getElementById('resetModal').classList.add('hidden'); }

    // Mobile menu toggle
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const sidebar = document.getElementById('admin-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        });
        backdrop.addEventListener('click', () => {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        });
    }
    </script>
</body>
</html>
