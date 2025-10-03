<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>نظام إدارة حجوزات الملاعب</title>

    <!-- CSS -->
    <link rel="stylesheet" href="assets/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="assets/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="assets/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="assets/vendors/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="assets/vendors/bootstrap-datepicker/bootstrap-datepicker.min.css">
    <link rel="stylesheet" href="assets/css/vertical-light/style.css">
    <link rel="shortcut icon" href="assets/images/favicon.png" />
  </head>
  <body class="rtl">
    <div class="container-scroller">
      <!-- شريط التنقل العلوي -->
      <nav class="navbar default-layout-navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
        <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-start">
          <a class="navbar-brand brand-logo" href="index.html">
            <img src="assets/images/logo.svg" alt="logo" />
          </a>
          <a class="navbar-brand brand-logo-mini" href="index.html">
            <img src="assets/images/logo-mini.svg" alt="logo" />
          </a>
        </div>

        <div class="navbar-menu-wrapper d-flex align-items-stretch">
          <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
            <span class="mdi mdi-menu"></span>
          </button>

          <div class="search-field d-none d-md-block">
            <form class="d-flex align-items-center h-100" action="#">
              <div class="input-group">
                <div class="input-group-prepend bg-transparent">
                  <i class="input-group-text border-0 mdi mdi-magnify"></i>
                </div>
                <input type="text" class="form-control bg-transparent border-0" placeholder="بحث في الحجوزات...">
              </div>
            </form>
          </div>

          <ul class="navbar-nav navbar-nav-right">
            <!-- باقي عناصر شريط التنقل العلوي -->
            <li class="nav-item nav-profile dropdown">
              <a class="nav-link dropdown-toggle" id="profileDropdown" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="nav-profile-img">
                  <img src="assets/images/faces/face1.jpg" alt="image">
                  <span class="availability-status online"></span>
                </div>
                <div class="nav-profile-text">
                  <p class="mb-1 text-black">مدير النظام</p>
                </div>
              </a>
              <div class="dropdown-menu navbar-dropdown" aria-labelledby="profileDropdown">
                <a class="dropdown-item" href="#">
                  <i class="mdi mdi-cached me-2 text-success"></i> سجل النشاط
                </a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="#">
                  <i class="mdi mdi-logout me-2 text-primary"></i> تسجيل الخروج
                </a>
              </div>
            </li>
          </ul>
        </div>
      </nav>

<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- الشريط الجانبي -->
<div class="container-fluid page-body-wrapper">
  <nav class="sidebar sidebar-offcanvas" id="sidebar">
    <ul class="nav">
      <li class="nav-item nav-profile">
        <a href="#" class="nav-link">
          <div class="nav-profile-image">
            <img src="assets/images/faces/face1.jpg" alt="profile" />
            <span class="login-status online"></span>
          </div>
          <div class="nav-profile-text d-flex flex-column">
            <span class="font-weight-bold mb-2">مدير النظام</span>
            <span class="text-secondary text-small">إدارة الملاعب</span>
          </div>
        </a>
      </li>

      <!-- عناصر القائمة الرئيسية -->
      <li class="nav-item">
        <a class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>" href="index.php">
          <i class="mdi mdi-home menu-icon"></i>
          <span class="menu-title">لوحة التحكم</span>
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link <?php echo $current_page == 'stadiums.php' ? 'active' : ''; ?>" href="stadiums.php">
          <i class="mdi mdi-soccer menu-icon"></i>
          <span class="menu-title">إدارة الملاعب</span>
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link <?php echo $current_page == 'bookings.php' ? 'active' : ''; ?>" href="bookings.php">
          <i class="mdi mdi-calendar-clock menu-icon"></i>
          <span class="menu-title">إدارة الحجوزات</span>
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>" href="users.php">
          <i class="mdi mdi-account-multiple menu-icon"></i>
          <span class="menu-title">إدارة المستخدمين</span>
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link <?php echo $current_page == 'payments.php' ? 'active' : ''; ?>" href="payments.php">
          <i class="mdi mdi-credit-card menu-icon"></i>
          <span class="menu-title">المدفوعات</span>
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link <?php echo $current_page == 'ads.php' ? 'active' : ''; ?>" href="ads.php">
          <i class="mdi mdi-bullhorn menu-icon"></i>
          <span class="menu-title">الإعلانات</span>
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>" href="reports.php">
          <i class="mdi mdi-chart-bar menu-icon"></i>
          <span class="menu-title">التقارير</span>
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>" href="settings.php">
          <i class="mdi mdi-cog menu-icon"></i>
          <span class="menu-title">الإعدادات</span>
        </a>
      </li>

      <!-- عناصر إضافية -->
      <li class="nav-item mt-3">
        <a class="nav-link" href="../index.php" target="_blank">
          <i class="mdi mdi-open-in-new menu-icon"></i>
          <span class="menu-title">عرض الموقع</span>
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link" href="../logout.php">
          <i class="mdi mdi-logout menu-icon"></i>
          <span class="menu-title">تسجيل الخروج</span>
        </a>
      </li>
    </ul>
  </nav>

        <!-- المحتوى الرئيسي -->
        <div class="main-panel">
          <div class="content-wrapper">
            <!-- محتوى لوحة التحكم -->
