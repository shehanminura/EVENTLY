document.addEventListener('DOMContentLoaded', function () {
    const methodRadios   = document.querySelectorAll('input[name="payment_method"]');
    const cardFieldsBox  = document.getElementById('cardDetailsSection');
    const cashNoticeBox  = document.getElementById('cashVenueNotice');
    const cardInputs     = cardFieldsBox ? cardFieldsBox.querySelectorAll('input') : [];

    const cardNumInput   = document.getElementById('cardNumberInput');
    const cardNameInput  = document.getElementById('cardNameInput');
    const cardExpInput   = document.getElementById('cardExpiryInput');

    const previewNumber  = document.getElementById('previewCardNumber');
    const previewName    = document.getElementById('previewCardName');
    const previewExpiry  = document.getElementById('previewCardExpiry');
    const previewType    = document.getElementById('previewCardType');
    const previewBrand   = document.getElementById('previewCardBrand');

    const payForm        = document.getElementById('paymentForm');
    const confirmPayBtn  = document.getElementById('confirmPayBtn');

    // 1. Toggle Card vs Cash at the Venue
    function togglePaymentMethod() {
        const selected = document.querySelector('input[name="payment_method"]:checked');
        if (!selected || !cardFieldsBox) return;

        const isCash = selected.value === 'Cash at the Venue';
        cardFieldsBox.classList.toggle('d-none', isCash);
        if (cashNoticeBox) cashNoticeBox.classList.toggle('d-none', !isCash);

        cardInputs.forEach(inp => {
            inp.required = !isCash;
        });

        if (previewType) {
            previewType.textContent = selected.value.toUpperCase();
        }
    }

    methodRadios.forEach(radio => {
        radio.addEventListener('change', togglePaymentMethod);
    });
    togglePaymentMethod();

    // 2. Live Virtual Card Formatting & Network Detection (Visa / Mastercard)
    if (cardNumInput && previewNumber) {
        cardNumInput.addEventListener('input', function () {
            let digits = this.value.replace(/\D/g, '').substring(0, 16);
            let formatted = digits.replace(/(.{4})/g, '$1 ').trim();
            this.value = formatted;
            previewNumber.textContent = formatted || '•••• •••• •••• ••••';

            if (previewBrand) {
                if (digits.startsWith('4')) {
                    previewBrand.innerHTML = '<span class="fw-extrabold fst-italic fs-5 tracking-wider">VISA</span>';
                } else if (digits.startsWith('5') || digits.startsWith('2')) {
                    previewBrand.innerHTML = '<div class="card-brand-circles"><span></span><span></span></div>';
                } else {
                    previewBrand.innerHTML = '<div class="card-brand-circles"><span></span><span></span></div>';
                }
            }
        });
    }

    if (cardNameInput && previewName) {
        cardNameInput.addEventListener('input', function () {
            previewName.textContent = this.value.trim().toUpperCase() || 'CARD HOLDER';
        });
    }

    if (cardExpInput && previewExpiry) {
        cardExpInput.addEventListener('input', function () {
            let val = this.value.replace(/\D/g, '').substring(0, 4);
            if (val.length >= 3) {
                val = val.substring(0, 2) + '/' + val.substring(2);
            }
            this.value = val;
            previewExpiry.textContent = val || 'MM/YY';
        });
    }

    // 3. Submit Loading State
    if (payForm && confirmPayBtn) {
        payForm.addEventListener('submit', function () {
            confirmPayBtn.disabled = true;
            confirmPayBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing Booking...';
        });
    }
});