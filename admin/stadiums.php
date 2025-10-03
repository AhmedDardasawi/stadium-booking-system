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
    
    // جلب جميع الملاعب
    $query = "SELECT * FROM stadiums ORDER BY created_at DESC";
    $stmt = $db->query($query);
    $stadiums = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // جلب الخدمات
    $amenitiesQuery = "SELECT * FROM amenities";
    $amenitiesStmt = $db->query($amenitiesQuery);
    $allAmenities = $amenitiesStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "حدث خطأ في جلب البيانات";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db->beginTransaction();
    try {
        if (isset($_POST['add_stadium'])) {
            $name_ar = sanitize($_POST['name_ar']);
            $description_ar = sanitize($_POST['description_ar']);
            $location_ar = sanitize($_POST['location_ar']);
            $price_per_hour = sanitize($_POST['price_per_hour']);
            $sport_type = sanitize($_POST['sport_type']);
            $amenities = $_POST['amenities'] ?? [];

            $query = "INSERT INTO stadiums (name_ar, description_ar, location_ar, price_per_hour, sport_type, created_by)
                     VALUES (:name_ar, :description_ar, :location_ar, :price_per_hour, :sport_type, :created_by)";
            $stmt = $db->prepare($query);

            $userId = $_SESSION['user_id'];

            $stmt->bindParam(':name_ar', $name_ar);
            $stmt->bindParam(':description_ar', $description_ar);
            $stmt->bindParam(':location_ar', $location_ar);
            $stmt->bindParam(':price_per_hour', $price_per_hour);
            $stmt->bindParam(':sport_type', $sport_type);
            $stmt->bindParam(':created_by', $userId);

            if ($stmt->execute()) {
                $stadiumId = $db->lastInsertId();

                // إضافة الخدمات
                foreach ($amenities as $amenityId) {
                    $amenityQuery = "INSERT INTO stadium_amenities (stadium_id, amenity_id) VALUES (:stadium_id, :amenity_id)";
                    $amenityStmt = $db->prepare($amenityQuery);
                    $amenityStmt->bindParam(':stadium_id', $stadiumId);
                    $amenityStmt->bindParam(':amenity_id', $amenityId);
                    $amenityStmt->execute();
                }

                HelperFunctions::setMessage('success', 'تم إضافة الملعب بنجاح');
                $db->commit();
                header('Location: stadiums.php');
                exit;
            }
        } elseif (isset($_POST['edit_stadium'])) {
            $stadiumId = intval($_POST['stadium_id']);
            $name_ar = sanitize($_POST['name_ar']);
            $description_ar = sanitize($_POST['description_ar']);
            $location_ar = sanitize($_POST['location_ar']);
            $price_per_hour = sanitize($_POST['price_per_hour']);
            $sport_type = sanitize($_POST['sport_type']);
            $amenities = $_POST['amenities'] ?? [];

            $updateQuery = "UPDATE stadiums SET name_ar = :name_ar, description_ar = :description_ar, location_ar = :location_ar, price_per_hour = :price_per_hour, sport_type = :sport_type WHERE id = :id";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->bindParam(':name_ar', $name_ar);
            $updateStmt->bindParam(':description_ar', $description_ar);
            $updateStmt->bindParam(':location_ar', $location_ar);
            $updateStmt->bindParam(':price_per_hour', $price_per_hour);
            $updateStmt->bindParam(':sport_type', $sport_type);
            $updateStmt->bindParam(':id', $stadiumId);

            if ($updateStmt->execute()) {
                // حذف الخدمات القديمة
                $deleteAmenitiesStmt = $db->prepare("DELETE FROM stadium_amenities WHERE stadium_id = ?");
                $deleteAmenitiesStmt->execute([$stadiumId]);

                // إضافة الخدمات الجديدة
                foreach ($amenities as $amenityId) {
                    $amenityQuery = "INSERT INTO stadium_amenities (stadium_id, amenity_id) VALUES (:stadium_id, :amenity_id)";
                    $amenityStmt = $db->prepare($amenityQuery);
                    $amenityStmt->bindParam(':stadium_id', $stadiumId);
                    $amenityStmt->bindParam(':amenity_id', $amenityId);
                    $amenityStmt->execute();
                }

                HelperFunctions::setMessage('success', 'تم تحديث بيانات الملعب بنجاح');
                $db->commit();
                header('Location: stadiums.php');
                exit;
            }
        } elseif (isset($_POST['delete_stadium'])) {
            $stadiumId = intval($_POST['stadium_id']);

            // حذف الخدمات المرتبطة
            $deleteAmenitiesStmt = $db->prepare("DELETE FROM stadium_amenities WHERE stadium_id = ?");
            $deleteAmenitiesStmt->execute([$stadiumId]);

            // حذف الملعب
            $deleteStadiumStmt = $db->prepare("DELETE FROM stadiums WHERE id = ?");
            if ($deleteStadiumStmt->execute([$stadiumId])) {
                HelperFunctions::setMessage('success', 'تم حذف الملعب بنجاح');
                $db->commit();
                header('Location: stadiums.php');
                exit;
            }
        }
    } catch(PDOException $e) {
        $db->rollBack();
        $error = "حدث خطأ في معالجة الطلب";
    }
}
?>
<?php include 'includes/header.php'; ?>
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">إدارة الملاعب</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStadiumModal">
                        <i class="fas fa-plus me-2"></i>إضافة ملعب
                    </button>
                </div>

                <?php echo HelperFunctions::showMessage(); ?>

                <!-- جدول الملاعب -->
                <div class="card shadow">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>اسم الملعب</th>
                                        <th>الموقع</th>
                                        <th>السعر/ساعة</th>
                                        <th>نوع الرياضة</th>
                                        <th>الحالة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($stadiums as $stadium): ?>
                                    <tr>
                                        <td><?php echo $stadium['id']; ?></td>
                                        <td>
                                            <strong><?php echo $stadium['name_ar']; ?></strong>
                                            <?php if ($stadium['name_en']): ?>
                                                <br><small class="text-muted"><?php echo $stadium['name_en']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $stadium['location_ar']; ?></td>
                                        <td><?php echo HelperFunctions::formatPrice($stadium['price_per_hour']); ?></td>
                                        <td>
                                            <?php
                                            $sportTypeText = [
                                                'football' => 'كرة قدم',
                                                'padel' => 'بادل',
                                                'both' => 'كلاهما'
                                            ][$stadium['sport_type']];
                                            echo $sportTypeText;
                                            ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $stadium['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                <?php echo $stadium['status'] == 'active' ? 'نشط' : 'غير نشط'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="editStadium(<?php echo $stadium['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteStadium(<?php echo $stadium['id']; ?>)">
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

    <!-- مودال إضافة ملعب -->
    <div class="modal fade" id="addStadiumModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة ملعب جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">اسم الملعب (عربي)</label>
                                <input type="text" class="form-control" name="name_ar" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">اسم الملعب (إنجليزي)</label>
                                <input type="text" class="form-control" name="name_en">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">الوصف (عربي)</label>
                            <textarea class="form-control" name="description_ar" rows="3" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">الموقع (عربي)</label>
                            <input type="text" class="form-control" name="location_ar" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">السعر لكل ساعة (ر.ع)</label>
                                <input type="number" class="form-control" name="price_per_hour" step="0.01" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">نوع الرياضة</label>
                                <select class="form-select" name="sport_type" required>
                                    <option value="football">كرة قدم فقط</option>
                                    <option value="padel">بادل فقط</option>
                                    <option value="both">كلاهما</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">الخدمات المتاحة</label>
                            <div class="row">
                                <?php foreach ($allAmenities as $amenity): ?>
                                <div class="col-md-4 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="amenities[]" value="<?php echo $amenity['id']; ?>" id="amenity_<?php echo $amenity['id']; ?>">
                                        <label class="form-check-label" for="amenity_<?php echo $amenity['id']; ?>">
                                            <i class="fas fa-<?php echo $amenity['icon']; ?> me-1"></i>
                                            <?php echo $amenity['name_ar']; ?>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" name="add_stadium" class="btn btn-primary">إضافة الملعب</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin.js"></script>
    <script>
        let editModal;
        let deleteModal;
        let currentEditStadiumId = null;
        let currentDeleteStadiumId = null;

        function openEditModal(stadium) {
            currentEditStadiumId = stadium.id;
            document.getElementById('edit_name_ar').value = stadium.name_ar;
            document.getElementById('edit_name_en').value = stadium.name_en || '';
            document.getElementById('edit_description_ar').value = stadium.description_ar;
            document.getElementById('edit_location_ar').value = stadium.location_ar;
            document.getElementById('edit_price_per_hour').value = stadium.price_per_hour;
            document.getElementById('edit_sport_type').value = stadium.sport_type;

            // Uncheck all amenities first
            const amenityCheckboxes = document.querySelectorAll('#editStadiumModal input[name="amenities[]"]');
            amenityCheckboxes.forEach(cb => cb.checked = false);

            // Check amenities that belong to this stadium
            if (stadium.amenities && Array.isArray(stadium.amenities)) {
                stadium.amenities.forEach(aid => {
                    const cb = document.querySelector(`#editStadiumModal input[name="amenities[]"][value="${aid}"]`);
                    if (cb) cb.checked = true;
                });
            }

            editModal.show();
        }

        function editStadium(stadiumId) {
            // Fetch stadium data from PHP variable or via AJAX
            const stadium = stadiumsData.find(s => s.id == stadiumId);
            if (!stadium) {
                alert('لم يتم العثور على بيانات الملعب');
                return;
            }
            openEditModal(stadium);
        }

        function openDeleteModal(stadiumId) {
            currentDeleteStadiumId = stadiumId;
            deleteModal.show();
        }

        function deleteStadium(stadiumId) {
            openDeleteModal(stadiumId);
        }

        document.addEventListener('DOMContentLoaded', function () {
            editModal = new bootstrap.Modal(document.getElementById('editStadiumModal'));
            deleteModal = new bootstrap.Modal(document.getElementById('deleteStadiumModal'));

            document.getElementById('editStadiumForm').addEventListener('submit', function (e) {
                e.preventDefault();
                const form = e.target;
                const formData = new FormData(form);
                formData.append('edit_stadium', '1');
                formData.append('stadium_id', currentEditStadiumId);

                fetch('', {
                    method: 'POST',
                    body: formData
                }).then(response => response.text())
                  .then(data => {
                      location.reload();
                  }).catch(err => {
                      alert('حدث خطأ أثناء تحديث الملعب');
                  });
            });

            document.getElementById('deleteStadiumForm').addEventListener('submit', function (e) {
                e.preventDefault();
                const form = e.target;
                const formData = new FormData(form);
                formData.append('delete_stadium', '1');
                formData.append('stadium_id', currentDeleteStadiumId);

                fetch('', {
                    method: 'POST',
                    body: formData
                }).then(response => response.text())
                  .then(data => {
                      location.reload();
                  }).catch(err => {
                      alert('حدث خطأ أثناء حذف الملعب');
                  });
            });
        });

        // Stadiums data from PHP for JS usage
        const stadiumsData = <?php
            $stadiumsWithAmenities = [];
            foreach ($stadiums as $stadium) {
                $stmt = $db->prepare("SELECT amenity_id FROM stadium_amenities WHERE stadium_id = ?");
                $stmt->execute([$stadium['id']]);
                $amenities = $stmt->fetchAll(PDO::FETCH_COLUMN);
                $stadium['amenities'] = $amenities;
                $stadiumsWithAmenities[] = $stadium;
            }
            echo json_encode($stadiumsWithAmenities);
        ?>;
    </script>

    <!-- مودال تعديل ملعب -->
    <div class="modal fade" id="editStadiumModal" tabindex="-1" aria-labelledby="editStadiumModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="editStadiumForm" method="POST" action="">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editStadiumModalLabel">تعديل ملعب</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">اسم الملعب (عربي)</label>
                                <input type="text" class="form-control" name="name_ar" id="edit_name_ar" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">اسم الملعب (إنجليزي)</label>
                                <input type="text" class="form-control" name="name_en" id="edit_name_en">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الوصف (عربي)</label>
                            <textarea class="form-control" name="description_ar" id="edit_description_ar" rows="3" required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الموقع (عربي)</label>
                            <input type="text" class="form-control" name="location_ar" id="edit_location_ar" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">السعر لكل ساعة (ر.ع)</label>
                                <input type="number" class="form-control" name="price_per_hour" id="edit_price_per_hour" step="0.01" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">نوع الرياضة</label>
                                <select class="form-select" name="sport_type" id="edit_sport_type" required>
                                    <option value="football">كرة قدم فقط</option>
                                    <option value="padel">بادل فقط</option>
                                    <option value="both">كلاهما</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">الخدمات المتاحة</label>
                            <div class="row">
                                <?php foreach ($allAmenities as $amenity): ?>
                                <div class="col-md-4 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="amenities[]" value="<?php echo $amenity['id']; ?>" id="edit_amenity_<?php echo $amenity['id']; ?>">
                                        <label class="form-check-label" for="edit_amenity_<?php echo $amenity['id']; ?>">
                                            <i class="fas fa-<?php echo $amenity['icon']; ?> me-1"></i>
                                            <?php echo $amenity['name_ar']; ?>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary">حفظ التعديلات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- مودال حذف ملعب -->
    <div class="modal fade" id="deleteStadiumModal" tabindex="-1" aria-labelledby="deleteStadiumModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="deleteStadiumForm" method="POST" action="">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteStadiumModalLabel">حذف ملعب</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>
                    <div class="modal-body">
                        <p>هل أنت متأكد من حذف هذا الملعب؟</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-danger">حذف</button>
                    </div>
                </form>
            </div>
        </div>


<?php include 'includes/footer.php'; ?>
