<?php
require_once 'includes/config/config.php';
require_once 'includes/auth.php';

$auth = new Auth($db);
$auth->logout();
?>

