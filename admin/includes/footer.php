<?php
// admin/includes/footer.php - تذييل الصفحة للوحة التحكم
?>
  <!-- تذييل الصفحة -->
          <footer class="footer">
            <div class="d-sm-flex justify-content-center justify-content-sm-between">
              <span class="text-muted text-center text-sm-left d-block d-sm-inline-block">
                نظام إدارة حجوزات الملاعب © 2023
              </span>
            </div>
          </footer>
        </div>
      </div>
    </div>

    <!-- JavaScript -->
    <script src="assets/vendors/js/vendor.bundle.base.js"></script>
    <script src="assets/vendors/chart.js/chart.umd.js"></script>
    <script src="assets/vendors/bootstrap-datepicker/bootstrap-datepicker.min.js"></script>
    <script src="assets/js/off-canvas.js"></script>
    <script src="assets/js/hoverable-collapse.js"></script>
    <script src="assets/js/misc.js"></script>
    <script src="assets/js/settings.js"></script>
    <script src="assets/js/todolist.js"></script>
    <script src="assets/js/jquery.cookie.js"></script>
    <script src="assets/js/dashboard.js"></script>
    
    <!-- JavaScript مخصص للنظام -->
    
  </body>
</html>
    <!-- JavaScript مخصص للنظام -->
    



<script>
// عرض الوقت الحالي في التذييل
function updateCurrentTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('ar-SA', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
    const dateString = now.toLocaleDateString('ar-SA', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    document.getElementById('current-time').textContent = dateString + ' - ' + timeString;
}

// تحديث الوقت كل ثانية
setInterval(updateCurrentTime, 1000);
updateCurrentTime(); // التشغيل الأولي
</script>