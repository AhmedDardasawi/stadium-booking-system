<?php
require_once '../config/environment.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$auth = new Auth();

// التحقق من صلاحيات المدير
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: login.php');
    exit;
}

// معالجة إضافة إعلان جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    try {
        $db = $GLOBALS['db'];

        $image_path = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/uploads/ads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = uniqid('ad_') . '.' . $file_extension;
                $image_path = 'ads/' . $new_filename;

                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_filename)) {
                    // تم رفع الصورة بنجاح
                } else {
                    throw new Exception('فشل في رفع الصورة');
                }
            } else {
                throw new Exception('نوع الملف غير مدعوم');
            }
        }

        $stmt = $db->prepare("INSERT INTO advertisements (title_ar, title_en, description_ar, description_en, image, link, position, is_active, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['title_ar'],
            $_POST['title_en'] ?? null,
            $_POST['description_ar'] ?? null,
            $_POST['description_en'] ?? null,
            $image_path,
            $_POST['link'] ?? null,
            $_POST['position'] ?? null,
            isset($_POST['is_active']) ? 1 : 0,
            $_POST['start_date'] ?? null,
            $_POST['end_date'] ?? null
        ]);

        $_SESSION['success'] = 'تم إضافة الإعلان بنجاح';
        header('Location: ads.php');
        exit;

    } catch(Exception $e) {
        $_SESSION['error'] = 'حدث خطأ أثناء إضافة الإعلان: ' . $e->getMessage();
    }
}

// معالجة تحديث الإعلان
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    try {
        $db = $GLOBALS['db'];
        $ad_id = $_POST['ad_id'];

        $image_path = $_POST['current_image'];

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/uploads/ads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = uniqid('ad_') . '.' . $file_extension;
                $image_path = 'ads/' . $new_filename;

                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_filename)) {
                    // حذف الصورة القديمة
                    if ($_POST['current_image']) {
                        @unlink('../assets/uploads/' . $_POST['current_image']);
                    }
                } else {
                    throw new Exception('فشل في رفع الصورة');
                }
            } else {
                throw new Exception('نوع الملف غير مدعوم');
            }
        }

        $stmt = $db->prepare("UPDATE advertisements SET title_ar = ?, title_en = ?, description_ar = ?, description_en = ?, image = ?, link = ?, position = ?, is_active = ?, start_date = ?, end_date = ? WHERE id = ?");
        $stmt->execute([
            $_POST['title_ar'],
            $_POST['title_en'] ?? null,
            $_POST['description_ar'] ?? null,
            $_POST['description_en'] ?? null,
            $image_path,
            $_POST['link'] ?? null,
            $_POST['position'] ?? null,
            isset($_POST['is_active']) ? 1 : 0,
            $_POST['start_date'] ?? null,
            $_POST['end_date'] ?? null,
            $ad_id
        ]);

        $_SESSION['success'] = 'تم تحديث الإعلان بنجاح';
        header('Location: ads.php');
        exit;

    } catch(Exception $e) {
        $_SESSION['error'] = 'حدث خطأ أثناء تحديث الإعلان: ' . $e->getMessage();
    }
}

// معالجة حذف الإعلان
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    try {
        $db = $GLOBALS['db'];
        $ad_id = $_POST['ad_id'];

        // جلب بيانات الإعلان لحذف الصورة
        $stmt = $db->prepare("SELECT image FROM advertisements WHERE id = ?");
        $stmt->execute([$ad_id]);
        $ad = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($ad && $ad['image']) {
            @unlink('../assets/uploads/' . $ad['image']);
        }

        $stmt = $db->prepare("DELETE FROM advertisements WHERE id = ?");
        $stmt->execute([$ad_id]);

        $_SESSION['success'] = 'تم حذف الإعلان بنجاح';
        header('Location: ads.php');
        exit;

    } catch(Exception $e) {
        $_SESSION['error'] = 'حدث خطأ أثناء حذف الإعلان: ' . $e->getMessage();
    }
}

// جلب جميع الإعلانات
$ads = [];
try {
    $db = $GLOBALS['db'];
    $query = "SELECT * FROM advertisements ORDER BY created_at DESC";
    $stmt = $db->query($query);
    $ads = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "حدث خطأ في جلب البيانات";
}
?>
<?php
require_once 'includes/header.php';
?>

    <div class="container-fluid">
        <div class="row">
            <!-- المحتوى الرئيسي -->
            <div class="col-md-9 ml-sm-auto col-lg-10 px-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">إدارة الإعلانات</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAdModal">
                        <i class="fas fa-plus me-2"></i>إضافة إعلان
                    </button>
                </div>

                <?php echo HelperFunctions::showMessage(); ?>

                <!-- جدول الإعلانات -->
                <div class="card shadow">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>العنوان</th>
                                        <th>الصورة</th>
                                        <th>الرابط</th>
                                        <th>الحالة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ads as $ad): ?>
                                    <tr>
                                        <td><?php echo $ad['id']; ?></td>
                                        <td>
                                            <strong><?php echo $ad['title_ar']; ?></strong>
                                            <?php if ($ad['title_en']): ?>
                                                <br><small class="text-muted"><?php echo $ad['title_en']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($ad['image']): ?>
                                                <img src="../assets/uploads/<?php echo $ad['image']; ?>" alt="إعلان" width="50" height="50" class="rounded">
                                            <?php else: ?>
                                                <span class="text-muted">لا توجد صورة</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($ad['link']): ?>
                                                <a href="<?php echo $ad['link']; ?>" target="_blank"><?php echo $ad['link']; ?></a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $ad['is_active'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $ad['is_active'] ? 'نشط' : 'غير نشط'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="editAd(<?php echo $ad['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteAd(<?php echo $ad['id']; ?>)">
                                                <i class="fas fa-trash"></i>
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

    <!-- مودال إضافة إعلان -->
    <div class="modal fade" id="addAdModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة إعلان جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">العنوان (عربي)</label>
                                <input type="text" class="form-control" name="title_ar" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">العنوان (إنجليزي)</label>
                                <input type="text" class="form-control" name="title_en">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الوصف (عربي)</label>
                            <textarea class="form-control" name="description_ar" rows="3"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الوصف (إنجليزي)</label>
                            <textarea class="form-control" name="description_en" rows="3"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الصورة</label>
                            <input type="file" class="form-control" name="image" accept="image/*">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الرابط</label>
                            <input type="url" class="form-control" name="link">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الموقع</label>
                                <select class="form-select" name="position">
                                    <option value="header">الرأس</option>
                                    <option value="sidebar">الشريط الجانبي</option>
                                    <option value="footer">التذييل</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">نشط</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                                    <label class="form-check-label">نعم</label>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">تاريخ البداية</label>
                                <input type="date" class="form-control" name="start_date">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">تاريخ النهاية</label>
                                <input type="date" class="form-control" name="end_date">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">إضافة الإعلان</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- مودال تعديل إعلان -->
    <div class="modal fade" id="editAdModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تعديل الإعلان</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data" id="editAdForm">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="ad_id" id="edit_ad_id">
                    <input type="hidden" name="current_image" id="edit_current_image">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">العنوان (عربي)</label>
                                <input type="text" class="form-control" name="title_ar" id="edit_title_ar" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">العنوان (إنجليزي)</label>
                                <input type="text" class="form-control" name="title_en" id="edit_title_en">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الوصف (عربي)</label>
                            <textarea class="form-control" name="description_ar" id="edit_description_ar" rows="3"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الوصف (إنجليزي)</label>
                            <textarea class="form-control" name="description_en" id="edit_description_en" rows="3"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الصورة الحالية</label>
                            <div id="current_image_container"></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">تغيير الصورة</label>
                            <input type="file" class="form-control" name="image" accept="image/*">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الرابط</label>
                            <input type="url" class="form-control" name="link" id="edit_link">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الموقع</label>
                                <select class="form-select" name="position" id="edit_position">
                                    <option value="header">الرأس</option>
                                    <option value="sidebar">الشريط الجانبي</option>
                                    <option value="footer">التذييل</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">نشط</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="edit_is_active">
                                    <label class="form-check-label">نعم</label>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">تاريخ البداية</label>
                                <input type="date" class="form-control" name="start_date" id="edit_start_date">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">تاريخ النهاية</label>
                                <input type="date" class="form-control" name="end_date" id="edit_end_date">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">تحديث الإعلان</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
    <script>
        function editAd(adId) {
            // جلب بيانات الإعلان وتعبئة النموذج
            fetch(`../api/ads.php?id=${adId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const ad = data.ad;
                        document.getElementById('edit_ad_id').value = ad.id;
                        document.getElementById('edit_title_ar').value = ad.title_ar;
                        document.getElementById('edit_title_en').value = ad.title_en || '';
                        document.getElementById('edit_description_ar').value = ad.description_ar || '';
                        document.getElementById('edit_description_en').value = ad.description_en || '';
                        document.getElementById('edit_link').value = ad.link || '';
                        document.getElementById('edit_position').value = ad.position || '';
                        document.getElementById('edit_is_active').checked = ad.is_active == 1;
                        document.getElementById('edit_start_date').value = ad.start_date || '';
                        document.getElementById('edit_end_date').value = ad.end_date || '';
                        document.getElementById('edit_current_image').value = ad.image || '';

                        const container = document.getElementById('current_image_container');
                        if (ad.image) {
                            container.innerHTML = `<img src="../assets/uploads/${ad.image}" alt="إعلان" width="100" height="100" class="rounded">`;
                        } else {
                            container.innerHTML = '<span class="text-muted">لا توجد صورة</span>';
                        }

                        new bootstrap.Modal(document.getElementById('editAdModal')).show();
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function deleteAd(adId) {
            if (confirm('هل أنت متأكد من حذف هذا الإعلان؟')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';

                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete';

                const adIdInput = document.createElement('input');
                adIdInput.type = 'hidden';
                adIdInput.name = 'ad_id';
                adIdInput.value = adId;

                form.appendChild(actionInput);
                form.appendChild(adIdInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>

    <?php include 'includes/footer.php'; ?>

</body>
</html>

