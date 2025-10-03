<?php
require_once 'config/environment.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();

// التحقق من تسجيل الدخول
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

try {
    $db = $GLOBALS['db'];
    $userId = $_SESSION['user_id'];
    
    // جلب حجوزات المستخدم
    $query = "SELECT b.*, s.name_ar as stadium_name, s.location_ar, s.images 
              FROM bookings b 
              JOIN stadiums s ON b.stadium_id = s.id 
              WHERE b.user_id = :user_id 
              ORDER BY b.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "حدث خطأ في جلب البيانات";
}

// معالجة إلغاء الحجز
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $bookingId = $_POST['booking_id'];
    $cancellationReason = sanitize($_POST['cancellation_reason']);
    
    try {
        $query = "UPDATE bookings SET status = 'cancelled', cancellation_reason = :reason WHERE id = :id AND user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':reason', $cancellationReason);
        $stmt->bindParam(':id', $bookingId);
        $stmt->bindParam(':user_id', $userId);
        
        if ($stmt->execute()) {
            HelperFunctions::setMessage('success', 'تم إلغاء الحجز بنجاح');
            header('Location: my-bookings.php');
            exit;
        }
    } catch(PDOException $e) {
        $error = "حدث خطأ في إلغاء الحجز";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حجوزاتي - نظام الملاعب</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Header -->
    <?php include 'includes/header.php'; ?>

    <!-- My Bookings Section -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="h3">حجوزاتي</h1>
                        <a href="stadiums.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>حجز جديد
                        </a>
                    </div>

                    <?php echo HelperFunctions::showMessage(); ?>

                    <!-- فلترة الحجوزات -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <select class="form-select" id="statusFilter">
                                        <option value="all">جميع الحالات</option>
                                        <option value="pending">قيد الانتظار</option>
                                        <option value="confirmed">مؤكدة</option>
                                        <option value="cancelled">ملغية</option>
                                        <option value="completed">مكتملة</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <input type="text" class="form-control" id="searchBookings" placeholder="ابحث في الحجوزات...">
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-outline-secondary w-100" onclick="resetFilters()">
                                        <i class="fas fa-redo me-2"></i>إعادة تعيين
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- قائمة الحجوزات -->
                    <div class="row" id="bookingsList">
                        <?php if (empty($bookings)): ?>
                            <div class="col-12 text-center py-5">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h4 class="text-muted">لا توجد حجوزات</h4>
                                <p class="text-muted">يمكنك حجز ملعب من خلال الضغط على زر "حجز جديد"</p>
                                <a href="stadiums.php" class="btn btn-primary mt-3">استعرض الملاعب</a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($bookings as $booking): ?>
                            <div class="col-12 mb-4 booking-item" data-status="<?php echo $booking['status']; ?>">
                                <div class="card shadow-sm">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-2">
                                                <?php
                                                $images = $booking['images'] ? json_decode($booking['images'], true) : [];
                                                $mainImage = !empty($images) ? $images[0] : 'assets/images/default-stadium.jpg';
                                                ?>
                                                <img src="<?php echo $mainImage; ?>" class="img-fluid rounded" 
                                                     alt="<?php echo $booking['stadium_name']; ?>" style="height: 80px; object-fit: cover;">
                                            </div>
                                            <div class="col-md-6">
                                                <h5 class="card-title"><?php echo $booking['stadium_name']; ?></h5>
                                                <p class="card-text text-muted mb-1">
                                                    <i class="fas fa-map-marker-alt me-2"></i><?php echo $booking['location_ar']; ?>
                                                </p>
                                                <p class="card-text mb-1">
                                                    <strong>التاريخ:</strong> 
                                                    <?php echo $booking['booking_date']; ?>
                                                    (<?php echo $booking['booking_date_hijri']; ?>)
                                                </p>
                                                <p class="card-text mb-1">
                                                    <strong>الوقت:</strong> 
                                                    <?php echo $booking['start_time']; ?> - <?php echo $booking['end_time']; ?>
                                                </p>
                                                <p class="card-text mb-0">
                                                    <strong>نوع الرياضة:</strong> 
                                                    <?php echo $booking['sport_type'] == 'football' ? 'كرة القدم' : 'بادل'; ?>
                                                </p>
                                            </div>
                                            <div class="col-md-2 text-center">
                                                <div class="booking-amount mb-2">
                                                    <strong class="h5 text-primary"><?php echo HelperFunctions::formatPrice($booking['total_amount']); ?></strong>
                                                </div>
                                                <div class="booking-status">
                                                    <?php
                                                    $statusConfig = [
                                                        'pending' => ['class' => 'warning', 'text' => 'قيد الانتظار'],
                                                        'confirmed' => ['class' => 'success', 'text' => 'مؤكد'],
                                                        'cancelled' => ['class' => 'danger', 'text' => 'ملغي'],
                                                        'completed' => ['class' => 'info', 'text' => 'مكتمل'],
                                                        'rejected' => ['class' => 'secondary', 'text' => 'مرفوض']
                                                    ];
                                                    $status = $statusConfig[$booking['status']];
                                                    ?>
                                                    <span class="badge bg-<?php echo $status['class']; ?>">
                                                        <?php echo $status['text']; ?>
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="d-grid gap-2">
                                                    <?php if ($booking['status'] == 'pending'): ?>
                                                    <button class="btn btn-sm btn-danger" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#cancelModal"
                                                            data-booking-id="<?php echo $booking['id']; ?>">
                                                        <i class="fas fa-times me-1"></i>إلغاء
                                                    </button>
                                                    <?php endif; ?>
                                                    
                                                    <button class="btn btn-sm btn-outline-primary view-booking-details"
                                                            data-booking-id="<?php echo $booking['id']; ?>">
                                                        <i class="fas fa-eye me-1"></i>تفاصيل
                                                    </button>
                                                    
                                                    <?php if ($booking['status'] == 'confirmed' && strtotime($booking['booking_date']) > time()): ?>
                                                    <a href="booking.php?stadium_id=<?php echo $booking['stadium_id']; ?>" 
                                                       class="btn btn-sm btn-outline-success">
                                                        <i class="fas fa-redo me-1"></i>إعادة حجز
                                                    </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer text-muted">
                                        <small>
                                            <i class="fas fa-clock me-1"></i>
                                            تم الحجز في: <?php echo date('Y-m-d H:i', strtotime($booking['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Cancel Booking Modal -->
    <div class="modal fade" id="cancelModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إلغاء الحجز</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="booking_id" id="cancelBookingId">
                        <div class="mb-3">
                            <label class="form-label">سبب الإلغاء</label>
                            <textarea class="form-control" name="cancellation_reason" rows="3" required 
                                      placeholder="يرجى ذكر سبب إلغاء الحجز..."></textarea>
                        </div>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            ملاحظة: لا يمكن التراجع عن عملية الإلغاء بعد تأكيدها.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">تراجع</button>
                        <button type="submit" name="cancel_booking" class="btn btn-danger">تأكيد الإلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Booking Details Modal -->
    <div class="modal fade" id="bookingDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تفاصيل الحجز</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="bookingDetailsContent">
                    <!-- سيتم ملؤه بالبيانات -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // فلترة الحجوزات
        document.addEventListener('DOMContentLoaded', function() {
            const statusFilter = document.getElementById('statusFilter');
            const searchInput = document.getElementById('searchBookings');
            const bookingItems = document.querySelectorAll('.booking-item');
            
            function filterBookings() {
                const statusValue = statusFilter.value;
                const searchValue = searchInput.value.toLowerCase();
                
                let visibleCount = 0;
                
                bookingItems.forEach(item => {
                    const status = item.dataset.status;
                    const text = item.textContent.toLowerCase();
                    
                    const statusMatch = statusValue === 'all' || status === statusValue;
                    const searchMatch = text.includes(searchValue);
                    
                    if (statusMatch && searchMatch) {
                        item.style.display = 'block';
                        visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                });
            }
            
            statusFilter.addEventListener('change', filterBookings);
            searchInput.addEventListener('input', filterBookings);
            
            // إعداد زر الإلغاء
            const cancelModal = document.getElementById('cancelModal');
            cancelModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const bookingId = button.getAttribute('data-booking-id');
                document.getElementById('cancelBookingId').value = bookingId;
            });
            
            // عرض تفاصيل الحجز
            document.querySelectorAll('.view-booking-details').forEach(button => {
                button.addEventListener('click', function() {
                    const bookingId = this.getAttribute('data-booking-id');
                    viewBookingDetails(bookingId);
                });
            });
        });
        
        function resetFilters() {
            document.getElementById('statusFilter').value = 'all';
            document.getElementById('searchBookings').value = '';
            document.querySelectorAll('.booking-item').forEach(item => {
                item.style.display = 'block';
            });
        }
        
        async function viewBookingDetails(bookingId) {
            try {
                const response = await fetch(`api/booking_details.php?id=${bookingId}`);
                const booking = await response.json();
                
                if (booking.error) {
                    alert(booking.error);
                    return;
                }
                
                const modalContent = document.getElementById('bookingDetailsContent');
                modalContent.innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6>معلومات الحجز:</h6>
                            <p><strong>رقم الحجز:</strong> #${booking.id}</p>
                            <p><strong>حالة الحجز:</strong>
                                <span class="badge bg-${booking.status === 'confirmed' ? 'success' :
                                                         booking.status === 'pending' ? 'warning' :
                                                         booking.status === 'cancelled' ? 'danger' : 'info'}">
                                    ${booking.status === 'confirmed' ? 'مؤكد' :
                                      booking.status === 'pending' ? 'قيد الانتظار' :
                                      booking.status === 'cancelled' ? 'ملغي' : 'مكتمل'}
                                </span>
                            </p>
                            <p><strong>التاريخ:</strong> ${booking.booking_date} (${booking.booking_date_hijri})</p>
                            <p><strong>الوقت:</strong> ${booking.start_time} - ${booking.end_time}</p>
                            <p><strong>المدة:</strong> ${booking.duration} ساعة</p>
                            <p><strong>المبلغ:</strong> ${booking.total_amount} ر.ع</p>
                        </div>
                        <div class="col-md-6">
                            <h6>معلومات الملعب:</h6>
                            <p><strong>اسم الملعب:</strong> ${booking.stadium_name}</p>
                            <p><strong>الموقع:</strong> ${booking.location_ar}</p>
                            <p><strong>نوع الرياضة:</strong> ${booking.sport_type === 'football' ? 'كرة القدم' : 'بادل'}</p>
                        </div>
                    </div>
                    ${booking.payment_method ? `
                    <div class="mt-3">
                        <h6>معلومات الدفع:</h6>
                        <p><strong>طريقة الدفع:</strong> ${booking.payment_method}</p>
                        ${booking.payment_proof ? `
                        <p><strong>إيصال الدفع:</strong></p>
                        <img src="${booking.payment_proof}" alt="إيصال الدفع" class="img-fluid" style="max-width: 300px;">
                        ` : ''}
                    </div>
                    ` : ''}
                    ${booking.customer_notes ? `
                    <div class="mt-3">
                        <h6>ملاحظاتك:</h6>
                        <p>${booking.customer_notes}</p>
                    </div>
                    ` : ''}
                    ${booking.admin_notes ? `
                    <div class="mt-3">
                        <h6>ملاحظات الإدارة:</h6>
                        <p>${booking.admin_notes}</p>
                    </div>
                    ` : ''}
                    ${booking.cancellation_reason ? `
                    <div class="mt-3">
                        <h6>سبب الإلغاء:</h6>
                        <p>${booking.cancellation_reason}</p>
                    </div>
                    ` : ''}
                `;
                
                const modal = new bootstrap.Modal(document.getElementById('bookingDetailsModal'));
                modal.show();
                
            } catch (error) {
                console.error('Error loading booking details:', error);
                alert('حدث خطأ في تحميل البيانات');
            }
        }
    </script>
</body>
</html>