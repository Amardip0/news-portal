<!-- Replace <custom-navbar></custom-navbar> with this code -->
<nav class="bg-indigo-600 text-white px-6 py-3 flex justify-between items-center shadow">
    <div class="flex items-center gap-2 font-bold text-lg">
        <i data-feather="home"></i> <span>News Hub</span>
    </div>

    <ul class="flex gap-6">
        <li><a href="index.php" class="hover:underline">Home</a></li>
        <li><a href="#" class="hover:underline">Trending</a></li>
        <?php if(isset($_SESSION['user_id'])): ?>
            <li><a href="bookmarks.php" class="hover:underline">Bookmarks</a></li>
            <!-- My Profile Link Added Here -->
            <li>
                <a href="profile.php" class="flex items-center gap-1 hover:underline">
                    <img src="uploads/profiles/<?php echo $_SESSION['profile_pic'] ?? 'default_avatar.jpg'; ?>" 
                         alt="Profile" 
                         class="w-6 h-6 rounded-full object-cover border border-white"
                         onerror="this.src='https://via.placeholder.com/24/667eea/ffffff?text=U'">
                    My Profile
                </a>
            </li>
        <?php endif; ?>
        <li><a href="#" class="hover:underline">About</a></li>
    </ul>

    <div>
        <?php if(isset($_SESSION['user_id'])): ?>
            <form action="logout.php" method="POST" class="inline">
                <button type="submit" class="bg-red-600 px-3 py-1 rounded hover:bg-red-700">Logout</button>
            </form>
        <?php else: ?>
            <a href="login.php" class="bg-white text-indigo-700 px-3 py-1 rounded hover:bg-gray-100">Login</a>
            <a href="register.php" class="border border-white px-3 py-1 rounded hover:bg-indigo-700 hover:border-indigo-700">Sign Up</a>
        <?php endif; ?>
    </div>
</nav>