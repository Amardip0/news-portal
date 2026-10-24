<?php
session_start();
// Generate new random seed
$_SESSION['random_seed'] = mt_rand(1, 1000000);
echo json_encode(['success' => true, 'seed' => $_SESSION['random_seed']]);
?>