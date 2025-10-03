<?php
require_once '../config/environment.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();

// التحقق من صلاحيات المدير
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../login.php');
    exit;
}

try {
    $db = $GLOBALS['db'];
    
    // جلب جميع المستخدمين
    $query = "SELECT * FROM users WHERE role = 'user' ORDER BY created_at DESC";
    $stmt = $db->query($query);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // إحصائيات المستخدمين
    $statsQuery = "SELECT 
                   COUNT(*) as total_users,
                   SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
                   SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended_users
                   FROM users WHERE role = 'user'";
    $statsStmt = $db->query($statsQuery);
    $userStats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "حدث خطأ في جلب البيانات";
}

// معالجة تغيير حالة المستخدم
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user_status'])) {
    $userId = $_POST['user_id'];
    $status = $_POST['status'];
    
    try {
        $query = "UPDATE users SET status = :status WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $userId);
        
        if ($stmt->execute()) {
            HelperFunctions::setMessage('success', 'تم تحديث حالة المستخدم بنجاح');
            header('Location: users.php');
            exit;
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
    <title>إدارة المستخدمين - نظام الملاعب</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
      <?php include 'includes/header.php'; ?>
       <!-- الشريط الجانبي -->
         <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>

            <!-- المحتوى الرئيسي -->
            <div class="col-md-9 ml-sm-auto col-lg-10 px-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">إدارة المستخدمين</h1>
                </div>

                <?php echo HelperFunctions::showMessage(); ?>

                <!-- إحصائيات المستخدمين -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            إجمالي المستخدمين</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $userStats['total_users']; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-users fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            المستخدمين النشطين</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $userStats['active_users']; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-user-check fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            المستخدمين المعلقين</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $userStats['suspended_users']; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-user-times fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- جدول المستخدمين -->
                <div class="card shadow">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>المستخدم</th>
                                        <th>البريد الإلكتروني</th>
                                        <th>رقم الجوال</th>
                                        <th>تاريخ التسجيل</th>
                                        <th>آخر دخول</th>
                                        <th>الحالة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo $user['avatar'] ?: '../assets/images/default-avatar.png'; ?>" 
                                                     class="rounded-circle me-3" width="40" height="40" alt="صورة المستخدم">
                                                <div>
                                                    <strong><?php echo $user['name']; ?></strong>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo $user['email']; ?></td>
                                        <td><?php echo $user['phone']; ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <?php echo $user['last_login'] ? date('Y-m-d H:i', strtotime($user['last_login'])) : 'لم يسجل دخول'; ?>
                                        </td>
                                        <td>
                                            <form method="POST" action="" class="d-inline">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                    <option value="active" <?php echo $user['status'] == 'active' ? 'selected' : ''; ?>>نشط</option>
                                                    <option value="inactive" <?php echo $user['status'] == 'inactive' ? 'selected' : ''; ?>>غير نشط</option>
                                                    <option value="suspended" <?php echo $user['status'] == 'suspended' ? 'selected' : ''; ?>>معلق</option>
                                                </select>
                                                <input type="hidden" name="update_user_status" value="1">
                                            </form>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewUserDetails(<?php echo $user['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-warning" onclick="viewUserBookings(<?php echo $user['id']; ?>)">
                                                <i class="fas fa-calendar"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
    <script>
        function viewUserDetails(userId) {
            // عرض تفاصيل المستخدم
            alert('عرض تفاصيل المستخدم: ' + userId);
        }
        
        function viewUserBookings(userId) {
            // عرض حجوزات المستخدم
            window.location.href = `bookings.php?user_id=${userId}`;
        }
    </script>
        <?php include 'includes/footer.php'; ?>

</body>
</html>