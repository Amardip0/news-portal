<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/helpers.php';
$profilePic = $_SESSION['profile_pic'] ?? 'default_avatar.jpg';
$avatarUrl = resolve_media_url('uploads/profiles/' . $profilePic, 'uploads/profiles/default_avatar.jpg');
$fallbackAvatar = app_url('uploads/profiles/default_avatar.jpg');
?>
<nav class="bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white px-6 py-3 flex justify-between items-center shadow-lg">
    <a href="<?= e(app_url('index.php')) ?>" class="flex items-center gap-2 font-bold text-lg hover:opacity-90">
        <i data-feather="home"></i> <span>News Hub</span>
    </a>

    <ul class="flex gap-6 items-center">
        <li><a href="<?= e(app_url('index.php')) ?>" class="hover:underline">Home</a></li>
        <li><a href="<?= e(app_url('trending.php')) ?>" class="hover:underline">Trending</a></li>
        <?php if (isset($_SESSION['user_id'])): ?>
            <li><a href="<?= e(app_url('user/bookmarks.php')) ?>" class="hover:underline">Bookmarks</a></li>
            <li>
                <a href="<?= e(app_url('user/profile.php')) ?>" class="flex items-center gap-1 hover:underline">
                    <img src="<?= e($avatarUrl) ?>"
                         alt="Profile"
                         class="w-6 h-6 rounded-full object-cover border border-white"
                         onerror="this.onerror=null;this.src='<?= e($fallbackAvatar) ?>'">
                    My Profile
                </a>
            </li>
        <?php endif; ?>
        <li><a href="<?= e(app_url('about.php')) ?>" class="hover:underline">About</a></li>
    </ul>

    <div class="flex items-center gap-2">
        <?php if (isset($_SESSION['user_id'])): ?>
            <form action="<?= e(app_url('user/logout.php')) ?>" method="POST" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="bg-red-600 px-3 py-1 rounded hover:bg-red-700">Logout</button>
            </form>
        <?php else: ?>
            <a href="<?= e(app_url('user/login.php')) ?>" class="bg-white text-[#134E5E] font-medium px-3 py-1 rounded hover:bg-[#F0F7F1]">Login</a>
            <a href="<?= e(app_url('user/register.php')) ?>" class="border border-white px-3 py-1 rounded hover:bg-white/15">Sign Up</a>
        <?php endif; ?>
    </div>
</nav>
