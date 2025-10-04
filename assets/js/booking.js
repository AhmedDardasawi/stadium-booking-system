// assets/js/booking.js
async function initBookingSystem(stadiumData) {
    // عناصر
    const bookingForm = document.getElementById('booking-form');
    const summary = document.getElementById('booking-summary');
    const slotsContainer = document.getElementById('time-slots');

    // عند اختيار تاريخ استعلم عن التوافر
    document.addEventListener('change', async (e) => {
        if (e.target && e.target.name === 'booking_date') {
            const date = e.target.value;
            const sid = stadiumData.id;
            await loadSlots(sid, date);
        }
    });

    // submit form
    if (bookingForm) {
        bookingForm.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const formData = new FormData(bookingForm);
            try {
                const res = await fetch('process_booking.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.status === 'success') {
                    alert('تم إنشاء الحجز! رقم: ' + data.booking_id);
                    window.location.reload();
                } else {
                    alert('خطأ: ' + data.message);
                }
            } catch (err) {
                alert('حدث خطأ في الاتصال');
            }
        });
    }
}

async function loadSlots(stadiumId, date) {
    const container = document.getElementById('time-slots');
    if (!container) return;
    container.innerHTML = 'جاري التحميل...';
    try {
        const res = await fetch(`api/availability.php?stadium_id=${stadiumId}&date=${date}`);
        const data = await res.json();
        container.innerHTML = '';
        if (data.status === 'success') {
            data.slots.forEach(s => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn m-2 btn-sm';
                btn.textContent = s.start.substring(0,5) + ' - ' + s.end.substring(0,5);
                if (!s.available) {
                    btn.disabled = true; btn.classList.add('btn-outline-secondary');
                } else {
                    btn.classList.add('btn-outline-primary');
                    btn.addEventListener('click', () => selectSlot(s));
                }
                container.appendChild(btn);
            });
        } else {
            container.innerHTML = '<div class="text-danger">خطأ في جلب الفتحات</div>';
        }
    } catch (e) {
        container.innerHTML = '<div class="text-danger">خطأ في الخادم</div>';
    }
}

function selectSlot(slot) {
    let form = document.getElementById('booking-form');
    if (!form) return;
    let startInput = form.querySelector('input[name="start_time"]');
    if (!startInput) {
        startInput = document.createElement('input');
        startInput.type = 'hidden';
        startInput.name = 'start_time';
        form.appendChild(startInput);
    }
    startInput.value = slot.start.substring(0,5);

    let dur = form.querySelector('input[name="duration"]');
    if (!dur) {
        dur = document.createElement('input');
        dur.type = 'hidden';
        dur.name = 'duration';
        form.appendChild(dur);
    }
    dur.value = 1;

    const summaryBox = document.getElementById('booking-summary');
    const details = document.getElementById('selected-details');
    const dateInput = document.querySelector('input[name="booking_date"]');
    details.innerHTML = `التاريخ: ${dateInput ? dateInput.value : ''} <br> الوقت: ${slot.start.substring(0,5)} - ${slot.end.substring(0,5)}`;
    summaryBox.style.display = 'block';
    document.getElementById('booking-form').style.display = 'block';
}
