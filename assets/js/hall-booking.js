document.addEventListener('DOMContentLoaded', function () {
    const busyDatesList = window.BUSY_HALL_DATES || [];
    const mainDateInput = document.getElementById('requestedDateInput');

    // 1. Hero Instant Date Availability Checker (Embedded inside includes/hero.php)
    const quickDateInput = document.getElementById('heroQuickDate');
    const quickCheckBtn  = document.getElementById('heroQuickCheckBtn');
    const quickResultBox = document.getElementById('heroQuickResult');

    if (quickCheckBtn && quickDateInput && quickResultBox) {
        quickCheckBtn.addEventListener('click', function () {
            const chosenDate = quickDateInput.value;
            if (!chosenDate) {
                quickDateInput.focus();
                return;
            }

            const conflict = busyDatesList.find(item => item.event_date === chosenDate);
            quickResultBox.classList.remove('d-none');

            if (conflict) {
                quickResultBox.innerHTML = `
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 text-warning small mt-2 pt-2 border-top border-white border-opacity-15">
                        <span><i class="bi bi-x-circle-fill me-1"></i> Occupied by <strong>${conflict.event_name}</strong> on ${chosenDate}.</span>
                        <span class="badge bg-warning text-dark">Try another date</span>
                    </div>
                `;
            } else {
                quickResultBox.innerHTML = `
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 text-info small mt-2 pt-2 border-top border-white border-opacity-15">
                        <span><i class="bi bi-check-circle-fill text-success me-1"></i> <strong>Available!</strong> ${chosenDate} is open for reservation.</span>
                        <button type="button" id="applyHeroDateBtn" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold">
                            Book This Date <i class="bi bi-arrow-down ms-1"></i>
                        </button>
                    </div>
                `;

                document.getElementById('applyHeroDateBtn')?.addEventListener('click', function () {
                    if (mainDateInput) {
                        mainDateInput.value = chosenDate;
                        mainDateInput.dispatchEvent(new Event('change'));
                    }
                    document.getElementById('booking-request-form')?.scrollIntoView({ behavior: 'smooth' });
                });
            }
        });
    }

    // 2. Gallery Lightbox Image Preview Modal
    const galleryCards = document.querySelectorAll('.venue-gallery-card');
    const previewModal = document.getElementById('galleryPreviewModal');
    const previewImgEl = document.getElementById('galleryModalImg');
    const previewTitle = document.getElementById('galleryModalTitle');
    const previewDesc  = document.getElementById('galleryModalDesc');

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

    // 3. Live Participant Capacity Indicator
    const partInput    = document.getElementById('expectedParticipantsInput');
    const capacityHint = document.getElementById('capacityHintText');
    const maxCapacity  = 886;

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

    // 4. Busy Date Warning Check on Main Form Input
    const dateAlertBox = document.getElementById('busyDateWarning');

    if (mainDateInput && dateAlertBox) {
        mainDateInput.addEventListener('change', function () {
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

    // 5. Form Time Validation & Submit Loading State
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