<?php
session_start();
require 'admin/config.php';

if (empty($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user info
$user_query = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user = $user_result->fetch_assoc();

// Check if it's an AJAX request
$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Get login history
$history_query = $conn->prepare("
    SELECT 
        id,
        user_id,
        login_time,
        ip_address,
        user_agent,
        location,
        status,
        logout_time
    FROM login_history 
    WHERE user_id = ? 
    ORDER BY login_time DESC
    LIMIT ? OFFSET ?
");

$history_query->bind_param("iii", $user_id, $limit, $offset);
$history_query->execute();
$history_result = $history_query->get_result();

// Count total history items
$count_query = $conn->prepare("
    SELECT COUNT(*) as total 
    FROM login_history 
    WHERE user_id = ?
");
$count_query->bind_param("i", $user_id);
$count_query->execute();
$count_result = $count_query->get_result();
$total_data = $count_result->fetch_assoc();
$total_history = $total_data['total'];
$total_pages = ceil($total_history / $limit);

// Get statistics
$stats_query = $conn->prepare("
    SELECT 
        COUNT(*) as total_logins,
        COUNT(DISTINCT DATE(login_time)) as unique_days,
        MIN(login_time) as first_login,
        MAX(login_time) as last_login,
        COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_attempts,
        COUNT(CASE WHEN logout_time IS NOT NULL THEN 1 END) as proper_logouts
    FROM login_history 
    WHERE user_id = ?
");
$stats_query->bind_param("i", $user_id);
$stats_query->execute();
$stats_result = $stats_query->get_result();
$stats = $stats_result->fetch_assoc();

// Get recent locations
$locations_query = $conn->prepare("
    SELECT location, COUNT(*) as count, MAX(login_time) as last_used
    FROM login_history 
    WHERE user_id = ? AND location IS NOT NULL AND location != ''
    GROUP BY location
    ORDER BY count DESC, last_used DESC
    LIMIT 5
");
$locations_query->bind_param("i", $user_id);
$locations_query->execute();
$locations_result = $locations_query->get_result();
$locations = [];
while($row = $locations_result->fetch_assoc()) {
    $locations[] = $row;
}

// If it's an AJAX request, return JSON and exit
if ($is_ajax) {
    $history_data = [];
    while($history = $history_result->fetch_assoc()) {
        // Parse user agent
        $browser = "Unknown";
        $os = "Unknown";
        $device = "Unknown";
        
        $user_agent = $history['user_agent'] ?? '';
        
        // Detect browser
        if (strpos($user_agent, 'Chrome') !== false) $browser = "Chrome";
        elseif (strpos($user_agent, 'Firefox') !== false) $browser = "Firefox";
        elseif (strpos($user_agent, 'Safari') !== false) $browser = "Safari";
        elseif (strpos($user_agent, 'Edge') !== false) $browser = "Edge";
        elseif (strpos($user_agent, 'Opera') !== false) $browser = "Opera";
        
        // Detect OS
        if (strpos($user_agent, 'Windows') !== false) $os = "Windows";
        elseif (strpos($user_agent, 'Mac') !== false) $os = "Mac OS";
        elseif (strpos($user_agent, 'Linux') !== false) $os = "Linux";
        elseif (strpos($user_agent, 'Android') !== false) $os = "Android";
        elseif (strpos($user_agent, 'iPhone') !== false) $os = "iOS";
        
        // Detect device
        if (strpos($user_agent, 'Mobile') !== false) $device = "Mobile";
        elseif (strpos($user_agent, 'Tablet') !== false) $device = "Tablet";
        else $device = "Desktop";
        
        $history_data[] = [
            'id' => $history['id'],
            'login_time' => $history['login_time'],
            'formatted_time' => date('M d, Y h:i A', strtotime($history['login_time'])),
            'ip_address' => $history['ip_address'] ?? 'N/A',
            'location' => $history['location'] ?? 'Unknown',
            'status' => $history['status'],
            'logout_time' => $history['logout_time'],
            'formatted_logout' => $history['logout_time'] ? date('M d, Y h:i A', strtotime($history['logout_time'])) : 'Still logged in',
            'duration' => $history['logout_time'] ? 
                formatDuration(strtotime($history['logout_time']) - strtotime($history['login_time'])) : 
                'Active',
            'browser' => $browser,
            'os' => $os,
            'device' => $device
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'history' => $history_data,
        'count' => $history_result->num_rows,
        'total' => $total_history,
        'page' => $page,
        'total_pages' => $total_pages,
        'stats' => $stats,
        'locations' => $locations
    ]);
    exit;
}

// Helper function to format duration
function formatDuration($seconds) {
    if ($seconds < 60) return $seconds . ' seconds';
    if ($seconds < 3600) return floor($seconds / 60) . ' minutes';
    if ($seconds < 86400) return floor($seconds / 3600) . ' hours';
    return floor($seconds / 86400) . ' days';
}

// Helper function to get browser icon
function getBrowserIcon($user_agent) {
    if (strpos($user_agent, 'Chrome') !== false) return 'fab fa-chrome';
    if (strpos($user_agent, 'Firefox') !== false) return 'fab fa-firefox';
    if (strpos($user_agent, 'Safari') !== false) return 'fab fa-safari';
    if (strpos($user_agent, 'Edge') !== false) return 'fab fa-edge';
    if (strpos($user_agent, 'Opera') !== false) return 'fab fa-opera';
    return 'fas fa-globe';
}

// Helper function to get OS icon
function getOSIcon($user_agent) {
    if (strpos($user_agent, 'Windows') !== false) return 'fab fa-windows';
    if (strpos($user_agent, 'Apple') !== false || strpos($user_agent, 'Mac') !== false) return 'fab fa-apple';
    if (strpos($user_agent, 'Linux') !== false) return 'fab fa-linux';
    if (strpos($user_agent, 'Android') !== false) return 'fab fa-android';
    return 'fas fa-laptop';
}

// Helper function to get status badge color
function getStatusColor($status) {
    switch($status) {
        case 'success': return 'success';
        case 'failed': return 'danger';
        case 'timeout': return 'warning';
        default: return 'secondary';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login History - News Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --dark-green: #134E5E;
            --light-green: #71B280;
            --light-bg: #F0F7F1;
            --white: #ffffff;
            --text-dark: #134E5E;
            --text-light: #5D737E;
            --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            --gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
            --shadow: 0 10px 40px rgba(19, 78, 94, 0.1);
            --shadow-lg: 0 20px 60px rgba(19, 78, 94, 0.15);
            --radius: 16px;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-dark);
        }

        /* Navigation */
        .main-nav {
            background: var(--gradient-bg);
            backdrop-filter: blur(10px);
            border-bottom: 2px solid rgba(113, 178, 128, 0.3);
        }

        .nav-logo {
            font-weight: 700;
            font-size: 1.5rem;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
        }

        .nav-link:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }

        .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.2);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: var(--radius);
            padding: 25px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            border-top: 4px solid var(--light-green);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            margin: 0 auto 20px;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark-green);
            line-height: 1;
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--text-light);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        /* History Card */
        .history-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid var(--light-green);
            transition: all 0.3s ease;
            box-shadow: var(--shadow);
        }

        .history-card:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-lg);
        }

        .history-card.failed {
            border-left-color: #dc3545;
            background: linear-gradient(to right, #fff5f5, white);
        }

        .history-card.success {
            border-left-color: #28a745;
            background: linear-gradient(to right, #f0fff4, white);
        }

        .history-card.active {
            border-left-color: #007bff;
            background: linear-gradient(to right, #f0f8ff, white);
            animation: pulse-active 2s infinite;
        }

        @keyframes pulse-active {
            0%, 100% { box-shadow: 0 5px 15px rgba(0, 123, 255, 0.1); }
            50% { box-shadow: 0 5px 20px rgba(0, 123, 255, 0.2); }
        }

        /* Device Badges */
        .device-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .browser-badge {
            background: rgba(66, 133, 244, 0.1);
            color: #4285f4;
        }

        .os-badge {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
        }

        .device-badge-type {
            background: rgba(155, 89, 182, 0.1);
            color: #9b59b6;
        }

        .location-badge {
            background: rgba(46, 204, 113, 0.1);
            color: #2ecc71;
        }

        /* Status Badges */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-success {
            background: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }

        .status-failed {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        .status-active {
            background: rgba(0, 123, 255, 0.1);
            color: #007bff;
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(113, 178, 128, 0.3);
            border-radius: 50%;
            border-top-color: var(--light-green);
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Toast Notification */
        #toastContainer {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
        }

        .toast {
            background: white;
            border-left: 4px solid var(--light-green);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 10px;
            box-shadow: var(--shadow);
            min-width: 300px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Pagination */
        .pagination-btn {
            padding: 8px 16px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .pagination-btn:hover {
            background: var(--light-bg);
            border-color: var(--light-green);
        }

        .pagination-btn.active {
            background: var(--light-green);
            color: white;
            border-color: var(--light-green);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 16px;
            box-shadow: var(--shadow);
        }

        .empty-icon {
            width: 100px;
            height: 100px;
            background: var(--light-bg);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .empty-icon i {
            font-size: 48px;
            color: var(--light-green);
        }

        /* Locations Section */
        .locations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .location-card {
            background: white;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }

        .location-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .location-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin: 0 auto 10px;
        }

        /* Security Alert */
        .security-alert {
            background: linear-gradient(to right, #fff3cd, #fff);
            border-left: 4px solid #ffc107;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }

        /* Time Badge */
        .time-badge {
            background: rgba(19, 78, 94, 0.1);
            color: var(--dark-green);
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* Duration Badge */
        .duration-badge {
            background: rgba(155, 89, 182, 0.1);
            color: #9b59b6;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
        }

        /* IP Address */
        .ip-address {
            font-family: 'Courier New', monospace;
            background: #f8f9fa;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.9rem;
        }

        /* Action Buttons */
        .action-btn {
            padding: 8px 16px;
            border-radius: 8px;
            border: none;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .action-btn-primary {
            background: var(--gradient-bg);
            color: white;
        }

        .action-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(19, 78, 94, 0.2);
        }

        .action-btn-danger {
            background: linear-gradient(to right, #dc3545, #c82333);
            color: white;
        }

        .action-btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.2);
        }

        .action-btn-secondary {
            background: white;
            color: var(--dark-green);
            border: 2px solid var(--light-green);
        }

        .action-btn-secondary:hover {
            background: var(--light-bg);
        }

        /* Tooltip */
        .custom-tooltip {
            position: relative;
            display: inline-block;
        }

        .custom-tooltip .tooltip-text {
            visibility: hidden;
            width: 200px;
            background-color: #333;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 8px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            transform: translateX(-50%);
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 0.85rem;
        }

        .custom-tooltip:hover .tooltip-text {
            visibility: visible;
            opacity: 1;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .history-card {
                padding: 15px;
            }
            
            .device-badge {
                font-size: 0.75rem;
                padding: 4px 8px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="main-nav navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="nav-logo" href="index.php">
                <i class="fas fa-newspaper"></i>
                <span>News Hub</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon text-white"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home me-1"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user me-1"></i> Profile
                        </a>
                    </li>
                    <li class="nav-link">
                        <a class="nav-link" href="reading-history.php">
                            <i class="fas fa-history me-1"></i> Reading History
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="login-history.php">
                            <i class="fas fa-sign-in-alt me-1"></i> Login History
                        </a>
                    </li>
                  <!--  <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i> Logout
                        </a>
                    </li> -->
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <!-- Page Header -->
        <div class="mb-5">
            <h1 class="display-6 fw-bold mb-3" style="color: var(--dark-green);">
                <i class="fas fa-sign-in-alt me-2"></i>Login History
            </h1>
            <p class="text-muted mb-4">Track all your login activities and sessions</p>
            
            <!-- Security Alert for Failed Attempts -->
            <?php if($stats['failed_attempts'] > 0): ?>
            <div class="security-alert mb-4">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-triangle text-warning me-3" style="font-size: 1.5rem;"></i>
                    <div>
                        <h6 class="mb-1 fw-bold">Security Notice</h6>
                        <p class="mb-0">You have <?= $stats['failed_attempts'] ?> failed login attempt(s). If these weren't you, consider changing your password.</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Stats Section -->
        <div class="stats-grid mb-5">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                <div class="stat-number"><?= $stats['total_logins'] ?? 0 ?></div>
                <div class="stat-label">Total Logins</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-number"><?= $stats['unique_days'] ?? 0 ?></div>
                <div class="stat-label">Unique Days</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-location-dot"></i>
                </div>
                <div class="stat-number"><?= count($locations) ?></div>
                <div class="stat-label">Locations</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number">
                    <?php 
                    if($stats['first_login']) {
                        echo date('M d', strtotime($stats['first_login']));
                    } else {
                        echo 'N/A';
                    }
                    ?>
                </div>
                <div class="stat-label">First Login</div>
            </div>
        </div>

        <!-- Locations Section -->
        <?php if(!empty($locations)): ?>
        <div class="card border-0 shadow-lg mb-5">
            <div class="card-header bg-transparent border-bottom py-3">
                <h5 class="mb-0 fw-bold" style="color: var(--dark-green);">
                    <i class="fas fa-map-marker-alt me-2"></i>Recent Login Locations
                </h5>
            </div>
            <div class="card-body">
                <div class="locations-grid">
                    <?php foreach($locations as $location): ?>
                    <div class="location-card">
                        <div class="location-icon">
                            <i class="fas fa-location-dot"></i>
                        </div>
                        <h6 class="fw-bold mb-2"><?= htmlspecialchars($location['location']) ?></h6>
                        <p class="text-muted mb-1 small">Used <?= $location['count'] ?> time(s)</p>
                        <p class="text-muted small">Last: <?= date('M d, Y', strtotime($location['last_used'])) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- History Section -->
        <div class="card border-0 shadow-lg">
            <div class="card-header bg-transparent border-bottom py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold" style="color: var(--dark-green);">
                        <i class="fas fa-history me-2"></i>Login Sessions
                        <span class="badge bg-light text-dark ms-2"><?= $total_history ?> total</span>
                    </h5>
                    <div>
                        <button class="action-btn action-btn-danger me-2" onclick="clearAllHistory()" <?= $total_history == 0 ? 'disabled' : '' ?>>
                            <i class="fas fa-trash-alt"></i> Clear All
                        </button>
                        <button class="action-btn action-btn-secondary" onclick="refreshHistory()">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="card-body">
                <!-- Loading State -->
                <div id="loadingHistory" class="text-center py-5 d-none">
                    <div class="loading mx-auto"></div>
                    <p class="text-muted mt-3">Loading login history...</p>
                </div>

                <!-- History Content -->
                <div id="historyContent">
                    <?php if($history_result->num_rows > 0): ?>
                        <?php while($history = $history_result->fetch_assoc()): 
                            $is_active = empty($history['logout_time']);
                            $card_class = $history['status'] == 'failed' ? 'failed' : ($is_active ? 'active' : 'success');
                            $status_class = $history['status'] == 'failed' ? 'status-failed' : ($is_active ? 'status-active' : 'status-success');
                            $status_text = $history['status'] == 'failed' ? 'Failed' : ($is_active ? 'Active' : 'Success');
                            $duration = $history['logout_time'] ? 
                                formatDuration(strtotime($history['logout_time']) - strtotime($history['login_time'])) : 
                                'Active';
                        ?>
                        <div class="history-card <?= $card_class ?>" id="history-<?= $history['id'] ?>">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                                        <span class="status-badge <?= $status_class ?>">
                                            <?= $status_text ?>
                                        </span>
                                        <span class="time-badge">
                                            <i class="far fa-clock"></i>
                                            <?= date('M d, Y h:i A', strtotime($history['login_time'])) ?>
                                        </span>
                                        <?php if($history['logout_time']): ?>
                                        <span class="duration-badge">
                                            <i class="fas fa-hourglass-half"></i>
                                            <?= $duration ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <span class="ip-address">
                                            <i class="fas fa-network-wired me-1"></i>
                                            <?= htmlspecialchars($history['ip_address'] ?? 'N/A') ?>
                                        </span>
                                        <?php if($history['location']): ?>
                                        <span class="location-badge device-badge ms-2">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?= htmlspecialchars($history['location']) ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="d-flex flex-wrap gap-2">
                                        <span class="browser-badge device-badge custom-tooltip" 
                                              title="<?= htmlspecialchars($history['user_agent'] ?? '') ?>">
                                            <i class="<?= getBrowserIcon($history['user_agent'] ?? '') ?>"></i>
                                            Browser
                                        </span>
                                        <span class="os-badge device-badge">
                                            <i class="<?= getOSIcon($history['user_agent'] ?? '') ?>"></i>
                                            OS
                                        </span>
                                        <?php if(strpos($history['user_agent'] ?? '', 'Mobile') !== false): ?>
                                        <span class="device-badge-type device-badge">
                                            <i class="fas fa-mobile-alt"></i>
                                            Mobile
                                        </span>
                                        <?php elseif(strpos($history['user_agent'] ?? '', 'Tablet') !== false): ?>
                                        <span class="device-badge-type device-badge">
                                            <i class="fas fa-tablet-alt"></i>
                                            Tablet
                                        </span>
                                        <?php else: ?>
                                        <span class="device-badge-type device-badge">
                                            <i class="fas fa-desktop"></i>
                                            Desktop
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                                    <div class="d-flex flex-column gap-2">
                                        <?php if($history['logout_time']): ?>
                                        <small class="text-muted">
                                            <i class="fas fa-sign-out-alt me-1"></i>
                                            Logout: <?= date('h:i A', strtotime($history['logout_time'])) ?>
                                        </small>
                                        <?php else: ?>
                                        <span class="badge bg-info text-white">
                                            <i class="fas fa-circle me-1"></i> Currently Active
                                        </span>
                                        <?php endif; ?>
                                        
                                        <div class="mt-2">
                                            <button class="btn btn-sm btn-outline-danger" 
                                                    onclick="removeHistory(<?= $history['id'] ?>)"
                                                    title="Remove this entry">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-history"></i>
                            </div>
                            <h4 class="mb-3" style="color: var(--dark-green);">No Login History Yet</h4>
                            <p class="text-muted mb-4">Your login history will appear here once you start using News Hub.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if($total_pages > 1): ?>
                <div class="mt-4">
                    <nav>
                        <ul class="pagination justify-content-center">
                            <?php if($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link pagination-btn" href="login-history.php?page=<?= $page - 1 ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link pagination-btn <?= $i == $page ? 'active' : '' ?>" 
                                           href="login-history.php?page=<?= $i ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php elseif($i == $page - 3 || $i == $page + 3): ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">...</span>
                                    </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link pagination-btn" href="login-history.php?page=<?= $page + 1 ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Information Section -->
        <div class="mt-5">
            <div class="row">
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="fw-bold mb-3" style="color: var(--dark-green);">
                                <i class="fas fa-info-circle me-2"></i>About Login History
                            </h6>
                            <ul class="list-unstyled text-muted small">
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Tracks all your login sessions
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Shows device and location information
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Helps identify suspicious activities
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    Auto-cleans old entries after 90 days
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="fw-bold mb-3" style="color: var(--dark-green);">
                                <i class="fas fa-shield-alt me-2"></i>Security Tips
                            </h6>
                            <ul class="list-unstyled text-muted small">
                                <li class="mb-2">
                                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                    Review login history regularly
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                    Report unfamiliar login locations
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                    Always log out from shared devices
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                    Use strong, unique passwords
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show toast notification
        function showToast(message, type = 'success', duration = 3000) {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            
            const icon = type === 'success' ? 'fa-check-circle' : 
                        type === 'error' ? 'fa-exclamation-circle' : 
                        type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
            
            const color = type === 'success' ? 'var(--light-green)' : 
                         type === 'error' ? '#dc3545' : 
                         type === 'warning' ? '#ffc107' : '#0dcaf0';
            
            toast.className = `toast`;
            toast.style.borderLeftColor = color;
            toast.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="fas ${icon} me-3" style="color: ${color}; font-size: 1.2rem;"></i>
                    <div class="flex-grow-1">
                        <strong>${type.charAt(0).toUpperCase() + type.slice(1)}!</strong>
                        <div class="text-muted small">${message}</div>
                    </div>
                    <button type="button" class="btn-close" onclick="this.closest('.toast').remove()"></button>
                </div>
            `;
            
            container.appendChild(toast);
            
            // Auto remove after duration
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateX(100%)';
                    setTimeout(() => toast.remove(), 300);
                }
            }, duration);
        }

        // Refresh history
        async function refreshHistory() {
            const loadingDiv = document.getElementById('loadingHistory');
            const contentDiv = document.getElementById('historyContent');
            
            loadingDiv.classList.remove('d-none');
            contentDiv.style.opacity = '0.5';
            
            try {
                // Reload the page after a short delay
                setTimeout(() => {
                    window.location.reload();
                }, 500);
            } catch (error) {
                showToast('Failed to refresh history', 'error');
            }
        }

        // Remove single history entry
        async function removeHistory(historyId) {
            if (!confirm('Are you sure you want to remove this login history entry?')) {
                return;
            }
            
            try {
                const response = await fetch('ajax/remove_login_history.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        history_id: historyId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const element = document.getElementById(`history-${historyId}`);
                    if (element) {
                        element.style.opacity = '0';
                        element.style.transform = 'translateX(-20px)';
                        setTimeout(() => {
                            element.remove();
                            updateStats();
                        }, 300);
                    }
                    showToast('Login history entry removed', 'success');
                } else {
                    showToast(result.message || 'Failed to remove entry', 'error');
                }
            } catch (error) {
                showToast('Network error occurred', 'error');
            }
        }

        // Clear all history
        async function clearAllHistory() {
            if (!confirm('Are you sure you want to clear ALL login history? This action cannot be undone.')) {
                return;
            }
            
            try {
                const response = await fetch('ajax/clear_login_history.php', {
                    method: 'POST'
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('All login history cleared successfully', 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    showToast(result.message || 'Failed to clear history', 'error');
                }
            } catch (error) {
                showToast('Network error occurred', 'error');
            }
        }

        // Update stats after removal
        function updateStats() {
            const remaining = document.querySelectorAll('[id^="history-"]').length;
            if (remaining === 0) {
                document.getElementById('historyContent').innerHTML = `
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-history"></i>
                        </div>
                        <h4 class="mb-3" style="color: var(--dark-green);">No Login History Yet</h4>
                        <p class="text-muted mb-4">Your login history will appear here once you start using News Hub.</p>
                    </div>
                `;
            }
        }

        // Auto-refresh active sessions every 30 seconds
        setInterval(() => {
            const activeSessions = document.querySelectorAll('.history-card.active');
            if (activeSessions.length > 0) {
                // Just update the timestamp for active sessions
                const now = new Date();
                activeSessions.forEach(session => {
                    const timeElement = session.querySelector('.time-badge');
                    if (timeElement) {
                        // You could update to show "X minutes ago" format
                    }
                });
            }
        }, 30000);

        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            const tooltips = document.querySelectorAll('.custom-tooltip');
            tooltips.forEach(tooltip => {
                tooltip.addEventListener('mouseenter', function(e) {
                    // Bootstrap tooltip is already initialized
                });
            });
        });
    </script>
</body>
</html>