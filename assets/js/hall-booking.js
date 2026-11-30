document.addEventListener('DOMContentLoaded', function () {
    // 1. Lightbox Image Preview Modal
    const galleryCards  = document.querySelectorAll('.venue-gallery-card');
    const previewModal  = document.getElementById('galleryPreviewModal');
    const previewImgEl  = document.getElementById('galleryModalImg');
    const previewTitle  = document.getElementById('galleryModalTitle');
    const previewDesc   = document.getElementById('galleryModalDesc');

    if (previewModal && typeof bootstrap !== 'undefined') {
        const bsModal = new bootstrap.Modal(previewModal);
        galleryCards.forEach(card => {
            card.addEventListener('click', function () {
                if (previewImgEl) previewImgEl.src = this.dataset.img || '';
                if (previewTitle) previewTitle.textContent = this.dataset.title || '';
                if (previewDesc)  previewDesc.textContent  = this.dataset.desc || '';
                bsModal.show();
            });
        });
    }

    // 2. Live Participant Capacity Indicator
    const partInput    = document.getElementById('expectedParticipantsInput');
    const capacityHint = document.getElementById('capacityHintText');
    const maxCapacity  = 500;

    if (partInput && capacityHint) {
        partInput.addEventListener('input', function () {
            const count = parseInt(this.value || '0', 10);
            if (count > maxCapacity) {
                capacityHint.className = 'small text-danger fw-semibold mt-1';
                capacityHint.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i>Exceeds standard auditorium seating (${maxCapacity} max). Extra seating arrangement required.`;
            } else if (count > 0) {
                const pct = Math.round((count / maxCapacity) * 100);
                capacityHint.className = 'small text-success mt-1';
                capacityHint.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i>Fits comfortably (${pct}% of ${maxCapacity} hall capacity).`;
            } else {
                capacityHint.className = 'small text-muted mt-1';
                capacityHint.textContent = `Maximum hall capacity: ${maxCapacity} guests.`;
            }
        });
    }

    // 3. Busy Date Warning Check
    const dateInput     = document.getElementById('requestedDateInput');
    const dateAlertBox  = document.getElementById('busyDateWarning');
    const busyDatesList = window.BUSY_HALL_DATES || [];

    if (dateInput && dateAlertBox) {
        dateInput.addEventListener('change', function () {
            const chosen = this.value;
            const conflict = busyDatesList.find(item => item.event_date === chosen);
            if (conflict) {
                dateAlertBox.classList.remove('d-none');
                dateAlertBox.innerHTML = `<i class="bi bi-exclamation-circle-fill me-1"></i> <strong>Heads up:</strong> "${conflict.event_name}" is already scheduled on this date. Please select another date or contact the hall office.`;
            } else {
                dateAlertBox.classList.add('d-none');
            }
        });
    }

    // 4. Form Time Validation & Submit Loading State
    const hallForm  = document.getElementById('hallBookingForm');
    const startTime = document.getElementById('startTimeInput');
    const endTime   = document.getElementById('endTimeInput');
    const submitBtn = document.getElementById('submitHallRequestBtn');

    if (hallForm) {
        hallForm.addEventListener('submit', function (e) {
            if (startTime && endTime && startTime.value && endTime.value) {
                if (endTime.value <= startTime.value) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Invalid Time Range',
                        text: 'End time must be later than the start time.',
                        confirmButtonColor: '#4F46E5'
                    });
                    return;
                }
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting Request...';
            }
        });
    }
});