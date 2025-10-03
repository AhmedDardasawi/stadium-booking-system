<?php
header('Content-Type: application/json');
require_once '../config/environment.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();

// التحقق من تسجيل الدخول
if (!$auth->isLoggedIn()) {
    echo json_encode(['error' => 'يجب تسجيل الدخول أولاً']);
    exit;
}

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'معرف الحجز مطلوب']);
    exit;
}

$bookingId = $_GET['id'];
$userId = $_SESSION['user_id'];

try {
    $db = $GLOBALS['db'];
    
    // جلب تفاصيل الحجز
    $query = "SELECT b.*, s.name_ar as stadium_name, s.location_ar, b.payment_method, b.payment_proof
              FROM bookings b
              JOIN stadiums s ON b.stadium_id = s.id
              WHERE b.id = :id AND b.user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $bookingId);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($booking) {
        echo json_encode($booking);
    } else {
        echo json_encode(['error' => 'الحجز غير موجود']);
    }
    
} catch(PDOException $e) {
    echo json_encode(['error' => 'حدث خطأ في جلب البيانات']);
}
?>