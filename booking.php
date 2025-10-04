<?php
require_once 'config/environment.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();

// التحقق من تسجيل الدخول
if (!$auth->isLoggedIn()) {
    HelperFunctions::setMessage('error', 'يجب تسجيل الدخول أولاً');
    header('Location: login.php');
    exit;
}

// التحقق من وجود معرف الملعب
if (!isset($_GET['stadium_id'])) {
    header('Location: stadiums.php');
    exit;
}

$stadiumId = $_GET['stadium_id'];

try {
    $db = $GLOBALS['db'];
    
    // جلب بيانات الملعب
    $query = "SELECT * FROM stadiums WHERE id = :id AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $stadiumId);
    $stmt->execute();
    
    $stadium = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$stadium) {
        HelperFunctions::setMessage('error', 'الملعب غير موجود');
        header('Location: stadiums.php');
        exit;
    }
    
    // جلب الخدمات
    $amenitiesQuery = "SELECT a.name_ar, a.icon 
                      FROM amenities a 
                      JOIN stadium_amenities sa ON a.id = sa.amenity_id 
                      WHERE sa.stadium_id = :stadium_id";
    $amenitiesStmt = $db->prepare($amenitiesQuery);
    $amenitiesStmt->bindParam(':stadium_id', $stadiumId);
    $amenitiesStmt->execute();
    
    $stadium['amenities'] = $amenitiesStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "حدث خطأ في جلب البيانات";
}

// توليد توكن CSRF للصفحة
$csrf_token = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حجز ملعب - نظام الملاعب</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Header -->
    <?php include 'includes/header.php'; ?>

    <!-- Booking Process -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <!-- خطوات الحجز -->
                    <div class="booking-steps mb-5 d-flex justify-content-between align-items-center">
                        <div class="step active" id="progress-step-1">
                            <div class="step-number">1</div>
                            <div class="step-label">اختيار التاريخ والوقت</div>
                        </div>
                        <div class="step" id="progress-step-2">
                            <div class="step-number">2</div>
                            <div class="step-label">تأكيد الحجز</div>
                        </div>
                        <div class="step" id="progress-step-3">
                            <div class="step-number">3</div>
                            <div class="step-label">الدفع</div>
                        </div>
                    </div>

                    <!-- اختيار نوع الرياضة -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">اختر نوع الرياضة</h5>
                        </div>
                        <div class="card-body">
                            <div class="sport-selection text-center">
                                <?php if ($stadium['sport_type'] === 'both' || $stadium['sport_type'] === 'football'): ?>
                                <button class="btn btn-outline-primary sport-btn active" data-sport="football">
                                    <i class="fas fa-futbol me-2"></i>كرة القدم
                                </button>
                                <?php endif; ?>
                                
                                <?php if ($stadium['sport_type'] === 'both' || $stadium['sport_type'] === 'padel'): ?>
                                <button class="btn btn-outline-primary sport-btn" data-sport="padel">
                                    <i class="fas fa-table-tennis me-2"></i>بادل
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- التقويم -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">اختر التاريخ</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="booking_date" class="form-label">التاريخ</label>
                                <input type="date" class="form-control" id="booking_date" min="<?php echo date('Y-m-d'); ?>" required>
                                <div id="selected_day" class="mt-2 text-muted"></div>
                            </div>
                        </div>
                    </div>

                    <!-- الأوقات المتاحة -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">اختر الوقت وعدد الساعات</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="start_time" class="form-label">وقت البداية</label>
                                    <select class="form-select" id="start_time" required>
                                        <option value="">اختر الوقت</option>
                                    </select>
                                    <div id="time-loading" class="d-none">جاري التحميل...</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="duration" class="form-label">عدد الساعات</label>
                                    <select class="form-select" id="duration" required>
                                        <option value="1">1 ساعة</option>
                                        <option value="2">2 ساعات</option>
                                        <option value="3">3 ساعات</option>
                                        <option value="4">4 ساعات</option>
                                    </select>
                                </div>
                            </div>
                            <div id="end_time_display" class="mt-2 text-muted"></div>
                        </div>
                    </div>

                    <div id="step-2" class="wizard-step d-none">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">تأكيد الحجز</h5>
                            </div>
                            <div class="card-body">
                                <div id="booking-confirmation-summary" class="mb-3">
                                    <!-- سيتم ملؤه بملخص الحجز -->
                                </div>
                                <div class="d-flex justify-content-between mt-4">
                                    <button class="btn btn-secondary" onclick="prevStep()">السابق</button>
                                    <button class="btn btn-primary" onclick="nextStep()">تأكيد الحجز</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="step-3" class="wizard-step d-none">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">الدفع</h5>
                            </div>
                            <div class="card-body">
                                <div id="payment-instructions" class="alert alert-warning">
                                    <h6>تعليمات الدفع:</h6>
                                    <p>سيتم إرسال تفاصيل الحجز إلى بريدك الإلكتروني مع معلومات التحويل البنكي</p>
                                    <p><strong>رقم الحساب:</strong> SA1234567890123456789012</p>
                                    <p><strong>اسم المستفيد:</strong> نظام حجوزات الملاعب</p>
                                </div>
                                <div class="d-flex justify-content-between mt-4">
                                    <button class="btn btn-secondary" onclick="prevStep()">السابق</button>
                                    <button class="btn btn-success" onclick="document.getElementById('booking-form').submit()">إنهاء</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ملخص الحجز -->
                <div class="col-lg-4">
                    <div class="card sticky-top" style="top: 20px;">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">ملخص الحجز</h5>
                        </div>
                        <div class="card-body">
                            <!-- معلومات الملعب -->
                            <div class="stadium-summary mb-4">
                                <h6>معلومات الملعب</h6>
                                <div class="d-flex align-items-center mb-2">
                                    <?php
                                    $images = $stadium['images'] ? json_decode($stadium['images'], true) : [];
                                    $mainImage = !empty($images) ? $images[0] : 'assets/images/default-stadium.jpg';
                                    ?>
                                    <img src="<?php echo $mainImage; ?>" alt="<?php echo $stadium['name_ar']; ?>" 
                                         class="rounded me-3" style="width: 60px; height: 60px; object-fit: cover;">
                                    <div>
                                        <strong><?php echo $stadium['name_ar']; ?></strong>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i><?php echo $stadium['location_ar']; ?>
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <!-- تفاصيل الحجز -->
                            <div id="booking-summary" class="alert alert-info" style="display: none;">
                                <h6>تفاصيل الحجز:</h6>
                                <div id="selected-details">
                                    <!-- سيتم ملؤه بالبيانات -->
                                </div>
                            </div>

                            <!-- نموذج الحجز -->
                            <form id="booking-form" style="display: none;">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="stadium_id" value="<?php echo (int)$stadiumId; ?>">

                                <div class="mb-3">
                                    <label class="form-label">ملاحظات إضافية (اختياري)</label>
                                    <textarea class="form-control" name="customer_notes" rows="3" placeholder="أي ملاحظات أو متطلبات خاصة..."></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="payment_receipt" class="form-label">إرفاق إيصال الدفع (اختياري)</label>
                                    <input type="file" class="form-control" id="payment_receipt" name="payment_receipt" accept="image/*,application/pdf">
                                </div>

                                <button type="submit" class="btn btn-success w-100 py-2">
                                    <i class="fas fa-check me-2"></i>تأكيد الحجز
                                </button>
                            </form>

                            <!-- معلومات الدفع -->
                            <div id="payment-info" class="mt-3" style="display: none;">
                                <div class="alert alert-warning">
                                    <h6>تعليمات الدفع:</h6>
                                    <p>سيتم إرسال تفاصيل الحجز إلى بريدك الإلكتروني مع معلومات التحويل البنكي</p>
                                    <p><strong>رقم الحساب:</strong> SA1234567890123456789012</p>
                                    <p><strong>اسم المستفيد:</strong> نظام حجوزات الملاعب</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/booking.js"></script>
    <script>
        const stadiumData = <?php echo json_encode($stadium); ?>;
        
        // تهيئة نظام الحجز
        document.addEventListener('DOMContentLoaded', function() {
            initBookingWizard(stadiumData);
        });
    </script>
</body>
</html>