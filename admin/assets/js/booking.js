class BookingSystem {
    constructor(stadiumData) {
        this.stadium = stadiumData;
        this.selectedDate = null;
        this.selectedTime = null;
        this.selectedSport = 'football';
        this.duration = 1; // ساعة واحدة
        
        this.init();
    }
    
    init() {
        this.generateCalendar();
        this.setupEventListeners();
    }
    
    // إنشاء التقويم
    generateCalendar() {
        const calendar = document.getElementById('calendar');
        const today = new Date();
        const days = ['أحد', 'اثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت'];
        
        let calendarHTML = '<div class="row">';
        
        // عرض 7 أيام قادمة
        for (let i = 0; i < 7; i++) {
            const date = new Date(today);
            date.setDate(today.getDate() + i);
            
            const hijriDate = this.toHijri(date);
            const gregorianDate = date.toLocaleDateString('ar-SA');
            const dateString = date.toISOString().split('T')[0];
            
            calendarHTML += `
                <div class="col calendar-day" data-date="${dateString}">
                    <div class="day-name">${days[date.getDay()]}</div>
                    <div class="day-number fw-bold">${date.getDate()}</div>
                    <div class="hijri-date text-muted small">${hijriDate}</div>
                </div>
            `;
        }
        
        calendarHTML += '</div>';
        calendar.innerHTML = calendarHTML;
        
        // إضافة event listeners لأيام التقويم
        document.querySelectorAll('.calendar-day').forEach(day => {
            day.addEventListener('click', () => {
                this.selectDate(day.dataset.date);
            });
        });
        
        // اختيار اليوم الحالي تلقائياً
        const todayElement = document.querySelector(`[data-date="${today.toISOString().split('T')[0]}"]`);
        if (todayElement) {
            this.selectDate(today.toISOString().split('T')[0]);
        }
    }
    
    // اختيار التاريخ
    selectDate(date) {
        this.selectedDate = date;
        
        // تحديث الواجهة
        document.querySelectorAll('.calendar-day').forEach(day => {
            day.classList.remove('selected', 'active');
        });
        
        const selectedDay = document.querySelector(`[data-date="${date}"]`);
        selectedDay.classList.add('selected', 'active');
        
        // تحميل الأوقات المتاحة
        this.loadTimeSlots(date);
    }
    
    // تحميل الأوقات المتاحة
    async loadTimeSlots(date) {
        const timeSlots = document.getElementById('time-slots');
        timeSlots.innerHTML = '<div class="text-center w-100"><div class="spinner-border"></div></div>';
        
        try {
            // في التطبيق الحقيقي، سيتم جلب الأوقات من السيرفر
            // هذه بيانات تجريبية
            await new Promise(resolve => setTimeout(resolve, 1000));
            
            const slots = this.generateTimeSlots();
            let slotsHTML = '';
            
            slots.forEach(slot => {
                const slotClass = slot.available ? 'available' : 'booked';
                slotsHTML += `
                    <div class="time-slot ${slotClass}" data-time="${slot.time}">
                        ${slot.time}
                        ${slot.available ? '' : '<br><small>محجوز</small>'}
                    </div>
                `;
            });
            
            timeSlots.innerHTML = slotsHTML;
            
            // إضافة event listeners للأوقات
            document.querySelectorAll('.time-slot.available').forEach(slot => {
                slot.addEventListener('click', () => {
                    this.selectTime(slot.dataset.time);
                });
            });
            
        } catch (error) {
            timeSlots.innerHTML = '<div class="text-center text-danger w-100">حدث خطأ في تحميل الأوقات</div>';
        }
    }
    
    // توليد الأوقات (تجريبي)
    generateTimeSlots() {
        const slots = [];
        const startHour = 16; // 4 PM
        const endHour = 23;   // 11 PM
        
        for (let hour = startHour; hour <= endHour; hour++) {
            const time = `${hour.toString().padStart(2, '0')}:00`;
            const available = Math.random() > 0.3; // 70% فرصة للتوفّر
            
            slots.push({
                time: time,
                available: available
            });
        }
        
        return slots;
    }
    
    // اختيار الوقت
    selectTime(time) {
        this.selectedTime = time;
        
        // تحديث الواجهة
        document.querySelectorAll('.time-slot').forEach(slot => {
            slot.classList.remove('selected');
        });
        
        const selectedSlot = document.querySelector(`[data-time="${time}"]`);
        selectedSlot.classList.add('selected');
        
        // عرض ملخص الحجز
        this.showBookingSummary();
    }
    
    // عرض ملخص الحجز
    showBookingSummary() {
        const summary = document.getElementById('booking-summary');
        const selectedDetails = document.getElementById('selected-details');
        const bookingForm = document.getElementById('booking-form');
        const paymentInfo = document.getElementById('payment-info');
        
        const sportName = this.selectedSport === 'football' ? 'كرة القدم' : 'بادل';
        const totalAmount = this.stadium.price_per_hour * this.duration;
        
        selectedDetails.innerHTML = `
            <p><strong>نوع الرياضة:</strong> ${sportName}</p>
            <p><strong>التاريخ:</strong> ${this.selectedDate}</p>
            <p><strong>الوقت:</strong> ${this.selectedTime}</p>
            <p><strong>المدة:</strong> ${this.duration} ساعة</p>
            <p><strong>المبلغ الإجمالي:</strong> ${totalAmount} ر.ع</p>
        `;
        
        summary.style.display = 'block';
        bookingForm.style.display = 'block';
        paymentInfo.style.display = 'block';
    }
    
    // تحويل التاريخ إلى هجري
    toHijri(date) {
        const hijriMonths = ['محرم', 'صفر', 'ربيع الأول', 'ربيع الثاني', 'جمادى الأولى', 'جمادى الآخرة', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذو القعدة', 'ذو الحجة'];
        
        const day = date.getDate();
        const month = hijriMonths[date.getMonth()];
        const year = 1444 + (date.getFullYear() - 2023);
        
        return `${day} ${month} ${year} هـ`;
    }
    
    // إعداد event listeners
    setupEventListeners() {
        // تبديل نوع الرياضة
        document.querySelectorAll('.sport-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.sport-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                this.selectedSport = btn.dataset.sport;
                
                // إعادة تحميل الأوقات إذا كان هناك تاريخ محدد
                if (this.selectedDate) {
                    this.loadTimeSlots(this.selectedDate);
                }
            });
        });
        
        // إرسال نموذج الحجز
        document.getElementById('booking-form').addEventListener('submit', (e) => {
            e.preventDefault();
            this.submitBooking();
        });
    }
    
    // إرسال الحجز
    async submitBooking() {
        const formData = new FormData(document.getElementById('booking-form'));
        const customerNotes = formData.get('customer_notes');
        
        const bookingData = {
            stadium_id: this.stadium.id,
            sport_type: this.selectedSport,
            booking_date: this.selectedDate,
            start_time: this.selectedTime,
            end_time: this.calculateEndTime(this.selectedTime, this.duration),
            duration: this.duration,
            total_amount: this.stadium.price_per_hour * this.duration,
            customer_notes: customerNotes
        };
        
        try {
            const response = await fetch('api/bookings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(bookingData)
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert('تم إنشاء الحجز بنجاح! سيتم مراجعته من قبل الإدارة.');
                window.location.href = 'my-bookings.php';
            } else {
                alert(result.message || 'حدث خطأ في إنشاء الحجز');
            }
            
        } catch (error) {
            console.error('Error submitting booking:', error);
            alert('حدث خطأ في إرسال الحجز');
        }
    }
    
    // حساب وقت الانتهاء
    calculateEndTime(startTime, duration) {
        const [hours, minutes] = startTime.split(':').map(Number);
        const endHours = hours + duration;
        return `${endHours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`;
    }
}

// تهيئة نظام الحجز
function initBookingSystem(stadiumData) {
    new BookingSystem(stadiumData);
}