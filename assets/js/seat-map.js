document.addEventListener('DOMContentLoaded', function () {
    if (!window.EVENT_CONFIG) return;

    const unitPrice     = parseFloat(window.EVENT_CONFIG.unitPrice) || 0;
    const discountRules = window.EVENT_CONFIG.discountRules || [];
    const selectedSeats = new Map(); // event_seat_id => seat_code

    const seatButtons   = document.querySelectorAll('.seat-btn.available:not([disabled])');
    const seatsDisplay  = document.getElementById('selectedSeatsDisplay');
    const hiddenInputs  = document.getElementById('hiddenSeatsContainer');
    const seatCountEl   = document.getElementById('seatCount');
    const subtotalEl    = document.getElementById('subtotalDisplay');
    const discountRow   = document.getElementById('discountRow');
    const discountPctEl = document.getElementById('discountPercent');
    const discountEl    = document.getElementById('discountDisplay');
    const totalEl       = document.getElementById('totalDisplay');
    const proceedBtn    = document.getElementById('proceedBtn');

    function updateSummary() {
        const count = selectedSeats.size;
        seatCountEl.textContent = count;

        seatsDisplay.innerHTML = '';
        hiddenInputs.innerHTML = '';

        if (count === 0) {
            seatsDisplay.innerHTML = '<span class="text-muted small fst-italic">No seats selected yet</span>';
            proceedBtn.disabled = true;
        } else {
            selectedSeats.forEach((code, id) => {
                seatsDisplay.innerHTML += `<span class="badge bg-primary rounded-pill px-3 py-2">${code}</span>`;
                hiddenInputs.innerHTML += `<input type="hidden" name="selected_seats[]" value="${id}">`;
            });
            proceedBtn.disabled = false;
        }

        const subtotal = count * unitPrice;
        let appliedPct = 0;

        for (const rule of discountRules) {
            if (count >= parseInt(rule.min_seats, 10)) {
                appliedPct = parseFloat(rule.discount_percentage);
                break;
            }
        }

        const discountAmt = (subtotal * appliedPct) / 100;
        const finalTotal  = subtotal - discountAmt;

        subtotalEl.textContent = subtotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        totalEl.textContent    = finalTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        if (appliedPct > 0 && subtotal > 0) {
            discountRow.classList.remove('d-none');
            discountPctEl.textContent = appliedPct;
            discountEl.textContent    = discountAmt.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        } else {
            discountRow.classList.add('d-none');
        }
    }

    seatButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const id   = this.dataset.seatId;
            const code = this.dataset.seatCode;

            if (selectedSeats.has(id)) {
                selectedSeats.delete(id);
                this.classList.remove('selected');
            } else {
                selectedSeats.set(id, code);
                this.classList.add('selected');
            }
            updateSummary();
        });
    });
});