/** Modal unggah file MFD/SubSLS: periksa dulu, tampilkan pratinjau, baru terapkan. */
window.Alpine.data('unggahMaster', () => ({
    terbuka: false,
    memuat: false,
    galat: '',
    hasil: null,
    setuju: false,

    kotak: [
        ['total', 'Total baris'],
        ['baru', 'Baru'],
        ['berubah', 'Berubah'],
        ['tetap', 'Tidak berubah'],
        ['hapus', 'Akan dihapus'],
        ['ditolak', 'Ditolak'],
    ],

    buka() {
        this.ulang();
        this.terbuka = true;
    },

    ulang() {
        this.hasil = null;
        this.setuju = false;
        this.galat = '';
        this.$refs.unggah.reset();
    },

    get adaPerubahan() {
        const r = this.hasil.ringkasan;
        // Isi SubSLS bisa sama walau desanya berbeda, misalnya jumlah SLS yang perlu dihitung ulang
        return [r.baru, r.berubah, r.hapus, r.desa_baru, r.desa_berubah, r.desa_hapus].some((n) => n > 0);
    },

    async kirim(form) {
        if (this.memuat) return null;
        this.memuat = true;
        this.galat = '';

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
            });

            if (res.ok) return await res.json();

            this.galat =
                res.status === 422
                    ? (await res.json()).message
                    : res.status === 413
                      ? 'Ukuran file terlalu besar.'
                      : res.status === 401 || res.status === 419
                        ? 'Sesi Anda sudah berakhir. Muat ulang halaman lalu coba lagi.'
                        : 'Permintaan gagal diproses. Tidak ada data yang diubah. Coba lagi.';
        } catch {
            this.galat = 'Tidak bisa terhubung ke server. Muat ulang halaman untuk melihat data terakhir.';
        } finally {
            this.memuat = false;
        }

        return null;
    },

    async periksa(form) {
        this.hasil = await this.kirim(form);
    },

    async terapkan(form) {
        const jawaban = await this.kirim(form);
        if (jawaban) window.location.assign(jawaban.url);
    },
}));
