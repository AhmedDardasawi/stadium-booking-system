<?php
// includes/logout.php - تسجيل الخروج
require_once '../config/environment.php';
require_once 'auth.php';

$auth = new Auth();

// تسجيل بيانات الخروج
$userName = $_SESSION['user_name'] ?? 'مستخدم';
error_log("User logout: " . $userName . " - IP: " . $_SERVER['REMOTE_ADDR']);

// تسجيل الخروج
$auth->logout();

// تعيين رسالة نجاح
HelperFunctions::setMessage('تم تسجيل الخروج بنجاح', 'success');

// إعادة التوجيه للصفحة الرئيسية
header('Location: ../index.php');
exit;
?>