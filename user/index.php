<?php
require_once __DIR__ . '/../config/database.php';
session_start();

if (!empty($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

header('Location: login.php');
exit;
