<?php
// ثوابت النظام
define('SITE_NAME', 'نظام حجوزات الملاعب');
define('SITE_URL', 'http://localhost/stadium-booking-system');
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'stadium_booking_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// حالات الحجز
define('BOOKING_PENDING', 'pending');
define('BOOKING_CONFIRMED', 'confirmed');
define('BOOKING_CANCELLED', 'cancelled');
define('BOOKING_COMPLETED', 'completed');
define('BOOKING_REJECTED', 'rejected');

// أدوار المستخدمين
define('ROLE_ADMIN', 'admin');
define('ROLE_USER', 'user');

// أنواع الرياضة
define('SPORT_FOOTBALL', 'football');
define('SPORT_PADEL', 'padel');
define('SPORT_BOTH', 'both');
?>