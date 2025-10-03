<?php
require_once '../config/environment.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

// التحقق من تسجيل الدخول والصلاحيات
$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'غير مصرح لك بالوصول']);
    exit;
}

try {
    $db = $GLOBALS['db'];

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
        // جلب إعلان واحد
        $adId = (int)$_GET['id'];
        $stmt = $db->prepare("SELECT * FROM advertisements WHERE id = ?");
        $stmt->execute([$adId]);
        $ad = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($ad) {
            echo json_encode(['success' => true, 'ad' => $ad]);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'الإعلان غير موجود']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'طلب غير صحيح']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في الخادم']);
}
?>
