<?php
require_once 'config/environment.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/functions.php'; // Ensure HelperFunctions class is loaded

$auth = new Auth();


// التحقق من تسجيل الدخول
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getUser();

if (!$user || !is_array($user)) {
    header('Location: login.php');
    exit;
}

// معالجة تحديث الملف الشخصي
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name']);
    $phone = sanitize($_POST['phone']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    try {
        $db = $GLOBALS['db'];
        
        // التحقق من كلمة المرور الحالية إذا كانت هناك رغبة في التغيير
        if (!empty($new_password)) {
            $checkQuery = "SELECT password FROM users WHERE id = :id";
            $checkStmt = $db->prepare($checkQuery);
            $checkStmt->bindParam(':id', $user['id']);
            $checkStmt->execute();
            $currentUser = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!password_verify($current_password, $currentUser['password'])) {
                $error = "كلمة المرور الحالية غير صحيحة";
            } elseif ($new_password !== $confirm_password) {
                $error = "كلمتا المرور الجديدتين غير متطابقتين";
            } elseif (strlen($new_password) < 6) {
                $error = "كلمة المرور يجب أن تكون 6 أحرف على الأقل";
            }
        }
        
        if (!isset($error)) {
            // تحديث البيانات
            if (!empty($new_password)) {
                $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
                $query = "UPDATE users SET name = :name, phone = :phone, password = :password WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':password', $hashedPassword);
            } else {
                $query = "UPDATE users SET name = :name, phone = :phone WHERE id = :id";
                $stmt = $db->prepare($query);
            }
            
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':id', $user['id']);
            
            if ($stmt->execute()) {
                // تحديث بيانات الجلسة
                $_SESSION['user_name'] = $name;
                $user['name'] = $name;
                $user['phone'] = $phone;
                
                HelperFunctions::setMessage('success', 'تم تحديث الملف الشخصي بنجاح');
                header('Location: profile.php');
                exit;
            }
        }
    } catch(PDOException $e) {
        $error = "حدث خطأ في تحديث البيانات";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي - نظام الملاعب</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Header -->
    <?php include 'includes/header.php'; ?>

    <!-- Profile Section -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4">
                    <!-- بطاقة المستخدم -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-body text-center">
                            <div class="user-avatar mb-3">
                                <img src="<?php echo $user['avatar'] ?: 'assets/images/default-avatar.png'; ?>" 
                                     class="rounded-circle" width="100" height="100" alt="صورة المستخدم">
                            </div>
                            <h4><?php echo $user['name']; ?></h4>
                            <p class="text-muted"><?php echo $user['email']; ?></p>
                            <p class="text-muted">
                                <i class="fas fa-phone me-2"></i><?php echo $user['phone']; ?>
                            </p>
                            <p class="text-muted">
                                <i class="fas fa-calendar me-2"></i>
                                عضو منذ <?php echo date('Y-m-d', strtotime($user['created_at'])); ?>
                            </p>
                        </div>
                    </div>
                    
                    <!-- إحصائيات سريعة -->
                    <div class="card shadow-sm">
                        <div class="card-header">
                            <h6 class="mb-0">إحصائيات الحجوزات</h6>
                        </div>
                        <div class="card-body">
                            <?php
                            try {
                                $db = $GLOBALS['db'];
                                $userId = $user['id'];
                                
                                // إجمالي الحجوزات
                                $totalQuery = "SELECT COUNT(*) as total FROM bookings WHERE user_id = :user_id";
                                $totalStmt = $db->prepare($totalQuery);
                                $totalStmt->bindParam(':user_id', $userId);
                                $totalStmt->execute();
                                $totalResult = $totalStmt->fetch(PDO::FETCH_ASSOC);
                                $totalBookings = $totalResult ? $totalResult['total'] : 0;

                                // الحجوزات المؤكدة
                                $confirmedQuery = "SELECT COUNT(*) as total FROM bookings WHERE user_id = :user_id AND status = 'confirmed'";
                                $confirmedStmt = $db->prepare($confirmedQuery);
                                $confirmedStmt->bindParam(':user_id', $userId);
                                $confirmedStmt->execute();
                                $confirmedResult = $confirmedStmt->fetch(PDO::FETCH_ASSOC);
                                $confirmedBookings = $confirmedResult ? $confirmedResult['total'] : 0;

                                // إجمالي الإنفاق
                                $spentQuery = "SELECT SUM(total_amount) as total FROM bookings WHERE user_id = :user_id AND status = 'confirmed'";
                                $spentStmt = $db->prepare($spentQuery);
                                $spentStmt->bindParam(':user_id', $userId);
                                $spentStmt->execute();
                                $spentResult = $spentStmt->fetch(PDO::FETCH_ASSOC);
                                $totalSpent = $spentResult ? ($spentResult['total'] ?? 0) : 0;
                                
                            } catch(PDOException $e) {
                                $totalBookings = $confirmedBookings = $totalSpent = 0;
                            }
                            ?>
                            <div class="stat-item mb-3">
                                <div class="d-flex justify-content-between">
                                    <span>إجمالي الحجوزات:</span>
                                    <strong><?php echo $totalBookings; ?></strong>
                                </div>
                            </div>
                            <div class="stat-item mb-3">
                                <div class="d-flex justify-content-between">
                                    <span>الحجوزات المؤكدة:</span>
                                    <strong class="text-success"><?php echo $confirmedBookings; ?></strong>
                                </div>
                            </div>
                            <div class="stat-item">
                                <div class="d-flex justify-content-between">
                                    <span>إجمالي الإنفاق:</span>
                                    <strong class="text-primary"><?php echo HelperFunctions::formatPrice($totalSpent); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-8">
                    <div class="card shadow-sm">
                        <div class="card-header">
                            <h5 class="card-title mb-0">تعديل الملف الشخصي</h5>
                        </div>
                        <div class="card-body">
                            <?php echo HelperFunctions::showMessage(); ?>
                            
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>

                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">الاسم الكامل</label>
                                        <input type="text" class="form-control" name="name" 
                                               value="<?php echo $user['name']; ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">البريد الإلكتروني</label>
                                        <input type="email" class="form-control" value="<?php echo $user['email']; ?>" disabled>
                                        <small class="form-text text-muted">لا يمكن تغيير البريد الإلكتروني</small>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">رقم الجوال</label>
                                    <input type="tel" class="form-control" name="phone" 
                                           value="<?php echo $user['phone']; ?>" required>
                                </div>
                                
                                <hr class="my-4">
                                
                                <h6 class="mb-3">تغيير كلمة المرور</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">كلمة المرور الحالية</label>
                                        <input type="password" class="form-control" name="current_password">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">كلمة المرور الجديدة</label>
                                        <input type="password" class="form-control" name="new_password">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">تأكيد كلمة المرور</label>
                                        <input type="password" class="form-control" name="confirm_password">
                                    </div>
                                </div>
                                <small class="form-text text-muted">اترك الحقول فارغة إذا لم ترد تغيير كلمة المرور</small>
                                
                                <div class="mt-4">
                                    <button type="submit" name="update_profile" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>حفظ التغييرات
                                    </button>
                                    <a href="my-bookings.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-calendar me-2"></i>عرض حجوزاتي
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>