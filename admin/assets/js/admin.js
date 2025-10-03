// دوال JavaScript لإدارة لوحة التحكم
class AdminDashboard {
    constructor() {
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.loadCharts();
    }
    
    setupEventListeners() {
        // إضافة أي event listeners إضافية
    }
    
    loadCharts() {
        // تحميل الرسوم البيانية (يمكن إضافة مكتبة مثل Chart.js)
        console.log('Loading admin charts...');
    }
    
    // دالة لتحديث الإحصائيات
    updateStats() {
        // تحديث الإحصائيات في الوقت الحقيقي
    }
    
    // دالة للبحث في الجداول
    searchTable(tableId, searchInputId) {
        const table = document.getElementById(tableId);
        const searchInput = document.getElementById(searchInputId);
        
        if (!table || !searchInput) return;
        
        searchInput.addEventListener('input', function() {
            const filter = this.value.toLowerCase();
            const rows = table.getElementsByTagName('tr');
            
            for (let i = 1; i < rows.length; i++) {
                const row = rows[i];
                const text = row.textContent.toLowerCase();
                
                if (text.includes(filter)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        });
    }
}

// تهيئة لوحة التحكم عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function() {
    new AdminDashboard();
});

// دوال مساعدة عامة
function confirmAction(message) {
    return confirm(message || 'هل أنت متأكد من تنفيذ هذا الإجراء؟');
}

function showLoading() {
    // عرض مؤشر التحميل
    document.body.classList.add('loading');
}

function hideLoading() {
    // إخفاء مؤشر التحميل
    document.body.classList.remove('loading');
}

// إدارة الحجوزات
function updateBookingStatus(bookingId, status) {
    if (!confirmAction('هل أنت متأكد من تغيير حالة الحجز؟')) {
        return;
    }
    
    showLoading();
    
    fetch('../api/admin/update_booking.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            booking_id: bookingId,
            status: status
        })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'حدث خطأ في تحديث الحجز');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        alert('حدث خطأ في الاتصال بالخادم');
    });
}