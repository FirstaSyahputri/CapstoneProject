/*
 * US-12 -> US-13: kirim perubahan status lamaran ke server (PATCH),
 * sehingga observer Laravel membuat notifikasi untuk pelamar.
 *
 * Dimuat SETELAH <script> bawaan halaman profil-pelamar, lalu menggantikan
 * handleSendInterview dan handleFinalRejectSubmit. Tanpa id lamaran
 * (mis. halaman contoh statis), perilaku lama dipakai apa adanya.
 *
 * Id lamaran dibaca dari ?lamaran=ID pada URL, atau <meta name="application-id">.
 */
(function () {
    const originalInterview = window.handleSendInterview;
    const originalReject = window.handleFinalRejectSubmit;

    function applicationId() {
        const q = new URLSearchParams(location.search).get('lamaran');
        if (q) return q;
        const m = document.querySelector('meta[name="application-id"]');
        return m ? m.content : null;
    }

    async function patchStatus(id, payload) {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const res = await fetch(`/pemilik/lamaran/${id}/status`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token || '',
            },
            body: JSON.stringify(payload),
        });
        if (!res.ok) {
            throw new Error(res.status === 404 ? 'Lamaran bukan milik Anda / tidak ditemukan.'
                : res.status === 401 || res.status === 419 ? 'Sesi habis, silakan login ulang.'
                : 'Gagal menyimpan status (kode ' + res.status + ').');
        }
        return res.json();
    }

    // "10:30 WIB" -> "10:30"; selesai = mulai + 1 jam
    function timeRange(label) {
        const m = /(\d{1,2}):(\d{2})/.exec(label || '');
        if (!m) return { start: null, end: null };
        const h = parseInt(m[1], 10), mm = m[2];
        const pad = n => String(n).padStart(2, '0');
        return { start: `${pad(h)}:${mm}`, end: `${pad((h + 1) % 24)}:${mm}` };
    }

    window.handleSendInterview = async function (e) {
        const id = applicationId();
        if (!id) return originalInterview(e);
        e.preventDefault();

        const location_ = document.getElementById('interview-location').value;
        const t = timeRange(document.getElementById('selected-time').value);
        try {
            await patchStatus(id, {
                status: 'Wawancara',
                interview_date: document.getElementById('selected-date').value,
                interview_start_time: t.start,
                interview_end_time: t.end,
                interview_location: location_,
                meeting_type: /^https?:\/\//i.test(location_) ? 'Online' : 'Offline',
                interview_notes: document.getElementById('interview-notes').value || null,
            });
            closeInterviewModal();
            showToast('Undangan wawancara terkirim. Pelamar mendapat notifikasi.', 'success');
            const b = document.getElementById('current-status-badge');
            b.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Wawancara Dijadwalkan';
        } catch (err) {
            showToast(err.message, 'danger');
        }
    };

    window.handleFinalRejectSubmit = async function (e) {
        const id = applicationId();
        if (!id) return originalReject(e);
        e.preventDefault();

        try {
            await patchStatus(id, {
                status: 'Ditolak',
                rejection_note: document.getElementById('rejection-template-text').value || null,
            });
            closeRejectStep2Modal();
            showToast('Penolakan terkirim. Pelamar mendapat notifikasi.', 'success');
            const b = document.getElementById('current-status-badge');
            b.innerHTML = '<span class="w-2 h-2 rounded-full bg-slate-400"></span> Kandidat Ditolak';
        } catch (err) {
            showToast(err.message, 'danger');
        }
    };
})();
