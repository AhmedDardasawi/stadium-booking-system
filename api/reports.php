<?php
require_once '../config/environment.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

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

    echo json_encode([
        'totalBookings' => $totalBookings,
        'activeBookings' => $activeBookings,
        'pendingBookings' => $pendingBookings,
        'totalRevenue' => $totalRevenue,
        'recentBookings' => $recentBookings,
    ]);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
?>
