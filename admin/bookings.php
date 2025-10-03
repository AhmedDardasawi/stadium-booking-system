<?php
require_once '../config/environment.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';


$auth = new Auth();

// التحقق من صلاحيات المدير
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: login.php');
    exit;
}

// معالجة تغيير حالة الحجز
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $booking_id = $_POST['booking_id'];
    $action = $_POST['action'];
    
    try {
        $db = $GLOBALS['db'];
        
        switch ($action) {
            case 'confirm':
                $stmt = $db->prepare("UPDATE bookings SET status = 'confirmed', payment_status = 'verified' WHERE id = ?");
                break;
            case 'cancel':
                $stmt = $db->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
                break;
            case 'reject_payment':
                $stmt = $db->prepare("UPDATE bookings SET payment_status = 'rejected', admin_notes = ? WHERE id = ?");
                $stmt->execute([$_POST['rejection_reason'] ?? '', $booking_id]);
                break;
        }
        
        if ($action !== 'reject_payment') {
            $stmt->execute([$booking_id]);
        }
        
        $_SESSION['success'] = 'تم تحديث حالة الحجز بنجاح';
        header('Location: bookings.php');
        exit;
        
    } catch(PDOException $e) {
        $_SESSION['error'] = 'حدث خطأ أثناء تحديث الحجز';
    }
}

// جلب الحجوزات
try {
    $db = $GLOBALS['db'];
    $bookings = $db->query("
        SELECT b.*, u.name as customer_name, u.phone, u.email, s.name_ar as stadium_name, s.name_en as stadium_name_en
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        JOIN stadiums s ON b.stadium_id = s.id 
        ORDER BY b.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $bookings = [];
    $error = "حدث خطأ في جلب البيانات";
}

// دالة لتنسيق التاريخ بشكل جميل
function formatArabicDate($date) {
    $months = [
        'January' => 'يناير',
        'February' => 'فبراير',
        'March' => 'مارس',
        'April' => 'أبريل',
        'May' => 'مايو',
        'June' => 'يونيو',
        'July' => 'يوليو',
        'August' => 'أغسطس',
        'September' => 'سبتمبر',
        'October' => 'أكتوبر',
        'November' => 'نوفمبر',
        'December' => 'ديسمبر'
    ];
    
    $english_date = date('l d F Y', strtotime($date));
    $arabic_date = str_replace(
        array_keys($months),
        array_values($months),
        $english_date
    );
    
    // تحويل الأرقام الإنجليزية إلى عربية
    $arabic_date = strtr($arabic_date, '0123456789', '٠١٢٣٤٥٦٧٨٩');
    
    return $arabic_date;
}

// دالة لتنسيق الوقت بشكل جميل
function formatArabicTime($time) {
    return date('g:i A', strtotime($time));
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الحجوزات - لوحة التحكم</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .booking-card {
            transition: transform 0.2s ease-in-out;
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .booking-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        .date-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 10px;
            font-size: 0.9em;
        }
        .time-slot {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 10px 15px;
            text-align: center;
            font-family: 'Courier New', monospace;
            font-weight: bold;
        }
        .payment-proof-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .payment-proof-img:hover {
            transform: scale(1.1);
        }
        .status-badge {
            font-size: 0.8em;
            padding: 6px 12px;
            border-radius: 20px;
        }
        .customer-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2em;
        }
        .action-buttons .btn {
            margin-left: 5px;
            margin-bottom: 5px;
        }
        .booking-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 10px;
        }
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e9ecef;
        }
        .detail-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        .modal-image {
            max-width: 100%;
            border-radius: 10px;
        }
        .calendar-icon {
            color: #667eea;
            margin-left: 5px;
        }
        .clock-icon {
            color: #28a745;
            margin-left: 5px;
        }
    </style>
</head>
<body>
<?php include 'includes/header.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <div class="col-md-9 ml-sm-auto col-lg-10 px-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="bi bi-calendar-check"></i>
                        إدارة الحجوزات
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary">تصدير</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary">طباعة</button>
                        </div>
                    </div>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- بطاقات الحجوزات -->
                <div class="row">
                    <?php foreach ($bookings as $booking): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="card booking-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <div class="customer-avatar">
                                        <?php echo mb_substr($booking['customer_name'], 0, 1); ?>
                                    </div>
                                    <div class="me-3">
                                        <h6 class="mb-0"><?php echo htmlspecialchars($booking['customer_name']); ?></h6>
                                        <small class="text-muted"><?php echo htmlspecialchars($booking['phone']); ?></small>
                                    </div>
                                </div>
                                <span class="badge bg-<?php 
                                    echo $booking['status'] == 'confirmed' ? 'success' : 
                                         ($booking['status'] == 'pending' ? 'warning' : 
                                         ($booking['status'] == 'completed' ? 'info' : 'danger')); 
                                ?> status-badge">
                                    <?php 
                                    $statusText = [
                                        'pending' => 'قيد الانتظار',
                                        'confirmed' => 'مؤكد',
                                        'cancelled' => 'ملغي',
                                        'completed' => 'مكتمل',
                                        'rejected' => 'مرفوض'
                                    ];
                                    echo $statusText[$booking['status']];
                                    ?>
                                </span>
                            </div>
                            
                            <div class="card-body">
                                <h6 class="card-title text-primary">
                                    <i class="bi bi-geo-alt"></i>
                                    <?php echo htmlspecialchars($booking['stadium_name']); ?>
                                </h6>
                                
                                <div class="booking-details">
                                    <div class="detail-item">
                                        <span>
                                            <i class="bi bi-calendar-date calendar-icon"></i>
                                            التاريخ
                                        </span>
                                        <strong><?php echo formatArabicDate($booking['booking_date']); ?></strong>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <span>
                                            <i class="bi bi-clock clock-icon"></i>
                                            الوقت
                                        </span>
                                        <div class="time-slot">
                                            <?php echo formatArabicTime($booking['start_time']); ?> 
                                            <i class="bi bi-arrow-right"></i> 
                                            <?php echo formatArabicTime($booking['end_time']); ?>
                                        </div>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <span>المدة</span>
                                        <strong><?php echo $booking['duration']; ?> ساعة</strong>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <span>المبلغ</span>
                                        <strong class="text-success"><?php echo number_format($booking['total_amount'], 2); ?> ر.ع</strong>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <span>طريقة الدفع</span>
                                        <span class="badge bg-secondary">
                                            <?php 
                                            $paymentMethods = [
                                                'bank_transfer' => 'تحويل بنكي',
                                                'credit_card' => 'بطاقة ائتمان',
                                                'apple_pay' => 'Apple Pay'
                                            ];
                                            echo $paymentMethods[$booking['payment_method']];
                                            ?>
                                        </span>
                                    </div>
                                    
                                    <?php if ($booking['payment_proof']): ?>
                                    <div class="detail-item">
                                        <span>إيصال الدفع</span>
                                        <img src="../assets/uploads/payments/<?php echo $booking['payment_proof']; ?>" 
                                             alt="إيصال الدفع" 
                                             class="payment-proof-img"
                                             data-bs-toggle="modal" 
                                             data-bs-target="#receiptModal"
                                             data-receipt-image="../assets/uploads/payments/<?php echo $booking['payment_proof']; ?>"
                                             data-customer-name="<?php echo htmlspecialchars($booking['customer_name']); ?>"
                                             data-booking-date="<?php echo formatArabicDate($booking['booking_date']); ?>">
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($booking['customer_notes']): ?>
                                    <div class="detail-item">
                                        <span>ملاحظات العميل</span>
                                        <small class="text-muted"><?php echo htmlspecialchars($booking['customer_notes']); ?></small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="action-buttons mt-3 d-flex flex-wrap">
                                    <button class="btn btn-sm btn-outline-success" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#confirmModal"
                                            data-booking-id="<?php echo $booking['id']; ?>"
                                            data-customer-name="<?php echo htmlspecialchars($booking['customer_name']); ?>">
                                        <i class="bi bi-check-lg"></i> تأكيد
                                    </button>
                                    
                                    <button class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#cancelModal"
                                            data-booking-id="<?php echo $booking['id']; ?>"
                                            data-customer-name="<?php echo htmlspecialchars($booking['customer_name']); ?>">
                                        <i class="bi bi-x-lg"></i> إلغاء
                                    </button>
                                    
                                    <?php if ($booking['payment_method'] === 'bank_transfer' && $booking['payment_proof']): ?>
                                    <button class="btn btn-sm btn-outline-warning"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#rejectPaymentModal"
                                            data-booking-id="<?php echo $booking['id']; ?>"
                                            data-customer-name="<?php echo htmlspecialchars($booking['customer_name']); ?>">
                                        <i class="bi bi-credit-card"></i> رفض الإيصال
                                    </button>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-sm btn-outline-info"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#detailsModal"
                                            data-booking-details='<?php echo json_encode($booking); ?>'>
                                        <i class="bi bi-info-circle"></i> التفاصيل
                                    </button>
                                </div>
                            </div>
                            
                            <div class="card-footer text-muted">
                                <small>
                                    <i class="bi bi-clock-history"></i>
                                    تم الإنشاء: <?php echo date('Y-m-d H:i', strtotime($booking['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- إذا لم توجد حجوزات -->
                <?php if (empty($bookings)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-calendar-x" style="font-size: 4rem; color: #6c757d;"></i>
                    <h4 class="text-muted mt-3">لا توجد حجوزات حالياً</h4>
                    <p class="text-muted">سيظهر هنا جميع حجوزات العملاء عند توفرها</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal لعرض صورة الإيصال -->
    <div class="modal fade" id="receiptModal" tabindex="-1" aria-labelledby="receiptModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="receiptModalLabel">
                        <i class="bi bi-receipt"></i>
                        إيصال الدفع
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalReceiptImage" src="" alt="إيصال الدفع" class="modal-image img-fluid">
                    <div class="mt-3">
                        <h6 id="receiptCustomerName" class="text-primary"></h6>
                        <p id="receiptBookingDate" class="text-muted"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                    <a id="downloadReceipt" href="#" class="btn btn-primary" download>
                        <i class="bi bi-download"></i> تحميل الصورة
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal لتأكيد الحجز -->
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="confirmModalLabel">تأكيد الحجز</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>هل أنت متأكد من تأكيد حجز العميل <strong id="confirmCustomerName"></strong>؟</p>
                        <input type="hidden" name="booking_id" id="confirmBookingId">
                        <input type="hidden" name="action" value="confirm">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-success">تأكيد الحجز</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal لإلغاء الحجز -->
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="cancelModalLabel">إلغاء الحجز</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>هل أنت متأكد من إلغاء حجز العميل <strong id="cancelCustomerName"></strong>؟</p>
                        <input type="hidden" name="booking_id" id="cancelBookingId">
                        <input type="hidden" name="action" value="cancel">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-danger">إلغاء الحجز</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal لرفض الإيصال -->
    <div class="modal fade" id="rejectPaymentModal" tabindex="-1" aria-labelledby="rejectPaymentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="rejectPaymentModalLabel">رفض إيصال الدفع</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>هل أنت متأكد من رفض إيصال الدفع لحجز العميل <strong id="rejectCustomerName"></strong>؟</p>
                        <div class="mb-3">
                            <label for="rejectionReason" class="form-label">سبب الرفض</label>
                            <textarea class="form-control" id="rejectionReason" name="rejection_reason" rows="3" placeholder="يرجى توضيح سبب رفض الإيصال..." required></textarea>
                        </div>
                        <input type="hidden" name="booking_id" id="rejectBookingId">
                        <input type="hidden" name="action" value="reject_payment">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-warning">رفض الإيصال</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal لعرض تفاصيل الحجز -->
    <div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detailsModalLabel">
                        <i class="bi bi-info-circle"></i>
                        تفاصيل الحجز
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">معلومات العميل</h6>
                            <div class="mb-2"><strong>الاسم:</strong> <span id="detailsCustomerName"></span></div>
                            <div class="mb-2"><strong>الهاتف:</strong> <span id="detailsCustomerPhone"></span></div>
                            <div class="mb-2"><strong>البريد الإلكتروني:</strong> <span id="detailsCustomerEmail"></span></div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">معلومات الحجز</h6>
                            <div class="mb-2"><strong>رقم الحجز:</strong> <span id="detailsBookingId"></span></div>
                            <div class="mb-2"><strong>الملعب:</strong> <span id="detailsStadiumName"></span></div>
                            <div class="mb-2"><strong>التاريخ:</strong> <span id="detailsBookingDate"></span></div>
                            <div class="mb-2"><strong>الوقت:</strong> <span id="detailsTimeSlot"></span></div>
                            <div class="mb-2"><strong>المدة:</strong> <span id="detailsDuration"></span></div>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">معلومات الدفع</h6>
                            <div class="mb-2"><strong>المبلغ:</strong> <span id="detailsAmount"></span></div>
                            <div class="mb-2"><strong>طريقة الدفع:</strong> <span id="detailsPaymentMethod"></span></div>
                            <div class="mb-2"><strong>حالة الدفع:</strong> <span id="detailsPaymentStatus"></span></div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">حالة الحجز</h6>
                            <div class="mb-2"><strong>الحالة:</strong> <span id="detailsStatus"></span></div>
                            <div class="mb-2"><strong>تاريخ الإنشاء:</strong> <span id="detailsCreatedAt"></span></div>
                            <div class="mb-2"><strong>تاريخ التحديث:</strong> <span id="detailsUpdatedAt"></span></div>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-12">
                            <h6 class="text-primary mb-3">ملاحظات</h6>
                            <div class="mb-2"><strong>ملاحظات العميل:</strong> <span id="detailsCustomerNotes"></span></div>
                            <div class="mb-2"><strong>ملاحظات المدير:</strong> <span id="detailsAdminNotes"></span></div>
                        </div>
                    </div>
                    <div id="detailsPaymentProof" class="mt-3" style="display: none;">
                        <h6 class="text-primary mb-3">إيصال الدفع</h6>
                        <img id="detailsReceiptImage" src="" alt="إيصال الدفع" class="img-fluid rounded">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // معالجة عرض صورة الإيصال
        const receiptModal = document.getElementById('receiptModal');
        receiptModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const receiptImage = button.getAttribute('data-receipt-image');
            const customerName = button.getAttribute('data-customer-name');
            const bookingDate = button.getAttribute('data-booking-date');
            
            const modalImage = document.getElementById('modalReceiptImage');
            const receiptCustomerName = document.getElementById('receiptCustomerName');
            const receiptBookingDate = document.getElementById('receiptBookingDate');
            const downloadLink = document.getElementById('downloadReceipt');
            
            modalImage.src = receiptImage;
            receiptCustomerName.textContent = 'العميل: ' + customerName;
            receiptBookingDate.textContent = 'تاريخ الحجز: ' + bookingDate;
            downloadLink.href = receiptImage;
        });

        // معالجة تأكيد الحجز
        const confirmModal = document.getElementById('confirmModal');
        confirmModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const bookingId = button.getAttribute('data-booking-id');
            const customerName = button.getAttribute('data-customer-name');
            
            document.getElementById('confirmBookingId').value = bookingId;
            document.getElementById('confirmCustomerName').textContent = customerName;
        });

        // معالجة إلغاء الحجز
        const cancelModal = document.getElementById('cancelModal');
        cancelModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const bookingId = button.getAttribute('data-booking-id');
            const customerName = button.getAttribute('data-customer-name');
            
            document.getElementById('cancelBookingId').value = bookingId;
            document.getElementById('cancelCustomerName').textContent = customerName;
        });

        // معالجة رفض الإيصال
        const rejectPaymentModal = document.getElementById('rejectPaymentModal');
        rejectPaymentModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const bookingId = button.getAttribute('data-booking-id');
            const customerName = button.getAttribute('data-customer-name');

            document.getElementById('rejectBookingId').value = bookingId;
            document.getElementById('rejectCustomerName').textContent = customerName;
        });

        // معالجة عرض تفاصيل الحجز
        const detailsModal = document.getElementById('detailsModal');
        detailsModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const bookingDetails = JSON.parse(button.getAttribute('data-booking-details'));

            // معلومات العميل
            document.getElementById('detailsCustomerName').textContent = bookingDetails.customer_name;
            document.getElementById('detailsCustomerPhone').textContent = bookingDetails.phone;
            document.getElementById('detailsCustomerEmail').textContent = bookingDetails.email;

            // معلومات الحجز
            document.getElementById('detailsBookingId').textContent = bookingDetails.id;
            document.getElementById('detailsStadiumName').textContent = bookingDetails.stadium_name;
            document.getElementById('detailsBookingDate').textContent = bookingDetails.booking_date;
            document.getElementById('detailsTimeSlot').textContent = bookingDetails.start_time + ' - ' + bookingDetails.end_time;
            document.getElementById('detailsDuration').textContent = bookingDetails.duration + ' ساعة';

            // معلومات الدفع
            document.getElementById('detailsAmount').textContent = parseFloat(bookingDetails.total_amount).toFixed(2) + ' ر.ع';
            const paymentMethods = {
                'bank_transfer': 'تحويل بنكي',
                'credit_card': 'بطاقة ائتمان',
                'apple_pay': 'Apple Pay'
            };
            document.getElementById('detailsPaymentMethod').textContent = paymentMethods[bookingDetails.payment_method] || bookingDetails.payment_method;
            const paymentStatuses = {
                'pending': 'قيد الانتظار',
                'verified': 'موثق',
                'rejected': 'مرفوض'
            };
            document.getElementById('detailsPaymentStatus').textContent = paymentStatuses[bookingDetails.payment_status] || bookingDetails.payment_status;

            // حالة الحجز
            const statusTexts = {
                'pending': 'قيد الانتظار',
                'confirmed': 'مؤكد',
                'cancelled': 'ملغي',
                'completed': 'مكتمل',
                'rejected': 'مرفوض'
            };
            document.getElementById('detailsStatus').textContent = statusTexts[bookingDetails.status] || bookingDetails.status;
            document.getElementById('detailsCreatedAt').textContent = new Date(bookingDetails.created_at).toLocaleString('ar');
            document.getElementById('detailsUpdatedAt').textContent = bookingDetails.updated_at ? new Date(bookingDetails.updated_at).toLocaleString('ar') : 'غير محدث';

            // ملاحظات
            document.getElementById('detailsCustomerNotes').textContent = bookingDetails.customer_notes || 'لا توجد ملاحظات';
            document.getElementById('detailsAdminNotes').textContent = bookingDetails.admin_notes || 'لا توجد ملاحظات';

            // إيصال الدفع
            const paymentProofDiv = document.getElementById('detailsPaymentProof');
            const receiptImage = document.getElementById('detailsReceiptImage');
            if (bookingDetails.payment_proof) {
                receiptImage.src = '../assets/uploads/payments/' + bookingDetails.payment_proof;
                paymentProofDiv.style.display = 'block';
            } else {
                paymentProofDiv.style.display = 'none';
            }
        });
    </script>
</body>
</html>
