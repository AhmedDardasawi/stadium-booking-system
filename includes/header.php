<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// التحقق من وجود بيانات الجلسة بشكل آمن
$isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
$userName = $isLoggedIn ? (isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'مستخدم') : '';
$userRole = $isLoggedIn ? (isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'user') : '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام حجوزات الملاعب</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="header">
        <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
            <div class="container">
                <a class="navbar-brand" href="index.php">
                    <i class="fas fa-futbol text-primary me-2"></i>
                    <span class="fw-bold">ملاعب</span>
                </a>
                
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">الرئيسية</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="stadiums.php">الملاعب</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="about.php">عن النظام</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="contact.php">اتصل بنا</a>
                        </li>
                    </ul>
                    
                    <ul class="navbar-nav">
                        <?php if($isLoggedIn): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-user me-1"></i>
                                    <?php echo htmlspecialchars($userName); ?>
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="profile.php">الملف الشخصي</a></li>
                                    <li><a class="dropdown-item" href="my-bookings.php">حجوزاتي</a></li>
                                    <?php if($userRole === 'admin'): ?>
                                    <li><a class="dropdown-item" href="admin/">لوحة التحكم</a></li>
                                    <?php endif; ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="logout.php">تسجيل الخروج</a></li>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="login.php">تسجيل الدخول</a>
                            </li>
                            <li class="nav-item">
                                <a class="btn btn-primary" href="register.php">إنشاء حساب</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>