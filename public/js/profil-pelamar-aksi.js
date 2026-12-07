/*
 * US-12: mengaktifkan modal "Jadwalkan Interview" dan "Tolak Kandidat" pada
 * Recruiter/profil-pelamar.blade.php, lalu menyimpannya lewat form status yang sudah ada
 * (route recruiter.lamaran.status.update). Setelah tersimpan, observer US-13 mengirim notifikasi.
 *
 * Dimuat SETELAH profil-pelamar.js. Tidak butuh perubahan CSS: tampilan modal dijaga
 * oleh gaya cadangan di bawah bila CSS bawaan tidak menampilkannya.
 * Catatan dan tipe pertemuan tersimpan setelah migration ..._000005 dijalankan.
 */
(function () {
    'use strict';

    const OPEN_CLASSES = ['show', 'active', 'open', 'is-open'];
    let meetingType = 'offline';

    /* ---------- Bantu ---------- */
    const $ = (id) => document.getElementById(id);

    // Jam selesai = jam mulai + 1 jam (controller meminta jam mulai & selesai).
    function plusOneHour(hhmm) {
        const [h, m] = String(hhmm).split(':').map(Number);
        const total = (h * 60 + m + 60) % (24 * 60);
        return String(Math.floor(total / 60)).padStart(2, '0') + ':' + String(total % 60).padStart(2, '0');
    }

    function statusForm() {
        return document.querySelector('.status-edit-form');
    }

    function toast(message, type) {
        let box = $('toast-container');
        if (!box) {
            box = document.createElement('div');
            box.id = 'toast-container';
            document.body.appendChild(box);
        }
        Object.assign(box.style, { position: 'fixed', top: '20px', right: '20px', zIndex: '3000' });

        const el = document.createElement('div');
        el.textContent = message;
        el.setAttribute('role', 'status');
        Object.assign(el.style, {
            background: type === 'error' ? '#dc2626' : '#059669',
            color: '#fff',
            padding: '10px 16px',
            borderRadius: '12px',
            marginBottom: '8px',
            fontSize: '13px',
            fontWeight: '600',
            boxShadow: '0 8px 20px rgba(0,0,0,.2)',
            maxWidth: '360px',
        });
        box.appendChild(el);
        setTimeout(() => el.remove(), 4000);
    }

    // Tampilkan toast yang tertunda sebelum halaman dimuat ulang.
    try {
        const pending = sessionStorage.getItem('jk_toast');
        if (pending) {
            sessionStorage.removeItem('jk_toast');
            const t = JSON.parse(pending);
            document.addEventListener('DOMContentLoaded', () => toast(t.message, t.type));
        }
    } catch (e) { /* abaikan */ }

    /* ---------- Buka/tutup modal ---------- */
    function showModal(id) {
        const modal = $(id);
        if (!modal) return;
        OPEN_CLASSES.forEach((c) => modal.classList.add(c));
        modal.removeAttribute('hidden');
        modal.setAttribute('aria-hidden', 'false');
        Object.assign(modal.style, {
            display: 'flex',
            opacity: '1',
            visibility: 'visible',
            pointerEvents: 'auto',
            position: 'fixed',
            inset: '0',
            alignItems: 'center',
            justifyContent: 'center',
            background: 'rgba(15, 23, 42, 0.55)',
            zIndex: '2000',
            padding: '16px',
            overflowY: 'auto',
        });

        const panel = modal.querySelector('.modal-panel');
        if (panel && getComputedStyle(panel).backgroundColor === 'rgba(0, 0, 0, 0)') {
            Object.assign(panel.style, {
                background: '#fff',
                borderRadius: '16px',
                padding: '20px',
                width: '100%',
                maxWidth: panel.classList.contains('modal-panel-small') ? '380px' : '520px',
                maxHeight: '90vh',
                overflowY: 'auto',
            });
        }
    }

    function hideModal(id) {
        const modal = $(id);
        if (!modal) return;
        OPEN_CLASSES.forEach((c) => modal.classList.remove(c));
        modal.setAttribute('aria-hidden', 'true');
        modal.style.display = 'none';
    }

    window.openInterviewModal = () => showModal('interview-modal');
    window.closeInterviewModal = () => hideModal('interview-modal');
    window.openRejectStep1Modal = () => showModal('reject-step1-modal');
    window.closeRejectStep1Modal = () => hideModal('reject-step1-modal');
    window.closeRejectStep2Modal = () => hideModal('reject-step2-modal');
    window.proceedToRejectStep2 = function () {
        hideModal('reject-step1-modal');
        showModal('reject-step2-modal');
    };

    window.setInterviewType = function (type) {
        meetingType = type === 'online' ? 'online' : 'offline';
        const hidden = $('meeting-type');
        if (hidden) hidden.value = meetingType;
        const off = $('type-offline-btn');
        const on = $('type-online-btn');
        const label = $('location-label');
        const loc = $('interview-location');

        if (off && on) {
            off.classList.toggle('active', meetingType === 'offline');
            on.classList.toggle('active', meetingType === 'online');
            off.setAttribute('aria-pressed', String(meetingType === 'offline'));
            on.setAttribute('aria-pressed', String(meetingType === 'online'));
        }
        if (label) label.textContent = meetingType === 'online' ? 'Tautan meeting' : 'Lokasi pertemuan';
        if (loc) {
            loc.placeholder = meetingType === 'online'
                ? 'Contoh: https://meet.google.com/abc-defg-hij'
                : 'Masukkan alamat wawancara';
        }
    };

    /* ---------- Kirim ke server ---------- */
    async function kirimStatus(fields) {
        const form = statusForm();
        if (!form) {
            throw new Error('Form status tidak ditemukan di halaman.');
        }
        const body = new FormData();
        body.append('_token', form.querySelector('input[name="_token"]')?.value || '');
        body.append('_method', 'PATCH');
        Object.entries(fields).forEach(([k, v]) => {
            if (v !== null && v !== undefined && v !== '') body.append(k, v);
        });

        const res = await fetch(form.action, {
            method: 'POST',
            body,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (res.status === 422) {
            const data = await res.json().catch(() => ({}));
            const msgs = Object.values(data.errors || {}).flat();
            throw new Error(msgs.length ? msgs.join(' ') : 'Data belum lengkap.');
        }
        if (res.status === 419) throw new Error('Sesi berakhir. Muat ulang halaman lalu coba lagi.');
        if (res.status === 403) throw new Error('Anda bukan pemilik lowongan ini.');
        if (!res.ok) throw new Error('Gagal menyimpan (kode ' + res.status + ').');
    }

    function selesai(message) {
        try {
            sessionStorage.setItem('jk_toast', JSON.stringify({ message, type: 'success' }));
        } catch (e) { /* abaikan */ }
        location.reload();
    }

    function bindForms() {
        const interviewForm = $('interview-form');
        if (interviewForm) {
            const note = interviewForm.querySelector('.form-note');
            if (note) note.textContent = 'Jadwal disimpan ke database dan pelamar menerima notifikasi.';

            interviewForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                e.stopImmediatePropagation();
                const btn = interviewForm.querySelector('button[type="submit"]');
                if (btn) btn.disabled = true;
                try {
                    const mulaiEl = $('interview-start-time') || $('interview-time');
                    const selesaiEl = $('interview-end-time');
                    const mulai = mulaiEl ? mulaiEl.value : '';
                    const jamSelesai = selesaiEl && selesaiEl.value ? selesaiEl.value : (mulai ? plusOneHour(mulai) : '');
                    await kirimStatus({
                        status: 'interview',
                        interview_date: $('interview-date').value,
                        interview_start_time: mulai,
                        interview_end_time: jamSelesai,
                        interview_location: $('interview-location').value.trim(),
                        interview_notes: ($('interview-notes')?.value || '').trim(),
                        meeting_type: ($('meeting-type')?.value || meetingType),
                    });
                    selesai('Undangan wawancara tersimpan. Pelamar mendapat notifikasi.');
                } catch (err) {
                    toast(err.message, 'error');
                    if (btn) btn.disabled = false;
                }
            }, true);
        }

        const rejectForm = $('reject-form');
        if (rejectForm) {
            const note = rejectForm.querySelector('.form-note');
            if (note) note.textContent = 'Pesan disimpan, status berubah menjadi Ditolak, dan pelamar menerima notifikasi.';

            rejectForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                e.stopImmediatePropagation();
                const btn = rejectForm.querySelector('button[type="submit"]');
                if (btn) btn.disabled = true;
                try {
                    await kirimStatus({
                        status: 'rejected',
                        rejection_note: $('rejection-template-text').value.trim(),
                    });
                    selesai('Penolakan tersimpan. Pelamar mendapat notifikasi.');
                } catch (err) {
                    toast(err.message, 'error');
                    if (btn) btn.disabled = false;
                }
            }, true);
        }

        // Klik di luar panel dan tombol Escape menutup modal.
        ['interview-modal', 'reject-step1-modal', 'reject-step2-modal'].forEach((id) => {
            const modal = $(id);
            if (modal) {
                modal.addEventListener('click', (e) => { if (e.target === modal) hideModal(id); });
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                ['interview-modal', 'reject-step1-modal', 'reject-step2-modal'].forEach(hideModal);
            }
        });

        window.setInterviewType('offline');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindForms);
    } else {
        bindForms();
    }
})();
