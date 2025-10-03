<?php
// includes/sidebar.php - الشريط الجانبي للوحة التحكم
if (!isset($auth)) {
    require_once '../includes/auth.php';
    $auth = new Auth();
}
?>
<!-- الشريط الجانبي -->
<nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
    <div class="position-sticky pt-3">
        <div class="sidebar-header text-center text-white py-4">
            <div class="logo-placeholder bg-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                 style="width: 80px; height: 80px;">
                <i class="fas fa-futbol fa-2x"></i>
            </div>
            <h5 class="mb-1">نظام الملاعب</h5>
            <small class="text-light">لوحة التحكم</small>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?> text-white" href="dashboard.php">
                    <i class="fas fa-tachometer-alt me-2"></i>
                    لوحة التحكم
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'stadiums.php' ? 'active' : ''; ?> text-white" href="stadiums.php">
                    <i class="fas fa-futbol me-2"></i>
                    إدارة الملاعب
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'active' : ''; ?> text-white" href="bookings.php">
                    <i class="fas fa-calendar-check me-2"></i>
                    الحجوزات
                    <?php if (isset($pendingCount) && $pendingCount > 0): ?>
                        <span class="badge bg-warning float-end"><?php echo $pendingCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?> text-white" href="users.php">
                    <i class="fas fa-users me-2"></i>
                    المستخدمين
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'payments.php' ? 'active' : ''; ?> text-white" href="payments.php">
                    <i class="fas fa-credit-card me-2"></i>
                    المدفوعات
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?> text-white" href="reports.php">
                    <i class="fas fa-chart-bar me-2"></i>
                    التقارير
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?> text-white" href="settings.php">
                    <i class="fas fa-cog me-2"></i>
                    الإعدادات
                </a>
            </li>
        </ul>
        
        <hr class="bg-light mx-3">
        
        <div class="sidebar-footer p-3">
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" 
                   id="dropdownUser" data-bs-toggle="dropdown">
                    <div class="avatar-placeholder bg-success rounded-circle d-flex align-items-center justify-content-center me-2" 
                         style="width: 32px; height: 32px;">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <strong>مدير النظام</strong>
                        <small class="d-block text-light"><?php echo $auth->getCurrentUser()['name'] ?? 'المدير'; ?></small>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-dark text-small shadow">
                    <li><a class="dropdown-item" href="../profile.php">
                        <i class="fas fa-user me-2"></i>الملف الشخصي
                    </a></li>
                    <li><a class="dropdown-item" href="settings.php">
                        <i class="fas fa-cog me-2"></i>الإعدادات
                    </a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="../includes/logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i>تسجيل الخروج
                    </a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<style>
.sidebar {
    background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%) !important;
    min-height: 100vh;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
}
.sidebar .nav-link {
    color: #ecf0f1 !important;
    padding: 12px 15px;
    border-radius: 8px;
    margin: 2px 10px;
    transition: all 0.3s ease;
    border: none;
}
.sidebar .nav-link:hover {
    background: rgba(52, 152, 219, 0.2) !important;
    color: #fff !important;
    transform: translateX(5px);
}
.sidebar .nav-link.active {
    background: #3498db !important;
    color: #fff !important;
    box-shadow: 0 2px 5px rgba(52, 152, 219, 0.3);
}
.sidebar .nav-link i {
    width: 20px;
    text-align: center;
}
.sidebar-header {
    border-bottom: 1px solid #46627f;
    margin-bottom: 1rem;
}
.sidebar-footer {
    border-top: 1px solid #46627f;
    margin-top: auto;
}
.logo-placeholder, .avatar-placeholder {
    background: rgba(255,255,255,0.1) !important;
}
</style>