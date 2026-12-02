/*
 * Menyimpan lowongan ke server setelah validasi bawaan buat-lowongan.js lolos.
 * Dimuat SETELAH buat-lowongan.js (listener submit-nya berjalan sesudah milik teman).
 * Catatan: daftar syarat dokumen belum punya kolom di job_listings, jadi belum disimpan.
 */
(function () {
    const form = document.getElementById('formLowongan');
    if (!form) return;

    form.addEventListener('submit', async function () {
        if (document.querySelector('.invalid')) return; // validasi gagal, jangan kirim

        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
        try {
            const res = await fetch('/lowongan', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({
                    nama: document.getElementById('namaPekerjaan').value.trim(),
                    deskripsi: document.getElementById('deskripsi').value.trim(),
                    alamat: document.getElementById('alamat').value.trim(),
                    kuota: Number(document.getElementById('kuota').value),
                    gaji: document.getElementById('gaji').value.trim(),
                    aktif: document.getElementById('status').checked,
                }),
            });
            if (!res.ok) {
                document.getElementById('modalSukses').hidden = true;
                alert(res.status === 401 || res.status === 419
                    ? 'Sesi habis atau belum login. Silakan login lagi.'
                    : 'Lowongan gagal disimpan (kode ' + res.status + ').');
            }
        } catch (e) {
            document.getElementById('modalSukses').hidden = true;
            alert('Lowongan gagal disimpan: tidak bisa menghubungi server.');
        }
    });
})();
