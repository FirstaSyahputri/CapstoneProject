
document.addEventListener('DOMContentLoaded', function () {
    const page = document.querySelector('.detail-lowongan-page');
    const form = document.getElementById('jobDetailForm');
    const toggleButton = document.getElementById('btnToggleEdit');
    const modal = document.getElementById('successModal');

    const confirmButton = document.getElementById('btnKonfirmasiSimpan');
    const cancelButton = document.getElementById('btnBatalSimpan');

    const documentInput = document.getElementById('inputNamaDokumen');
    const addDocumentButton = document.getElementById('btnTambahDokumen');
    const editContainer = document.getElementById('editBadgeContainer');
    const viewContainer = document.getElementById('viewDocContainer');
    const errorMessage = document.getElementById('errorMsgDokumen');

    if (
        !page ||
        !form ||
        !toggleButton ||
        !modal ||
        !confirmButton ||
        !cancelButton
    ) {
        console.error('Elemen detail lowongan tidak ditemukan.');
        return;
    }

    let isEditMode = false;
    let isSubmitting = false;

    /*
    |--------------------------------------------------------------------------
    | MODE EDIT
    |--------------------------------------------------------------------------
    */

    function enterEditMode() {
        removeResponseMessage();

        page.querySelectorAll('.view-mode').forEach(function (element) {
            element.hidden = true;
        });

        page.querySelectorAll('.edit-mode').forEach(function (element) {
            element.hidden = false;
        });

        toggleButton.textContent = 'Simpan';
        toggleButton.classList.remove('btn-ubah');
        toggleButton.classList.add('btn-simpan');

        isEditMode = true;
    }

    function exitEditMode() {
        page.querySelectorAll('.edit-mode').forEach(function (element) {
            element.hidden = true;
        });

        page.querySelectorAll('.view-mode').forEach(function (element) {
            element.hidden = false;
        });

        toggleButton.textContent = 'Ubah';
        toggleButton.classList.remove('btn-simpan');
        toggleButton.classList.add('btn-ubah');

        isEditMode = false;
    }

    /*
    |--------------------------------------------------------------------------
    | MODAL KONFIRMASI SIMPAN
    |--------------------------------------------------------------------------
    */

    function openSaveModal() {
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');

        page.classList.add('modal-open');

        confirmButton.disabled = false;
        confirmButton.textContent = 'Ya, Simpan';

        const modalCard = modal.querySelector('.modal-card');

        if (modalCard) {
            modalCard.focus();
        }
    }

    function closeSaveModal() {
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');

        page.classList.remove('modal-open');
    }

    toggleButton.addEventListener('click', function () {
        if (isSubmitting) return;

        if (!isEditMode) {
            enterEditMode();
            return;
        }

        if (!form.reportValidity()) return;

        if (!validateDocuments()) return;

        openSaveModal();
    });

    cancelButton.addEventListener('click', closeSaveModal);

    modal.addEventListener('click', function (event) {
        if (event.target === modal && !isSubmitting) {
            closeSaveModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden && !isSubmitting) {
            closeSaveModal();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | NOTIFIKASI DI BAGIAN ATAS KONTEN
    |--------------------------------------------------------------------------
    */

    function removeResponseMessage() {
        const oldMessage = document.getElementById('responseMessageCard');

        if (oldMessage) {
            oldMessage.remove();
        }
    }

    function showResponseCard(message, type = 'error') {
        removeResponseMessage();

        const card = document.createElement('div');
        card.id = 'responseMessageCard';
        card.className = `response-message-card ${type}`;

        const icon = document.createElement('i');
        icon.className = type === 'success'
            ? 'fa-solid fa-circle-check'
            : 'fa-solid fa-circle-exclamation';

        const content = document.createElement('div');
        content.className = 'response-message-content';

        const heading = document.createElement('strong');
        heading.textContent = type === 'success'
            ? 'Berhasil!'
            : 'Gagal menyimpan perubahan';

        const description = document.createElement('p');
        description.textContent = message;

        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'response-message-close';
        closeButton.textContent = '×';
        closeButton.setAttribute('aria-label', 'Tutup notifikasi');

        closeButton.addEventListener('click', function () {
            card.remove();
        });

        content.append(heading, description);
        card.append(icon, content, closeButton);

        const dashboard = page.querySelector('.dashboard-container');
        const header = dashboard.querySelector('.header-section');

        dashboard.insertBefore(card, header.nextSibling);

        card.scrollIntoView({
            behavior: 'smooth',
            block: 'nearest'
        });
    }

    /*
    |--------------------------------------------------------------------------
    | DOKUMEN
    |--------------------------------------------------------------------------
    */

    function getDocumentInputs() {
        if (!editContainer) return [];

        return Array.from(
            editContainer.querySelectorAll('input[name="dokumen[]"]')
        );
    }

    function refreshViewDocuments() {
        if (!viewContainer || !editContainer) return;

        viewContainer.replaceChildren();

        const inputs = getDocumentInputs();

        if (inputs.length === 0) {
            const empty = document.createElement('span');
            empty.textContent = 'Belum ada syarat dokumen.';
            viewContainer.appendChild(empty);
            return;
        }

        inputs.forEach(function (input) {
            const badge = document.createElement('span');
            badge.className = 'doc-badge';

            const icon = document.createElement('i');
            icon.className = 'fa-solid fa-file-lines';
            icon.setAttribute('aria-hidden', 'true');

            badge.append(
                icon,
                document.createTextNode(' ' + input.value)
            );

            viewContainer.appendChild(badge);
        });
    }

    function showDocumentError(message) {
        if (!errorMessage) return;

        errorMessage.textContent = message;
        errorMessage.hidden = false;
    }

    function hideDocumentError() {
        if (errorMessage) {
            errorMessage.hidden = true;
        }
    }

    function validateDocuments() {
        const inputs = getDocumentInputs();

        if (inputs.length < 1) {
            showDocumentError('Minimal satu syarat dokumen harus tersedia.');
            return false;
        }

        if (inputs.length > 10) {
            showDocumentError('Maksimal 10 syarat dokumen.');
            return false;
        }

        const names = inputs.map(function (input) {
            return input.value.trim().toLowerCase();
        });

        if (names.some(name => name === '')) {
            showDocumentError('Nama dokumen tidak boleh kosong.');
            return false;
        }

        if (names.some(name => name.length > 30)) {
            showDocumentError('Nama dokumen maksimal 30 karakter.');
            return false;
        }

        if (new Set(names).size !== names.length) {
            showDocumentError('Nama dokumen tidak boleh duplikat.');
            return false;
        }

        hideDocumentError();
        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | MEMPERBARUI TAMPILAN DARI RESPONS SERVER
    |--------------------------------------------------------------------------
    */

    function updateViewFromServer(job) {
        const title = document.getElementById('view-nama');
        const description = document.getElementById('view-deskripsi');
        const quota = document.getElementById('view-batas');
        const deadline = document.getElementById('view-deadline');
        const salary = document.getElementById('view-gaji');
        const address = document.getElementById('view-alamat');
        const status = document.getElementById('view-status');

        if (title) {
            title.textContent = job.title ?? '';
        }

        if (description) {
            description.textContent =
                job.description || 'Belum ada deskripsi.';
        }

        if (quota) {
            quota.textContent = job.quota ?? '';
        }

        if (deadline) {
            if (job.deadline) {
                const date = new Date(job.deadline + 'T00:00:00');

                deadline.textContent = new Intl.DateTimeFormat('id-ID', {
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                }).format(date);
            } else {
                deadline.textContent = 'Belum ditentukan';
            }
        }

        if (salary) {
            salary.textContent = job.salary || 'Belum ditentukan';
        }

        if (address) {
            address.textContent = job.address || 'Belum ditentukan';
        }

        if (status) {
            const isActive =
                job.status === true ||
                job.status === 1 ||
                job.status === '1';

            status.textContent = isActive ? 'Aktif' : 'Nonaktif';

            status.classList.toggle('status-aktif', isActive);
            status.classList.toggle('status-nonaktif', !isActive);
        }

        /*
         * Sinkronkan input dokumen dari data server.
         */
        if (editContainer && Array.isArray(job.syarat_dokumen)) {
            editContainer.replaceChildren();

            job.syarat_dokumen.forEach(function (documentData) {
                const name = documentData.nama_dokumen;

                const badge = document.createElement('span');
                badge.className = 'doc-badge';

                const label = document.createElement('span');

                const icon = document.createElement('i');
                icon.className = 'fa-solid fa-file-lines';
                icon.setAttribute('aria-hidden', 'true');

                label.append(icon, document.createTextNode(' ' + name));

                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'remove-document';
                removeButton.textContent = '×';
                removeButton.setAttribute('aria-label', 'Hapus ' + name);

                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'dokumen[]';
                hiddenInput.value = name;

                badge.append(label, removeButton, hiddenInput);
                editContainer.appendChild(badge);
            });
        }

        refreshViewDocuments();
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN KE DATABASE
    |--------------------------------------------------------------------------
    */

    confirmButton.addEventListener('click', async function () {
        if (isSubmitting) return;

        if (!form.reportValidity()) return;

        if (!validateDocuments()) return;

        isSubmitting = true;
        confirmButton.disabled = true;
        confirmButton.textContent = 'Menyimpan...';

        try {
            const formData = new FormData(form);

            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const contentType =
                response.headers.get('content-type') || '';

            let data = {};

            if (contentType.includes('application/json')) {
                data = await response.json();
            } else {
                await response.text();

                throw new Error(
                    'Server tidak mengembalikan respons JSON. Periksa route dan controller update.'
                );
            }

            if (!response.ok) {
                if (response.status === 422) {
                    const errors = Object.values(data.errors || {}).flat();

                    showResponseCard(
                        errors.length
                            ? errors
                            : [data.message || 'Periksa kembali data yang dimasukkan.'],
                        'error'
                    );
                } else if (response.status === 419) {
                    showResponseCard(
                        'Sesi atau token keamanan kedaluwarsa. Muat ulang halaman lalu coba lagi.',
                        'error'
                    );
                } else if (response.status === 403) {
                    showResponseCard(
                        'Anda tidak memiliki izin untuk mengubah lowongan ini.',
                        'error'
                    );
                } else {
                    showResponseCard(
                        data.message || 'Perubahan gagal disimpan.',
                        'error'
                    );
                }

                closeSaveModal();
                return;
            }

            /*
             * Pastikan server mengirimkan data lowongan terbaru.
             */
            if (!data.job) {
                throw new Error(
                    'Server menyatakan berhasil, tetapi data lowongan terbaru tidak ditemukan.'
                );
            }

            updateViewFromServer(data.job);

            closeSaveModal();
            exitEditMode();

            showResponseCard(
                data.message || 'Perubahan lowongan berhasil disimpan!',
                'success'
            );

        } catch (error) {
            console.error('Gagal menyimpan lowongan:', error);

            closeSaveModal();

            showResponseCard(
                error.message ||
                'Terjadi gangguan saat menyimpan perubahan.',
                'error'
            );

        } finally {
            isSubmitting = false;
            confirmButton.disabled = false;
            confirmButton.textContent = 'Ya, Simpan';
        }
    });

    /*
    |--------------------------------------------------------------------------
    | BATAL / TUTUP MODAL
    |--------------------------------------------------------------------------
    */

    /*
     * Jika pengguna membatalkan konfirmasi, tetap berada di mode edit.
     * Data yang sudah diketik tidak dihapus.
     */

    /*
    |--------------------------------------------------------------------------
    | HAPUS DOKUMEN
    |--------------------------------------------------------------------------
    */

    if (editContainer) {
        editContainer.addEventListener('click', function (event) {
            const button = event.target.closest('.remove-document');

            if (!button) return;

            const badge = button.closest('.doc-badge');

            if (badge) {
                badge.remove();
            }

            refreshViewDocuments();
            hideDocumentError();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH DOKUMEN
    |--------------------------------------------------------------------------
    */

    if (addDocumentButton && documentInput && editContainer) {
        addDocumentButton.addEventListener('click', function () {
            const name = documentInput.value.trim();

            if (!name) {
                showDocumentError('Nama dokumen wajib diisi.');
                return;
            }

            if (name.length > 30) {
                showDocumentError('Nama dokumen maksimal 30 karakter.');
                return;
            }

            if (getDocumentInputs().length >= 10) {
                showDocumentError('Maksimal 10 syarat dokumen.');
                return;
            }

            const duplicate = getDocumentInputs().some(function (input) {
                return input.value.trim().toLowerCase() ===
                    name.toLowerCase();
            });

            if (duplicate) {
                showDocumentError('Dokumen tersebut sudah ditambahkan.');
                return;
            }

            const badge = document.createElement('span');
            badge.className = 'doc-badge';

            const label = document.createElement('span');

            const icon = document.createElement('i');
            icon.className = 'fa-solid fa-file-lines';
            icon.setAttribute('aria-hidden', 'true');

            label.append(icon, document.createTextNode(' ' + name));

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'remove-document';
            removeButton.textContent = '×';
            removeButton.setAttribute('aria-label', 'Hapus ' + name);

            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'dokumen[]';
            hiddenInput.value = name;

            badge.append(label, removeButton, hiddenInput);
            editContainer.appendChild(badge);

            documentInput.value = '';

            hideDocumentError();
            refreshViewDocuments();
        });

        documentInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                addDocumentButton.click();
            }
        });
    }

    /*
     * Pastikan status modal sesuai kondisi awal.
     */
    modal.hidden = true;
    modal.setAttribute('aria-hidden', 'true');

    page.classList.remove('modal-open');
});
