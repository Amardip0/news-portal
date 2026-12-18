<?php
require_once __DIR__ . '/../config/database.php';
session_start();

// Check if user is admin and verify active DB status
$admin_data = require_admin_auth($conn, 'login.php');

$message = '';
$error = '';

$admin_id = (int)$admin_data['id'];
$admin_email = $_SESSION['admin_email'] ?? $admin_data['email'];
$admin_role = $admin_data['role'] ?? 'admin';
$admin_name = $admin_data['name'] ?? ($_SESSION['admin_name'] ?? 'Admin');

$is_main_admin = (int)($admin_data['is_main_admin'] ?? 0);
$is_super_admin = ($admin_email === 'superadmin@email.com' || $admin_role === 'superadmin' || $is_main_admin === 1);
if ($is_super_admin) {
    $admin_role = 'superadmin';
}

// Handle Add New Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin']) && ($is_main_admin || $is_super_admin)) {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirm_password = trim($_POST['confirm_password'] ?? '');
        $role = trim($_POST['role'] ?? 'admin');

        if (empty($name) || empty($email) || empty($password) || empty($role)) {
            $error = "All fields are required!";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format!";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match!";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters!";
        } elseif ($role === 'superadmin' && !$is_super_admin) {
            $error = "Only Super Admin can create Super Admin accounts!";
        } else {
            $check_stmt = $conn->prepare("SELECT id FROM admin WHERE email = ?");
            $check_stmt->bind_param("s", $email);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $error = "Admin with this email already exists!";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $is_main_admin_val = ($role === 'superadmin') ? 1 : 0;
                $stmt = $conn->prepare("INSERT INTO admin (name, email, password, role, status, is_main_admin, created_at) VALUES (?, ?, ?, ?, 'active', ?, NOW())");
                $stmt->bind_param("ssssi", $name, $email, $hashed_password, $role, $is_main_admin_val);
                if ($stmt->execute()) {
                    $message = "Admin added successfully!";
                } else {
                    $error = "Error adding admin: " . $conn->error;
                }
                $stmt->close();
            }
            $check_stmt->close();
        }
    }
}

// Handle Update Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_admin'])) {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $id = (int)($_POST['admin_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? 'admin');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        $target_stmt = $conn->prepare("SELECT role, status, is_main_admin FROM admin WHERE id = ?");
        $target_stmt->bind_param("i", $id);
        $target_stmt->execute();
        $target_admin = $target_stmt->get_result()->fetch_assoc();
        $target_stmt->close();

        if (!$target_admin) {
            $error = "Admin not found!";
        } else {
            $can_edit = false;
            $can_change_role = false;
            if ($is_super_admin) {
                $can_edit = true;
                $can_change_role = true;
            } elseif ($is_main_admin && !$target_admin['is_main_admin']) {
                $can_edit = true;
                $can_change_role = ($role !== 'superadmin');
            } elseif ($id === $admin_id) {
                $can_edit = true;
                $can_change_role = false;
            }

            if (!$can_edit) {
                $error = "You don't have permission to edit this admin!";
            } else {
                // Prevent any admin from deactivating or demoting themselves, or disabling Main Admin
                if ($id === $admin_id || ((int)($target_admin['is_main_admin'] ?? 0) === 1)) {
                    $role = $target_admin['role'] ?? 'admin';
                    $status = 'active';
                } elseif (!$can_change_role) {
                    $role = $target_admin['role'] ?? 'admin';
                    $status = $target_admin['status'] ?? 'active';
                }

                $check_stmt = $conn->prepare("SELECT id FROM admin WHERE email = ? AND id != ?");
                $check_stmt->bind_param("si", $email, $id);
                $check_stmt->execute();
                if ($check_stmt->get_result()->num_rows > 0) {
                    $error = "Another admin already has this email!";
                } else {
                    $stmt = $conn->prepare("UPDATE admin SET name = ?, email = ?, role = ?, status = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->bind_param("ssssi", $name, $email, $role, $status, $id);
                    if ($stmt->execute()) {
                        $message = "Admin updated successfully!";
                    } else {
                        $error = "Error updating admin: " . $conn->error;
                    }
                    $stmt->close();
                }
                $check_stmt->close();
            }
        }
    }
}

// Handle Delete Admin (CSRF protected)
if (isset($_GET['delete_admin'])) {
    if (!verify_csrf($_GET['csrf'] ?? '')) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $id = intval($_GET['delete_admin']);
        $can_delete = false;
        if ($id === $admin_id) {
            $error = "You cannot delete your own account!";
        } elseif (!$is_super_admin && !$is_main_admin) {
            $error = "You don't have permission to delete administrators!";
        } else {
            $target_stmt = $conn->prepare("SELECT is_main_admin, email FROM admin WHERE id = ?");
            $target_stmt->bind_param("i", $id);
            $target_stmt->execute();
            $target_result = $target_stmt->get_result();
            if ($target_result->num_rows > 0) {
                $target_admin = $target_result->fetch_assoc();
                if ((int)($target_admin['is_main_admin'] ?? 0) === 1) {
                    $error = "Primary Main Admin account is protected and cannot be deleted!";
                } else {
                    $can_delete = true;
                }
            } else {
                $error = "Admin account not found!";
            }
            $target_stmt->close();
        }

        if ($can_delete) {
            $stmt = $conn->prepare("DELETE FROM admin WHERE id = ? AND is_main_admin = 0 AND id != ?");
            $stmt->bind_param("ii", $id, $admin_id);
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $message = "Admin deleted successfully!";
                if (table_exists($conn, 'admin_logs')) {
                    $l = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'Delete Admin', ?)");
                    if ($l) {
                        $d = "Deleted admin #{$id}";
                        $l->bind_param("is", $admin_id, $d);
                        $l->execute();
                        $l->close();
                    }
                }
            } else {
                $error = "Unable to delete protected or missing admin.";
            }
            $stmt->close();
        }
    }
}

// Handle Reset Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $id = (int)($_POST['admin_id'] ?? 0);
        if ($id === $admin_id) {
            $error = "You cannot reset your own password from here!";
        } elseif ($is_super_admin || $is_main_admin) {
            $new_password = bin2hex(random_bytes(4));
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admin SET password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $id);
            if ($stmt->execute()) {
                $message = "Password reset successfully! New password: " . $new_password;
            } else {
                $error = "Error resetting password: " . $conn->error;
            }
            $stmt->close();
        } else {
            $error = "You don't have permission to reset passwords!";
        }
    }
}

// Handle Delete User (CSRF protected)
if (isset($_GET['delete_user'])) {
    if (!verify_csrf($_GET['csrf'] ?? '')) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $id = intval($_GET['delete_user']);
        if ($is_main_admin || $is_super_admin) {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $message = "User deleted successfully!";
            } else {
                $error = "Error deleting user: " . $conn->error;
            }
            $stmt->close();
        } else {
            $error = "You don't have permission to delete users!";
        }
    }
}

// Handle Verify Reader Email (CSRF protected)
if (isset($_GET['verify_user'])) {
    if (!verify_csrf($_GET['csrf'] ?? '')) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        ensure_user_auth_columns($conn);
        $id = intval($_GET['verify_user']);
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE users SET email_verified = 1, otp_code = NULL, otp_expire = NULL WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $message = "User email marked as verified!";
            } else {
                $error = "Error verifying user: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

ensure_user_auth_columns($conn);

// Fetch all admins
$admins_query = "SELECT * FROM admin ORDER BY is_main_admin DESC, FIELD(role, 'superadmin', 'admin', 'moderator', 'editor'), id DESC";
$admins_result = $conn->query($admins_query);

// Fetch all users safely with prepared statement
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $like = "%$search%";
    $u_stmt = $conn->prepare("SELECT * FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC");
    $u_stmt->bind_param("ss", $like, $like);
    $u_stmt->execute();
    $users_result = $u_stmt->get_result();
} else {
    $users_result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
}

// Get statistics
$stats = [
    'total_admins' => $conn->query("SELECT COUNT(*) as count FROM admin")->fetch_assoc()['count'],
    'active_admins' => $conn->query("SELECT COUNT(*) as count FROM admin WHERE status = 'active'")->fetch_assoc()['count'],
    'inactive_admins' => $conn->query("SELECT COUNT(*) as count FROM admin WHERE status = 'inactive'")->fetch_assoc()['count'],
    'total_users' => $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'],
    'today_users' => $conn->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['count'],
    'super_admins' => $conn->query("SELECT COUNT(*) as count FROM admin WHERE role = 'superadmin' OR is_main_admin = 1")->fetch_assoc()['count']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins & Users - Forest Green Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Forest Green Theme */
        :root {
            --forest-dark: #0a2f3a;
            --forest-primary: #134E5E;
            --forest-secondary: #2E8B57;
            --forest-accent: #11998e;
            --forest-light: #71B280;
            --forest-lighter: #9CCB86;
            --forest-lightest: #F0F7F1;
            --forest-white: #ffffff;
            --forest-text: #134E5E;
            --forest-text-light: #5D737E;
            --forest-border: #c8e6c9;
            --forest-gradient: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            --forest-gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
            --sidebar-bg: #134E5E;
            --sidebar-hover: #1A5D6E;
            --sidebar-text: #ffffff;
            --sidebar-icon: #71B280;
            --danger: #dc3545;
            --warning: #ffc107;
            --success: #28a745;
            --info: #17a2b8;
            --gold: #ffd700;
            --purple: #2E8B57;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--forest-lightest);
            color: var(--forest-text);
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: var(--forest-gradient);
        }

        .sidebar-header h2 {
            font-size: 22px;
            margin-bottom: 5px;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.9;
            color: var(--forest-lighter);
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 14px 25px;
            color: var(--sidebar-text);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            font-size: 15px;
            margin: 2px 0;
        }

        .sidebar-nav a i {
            margin-right: 15px;
            width: 20px;
            text-align: center;
            color: var(--sidebar-icon);
            font-size: 16px;
        }

        .sidebar-nav a:hover {
            background: var(--sidebar-hover);
            border-left-color: var(--forest-light);
            padding-left: 30px;
        }

        .sidebar-nav a.active {
            background: rgba(113, 178, 128, 0.2);
            border-left-color: var(--forest-light);
            font-weight: 500;
            color: var(--forest-light);
        }

        .sidebar-stats {
            padding: 20px;
            background: rgba(0, 0, 0, 0.15);
            margin: 20px;
            border-radius: 12px;
            font-size: 13px;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            font-size: 12px;
            opacity: 0.7;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 25px;
            width: calc(100% - 260px);
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding: 20px;
            background: var(--forest-white);
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--forest-border);
        }

        .header-left h1 {
            font-size: 24px;
            color: var(--forest-text);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-left p {
            color: var(--forest-text-light);
            font-size: 14px;
        }

        .header-right {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        /* Buttons */
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            border: none;
            font-size: 14px;
        }

        .btn-primary {
            background: var(--forest-gradient);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(19, 78, 94, 0.3);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-warning {
            background: var(--warning);
            color: #856404;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-info {
            background: var(--info);
            color: white;
        }

        /* Alerts */
        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid transparent;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from { transform: translateY(-10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--forest-white);
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid var(--forest-border);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
        }

        .stat-card:nth-child(1)::before { background: var(--forest-gradient-light); }
        .stat-card:nth-child(2)::before { background: var(--success); }
        .stat-card:nth-child(3)::before { background: var(--purple); }
        .stat-card:nth-child(4)::before { background: var(--info); }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            font-size: 22px;
            color: white;
            background: var(--forest-gradient);
        }

        .stat-number {
            font-size: 34px;
            font-weight: 700;
            color: var(--forest-text);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--forest-text-light);
            font-size: 14px;
            font-weight: 500;
        }

        /* Badges */
        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge-main {
            background: var(--gold);
            color: #856404;
        }

        .badge-super {
            background: var(--purple);
            color: white;
        }

        .badge-admin {
            background: var(--success);
            color: white;
        }

        .badge-moderator {
            background: var(--info);
            color: white;
        }

        .badge-editor {
            background: var(--forest-secondary);
            color: white;
        }

        .badge-active {
            background: #d4edda;
            color: #155724;
        }

        .badge-inactive {
            background: #e2e3e5;
            color: #383d41;
        }

        /* Tabs */
        .tabs {
            display: flex;
            background: var(--forest-white);
            border-radius: 10px 10px 0 0;
            overflow: hidden;
            margin-bottom: 0;
            border: 1px solid var(--forest-border);
            border-bottom: none;
        }

        .tab-btn {
            padding: 16px 30px;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 600;
            color: var(--forest-text-light);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
        }

        .tab-btn.active {
            background: var(--forest-gradient);
            color: white;
            border-bottom: 3px solid var(--forest-light);
        }

        /* Table Card */
        .table-card {
            background: var(--forest-white);
            border-radius: 0 0 12px 12px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--forest-border);
            margin-bottom: 25px;
        }

        .table-header {
            background: var(--forest-gradient);
            color: white;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-header h3 {
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        th {
            padding: 16px;
            text-align: left;
            color: var(--forest-text);
            font-weight: 600;
            border-bottom: 2px solid var(--forest-border);
            font-size: 14px;
            background: var(--forest-lightest);
        }

        td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--forest-border);
            color: var(--forest-text);
            font-size: 14px;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: rgba(113, 178, 128, 0.05);
        }

        /* Admin Avatar */
        .admin-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--forest-gradient-light);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
        }

        .main-admin-avatar {
            background: var(--gold);
            color: #856404;
        }

        .super-admin-avatar {
            background: var(--purple);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            min-width: 65px;
            justify-content: center;
            border: none;
            cursor: pointer;
        }

        .btn-edit {
            background: var(--info);
            color: white;
        }

        .btn-edit:hover {
            background: #138496;
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(23, 162, 184, 0.2);
        }

        .btn-reset {
            background: var(--warning);
            color: #856404;
        }

        .btn-reset:hover {
            background: #e0a800;
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(255, 193, 7, 0.2);
        }

        .btn-delete {
            background: var(--danger);
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(220, 53, 69, 0.2);
        }

        .btn-view {
            background: var(--forest-secondary);
            color: white;
        }

        .btn-view:hover {
            background: #1e7e34;
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(40, 167, 69, 0.2);
        }

        /* Search Form */
        .search-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .form-control {
            padding: 10px 15px;
            border: 1px solid var(--forest-border);
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: var(--forest-white);
            color: var(--forest-text);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--forest-light);
            box-shadow: 0 0 0 3px rgba(113, 178, 128, 0.2);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .modal-header {
            background: var(--forest-gradient);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-body {
            padding: 20px;
            overflow-y: auto;
            max-height: calc(90vh - 140px);
        }

        .modal-close {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            padding: 5px;
        }

        /* Form Groups */
        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: var(--forest-text);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Mobile Menu */
        .mobile-menu-btn {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1001;
            background: var(--forest-gradient);
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 8px;
            font-size: 18px;
            cursor: pointer;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .mobile-menu-btn {
                display: flex;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab-btn {
                width: 100%;
                justify-content: center;
            }
            
            .search-form {
                flex-direction: column;
                width: 100%;
            }
            
            .search-form input {
                width: 100%;
            }
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--forest-text-light);
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--forest-border);
            opacity: 0.5;
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--forest-lightest);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--forest-light);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--forest-secondary);
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/admin-sidebar.php'; ?>

<!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <h1><i class="fas fa-users-cog"></i> Manage Admins & Users</h1>
                <p>
                    <?php if($is_main_admin): ?>
                        <span class="badge badge-main"><i class="fas fa-crown"></i> Main Administrator</span>
                    <?php elseif($admin_role === 'superadmin'): ?>
                        <span class="badge badge-super"><i class="fas fa-shield-alt"></i> Super Admin</span>
                    <?php else: ?>
                        <span class="badge badge-admin"><i class="fas fa-user-cog"></i> <?= ucfirst($admin_role) ?></span>
                    <?php endif; ?>
                </p>
            </div>
            <div class="header-right">
                <?php if($is_main_admin || $is_super_admin): ?>
                    <button class="btn btn-primary" onclick="openAddAdminModal()">
                        <i class="fas fa-user-plus"></i> Add Admin
                    </button>
                <?php endif; ?>
                <a href="dashboard.php" class="btn btn-success">
                    <i class="fas fa-arrow-left"></i> Dashboard
                </a>
            </div>
        </div>

        <!-- Messages -->
        <?php if($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= e($message) ?>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-number"><?= $stats['total_admins'] ?></div>
                <div class="stat-label">Total Admins</div>
                <div style="font-size: 13px; color: var(--forest-text-light); margin-top: 5px;">
                    <?= $stats['inactive_admins'] ?> inactive
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--success);">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-number"><?= $stats['active_admins'] ?></div>
                <div class="stat-label">Active Admins</div>
                <div style="font-size: 13px; color: var(--forest-text-light); margin-top: 5px;">
                    Currently active
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--purple);">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="stat-number"><?= $stats['super_admins'] ?></div>
                <div class="stat-label">Super Admins</div>
                <div style="font-size: 13px; color: var(--forest-text-light); margin-top: 5px;">
                    With full access
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--info);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number"><?= $stats['total_users'] ?></div>
                <div class="stat-label">Total Users</div>
                <div style="font-size: 13px; color: var(--forest-text-light); margin-top: 5px;">
                    +<?= $stats['today_users'] ?> today
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab-btn active" onclick="switchTab('admins', this)">
                <i class="fas fa-user-shield"></i> Admins (<?= $stats['total_admins'] ?>)
            </button>
            <button class="tab-btn" onclick="switchTab('users', this)">
                <i class="fas fa-users"></i> Users (<?= $stats['total_users'] ?>)
            </button>
        </div>

        <!-- Admins Tab -->
        <div id="adminsTab" class="table-card">
            <div class="table-header">
                <h3><i class="fas fa-list"></i> Admin List</h3>
                <div class="search-form">
                    <span style="background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 20px;">
                        <?= $admins_result->num_rows ?> admins
                    </span>
                </div>
            </div>
            
            <div class="table-container">
                <?php if($admins_result->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Admin</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($admin = $admins_result->fetch_assoc()): 
                                $is_current = ($admin['id'] == $admin_id);
                                $avatar_class = $admin['is_main_admin'] == 1 ? 'main-admin-avatar' : 
                                              ($admin['role'] === 'superadmin' ? 'super-admin-avatar' : 'admin-avatar');
                                $badge_class = $admin['is_main_admin'] == 1 ? 'badge-main' : 
                                              ($admin['role'] === 'superadmin' ? 'badge-super' : 
                                              ($admin['role'] === 'admin' ? 'badge-admin' : 
                                              ($admin['role'] === 'moderator' ? 'badge-moderator' : 'badge-editor')));
                            ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div class="admin-avatar <?= $avatar_class ?>">
                                            <?= strtoupper(substr($admin['name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 600; color: var(--forest-text);">
                                                <?= htmlspecialchars($admin['name']) ?>
                                                <?= $is_current ? ' <span style="color: var(--info);">(You)</span>' : '' ?>
                                            </div>
                                            <div style="font-size: 12px; color: var(--forest-text-light);">
                                                ID: #<?= $admin['id'] ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($admin['email']) ?></td>
                                <td>
                                    <span class="badge <?= $badge_class ?>">
                                        <i class="fas fa-<?= 
                                            $admin['is_main_admin'] == 1 ? 'crown' : 
                                            ($admin['role'] === 'superadmin' ? 'shield-alt' : 
                                            ($admin['role'] === 'admin' ? 'user-cog' : 
                                            ($admin['role'] === 'moderator' ? 'shield' : 'edit')))
                                        ?>"></i>
                                        <?= $admin['is_main_admin'] == 1 ? 'Main Admin' : ucfirst($admin['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= $admin['status'] == 'active' ? 'badge-active' : 'badge-inactive' ?>">
                                        <?= ucfirst($admin['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="font-size: 13px;">
                                        <?= date('M d, Y', strtotime($admin['created_at'])) ?>
                                        <div style="color: var(--forest-text-light); font-size: 11px;">
                                            <?= date('h:i A', strtotime($admin['created_at'])) ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if($is_main_admin || $is_super_admin || $is_current): ?>
                                            <button class="btn-action btn-edit" onclick="editAdmin(<?= $admin['id'] ?>)">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                        <?php endif; ?>
                                        
                                        <?php if(($is_main_admin || $is_super_admin) && !$admin['is_main_admin'] && !$is_current): ?>
                                            <button class="btn-action btn-reset" onclick="resetPassword(<?= $admin['id'] ?>, '<?= addslashes(htmlspecialchars($admin['name'])) ?>')">
                                                <i class="fas fa-key"></i> Reset
                                            </button>
                                            <a href="?delete_admin=<?= $admin['id'] ?>&csrf=<?= urlencode(csrf_token()) ?>" 
                                               class="btn-action btn-delete"
                                               onclick="return confirm('Are you sure you want to delete admin: <?= addslashes($admin['name']) ?>?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        <?php else: ?>
                                            <span class="badge" style="background: #F0F7F1; color: #134E5E; border: 1px solid #c8e6c9; font-size: 11px;">
                                                <i class="fas fa-shield-alt"></i> <?= $is_current ? 'Self-Protected' : 'Protected' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-user-shield fa-3x"></i>
                        <p style="font-size: 18px; font-weight: 600; margin-bottom: 10px; color: var(--forest-text);">
                            No administrators found
                        </p>
                        <?php if($is_main_admin || $is_super_admin): ?>
                            <p style="font-size: 14px; max-width: 400px; margin: 0 auto;">
                                Add your first administrator using the "Add Admin" button.
                            </p>
                            <button class="btn btn-primary" style="margin-top: 15px;" onclick="openAddAdminModal()">
                                <i class="fas fa-user-plus"></i> Add Admin
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Users Tab -->
        <div id="usersTab" class="table-card" style="display: none;">
            <div class="table-header">
                <h3><i class="fas fa-list"></i> User List</h3>
                <form method="GET" class="search-form">
                    <input type="hidden" name="tab" value="users">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                           placeholder="Search users by name or email..." class="form-control">
                    <button type="submit" class="btn-action" style="background: var(--forest-primary); color: white;">
                        <i class="fas fa-search"></i>
                    </button>
                    <?php if($search): ?>
                        <a href="?tab=users" class="btn-action" style="background: var(--danger); color: white;">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="table-container">
                <?php if($users_result->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Email &amp; Verification</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($user = $users_result->fetch_assoc()):
                                $isVerified = ((int)($user['email_verified'] ?? 0) === 1);
                                $isGoogleUser = ((string)($user['auth_provider'] ?? '') === 'google' || !empty($user['google_id']));
                                $isGhUser = ((string)($user['auth_provider'] ?? '') === 'github' || !empty($user['github_id']));
                            ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div class="admin-avatar">
                                            <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 600; color: var(--forest-text);">
                                                <?= htmlspecialchars($user['name']) ?>
                                            </div>
                                            <div style="font-size: 12px; color: var(--forest-text-light);">
                                                ID: #<?= $user['id'] ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="margin-bottom:4px;"><?= htmlspecialchars($user['email']) ?></div>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                        <?php if ($isVerified): ?>
                                            <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#dcfce7;color:#166534;">
                                                <i class="fas fa-check-circle"></i> Verified
                                            </span>
                                        <?php else: ?>
                                            <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#fef3c7;color:#92400e;">
                                                <i class="fas fa-clock"></i> Unverified
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($isGoogleUser): ?>
                                            <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#e0f2fe;color:#075985;">
                                                <i class="fab fa-google"></i> Google
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($isGhUser): ?>
                                            <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#f3f4f6;color:#111827;">
                                                <i class="fab fa-github"></i> GitHub
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 13px;">
                                        <?= date('M d, Y', strtotime($user['created_at'])) ?>
                                        <div style="color: var(--forest-text-light); font-size: 11px;">
                                            <?= date('h:i A', strtotime($user['created_at'])) ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if (!$isVerified): ?>
                                            <a href="?tab=users&verify_user=<?= $user['id'] ?>&csrf=<?= urlencode(csrf_token()) ?>"
                                               class="btn-action" style="background: var(--success); color: white;"
                                               title="Mark Email Verified">
                                                <i class="fas fa-check"></i> Verify
                                            </a>
                                        <?php endif; ?>
                                        <a href="user-details.php?id=<?= $user['id'] ?>" 
                                           class="btn-action btn-view" 
                                           title="View User Details">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <?php if($is_main_admin || $is_super_admin): ?>
                                            <a href="?tab=users&delete_user=<?= $user['id'] ?>&csrf=<?= urlencode(csrf_token()) ?>" 
                                               class="btn-action btn-delete" 
                                               onclick="return confirm('Are you sure you want to delete user: <?= addslashes($user['name']) ?>?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-users fa-3x"></i>
                        <p style="font-size: 18px; font-weight: 600; margin-bottom: 10px; color: var(--forest-text);">
                            <?= $search ? 'No matching users found' : 'No users yet' ?>
                        </p>
                        <p style="font-size: 14px; max-width: 400px; margin: 0 auto;">
                            <?= $search ? 'Try adjusting your search terms.' : 'Users will appear here when they register.' ?>
                        </p>
                        <?php if($search): ?>
                            <a href="?" class="btn btn-primary" style="margin-top: 15px;">
                                <i class="fas fa-times"></i> Clear Search
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add/Edit Admin Modal -->
    <div class="modal" id="adminModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle"><i class="fas fa-user-plus"></i> Add New Admin</h3>
                <button class="modal-close" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" id="adminForm">
                <?= csrf_field() ?>
                <input type="hidden" name="admin_id" id="admin_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name *</label>
                        <input type="text" name="name" id="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address *</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user-tag"></i> Role *</label>
                        <select name="role" id="role" class="form-control" required>
                            <?php if($is_super_admin): ?>
                                <option value="superadmin">Super Admin</option>
                            <?php endif; ?>
                            <option value="admin">Admin</option>
                            <option value="moderator">Moderator</option>
                            <option value="editor">Editor</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="statusField" style="display: none;">
                        <label><i class="fas fa-circle"></i> Status *</label>
                        <select name="status" id="status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="passwordField">
                        <label><i class="fas fa-lock"></i> Password *</label>
                        <input type="password" name="password" id="password" class="form-control" required>
                    </div>
                    
                    <div class="form-group" id="confirmPasswordField">
                        <label><i class="fas fa-lock"></i> Confirm Password *</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                    </div>
                </div>
                <div style="padding: 20px; border-top: 1px solid var(--forest-border); display: flex; gap: 10px;">
                    <button type="button" class="btn-action" style="flex: 1; background: var(--forest-text-light); color: white;" onclick="closeModal()">
                        Cancel
                    </button>
                    <button type="submit" name="add_admin" id="submitBtn" class="btn-action" style="flex: 1; background: var(--forest-primary); color: white;">
                        <span id="submitButtonText">Add Admin</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div class="modal" id="resetModal">
        <div class="modal-content">
            <div class="modal-header" style="background: var(--warning);">
                <h3><i class="fas fa-key"></i> Reset Admin Password</h3>
                <button class="modal-close" onclick="closeResetModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" id="resetForm">
                <?= csrf_field() ?>
                <input type="hidden" name="admin_id" id="reset_admin_id">
                <div class="modal-body">
                    <p>Are you sure you want to reset password for <strong id="reset_admin_name"></strong>?</p>
                    <div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin-top: 15px; display: flex; gap: 10px; align-items: center;">
                        <i class="fas fa-exclamation-triangle" style="color: #856404;"></i>
                        <span style="color: #856404; font-size: 13px;">
                            A new temporary password will be generated and displayed. The admin will need to use this new password to login.
                        </span>
                    </div>
                </div>
                <div style="padding: 20px; border-top: 1px solid var(--forest-border); display: flex; gap: 10px;">
                    <button type="button" class="btn-action" style="flex: 1; background: var(--forest-text-light); color: white;" onclick="closeResetModal()">
                        Cancel
                    </button>
                    <button type="submit" name="reset_password" class="btn-action" style="flex: 1; background: var(--warning); color: #856404;">
                        Reset Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Tab switching
        function switchTab(tabName, btnEl) {
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            if (btnEl) {
                btnEl.classList.add('active');
            }

            document.querySelectorAll('.table-card').forEach(content => {
                content.style.display = 'none';
            });
            const target = document.getElementById(tabName + 'Tab');
            if (target) target.style.display = 'block';
        }

        // Modal functions
        function openAddAdminModal() {
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Add New Admin';
            document.getElementById('submitButtonText').textContent = 'Add Admin';
            document.getElementById('admin_id').value = '';
            document.getElementById('name').value = '';
            document.getElementById('email').value = '';
            document.getElementById('role').value = 'admin';
            document.getElementById('statusField').style.display = 'none';
            document.getElementById('passwordField').style.display = 'block';
            document.getElementById('confirmPasswordField').style.display = 'block';
            document.getElementById('password').required = true;
            document.getElementById('confirm_password').required = true;
            document.getElementById('submitBtn').name = 'add_admin';
            document.getElementById('role').disabled = false;
            document.getElementById('status').disabled = false;
            document.getElementById('adminModal').style.display = 'flex';
        }

        function editAdmin(id) {
            fetch('profile.php?id=' + encodeURIComponent(id))
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        alert(data.error);
                        return;
                    }

                    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Admin';
                    document.getElementById('submitButtonText').textContent = 'Update Admin';
                    document.getElementById('admin_id').value = data.id;
                    document.getElementById('name').value = data.name;
                    document.getElementById('email').value = data.email;
                    document.getElementById('role').value = data.role || 'admin';
                    document.getElementById('status').value = data.status || 'active';
                    document.getElementById('statusField').style.display = 'block';
                    document.getElementById('passwordField').style.display = 'none';
                    document.getElementById('confirmPasswordField').style.display = 'none';
                    document.getElementById('password').required = false;
                    document.getElementById('confirm_password').required = false;
                    document.getElementById('password').value = '';
                    document.getElementById('confirm_password').value = '';
                    const isSelfOrMain = (parseInt(data.id, 10) === <?= (int)$admin_id ?> || parseInt(data.is_main_admin || 0, 10) === 1);
                    document.getElementById('role').disabled = isSelfOrMain;
                    document.getElementById('status').disabled = isSelfOrMain;
                    document.getElementById('submitBtn').name = 'update_admin';
                    document.getElementById('role').disabled = false;
            document.getElementById('status').disabled = false;
            document.getElementById('adminModal').style.display = 'flex';
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading admin data');
                });
        }

        function resetPassword(id, name) {
            document.getElementById('reset_admin_id').value = id;
            document.getElementById('reset_admin_name').textContent = name;
            document.getElementById('resetModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('adminModal').style.display = 'none';
        }

        function closeResetModal() {
            document.getElementById('resetModal').style.display = 'none';
        }

        // Form validation (only check passwords when passwordField is visible)
        document.getElementById('adminForm')?.addEventListener('submit', function(e) {
            const passwordField = document.getElementById('passwordField');
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');

            if (passwordField && passwordField.style.display !== 'none') {
                if (password.value.length < 6) {
                    e.preventDefault();
                    alert('Password must be at least 6 characters!');
                    return false;
                }
                if (password.value !== confirmPassword.value) {
                    e.preventDefault();
                    alert('Passwords do not match!');
                    return false;
                }
            }
            return true;
        });

        // Close modal when clicking outside
        window.onclick = function(event) {
            if(event.target.classList.contains('modal')) {
                closeModal();
                closeResetModal();
            }
        }

        // Auto-hide messages
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.display = 'none';
            });
        }, 5000);

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            const initialTab = <?= json_encode(($_GET['tab'] ?? '') === 'users' || $search !== '' ? 'users' : 'admins') ?>;
            const tabBtns = document.querySelectorAll('.tab-btn');
            if (initialTab === 'users') {
                switchTab('users', tabBtns[1] || null);
            } else {
                switchTab('admins', tabBtns[0] || null);
            }
            
            // Add keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeModal();
                    closeResetModal();
                }
            });
        });
    </script>
</body>
</html>