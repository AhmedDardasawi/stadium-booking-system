<?php
header('Content-Type: application/json');
require_once '../config/environment.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

try {
    $db = $GLOBALS['db'];
    
    // جلب الملاعب المميزة
    if (isset($_GET['featured'])) {
        $query = "SELECT * FROM stadiums WHERE status = 'active' ORDER BY created_at DESC LIMIT 6";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        $stadiums = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // إضافة الخدمات لكل ملعب
        foreach ($stadiums as &$stadium) {
            $amenitiesQuery = "SELECT a.name_ar, a.icon 
                              FROM amenities a 
                              JOIN stadium_amenities sa ON a.id = sa.amenity_id 
                              WHERE sa.stadium_id = :stadium_id";
            $amenitiesStmt = $db->prepare($amenitiesQuery);
            $amenitiesStmt->bindParam(':stadium_id', $stadium['id']);
            $amenitiesStmt->execute();
            
            $stadium['amenities'] = $amenitiesStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        echo json_encode($stadiums);
        exit;
    }
    
    // جلب ملعب محدد
    if (isset($_GET['id'])) {
        $query = "SELECT * FROM stadiums WHERE id = :id AND status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $_GET['id']);
        $stmt->execute();
        
        $stadium = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($stadium) {
            // جلب الخدمات
            $amenitiesQuery = "SELECT a.name_ar, a.icon 
                              FROM amenities a 
                              JOIN stadium_amenities sa ON a.id = sa.amenity_id 
                              WHERE sa.stadium_id = :stadium_id";
            $amenitiesStmt = $db->prepare($amenitiesQuery);
            $amenitiesStmt->bindParam(':stadium_id', $stadium['id']);
            $amenitiesStmt->execute();
            
            $stadium['amenities'] = $amenitiesStmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode($stadium);
        } else {
            echo json_encode(['error' => 'الملعب غير موجود']);
        }
        exit;
    }
    
    // جلب جميع الملاعب
    $query = "SELECT * FROM stadiums WHERE status = 'active' ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $stadiums = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($stadiums);
    
} catch(PDOException $e) {
    echo json_encode(['error' => 'حدث خطأ في النظام']);
}
?>