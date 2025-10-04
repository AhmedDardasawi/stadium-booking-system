<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = $GLOBALS['db'] ?? null;
        if ($this->db === null) {
            // Initialize the database connection if not already done
            $database = Database::getInstance();
            $this->db = $database->getConnection();
        }
    }
    
    // تسجيل دخول المستخدم
    public function login($email, $password) {
        try {
            $query = "SELECT * FROM users WHERE email = :email AND status = 'active'";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $user['password'])) {
                    // تحديث آخر دخول
                    $this->updateLastLogin($user['id']);
                    
                    // تعيين بيانات الجلسة
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    return ['success' => true, 'user' => $user];
                }
            }
            
            return ['success' => false, 'message' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة'];
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'حدث خطأ في النظام'];
        }
    }
    
    // تسجيل مستخدم جديد
    public function register($name, $email, $phone, $password) {
        try {
            // التحقق من وجود المستخدم
            $checkQuery = "SELECT id FROM users WHERE email = :email";
            $checkStmt = $this->db->prepare($checkQuery);
            $checkStmt->bindParam(':email', $email);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'البريد الإلكتروني مسجل مسبقاً'];
            }
            
            // إنشاء المستخدم
            $query = "INSERT INTO users (name, email, phone, password, role) 
                     VALUES (:name, :email, :phone, :password, 'user')";
            $stmt = $this->db->prepare($query);
            
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':password', $hashedPassword);
            
            if ($stmt->execute()) {
                $userId = $this->db->lastInsertId();
                
                // تسجيل الدخول تلقائياً
                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = 'user';
                
                return ['success' => true, 'message' => 'تم إنشاء الحساب بنجاح'];
            }
            
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'حدث خطأ في إنشاء الحساب'];
        }
    }
    
    // تحديث آخر دخول
    private function updateLastLogin($userId) {
        $query = "UPDATE users SET last_login = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $userId);
        $stmt->execute();
    }
    
    // التحقق من تسجيل الدخول
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    // التحقق من صلاحيات المدير
    public function isAdmin() {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
    }
    
    // تسجيل الخروج
    public function logout() {
        session_destroy();
        header('Location: login.php');
        exit;
    }
    
    // الحصول على بيانات المستخدم
    public function getUser($userId = null) {
        if (!$userId && isset($_SESSION['user_id'])) {
            $userId = $_SESSION['user_id'];
        }

        try {
            $query = "SELECT id, name, email, phone, role, avatar, created_at FROM users WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':id', $userId);
            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            return null;
        }
    }

    // الحصول على بيانات المستخدم الحالي
    public function getCurrentUser() {
        return $this->getUser();
    }
}

// إنشاء كائن المصادقة
$auth = new Auth();
?>