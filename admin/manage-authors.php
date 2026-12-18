<?php
require_once __DIR__ . '/../config/database.php';
session_start();

// Check if user is admin
$adminRow = require_admin_auth($conn, 'login.php', ($_GET['ajax'] ?? '') === 'get_author');

if (($_GET['ajax'] ?? '') === 'get_author') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        json_response(['error' => 'Missing ID'], 400);
    }
    $gstmt = $conn->prepare("SELECT id, name, email, phone, author_bio, expertise, author_status FROM authors WHERE id = ?");
    $gstmt->bind_param("i", $id);
    $gstmt->execute();
    $gres = $gstmt->get_result();
    if ($grow = $gres->fetch_assoc()) {
        $gstmt->close();
        json_response($grow);
    }
    $gstmt->close();
    json_response(['error' => 'Not found'], 404);
}

$message = '';
$error = '';

// Handle Add New Author
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_author'])) {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $expertise = trim($_POST['expertise'] ?? 'General');
        $allowed_statuses = ['approved', 'pending', 'rejected', 'suspended'];
        $raw_status = strtolower(trim($_POST['status'] ?? 'approved'));
        if ($raw_status === 'active') $raw_status = 'approved';
        if ($raw_status === 'inactive') $raw_status = 'suspended';
        $status = in_array($raw_status, $allowed_statuses, true) ? $raw_status : 'approved';

        if (empty($name) || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Valid name and email are required!";
        } else {
            $check_stmt = $conn->prepare("SELECT id FROM authors WHERE email = ?");
            $check_stmt->bind_param("s", $email);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $error = "Author with this email already exists!";
            } else {
                $custom_pass = trim((string)($_POST['initial_password'] ?? ''));
                if ($custom_pass !== '' && strlen($custom_pass) < 6) {
                    $error = "Password must be at least 6 characters (or leave blank to auto-generate).";
                } else {
                    $temp_password = $custom_pass !== '' ? $custom_pass : bin2hex(random_bytes(5));
                    $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
                    $approvedBy = ($status === 'approved') ? (int)$adminRow['id'] : 0;

                    $stmt = $conn->prepare("INSERT INTO authors (name, email, phone, author_bio, expertise, password, author_status, approved_by, approved_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NULLIF(?, 0), " . ($status === 'approved' ? "NOW()" : "NULL") . ", NOW())");
                    $stmt->bind_param("sssssssi", $name, $email, $phone, $bio, $expertise, $hashed_password, $status, $approvedBy);

                    if ($stmt->execute()) {
                        $newAuthorId = (int)$stmt->insert_id;
                        $message = "Author added successfully! " . ($custom_pass !== '' ? "Credentials set for {$email}." : "Temporary password: {$temp_password}");
                        if (table_exists($conn, 'admin_logs')) {
                            $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'Add Author', ?)");
                            if ($logStmt) {
                                $details = "Added author #{$newAuthorId} ({$email}) with status {$status}";
                                $logStmt->bind_param("is", $adminRow['id'], $details);
                                $logStmt->execute();
                                $logStmt->close();
                            }
                        }
                        if (file_exists(__DIR__ . '/../config/mail.php')) {
                            require_once __DIR__ . '/../config/mail.php';
                            if (function_exists('send_app_email')) {
                                $safePassNote = ($custom_pass !== '') ? 'Set by administrator' : $temp_password;
                                send_app_email(
                                    $email,
                                    $name,
                                    'Your NewsHub Author Studio Account',
                                    '<p>Hello ' . e($name) . ',</p><p>An administrator has created your NewsHub Author Studio account.</p>'
                                    . '<p><strong>Email:</strong> ' . e($email) . '<br><strong>Temporary Password:</strong> ' . e($safePassNote) . '</p>'
                                    . '<p>Please sign in via Author Login and update your password in settings.</p>'
                                );
                            }
                        }
                    } else {
                        $error = "Error adding author: " . $conn->error;
                    }
                    $stmt->close();
                }
            }
            $check_stmt->close();
        }
    }
}

// Handle Update Author
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_author'])) {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $id = (int)($_POST['author_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $expertise = trim($_POST['expertise'] ?? 'General');
        $allowed_statuses = ['approved', 'pending', 'rejected', 'suspended'];
        $raw_status = strtolower(trim($_POST['status'] ?? 'approved'));
        if ($raw_status === 'active') $raw_status = 'approved';
        if ($raw_status === 'inactive') $raw_status = 'suspended';
        $status = in_array($raw_status, $allowed_statuses, true) ? $raw_status : 'approved';

        $check_stmt = $conn->prepare("SELECT id FROM authors WHERE email = ? AND id != ?");
        $check_stmt->bind_param("si", $email, $id);
        $check_stmt->execute();

        if ($check_stmt->get_result()->num_rows > 0) {
            $error = "Another author already has this email!";
        } else {
            $stmt = $conn->prepare("UPDATE authors SET name = ?, email = ?, phone = ?, author_bio = ?, expertise = ?, author_status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("ssssssi", $name, $email, $phone, $bio, $expertise, $status, $id);

            if ($stmt->execute()) {
                $message = "Author updated successfully!";
            } else {
                $error = "Error updating author: " . $conn->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}

// Handle Delete Author with Article Handover (POST + Transaction + CSRF protected)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_author_confirm'])) {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $id = (int)($_POST['delete_author_id'] ?? 0);
        $article_action = (string)($_POST['article_action'] ?? 'unassign');
        $reassign_to = (int)($_POST['reassign_to'] ?? 0);

        $aChk = $conn->prepare("SELECT id, name, email FROM authors WHERE id = ? LIMIT 1");
        $aChk->bind_param("i", $id);
        $aChk->execute();
        $targetAuthor = $aChk->get_result()->fetch_assoc();
        $aChk->close();

        if (!$targetAuthor) {
            $error = "Author not found.";
        } else {
            $cntStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM news WHERE author_id = ?");
            $cntStmt->bind_param("i", $id);
            $cntStmt->execute();
            $artCount = (int)($cntStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $cntStmt->close();

            $validAction = true;
            if ($artCount > 0 && $article_action === 'reassign') {
                if ($reassign_to <= 0 || $reassign_to === $id) {
                    $validAction = false;
                    $error = "Please select another valid author to reassign articles to.";
                } else {
                    $rChk = $conn->prepare("SELECT id FROM authors WHERE id = ? LIMIT 1");
                    $rChk->bind_param("i", $reassign_to);
                    $rChk->execute();
                    if ($rChk->get_result()->num_rows === 0) {
                        $validAction = false;
                        $error = "Selected target author does not exist.";
                    }
                    $rChk->close();
                }
            }

            if ($validAction) {
                $imagesToUnlink = [];
                $conn->begin_transaction();
                try {
                    if ($artCount > 0) {
                        if ($article_action === 'reassign') {
                            $up = $conn->prepare("UPDATE news SET author_id = ? WHERE author_id = ?");
                            $up->bind_param("ii", $reassign_to, $id);
                            $up->execute();
                            $up->close();

                            sync_author_article_count($conn, $reassign_to);
                            $vSync = $conn->prepare("UPDATE authors SET total_views = COALESCE((SELECT SUM(views) FROM news WHERE author_id = ? AND status = 'published'), 0) WHERE id = ?");
                            if ($vSync) {
                                $vSync->bind_param("ii", $reassign_to, $reassign_to);
                                $vSync->execute();
                                $vSync->close();
                            }
                        } elseif ($article_action === 'delete_all') {
                            $nResStmt = $conn->prepare("SELECT id, image FROM news WHERE author_id = ?");
                            $nResStmt->bind_param("i", $id);
                            $nResStmt->execute();
                            $nRes = $nResStmt->get_result();
                            $nIds = [];
                            while ($nrow = $nRes->fetch_assoc()) {
                                $nIds[] = (int)$nrow['id'];
                                if (!empty($nrow['image'])) {
                                    $imagesToUnlink[] = $nrow['image'];
                                }
                            }
                            $nResStmt->close();

                            if (!empty($nIds)) {
                                $idList = implode(',', $nIds);
                                foreach (['bookmarks', 'views', 'reading_history', 'comments', 'article_ratings', 'notifications', 'user_notifications'] as $childTbl) {
                                    if (table_exists($conn, $childTbl)) {
                                        $conn->query("DELETE FROM `{$childTbl}` WHERE news_id IN ({$idList})");
                                    }
                                }
                            }
                            $delNews = $conn->prepare("DELETE FROM news WHERE author_id = ?");
                            $delNews->bind_param("i", $id);
                            $delNews->execute();
                            $delNews->close();
                        } else {
                            // Preserve articles credited to Editorial Team
                            $un = $conn->prepare("UPDATE news SET author_id = NULL WHERE author_id = ?");
                            $un->bind_param("i", $id);
                            $un->execute();
                            $un->close();
                        }
                    }

                    if (table_exists($conn, 'author_notifications')) {
                        $dn = $conn->prepare("DELETE FROM author_notifications WHERE author_id = ?");
                        $dn->bind_param("i", $id);
                        $dn->execute();
                        $dn->close();
                    }
                    if (table_exists($conn, 'author_sessions')) {
                        $ds = $conn->prepare("DELETE FROM author_sessions WHERE author_id = ?");
                        $ds->bind_param("i", $id);
                        $ds->execute();
                        $ds->close();
                    }

                    $delAuthor = $conn->prepare("DELETE FROM authors WHERE id = ?");
                    $delAuthor->bind_param("i", $id);
                    $delAuthor->execute();
                    $delAuthor->close();

                    if (table_exists($conn, 'admin_logs')) {
                        $lStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'Delete Author', ?)");
                        if ($lStmt) {
                            $actionDesc = $artCount > 0 ? "Deleted author #{$id} ({$targetAuthor['email']}); articles={$artCount} ({$article_action})" : "Deleted author #{$id} ({$targetAuthor['email']})";
                            $lStmt->bind_param("is", $adminRow['id'], $actionDesc);
                            $lStmt->execute();
                            $lStmt->close();
                        }
                    }

                    $conn->commit();

                    foreach ($imagesToUnlink as $imgRel) {
                        $baseImg = basename((string)$imgRel);
                        foreach (['news', 'articles'] as $sub) {
                            $p = __DIR__ . '/../uploads/' . $sub . '/' . $baseImg;
                            if ($baseImg !== '' && is_file($p)) {
                                @unlink($p);
                            }
                        }
                    }

                    if ($artCount > 0) {
                        if ($article_action === 'reassign') {
                            $message = "Author deleted and {$artCount} article(s) reassigned cleanly!";
                        } elseif ($article_action === 'delete_all') {
                            $message = "Author and all {$artCount} article(s) deleted permanently.";
                        } else {
                            $message = "Author deleted; {$artCount} article(s) preserved under NewsHub Editorial Team.";
                        }
                    } else {
                        $message = "Author deleted successfully!";
                    }
                } catch (Throwable $e) {
                    $conn->rollback();
                    $error = "Failed to delete author safely: " . $e->getMessage();
                }
            }
        }
    }
}

// Legacy GET delete guard (redirect safely cleanly)
if (isset($_GET['delete'])) {
    $error = "Please use the Delete Author confirmation modal to manage author articles safely.";
}

// Handle Reset Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $id = (int)($_POST['author_id'] ?? 0);
        $new_password = bin2hex(random_bytes(4));
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE authors SET password = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $id);
        if ($stmt->execute()) {
            $message = "Password reset successfully! New password: " . $new_password;
        } else {
            $error = "Error resetting password: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle Bulk Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    if (!verify_csrf()) {
        $error = "Security check failed. Please refresh and try again.";
    } else {
        $bulk_action = $_POST['bulk_action'];
        $raw_ids = $_POST['author_ids'] ?? [];
        $author_ids = is_array($raw_ids) ? array_values(array_filter(array_map('intval', $raw_ids))) : [];

        if (!empty($author_ids)) {
            $ids = implode(',', $author_ids);
            switch ($bulk_action) {
                case 'activate':
                    $conn->query("UPDATE authors SET author_status = 'approved', updated_at = NOW() WHERE id IN ($ids)");
                    $message = count($author_ids) . " author(s) approved/activated successfully!";
                    break;
                case 'deactivate':
                    $conn->query("UPDATE authors SET author_status = 'suspended', updated_at = NOW() WHERE id IN ($ids)");
                    $message = count($author_ids) . " author(s) suspended successfully!";
                    break;
                case 'delete':
                    $check_news = $conn->query("SELECT COUNT(*) as count FROM news WHERE author_id IN ($ids)");
                    $row = $check_news->fetch_assoc();
                    if (($row['count'] ?? 0) > 0) {
                        $conn->begin_transaction();
                        try {
                            $conn->query("UPDATE news SET author_id = NULL WHERE author_id IN ($ids)");
                            if (table_exists($conn, 'author_notifications')) {
                                $conn->query("DELETE FROM author_notifications WHERE author_id IN ($ids)");
                            }
                            if (table_exists($conn, 'author_sessions')) {
                                $conn->query("DELETE FROM author_sessions WHERE author_id IN ($ids)");
                            }
                            $conn->query("DELETE FROM authors WHERE id IN ($ids)");
                            $conn->commit();
                            $message = count($author_ids) . " author(s) deleted cleanly and their articles were preserved under NewsHub Editorial Team!";
                        } catch (Throwable $e) {
                            $conn->rollback();
                            $error = "Failed to delete selected authors safely.";
                        }
                    } else {
                        if (table_exists($conn, 'author_notifications')) {
                            $conn->query("DELETE FROM author_notifications WHERE author_id IN ($ids)");
                        }
                        if (table_exists($conn, 'author_sessions')) {
                            $conn->query("DELETE FROM author_sessions WHERE author_id IN ($ids)");
                        }
                        $conn->query("DELETE FROM authors WHERE id IN ($ids)");
                        $message = count($author_ids) . " author(s) deleted successfully!";
                    }
                    break;
            }
        }
    }
}

// Fetch all authors with their news count
$authors_query = "
    SELECT a.*,
           COUNT(n.id) as news_count,
           (SELECT COUNT(*) FROM news WHERE author_id = a.id AND status = 'published') as published_count,
           (SELECT COUNT(*) FROM news WHERE author_id = a.id AND status = 'draft') as draft_count
    FROM authors a
    LEFT JOIN news n ON a.id = n.author_id
    GROUP BY a.id
    ORDER BY a.created_at DESC
";
$authors_result = $conn->query($authors_query);

// Get statistics (count both 'active' and 'approved' as active)
$total_authors = (int)($conn->query("SELECT COUNT(*) as count FROM authors")->fetch_assoc()['count'] ?? 0);
$active_authors = (int)($conn->query("SELECT COUNT(*) as count FROM authors WHERE LOWER(author_status) IN ('active', 'approved')")->fetch_assoc()['count'] ?? 0);
$inactive_authors = (int)($conn->query("SELECT COUNT(*) as count FROM authors WHERE LOWER(author_status) IN ('inactive', 'suspended')")->fetch_assoc()['count'] ?? 0);
$pending_authors = (int)($conn->query("SELECT COUNT(*) as count FROM authors WHERE LOWER(author_status) = 'pending'")->fetch_assoc()['count'] ?? 0);
$rejected_authors = (int)($conn->query("SELECT COUNT(*) as count FROM authors WHERE LOWER(author_status) = 'rejected'")->fetch_assoc()['count'] ?? 0);
$total_news = (int)($conn->query("SELECT COUNT(*) as count FROM news")->fetch_assoc()['count'] ?? 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Authors - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Forest Green Theme */
        :root {
            --dark-green: #134E5E;
            --medium-green: #2E8B57;
            --light-green: #71B280;
            --lighter-green: #9CCB86;
            --lightest-green: #F0F7F1;
            --white: #ffffff;
            --text-dark: #134E5E;
            --text-light: #5D737E;
            --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
            --gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
            --border-color: #c8e6c9;
            --card-bg: #ffffff;
            --sidebar-bg: #134E5E;
            --sidebar-hover: #1A5D6E;
            --sidebar-text: #ffffff;
            --sidebar-icon: #71B280;
            --danger: #dc3545;
            --warning: #ffc107;
            --success: #28a745;
            --info: #17a2b8;
            --gray: #6c757d;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--lightest-green);
            color: var(--text-dark);
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
            z-index: 1000;
        }

        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: var(--gradient-bg);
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
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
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
            border-left-color: var(--light-green);
            padding-left: 30px;
        }

        .sidebar-nav a.active {
            background: rgba(113, 178, 128, 0.2);
            border-left-color: var(--light-green);
            font-weight: 500;
            color: var(--light-green);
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

        .stat-item:last-child {
            margin-bottom: 0;
            border-bottom: none;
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
            margin-left: 280px;
            padding: 20px;
            width: calc(100% - 280px);
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding: 20px;
            background: var(--card-bg);
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-color);
        }

        .header-left h1 {
            font-size: 24px;
            color: var(--text-dark);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-left p {
            color: var(--text-light);
            font-size: 14px;
        }

        .header-right {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            border: none;
            font-size: 14px;
        }

        .btn-primary {
            background: var(--gradient-bg);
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
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-info {
            background: var(--info);
            color: white;
        }

        /* Message Alerts */
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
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

        .stat-card.total::before {
            background: var(--gradient-light);
        }

        .stat-card.active::before {
            background: var(--success);
        }

        .stat-card.inactive::before {
            background: var(--warning);
        }

        .stat-card.pending::before {
            background: var(--info);
        }

        .stat-card.rejected::before {
            background: var(--danger);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            font-size: 20px;
            color: white;
        }

        .stat-card.total .stat-icon {
            background: var(--gradient-bg);
        }

        .stat-card.active .stat-icon {
            background: var(--success);
        }

        .stat-card.inactive .stat-icon {
            background: var(--warning);
        }

        .stat-card.pending .stat-icon {
            background: var(--info);
        }

        .stat-card.rejected .stat-icon {
            background: var(--danger);
        }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--text-light);
            font-size: 14px;
        }

        /* Action Bar */
        .action-bar {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .bulk-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        /* Table Card */
        .table-card {
            background: var(--card-bg);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-color);
            margin-bottom: 25px;
        }

        .table-header {
            background: var(--gradient-bg);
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
            gap: 8px;
        }

        /* Table */
        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        thead {
            background: var(--lightest-green);
        }

        th {
            padding: 15px;
            text-align: left;
            color: var(--text-dark);
            font-weight: 600;
            border-bottom: 2px solid var(--border-color);
            font-size: 14px;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-dark);
            font-size: 14px;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: rgba(113, 178, 128, 0.05);
        }

        /* Author Avatar */
        .author-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gradient-light);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
        }

        /* Status Badges */
        .status-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-active {
            background: #d4edda;
            color: #155724;
        }

        .badge-inactive {
            background: #e2e3e5;
            color: #383d41;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge-rejected {
            background: #f8d7da;
            color: #721c24;
        }

        /* News Badges */
        .news-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            margin: 2px;
            display: inline-block;
            color: white;
        }

        .badge-total {
            background: var(--dark-green);
        }

        .badge-published {
            background: var(--success);
        }

        .badge-draft {
            background: var(--warning);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-action {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            min-width: 60px;
            justify-content: center;
            border: none;
            cursor: pointer;
        }

        .btn-view {
            background: var(--medium-green);
            color: white;
            text-decoration: none;
        }

        .btn-view:hover {
            background: #1e7e34;
            transform: translateY(-2px);
            box-shadow: 0 3px 8px rgba(40, 167, 69, 0.2);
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
            color: white;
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

        /* Form Controls */
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: var(--card-bg);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--light-green);
            box-shadow: 0 0 0 2px rgba(113, 178, 128, 0.2);
        }

        /* Modal Styles */
        .modal-overlay {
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
        }

        .modal-header {
            background: var(--gradient-bg);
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

        /* No Data */
        .no-data {
            text-align: center;
            padding: 60px 40px;
            color: var(--text-light);
        }

        .no-data i {
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--border-color);
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                width: 280px;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
            
            .mobile-menu-btn {
                display: flex;
                position: fixed;
                top: 15px;
                left: 15px;
                z-index: 1001;
                background: var(--gradient-bg);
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
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
                padding: 15px;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .action-bar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .bulk-actions {
                flex-direction: column;
            }
            
            .action-buttons {
                flex-direction: column;
            }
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
            <h1><i class="fas fa-users"></i> Manage Authors</h1>
            <p>Manage and monitor all authors in the system</p>
        </div>
        <div class="header-right">
            <button class="btn btn-primary" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Add New Author
            </button>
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

    <!-- Stats -->
    <div class="stats-container">
        <div class="stat-card total">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-number"><?= $total_authors ?></div>
            <div class="stat-label">Total Authors</div>
        </div>
        
        <div class="stat-card active">
            <div class="stat-icon">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-number"><?= $active_authors ?></div>
            <div class="stat-label">Active Authors</div>
        </div>
        
        <div class="stat-card inactive">
            <div class="stat-icon">
                <i class="fas fa-user-times"></i>
            </div>
            <div class="stat-number"><?= $inactive_authors ?></div>
            <div class="stat-label">Inactive Authors</div>
        </div>
        
        <div class="stat-card pending">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-number"><?= $pending_authors ?></div>
            <div class="stat-label">Pending Approval</div>
        </div>
        
        <div class="stat-card rejected">
            <div class="stat-icon">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-number"><?= $rejected_authors ?></div>
            <div class="stat-label">Rejected</div>
        </div>
    </div>

    <!-- Action Bar -->
    <div class="action-bar">
        <div class="bulk-actions">
            <select id="bulkActionSelect" class="form-control" style="width: auto; min-width: 150px;">
                <option value="">Bulk Actions</option>
                <option value="activate">Activate Selected</option>
                <option value="deactivate">Deactivate Selected</option>
                <option value="delete">Delete Selected</option>
            </select>
            <button onclick="applyBulkAction()" class="btn-action" style="background: var(--dark-green); color: white;">
                Apply
            </button>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <input type="text" id="searchInput" class="form-control" placeholder="Search authors..." style="min-width: 200px;">
            <select id="statusFilter" class="form-control" style="width: auto;">
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="pending">Pending</option>
                <option value="rejected">Rejected</option>
            </select>
        </div>
    </div>

    <!-- Authors Table -->
    <div class="table-card">
        <div class="table-header">
            <h3><i class="fas fa-list"></i> All Authors</h3>
            <span style="background: rgba(255,255,255,0.2); padding: 4px 10px; border-radius: 20px;">
                <?= $authors_result->num_rows ?> authors
            </span>
        </div>
        
        <div class="table-container">
            <?php if($authors_result->num_rows > 0): ?>
                <table id="authorsTable">
                    <thead>
                        <tr>
                            <th style="width: 30px;">
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                            </th>
                            <th>Author</th>
                            <th>Contact</th>
                            <th>Expertise</th>
                            <th>News Articles</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($author = $authors_result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <input type="checkbox" class="author-checkbox" value="<?= $author['id'] ?>">
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div class="author-avatar">
                                        <?= strtoupper(substr($author['name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: 600; color: var(--text-dark);">
                                            <?= htmlspecialchars($author['name']) ?>
                                        </div>
                                        <div style="font-size: 12px; color: var(--text-light);">
                                            ID: #<?= $author['id'] ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 13px;">
                                    <div><i class="fas fa-envelope" style="color: var(--dark-green);"></i> <?= htmlspecialchars($author['email']) ?></div>
                                    <?php if(!empty($author['phone'])): ?>
                                        <div><i class="fas fa-phone" style="color: var(--light-green);"></i> <?= htmlspecialchars($author['phone']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span style="background: var(--lightest-green); padding: 4px 10px; border-radius: 20px; font-size: 12px; border: 1px solid var(--border-color);">
                                    <?= htmlspecialchars($author['expertise'] ?? 'General') ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                    <span class="news-badge badge-total"><?= $author['news_count'] ?> Total</span>
                                    <span class="news-badge badge-published"><?= $author['published_count'] ?> Published</span>
                                    <span class="news-badge badge-draft"><?= $author['draft_count'] ?> Draft</span>
                                </div>
                            </td>
                            <td>
                                <?php 
                                $status_class = 'badge-active';
                                switch(strtolower((string)$author['author_status'])) {
                                    case 'inactive':
                                    case 'suspended': $status_class = 'badge-inactive'; break;
                                    case 'pending': $status_class = 'badge-pending'; break;
                                    case 'rejected': $status_class = 'badge-rejected'; break;
                                }
                                ?>
                                <span class="status-badge <?= $status_class ?>">
                                    <?= ucfirst($author['author_status']) ?>
                                </span>
                            </td>
                            <td>
                                <div style="font-size: 13px;">
                                    <?= date('M d, Y', strtotime($author['created_at'])) ?>
                                    <div style="color: var(--text-light); font-size: 11px;">
                                        <?= date('h:i A', strtotime($author['created_at'])) ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="author-details.php?id=<?= $author['id'] ?>" class="btn-action btn-view" title="View Author Details">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <button class="btn-action btn-edit" onclick="editAuthor(<?= $author['id'] ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn-action btn-reset" onclick="resetPassword(<?= $author['id'] ?>, '<?= addslashes(htmlspecialchars($author['name'])) ?>')">
                                        <i class="fas fa-key"></i> Reset
                                    </button>
                                    <button class="btn-action btn-delete" onclick="deleteAuthor(<?= (int)$author['id'] ?>, '<?= addslashes(htmlspecialchars($author['name'])) ?>', <?= (int)$author['news_count'] ?>)">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-users fa-3x"></i>
                    <p style="font-size: 18px; font-weight: 600; margin-bottom: 10px; color: var(--text-dark);">No Authors Found</p>
                    <p style="font-size: 14px; max-width: 400px; margin: 0 auto;">Start by adding your first author.</p>
                    <button class="btn btn-primary" style="margin-top: 15px;" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> Add New Author
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add/Edit Author Modal -->
<div class="modal-overlay" id="authorModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle"><i class="fas fa-user-plus"></i> Add New Author</h3>
            <button class="modal-close" onclick="closeModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" id="authorForm">
            <?= csrf_field() ?>
            <input type="hidden" name="add_author" id="authorFormAction" value="1">
            <input type="hidden" name="author_id" id="author_id">
            <div class="modal-body">
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: var(--text-dark);">Full Name *</label>
                    <input type="text" id="name" name="name" class="form-control" required>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: var(--text-dark);">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: var(--text-dark);">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-control">
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: var(--text-dark);">Expertise</label>
                    <select id="expertise" name="expertise" class="form-control">
                        <option value="General">General</option>
                        <option value="Technology">Technology</option>
                        <option value="Business">Business</option>
                        <option value="Politics">Politics</option>
                        <option value="Sports">Sports</option>
                        <option value="Entertainment">Entertainment</option>
                        <option value="Health">Health</option>
                        <option value="Science">Science</option>
                        <option value="Education">Education</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: var(--text-dark);">Status *</label>
                    <select id="status" name="status" class="form-control" required>
                        <option value="approved">Approved (Active)</option>
                        <option value="pending">Pending</option>
                        <option value="suspended">Suspended (Inactive)</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500; color: var(--text-dark);">Bio / Description</label>
                    <textarea id="bio" name="bio" class="form-control" rows="4" placeholder="Tell us about this author..."></textarea>
                </div>
                
                <div id="passwordNote" style="background: var(--lightest-green); padding: 15px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 15px; display: none;">
                    <label style="display: block; margin-bottom: 6px; font-weight: 500; color: var(--text-dark);">Initial Password (Optional)</label>
                    <input type="password" id="initial_password" name="initial_password" class="form-control" minlength="6" placeholder="Leave blank to auto-generate temporary password" style="margin-bottom: 8px;">
                    <i class="fas fa-info-circle" style="color: var(--info);"></i>
                    <span style="font-size: 13px; color: var(--text-dark);">Leave blank to auto-generate a secure temporary password (also emailed/logged in local mail log).</span>
                </div>
            </div>
            <div style="padding: 20px; border-top: 1px solid var(--border-color); display: flex; gap: 10px;">
                <button type="button" class="btn-action" style="flex: 1; background: var(--gray); color: white;" onclick="closeModal()">
                    Cancel
                </button>
                <button type="submit" id="submitAuthorBtn" class="btn-action" style="flex: 1; background: var(--dark-green); color: white;">
                    <span id="submitButtonText">Add Author</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal-overlay" id="resetModal">
    <div class="modal-content" style="max-width: 500px;">
        <form method="POST" id="resetForm">
            <?= csrf_field() ?>
            <div class="modal-header" style="background: var(--warning);">
                <h3><i class="fas fa-key"></i> Reset Password</h3>
                <button type="button" class="modal-close" onclick="closeResetModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="author_id" id="reset_author_id">
                
                <div style="margin-bottom: 20px;">
                    <p>Are you sure you want to reset password for <strong id="reset_author_name"></strong>?</p>
                    <p style="color: var(--text-light); font-size: 14px;">Please note:</p>
                </div>
                
                <div style="background: #fff3cd; padding: 15px; border-radius: 8px; border: 1px solid #ffeaa7;">
                    <i class="fas fa-exclamation-triangle" style="color: #856404;"></i>
                    <span style="color: #856404; font-size: 13px;">
                        A new temporary password will be generated and displayed. The author will need to use this new password to login.
                    </span>
                </div>
            </div>
            <div style="padding: 20px; border-top: 1px solid var(--border-color); display: flex; gap: 10px;">
                <button type="button" class="btn-action btn-view" style="flex: 1;" onclick="closeResetModal()">
                    Cancel
                </button>
                <button type="submit" name="reset_password" class="btn-action" style="flex: 1; background: var(--warning); color: white;">
                    <i class="fas fa-key"></i> Reset Password
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal with Article Handover -->
<?php
$authorOptionsRes = $conn->query("SELECT id, name, email FROM authors ORDER BY name ASC");
$authorOptions = [];
while ($authorOptionsRes && ($opt = $authorOptionsRes->fetch_assoc())) {
    $authorOptions[] = $opt;
}
?>
<div class="modal-overlay" id="deleteModal">
    <div class="modal-content" style="max-width: 560px;">
        <div class="modal-header" style="background: var(--danger);">
            <h3><i class="fas fa-trash"></i> Delete Author</h3>
            <button type="button" class="modal-close" onclick="closeDeleteModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" id="deleteAuthorForm">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_author_id" id="delete_author_id" value="">
            <div class="modal-body">
                <div style="margin-bottom: 16px;">
                    <p>You are about to permanently remove author <strong id="delete_author_name"></strong>.</p>
                </div>

                <div id="deleteArticlesOptions" style="display: none; margin-bottom: 16px; padding: 15px; border-radius: 10px; background: #fff8e6; border: 1px solid #f5d88d;">
                    <p style="font-weight: 600; color: #7d5700; margin-bottom: 10px;">
                        <i class="fas fa-newspaper"></i> This author has <span id="delete_article_count">0</span> article(s). How should their articles be handled?
                    </p>
                    <label style="display: flex; align-items: flex-start; gap: 8px; margin-bottom: 10px; cursor: pointer; font-size: 13.5px;">
                        <input type="radio" name="article_action" value="unassign" checked onchange="toggleReassignSelect()">
                        <span><strong>Preserve under NewsHub Editorial Team</strong> (Recommended â€” articles, views, comments &amp; ratings stay live)</span>
                    </label>
                    <label style="display: flex; align-items: flex-start; gap: 8px; margin-bottom: 10px; cursor: pointer; font-size: 13.5px;">
                        <input type="radio" name="article_action" value="reassign" onchange="toggleReassignSelect()">
                        <span><strong>Reassign all articles to another author</strong></span>
                    </label>
                    <div id="reassignSelectBox" style="display: none; margin: 0 0 12px 24px;">
                        <select name="reassign_to" id="reassign_to" class="form-control">
                            <option value="">Select receiving author...</option>
                            <?php foreach ($authorOptions as $ao): ?>
                                <option value="<?= (int)$ao['id'] ?>"><?= htmlspecialchars($ao['name']) ?> (<?= htmlspecialchars($ao['email']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer; font-size: 13.5px; color: #9b1c1c;">
                        <input type="radio" name="article_action" value="delete_all" onchange="toggleReassignSelect()">
                        <span><strong>Permanently delete author AND all their articles</strong> (cannot be undone)</span>
                    </label>
                </div>

                <div style="background: #f8d7da; padding: 12px 15px; border-radius: 8px; border: 1px solid #f5c6cb;">
                    <i class="fas fa-exclamation-triangle" style="color: #721c24;"></i>
                    <span style="color: #721c24; font-size: 13px;">
                        The author profile and login access will be permanently removed.
                    </span>
                </div>
            </div>
            <div style="padding: 20px; border-top: 1px solid var(--border-color); display: flex; gap: 10px;">
                <button type="button" class="btn-action btn-view" style="flex: 1;" onclick="closeDeleteModal()">
                    Cancel
                </button>
                <button type="submit" name="delete_author_confirm" class="btn-action" style="flex: 1; background: var(--danger); color: white; border: none; cursor: pointer;">
                    <i class="fas fa-trash"></i> Confirm Delete
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Bulk Action Form -->
<form method="POST" id="bulkForm" style="display: none;">
    <?= csrf_field() ?>
    <input type="hidden" name="bulk_action" id="bulk_action">
    <div id="bulk_author_ids"></div>
</form>

<script>
// Modal functions
function openAddModal() {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Add New Author';
    document.getElementById('submitButtonText').textContent = 'Add Author';
    document.getElementById('authorFormAction').name = 'add_author';
    document.getElementById('authorForm').action = '';
    document.getElementById('author_id').value = '';
    document.getElementById('name').value = '';
    document.getElementById('email').value = '';
    document.getElementById('phone').value = '';
    document.getElementById('bio').value = '';
    document.getElementById('expertise').value = 'General';
    document.getElementById('status').value = 'approved';
    const ipw = document.getElementById('initial_password');
    if (ipw) ipw.value = '';
    document.getElementById('passwordNote').style.display = 'block';
    document.getElementById('authorModal').style.display = 'flex';
}

function editAuthor(id) {
    const xhr = new XMLHttpRequest();
    xhr.open('GET', 'manage-authors.php?ajax=get_author&id=' + encodeURIComponent(id), true);
    xhr.onload = function() {
        if (this.status === 200) {
            try {
                const data = JSON.parse(this.responseText);
                if (data.error) {
                    alert(data.error);
                    return;
                }

                document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Author';
                document.getElementById('submitButtonText').textContent = 'Update Author';
                document.getElementById('authorFormAction').name = 'update_author';
                document.getElementById('authorForm').action = '';
                document.getElementById('author_id').value = data.id;
                document.getElementById('name').value = data.name;
                document.getElementById('email').value = data.email;
                document.getElementById('phone').value = data.phone || '';
                document.getElementById('bio').value = data.author_bio || '';
                document.getElementById('expertise').value = data.expertise || 'General';
                document.getElementById('status').value = data.author_status || 'approved';
                document.getElementById('passwordNote').style.display = 'none';
                document.getElementById('authorModal').style.display = 'flex';
            } catch (e) {
                alert('Error loading author data');
                console.error(e);
            }
        }
    };
    xhr.send();
}

function resetPassword(id, name) {
    document.getElementById('reset_author_id').value = id;
    document.getElementById('reset_author_name').textContent = name;
    document.getElementById('resetModal').style.display = 'flex';
}

function toggleReassignSelect() {
    const selected = document.querySelector('input[name="article_action"]:checked')?.value;
    const box = document.getElementById('reassignSelectBox');
    const sel = document.getElementById('reassign_to');
    if (box) box.style.display = (selected === 'reassign') ? 'block' : 'none';
    if (sel) sel.required = (selected === 'reassign');
}

function deleteAuthor(id, name, articleCount = 0) {
    document.getElementById('delete_author_id').value = id;
    document.getElementById('delete_author_name').textContent = name;
    const cntEl = document.getElementById('delete_article_count');
    const optsBox = document.getElementById('deleteArticlesOptions');
    if (cntEl) cntEl.textContent = articleCount;
    if (optsBox) optsBox.style.display = articleCount > 0 ? 'block' : 'none';

    const sel = document.getElementById('reassign_to');
    if (sel) {
        Array.from(sel.options).forEach(opt => {
            opt.disabled = (parseInt(opt.value || '0', 10) === parseInt(id, 10));
        });
        sel.value = '';
    }
    const defaultRadio = document.querySelector('input[name="article_action"][value="unassign"]');
    if (defaultRadio) defaultRadio.checked = true;
    toggleReassignSelect();

    document.getElementById('deleteModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('authorModal').style.display = 'none';
}

function closeResetModal() {
    document.getElementById('resetModal').style.display = 'none';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
}

// Bulk actions
function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.author-checkbox');
    checkboxes.forEach(cb => cb.checked = selectAll.checked);
}

function applyBulkAction() {
    const action = document.getElementById('bulkActionSelect').value;
    if(!action) {
        alert('Please select a bulk action');
        return;
    }
    
    const checkboxes = document.querySelectorAll('.author-checkbox:checked');
    if(checkboxes.length === 0) {
        alert('Please select at least one author');
        return;
    }
    
    if(confirm(`Are you sure you want to ${action} ${checkboxes.length} author(s)?`)) {
        const ids = Array.from(checkboxes).map(cb => cb.value);
        
        document.getElementById('bulk_action').value = action;
        const container = document.getElementById('bulk_author_ids');
        container.innerHTML = '';
        
        ids.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'author_ids[]';
            input.value = id;
            container.appendChild(input);
        });
        
        document.getElementById('bulkForm').submit();
    }
}

// Search functionality
document.getElementById('searchInput').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const rows = document.querySelectorAll('#authorsTable tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// Filter by status
document.getElementById('statusFilter').addEventListener('change', function(e) {
    const status = e.target.value;
    const rows = document.querySelectorAll('#authorsTable tbody tr');
    
    rows.forEach(row => {
        if(!status) {
            row.style.display = '';
            return;
        }
        
        const statusCell = row.querySelector('.status-badge');
        if(statusCell && statusCell.textContent.toLowerCase().includes(status)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Close modals when clicking outside
window.onclick = function(event) {
    const modals = ['authorModal', 'resetModal', 'deleteModal'];
    modals.forEach(modalId => {
        const modal = document.getElementById(modalId);
        if(event.target === modal) {
            if(modalId === 'authorModal') closeModal();
            if(modalId === 'resetModal') closeResetModal();
            if(modalId === 'deleteModal') closeDeleteModal();
        }
    });
}

// Auto-hide messages after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        alert.style.display = 'none';
    });
}, 5000);

// Initialize on load
window.addEventListener('load', checkMobile);
window.addEventListener('resize', checkMobile);

// For edit form submission
document.getElementById('authorForm').addEventListener('submit', function(e) {
    // Remove any existing hidden inputs
    const existingHidden = this.querySelector('input[name="update_author"]');
    if(existingHidden) {
        existingHidden.remove();
    }
    
    // If we're in edit mode, add the update_author input
    if(document.getElementById('author_id').value) {
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'update_author';
        hiddenInput.value = '1';
        this.appendChild(hiddenInput);
    } else {
        // If we're in add mode, add the add_author input
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'add_author';
        hiddenInput.value = '1';
        this.appendChild(hiddenInput);
    }
});
</script>
</body>
</html>