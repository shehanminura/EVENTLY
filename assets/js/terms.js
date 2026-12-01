document.addEventListener('DOMContentLoaded', () => {
    const topBar = document.getElementById('termsTopBar');
    const jumpPills = Array.from(document.querySelectorAll('.terms-jump-pill'));
    const sections = Array.from(document.querySelectorAll('.terms-section-card[id]'));
    const agreeCheck = document.getElementById('termsAgreeCheck');
    const agreeStatus = document.getElementById('termsAgreeStatus');

    if (!topBar || jumpPills.length === 0 || sections.length === 0) return;

    const spacer = document.createElement('div');
    spacer.className = 'terms-top-spacer';
    topBar.parentNode.insertBefore(spacer, topBar.nextSibling);

    const navOffset = 78;
    let triggerY = topBar.getBoundingClientRect().top + window.scrollY - navOffset;

    function refreshTrigger() {
        if (!topBar.classList.contains('is-fixed')) {
            triggerY = topBar.getBoundingClientRect().top + window.scrollY - navOffset;
        } else {
            spacer.style.height = `${topBar.offsetHeight + 16}px`;
        }
    }

    function syncFixedBar() {
        if (window.scrollY >= triggerY) {
            if (!topBar.classList.contains('is-fixed')) {
                spacer.style.height = `${topBar.offsetHeight + 16}px`;
                spacer.classList.add('is-active');
                topBar.classList.add('is-fixed');
            }
        } else if (topBar.classList.contains('is-fixed')) {
            topBar.classList.remove('is-fixed');
            spacer.classList.remove('is-active');
            spacer.style.height = '0px';
            refreshTrigger();
        }
    }

    function activatePill(id) {
        jumpPills.forEach((pill) => {
            const targetHref = pill.getAttribute('href') || '';
            pill.classList.toggle('is-active', targetHref === `#${id}`);
        });
    }

    function syncActiveSection() {
        if (window.scrollY < 120) {
            activatePill(sections[0].id);
            return;
        }

        const docHeight = document.documentElement.scrollHeight;
        if (window.innerHeight + window.scrollY >= docHeight - 30) {
            activatePill(sections[sections.length - 1].id);
            return;
        }

        const lineY = 185;
        let activeId = sections[0].id;

        for (let i = 0; i < sections.length; i++) {
            const rect = sections[i].getBoundingClientRect();
            if (rect.top <= lineY) {
                activeId = sections[i].id;
            }
        }

        activatePill(activeId);
    }

    jumpPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            const href = pill.getAttribute('href') || '';
            if (href.startsWith('#')) {
                activatePill(href.slice(1));
            }
        });
    });

    function onScrollOrResize() {
        syncFixedBar();
        syncActiveSection();
    }

    window.addEventListener('scroll', onScrollOrResize, { passive: true });
    window.addEventListener('resize', () => {
        refreshTrigger();
        onScrollOrResize();
    }, { passive: true });

    refreshTrigger();
    onScrollOrResize();

    if (agreeCheck && agreeStatus) {
        agreeCheck.addEventListener('change', () => {
            if (agreeCheck.checked) {
                agreeStatus.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i> You have reviewed and accepted the Evently Terms &amp; Payment Rules.';
            } else {
                agreeStatus.innerHTML = '<i class="bi bi-info-circle me-1"></i> Please check the box to confirm you have read these terms.';
            }
        });
    }
});