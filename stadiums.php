<?php
require_once 'config/environment.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

try {
    $db = $GLOBALS['db'];
    
    // جلب جميع الملاعب النشطة
    $query = "SELECT * FROM stadiums WHERE status = 'active' ORDER BY created_at DESC";
    $stmt = $db->query($query);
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
    
} catch(PDOException $e) {
    $error = "حدث خطأ في جلب البيانات";
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملاعب - نظام حجوزات الملاعب</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Header -->
    <?php include 'includes/header.php'; ?>

    <!-- Page Header -->
    <section class="page-header bg-primary text-white py-5">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center">
                    <h1 class="display-4">جميع الملاعب</h1>
                    <p class="lead">اختر الملعب المناسب واحجز وقتك المفضل</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Stadiums Grid -->
    <section class="py-5">
        <div class="container">
            <!-- Filters -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <select class="form-select" id="sportFilter">
                        <option value="all">جميع أنواع الرياضة</option>
                        <option value="football">كرة قدم</option>
                        <option value="padel">بادل</option>
                        <option value="both">كلاهما</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <select class="form-select" id="priceFilter">
                        <option value="all">جميع الأسعار</option>
                        <option value="0-100">حتى 100 ر.ع</option>
                        <option value="100-200">100 - 200 ر.ع</option>
                        <option value="200+">أكثر من 200 ر.ع</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" class="form-control" id="searchInput" placeholder="ابحث عن ملعب...">
                </div>
            </div>

            <!-- Stadiums -->
            <div class="row" id="stadiumsGrid">
                <?php foreach ($stadiums as $stadium): ?>
                <div class="col-lg-4 col-md-6 mb-4 stadium-item" 
                     data-sport="<?php echo $stadium['sport_type']; ?>"
                     data-price="<?php echo $stadium['price_per_hour']; ?>"
                     data-name="<?php echo strtolower($stadium['name_ar']); ?>">
                    <div class="card stadium-card h-100">
                        <?php
                        $images = $stadium['images'] ? json_decode($stadium['images'], true) : [];
                        $mainImage = !empty($images) ? $images[0] : 'assets/images/default-stadium.jpg';
                        ?>
                        <img src="<?php echo $mainImage; ?>" class="card-img-top" alt="<?php echo $stadium['name_ar']; ?>" style="height: 250px; object-fit: cover;">
                        
                        <div class="card-body">
                            <h5 class="card-title"><?php echo $stadium['name_ar']; ?></h5>
                            <p class="card-text text-muted">
                                <i class="fas fa-map-marker-alt me-2"></i><?php echo $stadium['location_ar']; ?>
                            </p>
                            <p class="card-text"><?php echo substr($stadium['description_ar'], 0, 100); ?>...</p>
                            
                            <!-- الخدمات -->
                            <div class="stadium-amenities mb-3">
                                <?php foreach ($stadium['amenities'] as $amenity): ?>
                                <span class="badge bg-light text-dark me-1 mb-1" title="<?php echo $amenity['name_ar']; ?>">
                                    <i class="fas fa-<?php echo $amenity['icon']; ?> me-1"></i>
                                    <?php echo $amenity['name_ar']; ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- المعلومات -->
                            <div class="stadium-info mb-3">
                                <span class="badge bg-primary me-1">
                                    <?php
                                    $sportType = [
                                        'football' => 'كرة قدم',
                                        'padel' => 'بادل', 
                                        'both' => 'كرة قدم وبادل'
                                    ][$stadium['sport_type']];
                                    echo $sportType;
                                    ?>
                                </span>
                                <span class="badge bg-success">
                                    <?php echo HelperFunctions::formatPrice($stadium['price_per_hour']); ?> / ساعة
                                </span>
                            </div>
                            
                            <!-- الأزرار -->
                            <div class="d-flex justify-content-between align-items-center">
                                <a href="booking.php?stadium_id=<?php echo $stadium['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-calendar-plus me-2"></i>احجز الآن
                                </a>
                                <button class="btn btn-outline-secondary" onclick="viewStadiumDetails(<?php echo $stadium['id']; ?>)">
                                    <i class="fas fa-info-circle me-2"></i>تفاصيل
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- No Results -->
            <div id="noResults" class="text-center py-5" style="display: none;">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h4 class="text-muted">لم يتم العثور على ملاعب</h4>
                <p class="text-muted">جرب تعديل عوامل التصفية أو البحث</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Stadium Details Modal -->
    <div class="modal fade" id="stadiumDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تفاصيل الملعب</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="stadiumDetailsContent">
                    <!-- سيتم ملؤه بالبيانات -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // التصفية والبحث
        document.addEventListener('DOMContentLoaded', function() {
            const sportFilter = document.getElementById('sportFilter');
            const priceFilter = document.getElementById('priceFilter');
            const searchInput = document.getElementById('searchInput');
            const stadiumItems = document.querySelectorAll('.stadium-item');
            const noResults = document.getElementById('noResults');
            
            function filterStadiums() {
                const sportValue = sportFilter.value;
                const priceValue = priceFilter.value;
                const searchValue = searchInput.value.toLowerCase();
                
                let visibleCount = 0;
                
                stadiumItems.forEach(item => {
                    const sportType = item.dataset.sport;
                    const price = parseFloat(item.dataset.price);
                    const name = item.dataset.name;
                    
                    let sportMatch = sportValue === 'all' || sportType === sportValue;
                    let priceMatch = true;
                    let searchMatch = name.includes(searchValue);
                    
                    if (priceValue !== 'all') {
                        if (priceValue === '0-100') {
                            priceMatch = price <= 100;
                        } else if (priceValue === '100-200') {
                            priceMatch = price > 100 && price <= 200;
                        } else if (priceValue === '200+') {
                            priceMatch = price > 200;
                        }
                    }
                    
                    if (sportMatch && priceMatch && searchMatch) {
                        item.style.display = 'block';
                        visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                });
                
                noResults.style.display = visibleCount === 0 ? 'block' : 'none';
            }
            
            sportFilter.addEventListener('change', filterStadiums);
            priceFilter.addEventListener('change', filterStadiums);
            searchInput.addEventListener('input', filterStadiums);
        });
        
        // عرض تفاصيل الملعب
        async function viewStadiumDetails(stadiumId) {
            try {
                const response = await fetch(`api/stadiums.php?id=${stadiumId}`);
                const stadium = await response.json();
                
                if (stadium.error) {
                    alert(stadium.error);
                    return;
                }
                
                const modalContent = document.getElementById('stadiumDetailsContent');
                modalContent.innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <img src="${stadium.images ? JSON.parse(stadium.images)[0] : 'assets/images/default-stadium.jpg'}" 
                                 class="img-fluid rounded" alt="${stadium.name_ar}">
                        </div>
                        <div class="col-md-6">
                            <h4>${stadium.name_ar}</h4>
                            <p class="text-muted">
                                <i class="fas fa-map-marker-alt me-2"></i>${stadium.location_ar}
                            </p>
                            <p>${stadium.description_ar}</p>
                            
                            <div class="mb-3">
                                <strong>السعر:</strong> ${stadium.price_per_hour} ر.ع/ساعة
                            </div>
                            
                            <div class="mb-3">
                                <strong>نوع الرياضة:</strong> 
                                ${stadium.sport_type === 'both' ? 'كرة قدم وبادل' : 
                                  stadium.sport_type === 'football' ? 'كرة قدم' : 'بادل'}
                            </div>
                            
                            <div class="mb-3">
                                <strong>الخدمات:</strong>
                                <div class="mt-2">
                                    ${stadium.amenities.map(amenity => 
                                        `<span class="badge bg-light text-dark me-1 mb-1">
                                            <i class="fas fa-${amenity.icon} me-1"></i>${amenity.name_ar}
                                        </span>`
                                    ).join('')}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="text-center mt-4">
                        <a href="booking.php?stadium_id=${stadium.id}" class="btn btn-primary btn-lg">
                            <i class="fas fa-calendar-plus me-2"></i>احجز هذا الملعب
                        </a>
                    </div>
                `;
                
                const modal = new bootstrap.Modal(document.getElementById('stadiumDetailsModal'));
                modal.show();
                
            } catch (error) {
                console.error('Error loading stadium details:', error);
                alert('حدث خطأ في تحميل البيانات');
            }
        }
    </script>
</body>
</html>