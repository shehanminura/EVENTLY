document.addEventListener('DOMContentLoaded', function () {
    // 1. Render Crisp QR Codes with Full Event & Buyer Payload
    if (typeof QRCode !== 'undefined') {
        document.querySelectorAll('.qr-render-target').forEach(el => {
            const qrPayload = el.dataset.qrPayload || el.dataset.qr;
            if (qrPayload) {
                new QRCode(el, {
                    text: qrPayload,
                    width: 145,
                    height: 145,
                    colorDark: '#0F172A',
                    colorLight: '#FFFFFF',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        });
    }

    // 2. Download Full Visual Event E-Ticket Card as High-Res PNG
    document.querySelectorAll('.download-ticket-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const cardId   = this.dataset.cardId;
            const fileName = (this.dataset.filename || 'Evently-Pass') + '.png';
            const cardEl   = document.getElementById(cardId);

            if (!cardEl || typeof html2canvas === 'undefined') return;

            const originalHtml = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

            html2canvas(cardEl, {
                scale: 2,
                useCORS: true,
                backgroundColor: null
            }).then(canvas => {
                const link = document.createElement('a');
                link.download = fileName;
                link.href = canvas.toDataURL('image/png');
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);

                this.disabled = false;
                this.innerHTML = originalHtml;
            }).catch(() => {
                this.disabled = false;
                this.innerHTML = originalHtml;
            });
        });
    });
});