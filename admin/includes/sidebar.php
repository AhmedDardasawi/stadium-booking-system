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