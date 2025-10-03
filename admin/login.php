<?php
require_once '../config/environment.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();

// إذا كان المدير مسجل الدخول بالفعل، توجيه إلى لوحة التحكم
if ($auth->isLoggedIn() && $auth->isAdmin()) {
    header('Location: index.php');
    exit;
}

// معالجة تسجيل الدخول
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    
    $result = $auth->login($email, $password);
    
    if ($result['success']) {
        // التحقق من أن المستخدم مدير
        if ($auth->isAdmin()) {
            HelperFunctions::setMessage('success', 'مرحباً بعودتك!');
            header('Location: index.php');
            exit;
        } else {
            // إذا كان مستخدم عادي، تسجيل الخروج وإظهار خطأ
            $auth->logout();
            $error = 'ليس لديك صلاحية للوصول إلى لوحة التحكم';
        }
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - لوحة تحكم المدير</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .login-body {
            padding: 2rem;
        }
        .form-control {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 2rem;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="login-card">
                    <div class="login-header">
                        <i class="fas fa-crown fa-3x mb-3"></i>
                        <h2>لوحة تحكم المدير</h2>
                        <p class="mb-0">تسجيل الدخول للإدارة</p>
                    </div>
                    
                    <div class="login-body">
                        <?php echo HelperFunctions::showMessage(); ?>
                        
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">البريد الإلكتروني</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-envelope text-muted"></i>
                                    </span>
                                    <input type="email" class="form-control border-start-0" name="email" 
                                           value="<?php echo $_POST['email'] ?? ''; ?>" required 
                                           placeholder="admin@stadium.com">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">كلمة المرور</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0">
                                        <i class="fas fa-lock text-muted"></i>
                                    </span>
                                    <input type="password" class="form-control border-start-0" name="password" 
                                           required placeholder="كلمة المرور">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-login w-100 py-2 mb-3">
                                <i class="fas fa-sign-in-alt me-2"></i>تسجيل الدخول
                            </button>
                        </form>

                        <div class="text-center">
                            <a href="../index.php" class="text-decoration-none">
                                <i class="fas fa-arrow-right me-1"></i>
                                العودة إلى الموقع الرئيسي
                            </a>
                        </div>

                        <hr class="my-4">
                        
                        <div class="alert alert-info">
                            <h6 class="alert-heading">بيانات اختبار:</h6>
                            <p class="mb-1"><strong>البريد:</strong> admin@stadium.com</p>
                            <p class="mb-0"><strong>كلمة المرور:</strong> password</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>