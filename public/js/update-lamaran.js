
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('scheduleModal');
    const openButton = document.getElementById('openScheduleModal');
    const closeButtons = document.querySelectorAll('[data-close-modal]');

    function openModal() {
        if (!modal) return;

        modal.classList.add('active');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        if (!modal) return;

        modal.classList.remove('active');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    if (openButton) {
        openButton.addEventListener('click', openModal);
    }

    closeButtons.forEach(function (button) {
        button.addEventListener('click', closeModal);
    });

    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    });
});
