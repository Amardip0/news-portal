<?php
require_once __DIR__ . '/../config/database.php';
session_start();

if (!empty($_SESSION['author_id']) && ($_SESSION['author_role'] ?? '') === 'author') {
    header('Location: dashboard.php');
    exit;
}

enforce_author_portal_access(false, false);
header('Location: login.php');
exit;
