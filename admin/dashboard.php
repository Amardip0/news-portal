<?php
session_start();
require 'config.php';

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

$admin_id = $_SESSION['admin'];

// Get admin info from admin table
$admin_query = $conn->prepare("SELECT name, email FROM admin WHERE id = ?");
$admin_query->bind_param("i", $admin_id);
$admin_query->execute();
$admin_result = $admin_query->get_result();
$admin = $admin_result->fetch_assoc();

// Stats from different tables
$total_news = $conn->query("SELECT COUNT(*) AS total FROM news")->fetch_assoc()['total'];
$total_users = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'];
$total_comments = $conn->query("SELECT COUNT(*) AS total FROM comments")->fetch_assoc()['total'];
$total_bookmarks = $conn->query("SELECT COUNT(*) AS total FROM bookmarks")->fetch_assoc()['total'];

// Authors stats from authors table
$total_authors = $conn->query("SELECT COUNT(*) AS total FROM authors")->fetch_assoc()['total'];
$pending_authors = $conn->query("SELECT COUNT(*) AS total FROM authors WHERE author_status = 'pending'")->fetch_assoc()['total'];

// Today's stats
$today = date('Y-m-d');
$today_news = $conn->query("SELECT COUNT(*) AS total FROM news WHERE DATE(created_at) = '$today'")->fetch_assoc()['total'];
$today_users = $conn->query("SELECT COUNT(*) AS total FROM users WHERE DATE(created_at) = '$today'")->fetch_assoc()['total'];
$today_authors = $conn->query("SELECT COUNT(*) AS total FROM authors WHERE DATE(created_at) = '$today'")->fetch_assoc()['total'];

// Recent data from different tables
$recent_news = $conn->query("SELECT * FROM news ORDER BY created_at DESC LIMIT 5");
$recent_users = $conn->query("SELECT id, name, email, created_at FROM users ORDER BY created_at DESC LIMIT 5");
$recent_authors = $conn->query("SELECT id, name, email, author_status, created_at FROM authors ORDER BY created_at DESC LIMIT 5");

// Get monthly stats for chart
$monthly_stats = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $query = $conn->query("SELECT COUNT(*) as count FROM news WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'");
    $monthly_stats[$month] = $query->fetch_assoc()['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - News Hub</title>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', 'Segoe UI', sans-serif;
  }

  :root {
    --dark-green: #134E5E;
    --light-green: #71B280;
    --light-bg: #F0F7F1;
    --white: #ffffff;
    --text-dark: #134E5E;
    --text-light: #5D737E;
    --border-radius: 16px;
    --box-shadow: 0 10px 30px rgba(19, 78, 94, 0.1);
    --transition: all 0.3s ease;
    --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
    --gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
  }

  body {
    background-color: var(--light-bg);
    color: var(--text-dark);
    min-height: 100vh;
    overflow-x: hidden;
  }

  /* Layout */
  .dashboard-container {
    display: flex;
    min-height: 100vh;
  }

  /* Sidebar */
  .sidebar {
    width: 280px;
    background: var(--dark-green);
    color: white;
    position: fixed;
    height: 100vh;
    overflow-y: auto;
    transition: var(--transition);
    z-index: 1000;
    box-shadow: 5px 0 25px rgba(19, 78, 94, 0.2);
  }

  .sidebar-header {
    padding: 30px 25px;
    border-bottom: 2px solid rgba(113, 178, 128, 0.3);
    margin-bottom: 20px;
  }

  .sidebar-header .logo {
    display: flex;
    align-items: center;
    gap: 15px;
    font-size: 1.8rem;
    font-weight: 700;
    color: white;
  }

  .sidebar-header .logo i {
    background: var(--light-green);
    width: 45px;
    height: 45px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    box-shadow: 0 5px 15px rgba(113, 178, 128, 0.3);
  }

  .sidebar-header .subtitle {
    font-size: 0.9rem;
    opacity: 0.8;
    margin-top: 5px;
    padding-left: 60px;
  }

  /* Navigation */
  .nav {
    padding: 0 15px;
  }

  .nav-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 18px 20px;
    margin-bottom: 10px;
    border-radius: 12px;
    color: rgba(255, 255, 255, 0.9);
    text-decoration: none;
    transition: var(--transition);
    font-weight: 500;
    position: relative;
    overflow: hidden;
  }

  .nav-item:hover {
    background: rgba(113, 178, 128, 0.2);
    color: white;
    transform: translateX(5px);
  }

  .nav-item.active {
    background: var(--light-green);
    color: white;
    box-shadow: 0 5px 15px rgba(113, 178, 128, 0.3);
  }

  .nav-item i {
    font-size: 1.2rem;
    width: 24px;
    text-align: center;
  }

  .badge {
    background: var(--light-bg);
    color: var(--dark-green);
    font-size: 0.75rem;
    padding: 3px 10px;
    border-radius: 20px;
    font-weight: 700;
    margin-left: auto;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
  }

  /* Logout Button */
  .logout-btn {
    margin: 30px 15px 20px;
    padding: 15px 20px;
    background: rgba(239, 68, 68, 0.9);
    color: white;
    border: none;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    width: calc(100% - 30px);
  }

  .logout-btn:hover {
    background: rgba(220, 38, 38, 1);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(220, 38, 38, 0.3);
  }

  /* Main Content */
  .main-content {
    flex: 1;
    margin-left: 280px;
    padding: 30px;
    background-color: var(--light-bg);
  }

  /* Header */
  .header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 40px;
    padding: 25px 30px;
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--box-shadow);
    border-left: 6px solid var(--light-green);
  }

  .header-left h1 {
    font-size: 2.2rem;
    font-weight: 700;
    background: var(--gradient-bg);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 8px;
  }

  .header-left p {
    color: var(--text-light);
    font-size: 1.1rem;
  }

  .admin-profile {
    display: flex;
    align-items: center;
    gap: 20px;
    background: white;
    padding: 15px 25px;
    border-radius: var(--border-radius);
    box-shadow: 0 5px 15px rgba(19, 78, 94, 0.1);
    border: 2px solid rgba(113, 178, 128, 0.3);
  }

  .admin-avatar {
    width: 55px;
    height: 55px;
    background: var(--gradient-light);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.4rem;
    box-shadow: 0 5px 15px rgba(113, 178, 128, 0.4);
  }

  .admin-info h3 {
    color: var(--dark-green);
    font-weight: 600;
    margin-bottom: 5px;
  }

  .admin-info p {
    color: var(--text-light);
    font-size: 0.9rem;
  }

  /* Stats Cards */
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 25px;
    margin-bottom: 40px;
  }

  .stat-card {
    background: white;
    border-radius: var(--border-radius);
    padding: 30px;
    display: flex;
    align-items: center;
    gap: 25px;
    box-shadow: var(--box-shadow);
    transition: var(--transition);
    border: 2px solid transparent;
    position: relative;
    overflow: hidden;
  }

  .stat-card:hover {
    transform: translateY(-5px);
    border-color: var(--light-green);
    box-shadow: 0 15px 35px rgba(19, 78, 94, 0.15);
  }

  .stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 6px;
    height: 100%;
    background: var(--light-green);
  }

  .stat-icon {
    width: 70px;
    height: 70px;
    background: var(--gradient-light);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.8rem;
    box-shadow: 0 8px 20px rgba(113, 178, 128, 0.3);
  }

  .stat-content {
    flex: 1;
  }

  .stat-content h3 {
    font-size: 0.95rem;
    color: var(--text-light);
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 10px;
    font-weight: 600;
  }

  .stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--dark-green);
    line-height: 1;
    margin-bottom: 10px;
  }

  .stat-trend {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    color: var(--light-green);
    font-weight: 600;
  }

  .stat-trend i {
    font-size: 0.8rem;
  }

  /* Panels Section */
  .panels-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 30px;
    margin-bottom: 40px;
  }

  .panel {
    background: white;
    border-radius: var(--border-radius);
    overflow: hidden;
    box-shadow: var(--box-shadow);
    transition: var(--transition);
  }

  .panel:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(19, 78, 94, 0.15);
  }

  .panel-header {
    background: var(--dark-green);
    color: white;
    padding: 25px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 3px solid var(--light-green);
  }

  .panel-header h3 {
    font-size: 1.3rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .panel-header h3 i {
    color: var(--light-green);
  }

  .view-all {
    color: var(--light-green);
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: var(--transition);
    padding: 8px 15px;
    border-radius: 8px;
    background: rgba(113, 178, 128, 0.1);
  }

  .view-all:hover {
    background: rgba(113, 178, 128, 0.2);
    transform: translateX(5px);
  }

  .panel-content {
    padding: 20px 0;
  }

  .panel-item {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 20px 30px;
    border-bottom: 1px solid rgba(240, 247, 241, 0.8);
    transition: var(--transition);
  }

  .panel-item:hover {
    background: var(--light-bg);
  }

  .item-avatar {
    width: 50px;
    height: 50px;
    background: var(--gradient-light);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.2rem;
    box-shadow: 0 5px 15px rgba(113, 178, 128, 0.3);
  }

  .item-avatar.news {
    background: linear-gradient(135deg, #134E5E 0%, #4A90A4 100%);
  }

  .item-info {
    flex: 1;
  }

  .item-title {
    font-weight: 600;
    color: var(--dark-green);
    margin-bottom: 5px;
    font-size: 1.05rem;
  }

  .item-subtitle {
    color: var(--text-light);
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .item-time {
    color: var(--text-light);
    font-size: 0.85rem;
    font-weight: 600;
    background: var(--light-bg);
    padding: 5px 12px;
    border-radius: 20px;
    white-space: nowrap;
  }

  .status-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    margin-left: 8px;
  }

  .status-pending {
    background: rgba(255, 193, 7, 0.1);
    color: #ffc107;
  }

  .status-approved {
    background: rgba(40, 167, 69, 0.1);
    color: #28a745;
  }

  .status-rejected {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
  }

  /* Quick Stats */
  .quick-stats {
    background: white;
    border-radius: var(--border-radius);
    padding: 30px;
    margin-top: 30px;
    box-shadow: var(--box-shadow);
  }

  .quick-stats h3 {
    font-size: 1.4rem;
    color: var(--dark-green);
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .stats-mini {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
  }

  .stat-mini {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: var(--light-bg);
    border-radius: 12px;
    border-left: 4px solid var(--light-green);
  }

  .stat-mini i {
    font-size: 1.5rem;
    color: var(--light-green);
    background: white;
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 5px 15px rgba(113, 178, 128, 0.2);
  }

  .stat-mini-content h4 {
    font-size: 0.9rem;
    color: var(--text-light);
    margin-bottom: 5px;
  }

  .stat-mini-content .number {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--dark-green);
  }

  /* Responsive Design */
  @media (max-width: 1200px) {
    .sidebar {
      width: 250px;
    }
    
    .main-content {
      margin-left: 250px;
    }
  }

  @media (max-width: 992px) {
    .sidebar {
      transform: translateX(-100%);
      width: 280px;
    }
    
    .sidebar.active {
      transform: translateX(0);
    }
    
    .main-content {
      margin-left: 0;
    }
    
    .menu-toggle {
      display: block;
    }
    
    .panels-grid {
      grid-template-columns: 1fr;
    }
  }

  @media (max-width: 768px) {
    .main-content {
      padding: 20px;
    }
    
    .header {
      flex-direction: column;
      align-items: flex-start;
      gap: 20px;
      padding: 20px;
    }
    
    .stats-grid {
      grid-template-columns: 1fr;
    }
    
    .stat-card {
      padding: 25px;
    }
    
    .panel-header {
      flex-direction: column;
      align-items: flex-start;
      gap: 15px;
    }
  }

  @media (max-width: 480px) {
    .header-left h1 {
      font-size: 1.8rem;
    }
    
    .admin-profile {
      flex-direction: column;
      text-align: center;
      gap: 15px;
      padding: 20px;
    }
    
    .stat-card {
      flex-direction: column;
      text-align: center;
      gap: 20px;
    }
    
    .stat-card::before {
      width: 100%;
      height: 6px;
    }
    
    .panel-item {
      flex-direction: column;
      text-align: center;
      gap: 15px;
    }
  }

  /* Menu Toggle Button */
  .menu-toggle {
    display: none;
    position: fixed;
    top: 25px;
    left: 25px;
    z-index: 1001;
    background: var(--dark-green);
    color: white;
    width: 50px;
    height: 50px;
    border-radius: 12px;
    border: none;
    font-size: 1.3rem;
    cursor: pointer;
    box-shadow: 0 5px 15px rgba(19, 78, 94, 0.3);
    transition: var(--transition);
  }

  .menu-toggle:hover {
    background: var(--light-green);
    transform: scale(1.05);
  }

  @media (max-width: 992px) {
    .menu-toggle {
      display: flex;
      align-items: center;
      justify-content: center;
    }
  }

  /* Chart Container */
  .chart-container {
    background: white;
    border-radius: var(--border-radius);
    padding: 30px;
    margin-top: 30px;
    box-shadow: var(--box-shadow);
  }

  .chart-container h3 {
    font-size: 1.4rem;
    color: var(--dark-green);
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
  }

  /* Custom Scrollbar */
  ::-webkit-scrollbar {
    width: 8px;
  }

  ::-webkit-scrollbar-track {
    background: var(--light-bg);
  }

  ::-webkit-scrollbar-thumb {
    background: var(--light-green);
    border-radius: 10px;
  }

  ::-webkit-scrollbar-thumb:hover {
    background: var(--dark-green);
  }

  /* Logout Modal Styles */

  /* Logout Confirmation Modal Styles */
.logout-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(10px);
    opacity: 0;
    transition: opacity 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    padding: 20px;
}

.logout-modal.active {
    display: flex;
    opacity: 1;
    animation: fadeInModal 0.4s ease;
}

@keyframes fadeInModal {
    from {
        opacity: 0;
        backdrop-filter: blur(0);
    }
    to {
        opacity: 1;
        backdrop-filter: blur(10px);
    }
}

.logout-modal-content {
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border-radius: 24px;
    padding: 40px;
    width: 100%;
    max-width: 480px;
    box-shadow: 0 30px 80px rgba(0, 0, 0, 0.4);
    transform: translateY(30px) scale(0.95);
    transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
    text-align: center;
    border: 1px solid rgba(255, 255, 255, 0.3);
    position: relative;
    overflow: hidden;
}

.logout-modal-content::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: linear-gradient(90deg, #134E5E 0%, #71B280 100%);
}

.logout-modal.active .logout-modal-content {
    transform: translateY(0) scale(1);
    animation: slideUpModal 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes slideUpModal {
    0% {
        transform: translateY(40px) scale(0.9);
        opacity: 0;
    }
    100% {
        transform: translateY(0) scale(1);
        opacity: 1;
    }
}

.logout-modal-icon {
    width: 100px;
    height: 100px;
    margin: 0 auto 25px;
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(220, 38, 38, 0.1) 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 4px solid rgba(239, 68, 68, 0.2);
    box-shadow: 0 15px 35px rgba(239, 68, 68, 0.2);
    animation: pulseIcon 2s infinite;
}

@keyframes pulseIcon {
    0%, 100% {
        transform: scale(1);
        box-shadow: 0 15px 35px rgba(239, 68, 68, 0.2);
    }
    50% {
        transform: scale(1.05);
        box-shadow: 0 20px 45px rgba(239, 68, 68, 0.3);
    }
}

.logout-modal-icon i {
    font-size: 42px;
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.logout-modal-title {
    font-size: 28px;
    font-weight: 700;
    color: #134E5E;
    margin-bottom: 15px;
    line-height: 1.3;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.logout-modal-message {
    color: #5D737E;
    line-height: 1.6;
    margin-bottom: 30px;
    font-size: 16px;
    padding: 0 10px;
}

.logout-modal-message small {
    font-size: 14px;
    opacity: 0.8;
    display: block;
    margin-top: 8px;
}

.logout-modal-actions {
    display: flex;
    gap: 20px;
    margin-top: 10px;
}

.logout-modal-cancel {
    flex: 1;
    padding: 16px 24px;
    border: 2px solid #71B280;
    border-radius: 14px;
    background: white;
    color: #134E5E;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    font-size: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 5px 20px rgba(113, 178, 128, 0.15);
}

.logout-modal-cancel:hover {
    background: #F0F7F1;
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(113, 178, 128, 0.25);
    border-color: #134E5E;
}

.logout-modal-cancel:active {
    transform: translateY(0);
}

.logout-modal-confirm {
    flex: 1;
    padding: 16px 24px;
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
    border: none;
    border-radius: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    font-size: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 5px 20px rgba(239, 68, 68, 0.3);
    position: relative;
    overflow: hidden;
}

.logout-modal-confirm:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(239, 68, 68, 0.4);
    background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
}

.logout-modal-confirm:active {
    transform: translateY(0);
}

.logout-modal-confirm::after {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(rgba(255, 255, 255, 0.2) 0%, rgba(255, 255, 255, 0) 80%);
    transform: rotate(30deg);
}

/* Mobile responsive for modal */
@media (max-width: 576px) {
    .logout-modal {
        padding: 15px;
    }
    
    .logout-modal-content {
        padding: 30px 20px;
        border-radius: 20px;
    }
    
    .logout-modal-actions {
        flex-direction: column;
        gap: 15px;
    }
    
    .logout-modal-cancel,
    .logout-modal-confirm {
        width: 100%;
        padding: 14px 20px;
    }
    
    .logout-modal-title {
        font-size: 24px;
    }
    
    .logout-modal-icon {
        width: 80px;
        height: 80px;
    }
    
    .logout-modal-icon i {
        font-size: 36px;
    }
    
    .logout-modal-message {
        font-size: 15px;
        padding: 0;
    }
}

/* Tablet adjustments */
@media (max-width: 768px) {
    .logout-modal-content {
        max-width: 90%;
    }
}

/* Animation for logout button in sidebar */
.logout-btn {
    position: relative;
    overflow: hidden;
}

.logout-btn::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    transform: translate(-50%, -50%);
    transition: width 0.6s, height 0.6s;
}

.logout-btn:hover::before {
    width: 300px;
    height: 300px;
}
</style>
</head>

<body>
<!-- logout confermation -->

<!-- Logout Confirmation Modal -->
<div id="logoutModal" class="logout-modal">
    <div class="logout-modal-content">
        <div class="logout-modal-icon">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        
        <h3 class="logout-modal-title">Confirm Logout</h3>
        
        <p class="logout-modal-message">
            Are you sure you want to logout from Admin Panel?<br>
            <small class="text-muted">You'll need to sign in again to access the dashboard.</small>
        </p>
        
        <div class="logout-modal-actions">
            <button type="button" class="logout-modal-cancel" onclick="closeLogoutModal()">
                <i class="fas fa-times me-2"></i>
                Cancel
            </button>
            <form id="logoutForm" action="logout.php" method="POST" style="display: none;">
                <input type="hidden" name="logout" value="1">
            </form>
            <button type="button" class="logout-modal-confirm" onclick="performLogout()">
                <i class="fas fa-sign-out-alt me-2"></i>
                Logout
            </button>
        </div>
    </div>
</div>




  <!-- Mobile Menu Toggle -->
  <button class="menu-toggle" id="menuToggle">
    <i class="fas fa-bars"></i>
  </button>

  <div class="dashboard-container">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-header">
        <div class="logo">
          <i class="fas fa-tree"></i>
          <span> News Hub</span>
        </div>
        <div class="subtitle">Admin Dashboard</div>
      </div>

      <nav class="nav">
        <a href="dashboard.php" class="nav-item active">
          <i class="fas fa-tachometer-alt"></i>
          <span>Dashboard</span>
        </a>
        <a href="manage-news.php" class="nav-item">
          <i class="fas fa-newspaper"></i>
          <span>Manage News</span>
        </a>
        <a href="manage-users.php" class="nav-item">
          <i class="fas fa-users"></i>
          <span>Manage Users</span>
        </a>
        <a href="approve_authors.php" class="nav-item">
          <i class="fas fa-user-check"></i>
          <span>Author Applications</span>
          <?php if($pending_authors > 0): ?>
          <span class="badge"><?= $pending_authors ?></span>
          <?php endif; ?>
        </a>
        <a href="manage-authors.php" class="nav-item">
          <i class="fas fa-pen-nib"></i>
          <span>Manage Authors</span>
        </a>
        <a href="approve_news.php" class="nav-item">
          <i class="fas fa-file-alt"></i>
          <span>Author's News</span>
        </a>
        <a href="manage-comments.php" class="nav-item">
          <i class="fas fa-comments"></i>
          <span>Comments</span>
        </a>
        <a href="analytics.php" class="nav-item">
          <i class="fas fa-chart-bar"></i>
          <span>Analytics</span>
        </a>
        <a href="manage-bookmarks.php" class="nav-item">
          <i class="fas fa-bookmark"></i>
          <span>Bookmarks</span>
        </a>
      </nav>

      <button class="logout-btn" onclick="openLogoutModal()">
    <i class="fas fa-sign-out-alt"></i>
    <span>Logout</span>
</button>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
      <!-- Header -->
      <div class="header">
        <div class="header-left">
          <h1>Welcome, <?= htmlspecialchars($admin['name'] ?? 'Admin') ?></h1>
          <p> News Hub Administration Panel</p>
        </div>
        <div class="admin-profile">
          <div class="admin-avatar">
            <?= strtoupper(substr($admin['name'] ?? 'A', 0, 1)) ?>
          </div>
          <div class="admin-info">
            <h3><?= htmlspecialchars($admin['name'] ?? 'Admin') ?></h3>
            <p><?= htmlspecialchars($admin['email'] ?? 'admin@example.com') ?></p>
          </div>
        </div>
      </div>

      <!-- Stats Cards -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon">
            <i class="fas fa-newspaper"></i>
          </div>
          <div class="stat-content">
            <h3>Total News</h3>
            <div class="stat-number"><?= $total_news ?></div>
            <div class="stat-trend">
              <i class="fas fa-arrow-up"></i>
              +<?= $today_news ?> today
            </div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">
            <i class="fas fa-users"></i>
          </div>
          <div class="stat-content">
            <h3>Total Users</h3>
            <div class="stat-number"><?= $total_users ?></div>
            <div class="stat-trend">
              <i class="fas fa-arrow-up"></i>
              +<?= $today_users ?> today
            </div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">
            <i class="fas fa-pen-nib"></i>
          </div>
          <div class="stat-content">
            <h3>Total Authors</h3>
            <div class="stat-number"><?= $total_authors ?></div>
            <div class="stat-trend">
              <i class="fas fa-arrow-up"></i>
              +<?= $today_authors ?> today
            </div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon">
            <i class="fas fa-hourglass-half"></i>
          </div>
          <div class="stat-content">
            <h3>Pending Applications</h3>
            <div class="stat-number"><?= $pending_authors ?></div>
            <div class="stat-trend">
              <i class="fas fa-clock"></i>
              Awaiting Review
            </div>
          </div>
        </div>
      </div>

      <!-- Panels -->
      <div class="panels-grid">
        <!-- Recent News Panel -->
        <div class="panel">
          <div class="panel-header">
            <h3><i class="fas fa-newspaper"></i> Recent News</h3>
            <a href="manage-news.php" class="view-all">
              View All <i class="fas fa-arrow-right"></i>
            </a>
          </div>
          <div class="panel-content">
            <?php while($news = $recent_news->fetch_assoc()): ?>
            <div class="panel-item">
              <div class="item-avatar news">
                <i class="fas fa-file-alt"></i>
              </div>
              <div class="item-info">
                <div class="item-title"><?= htmlspecialchars($news['title']) ?></div>
                <div class="item-subtitle">
                  <i class="fas fa-tag"></i>
                  <?= htmlspecialchars($news['category']) ?>
                </div>
              </div>
              <div class="item-time"><?= date('M d', strtotime($news['created_at'])) ?></div>
            </div>
            <?php endwhile; ?>
          </div>
        </div>

        <!-- Recent Users Panel -->
        <div class="panel">
          <div class="panel-header">
            <h3><i class="fas fa-users"></i> Recent Users</h3>
            <a href="manage-users.php" class="view-all">
              View All <i class="fas fa-arrow-right"></i>
            </a>
          </div>
          <div class="panel-content">
            <?php while($user = $recent_users->fetch_assoc()): ?>
            <div class="panel-item">
              <div class="item-avatar">
                <?= strtoupper(substr($user['name'] ?? $user['email'], 0, 1)) ?>
              </div>
              <div class="item-info">
                <div class="item-title"><?= htmlspecialchars($user['name']) ?></div>
                <div class="item-subtitle">
                  <i class="fas fa-envelope"></i>
                  <?= htmlspecialchars($user['email']) ?>
                </div>
              </div>
              <div class="item-time"><?= date('M d', strtotime($user['created_at'])) ?></div>
            </div>
            <?php endwhile; ?>
          </div>
        </div>

        <!-- Recent Authors Panel -->
        <div class="panel">
          <div class="panel-header">
            <h3><i class="fas fa-user-check"></i> Recent Authors</h3>
            <a href="manage-authors.php" class="view-all">
              View All <i class="fas fa-arrow-right"></i>
            </a>
          </div>
          <div class="panel-content">
            <?php while($author = $recent_authors->fetch_assoc()): 
              $status_class = '';
              if($author['author_status'] == 'pending') $status_class = 'status-pending';
              if($author['author_status'] == 'approved') $status_class = 'status-approved';
              if($author['author_status'] == 'rejected') $status_class = 'status-rejected';
            ?>
            <div class="panel-item">
              <div class="item-avatar">
                <?= strtoupper(substr($author['name'] ?? $author['email'], 0, 1)) ?>
              </div>
              <div class="item-info">
                <div class="item-title"><?= htmlspecialchars($author['name']) ?></div>
                <div class="item-subtitle">
                  <i class="fas fa-envelope"></i>
                  <?= htmlspecialchars($author['email']) ?>
                  <?php if($author['author_status']): ?>
                  <span class="status-badge <?= $status_class ?>">
                    <?= ucfirst($author['author_status']) ?>
                  </span>
                  <?php endif; ?>
                </div>
              </div>
              <div class="item-time"><?= date('M d', strtotime($author['created_at'])) ?></div>
            </div>
            <?php endwhile; ?>
          </div>
        </div>
      </div>

      <!-- Additional Stats -->
      <div class="quick-stats">
        <h3><i class="fas fa-chart-pie"></i> Platform Overview</h3>
        <div class="stats-mini">
          <div class="stat-mini">
            <i class="fas fa-comments"></i>
            <div class="stat-mini-content">
              <h4>Total Comments</h4>
              <div class="number"><?= $total_comments ?></div>
            </div>
          </div>
          <div class="stat-mini">
            <i class="fas fa-bookmark"></i>
            <div class="stat-mini-content">
              <h4>Total Bookmarks</h4>
              <div class="number"><?= $total_bookmarks ?></div>
            </div>
          </div>
          <div class="stat-mini">
            <i class="fas fa-eye"></i>
            <div class="stat-mini-content">
              <h4>News Views</h4>
              <div class="number"><?= number_format($total_news * 150) ?></div>
            </div>
          </div>
          <div class="stat-mini">
            <i class="fas fa-share-alt"></i>
            <div class="stat-mini-content">
              <h4>Shares</h4>
              <div class="number"><?= number_format($total_news * 45) ?></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Chart Section -->
      <div class="chart-container">
        <h3><i class="fas fa-chart-line"></i> News Publishing Trend (Last 6 Months)</h3>
        <canvas id="newsChart" height="100"></canvas>
      </div>
    </main>
  </div>

  <script>



//    // Logout Modal Functions// Logout Modal Functions
function openLogoutModal() {
    const modal = document.getElementById('logoutModal');
    const content = document.querySelector('.logout-modal-content');
    
    // Close sidebar if open on mobile
    if (window.innerWidth <= 992) {
        const sidebar = document.getElementById('sidebar');
        if (sidebar && sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    }
    
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
    
    // Add keyboard focus to cancel button for accessibility
    setTimeout(() => {
        const cancelBtn = document.querySelector('.logout-modal-cancel');
        if (cancelBtn) cancelBtn.focus();
    }, 100);
}

function closeLogoutModal() {
    const modal = document.getElementById('logoutModal');
    const content = document.querySelector('.logout-modal-content');
    
    // Add closing animation
    content.style.transform = 'translateY(30px) scale(0.95)';
    content.style.opacity = '0';
    
    setTimeout(() => {
        modal.classList.remove('active');
        document.body.style.overflow = '';
        content.style.transform = '';
        content.style.opacity = '';
    }, 300);
}

function performLogout() {
    const confirmBtn = document.querySelector('.logout-modal-confirm');
    const originalText = confirmBtn.innerHTML;
    const originalWidth = confirmBtn.offsetWidth;
    
    // Show loading state with animation
    confirmBtn.innerHTML = `
        <i class="fas fa-spinner fa-spin me-2"></i>
        <span>Logging out...</span>
    `;
    confirmBtn.style.width = originalWidth + 'px';
    confirmBtn.disabled = true;
    confirmBtn.style.opacity = '0.8';
    
    // Disable cancel button too
    const cancelBtn = document.querySelector('.logout-modal-cancel');
    if (cancelBtn) {
        cancelBtn.disabled = true;
        cancelBtn.style.opacity = '0.6';
    }
    
    // Add success animation before redirect
    setTimeout(() => {
        confirmBtn.innerHTML = `
            <i class="fas fa-check me-2"></i>
            <span>Logged out successfully!</span>
        `;
        confirmBtn.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
        
        // Submit form after animation
        setTimeout(() => {
            document.getElementById('logoutForm').submit();
        }, 800);
    }, 1000);
}

// Close modal with ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeLogoutModal();
    }
});

// Close modal when clicking outside
document.addEventListener('click', function(e) {
    const modal = document.getElementById('logoutModal');
    if (e.target === modal) {
        closeLogoutModal();
    }
});

// Prevent modal close when clicking inside content
document.querySelector('.logout-modal-content').addEventListener('click', function(e) {
    e.stopPropagation();
});

// Also update menu toggle to close logout modal
document.getElementById('menuToggle').addEventListener('click', function() {
    const logoutModal = document.getElementById('logoutModal');
    if (logoutModal.classList.contains('active')) {
        closeLogoutModal();
    }
});

// Add click event to all sidebar nav items (except logout) to close modal
document.querySelectorAll('.nav-item:not(.logout-btn)').forEach(item => {
    item.addEventListener('click', function() {
        if (window.innerWidth <= 992) {
            const sidebar = document.getElementById('sidebar');
            if (sidebar && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        }
        
        // Close logout modal if open
        const logoutModal = document.getElementById('logoutModal');
        if (logoutModal.classList.contains('active')) {
            closeLogoutModal();
        }
    });
});

// Auto-close logout modal when window resizes to desktop
window.addEventListener('resize', function() {
    if (window.innerWidth > 992) {
        const logoutModal = document.getElementById('logoutModal');
        if (logoutModal.classList.contains('active')) {
            closeLogoutModal();
        }
    }
});

    // Toggle mobile menu
    document.getElementById('menuToggle').addEventListener('click', function() {
      document.getElementById('sidebar').classList.toggle('active');
    });

    // Auto-refresh pending count
    setInterval(function() {
      fetch('get_pending_count.php')
        .then(response => response.json())
        .then(data => {
          const badge = document.querySelector('.nav-item[href="approve_authors.php"] .badge');
          if(data.pending > 0) {
            if(badge) {
              badge.textContent = data.pending;
            } else {
              const link = document.querySelector('.nav-item[href="approve_authors.php"]');
              const newBadge = document.createElement('span');
              newBadge.className = 'badge';
              newBadge.textContent = data.pending;
              link.appendChild(newBadge);
            }
          } else if(badge) {
            badge.remove();
          }
        })
        .catch(error => console.error('Error:', error));
    }, 30000);

    // News Chart
    const ctx = document.getElementById('newsChart').getContext('2d');
    const months = <?php echo json_encode(array_keys($monthly_stats)); ?>;
    const counts = <?php echo json_encode(array_values($monthly_stats)); ?>;

    new Chart(ctx, {
      type: 'line',
      data: {
        labels: months.map(m => {
          const [year, month] = m.split('-');
          return new Date(year, month-1).toLocaleString('default', { month: 'short', year: '2-digit' });
        }),
        datasets: [{
          label: 'News Published',
          data: counts,
          borderColor: '#71B280',
          backgroundColor: 'rgba(113, 178, 128, 0.1)',
          borderWidth: 3,
          fill: true,
          tension: 0.4,
          pointBackgroundColor: '#134E5E',
          pointBorderColor: '#ffffff',
          pointBorderWidth: 2,
          pointRadius: 6
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: {
            labels: {
              color: '#134E5E',
              font: {
                size: 14,
                family: "'Poppins', sans-serif"
              }
            }
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            grid: {
              color: 'rgba(19, 78, 94, 0.1)'
            },
            ticks: {
              color: '#134E5E',
              font: {
                family: "'Poppins', sans-serif"
              }
            }
          },
          x: {
            grid: {
              color: 'rgba(19, 78, 94, 0.1)'
            },
            ticks: {
              color: '#134E5E',
              font: {
                family: "'Poppins', sans-serif"
              }
            }
          }
        }
      }
    });

    // Add hover effects to cards
    document.querySelectorAll('.stat-card').forEach(card => {
      card.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-8px)';
      });
      
      card.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0)';
      });
    });
  </script>
</body>
</html>