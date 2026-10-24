class CustomAdminSidebar extends HTMLElement {
  connectedCallback() {
    this.attachShadow({ mode: 'open' });
    this.shadowRoot.innerHTML = `
      <style>
        .sidebar { width: 250px; background: #1e1b4b; color: white; height: 100vh; position: fixed; transition: all 0.3s; z-index: 30; }
        .logo { padding: 1.5rem; border-bottom: 1px solid #4f46e5; font-weight: bold; font-size: 1.25rem; display: flex; align-items: center; gap: 0.5rem; }
        .nav-links { padding: 1rem 0; display: flex; flex-direction: column; }
        .nav-item { display: flex; align-items: center; padding: 0.75rem 1.5rem; color: #a5b4fc; cursor: pointer; transition: all 0.2s; text-decoration: none; }
        .nav-item:hover, .nav-item.active { color: white; background: rgba(79,70,229,0.2); }
        .nav-item i { margin-right: 0.75rem; width: 20px; height: 20px; }
        .nav-item span { font-size: 0.875rem; }
        .toggle-btn { position: absolute; right: -12px; top: 20px; background: white; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 3px rgba(0,0,0,0.2); cursor: pointer; z-index: 20; }
        @media (max-width: 768px) { .sidebar { left: -250px; } .sidebar.active { left: 0; } }
      </style>
      
      <div class="sidebar">
        <div class="logo">
          <i data-feather="shield"></i>
          <span>Admin Panel</span>
        </div>
        
        <div class="nav-links">
          <a href="dashboard.php" class="nav-item active"><i data-feather="home"></i><span>Dashboard</span></a>
          <a href="manage-news.php" class="nav-item"><i data-feather="file-text"></i><span>News Management</span></a>
          <a href="manage-users.php" class="nav-item"><i data-feather="users"></i><span>User Management</span></a>
          <a href="manage-comments.php" class="nav-item"><i data-feather="message-square"></i><span>Comments</span></a>
          <a href="manage-bookmarks.php" class="nav-item"><i data-feather="bookmark"></i><span>Bookmarks</span></a>
          <a href="analytics.php" class="nav-item"><i data-feather="bar-chart-2"></i><span>Analytics</span></a>
          <a href="settings.php" class="nav-item"><i data-feather="settings"></i><span>Settings</span></a>
        </div>

        <div class="toggle-btn" id="sidebar-toggle"><i data-feather="chevron-right"></i></div>
      </div>
    `;

    if (window.feather) feather.replace();
  }
}

customElements.define('custom-admin-sidebar', CustomAdminSidebar);
