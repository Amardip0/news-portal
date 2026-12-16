<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Mark all as read only when explicitly requested via POST+CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read']) && verify_csrf()) {
    $update_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $update_stmt->bind_param("i", $user_id);
    $update_stmt->execute();
    $update_stmt->close();
    header("Location: notifications.php");
    exit;
}

// Get all notifications
$query = $conn->prepare("
    SELECT n.*, news.title as news_title 
    FROM notifications n
    LEFT JOIN news ON n.news_id = news.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - News Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background: #F0F7F1;
            font-family: 'Inter', sans-serif;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
        }
        .notification-item {
            transition: all 0.3s ease;
        }
        .notification-item:hover {
            transform: translateX(5px);
            background: #f9fafb;
        }
    </style>
</head>
<body class="nh-user-workspace">
    <?php include __DIR__ . '/../includes/user-sidebar.php'; ?>

    <div class="nh-user-main">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="gradient-bg px-6 py-4 flex items-center justify-between">
                <h1 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-bell mr-3"></i>
                    All Notifications
                </h1>
                <?php if ($result->num_rows > 0): ?>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <button type="submit" name="mark_all_read" class="text-sm bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg transition">
                            <i class="fas fa-check-double mr-1"></i> Mark All Read
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            
            <div class="divide-y divide-gray-100">
                <?php if ($result->num_rows > 0): ?>
                    <?php while($notif = $result->fetch_assoc()): ?>
                        <a href="<?= !empty($notif['news_id']) ? '../view-news.php?id=' . (int)$notif['news_id'] : '../index.php' ?>" 
                           class="notification-item block p-4 hover:bg-gray-50 transition-colors">
                            <div class="flex items-start gap-4">
                                <div class="flex-shrink-0">
                                    <div class="w-12 h-12 rounded-full bg-gradient-to-br from-[#71B280] to-[#9CCB86] flex items-center justify-center text-white">
                                        <i class="fas fa-newspaper text-lg"></i>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-1">
                                        <h3 class="font-semibold text-gray-800"><?= htmlspecialchars($notif['title']) ?></h3>
                                        <span class="text-xs text-gray-500">
                                            <?= date('M d, Y h:i A', strtotime($notif['created_at'])) ?>
                                        </span>
                                    </div>
                                    <p class="text-gray-600"><?= htmlspecialchars($notif['message']) ?></p>
                                    <?php if($notif['news_title']): ?>
                                        <p class="text-sm text-[#71B280] mt-2">
                                            <i class="fas fa-arrow-right mr-1"></i>
                                            <?= htmlspecialchars(substr($notif['news_title'], 0, 60)) ?>...
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-12">
                        <i class="fas fa-bell-slash text-5xl text-gray-300 mb-4"></i>
                        <h3 class="text-xl font-semibold text-gray-600 mb-2">No notifications yet</h3>
                        <p class="text-gray-500">When new news is published, you'll see it here</p>
                        <a href="../index.php" class="inline-block mt-4 px-6 py-2 gradient-bg text-white rounded-full hover:shadow-lg transition">
                            Browse News
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    </div><!-- /.nh-user-main -->
</body>
</html>