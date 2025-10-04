<?php
require_once __DIR__ . '/../config/constants.php';

class HelperFunctions {
    
    /**
     * تحويل التاريخ الميلادي إلى هجري (مبسط)
     */
    public static function toHijri($gregorianDate) {
        $date = new DateTime($gregorianDate);
        $hijriMonths = [
            'محرم', 'صفر', 'ربيع الأول', 'ربيع الثاني', 
            'جمادى الأولى', 'جمادى الآخرة', 'رجب', 'شعبان', 
            'رمضان', 'شوال', 'ذو القعدة', 'ذو الحجة'
        ];
        
        $day = (int)$date->format('d');
        $month = $hijriMonths[(int)$date->format('m') - 1];
        $year = 1444 + ((int)$date->format('Y') - 2023); // سنة هجرية تقديرية
        
        return "{$day} {$month} {$year} هـ";
    }
    
    /**
     * تنسيق التاريخ العربي
     */
    public static function arabicDate($date) {
        if (!$date) return '';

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

        $days = [
            'Monday' => 'الاثنين',
            'Tuesday' => 'الثلاثاء',
            'Wednesday' => 'الأربعاء',
            'Thursday' => 'الخميس',
            'Friday' => 'الجمعة',
            'Saturday' => 'السبت',
            'Sunday' => 'الأحد'
        ];

        $englishDate = date('l, F j, Y', strtotime($date));
        
        // استبدل الأشهر
        foreach ($months as $en => $ar) {
            $englishDate = str_replace($en, $ar, $englishDate);
        }
        
        // استبدل الأيام
        foreach ($days as $en => $ar) {
            $englishDate = str_replace($en, $ar, $englishDate);
        }
        
        return $englishDate;
    }
    
    /**
     * تنسيق المبلغ المالي
     */
    public static function formatPrice($amount) {
        if ($amount == 0) {
            return '0.00 ر.ع';
        }
        return number_format($amount, 2) . ' ر.ع';
    }
    
    /**
     * التحقق من صحة البريد الإلكتروني
     */
    public static function isValidEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * التحقق من صحة رقم الجوال السعودي
     */
    public static function isValidSaudiPhone($phone) {
        // تنسيقات مقبولة: 05xxxxxxxx, 5xxxxxxxx, +9685xxxxxxxx, 009685xxxxxxxx
        $cleanPhone = preg_replace('/\s+/', '', $phone);
        return preg_match('/^(009685|9685|\+9685|05|5)([0-9]{8})$/', $cleanPhone);
    }
    
    /**
     * تنظيف وتنسيق رقم الجوال
     */
    public static function formatPhone($phone) {
        $cleanPhone = preg_replace('/\s+/', '', $phone);
        
        // تحويل إلى تنسيق 05xxxxxxxx
        if (preg_match('/^(009685|9685|\+9685)([0-9]{8})$/', $cleanPhone, $matches)) {
            return '05' . $matches[2];
        } elseif (preg_match('/^5([0-9]{8})$/', $cleanPhone)) {
            return '0' . $cleanPhone;
        }
        
        return $cleanPhone;
    }
    
    /**
     * إنشاء رسالة تنبيه
     */
    public static function setMessage($type, $message) {
        $_SESSION['flash_message'] = [
            'type' => $type,
            'message' => $message
        ];
    }
    
    /**
     * عرض رسالة التنبيه
     */
    public static function showMessage() {
        if (isset($_SESSION['flash_message'])) {
            $message = $_SESSION['flash_message'];
            unset($_SESSION['flash_message']);

            $alertClass = 'alert-' . (($message['type'] === 'success') ? 'success' : (($message['type'] === 'error') ? 'danger' : (($message['type'] === 'warning') ? 'warning' : (($message['type'] === 'info') ? 'info' : 'info'))));

            $icon = $message['type'] === 'success' ? 'check-circle' : ($message['type'] === 'error' ? 'exclamation-triangle' : ($message['type'] === 'warning' ? 'exclamation-triangle' : ($message['type'] === 'info' ? 'info-circle' : 'info-circle')));
            
            return "
                <div class='alert {$alertClass} alert-dismissible fade show d-flex align-items-center' role='alert'>
                    <i class='fas fa-{$icon} me-2'></i>
                    <div>{$message['message']}</div>
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                </div>
            ";
        }
        return '';
    }
    
    /**
     * رفع ملف صورة
     */
    public static function uploadImage($file, $directory = 'images') {
        $targetDir = UPLOAD_PATH . $directory . '/';
        
        // إنشاء المجلد إذا لم يكن موجوداً
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        
        // إنشاء اسم ملف فريد
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
        $targetFile = $targetDir . $fileName;
        
        // التحقق من نوع الملف
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($fileExtension, $allowedTypes)) {
            return [
                'success' => false, 
                'message' => 'نوع الملف غير مسموح به. المسموح: ' . implode(', ', $allowedTypes)
            ];
        }
        
        // التحقق من حجم الملف
        if ($file['size'] > MAX_FILE_SIZE) {
            return [
                'success' => false, 
                'message' => 'حجم الملف كبير جداً. الحد الأقصى: ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB'
            ];
        }
        
        // التحقق من أن الملف هو صورة حقيقية
        $check = getimagesize($file['tmp_name']);
        if ($check === false) {
            return ['success' => false, 'message' => 'الملف ليس صورة صالحة'];
        }
        
        // رفع الملف
        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
            return [
                'success' => true, 
                'file_name' => $fileName,
                'file_path' => $targetFile
            ];
        }
        
        return ['success' => false, 'message' => 'حدث خطأ أثناء رفع الملف'];
    }
    
    /**
     * حذف ملف
     */
    public static function deleteFile($fileName, $directory = 'images') {
        $filePath = UPLOAD_PATH . $directory . '/' . $fileName;
        
        if (file_exists($filePath) && is_file($filePath)) {
            return unlink($filePath);
        }
        
        return false;
    }
    
    /**
     * إنشاء رمز عشوائي
     */
    public static function generateRandomString($length = 8) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $randomString = '';
        
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        return $randomString;
    }
    
    /**
     * إنشاء رمز تحقق
     */
    public static function generateVerificationCode($length = 6) {
        return rand(pow(10, $length-1), pow(10, $length)-1);
    }
    
    /**
     * حساب الفرق بين وقتين
     */
    public static function timeDifference($startTime, $endTime) {
        $start = new DateTime($startTime);
        $end = new DateTime($endTime);
        $diff = $start->diff($end);
        
        $hours = $diff->h;
        $minutes = $diff->i;
        
        if ($hours > 0) {
            return $hours . ' ساعة ' . ($minutes > 0 ? $minutes . ' دقيقة' : '');
        } else {
            return $minutes . ' دقيقة';
        }
    }
    
    /**
     * التحقق من توفر الوقت للحجز
     */
    public static function isTimeSlotAvailable($stadiumId, $date, $startTime, $endTime, $excludeBookingId = null) {
        try {
            $db = $GLOBALS['db'];
            
            $query = "SELECT id FROM bookings 
                     WHERE stadium_id = :stadium_id 
                     AND booking_date = :booking_date 
                     AND status IN ('pending', 'confirmed')
                     AND ((start_time < :end_time AND end_time > :start_time))";
            
            if ($excludeBookingId) {
                $query .= " AND id != :exclude_id";
            }
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':stadium_id', $stadiumId);
            $stmt->bindParam(':booking_date', $date);
            $stmt->bindParam(':start_time', $startTime);
            $stmt->bindParam(':end_time', $endTime);
            
            if ($excludeBookingId) {
                $stmt->bindParam(':exclude_id', $excludeBookingId);
            }
            
            $stmt->execute();
            
            return $stmt->rowCount() === 0;
            
        } catch(PDOException $e) {
            error_log("Error checking time slot: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * إرسال بريد إلكتروني
     */
    public static function sendEmail($to, $subject, $message, $headers = null) {
        if (!$headers) {
            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $headers .= "From: نظام حجوزات الملاعب <noreply@stadium.com>" . "\r\n";
        }
        
        return mail($to, $subject, $message, $headers);
    }
    
    /**
     * تسجيل حدث في السجل
     */
    public static function logActivity($userId, $action, $details = null) {
        try {
            $db = $GLOBALS['db'];
            
            $query = "INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) 
                     VALUES (:user_id, :action, :details, :ip_address, :user_agent)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':details', $details);
            $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
            $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
            
            return $stmt->execute();
            
        } catch(PDOException $e) {
            error_log("Error logging activity: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * الحصول على إعدادات النظام
     */
    public static function getSetting($key) {
        try {
            $db = $GLOBALS['db'];
            
            $query = "SELECT value_ar, value_en FROM settings WHERE key_name = :key";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':key', $key);
            $stmt->execute();
            
            $setting = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $setting ? $setting['value_ar'] : null;
            
        } catch(PDOException $e) {
            error_log("Error getting setting: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * تحديث إعدادات النظام
     */
    public static function updateSetting($key, $valueAr, $valueEn = null) {
        try {
            $db = $GLOBALS['db'];
            
            $query = "INSERT INTO settings (key_name, value_ar, value_en) 
                     VALUES (:key, :value_ar, :value_en) 
                     ON DUPLICATE KEY UPDATE value_ar = :value_ar, value_en = :value_en";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':key', $key);
            $stmt->bindParam(':value_ar', $valueAr);
            $stmt->bindParam(':value_en', $valueEn);
            
            return $stmt->execute();
            
        } catch(PDOException $e) {
            error_log("Error updating setting: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * إنشاء تقرير إحصائي
     */
    public static function generateReport($type, $startDate = null, $endDate = null) {
        try {
            $db = $GLOBALS['db'];
            $report = [];
            
            switch ($type) {
                case 'bookings':
                    $query = "SELECT 
                             COUNT(*) as total_bookings,
                             SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_bookings,
                             SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_bookings,
                             SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_bookings,
                             SUM(total_amount) as total_revenue
                             FROM bookings";
                    
                    if ($startDate && $endDate) {
                        $query .= " WHERE booking_date BETWEEN :start_date AND :end_date";
                    }
                    
                    $stmt = $db->prepare($query);
                    
                    if ($startDate && $endDate) {
                        $stmt->bindParam(':start_date', $startDate);
                        $stmt->bindParam(':end_date', $endDate);
                    }
                    
                    $stmt->execute();
                    $report = $stmt->fetch(PDO::FETCH_ASSOC);
                    break;
                    
                case 'users':
                    $query = "SELECT 
                             COUNT(*) as total_users,
                             SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
                             SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_users
                             FROM users WHERE role = 'user'";
                    
                    $stmt = $db->query($query);
                    $report = $stmt->fetch(PDO::FETCH_ASSOC);
                    break;
            }
            
            return $report;
            
        } catch(PDOException $e) {
            error_log("Error generating report: " . $e->getMessage());
            return [];
        }
    }
}

/**
 * دوال مساعدة عامة
 */

/**
 * إعادة التوجيه
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * تنظيف البيانات المدخلة
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * التحقق من طلب AJAX
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

/**
 * إرجاع رد JSON
 */
function jsonResponse($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}



/**
 * تنسيق حجم الملف
 */
function formatFileSize($bytes) {
    if ($bytes == 0) return '0 B';
    
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $base = log($bytes, 1024);
    $floor = floor($base);
    
    return round(pow(1024, $base - $floor), 2) . ' ' . $units[$floor];
}

/**
 * التحقق من أن التاريخ في المستقبل
 */
function isFutureDate($date) {
    return strtotime($date) > time();
}

/**
 * التحقق من أن الوقت في المستقبل
 */
function isFutureTime($date, $time) {
    $datetime = $date . ' ' . $time;
    return strtotime($datetime) > time();
}

/**
 * إنشاء slug للروابط
 */
function createSlug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    
    if (empty($text)) {
        return 'n-a';
    }
    
    return $text;
}

/**
 * تقصير النص
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (mb_strlen($text) > $length) {
        return mb_substr($text, 0, $length) . $suffix;
    }
    return $text;
}

/**
 * التحقق من صلاحيات المستخدم
 */
function hasPermission($requiredRole) {
    if (!isset($_SESSION['user_role'])) {
        return false;
    }
    
    $userRole = $_SESSION['user_role'];
    
    // المدير لديه جميع الصلاحيات
    if ($userRole === 'admin') {
        return true;
    }
    
    return $userRole === $requiredRole;
}

/**
 * إنشاء token للحماية من CSRF
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * التحقق من token CSRF
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && 
           hash_equals($_SESSION['csrf_token'], $token);
}


// --- CSRF helpers inserted by assistant (wrapped to avoid redeclare) ---
if (!function_exists('generateCsrfToken')) {
    function generateCsrfToken() {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $key = bin2hex(random_bytes(16));
        $_SESSION['csrf_token'] = $key;
        $_SESSION['csrf_token_time'] = time();
        return $key;
    }
}
if (!function_exists('verifyCsrfToken')) {
    function verifyCsrfToken($token, $max_age_seconds = 3600) {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        if (empty($token) || empty($_SESSION['csrf_token'])) return false;
        if (!hash_equals($_SESSION['csrf_token'], $token)) return false;
        if (!empty($_SESSION['csrf_token_time']) && (time() - $_SESSION['csrf_token_time'] > $max_age_seconds)) return false;
        return true;
    }
}
