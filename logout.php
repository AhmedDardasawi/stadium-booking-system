<?php
require_once 'config/environment.php';
require_once 'includes/auth.php';

$auth = new Auth();
$auth->logout();
?>