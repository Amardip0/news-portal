// Mobile sidebar toggle
document.addEventListener('DOMContentLoaded', function() {
    // Toggle mobile sidebar
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileSidebar = document.getElementById('mobile-sidebar');
    const closeSidebarBtn = document.getElementById('close-sidebar');
    
    if (mobileMenuBtn && mobileSidebar) {
        mobileMenuBtn.addEventListener('click', () => {
            mobileSidebar.classList.add('active');
        });
    }
    
    if (closeSidebarBtn) {
        closeSidebarBtn.addEventListener('click', () => {
            mobileSidebar.classList.remove('active');
        });
    }
    
    // Initialize feather icons
    feather.replace();
});

// Bookmark functionality
document.addEventListener('click', function(e) {
    if (e.target.closest('[data-bookmark]')) {
        const bookmarkBtn = e.target.closest('[data-bookmark]');
        bookmarkBtn.classList.toggle('text-red-500');
        bookmarkBtn.classList.toggle('text-gray-400');
        
        const icon = bookmarkBtn.querySelector('i');
        if (bookmarkBtn.classList.contains('text-red-500')) {
            icon.setAttribute('data-feather', 'bookmark');
            feather.replace();
            // Here you would add AJAX call to save bookmark
        } else {
            icon.setAttribute('data-feather', 'bookmark');
            feather.replace();
            // Here you would add AJAX call to remove bookmark
        }
    }
});