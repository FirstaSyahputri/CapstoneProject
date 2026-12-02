
document.addEventListener('DOMContentLoaded', function () {
    const page = document.querySelector('.lowongan-saya-page');

    const searchInput = document.getElementById('searchJob');
    const jobCards = document.querySelectorAll('.job-card');
    const searchEmptyState = document.getElementById('searchEmptyState');
    const jobGroups = document.querySelectorAll('.job-group');

    const deleteModal = document.getElementById('deleteModal');
    const jobNameText = document.getElementById('jobNameText');
    const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');

    let selectedJobId = null;
    let isDeleting = false;

    if (!page || !deleteModal || !confirmDeleteBtn) {
        console.error('Elemen halaman atau modal hapus tidak ditemukan.');
        return;
    }

    /*
    |--------------------------------------------------------------------------
    | PENCARIAN LOWONGAN
    |--------------------------------------------------------------------------
    */

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const keyword = this.value.trim().toLowerCase();
            let visibleCount = 0;

            jobCards.forEach(function (card) {
                const nameElement = card.querySelector('.job-name');

                const jobName = nameElement
                    ? nameElement.textContent.toLowerCase()
                    : '';

                const matches = jobName.includes(keyword);

                card.style.display = matches ? '' : 'none';

                if (matches) {
                    visibleCount++;
                }
            });

            jobGroups.forEach(function (group) {
                const visibleCards = Array.from(
                    group.querySelectorAll('.job-card')
                ).filter(function (card) {
                    return card.style.display !== 'none';
                });

                const hasEmptyState = Boolean(
                    group.querySelector('.empty-state')
                );

                group.style.display =
                    visibleCards.length > 0 ||
                    (keyword === '' && hasEmptyState)
                        ? ''
                        : 'none';
            });

            if (searchEmptyState) {
                searchEmptyState.hidden = visibleCount > 0;
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | BUKA MODAL HAPUS
    |--------------------------------------------------------------------------
    */

    function openDeleteModal(jobId, jobName) {
        if (!jobId || isDeleting) return;

        selectedJobId = jobId;

        if (jobNameText) {
            jobNameText.textContent = '"' + jobName + '"';
        }

        deleteModal.hidden = false;
        deleteModal.setAttribute('aria-hidden', 'false');

        page.classList.add('modal-open');

        confirmDeleteBtn.disabled = false;
        confirmDeleteBtn.innerHTML = 'Ya, Hapus';

        const modalCard = deleteModal.querySelector('.modal-card');

        if (modalCard) {
            modalCard.focus();
        }
    }

    document.querySelectorAll('.btn-delete').forEach(function (button) {
        button.addEventListener('click', function () {
            openDeleteModal(
                this.dataset.jobId,
                this.dataset.jobName
            );
        });
    });

    /*
    |--------------------------------------------------------------------------
    | TUTUP MODAL HAPUS
    |--------------------------------------------------------------------------
    */

    function closeDeleteModal() {
        if (isDeleting) return;

        deleteModal.hidden = true;
        deleteModal.setAttribute('aria-hidden', 'true');

        page.classList.remove('modal-open');

        selectedJobId = null;

        confirmDeleteBtn.disabled = false;
        confirmDeleteBtn.innerHTML = 'Ya, Hapus';
    }

    if (cancelDeleteBtn) {
        cancelDeleteBtn.addEventListener('click', closeDeleteModal);
    }

    deleteModal.addEventListener('click', function (event) {
        if (event.target === deleteModal) {
            closeDeleteModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (
            event.key === 'Escape' &&
            !deleteModal.hidden &&
            !isDeleting
        ) {
            closeDeleteModal();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | KONFIRMASI PENGHAPUSAN
    |--------------------------------------------------------------------------
    */

    confirmDeleteBtn.addEventListener('click', function () {
        if (!selectedJobId || isDeleting) return;

        const form = document.getElementById(
            'delete-form-' + selectedJobId
        );

        if (!form) {
            console.error(
                'Form penghapusan tidak ditemukan:',
                selectedJobId
            );

            return;
        }

        isDeleting = true;

        confirmDeleteBtn.disabled = true;
        confirmDeleteBtn.textContent = 'Menghapus...';

        form.submit();
    });

    /*
    |--------------------------------------------------------------------------
    | KONDISI AWAL MODAL
    |--------------------------------------------------------------------------
    */

    deleteModal.hidden = true;
    deleteModal.setAttribute('aria-hidden', 'true');

    page.classList.remove('modal-open');
});
