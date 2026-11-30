document.addEventListener('DOMContentLoaded', function () {
    const startCamBtn     = document.getElementById('startCameraBtn');
    const stopCamBtn      = document.getElementById('stopCameraBtn');
    const laserEl         = document.getElementById('scannerLaser');
    const placeholderEl   = document.getElementById('cameraPlaceholder');
    const manualForm      = document.getElementById('manualVerifyForm');
    const manualInput     = document.getElementById('manualCodeInput');
    const resultContainer = document.getElementById('verifyResultContainer');
    const checkedInStatEl = document.getElementById('statCheckedInCount');
    const pendingStatEl   = document.getElementById('statPendingCount');

    let html5QrCode = null;
    let isScanning  = false;
    let scanCooldown = false;

    // 1. Verify Ticket via AJAX (Used by both Camera Scanner & Manual Form)
    function verifyTicketCode(rawCode, triggerBtn = null) {
        const cleaned = (rawCode || '').trim();
        if (!cleaned) return;

        let originalBtnHtml = '';
        if (triggerBtn) {
            originalBtnHtml = triggerBtn.innerHTML;
            triggerBtn.disabled = true;
            triggerBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Checking...';
        }

        const formData = new FormData();
        formData.append('ajax_action', 'verify_ticket');
        formData.append('scan_code', cleaned);

        fetch('hall_manager_dashboard.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            renderVerificationResult(data);

            // If newly checked in, update table row & live KPI counters immediately
            if (data.status === 'valid' && data.booking_id) {
                markRowCheckedIn(data.booking_id);
                if (checkedInStatEl) {
                    checkedInStatEl.textContent = parseInt(checkedInStatEl.textContent || '0', 10) + 1;
                }
                if (pendingStatEl) {
                    const currPending = parseInt(pendingStatEl.textContent || '0', 10);
                    pendingStatEl.textContent = Math.max(0, currPending - 1);
                }
            }
        })
        .catch(() => {
            Swal.fire({
                icon: 'error',
                title: 'Connection Error',
                text: 'Could not reach the verification server. Please try again.'
            });
        })
        .finally(() => {
            if (triggerBtn) {
                triggerBtn.disabled = false;
                triggerBtn.innerHTML = originalBtnHtml;
            }
        });
    }

    // 2. Render Animated Verification Result Card
    function renderVerificationResult(data) {
        if (!resultContainer) return;

        let boxClass = 'status-invalid';
        let iconHtml = '<i class="bi bi-x-octagon-fill text-danger fs-1"></i>';
        let badgeHtml = '<span class="badge bg-danger rounded-pill px-3 py-1">INVALID TICKET</span>';

        if (data.status === 'valid') {
            boxClass  = 'status-valid';
            iconHtml  = '<i class="bi bi-patch-check-fill text-success fs-1"></i>';
            badgeHtml = '<span class="badge bg-success rounded-pill px-3 py-1">ACCESS GRANTED &bull; CHECKED IN</span>';
        } else if (data.status === 'already_checked_in') {
            boxClass  = 'status-warning';
            iconHtml  = '<i class="bi bi-exclamation-triangle-fill text-warning fs-1"></i>';
            badgeHtml = '<span class="badge bg-warning text-dark rounded-pill px-3 py-1">ALREADY CHECKED IN</span>';
        } else if (data.status === 'pending_payment') {
            boxClass  = 'status-warning';
            iconHtml  = '<i class="bi bi-hourglass-split text-warning fs-1"></i>';
            badgeHtml = '<span class="badge bg-warning text-dark rounded-pill px-3 py-1">PAYMENT PENDING</span>';
        }

        let detailsHtml = '';
        if (data.ticket) {
            const t = data.ticket;
            detailsHtml = `
                <div class="mt-3 pt-3 border-top border-secondary border-opacity-25 small">
                    <div class="row g-2">
                        <div class="col-6">
                            <span class="text-muted d-block">Attendee Name</span>
                            <strong class="text-dark">${escapeHtml(t.attendee_name)}</strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Reg No / NIC</span>
                            <strong class="text-dark">${escapeHtml(t.identifier)}</strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Event</span>
                            <strong class="text-primary">${escapeHtml(t.event_name)}</strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Seats (${t.total_seats})</span>
                            <strong class="text-dark">${escapeHtml(t.seats)}</strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Booking Ref</span>
                            <span class="fw-semibold">${escapeHtml(t.booking_reference)}</span>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Ticket Code</span>
                            <span class="fw-semibold">${escapeHtml(t.qr_code_data || '-')}</span>
                        </div>
                    </div>
                </div>
            `;
        }

        resultContainer.innerHTML = `
            <div class="verify-result-box ${boxClass}">
                <div class="d-flex align-items-center gap-3">
                    <div>${iconHtml}</div>
                    <div>
                        <div class="mb-1">${badgeHtml}</div>
                        <h5 class="fw-bold mb-0 text-dark">${escapeHtml(data.title)}</h5>
                        <p class="small text-muted mb-0">${escapeHtml(data.message)}</p>
                    </div>
                </div>
                ${detailsHtml}
            </div>
        `;
    }

    function markRowCheckedIn(bookingId) {
        const row = document.querySelector(`tr[data-booking-id="${bookingId}"]`);
        if (!row) return;
        row.dataset.checkinStatus = 'checked_in';
        const statusCell = row.querySelector('.checkin-status-cell');
        const actionCell = row.querySelector('.checkin-action-cell');
        if (statusCell) {
            statusCell.innerHTML = '<span class="badge bg-success rounded-pill px-3"><i class="bi bi-check2-all me-1"></i>Checked In</span>';
        }
        if (actionCell) {
            actionCell.innerHTML = '<span class="text-success small fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Verified</span>';
        }
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // 3. Start / Stop Live Camera QR Scanner
    if (startCamBtn && stopCamBtn && typeof Html5Qrcode !== 'undefined') {
        startCamBtn.addEventListener('click', function () {
            if (isScanning) return;

            html5QrCode = new Html5Qrcode('qr-reader');
            startCamBtn.disabled = true;

            html5QrCode.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                (decodedText) => {
                    if (scanCooldown) return;
                    scanCooldown = true;

                    if (manualInput) manualInput.value = decodedText.split('\n')[0];
                    verifyTicketCode(decodedText);

                    setTimeout(() => { scanCooldown = false; }, 2500);
                },
                () => {}
            ).then(() => {
                isScanning = true;
                startCamBtn.classList.add('d-none');
                stopCamBtn.classList.remove('d-none');
                if (placeholderEl) placeholderEl.classList.add('d-none');
                if (laserEl) laserEl.classList.remove('d-none');
            }).catch(() => {
                startCamBtn.disabled = false;
                Swal.fire({
                    icon: 'warning',
                    title: 'Camera Access Unavailable',
                    text: 'Please allow camera permissions in your browser or use Manual Ticket Verification below.'
                });
            });
        });

        stopCamBtn.addEventListener('click', function () {
            if (!html5QrCode || !isScanning) return;
            html5QrCode.stop().then(() => {
                html5QrCode.clear();
                isScanning = false;
                startCamBtn.disabled = false;
                startCamBtn.classList.remove('d-none');
                stopCamBtn.classList.add('d-none');
                if (placeholderEl) placeholderEl.classList.remove('d-none');
                if (laserEl) laserEl.classList.add('d-none');
            });
        });
    }

    // 4. Manual Ticket / Ref / NIC Verification Form
    if (manualForm) {
        manualForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const submitBtn = this.querySelector('button[type="submit"]');
            verifyTicketCode(manualInput.value, submitBtn);
        });
    }

    // 5. One-Click Check-In Button inside Attendee Table
    document.querySelectorAll('.quick-checkin-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const ref = this.dataset.ref;
            verifyTicketCode(ref, this);
        });
    });

    // 6. Attendee Table Live Filter (Event, Check-In Status, Search)
    const eventFilter   = document.getElementById('filterEventSelect');
    const statusFilter  = document.getElementById('filterCheckinSelect');
    const searchInput   = document.getElementById('attendeeSearchInput');
    const attendeeRows  = document.querySelectorAll('#attendeeTableBody tr');
    const csvExportLink = document.getElementById('exportCsvBtn');

    function filterAttendees() {
        const evVal  = eventFilter?.value || '';
        const stVal  = statusFilter?.value || '';
        const qVal   = (searchInput?.value || '').toLowerCase().trim();

        // Update CSV export URL to match selected event
        if (csvExportLink) {
            csvExportLink.href = 'hall_manager_dashboard.php?export=csv' + (evVal ? '&event_id=' + encodeURIComponent(evVal) : '');
        }

        attendeeRows.forEach(row => {
            const rowEv   = row.dataset.eventId || '';
            const rowSt   = row.dataset.checkinStatus || '';
            const rowText = row.textContent.toLowerCase();

            const matchEv = (evVal === '' || rowEv === evVal);
            const matchSt = (stVal === '' || rowSt === stVal);
            const matchQ  = (qVal === '' || rowText.includes(qVal));

            row.style.display = (matchEv && matchSt && matchQ) ? '' : 'none';
        });
    }

    if (eventFilter)  eventFilter.addEventListener('change', filterAttendees);
    if (statusFilter) statusFilter.addEventListener('change', filterAttendees);
    if (searchInput)  searchInput.addEventListener('input', filterAttendees);

    // Quick-filter from Assigned Event Cards
    document.querySelectorAll('.filter-by-event-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            if (eventFilter) {
                eventFilter.value = this.dataset.eventId;
                filterAttendees();
                document.getElementById('attendeeSection')?.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });

    // 7. Export Filtered Attendee List as Official PDF
    const exportPdfBtn = document.getElementById('exportPdfBtn');
    if (exportPdfBtn) {
        exportPdfBtn.addEventListener('click', function () {
            if (typeof window.jspdf === 'undefined') return;

            const { jsPDF } = window.jspdf;
            const doc = new jsPDF('landscape');

            const selectedEventName = eventFilter && eventFilter.value !== ''
                ? eventFilter.options[eventFilter.selectedIndex].text
                : 'All Assigned Campus Events';

            doc.setFontSize(16);
            doc.setTextColor(79, 70, 229);
            doc.text('Evently - NIIBS Official Attendee & Check-In Report', 14, 16);

            doc.setFontSize(10);
            doc.setTextColor(100, 116, 139);
            doc.text(`Event Scope: ${selectedEventName}   |   Generated: ${new Date().toLocaleString()}`, 14, 23);

            const rows = [];
            attendeeRows.forEach(tr => {
                if (tr.style.display === 'none') return;
                const cells = tr.querySelectorAll('td');
                if (cells.length >= 6) {
                    rows.push([
                        cells[0].innerText.trim().replace(/\n+/g, ' - '),
                        cells[1].innerText.trim().replace(/\n+/g, ' '),
                        cells[2].innerText.trim(),
                        cells[3].innerText.trim().replace(/\n+/g, ' '),
                        cells[4].innerText.trim().replace(/\n+/g, ', '),
                        cells[5].innerText.trim()
                    ]);
                }
            });

            doc.autoTable({
                startY: 29,
                head: [['Booking Ref & Ticket', 'Attendee Name', 'Role', 'Reg No / NIC', 'Seats', 'Check-In Status']],
                body: rows,
                theme: 'grid',
                headStyles: { fillColor: [79, 70, 229], textColor: 255, fontStyle: 'bold' },
                styles: { fontSize: 9, cellPadding: 3 }
            });

            doc.save('Evently-Attendee-List.pdf');
        });
    }
});