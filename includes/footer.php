<footer class="footer bg-dark text-white py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <h5 class="mb-3">
                    <i class="fas fa-futbol me-2"></i>نظام حجوزات الملاعب
                </h5>
                <p class="text-muted">أفضل نظام لإدارة وحجز الملاعب الرياضية بكل سهولة وأمان.</p>
                <div class="social-links">
                    <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-facebook"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-6 mb-4">
                <h6 class="mb-3">روابط سريعة</h6>
                <ul class="list-unstyled">
                    <li><a href="index.php" class="text-muted">الرئيسية</a></li>
                    <li><a href="stadiums.php" class="text-muted">الملاعب</a></li>
                    <li><a href="about.php" class="text-muted">عن النظام</a></li>
                    <li><a href="contact.php" class="text-muted">اتصل بنا</a></li>
                </ul>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <h6 class="mb-3">الحساب</h6>
                <ul class="list-unstyled">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li><a href="profile.php" class="text-muted">الملف الشخصي</a></li>
                        <li><a href="my-bookings.php" class="text-muted">حجوزاتي</a></li>
                    <?php else: ?>
                        <li><a href="login.php" class="text-muted">تسجيل الدخول</a></li>
                        <li><a href="register.php" class="text-muted">إنشاء حساب</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <h6 class="mb-3">معلومات الاتصال</h6>
                <ul class="list-unstyled text-muted">
                    <li><i class="fas fa-phone me-2"></i> +968 500 000 000</li>
                    <li><i class="fas fa-envelope me-2"></i> info@stadium.com</li>
                    <li><i class="fas fa-map-marker-alt me-2"></i> الرياض، السعودية</li>
                </ul>
            </div>
        </div>
        
        <hr class="bg-secondary">
        
        <div class="row">
            <div class="col-md-6">
                <p class="text-muted mb-0">&copy; 2023 نظام حجوزات الملاعب. جميع الحقوق محفوظة.</p>
            </div>
            <div class="col-md-6 text-md-end">
                <a href="#" class="text-muted me-3">شروط الاستخدام</a>
                <a href="#" class="text-muted">سياسة الخصوصية</a>
            </div>
        </div>
    </div>
</footer>