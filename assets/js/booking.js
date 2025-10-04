class BookingWizard {
    constructor(stadiumData) {
        this.stadium = stadiumData;
        this.currentStep = 1;
        this.selectedDate = null;
        this.selectedTime = null;
        this.selectedSport = stadiumData.sport_type === 'both' ? 'football' : stadiumData.sport_type;
        this.duration = 1;

        this.init();
    }

    init() {
        this.setupEventListeners();
        this.updateProgress();
        this.updateEstimatedAmount();
        this.updateRightPanel();
    }

    setupEventListeners() {
        // Sport buttons
        document.querySelectorAll('.sport-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.sport-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                this.selectedSport = btn.dataset.sport;
                document.getElementById('selected_sport').value = this.selectedSport;
            });
        });

        // Date change
        const bookingDateInput = document.getElementById('booking_date');
        bookingDateInput.addEventListener('change', () => {
            this.selectedDate = bookingDateInput.value;
            this.displaySelectedDay(this.selectedDate);
            this.loadAvailableTimes(this.selectedDate);
        });

        // Time change
        const startTimeSelect = document.getElementById('start_time');
        startTimeSelect.addEventListener('change', () => {
            this.selectedTime = startTimeSelect.value;
            document.getElementById('selected_time').value = this.selectedTime;
            this.updateEndTime();
        });

        // Duration change
        const durationSelect = document.getElementById('duration');
        durationSelect.addEventListener('change', () => {
            this.duration = parseFloat(durationSelect.value);
            document.getElementById('selected_duration').value = this.duration;
            this.updateEndTime();
            this.updateEstimatedAmount();
            // Auto-advance if all required fields are filled
            if (this.selectedDate && this.selectedTime && this.duration) {
                setTimeout(() => this.nextStep(), 500); // Small delay for UX
            }
        });

        // Booking form submission
        const bookingForm = document.getElementById('booking-form');
        if (bookingForm) {
            bookingForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitBookingForm();
            });
        }
    }

    loadAvailableTimes(date) {
        const startTimeSelect = document.getElementById('start_time');
        const timeLoading = document.getElementById('time-loading');

        startTimeSelect.innerHTML = '<option value="">اختر الوقت</option>';
        timeLoading.classList.remove('d-none');

        fetch(`api/bookings.php?availability=1&stadium_id=${this.stadium.id}&date=${date}`)
            .then(response => response.json())
            .then(data => {
                timeLoading.classList.add('d-none');
                data.forEach(slot => {
                    if (slot.available) {
                        const option = document.createElement('option');
                        option.value = slot.time;
                        option.textContent = slot.time;
                        startTimeSelect.appendChild(option);
                    }
                });
            })
            .catch(() => {
                timeLoading.classList.add('d-none');
                startTimeSelect.innerHTML = '<option value="">خطأ في تحميل الأوقات</option>';
            });
    }

    updateEndTime() {
        if (this.selectedTime && this.duration) {
            const [hours, minutes] = this.selectedTime.split(':').map(Number);
            const totalMinutes = hours * 60 + minutes + this.duration * 60;
            const endHours = Math.floor(totalMinutes / 60);
            const endMinutes = totalMinutes % 60;
            const endTime = `${endHours.toString().padStart(2, '0')}:${endMinutes.toString().padStart(2, '0')}`;
            document.getElementById('calculated_end_time').value = endTime;
            this.updateEndTimeDisplay();
        }
    }

    displaySelectedDay(date) {
        if (date) {
            const dateObj = new Date(date);
            const days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
            const dayName = days[dateObj.getDay()];
            document.getElementById('selected_day').textContent = `اليوم: ${dayName}`;
        } else {
            document.getElementById('selected_day').textContent = '';
        }
    }

    updateEndTimeDisplay() {
        if (this.selectedTime && this.duration) {
            const endTime = document.getElementById('calculated_end_time').value;
            document.getElementById('end_time_display').textContent = `وقت النهاية: ${endTime}`;
        } else {
            document.getElementById('end_time_display').textContent = '';
        }
    }

    updateEstimatedAmount() {
        const amount = this.stadium.price_per_hour * this.duration;
        document.getElementById('estimated-amount').textContent = amount.toFixed(2);
        document.getElementById('calculated_amount').value = amount.toFixed(2);
        document.getElementById('total_amount_display').value = amount.toFixed(2);
        document.getElementById('total_amount').value = amount.toFixed(2);
    }

    nextStep() {
        if (this.validateStep(this.currentStep)) {
            this.currentStep++;
            this.showStep(this.currentStep);
            this.updateProgress();
            this.updateRightPanel();
            if (this.currentStep === 2) {
                this.showSummary();
                // Auto-advance to step 3 after showing summary
                setTimeout(() => this.nextStep(), 2000); // 2 seconds delay
            } else if (this.currentStep === 3) {
                this.showSummary();
            }
        }
    }

    prevStep() {
        if (this.currentStep > 1) {
            this.currentStep--;
            this.showStep(this.currentStep);
            this.updateProgress();
            this.updateRightPanel();
        }
    }

    showStep(step) {
        document.querySelectorAll('.wizard-step').forEach(el => el.classList.add('d-none'));
        const currentStepEl = document.getElementById(`step-${step}`);
        if (currentStepEl) {
            currentStepEl.classList.remove('d-none');
        }
    }

    updateProgress() {
        const progressBar = document.getElementById('progress-bar');
        const progress = (this.currentStep / 3) * 100;
        progressBar.style.width = `${progress}%`;

        document.querySelectorAll('.step').forEach((el, idx) => {
            if (idx < this.currentStep) {
                el.classList.add('active');
            } else {
                el.classList.remove('active');
            }
        });
    }

    validateStep(step) {
        switch (step) {
            case 1:
                if (!this.selectedSport) {
                    alert('يرجى اختيار نوع الرياضة');
                    return false;
                }
                document.getElementById('selected_sport').value = this.selectedSport;
                return true;
            case 2:
                if (!this.selectedDate) {
                    alert('يرجى اختيار التاريخ');
                    return false;
                }
                if (!this.selectedTime) {
                    alert('يرجى اختيار وقت البداية');
                    return false;
                }
                document.getElementById('selected_date').value = this.selectedDate;
                document.getElementById('selected_time').value = this.selectedTime;
                document.getElementById('selected_duration').value = this.duration;
                document.getElementById('calculated_amount').value = (this.stadium.price_per_hour * this.duration).toFixed(2);
                this.updateEndTime();
                return true;
            case 3:
                // Confirmation step, no validation needed here
                return true;
            default:
                return false;
        }
    }

    showSummary() {
        const summaryEl = document.getElementById('booking-summary');
        const confirmationSummaryEl = document.getElementById('booking-confirmation-summary');
        const sportName = this.selectedSport === 'football' ? 'كرة قدم' : 'بادل';
        const totalAmount = (this.stadium.price_per_hour * this.duration).toFixed(2);
        const dayName = this.getDayName(this.selectedDate);

        const summaryHTML = `
            <div class="summary-card p-3 border rounded">
                <h5>ملخص الحجز</h5>
                <p><strong>نوع الرياضة:</strong> ${sportName}</p>
                <p><strong>التاريخ:</strong> ${this.selectedDate} (${dayName})</p>
                <p><strong>الوقت:</strong> ${this.selectedTime} - ${document.getElementById('calculated_end_time').value}</p>
                <p><strong>المدة:</strong> ${this.duration} ساعة</p>
                <p><strong>المبلغ الإجمالي:</strong> ${totalAmount} ر.ع</p>
            </div>
        `;

        if (summaryEl) {
            summaryEl.innerHTML = summaryHTML;
        }

        if (confirmationSummaryEl) {
            confirmationSummaryEl.innerHTML = summaryHTML;
        }
    }

    getDayName(date) {
        if (date) {
            const dateObj = new Date(date);
            const days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
            return days[dateObj.getDay()];
        }
        return '';
    }

    updateRightPanel() {
        const bookingSummary = document.getElementById('booking-summary');
        const bookingForm = document.getElementById('booking-form');
        const paymentInfo = document.getElementById('payment-info');

        // Hide all by default
        if (bookingSummary) bookingSummary.style.display = 'none';
        if (bookingForm) bookingForm.style.display = 'none';
        if (paymentInfo) paymentInfo.style.display = 'none';

        // Show based on current step
        if (this.currentStep === 2) {
            if (bookingSummary) bookingSummary.style.display = 'block';
        } else if (this.currentStep === 3) {
            if (bookingForm) bookingForm.style.display = 'block';
            if (paymentInfo) paymentInfo.style.display = 'block';
        }
    }

    submitBookingForm() {
        const form = document.getElementById('booking-form');
        if (!form) return;

        const formData = new FormData(form);
        formData.append('stadium_id', this.stadium.id);
        formData.append('sport_type', this.selectedSport);
        formData.append('booking_date', this.selectedDate);
        formData.append('start_time', this.selectedTime);
        formData.append('end_time', document.getElementById('calculated_end_time').value);
        formData.append('duration', this.duration);
        formData.append('total_amount', (this.stadium.price_per_hour * this.duration).toFixed(2));

        fetch('api/bookings.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert('تم تأكيد الحجز بنجاح! رقم الحجز: ' + data.booking_id);
                window.location.href = 'my-bookings.php';
            } else {
                alert('خطأ في تأكيد الحجز: ' + (data.message || 'حدث خطأ غير متوقع'));
            }
        })
        .catch(() => {
            alert('حدث خطأ في الاتصال بالخادم');
        });
    }
}

function nextStep() {
    window.bookingWizard.nextStep();
}

function prevStep() {
    window.bookingWizard.prevStep();
}

function initBookingWizard(stadiumData) {
    window.bookingWizard = new BookingWizard(stadiumData);
}
