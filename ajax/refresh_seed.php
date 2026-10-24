<?php
session_start();
// Refresh seed silently
if (!isset($_SESSION['random_seed'])) {
    $_SESSION['random_seed'] = mt_rand(1, 1000000);
}
// Return nothing (silent refresh)
?>