/** Filter wilayah: setiap pilihan memuat ulang halaman, dan level di bawahnya direset. */
window.Alpine.data('filterWilayah', () => ({
    pilih(select) {
        const semua = [...this.$root.querySelectorAll('select')];
        const params = new URLSearchParams();

        for (const s of semua.slice(0, semua.indexOf(select) + 1)) {
            // Provinsi selalu dikirim: tanpa parameter sama sekali, server memakai wilayah bawaan
            if (s.value || s === semua[0]) params.set(s.name, s.value);
        }

        window.location.assign(`${this.$root.action}?${params}`);
    },

    // Tombol Back menampilkan halaman dari cache browser dengan pilihan yang sudah telanjur berubah
    pulihkan(event) {
        if (event.persisted) this.$root.reset();
    },
}));

window.Alpine.data('batchPeta', () => ({
    terbuka: false,
    memuat: false,
    menyiapkan: false,
    galat: '',
    hasil: null,

    ringkasan: [
        ['total', 'Total baris'],
        ['siap', 'Siap diunduh'],
        ['belum', 'Belum tersedia'],
        ['invalid', 'Tidak valid'],
        ['duplikat', 'Duplikat'],
    ],
    status: {
        siap: { label: 'Siap diunduh', warna: 'text-emerald-700' },
        belum: { label: 'Peta belum tersedia', warna: 'text-amber-700' },
        invalid: { label: 'Kode tidak valid', warna: 'text-red-700' },
        duplikat: { label: 'Duplikat', warna: 'text-gray-500' },
    },

    buka() {
        this.ulang();
        this.terbuka = true;
    },

    ulang() {
        this.hasil = null;
        this.menyiapkan = false;
        this.galat = '';
        this.$refs.unggah.reset();
    },

    async periksa(form) {
        if (this.memuat) return;
        this.memuat = true;
        this.galat = '';

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
            });

            if (res.ok) {
                this.hasil = await res.json();
            } else if (res.status === 422) {
                this.galat = (await res.json()).message;
            } else if (res.status === 413) {
                this.galat = 'Ukuran file terlalu besar.';
            } else if (res.status === 401 || res.status === 419) {
                this.galat = 'Sesi Anda sudah berakhir. Muat ulang halaman lalu coba lagi.';
            } else {
                this.galat = 'File gagal diperiksa. Coba lagi.';
            }
        } catch {
            this.galat = 'Tidak bisa terhubung ke server. Coba lagi.';
        } finally {
            this.memuat = false;
        }
    },

    // Browser tidak memberi tahu kapan unduhan dimulai, jadi tombol dikunci sebentar saja
    tandaiMenyiapkan() {
        this.menyiapkan = true;
        setTimeout(() => (this.menyiapkan = false), 4000);
    },
}));
