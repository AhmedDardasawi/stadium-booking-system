<?php
require_once '../config/environment.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();

// التحقق من تسجيل الدخول والصلاحيات
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getUser();
if (!$user || !is_array($user) || $user['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

// الحصول على الإحصائيات
try {
    $db = $GLOBALS['db'];

    // إجمالي الحجوزات
    $totalBookingsQuery = "SELECT COUNT(*) as total FROM bookings";
    $totalBookingsStmt = $db->query($totalBookingsQuery);
    $totalBookings = $totalBookingsStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // الحجوزات النشطة (مؤكدة)
    $activeBookingsQuery = "SELECT COUNT(*) as total FROM bookings WHERE status = 'confirmed'";
    $activeBookingsStmt = $db->query($activeBookingsQuery);
    $activeBookings = $activeBookingsStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // الحجوزات في انتظار المراجعة
    $pendingBookingsQuery = "SELECT COUNT(*) as total FROM bookings WHERE status = 'pending'";
    $pendingBookingsStmt = $db->query($pendingBookingsQuery);
    $pendingBookings = $pendingBookingsStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // إجمالي الإيرادات
    $revenueQuery = "SELECT SUM(total_amount) as total FROM bookings WHERE status = 'confirmed'";
    $revenueStmt = $db->query($revenueQuery);
    $totalRevenue = $revenueStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // آخر الحجوزات
    $recentBookingsQuery = "SELECT b.*, u.name as user_name, s.name as stadium_name
                           FROM bookings b
                           JOIN users u ON b.user_id = u.id
                           JOIN stadiums s ON b.stadium_id = s.id
                           ORDER BY b.created_at DESC LIMIT 5";
    $recentBookingsStmt = $db->query($recentBookingsQuery);
    $recentBookings = $recentBookingsStmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $totalBookings = $activeBookings = $pendingBookings = $totalRevenue = 0;
    $recentBookings = [];
}

include 'includes/header.php';
?>
            <!-- محتوى لوحة التحكم -->
            <div class="page-header">
              <h3 class="page-title">لوحة تحكم نظام الملاعب</h3>
              <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                  <li class="breadcrumb-item"><a href="#">الرئيسية</a></li>
                  <li class="breadcrumb-item active" aria-current="page">لوحة التحكم</li>
                </ol>
              </nav>
            </div>
            
            <!-- بطاقات الإحصائيات -->
            <div class="row">
              <div class="col-md-3 stretch-card grid-margin">
                <div class="card bg-gradient-primary card-img-holder text-white">
                  <div class="card-body">
                    <img src="assets/images/dashboard/circle.svg" class="card-img-absolute" alt="circle-image" />
                    <h4 class="font-weight-normal mb-3">إجمالي الحجوزات
                      <i class="mdi mdi-calendar-multiple mdi-24px float-start"></i>
                    </h4>
                    <h2 class="mb-5" id="total-bookings"><?php echo $totalBookings; ?></h2>
                    <h6 class="card-text">جميع الحجوزات</h6>
                  </div>
                </div>
              </div>
              
              <div class="col-md-3 stretch-card grid-margin">
                <div class="card bg-gradient-success card-img-holder text-white">
                  <div class="card-body">
                    <img src="assets/images/dashboard/circle.svg" class="card-img-absolute" alt="circle-image" />
                    <h4 class="font-weight-normal mb-3">الحجوزات النشطة
                      <i class="mdi mdi-check-circle mdi-24px float-start"></i>
                    </h4>
                    <h2 class="mb-5" id="active-bookings"><?php echo $activeBookings; ?></h2>
                    <h6 class="card-text">حجوزات مؤكدة</h6>
                  </div>
                </div>
              </div>
              
              <div class="col-md-3 stretch-card grid-margin">
                <div class="card bg-gradient-warning card-img-holder text-white">
                  <div class="card-body">
                    <img src="assets/images/dashboard/circle.svg" class="card-img-absolute" alt="circle-image" />
                    <h4 class="font-weight-normal mb-3">في انتظار المراجعة
                      <i class="mdi mdi-clock mdi-24px float-start"></i>
                    </h4>
                    <h2 class="mb-5" id="pending-bookings"><?php echo $pendingBookings; ?></h2>
                    <h6 class="card-text">حجوزات تنتظر الموافقة</h6>
                  </div>
                </div>
              </div>
              
              <div class="col-md-3 stretch-card grid-margin">
                <div class="card bg-gradient-info card-img-holder text-white">
                  <div class="card-body">
                    <img src="assets/images/dashboard/circle.svg" class="card-img-absolute" alt="circle-image" />
                    <h4 class="font-weight-normal mb-3">إجمالي الإيرادات
                      <i class="mdi mdi-currency-usd mdi-24px float-start"></i>
                    </h4>
                    <h2 class="mb-5" id="total-revenue"><?php echo HelperFunctions::formatPrice($totalRevenue); ?> ر.ع</h2>
                    <h6 class="card-text">إجمالي الدخل</h6>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- محتوى إضافي حسب الحاجة -->
            <div class="row">
              <div class="col-12 grid-margin">
                <div class="card">
                  <div class="card-body">
                    <h4 class="card-title">آخر الحجوزات</h4>
                    <div class="table-responsive">
                      <table class="table">
                        <thead>
                          <tr>
                            <th>اسم العميل</th>
                            <th>الملعب</th>
                            <th>التاريخ والوقت</th>
                            <th>المبلغ</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                          </tr>
                        </thead>
                        <tbody id="recent-bookings">
                          <?php if (!empty($recentBookings)): ?>
                            <?php foreach ($recentBookings as $booking): ?>
                              <tr>
                                <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                                <td><?php echo htmlspecialchars($booking['stadium_name']); ?></td>
                                <td><?php echo htmlspecialchars($booking['booking_date'] . ' ' . $booking['start_time']); ?></td>
                                <td><?php echo HelperFunctions::formatPrice($booking['total_amount']); ?> ر.ع</td>
                                <td>
                                  <span class="badge bg-<?php echo $booking['status'] == 'confirmed' ? 'success' : ($booking['status'] == 'pending' ? 'warning' : 'danger'); ?>">
                                    <?php echo $booking['status'] == 'confirmed' ? 'مؤكد' : ($booking['status'] == 'pending' ? 'في الانتظار' : 'ملغي'); ?>
                                  </span>
                                </td>
                                <td>
                                  <a href="bookings.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-outline-primary">عرض</a>
                                </td>
                              </tr>
                            <?php endforeach; ?>
                          <?php else: ?>
                            <tr>
                              <td colspan="6" class="text-center">لا توجد حجوزات حديثة</td>
                            </tr>
                          <?php endif; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <!-- تذييل الصفحة -->
      
    <!-- JavaScript مخصص للنظام -->
    
        <?php include 'includes/footer.php'; ?>

  </body>
</html>