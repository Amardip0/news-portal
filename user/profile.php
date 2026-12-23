<?php
require_once __DIR__ . '/../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    nh_redirect_to_login('login.php');
}

$user_id = (int)$_SESSION['user_id'];
ensure_user_preferences_columns($conn);
ensure_user_auth_columns($conn);
$message = '';
$error = '';

$stmt = $conn->prepare("
    SELECT u.*, 
           (SELECT COUNT(*) FROM bookmarks WHERE user_id = u.id) as bookmark_count,
           (SELECT COUNT(*) FROM comments WHERE user_id = u.id) as comment_count,
           (SELECT COUNT(DISTINCT v.news_id) FROM views v WHERE v.user_id = u.id) as read_count,
           (SELECT DATE(v.viewed_at) FROM views v WHERE v.user_id = u.id ORDER BY v.viewed_at DESC LIMIT 1) as last_read_date,
           (SELECT COUNT(*) FROM views v WHERE v.user_id = u.id AND DATE(v.viewed_at) = CURDATE()) as today_reads
    FROM users u 
    WHERE u.id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header("Location: logout.php");
    exit();
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } elseif (isset($_POST['save_preferences'])) {
        $allowedCats = get_news_categories($conn);
        $chosen = is_array($_POST['favorite_categories'] ?? null) ? $_POST['favorite_categories'] : [];
        $cleanCats = array_values(array_intersect($allowedCats, array_map('trim', $chosen)));
        $favJson = json_encode($cleanCats);
        $emailAlerts = isset($_POST['email_alerts']) ? 1 : 0;
        $inAppAlerts = isset($_POST['in_app_alerts']) ? 1 : 0;
        $notifMode = strtolower(trim((string)($_POST['notification_mode'] ?? 'digest')));
        if (!in_array($notifMode, ['digest', 'instant', 'off'], true)) {
            $notifMode = 'digest';
        }
        if ($notifMode === 'off') {
            $emailAlerts = 0;
            $inAppAlerts = 0;
        }

        $pStmt = $conn->prepare("UPDATE users SET favorite_categories = ?, email_alerts = ?, in_app_alerts = ?, notification_mode = ?, updated_at = NOW() WHERE id = ?");
        $pStmt->bind_param("siisi", $favJson, $emailAlerts, $inAppAlerts, $notifMode, $user_id);
        if ($pStmt->execute()) {
            $message = "Notification frequency, topic preferences & alerts updated!";
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
        } else {
            $error = "Could not save preferences.";
        }
        $pStmt->close();
    } elseif (isset($_POST['set_local_password'])) {
        $newPw = (string)($_POST['new_local_password'] ?? '');
        $confirmPw = (string)($_POST['confirm_local_password'] ?? '');
        if (strlen($newPw) < 8 || !preg_match('/[A-Z]/', $newPw) || !preg_match('/[a-z]/', $newPw) || !preg_match('/[0-9]/', $newPw)) {
            $error = "Password must be 8+ characters with at least 1 uppercase letter, 1 lowercase letter, and 1 number.";
        } elseif ($newPw !== $confirmPw) {
            $error = "Password and confirmation password do not match.";
        } else {
            $hashedPw = password_hash($newPw, PASSWORD_DEFAULT);
            $pwStmt = $conn->prepare("UPDATE users SET password = ?, has_local_password = 1, updated_at = NOW() WHERE id = ?");
            $pwStmt->bind_param("si", $hashedPw, $user_id);
            if ($pwStmt->execute()) {
                $message = "Password set for Email Login! You can now log in with Email & Password or OAuth.";
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
            } else {
                $error = "Could not save your password. Please try again.";
            }
            $pwStmt->close();
        }
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $bio = trim($_POST['bio'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Valid name and email address are required!";
        } elseif (!empty($phone)) {
            $phone = preg_replace('/[^0-9]/', '', $phone);
            if (strlen($phone) !== 10 || !preg_match('/^[6-9][0-9]{9}$/', $phone)) {
                $error = "Phone number must be 10 digits starting with 6, 7, 8, or 9!";
            }
        } else {
            $phone = '';
        }

        if (empty($error)) {
            $check_email = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check_email->bind_param("si", $email, $user_id);
            $check_email->execute();
            if ($check_email->get_result()->num_rows > 0) {
                $error = "Email already exists!";
            }
            $check_email->close();
        }

        $profile_picture = $user['profile_picture'] ?? 'default_avatar.jpg';

        if (empty($error) && isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $upload = handle_image_upload($_FILES['profile_picture'], dirname(__DIR__) . '/uploads/profiles', 'user_' . $user_id . '_', 5242880);
            if ($upload['success']) {
                if ($profile_picture !== 'default_avatar.jpg' && file_exists(dirname(__DIR__) . '/uploads/profiles/' . $profile_picture)) {
                    @unlink(dirname(__DIR__) . '/uploads/profiles/' . $profile_picture);
                }
                $profile_picture = $upload['filename'];
            } else {
                $error = $upload['error'];
            }
        }

        if (empty($error)) {
            $update_stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, bio=?, profile_picture=?, updated_at=NOW() WHERE id=?");
            $update_stmt->bind_param("sssssi", $name, $email, $phone, $bio, $profile_picture, $user_id);

            if ($update_stmt->execute()) {
                $message = "Profile updated successfully!";
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['profile_pic'] = $user['profile_picture'];
            } else {
                $error = "Error updating profile. Please try again.";
            }
            $update_stmt->close();
        }
    }
}
$stmt->close();

function safeDisplay($data)
{
    return htmlspecialchars($data ?? '');
}

// Format date nicely
function formatDate($date)
{
    if (!$date || $date == '0000-00-00 00:00:00') return 'Never';
    return date('M j, Y \a\t g:i A', strtotime($date));
}

// Get membership duration
function getMembershipDuration($date)
{
    if (!$date || $date == '0000-00-00 00:00:00') return 'Just joined';

    $join_date = new DateTime($date);
    $now = new DateTime();
    $interval = $join_date->diff($now);

    if ($interval->y > 0) {
        return $interval->y . ' year' . ($interval->y > 1 ? 's' : '');
    } elseif ($interval->m > 0) {
        return $interval->m . ' month' . ($interval->m > 1 ? 's' : '');
    } else {
        return $interval->d . ' day' . ($interval->d > 1 ? 's' : '');
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - News Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== VARIABLES ===== */
        :root {
            --primary-dark: #0a2f3a;
            --primary: #134E5E;
            --primary-light: #71B280;
            --secondary-dark: #2E8B57;
            --secondary: #71B280;
            --secondary-light: #9CCB86;
            --accent-1: #9CCB86;
            --accent-2: #71B280;
            --light: #F0F7F1;
            --dark: #134E5E;
            --gray-100: #F0F7F1;
            --gray-200: #d8eadc;
            --gray-300: #b8d8be;
            --gray-400: #87ab91;
            --gray-500: #5D737E;
            --white: #FFFFFF;
            --shadow-sm: 0 4px 6px -1px rgba(19, 78, 94, 0.06), 0 2px 4px -1px rgba(19, 78, 94, 0.04);
            --shadow-md: 0 10px 15px -3px rgba(19, 78, 94, 0.07), 0 4px 6px -2px rgba(19, 78, 94, 0.03);
            --shadow-lg: 0 20px 25px -5px rgba(19, 78, 94, 0.08), 0 10px 10px -5px rgba(19, 78, 94, 0.02);
            --shadow-xl: 0 25px 50px -12px rgba(19, 78, 94, 0.12);
            --shadow-2xl: 0 30px 60px -15px rgba(19, 78, 94, 0.18);
            --radius-sm: 8px;
            --radius-md: 16px;
            --radius-lg: 24px;
            --radius-xl: 32px;
            --radius-full: 9999px;
            --gradient-primary: linear-gradient(135deg, #0a2f3a 0%, #134E5E 55%, #2E8B57 100%);
            --gradient-secondary: linear-gradient(135deg, #134E5E 0%, #71B280 55%, #9CCB86 100%);
            --gradient-accent: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
            --gradient-card: linear-gradient(145deg, #ffffff 0%, #f6fbf7 100%);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ===== RESET & BASE ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: var(--light);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: var(--dark);
            line-height: 1.6;
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, h6 {
            font-weight: 700;
            line-height: 1.2;
        }

        /* ===== ANIMATIONS ===== */
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(2deg); }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes shimmer {
            0% { background-position: -1000px 0; }
            100% { background-position: 1000px 0; }
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.8; }
        }

        /* ===== BACKGROUND ELEMENTS ===== */
        .bg-pattern {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 20%, rgba(27, 94, 107, 0.03) 0%, transparent 40%),
                        radial-gradient(circle at 80% 70%, rgba(107, 143, 113, 0.03) 0%, transparent 40%);
            z-index: -1;
            pointer-events: none;
        }

        .floating-element {
            position: fixed;
            border-radius: 50%;
            background: var(--gradient-secondary);
            opacity: 0.03;
            filter: blur(60px);
            z-index: -1;
            pointer-events: none;
            animation: float 20s infinite ease-in-out;
        }

        .floating-1 {
            width: 400px;
            height: 400px;
            top: -100px;
            left: -100px;
        }

        .floating-2 {
            width: 500px;
            height: 500px;
            bottom: -200px;
            right: -100px;
            animation-delay: 5s;
        }

        .floating-3 {
            width: 300px;
            height: 300px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            animation-delay: 10s;
        }

        /* ===== CUSTOM SCROLLBAR ===== */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: var(--gray-200);
            border-radius: var(--radius-full);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--gradient-primary);
            border-radius: var(--radius-full);
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--gradient-secondary);
        }

        /* ===== NAVIGATION ===== */
        .navbar {
            background: var(--gradient-primary) !important;
            padding: 1rem 0;
            box-shadow: var(--shadow-lg);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            font-size: 1.8rem;
            font-weight: 800;
            color: white !important;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .navbar-brand i {
            background: var(--gradient-accent);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 2rem;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            padding: 0.75rem 1.25rem !important;
            border-radius: var(--radius-full);
            transition: var(--transition);
            margin: 0 0.25rem;
        }

        .nav-link:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: white !important;
            box-shadow: var(--shadow-sm);
        }

        .nav-link i {
            margin-right: 0.5rem;
            font-size: 1rem;
        }

        .navbar-toggler {
            border: 2px solid rgba(255, 255, 255, 0.3);
            padding: 0.5rem;
        }

        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255, 255, 255, 0.8%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }

        /* ===== PROFILE HEADER ===== */
        .profile-header {
            background: var(--gradient-primary);
            padding: 4rem 0 3rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            border-bottom-left-radius: var(--radius-xl);
            border-bottom-right-radius: var(--radius-xl);
        }

        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 30% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
        }

        .header-particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(255, 255, 255, 0.1) 1px, transparent 1px),
                radial-gradient(circle at 80% 70%, rgba(255, 255, 255, 0.1) 1px, transparent 1px);
            background-size: 50px 50px;
        }

        .profile-avatar-wrapper {
            position: relative;
            width: 180px;
            height: 180px;
            margin: 0 auto;
            animation: scaleIn 0.8s ease;
        }

        .profile-avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 5px solid rgba(255, 255, 255, 0.3);
            box-shadow: var(--shadow-xl);
            object-fit: cover;
            transition: var(--transition);
            background: var(--gradient-secondary);
        }

        .profile-avatar:hover {
            transform: scale(1.05);
            border-color: rgba(255, 255, 255, 0.5);
        }

        .avatar-edit {
            position: absolute;
            bottom: 10px;
            right: 10px;
            width: 45px;
            height: 45px;
            background: var(--gradient-accent);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            cursor: pointer;
            box-shadow: var(--shadow-lg);
            transition: var(--transition);
            border: 3px solid white;
            opacity: 0;
            transform: scale(0.8);
        }

        .profile-avatar-wrapper:hover .avatar-edit {
            opacity: 1;
            transform: scale(1);
        }

        .avatar-edit:hover {
            transform: scale(1.1) !important;
            background: var(--gradient-secondary);
        }

        .profile-name {
            font-size: 2.5rem;
            font-weight: 800;
            color: white;
            margin: 1rem 0 0.5rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            animation: slideIn 0.8s ease 0.2s both;
        }

        .profile-email {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            animation: slideIn 0.8s ease 0.3s both;
        }

        .profile-badges {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            animation: fadeInUp 0.8s ease 0.4s both;
        }

        .badge-custom {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius-full);
            color: white;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: var(--transition);
        }

        .badge-custom:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-3px);
        }

        .badge-custom i {
            color: var(--accent-1);
        }

        /* ===== STATS CARDS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-lg);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            animation: scaleIn 0.6s ease;
            border: 1px solid rgba(27, 94, 107, 0.1);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--gradient-accent);
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-2xl);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary-dark);
            line-height: 1;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--gray-500);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        /* ===== PROFILE TABS ===== */
        .profile-tabs {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            margin-bottom: 2rem;
            overflow: hidden;
            animation: fadeInUp 0.8s ease;
        }

        .tab-nav {
            display: flex;
            background: var(--gray-100);
            border-bottom: 2px solid var(--gray-200);
        }

        .tab-btn {
            flex: 1;
            padding: 1.25rem;
            background: none;
            border: none;
            font-weight: 600;
            color: var(--gray-500);
            transition: var(--transition);
            position: relative;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .tab-btn:hover {
            color: var(--primary);
            background: rgba(27, 94, 107, 0.05);
        }

        .tab-btn.active {
            color: var(--primary);
            background: var(--white);
        }

        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--gradient-accent);
        }

        .tab-content {
            padding: 2rem;
        }

        .tab-pane {
            display: none;
            animation: fadeInUp 0.5s ease;
        }

        .tab-pane.active {
            display: block;
        }

        /* ===== FORM STYLES ===== */
        .form-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
            border: 1px solid var(--gray-200);
        }

        .form-card:hover {
            box-shadow: var(--shadow-lg);
        }

        .form-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--gray-200);
        }

        .form-title i {
            color: var(--secondary);
        }

        .form-label {
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-label i {
            color: var(--secondary);
        }

        .form-control, .form-textarea {
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 0.875rem 1rem;
            font-size: 1rem;
            transition: var(--transition);
            width: 100%;
            background: var(--white);
        }

        .form-control:focus, .form-textarea:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 4px rgba(44, 122, 137, 0.1);
            outline: none;
        }

        .form-textarea {
            min-height: 120px;
            resize: vertical;
        }

        /* ===== BUTTONS ===== */
        .btn-primary {
            background: var(--gradient-primary);
            color: white;
            border: none;
            padding: 0.875rem 2rem;
            border-radius: var(--radius-full);
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(27, 94, 107, 0.3);
            color: white;
        }

        .btn-secondary {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
            padding: 0.875rem 2rem;
            border-radius: var(--radius-full);
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-secondary:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(27, 94, 107, 0.2);
        }

        .btn-accent {
            background: var(--gradient-accent);
            color: white;
            border: none;
            padding: 0.875rem 2rem;
            border-radius: var(--radius-full);
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
        }

        .btn-accent:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(201, 167, 107, 0.3);
        }

        /* ===== FILE UPLOAD ===== */
        .file-upload-container {
            border: 2px dashed var(--gray-300);
            border-radius: var(--radius-lg);
            padding: 2rem;
            text-align: center;
            transition: var(--transition);
            cursor: pointer;
            background: var(--gray-100);
        }

        .file-upload-container:hover {
            border-color: var(--primary);
            background: rgba(44, 122, 137, 0.05);
        }

        .file-upload-container.dragover {
            border-color: var(--secondary);
            background: rgba(107, 143, 113, 0.1);
            transform: scale(1.02);
        }

        .upload-icon {
            width: 80px;
            height: 80px;
            background: var(--gradient-secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: white;
            font-size: 2rem;
            animation: pulse 2s infinite;
        }

        /* ===== BIO PREVIEW ===== */
        .bio-preview {
            background: var(--gradient-card);
            border-radius: var(--radius-md);
            padding: 1.5rem;
            border-left: 4px solid var(--secondary);
            box-shadow: var(--shadow-sm);
        }

        .bio-preview h6 {
            color: var(--primary-dark);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .bio-preview p {
            color: var(--gray-500);
            line-height: 1.6;
            margin-bottom: 0;
        }

        /* ===== QUICK ACTIONS ===== */
        .quick-action {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: var(--radius-md);
            color: var(--dark);
            text-decoration: none;
            transition: var(--transition);
            border: 1px solid transparent;
        }

        .quick-action:hover {
            background: var(--gray-100);
            border-color: var(--gray-200);
            transform: translateX(5px);
        }

        .quick-action i {
            width: 36px;
            height: 36px;
            background: var(--gradient-secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-right: 1rem;
        }

        /* ===== TOAST NOTIFICATION ===== */
        .toast-container {
            position: fixed;
            top: 100px;
            right: 30px;
            z-index: 1050;
        }

        .toast {
            background: white;
            border-radius: var(--radius-lg);
            padding: 1.25rem;
            min-width: 300px;
            box-shadow: var(--shadow-xl);
            margin-bottom: 1rem;
            border-left: 5px solid;
            animation: slideInRight 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .toast::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            width: 100%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            animation: progress 5s linear;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes progress {
            0% { width: 100%; }
            100% { width: 0%; }
        }

        .toast.success { border-left-color: #10B981; }
        .toast.error { border-left-color: #EF4444; }
        .toast.info { border-left-color: #3B82F6; }

        /* ===== SECURITY CARDS ===== */
        .security-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            margin-bottom: 1rem;
            border: 1px solid var(--gray-200);
            transition: var(--transition);
            cursor: pointer;
        }

        .security-card:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow-lg);
            transform: translateY(-3px);
        }

        .security-card h5 {
            color: var(--primary-dark);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .security-card p {
            color: var(--gray-500);
            margin-bottom: 1rem;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 1rem;
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.active {
            background: #10B981;
            color: white;
        }

        .status-badge.inactive {
            background: var(--gray-200);
            color: var(--gray-500);
        }

        /* ===== ACTIVITY CHART ===== */
        .activity-chart {
            background: var(--gradient-card);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .chart-bars {
            display: flex;
            align-items: flex-end;
            justify-content: space-around;
            height: 200px;
            margin-top: 2rem;
        }

        .bar {
            width: 40px;
            background: var(--gradient-secondary);
            border-radius: var(--radius-md) var(--radius-md) 0 0;
            transition: var(--transition);
            position: relative;
        }

        .bar:hover {
            transform: scale(1.1);
            background: var(--gradient-accent);
        }

        .bar-label {
            position: absolute;
            bottom: -25px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.75rem;
            color: var(--gray-500);
            white-space: nowrap;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .navbar-collapse {
                background: rgba(27, 94, 107, 0.95);
                backdrop-filter: blur(10px);
                padding: 1rem;
                border-radius: var(--radius-lg);
                margin-top: 1rem;
            }
            
            .profile-name {
                font-size: 2rem;
            }
        }

        @media (max-width: 768px) {
            .profile-header {
                padding: 3rem 0 2rem;
            }
            
            .profile-avatar-wrapper {
                width: 140px;
                height: 140px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .tab-nav {
                flex-direction: column;
            }
            
            .tab-btn {
                border-bottom: 1px solid var(--gray-200);
            }
            
            .tab-btn.active::after {
                width: 4px;
                height: 100%;
                bottom: 0;
                left: 0;
            }
            
            .toast-container {
                left: 20px;
                right: 20px;
            }
            
            .toast {
                min-width: auto;
            }
        }

        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-badges {
                flex-direction: column;
                align-items: center;
            }
            
            .badge-custom {
                width: 100%;
                justify-content: center;
            }
            
            .btn-primary, .btn-secondary {
                width: 100%;
                justify-content: center;
            }
            
            .form-card {
                padding: 1.5rem;
            }
        }

        /* ===== UTILITY CLASSES ===== */
        .hover-lift {
            transition: var(--transition);
        }
        
        .hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .gradient-text {
            background: var(--gradient-accent);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .bg-gradient-primary {
            background: var(--gradient-primary);
        }
        
        .bg-gradient-secondary {
            background: var(--gradient-secondary);
        }
        
        .bg-gradient-accent {
            background: var(--gradient-accent);
        }
        
        .cursor-pointer {
            cursor: pointer;
        }
        
        .animate-pulse {
            animation: pulse 2s infinite;
        }
        
        .transition-all {
            transition: var(--transition);
        }

        /* Phone number validation */
        #phone.valid {
            border-color: #10B981 !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' width='8' height='8' viewBox='0 0 8 8'%3e%3cpath fill='%2310B981' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
        }

        #phone.invalid {
            border-color: #EF4444 !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='none' stroke='%23EF4444' viewBox='0 0 12 12'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23EF4444' stroke='none'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
        }
    </style>
</head>

<body class="nh-user-workspace">
    <?php include __DIR__ . '/../includes/user-sidebar.php'; ?>

    <div class="nh-user-main">
    <!-- Background Elements -->
    <div class="bg-pattern"></div>
    <div class="floating-element floating-1"></div>
    <div class="floating-element floating-2"></div>
    <div class="floating-element floating-3"></div>

    <!-- Profile Header -->
    <div class="profile-header" style="border-radius: 20px; padding: 2.25rem 2rem; margin-bottom: 1.75rem;">
        <div class="header-particles"></div>
        <div class="container-fluid px-0">
            <div class="row">
                <div class="col-lg-4 text-center">
                    <div class="profile-avatar-wrapper">
                        <?php $userAvatarUrl = resolve_media_url('uploads/profiles/' . ($user['profile_picture'] ?? 'default_avatar.jpg'), 'uploads/profiles/default_avatar.jpg'); ?>
                        <img src="<?php echo e($userAvatarUrl); ?>"
                            alt="Profile Picture" class="profile-avatar"
                            onerror="this.onerror=null;this.src='<?php echo e(app_url('uploads/profiles/default_avatar.jpg')); ?>'">
                        <div class="avatar-edit" onclick="document.getElementById('profile_picture').click()">
                            <i class="fas fa-camera"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-8 text-center text-lg-start">
                    <h1 class="profile-name"><?php echo safeDisplay($user['name']); ?></h1>
                    <p class="profile-email">
                        <i class="fas fa-envelope"></i>
                        <?php echo safeDisplay($user['email']); ?>
                    </p>
                    <div class="profile-badges">
                        <span class="badge-custom">
                            <i class="fas fa-calendar-plus"></i>
                            Member for <?php echo getMembershipDuration($user['created_at']); ?>
                        </span>
                        <span class="badge-custom">
                            <i class="fas fa-sign-in-alt"></i>
                            Last active: <?php echo formatDate($user['last_login']); ?>
                        </span>
                        <?php if($user['today_reads'] > 0): ?>
                        <span class="badge-custom animate-pulse">
                            <i class="fas fa-fire"></i>
                            <?= $user['today_reads'] ?> articles today
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer">
        <?php if ($message): ?>
            <div class="toast success">
                <div class="d-flex align-items-center gap-3">
                    <i class="fas fa-check-circle fa-xl" style="color: #10B981;"></i>
                    <div>
                        <h6 class="fw-bold mb-1">Success!</h6>
                        <p class="mb-0 small"><?php echo e($message); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="toast error">
                <div class="d-flex align-items-center gap-3">
                    <i class="fas fa-exclamation-circle fa-xl" style="color: #EF4444;"></i>
                    <div>
                        <h6 class="fw-bold mb-1">Error!</h6>
                        <p class="mb-0 small"><?php echo e($error); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Main Content -->
    <div class="container mb-5">
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-bookmark"></i>
                </div>
                <div class="stat-value"><?php echo number_format($user['bookmark_count'] ?? 0); ?></div>
                <div class="stat-label">Bookmarks</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-comment"></i>
                </div>
                <div class="stat-value"><?php echo number_format($user['comment_count'] ?? 0); ?></div>
                <div class="stat-label">Comments</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="stat-value"><?php echo number_format($user['read_count'] ?? 0); ?></div>
                <div class="stat-label">Articles Read</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-value"><?php echo number_format($user['profile_views'] ?? 0); ?></div>
                <div class="stat-label">Profile Views</div>
            </div>
        </div>

        <!-- Profile Tabs -->
        <div class="profile-tabs">
            <div class="tab-nav">
                <button class="tab-btn active" data-tab="edit">
                    <i class="fas fa-user-edit"></i> Edit Profile
                </button>
                <button class="tab-btn" data-tab="security">
                    <i class="fas fa-shield-alt"></i> Security
                </button>
                <button class="tab-btn" data-tab="activity">
                    <i class="fas fa-chart-bar"></i> Activity
                </button>
            </div>

            <div class="tab-content">
                <!-- Edit Profile Tab -->
                <div id="edit-tab" class="tab-pane active">
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="form-card">
                                <h3 class="form-title">
                                    <i class="fas fa-user-edit"></i>
                                    Personal Information
                                </h3>

                                <form method="POST" action="" enctype="multipart/form-data" id="profileForm">
                            <?= csrf_field() ?>
                                    <div class="row g-4">
                                        <div class="col-md-6">
                                            <label class="form-label" for="name">
                                                <i class="fas fa-user"></i> Full Name
                                            </label>
                                            <input type="text" class="form-control" id="name" name="name"
                                                value="<?php echo safeDisplay($user['name']); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="phone">
                                                <i class="fas fa-phone"></i> Phone Number
                                            </label>
                                            <input type="tel"
                                                class="form-control"
                                                id="phone"
                                                name="phone"
                                                value="<?php echo safeDisplay($user['phone']); ?>"
                                                pattern="[6-9][0-9]{9}"
                                                title="Enter a valid 10-digit phone number starting with 6, 7, 8, or 9"
                                                maxlength="10"
                                                placeholder="9876543210">
                                            <small class="text-muted">10 digits only, starting with 6-9</small>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label" for="email">
                                                <i class="fas fa-envelope"></i> Email Address
                                            </label>
                                            <input type="email" class="form-control" id="email" name="email"
                                                value="<?php echo safeDisplay($user['email']); ?>" required>
                                        </div>

                                        <div class="col-12">
                                            <label class="form-label" for="bio">
                                                <i class="fas fa-edit"></i> Bio / About Me
                                            </label>
                                            <textarea class="form-textarea" id="bio" name="bio"
                                                placeholder="Tell us about yourself..."><?php echo safeDisplay($user['bio']); ?></textarea>
                                        </div>

                                        <?php if (!empty($user['bio'])): ?>
                                            <div class="col-12">
                                                <div class="bio-preview">
                                                    <h6>
                                                        <i class="fas fa-eye"></i>
                                                        Bio Preview
                                                    </h6>
                                                    <p><?php echo nl2br(safeDisplay($user['bio'])); ?></p>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <div class="col-12">
                                            <div class="file-upload-container" onclick="document.getElementById('profile_picture').click()"
                                                id="fileUploadContainer">
                                                <input type="file" class="d-none" id="profile_picture" name="profile_picture"
                                                    accept="image/*" onchange="previewImage(this)">
                                                <div class="upload-icon">
                                                    <i class="fas fa-cloud-upload-alt"></i>
                                                </div>
                                                <h5 class="fw-semibold">Upload Profile Picture</h5>
                                                <p class="text-muted mt-2">Click to browse or drag & drop</p>
                                                <p class="text-muted small">Supports: JPG, PNG, GIF, WEBP | Max: 5MB</p>
                                                <div id="fileName" class="text-muted small mt-2"></div>
                                                <div id="imagePreview" class="mt-4 d-none">
                                                    <img id="previewImg" class="rounded-circle" style="width: 100px; height: 100px; object-fit: cover;">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="d-flex flex-wrap gap-3">
                                                <button type="submit" class="btn-primary">
                                                    <i class="fas fa-save"></i> Save Changes
                                                </button>
                                                <a href="../index.php" class="btn-secondary">
                                                    <i class="fas fa-home"></i> Back to Home
                                                </a>
                                                <button type="button" class="btn-secondary" onclick="resetForm()">
                                                    <i class="fas fa-undo"></i> Reset
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <!-- Profile Summary -->
                            <div class="form-card">
                                <h3 class="form-title">
                                    <i class="fas fa-info-circle"></i>
                                    Profile Summary
                                </h3>

                                <div class="mb-4">
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <i class="fas fa-calendar-alt fa-2x" style="color: var(--secondary);"></i>
                                        <div>
                                            <h6 class="fw-semibold mb-1">Member Since</h6>
                                            <p class="text-muted mb-0"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <i class="fas fa-history fa-2x" style="color: var(--secondary);"></i>
                                        <div>
                                            <h6 class="fw-semibold mb-1">Last Updated</h6>
                                            <p class="text-muted mb-0"><?php echo formatDate($user['updated_at'] ?? $user['created_at']); ?></p>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-check-circle fa-2x" style="color: var(--secondary);"></i>
                                        <div>
                                            <h6 class="fw-semibold mb-1">Account Status</h6>
                                            <span class="status-badge active">Active</span>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <h5 class="fw-semibold mb-3">Quick Actions</h5>
                                <div class="d-flex flex-column gap-2">
                                    <a href="bookmarks.php" class="quick-action">
                                        <i class="fas fa-bookmark"></i>
                                        View Bookmarks
                                    </a>
                                    <a href="reading-history.php" class="quick-action">
                                        <i class="fas fa-history"></i>
                                        Reading History
                                    </a>
                                    <a href="change-password.php" class="quick-action">
                                        <i class="fas fa-key"></i>
                                        Change Password
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Security Tab -->
                <div id="security-tab" class="tab-pane">
                    <div class="form-card">
                        <h3 class="form-title">
                            <i class="fas fa-shield-alt"></i>
                            Security Settings
                        </h3>
                        <p class="text-muted mb-4">Manage your account security and privacy settings.</p>

                        <div class="row">
                            <?php if ((int)($user['has_local_password'] ?? 1) === 0): ?>
                            <div class="col-12 mb-4" id="set-email-password">
                                <div class="security-card" style="cursor:default;border:1.5px solid #bae6fd;background:#f0f9ff;">
                                    <h5>
                                        <i class="fas fa-key"></i>
                                        Set Password for Email Login
                                    </h5>
                                    <p class="mb-3">You signed in with <?= e(ucfirst((string)($user['auth_provider'] ?? 'OAuth'))) ?>. Add a password so you can also sign in directly using your Email &amp; Password.</p>
                                    <form method="POST" action="#security-tab">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="set_local_password" value="1">
                                        <div class="row g-3 align-items-end">
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold" style="font-size:0.85rem;">New Password</label>
                                                <input type="password" name="new_local_password" class="form-control" required minlength="8" placeholder="8+ chars (A-Z, a-z, 0-9)" autocomplete="new-password">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold" style="font-size:0.85rem;">Confirm Password</label>
                                                <input type="password" name="confirm_local_password" class="form-control" required minlength="8" placeholder="Re-enter password" autocomplete="new-password">
                                            </div>
                                            <div class="col-md-4">
                                                <button type="submit" class="btn btn-primary w-100" style="background:#0284c7;border-color:#0284c7;">
                                                    <i class="fas fa-check-circle me-1"></i> Save Email Password
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="col-md-6">
                                <div class="security-card" onclick="location.href='change-password.php'">
                                    <h5>
                                        <i class="fas fa-key"></i>
                                        <?= ((int)($user['has_local_password'] ?? 1) === 0) ? 'Set Password for Email Login' : 'Change Password' ?>
                                    </h5>
                                    <p><?= ((int)($user['has_local_password'] ?? 1) === 0) ? 'Enable Email + Password sign-in alongside your OAuth login.' : 'Update your password regularly to keep your account secure.' ?></p>
                                    <span class="status-badge active">Recommended</span>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="security-card">
                                    <h5>
                                        <i class="fas fa-mobile-alt"></i>
                                        Two-Factor Authentication
                                    </h5>
                                    <p>Add an extra layer of security to your account.</p>
                                    <span class="status-badge inactive">Coming Soon</span>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="security-card" onclick="location.href='login-history.php'">
                                    <h5>
                                        <i class="fas fa-history"></i>
                                        Login History
                                    </h5>
                                    <p>View recent login activity on your account.</p>
                                    <i class="fas fa-arrow-right" style="color: var(--primary);"></i>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="security-card" onclick="location.href='../privacy.php'">
                                    <h5>
                                        <i class="fas fa-lock"></i>
                                        Privacy Policy & Data
                                    </h5>
                                    <p>Review how we handle your profile and activity data.</p>
                                    <i class="fas fa-arrow-right" style="color: var(--primary);"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Activity Tab -->
                <div id="activity-tab" class="tab-pane">
                    <div class="form-card">
                        <h3 class="form-title">
                            <i class="fas fa-chart-bar"></i>
                            Activity Overview
                        </h3>
                        <p class="text-muted mb-4">Track your reading and engagement statistics.</p>

                        <!-- Activity Chart -->
                        <div class="activity-chart">
                            <h5 class="fw-semibold mb-3">Weekly Activity</h5>
                            <div class="chart-bars">
                                <?php
                                $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                                $heights = [120, 150, 90, 180, 200, 140, 100];
                                foreach($days as $index => $day):
                                ?>
                                <div class="bar" style="height: <?= $heights[$index] ?>px;">
                                    <span class="bar-label"><?= $day ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="p-4 bg-light rounded">
                                    <h5 class="fw-semibold mb-3">Reading Stats</h5>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Articles Read:</span>
                                        <span class="fw-semibold"><?php echo $user['read_count'] ?? 0; ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Today's Reads:</span>
                                        <span class="fw-semibold"><?php echo $user['today_reads'] ?? 0; ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Last Read:</span>
                                        <span class="fw-semibold"><?php echo $user['last_read_date'] ?? 'Never'; ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="p-4 bg-light rounded">
                                    <h5 class="fw-semibold mb-3">Engagement Stats</h5>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Comments:</span>
                                        <span class="fw-semibold"><?php echo $user['comment_count'] ?? 0; ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Bookmarks:</span>
                                        <span class="fw-semibold"><?php echo $user['bookmark_count'] ?? 0; ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Profile Views:</span>
                                        <span class="fw-semibold"><?php echo $user['profile_views'] ?? 0; ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4" id="preferences-section">
                            <h5 class="fw-semibold mb-2">Favorite Categories &amp; Notification Control</h5>
                            <p class="text-muted small mb-3">
                                Pick your favorite topics and choose how often you want alerts so you never feel spammed.
                            </p>
                            <?php
                            $allUserCats = get_news_categories($conn);
                            $savedCats = !empty($user['favorite_categories']) ? (json_decode((string)$user['favorite_categories'], true) ?: []) : [];
                            $alertsOn = !isset($user['email_alerts']) || (int)$user['email_alerts'] === 1;
                            $inAppOn = !isset($user['in_app_alerts']) || (int)$user['in_app_alerts'] === 1;
                            $savedMode = strtolower(trim((string)($user['notification_mode'] ?? 'digest')));
                            if (!in_array($savedMode, ['digest', 'instant', 'off'], true)) {
                                $savedMode = 'digest';
                            }
                            ?>
                            <form method="POST" action="#preferences-section">
                                <?php echo csrf_field(); ?>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <?php foreach ($allUserCats as $catOpt):
                                        $isChecked = in_array($catOpt, $savedCats, true);
                                    ?>
                                        <label class="badge-custom d-inline-flex align-items-center gap-2"
                                               style="cursor:pointer;background: <?= $isChecked ? '#134E5E' : '#edf6ef' ?>; color: <?= $isChecked ? '#fff' : '#134E5E' ?>; border: 1px solid #cce3d0; padding: 8px 14px; border-radius: 999px;">
                                            <input type="checkbox" name="favorite_categories[]" value="<?= e($catOpt) ?>" <?= $isChecked ? 'checked' : '' ?>
                                                   style="accent-color:#71B280;">
                                            <span><?= e($catOpt) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>

                                <div class="mb-3 p-3 rounded-3" style="background:#f6fbf7;border:1px solid #d8e9dc;">
                                    <label for="notifModeSelect" class="form-label fw-semibold mb-1">Alert Frequency (Anti-Spam)</label>
                                    <select id="notifModeSelect" name="notification_mode" class="form-select form-select-sm mb-2">
                                        <option value="digest" <?= $savedMode === 'digest' ? 'selected' : '' ?>>Daily Digest (Recommended — 1 summary notification + 1 daily email)</option>
                                        <option value="instant" <?= $savedMode === 'instant' ? 'selected' : '' ?>>Instant Alerts (Breaking stories immediately, capped against floods)</option>
                                        <option value="off" <?= $savedMode === 'off' ? 'selected' : '' ?>>Quiet / Mute All News Alerts (Only security &amp; OTP emails)</option>
                                    </select>
                                    <div class="form-check form-switch mb-1">
                                        <input class="form-check-input" type="checkbox" id="inAppAlertsSwitch" name="in_app_alerts" value="1" <?= $inAppOn ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-semibold" for="inAppAlertsSwitch">
                                            Show in-app bell notifications for new stories
                                        </label>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="emailAlertsSwitch" name="email_alerts" value="1" <?= $alertsOn ? 'checked' : '' ?>>
                                        <label class="form-check-label fw-semibold" for="emailAlertsSwitch">
                                            Send customized Daily Briefing emails for my favorite categories
                                        </label>
                                    </div>
                                </div>

                                <button type="submit" name="save_preferences" class="btn btn-sm text-white px-4 py-2 rounded-3"
                                        style="background: linear-gradient(135deg, #134E5E, #2E8B57); font-weight: 600;">
                                    <i class="fas fa-bell me-1"></i> Save Notification Preferences
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white py-4 mt-5 border-top rounded-4">
        <div class="container-fluid text-center">
            <p class="text-muted mb-2">Â© <?php echo date('Y'); ?> News Hub. All rights reserved.</p>
            <p class="text-muted small">Your trusted source for news and information.</p>
        </div>
    </footer>
    </div><!-- /.nh-user-main -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // ===== TAB SWITCHING =====
        document.addEventListener('DOMContentLoaded', function() {
            const tabButtons = document.querySelectorAll('.tab-btn');
            const tabPanes = document.querySelectorAll('.tab-pane');

            // Set first tab as active
            tabPanes.forEach(pane => pane.classList.remove('active'));
            document.getElementById('edit-tab').classList.add('active');

            // Add click event to tabs
            tabButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');

                    // Remove active class from all buttons and panes
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    tabPanes.forEach(pane => pane.classList.remove('active'));

                    // Add active class to clicked button
                    this.classList.add('active');

                    // Show corresponding tab pane
                    document.getElementById(tabId + '-tab').classList.add('active');
                });
            });
        });

        // ===== PHONE NUMBER VALIDATION =====
        const phoneInput = document.getElementById('phone');
        if (phoneInput) {
            phoneInput.addEventListener('input', function(e) {
                // Remove all non-numeric characters
                let value = this.value.replace(/\D/g, '');

                // Limit to 10 digits
                if (value.length > 10) {
                    value = value.substr(0, 10);
                }

                this.value = value;

                // Visual feedback
                if (value.length === 0) {
                    this.classList.remove('valid', 'invalid');
                } else if (value.length === 10 && /^[6-9]/.test(value)) {
                    this.classList.add('valid');
                    this.classList.remove('invalid');
                } else {
                    this.classList.add('invalid');
                    this.classList.remove('valid');
                }
            });
        }

        // ===== FORM SUBMISSION VALIDATION =====
        document.getElementById('profileForm')?.addEventListener('submit', function(e) {
            const phoneInput = document.getElementById('phone');
            const phoneValue = phoneInput.value.trim();

            if (phoneValue !== '') {
                // Validate phone number
                if (phoneValue.length !== 10) {
                    e.preventDefault();
                    showCustomToast('Phone number must be exactly 10 digits!', 'error');
                    return false;
                }

                if (!/^[6-9]/.test(phoneValue)) {
                    e.preventDefault();
                    showCustomToast('Phone number must start with 6, 7, 8, or 9!', 'error');
                    return false;
                }
            }
        });

        // ===== CUSTOM TOAST FUNCTION =====
        function showCustomToast(message, type = 'info') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-exclamation-circle',
                info: 'fa-info-circle'
            };
            
            const colors = {
                success: '#10B981',
                error: '#EF4444',
                info: '#3B82F6'
            };
            
            toast.innerHTML = `
                <div class="d-flex align-items-center gap-3">
                    <i class="fas ${icons[type]}" style="color: ${colors[type]}; font-size: 1.5rem;"></i>
                    <div>
                        <h6 class="fw-bold mb-1">${type.charAt(0).toUpperCase() + type.slice(1)}!</h6>
                        <p class="mb-0 small">${message}</p>
                    </div>
                </div>
            `;
            
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 5000);
        }

        // ===== IMAGE PREVIEW =====
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const fileName = document.getElementById('fileName');
            const previewImg = document.getElementById('previewImg');
            const container = document.getElementById('fileUploadContainer');

            if (input.files && input.files[0]) {
                const file = input.files[0];
                const reader = new FileReader();

                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.classList.remove('d-none');
                    fileName.textContent = 'Selected: ' + file.name;
                    container.classList.add('dragover');

                    // Update profile avatar preview
                    document.querySelector('.profile-avatar').src = e.target.result;
                }

                reader.readAsDataURL(file);
            }
        }

        // ===== DRAG AND DROP =====
        const fileUploadContainer = document.getElementById('fileUploadContainer');
        if (fileUploadContainer) {
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                fileUploadContainer.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                });
            });

            ['dragenter', 'dragover'].forEach(eventName => {
                fileUploadContainer.addEventListener(eventName, () => {
                    fileUploadContainer.classList.add('dragover');
                });
            });

            ['dragleave', 'drop'].forEach(eventName => {
                fileUploadContainer.addEventListener(eventName, () => {
                    fileUploadContainer.classList.remove('dragover');
                });
            });

            fileUploadContainer.addEventListener('drop', (e) => {
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    document.getElementById('profile_picture').files = files;
                    previewImage(document.getElementById('profile_picture'));
                }
            });
        }

        // ===== RESET FORM =====
        function resetForm() {
            if (confirm('Are you sure you want to reset all changes?')) {
                document.getElementById('profileForm').reset();
                document.getElementById('imagePreview').classList.add('d-none');
                document.getElementById('fileName').textContent = '';

                // Reset profile avatar
                const originalAvatar = <?php echo json_encode($userAvatarUrl); ?>;
                document.querySelector('.profile-avatar').src = originalAvatar;

                showCustomToast('Form reset successfully!', 'info');
            }
        }

        // ===== AUTO-HIDE TOASTS =====
        setTimeout(() => {
            document.querySelectorAll('.toast').forEach(toast => {
                toast.remove();
            });
        }, 5000);

        // ===== BIO CHARACTER COUNTER =====
        const bioTextarea = document.getElementById('bio');
        if (bioTextarea) {
            bioTextarea.addEventListener('input', function() {
                if (this.value.length > 500) {
                    this.value = this.value.substring(0, 500);
                }
            });
        }

        // ===== ACTIVE NAVIGATION HIGHLIGHT =====
        const currentPage = window.location.pathname.split('/').pop();
        const navLinks = document.querySelectorAll('.nav-link');
        
        navLinks.forEach(link => {
            const href = link.getAttribute('href');
            if (href === currentPage || (currentPage === '' && href === 'index.php')) {
                link.classList.add('active');
            }
        });

        // ===== SMOOTH SCROLL =====
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    </script>
</body>

</html>