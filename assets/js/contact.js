document.addEventListener('DOMContentLoaded', () => {
    const topicPills = Array.from(document.querySelectorAll('.contact-topic-pill'));
    const topicSelect = document.getElementById('contactTopicSelect');
    const form = document.getElementById('contactInquiryForm');
    const submitBtn = document.getElementById('contactSubmitBtn');

    function syncTopicSelection(value) {
        topicPills.forEach((pill) => {
            pill.classList.toggle('is-selected', pill.dataset.topic === value);
        });
        if (topicSelect && value) {
            topicSelect.value = value;
        }
    }

    topicPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            const chosen = pill.dataset.topic || '';
            syncTopicSelection(chosen);
        });
    });

    if (topicSelect) {
        topicSelect.addEventListener('change', () => {
            syncTopicSelection(topicSelect.value);
        });
        if (topicSelect.value) {
            syncTopicSelection(topicSelect.value);
        }
    }

    if (form && submitBtn) {
        form.addEventListener('submit', () => {
            if (!form.checkValidity()) return;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Sending...';
        });
    }
});