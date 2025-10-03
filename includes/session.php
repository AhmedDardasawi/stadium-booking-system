<?php
/**
 * إدارة الجلسات بشكل مركزي
 */

class SessionManager {
    
    /**
     * بدء الجلسة بشكل آمن
     */
    public static function start() {
        if (session_status() == PHP_SESSION_NONE) {
            // إعدادات أمان للجلسة
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', 1);
            ini_set('session.use_strict_mode', 1);
            
            @session_start();
            
            // تجديد معرف الجلسة لمنع هجمات fixation
            if (empty($_SESSION['created'])) {
                $_SESSION['created'] = time();
            } else if (time() - $_SESSION['created'] > 1800) {
                // تجديد كل 30 دقيقة
                session_regenerate_id(true);
                $_SESSION['created'] = time();
            }
        }
    }
    
    /**
     * تعيين قيمة في الجلسة
     */
    public static function set($key, $value) {
        self::start();
        $_SESSION[$key] = $value;
    }
    
    /**
     * الحصول على قيمة من الجلسة
     */
    public static function get($key, $default = null) {
        self::start();
        return $_SESSION[$key] ?? $default;
    }
    
    /**
     * التحقق من وجود مفتاح في الجلسة
     */
    public static function has($key) {
        self::start();
        return isset($_SESSION[$key]);
    }
    
    /**
     * حذف قيمة من الجلسة
     */
    public static function delete($key) {
        self::start();
        unset($_SESSION[$key]);
    }
    
    /**
     * تدمير الجلسة بالكامل
     */
    public static function destroy() {
        self::start();
        
        // إفراغ بيانات الجلسة
        $_SESSION = [];
        
        // حذف كوكي الجلسة
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // تدمير الجلسة
        session_destroy();
    }
    
    /**
     * التحقق من تسجيل الدخول
     */
    public static function isLoggedIn() {
        return self::has('user_id');
    }
    
    /**
     * التحقق من صلاحيات المدير
     */
    public static function isAdmin() {
        return self::get('user_role') === 'admin';
    }
}