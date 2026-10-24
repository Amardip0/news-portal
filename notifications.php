<?php
session_start();
require 'admin/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Mark all as read when viewing
$update_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$update_stmt->bind_param("i", $user_id);
$update_stmt->execute();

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
<body>
    <nav class="gradient-bg text-white shadow-lg sticky top-0 z-50">
        <div class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <a href="index.php" class="flex items-center space-x-2 hover:opacity-80">
                    <i class="fas fa-tree text-[#9CCB86]"></i>
                    <span class="text-xl font-bold">News Hub</span>
                </a>
                <a href="index.php" class="hover:text-[#9CCB86] transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Home
                </a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8 max-w-3xl">
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="gradient-bg px-6 py-4">
                <h1 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-bell mr-3"></i>
                    All Notifications
                </h1>
            </div>
            
            <div class="divide-y divide-gray-100">
                <?php if ($result->num_rows > 0): ?>
                    <?php while($notif = $result->fetch_assoc()): ?>
                        <a href="view-news.php?id=<?= $notif['news_id'] ?>" 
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
                        <a href="index.php" class="inline-block mt-4 px-6 py-2 gradient-bg text-white rounded-full hover:shadow-lg transition">
                            Browse News
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>