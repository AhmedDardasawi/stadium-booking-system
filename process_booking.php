<?php
// process_booking.php
require_once 'config/environment.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$auth = new Auth();
$db = $GLOBALS['db'] ?? null;
header('Content-Type: application/json; charset=utf-8');

if (!$db) {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>'قاعدة البيانات غير مهيأة']);
    exit;
}

if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status'=>'error','message'=>'يجب تسجيل الدخول']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status'=>'error','message'=>'الطريقة غير مسموح بها']);
    exit;
}

$csrf = $_POST['csrf_token'] ?? '';
if (!verifyCsrfToken($csrf)) {
    http_response_code(403);
    echo json_encode(['status'=>'error','message'=>'خطأ أمني (CSRF)']);
    exit;
}

// الحصول على المدخلات
$stadium_id = isset($_POST['stadium_id']) ? intval($_POST['stadium_id']) : 0;
$sport_type = $_POST['sport_type'] ?? '';
$booking_date = $_POST['booking_date'] ?? '';
$start_time = $_POST['start_time'] ?? '';
$duration = isset($_POST['duration']) ? intval($_POST['duration']) : 1;
$customer_notes = trim($_POST['customer_notes'] ?? '');

// Handle payment receipt file upload
$payment_proof_filename = null;
if (isset($_FILES['payment_receipt']) && $_FILES['payment_receipt']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/assets/uploads/payments/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $fileTmpPath = $_FILES['payment_receipt']['tmp_name'];
    $fileName = basename($_FILES['payment_receipt']['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
    if (in_array($fileExt, $allowedExts)) {
        $newFileName = uniqid('payment_', true) . '.' . $fileExt;
        $destPath = $uploadDir . $newFileName;
        if (move_uploaded_file($fileTmpPath, $destPath)) {
            $payment_proof_filename = $newFileName;
        } else {
            http_response_code(500);
            echo json_encode(['status'=>'error','message'=>'فشل في رفع ملف إيصال الدفع']);
            exit;
        }
    } else {
        http_response_code(400);
        echo json_encode(['status'=>'error','message'=>'نوع ملف إيصال الدفع غير مدعوم']);
        exit;
    }
}

// التحقق الأساسي
if ($stadium_id <= 0 || !$booking_date || !$start_time || !in_array($sport_type, ['football','padel'])) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'بيانات حجز غير صحيحة']);
    exit;
}

$dateOk = DateTime::createFromFormat('Y-m-d', $booking_date) !== false;
$timeOk = DateTime::createFromFormat('H:i', $start_time) !== false;
if (!$dateOk || !$timeOk || $duration <= 0) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'التاريخ أو الوقت أو المدة غير صحيحة']);
    exit;
}

// جلب الحد الأدنى والأقصى من الإعدادات
try {
    $stmt = $db->prepare("SELECT key_name, value_en FROM settings WHERE key_name IN ('min_booking_hours','max_booking_hours')");
    $stmt->execute();
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $minHours = intval($settings['min_booking_hours'] ?? 1);
    $maxHours = intval($settings['max_booking_hours'] ?? 4);
} catch (Exception $e) {
    $minHours = 1; $maxHours = 4;
}

if ($duration < $minHours || $duration > $maxHours) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>"المدة يجب أن تكون بين $minHours و $maxHours ساعات"]);
    exit;
}

// تحقق من الملعب
try {
    $stmt = $db->prepare("SELECT * FROM stadiums WHERE id = :id AND status = 'active' LIMIT 1");
    $stmt->execute([':id'=>$stadium_id]);
    $stadium = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$stadium) {
        http_response_code(404);
        echo json_encode(['status'=>'error','message'=>'الملعب غير موجود']);
        exit;
    }
    if (!in_array($stadium['sport_type'], ['both', $sport_type])) {
        http_response_code(400);
        echo json_encode(['status'=>'error','message'=>'نوع الرياضة غير متاح لهذا الملعب']);
        exit;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>'خطأ في السيرفر']);
    exit;
}

// حساب أوقات
$startDt = DateTime::createFromFormat('H:i', $start_time);
$endDt = clone $startDt;
$endDt->modify("+{$duration} hours");
$start_time_db = $startDt->format('H:i:s');
$end_time_db = $endDt->format('H:i:s');

// حساب السعر
$pricePerHour = floatval($stadium['price_per_hour'] ?? 0);
$totalAmount = round($pricePerHour * $duration, 2);

try {
    $db->beginTransaction();

    // قفل صف الملعب
    $lockStmt = $db->prepare("SELECT id FROM stadiums WHERE id = :id FOR UPDATE");
    $lockStmt->execute([':id'=>$stadium_id]);

    // التحقق من التداخل
    $overlapSql = "
      SELECT COUNT(*) AS cnt FROM bookings
      WHERE stadium_id = :stadium_id
        AND booking_date = :booking_date
        AND NOT (
          end_time <= :start_time
          OR start_time >= :end_time
        )
        AND status IN ('pending','confirmed')
      FOR UPDATE
    ";
    $ovStmt = $db->prepare($overlapSql);
    $ovStmt->execute([
        ':stadium_id'=>$stadium_id,
        ':booking_date'=>$booking_date,
        ':start_time'=>$start_time_db,
        ':end_time'=>$end_time_db
    ]);
    $ov = $ovStmt->fetch(PDO::FETCH_ASSOC);
    if ($ov && intval($ov['cnt']) > 0) {
        $db->rollBack();
        http_response_code(409);
        echo json_encode(['status'=>'error','message'=>'الوقت المختار غير متاح']);
        exit;
    }

    // إدراج الحجز
    $userId = $auth->getUserId();
    $ins = $db->prepare("INSERT INTO bookings
        (user_id, stadium_id, sport_type, booking_date, booking_date_hijri, start_time, end_time, duration, total_amount, status, payment_method, payment_status, customer_notes, payment_proof, created_at, updated_at)
        VALUES
        (:user_id, :stadium_id, :sport_type, :booking_date, :booking_date_hijri, :start_time, :end_time, :duration, :total_amount, :status, :payment_method, :payment_status, :customer_notes, :payment_proof, NOW(), NOW())");

    $ins->execute([
        ':user_id'=>$userId,
        ':stadium_id'=>$stadium_id,
        ':sport_type'=>$sport_type,
        ':booking_date'=>$booking_date,
        ':booking_date_hijri'=>null,
        ':start_time'=>$start_time_db,
        ':end_time'=>$end_time_db,
        ':duration'=>$duration,
        ':total_amount'=>$totalAmount,
        ':status'=>'pending',
        ':payment_method'=>'bank_transfer',
        ':payment_status'=>'pending',
        ':customer_notes'=>$customer_notes,
        ':payment_proof'=>$payment_proof_filename
    ]);

$bookingId = $db->lastInsertId();
$db->commit();

echo json_encode(['status'=>'success','message'=>'تم إنشاء الحجز','booking_id'=>$bookingId]);
exit;

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Booking Error: '. $e->getMessage());
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>'حدث خطأ أثناء إنشاء الحجز']);
    exit;
}
?>
