<?php
require_once 'config/environment.php';

require_once 'includes/auth.php';
require_once 'includes/functions.php';

// جلب الملاعب المميزة
try {
    $db = $GLOBALS['db'];
    $query = "SELECT * FROM stadiums WHERE status = 'active' ORDER BY created_at DESC LIMIT 6";
    $stmt = $db->query($query);
    $featuredStadiums = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $featuredStadiums = [];
    error_log("Error loading featured stadiums: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام حجوزات الملاعب - الرئيسية</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>
<body>
    <!-- Header -->
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center min-vh-80">
                <div class="col-lg-6">
                    <h1 class="hero-title">احجز ملعبك المفضل بسهولة</h1>
                    <p class="hero-subtitle">أفضل الملاعب الرياضية مع كافة الخدمات والمرافق</p>
                    <div class="hero-buttons">
                        <a href="stadiums.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-search me-2"></i>استعرض الملاعب
                        </a>
                        <a href="stadiums.php" class="btn btn-outline-primary btn-lg">
                            <i class="fas fa-calendar-alt me-2"></i>احجز الآن
                        </a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image">
                        <img src="assets/images/hero-stadium.jpg" alt="ملعب رياضي" class="img-fluid rounded-3" 
                             onerror="this.src='assets/images/default-stadium.jpg'">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">لماذا تختار نظامنا؟</h2>
                <p class="section-subtitle">نوفر لك أفضل تجربة حجز</p>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="feature-card text-center">
                        <div class="feature-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h4>حجز سريع</h4>
                        <p>احجز ملعبك في دقائق معدودة</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-card text-center">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4>آمن ومضمون</h4>
                        <p>دفع آمن وتأكيد فوري</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-card text-center">
                        <div class="feature-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h4>دعم فني</h4>
                        <p>خدمة عملاء على مدار الساعة</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stadiums Section -->
    <section class="stadiums-section py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-5">
                <div>
                    <h2 class="section-title">أشهر الملاعب</h2>
                    <p class="section-subtitle">اختَر من بين أفضل الملاعب</p>
                </div>
                <a href="stadiums.php" class="btn btn-outline-primary">عرض الكل</a>
            </div>
            <div class="row" id="featured-stadiums">
                <?php if (empty($featuredStadiums)): ?>
                    <div class="col-12 text-center py-5">
                        <i class="fas fa-futbol fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">لا توجد ملاعب متاحة حالياً</h4>
                        <p class="text-muted">سيتم إضافة الملاعب قريباً</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($featuredStadiums as $stadium): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card stadium-card h-100">
                            <?php
                            $images = $stadium['images'] ? json_decode($stadium['images'], true) : [];
                            $mainImage = !empty($images) ? $images[0] : 'assets/images/default-stadium.jpg';
                            $sportType = $stadium['sport_type'] === 'both' ? 'كرة قدم وبادل' : 
                                        ($stadium['sport_type'] === 'football' ? 'كرة قدم' : 'بادل');
                            ?>
                            <img src="<?php echo $mainImage; ?>" class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($stadium['name_ar']); ?>"
                                 style="height: 250px; object-fit: cover;"
                                 onerror="this.src='assets/images/default-stadium.jpg'">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($stadium['name_ar']); ?></h5>
                                <p class="card-text text-muted">
                                    <i class="fas fa-map-marker-alt me-2"></i>
                                    <?php echo htmlspecialchars($stadium['location_ar']); ?>
                                </p>
                                <p class="card-text">
                                    <?php 
                                    $description = $stadium['description_ar'] ?? '';
                                    echo strlen($description) > 100 ? substr($description, 0, 100) . '...' : $description;
                                    ?>
                                </p>
                                <div class="stadium-features mb-3">
                                    <span class="badge bg-primary me-1"><?php echo $sportType; ?></span>
                                    <span class="badge bg-success"><?php echo $stadium['price_per_hour']; ?> ر.ع/ساعة</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <a href="booking.php?stadium_id=<?php echo $stadium['id']; ?>" class="btn btn-primary">
                                        <i class="fas fa-calendar-plus me-2"></i>احجز الآن
                                    </a>
                                    <a href="stadiums.php?id=<?php echo $stadium['id']; ?>" class="btn btn-outline-secondary">
                                        <i class="fas fa-info-circle me-2"></i>تفاصيل
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>