<?php
require_once '../config/environment.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// بدء الجلسة إذا لم تكن بدأت
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$auth = new Auth();

// التحقق من صلاحيات المدير
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

if (!$auth->isAdmin()) {
    header('HTTP/1.1 403 Forbidden');
    die('غير مصرح بالوصول');
}

// جلب عدد الحجوزات المنتظرة للإشعارات
try {
    $db = $GLOBALS['db'];
    $pendingCount = $db->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'")->fetch()['count'];
} catch (PDOException $e) {
    $pendingCount = 0;
}

// جلب الإحصائيات
try {
    $queries = [
        'totalBookings' => "SELECT COUNT(*) as total FROM bookings",
        'activeBookings' => "SELECT COUNT(*) as total FROM bookings WHERE status = 'confirmed'",
        'pendingBookings' => "SELECT COUNT(*) as total FROM bookings WHERE status = 'pending'",
        'revenue' => "SELECT SUM(total_amount) as total FROM bookings WHERE status = 'confirmed'",
        'totalUsers' => "SELECT COUNT(*) as total FROM users WHERE role = 'user'",
        'totalStadiums' => "SELECT COUNT(*) as total FROM stadiums"
    ];
    
    $stats = [];
    foreach ($queries as $key => $query) {
        $stmt = $db->query($query);
        $stats[$key] = $stmt->fetch()['total'] ?? 0;
    }
    
    // الحجوزات الأخيرة
    $stmt = $db->prepare("
        SELECT b.*, u.name as customer_name, s.name_ar as stadium_name 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        JOIN stadiums s ON b.stadium_id = s.id 
        ORDER BY b.created_at DESC LIMIT 5
    ");
    $stmt->execute();
    $recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $error = "حدث خطأ في جلب البيانات. يرجى المحاولة لاحقاً.";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - نظام الملاعب</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        :root {
            --primary: #3498db;
            --success: #27ae60;
            --warning: #f39c12;
            --info: #17a2b8;
            --secondary: #6c757d;
            --dark: #343a40;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .main-content {
            flex: 1;
            transition: all 0.3s;
        }
        
        .stats-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            border-left: 4px solid;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .card-primary { 
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            border-left-color: #2980b9;
        }
        
        .card-success { 
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            border-left-color: #229954;
        }
        
        .card-warning { 
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            border-left-color: #e67e22;
        }
        
        .card-info { 
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
            border-left-color: #138496;
        }
        
        .card-secondary { 
            background: linear-gradient(135deg, #6c757d, #5a6268);
            color: white;
            border-left-color: #5a6268;
        }
        
        .card-dark { 
            background: linear-gradient(135deg, #343a40, #23272b);
            color: white;
            border-left-color: #23272b;
        }
        
        .table th {
            border-top: none;
            font-weight: 600;
            color: #2c3e50;
            background-color: #f8f9fa;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
        }
        
        .navbar-brand {
            font-weight: 700;
            color: #2c3e50 !important;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- الشريط الجانبي -->
            <?php include 'includes/sidebar.php'; ?>
            
            <!-- المحتوى الرئيسي -->
            <div class="col-md-9 ml-sm-auto col-lg-10 px-4 main-content">
                <!-- شريط التنقل العلوي -->
                <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4 mt-3 rounded">
                    <div class="container-fluid">
                        <a class="navbar-brand d-md-none" href="#">
                            <i class="fas fa-futbol me-2"></i>
                            نظام الملاعب
                        </a>
                        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                        <div class="collapse navbar-collapse" id="navbarNav">
                            <ul class="navbar-nav me-auto">
                                <li class="nav-item">
                                    <span class="navbar-text text-muted">
                                        <i class="fas fa-calendar-alt me-2"></i>
                                        <?php echo date('Y-m-d'); ?>
                                    </span>
                                </li>
                            </ul>
                            <ul class="navbar-nav">
                                <li class="nav-item dropdown">
                                    <a class="nav-link position-relative" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown">
                                        <i class="fas fa-bell fa-lg"></i>
                                        <?php if ($pendingCount > 0): ?>
                                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge">
                                                <?php echo $pendingCount; ?>
                                            </span>
                                        <?php endif; ?>
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><h6 class="dropdown-header">الإشعارات</h6></li>
                                        <?php if ($pendingCount > 0): ?>
                                            <li><a class="dropdown-item" href="bookings.php?status=pending">
                                                <span class="badge bg-warning me-2"><?php echo $pendingCount; ?></span>
                                                حجوزات تنتظر المراجعة
                                            </a></li>
                                        <?php else: ?>
                                            <li><a class="dropdown-item text-muted" href="#">لا توجد إشعارات جديدة</a></li>
                                        <?php endif; ?>
                                    </ul>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="../profile.php">
                                        <i class="fas fa-user-circle me-1 fa-lg"></i>
                                        <span class="d-none d-md-inline"><?php echo $auth->getCurrentUser()['name'] ?? 'مدير النظام'; ?></span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </nav>

                <!-- رأس الصفحة -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2 text-primary">
                        <i class="fas fa-tachometer-alt me-2"></i>
                        لوحة التحكم
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshData()">
                                <i class="fas fa-sync-alt me-1"></i>تحديث
                            </button>
                        </div>
                    </div>
                </div>

                <!-- رسائل الخطأ -->
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- بطاقات الإحصائيات -->
                <div class="row g-4 mb-5">
                    <div class="col-xl-2 col-md-4">
                        <div class="card card-primary text-white stats-card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-2">إجمالي الحجوزات</h6>
                                        <h2 class="mb-0"><?php echo $stats['totalBookings']; ?></h2>
                                        <small class="opacity-75">جميع الحجوزات</small>
                                    </div>
                                    <div class="display-4 opacity-50">
                                        <i class="fas fa-calendar"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-2 col-md-4">
                        <div class="card card-success text-white stats-card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-2">حجوزات مؤكدة</h6>
                                        <h2 class="mb-0"><?php echo $stats['activeBookings']; ?></h2>
                                        <small class="opacity-75">حجوزات نشطة</small>
                                    </div>
                                    <div class="display-4 opacity-50">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-2 col-md-4">
                        <div class="card card-warning text-white stats-card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-2">قيد الانتظار</h6>
                                        <h2 class="mb-0"><?php echo $stats['pendingBookings']; ?></h2>
                                        <small class="opacity-75">تنتظر الموافقة</small>
                                    </div>
                                    <div class="display-4 opacity-50">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-2 col-md-4">
                        <div class="card card-info text-white stats-card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-2">إجمالي الإيرادات</h6>
                                        <h2 class="mb-0"><?php echo number_format($stats['revenue'], 2); ?> ر.ع</h2>
                                        <small class="opacity-75">إجمالي الدخل</small>
                                    </div>
                                    <div class="display-4 opacity-50">
                                        <i class="fas fa-dollar-sign"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-2 col-md-4">
                        <div class="card card-secondary text-white stats-card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-2">المستخدمين</h6>
                                        <h2 class="mb-0"><?php echo $stats['totalUsers']; ?></h2>
                                        <small class="opacity-75">مستخدمين مسجلين</small>
                                    </div>
                                    <div class="display-4 opacity-50">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-2 col-md-4">
                        <div class="card card-dark text-white stats-card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-2">الملاعب</h6>
                                        <h2 class="mb-0"><?php echo $stats['totalStadiums']; ?></h2>
                                        <small class="opacity-75">ملاعب متاحة</small>
                                    </div>
                                    <div class="display-4 opacity-50">
                                        <i class="fas fa-futbol"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- الحجوزات الأخيرة -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0 text-primary">
                                    <i class="fas fa-history me-2"></i>
                                    آخر الحجوزات
                                </h5>
                                <a href="bookings.php" class="btn btn-primary btn-sm">
                                    <i class="fas fa-list me-1"></i>
                                    عرض الكل
                                </a>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>رقم الحجز</th>
                                                <th>العميل</th>
                                                <th>الملعب</th>
                                                <th>التاريخ</th>
                                                <th>المبلغ</th>
                                                <th>الحالة</th>
                                                <th>الإجراءات</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($recentBookings)): ?>
                                                <tr>
                                                    <td colspan="7" class="text-center text-muted py-5">
                                                        <i class="fas fa-calendar-times fa-3x mb-3 opacity-50"></i>
                                                        <br>
                                                        <span class="h5">لا توجد حجوزات</span>
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($recentBookings as $booking): ?>
                                                <tr>
                                                    <td>
                                                        <strong>#<?php echo $booking['id']; ?></strong>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($booking['customer_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($booking['stadium_name']); ?></td>
                                                    <td><?php echo $booking['booking_date']; ?></td>
                                                    <td>
                                                        <span class="fw-bold text-success">
                                                            <?php echo number_format($booking['total_amount'], 2); ?> ر.ع
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $statusClass = [
                                                            'pending' => 'warning',
                                                            'confirmed' => 'success',
                                                            'cancelled' => 'danger',
                                                            'completed' => 'info',
                                                            'rejected' => 'secondary'
                                                        ][$booking['status']];
                                                        
                                                        $statusText = [
                                                            'pending' => 'قيد الانتظار',
                                                            'confirmed' => 'مؤكد',
                                                            'cancelled' => 'ملغي',
                                                            'completed' => 'مكتمل',
                                                            'rejected' => 'مرفوض'
                                                        ][$booking['status']];
                                                        ?>
                                                        <span class="badge bg-<?php echo $statusClass; ?>">
                                                            <?php echo $statusText; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="bookings.php?action=view&id=<?php echo $booking['id']; ?>" 
                                                               class="btn btn-outline-primary" title="عرض">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <a href="bookings.php?action=edit&id=<?php echo $booking['id']; ?>" 
                                                               class="btn btn-outline-info" title="تعديل">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- التذييل -->
                <?php include 'includes/footer.php'; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
    <script>
        function refreshData() {
            location.reload();
        }
        
        // تأثيرات تفاعلية
        document.addEventListener('DOMContentLoaded', function() {
            const statsCards = document.querySelectorAll('.stats-card');
            statsCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // إدارة عرض/إخفاء الشريط الجانبي على الشاشات الصغيرة
            const navbarToggler = document.querySelector('.navbar-toggler');
            const sidebar = document.querySelector('.sidebar');
            
            if (navbarToggler && sidebar) {
                navbarToggler.addEventListener('click', function() {
                    sidebar.classList.toggle('show');
                });
            }
        });
    </script>
</body>
</html>