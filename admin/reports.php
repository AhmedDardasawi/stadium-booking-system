<?php
require_once 'includes/header.php';
?>

<div class="page-header">
  <h3 class="page-title">تقارير النظام</h3>
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="index.php">الرئيسية</a></li>
      <li class="breadcrumb-item active" aria-current="page">التقارير</li>
    </ol>
  </nav>
</div>

<!-- بطاقات الإحصائيات -->
<div class="row" id="stats-cards">
  <div class="col-md-3 stretch-card grid-margin">
    <div class="card bg-gradient-primary card-img-holder text-white">
      <div class="card-body">
        <img src="assets/images/dashboard/circle.svg" class="card-img-absolute" alt="circle-image" />
        <h4 class="font-weight-normal mb-3">إجمالي الحجوزات
          <i class="mdi mdi-calendar-multiple mdi-24px float-start"></i>
        </h4>
        <h2 class="mb-5" id="total-bookings">0</h2>
        <h6 class="card-text">جميع الحجوزات</h6>
      </div>
    </div>
  </div>
  
  <div class="col-md-3 stretch-card grid-margin">
    <div class="card bg-gradient-success card-img-holder text-white">
      <div class="card-body">
        <img src="assets/images/dashboard/circle.svg" class="card-img-absolute" alt="circle-image" />
        <h4 class="font-weight-normal mb-3">الحجوزات النشطة
          <i class="mdi mdi-check-circle mdi-24px float-start"></i>
        </h4>
        <h2 class="mb-5" id="active-bookings">0</h2>
        <h6 class="card-text">حجوزات مؤكدة</h6>
      </div>
    </div>
  </div>
  
  <div class="col-md-3 stretch-card grid-margin">
    <div class="card bg-gradient-warning card-img-holder text-white">
      <div class="card-body">
        <img src="assets/images/dashboard/circle.svg" class="card-img-absolute" alt="circle-image" />
        <h4 class="font-weight-normal mb-3">في انتظار المراجعة
          <i class="mdi mdi-clock mdi-24px float-start"></i>
        </h4>
        <h2 class="mb-5" id="pending-bookings">0</h2>
        <h6 class="card-text">حجوزات تنتظر الموافقة</h6>
      </div>
    </div>
  </div>
  
  <div class="col-md-3 stretch-card grid-margin">
    <div class="card bg-gradient-info card-img-holder text-white">
      <div class="card-body">
        <img src="assets/images/dashboard/circle.svg" class="card-img-absolute" alt="circle-image" />
        <h4 class="font-weight-normal mb-3">إجمالي الإيرادات
          <i class="mdi mdi-currency-usd mdi-24px float-start"></i>
        </h4>
        <h2 class="mb-5" id="total-revenue">0 ر.ع</h2>
        <h6 class="card-text">إجمالي الدخل</h6>
      </div>
    </div>
  </div>
</div>

<!-- آخر الحجوزات -->
<div class="row">
  <div class="col-12 grid-margin">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">آخر الحجوزات</h4>
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr>
                <th>اسم العميل</th>
                <th>الملعب</th>
                <th>التاريخ والوقت</th>
                <th>المبلغ</th>
                <th>الحالة</th>
                <th>الإجراءات</th>
              </tr>
            </thead>
            <tbody id="recent-bookings">
              <tr><td colspan="6" class="text-center">جارٍ تحميل البيانات...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
async function fetchReports() {
  try {
    const response = await fetch('../api/reports.php');
    if (!response.ok) throw new Error('Network response was not ok');
    const data = await response.json();

    document.getElementById('total-bookings').textContent = data.totalBookings;
    document.getElementById('active-bookings').textContent = data.activeBookings;
    document.getElementById('pending-bookings').textContent = data.pendingBookings;
    document.getElementById('total-revenue').textContent = new Intl.NumberFormat('ar-OM', { style: 'currency', currency: 'OMR' }).format(data.totalRevenue);

    const recentBookingsTbody = document.getElementById('recent-bookings');
    recentBookingsTbody.innerHTML = '';

    if (data.recentBookings.length === 0) {
      recentBookingsTbody.innerHTML = '<tr><td colspan="6" class="text-center">لا توجد حجوزات حديثة</td></tr>';
    } else {
      data.recentBookings.forEach(booking => {
        const tr = document.createElement('tr');

        const statusClass = booking.status === 'confirmed' ? 'success' : (booking.status === 'pending' ? 'warning' : 'danger');
        const statusText = booking.status === 'confirmed' ? 'مؤكد' : (booking.status === 'pending' ? 'في الانتظار' : 'ملغي');

        tr.innerHTML = `
          <td>${booking.user_name}</td>
          <td>${booking.stadium_name}</td>
          <td>${booking.booking_date} ${booking.start_time}</td>
          <td>${new Intl.NumberFormat('ar-OM', { style: 'currency', currency: 'OMR' }).format(booking.total_amount)}</td>
          <td><span class="badge bg-${statusClass}">${statusText}</span></td>
          <td><a href="bookings.php?id=${booking.id}" class="btn btn-sm btn-outline-primary">عرض</a></td>
        `;
        recentBookingsTbody.appendChild(tr);
      });
    }
  } catch (error) {
    console.error('Error fetching reports:', error);
    const recentBookingsTbody = document.getElementById('recent-bookings');
    recentBookingsTbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger">فشل تحميل البيانات</td></tr>';
  }
}

document.addEventListener('DOMContentLoaded', fetchReports);
</script>

<?php
require_once 'includes/footer.php';
?>
