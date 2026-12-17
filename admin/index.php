<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!empty($_SESSION['admin']) && !empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

enforce_admin_portal_access(false, false);
header('Location: login.php');
exit;
