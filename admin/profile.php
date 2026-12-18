<?php
require_once __DIR__ . '/../config/database.php';
session_start();

// Admin authentication check
$adminRow = require_admin_auth($conn, 'login.php', isset($_GET['api']) || isset($_GET['id']));

$portalKeySuccess = '';
$portalKeyError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_portal_keys'])) {
    if (!verify_csrf()) {
        $portalKeyError = 'Security check failed. Please refresh and try again.';
    } else {
        $newAdminKey  = trim((string)($_POST['admin_portal_key'] ?? ''));
        $newAuthorKey = trim((string)($_POST['author_portal_key'] ?? ''));
        $confirmPwd   = (string)($_POST['confirm_admin_password'] ?? '');

        $adminId = (int)$_SESSION['admin_id'];
        $pStmt = $conn->prepare("SELECT password FROM admin WHERE id = ? LIMIT 1");
        $pStmt->bind_param("i", $adminId);
        $pStmt->execute();
        $pRow = $pStmt->get_result()->fetch_assoc();
        $pStmt->close();

        if (!$pRow || !password_verify($confirmPwd, (string)$pRow['password'])) {
            $portalKeyError = 'Incorrect administrator password. Keys were not changed.';
        } elseif (!preg_match('/^[A-Za-z0-9_-]{6,48}$/', $newAdminKey) || !preg_match('/^[A-Za-z0-9_-]{6,48}$/', $newAuthorKey)) {
            $portalKeyError = 'Each portal key must be 6â€“48 characters (letters, numbers, "-" or "_").';
        } elseif ($newAdminKey === $newAuthorKey) {
            $portalKeyError = 'Admin Portal Key and Author Portal Key must be different.';
        } elseif (nh_save_portal_keys($conn, $newAdminKey, $newAuthorKey, $adminId)) {
            if (table_exists($conn, 'admin_logs')) {
                $ip = get_client_ip();
                $detail = 'Updated portal keys from IP: ' . $ip;
                if ($lStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'Portal Keys Updated', ?)")) {
                    $lStmt->bind_param('is', $adminId, $detail);
                    $lStmt->execute();
                    $lStmt->close();
                }
            }
            $portalKeySuccess = 'Portal access keys updated! All previously trusted browsers must re-verify with the new keys.';
        } else {
            $portalKeyError = 'Failed to save portal access keys.';
        }
    }
}
$currentPortalKeys = nh_fetch_portal_keys($conn);

// Flat JSON lookup by ?id= for manage-users.php editAdmin()
if (isset($_GET['id']) && !isset($_GET['api'])) {
    $target_id = (int)$_GET['id'];
    if ($target_id <= 0) {
        json_response(['error' => 'Invalid admin ID'], 400);
    }
    $stmt = $conn->prepare("SELECT id, name, email, role, status, is_main_admin, created_at FROM admin WHERE id = ?");
    $stmt->bind_param("i", $target_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        json_response($row);
    }
    json_response(['error' => 'Admin not found'], 404);
}

// Check if it's an API request
$is_api = isset($_GET['api']) && $_GET['api'] == 'true';

if ($is_api) {
    $admin_id = (int)$_SESSION['admin_id'];
    $stmt = $conn->prepare("SELECT id, name, email, role, status, created_at FROM admin WHERE id = ?");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();

        $stats = [];
        $stats['total_articles'] = (int)($conn->query("SELECT COUNT(*) as count FROM news")->fetch_assoc()['count'] ?? 0);
        $stats['total_users'] = (int)($conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'] ?? 0);
        $stats['total_authors'] = (int)($conn->query("SELECT COUNT(*) as count FROM authors")->fetch_assoc()['count'] ?? 0);
        $stats['total_comments'] = (int)($conn->query("SELECT COUNT(*) as count FROM comments")->fetch_assoc()['count'] ?? 0);

        $recent_activity = $conn->query("
            (SELECT 'article' as type, title, created_at FROM news WHERE status = 'published' ORDER BY created_at DESC LIMIT 5)
            UNION ALL
            (SELECT 'user' as type, name as title, created_at FROM users ORDER BY created_at DESC LIMIT 5)
            ORDER BY created_at DESC LIMIT 10
        ");

        $activity = [];
        while ($recent_activity && ($row = $recent_activity->fetch_assoc())) {
            $activity[] = $row;
        }

        json_response([
            'success' => true,
            'admin' => $admin,
            'stats' => $stats,
            'recent_activity' => $activity,
            'server_time' => date('Y-m-d H:i:s'),
            'session_info' => [
                'admin_id' => (int)$_SESSION['admin_id'],
                'admin_name' => $_SESSION['admin_name'] ?? $admin['name']
            ]
        ]);
    } else {
        json_response(['error' => 'Admin not found'], 404);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Details - Admin Panel</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#F0F7F1]">
    <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>
    
    <div class="main-content">
        <div class="max-w-7xl mx-auto">
            <!-- Unified Forest Green Page Hero -->
            <div class="nh-page-hero">
                <div>
                    <span class="nh-hero-pill"><i class="fas fa-user-shield"></i> Administrator Account</span>
                    <h1>Admin Profile &amp; Security</h1>
                    <p>Inspect your administrator details, active session, and platform API status.</p>
                </div>
                <div class="nh-hero-actions">
                    <button type="button" onclick="refreshAdminData()" class="nh-hero-btn nh-hero-btn-solid" style="cursor:pointer;">
                        <i class="fas fa-sync-alt"></i> Refresh Data
                    </button>
                    <a href="dashboard.php" class="nh-hero-btn"><i class="fas fa-arrow-left"></i> Dashboard</a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Admin Profile -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-2xl p-8 shadow-lg">
                        <div class="flex items-center justify-between mb-8">
                            <h2 class="text-2xl font-bold text-gray-900">Admin Profile</h2>
                            <button onclick="refreshAdminData()" 
                                    class="px-4 py-2 bg-[#134E5E] text-white rounded-lg hover:bg-[#0d3a47] transition-colors">
                                <i class="fas fa-sync-alt mr-2"></i> Refresh Data
                            </button>
                        </div>

                        <div id="adminDetails" class="space-y-6">
                            <!-- Data will be loaded via AJAX -->
                            <div class="text-center py-12">
                                <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-200 flex items-center justify-center">
                                    <i class="fas fa-user-cog text-gray-400 text-2xl"></i>
                                </div>
                                <p class="text-gray-600">Loading admin details...</p>
                            </div>
                        </div>

                        <!-- Portal Access Keys Management -->
                        <div class="mt-8 pt-8 border-t border-gray-200">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                <div>
                                    <h3 class="text-xl font-bold text-[#134E5E]">Portal Access Keys</h3>
                                    <p class="text-sm text-gray-600">Change the unlock keys used for <code>Alt + Shift + P</code> and staff portals. Updating keys revokes older trusted browser cookies.</p>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#F0F7F1] text-[#134E5E] border border-[#d8e9dc]">
                                    <i class="fas fa-key mr-1 text-[#2E8B57]"></i> Live DB Config
                                </span>
                            </div>

                            <?php if ($portalKeySuccess): ?>
                                <div class="mb-4 p-4 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm font-medium">
                                    <i class="fas fa-check-circle mr-2"></i><?= e($portalKeySuccess) ?>
                                </div>
                            <?php elseif ($portalKeyError): ?>
                                <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium">
                                    <i class="fas fa-exclamation-circle mr-2"></i><?= e($portalKeyError) ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" class="p-5 bg-[#f7fbf8] rounded-xl border border-[#d8e9dc] space-y-4">
                                <?= csrf_field() ?>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-semibold text-[#134E5E] mb-1">Admin Portal Key</label>
                                        <div class="relative">
                                            <input type="password" id="adminPortalKeyInput" name="admin_portal_key"
                                                   value="<?= e($currentPortalKeys['admin_portal_key']) ?>"
                                                   minlength="6" maxlength="48" required
                                                   class="w-full px-3.5 py-2.5 pr-10 border border-[#cce3d0] rounded-lg bg-white text-sm font-mono">
                                            <button type="button" onclick="toggleKeyField('adminPortalKeyInput', this)"
                                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-500 hover:text-[#134E5E]">
                                                <i class="far fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-semibold text-[#134E5E] mb-1">Author Portal Key</label>
                                        <div class="relative">
                                            <input type="password" id="authorPortalKeyInput" name="author_portal_key"
                                                   value="<?= e($currentPortalKeys['author_portal_key']) ?>"
                                                   minlength="6" maxlength="48" required
                                                   class="w-full px-3.5 py-2.5 pr-10 border border-[#cce3d0] rounded-lg bg-white text-sm font-mono">
                                            <button type="button" onclick="toggleKeyField('authorPortalKeyInput', this)"
                                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-500 hover:text-[#134E5E]">
                                                <i class="far fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-[#134E5E] mb-1">Confirm Your Admin Password</label>
                                    <input type="password" name="confirm_admin_password" placeholder="Enter your admin password to save changes" required
                                           class="w-full px-3.5 py-2.5 border border-[#cce3d0] rounded-lg bg-white text-sm">
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                    <span class="text-xs text-gray-500">Allowed: 6â€“48 characters (<code>A-Z</code>, <code>0-9</code>, <code>-</code>, <code>_</code>)</span>
                                    <button type="submit" name="update_portal_keys"
                                            class="px-5 py-2.5 rounded-lg bg-gradient-to-r from-[#134E5E] to-[#2E8B57] text-white text-sm font-semibold hover:opacity-95 transition">
                                        <i class="fas fa-save mr-1.5"></i> Save Portal Keys
                                    </button>
                                </div>
                            </form>
                        </div>

                        <script>
                            function toggleKeyField(id, btn) {
                                const inp = document.getElementById(id);
                                const icon = btn.querySelector('i');
                                const show = inp.type === 'password';
                                inp.type = show ? 'text' : 'password';
                                icon.classList.toggle('fa-eye', !show);
                                icon.classList.toggle('fa-eye-slash', show);
                            }
                        </script>
                    </div>
                </div>

                <!-- Admin Statistics -->
                <div>
                    <div class="bg-gradient-to-br from-[#134E5E] to-[#71B280] rounded-2xl p-6 text-white shadow-lg">
                        <h3 class="text-xl font-bold mb-6">Quick Stats</h3>
                        <div id="adminStats" class="space-y-4">
                            <!-- Stats will be loaded via AJAX -->
                            <div class="space-y-4">
                                <div class="flex justify-between items-center p-3 bg-white/10 rounded-lg">
                                    <span>Articles</span>
                                    <span class="font-bold">Loading...</span>
                                </div>
                                <div class="flex justify-between items-center p-3 bg-white/10 rounded-lg">
                                    <span>Users</span>
                                    <span class="font-bold">Loading...</span>
                                </div>
                                <div class="flex justify-between items-center p-3 bg-white/10 rounded-lg">
                                    <span>Authors</span>
                                    <span class="font-bold">Loading...</span>
                                </div>
                                <div class="flex justify-between items-center p-3 bg-white/10 rounded-lg">
                                    <span>Comments</span>
                                    <span class="font-bold">Loading...</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Session Info -->
                    <div class="mt-8 bg-white rounded-2xl p-6 shadow-lg">
                        <h3 class="text-xl font-bold text-gray-900 mb-4">Session Information</h3>
                        <div id="sessionInfo" class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Session ID:</span>
                                <span class="font-mono text-gray-900"><?= substr(session_id(), 0, 10) ?>...</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Admin ID:</span>
                                <span class="font-mono text-gray-900"><?= $_SESSION['admin_id'] ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Login Time:</span>
                                <span class="font-mono text-gray-900"><?= date('H:i:s') ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Load admin details on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadAdminDetails();
            loadAdminStats();
        });

        function escAdminHtml(str) {
            const div = document.createElement('div');
            div.textContent = str == null ? '' : String(str);
            return div.innerHTML;
        }

        // Load admin details
        async function loadAdminDetails() {
            try {
                const response = await fetch('profile.php?api=true');
                const data = await response.json();
                
                if (data.success) {
                    const admin = data.admin;
                    const html = `
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <div class="mb-6">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Admin Name</label>
                                    <div class="flex items-center space-x-3">
                                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-[#134E5E] to-[#71B280] flex items-center justify-center text-white font-bold text-lg">
                                            ${escAdminHtml(admin.name.charAt(0).toUpperCase())}
                                        </div>
                                        <div class="text-lg font-semibold text-gray-900">${escAdminHtml(admin.name)}</div>
                                    </div>
                                </div>
                                
                                <div class="mb-6">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                                    <div class="p-3 bg-gray-50 rounded-lg">
                                        <div class="flex items-center text-gray-900">
                                            <i class="fas fa-envelope mr-2 text-gray-400"></i>
                                            ${escAdminHtml(admin.email)}
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-6">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Admin ID</label>
                                    <div class="p-3 bg-gray-50 rounded-lg">
                                        <code class="text-gray-900">${Number(admin.id)}</code>
                                    </div>
                                </div>
                            </div>
                            
                            <div>
                                <div class="mb-6">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Account Created</label>
                                    <div class="p-3 bg-gray-50 rounded-lg">
                                        <div class="flex items-center text-gray-900">
                                            <i class="fas fa-calendar-alt mr-2 text-gray-400"></i>
                                            ${new Date(admin.created_at).toLocaleDateString()}
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-6">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Current Session</label>
                                    <div class="p-3 bg-gray-50 rounded-lg">
                                        <div class="space-y-2">
                                            <div class="flex justify-between">
                                                <span class="text-gray-600">Session ID:</span>
                                                <span class="font-mono text-sm">${data.session_info.session_id.substring(0, 15)}...</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-gray-600">Server Time:</span>
                                                <span>${data.server_time}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-6">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Account Status</label>
                                    <div class="p-3 bg-green-50 border border-green-200 rounded-lg">
                                        <div class="flex items-center text-green-700">
                                            <i class="fas fa-check-circle mr-2"></i>
                                            Active and Verified
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('adminDetails').innerHTML = html;
                }
            } catch (error) {
                console.error('Error loading admin details:', error);
            }
        }

        // Load admin statistics
        async function loadAdminStats() {
            try {
                const response = await fetch('profile.php?api=true');
                const data = await response.json();
                
                if (data.success) {
                    const stats = data.stats;
                    const html = `
                        <div class="space-y-4">
                            <div class="flex justify-between items-center p-3 bg-white/10 rounded-lg">
                                <span>Total Articles</span>
                                <span class="font-bold text-lg">${stats.total_articles}</span>
                            </div>
                            <div class="flex justify-between items-center p-3 bg-white/10 rounded-lg">
                                <span>Total Users</span>
                                <span class="font-bold text-lg">${stats.total_users}</span>
                            </div>
                            <div class="flex justify-between items-center p-3 bg-white/10 rounded-lg">
                                <span>Total Authors</span>
                                <span class="font-bold text-lg">${stats.total_authors}</span>
                            </div>
                            <div class="flex justify-between items-center p-3 bg-white/10 rounded-lg">
                                <span>Total Comments</span>
                                <span class="font-bold text-lg">${stats.total_comments}</span>
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('adminStats').innerHTML = html;
                }
            } catch (error) {
                console.error('Error loading admin stats:', error);
            }
        }

        // Refresh admin data
        function refreshAdminData() {
            loadAdminDetails();
            loadAdminStats();
            
            // Show refresh notification
            const notification = document.createElement('div');
            notification.className = 'fixed top-24 right-8 bg-green-50 border-l-4 border-green-500 p-4 rounded-r-lg shadow-lg z-50';
            notification.innerHTML = `
                <div class="flex items-center space-x-3">
                    <i class="fas fa-check-circle text-green-500 text-xl"></i>
                    <div class="font-medium text-gray-800">Admin data refreshed successfully!</div>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // Test admin API
        async function testAdminAPI() {
            const apiResponse = document.getElementById('apiResponse');
            const pre = apiResponse.querySelector('pre');
            
            try {
                const response = await fetch('profile.php?api=true');
                const data = await response.json();
                
                pre.textContent = JSON.stringify(data, null, 2);
                apiResponse.classList.remove('hidden');
                
                // Scroll to response
                apiResponse.scrollIntoView({ behavior: 'smooth' });
            } catch (error) {
                pre.textContent = 'Error: ' + error.message;
                apiResponse.classList.remove('hidden');
            }
        }
    </script>
</body>
</html>