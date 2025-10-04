<?php
// api/availability.php
require_once '../config/environment.php';
require_once '../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
$db = $GLOBALS['db'] ?? null;

$stadium_id = isset($_GET['stadium_id']) ? intval($_GET['stadium_id']) : 0;
$date = $_GET['date'] ?? '';

if ($stadium_id <= 0 || !$date) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'معطيات ناقصة']);
    exit;
}

// نموذج مبسط: ساعات التشغيل 08:00 - 00:00، فتحات ساعية
$open = new DateTime('08:00');
$close = new DateTime('23:00'); // سنجري حتى 23:00-24:00
$slots = [];

// جلب الحجوزات لذلك اليوم
$stmt = $db->prepare("SELECT start_time, end_time FROM bookings WHERE stadium_id = :sid AND booking_date = :d AND status IN ('pending','confirmed')");
$stmt->execute([':sid'=>$stadium_id, ':d'=>$date]);
$booked = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cursor = clone $open;
while ($cursor <= $close) {
    $slotStart = $cursor->format('H:i:s');
    $cursor->modify('+1 hour');
    $slotEnd = $cursor->format('H:i:s');

    // تحقق تداخل مع أي حجز
    $available = true;
    foreach ($booked as $b) {
        if (!($b['end_time'] <= $slotStart || $b['start_time'] >= $slotEnd)) {
            $available = false; break;
        }
    }

    $slots[] = ['start'=>$slotStart, 'end'=>$slotEnd, 'available'=>$available];
}

echo json_encode(['status'=>'success','slots'=>$slots]);
?>
