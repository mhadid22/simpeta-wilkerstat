import { namaPendek, ukuranTeks } from './pilih-berkas.js';

/** Filter wilayah: setiap pilihan memuat ulang halaman, dan level di bawahnya direset. */
window.Alpine.data('filterWilayah', () => ({
    pilih(select) {
        const semua = [...this.$root.querySelectorAll('select')];
        const params = new URLSearchParams();

        for (const s of semua.slice(0, semua.indexOf(select) + 1)) {
            // Provinsi selalu dikirim: tanpa parameter sama sekali, server memakai wilayah bawaan
            if (s.value || s === semua[0]) params.set(s.name, s.value);
        }

        const periode = document.getElementById('filter-periode').value;
        if (periode) params.set('periode', periode);

        window.location.assign(`${this.$root.action}?${params}`);
    },

    // Tombol Back menampilkan halaman dari cache browser dengan pilihan yang sudah telanjur berubah
    pulihkan(event) {
        if (event.persisted) this.$root.reset();
    },
}));

/** Ganti periode tanpa mengubah pilihan wilayah. */
document.getElementById('filter-periode').addEventListener('change', ({ target }) => {
    const url = new URL(window.location);
    url.searchParams.delete('page');
    if (target.value) url.searchParams.set('periode', target.value);
    else url.searchParams.delete('periode');
    window.location.assign(url);
});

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
        siap: { label: 'Siap diunduh', warna: 'text-sukses' },
        belum: { label: 'Peta belum tersedia', warna: 'text-peringatan' },
        invalid: { label: 'Kode tidak valid', warna: 'text-bahaya' },
        duplikat: { label: 'Duplikat', warna: 'text-teks-2' },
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

const jeda = (md) => new Promise((selesai) => setTimeout(selesai, md));

/** Unggah peta massal: periksa nama berkas dulu, lalu kirim satu berkas per permintaan secara berurutan. */
window.Alpine.data('unggahPeta', ({ maksBerkas, maksTotalMb, tahun, semester }) => ({
    terbuka: false,
    tahap: 'pilih', // pilih, pratinjau, proses, selesai
    tahun,
    semester,
    berkas: [], // File dari <x-pilih-berkas>
    baris: [], // { file, nama, kode, status, catatan }
    antrean: [], // bagian dari baris yang akan atau sudah dikirim
    memuat: false,
    setuju: false,
    galat: '',
    berhenti: false,
    mintaTutup: false,
    tutupSetelahnya: false,
    adaPerubahan: false,
    namaPendek,
    ukuranTeks,

    kotak: [
        ['baru', 'Baru'],
        ['menimpa', 'Akan menimpa'],
        ['diabaikan', 'Diabaikan'],
        ['ditolak', 'Ditolak'],
    ],
    status: {
        baru: { label: 'Baru', warna: 'text-sukses' },
        menimpa: { label: 'Akan menimpa', warna: 'text-bahaya' },
        diabaikan: { label: 'Diabaikan', warna: 'text-peringatan' },
        ditolak: { label: 'Ditolak', warna: 'text-bahaya' },
        menunggu: { label: 'Menunggu', warna: 'text-teks-2' },
        mengunggah: { label: 'Mengunggah…', warna: 'text-tautan' },
        berhasil: { label: 'Berhasil', warna: 'text-sukses' },
        diganti: { label: 'Diganti', warna: 'text-sukses' },
        gagal: { label: 'Gagal', warna: 'text-bahaya' },
        dibatalkan: { label: 'Dibatalkan', warna: 'text-peringatan' },
    },

    get periodeTeks() {
        return `periode ${this.tahun} Semester ${this.semester}`;
    },

    get judul() {
        return {
            pilih: 'Unggah Peta Wilkerstat',
            pratinjau: `Pratinjau Unggah: ${this.tahun} Semester ${this.semester}`,
            proses: `Mengunggah Peta: ${this.tahun} Semester ${this.semester}`,
            selesai: `Hasil Unggah: ${this.tahun} Semester ${this.semester}`,
        }[this.tahap];
    },

    /** Yang perlu perhatian tampil paling atas; saat mengirim urutannya tetap supaya tidak melompat-lompat. */
    get urutan() {
        if (this.tahap === 'proses') return this.antrean;
        const dulu = ['gagal', 'dibatalkan', 'menimpa', 'diabaikan', 'ditolak'];
        const nilai = (b) => (dulu.includes(b.status) ? dulu.indexOf(b.status) : dulu.length);
        return [...this.baris].sort((a, b) => nilai(a) - nilai(b));
    },

    get selesaiDikirim() {
        return this.antrean.filter((b) => ['berhasil', 'diganti', 'gagal'].includes(b.status)).length;
    },

    get keterangan() {
        if (this.tahap === 'selesai') return this.jumlah('dibatalkan') ? 'Unggahan dihentikan' : 'Unggahan selesai';
        const kini = this.antrean.find((b) => b.status === 'mengunggah');
        return kini ? `Mengunggah ${namaPendek(kini.nama)}` : 'Menunggu giliran server…';
    },

    get bisaDiulang() {
        return this.antrean.filter((b) => ['gagal', 'dibatalkan'].includes(b.status));
    },

    get ringkasan() {
        const bagian = [`${this.jumlah('berhasil')} diunggah`, `${this.jumlah('diganti')} diganti`];
        if (this.jumlah('diabaikan')) bagian.push(`${this.jumlah('diabaikan')} diabaikan (tidak ada di periode ini)`);
        if (this.jumlah('ditolak')) bagian.push(`${this.jumlah('ditolak')} ditolak`);
        if (this.jumlah('dibatalkan')) bagian.push(`${this.jumlah('dibatalkan')} dibatalkan`);
        return `${[...bagian, `${this.jumlah('gagal')} gagal`].join(', ')}.`;
    },

    jumlah(status) {
        return this.baris.filter((b) => b.status === status).length;
    },

    buka() {
        this.$dispatch('kosongkan-berkas'); // bukan form.reset(), karena x-model periode ikut tertimpa nilai awal HTML
        Object.assign(this, { tahap: 'pilih', tahun, semester, baris: [], antrean: [], galat: '', terbuka: true });
    },

    tutup() {
        if (this.tahap === 'proses') {
            this.mintaTutup = true;
            return;
        }
        this.terbuka = false;
        // Alamat halaman tidak berubah, jadi filter wilayah dan periode tetap terjaga
        if (this.adaPerubahan) window.location.reload();
    },

    tahanHalaman(event) {
        if (this.tahap === 'proses') event.preventDefault();
    },

    /** Kirim permintaan dan kembalikan { data } atau { galat }. */
    async minta(url, body, tajuk = {}) {
        try {
            const res = await fetch(url, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.$refs.unggah.elements._token.value, ...tajuk },
            });
            if (res.ok) return { data: await res.json() };
            if (res.status === 429) return { tunggu: Number(res.headers.get('Retry-After')) || 10 };
            if (res.status === 422) return { galat: (await res.json()).message };
            if (res.status === 413) return { galat: 'Ukuran berkas melebihi batas server.' };
            if (res.status === 401 || res.status === 419) {
                return { galat: 'Sesi Anda sudah berakhir. Muat ulang halaman lalu coba lagi.', sesiHabis: true };
            }
            return { galat: 'Server gagal memproses permintaan. Coba lagi.' };
        } catch {
            return { galat: 'Tidak bisa terhubung ke server. Coba lagi.' };
        }
    },

    async periksa() {
        if (this.memuat) return;
        const berkas = this.berkas;
        const total = berkas.reduce((n, f) => n + f.size, 0);

        if (berkas.length > maksBerkas) {
            this.galat = `Maksimal ${maksBerkas} berkas sekali unggah, sedangkan yang dipilih ${berkas.length}. Kurangi berkasnya, lalu unggah sisanya di gelombang berikutnya.`;
            return;
        }
        if (total > maksTotalMb * 1024 * 1024) {
            this.galat = `Total ukuran berkas maksimal ${maksTotalMb} MB sekali unggah, sedangkan yang dipilih ${ukuranTeks(total)}. Kurangi berkasnya, lalu unggah sisanya di gelombang berikutnya.`;
            return;
        }

        this.memuat = true;
        this.galat = '';
        const { data, galat } = await this.minta(
            this.$refs.unggah.dataset.periksa,
            JSON.stringify({
                tahun: this.tahun,
                semester: this.semester,
                berkas: berkas.map((f) => ({ nama: f.name, ukuran: f.size })),
            }),
            { 'Content-Type': 'application/json' },
        );
        this.memuat = false;

        if (!data) {
            this.galat = galat ?? 'Berkas gagal diperiksa. Coba lagi.';
            return;
        }
        this.baris = data.berkas.map((b, i) => ({ ...b, file: berkas[i] }));
        this.antrean = this.baris.filter((b) => ['baru', 'menimpa'].includes(b.status));
        this.setuju = false;
        this.tahap = 'pratinjau';
    },

    hentikan() {
        this.berhenti = true;
    },

    ulangi() {
        this.kirim(this.bisaDiulang);
    },

    async kirim(daftar = this.antrean) {
        Object.assign(this, { tahap: 'proses', berhenti: false, mintaTutup: false, tutupSetelahnya: false });
        for (const b of daftar) Object.assign(b, { status: 'menunggu', catatan: null });

        for (const b of daftar) {
            if (this.berhenti) break;
            await this.kirimSatu(b);
        }

        for (const b of daftar) if (b.status === 'menunggu') b.status = 'dibatalkan';
        this.tahap = 'selesai';
        if (this.tutupSetelahnya) this.tutup();
    },

    async kirimSatu(b) {
        const isi = new FormData();
        isi.set('tahun', this.tahun);
        isi.set('semester', this.semester);
        isi.set('file_peta', b.file, b.nama);

        b.status = 'mengunggah';
        const jawaban = await this.minta(this.$refs.unggah.action, isi);

        if (jawaban.tunggu) {
            // Batas laju server: tunggu lalu kirim ulang berkas yang sama
            b.status = 'menunggu';
            for (let i = 0; i < jawaban.tunggu && !this.berhenti; i++) await jeda(1000);
            return this.berhenti ? undefined : this.kirimSatu(b);
        }

        if (jawaban.data) {
            b.status = jawaban.data.status;
            this.adaPerubahan = true;
        } else {
            Object.assign(b, { status: 'gagal', catatan: jawaban.galat });
            if (jawaban.sesiHabis) this.berhenti = true; // berkas berikutnya pasti ikut ditolak
        }
    },
}));
