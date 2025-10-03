<?php
header('Content-Type: application/json');
require_once '../config/environment.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../classes/Booking.php';

$auth = new Auth();

// التحقق من تسجيل الدخول
if (!$auth->isLoggedIn()) {
    echo json_encode(['error' => 'يجب تسجيل الدخول أولاً']);
    exit;
}

try {
    $db = $GLOBALS['db'];
    
    // إنشاء حجز جديد
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $userId = $_SESSION['user_id'];

        $bookingData = [
            'user_id' => $userId,
            'stadium_id' => $_POST['stadium_id'],
            'sport_type' => $_POST['sport_type'],
            'booking_date' => $_POST['booking_date'],
            'start_time' => $_POST['start_time'],
            'end_time' => $_POST['end_time'],
            'duration' => $_POST['duration'],
            'total_amount' => $_POST['total_amount'],
            'payment_method' => 'bank_transfer',
            'customer_notes' => $_POST['customer_notes'] ?? '',
        ];

        // Handle file upload
        $paymentProofPath = '';
        if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] == UPLOAD_ERR_OK) {
            $uploadResult = HelperFunctions::uploadImage($_FILES['payment_proof'], 'payments');
            if ($uploadResult['success']) {
                $paymentProofPath = 'payments/' . $uploadResult['file_name'];
            } else {
                echo json_encode(['success' => false, 'message' => $uploadResult['message']]);
                exit;
            }
        }
        $bookingData['payment_proof'] = $paymentProofPath;
        $bookingData['booking_date_hijri'] = HelperFunctions::toHijri($bookingData['booking_date']);

        // Check availability
        $booking = new Booking();
        if (!$booking->checkTimeAvailability($bookingData['stadium_id'], $bookingData['booking_date'], $bookingData['start_time'], $bookingData['end_time'])) {
            echo json_encode(['success' => false, 'message' => 'هذا الوقت محجوز مسبقاً']);
            exit;
        }

        // Create booking
        if ($booking->createBooking($bookingData)) {
            $bookingId = $db->lastInsertId();

            // إرسال إشعار للمدير
            $notificationQuery = "INSERT INTO notifications
                                (user_id, title_ar, message_ar, type, related_id)
                                VALUES
                                (NULL, 'حجز جديد', 'تم إنشاء حجز جديد برقم {$bookingId}', 'booking', :booking_id)";
            $notificationStmt = $db->prepare($notificationQuery);
            $notificationStmt->bindParam(':booking_id', $bookingId);
            $notificationStmt->execute();

            echo json_encode(['success' => true, 'booking_id' => $bookingId]);
        } else {
            echo json_encode(['success' => false, 'message' => 'حدث خطأ في إنشاء الحجز']);
        }
        exit;
    }
    
    // جلب الأوقات المتاحة
    if (isset($_GET['availability']) && isset($_GET['stadium_id']) && isset($_GET['date'])) {
        $stadiumId = (int)$_GET['stadium_id'];
        $date = $_GET['date'];

        $query = "SELECT start_time, end_time FROM bookings
                  WHERE stadium_id = :stadium_id AND booking_date = :date AND status IN ('pending', 'confirmed')";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':stadium_id', $stadiumId);
        $stmt->bindParam(':date', $date);
        $stmt->execute();

        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Generate available slots (4 PM to 11 PM)
        $availableSlots = [];
        for ($hour = 16; $hour < 23; $hour++) {
            $time = sprintf('%02d:00', $hour);
            $isAvailable = true;

            foreach ($bookings as $booking) {
                if ($time >= $booking['start_time'] && $time < $booking['end_time']) {
                    $isAvailable = false;
                    break;
                }
            }

            $availableSlots[] = [
                'time' => $time,
                'available' => $isAvailable
            ];
        }

        echo json_encode($availableSlots);
        exit;
    }

    // جلب حجوزات المستخدم
    if (isset($_GET['user_bookings'])) {
        $userId = $_SESSION['user_id'];
        
        $query = "SELECT b.*, s.name_ar as stadium_name, s.location_ar 
                  FROM bookings b 
                  JOIN stadiums s ON b.stadium_id = s.id 
                  WHERE b.user_id = :user_id 
                  ORDER BY b.created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($bookings);
        exit;
    }
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في النظام']);
}
?>