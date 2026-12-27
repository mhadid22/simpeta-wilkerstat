/** Komponen <x-pilih-cari>: dropdown yang bisa dicari, mengikuti pola ARIA combobox. */
export default ({ opsi, nilai }) => ({
    opsi, // [[nilai, label], ...]
    nilai,
    teks: '',
    menyaring: false, // daftar baru disaring setelah pengguna mengetik, bukan saat dibuka
    terbuka: false,
    aktif: 0,
    posisi: {},

    init() {
        this.pulihkanTeks();
        this.$watch('nilai', () => this.pulihkanTeks());
        const ikut = () => this.terbuka && this.hitungPosisi();
        window.addEventListener('scroll', ikut, true);
        (window.visualViewport ?? window).addEventListener('resize', ikut); // termasuk saat papan ketik layar muncul
    },

    get tersaring() {
        const cari = this.menyaring ? this.teks.trim().toLowerCase() : '';
        return this.opsi.filter(([, label]) => label.toLowerCase().includes(cari));
    },

    get idAktif() {
        return this.terbuka && this.tersaring[this.aktif] ? this.idOpsi(this.aktif) : null;
    },

    idOpsi(i) {
        return `${this.$refs.isian.id}-opsi-${i}`;
    },

    pulihkanTeks() {
        this.teks = this.opsi.find(([n]) => n === String(this.nilai))?.[1] ?? '';
    },

    buka() {
        if (this.terbuka) return;
        this.menyaring = false;
        this.terbuka = true;
        this.aktif = Math.max(0, this.opsi.findIndex(([n]) => n === String(this.nilai)));
        this.hitungPosisi();
        this.$refs.isian.select();
        this.gulirKeAktif('center');
    },

    tutup() {
        this.terbuka = false;
        this.menyaring = false;
        this.pulihkanTeks();
    },

    ketik() {
        this.terbuka = true;
        this.menyaring = true;
        this.aktif = 0;
        this.hitungPosisi();
        this.gulirKeAktif();
    },

    geser(langkah) {
        if (!this.terbuka) return this.buka();
        const n = this.tersaring.length;
        if (n) this.aktif = (this.aktif + langkah + n) % n;
        this.gulirKeAktif();
    },

    pilih(i = this.aktif) {
        if (!this.tersaring[i]) return;
        this.nilai = this.tersaring[i][0];
        this.tutup();
    },

    gulirKeAktif(block = 'nearest') {
        this.$nextTick(() => document.getElementById(this.idOpsi(this.aktif))?.scrollIntoView({ block }));
    },

    /** Posisi fixed supaya tidak terpotong modal yang bisa digulir; pindah ke atas bila ruang di bawah sempit. */
    hitungPosisi() {
        const kotak = this.$refs.isian.getBoundingClientRect();
        const tinggi = window.visualViewport?.height ?? window.innerHeight;
        const bawah = tinggi - kotak.bottom - 12;
        const atas = kotak.top - 12;
        const keAtas = bawah < 180 && atas > bawah;
        this.posisi = {
            left: `${kotak.left}px`,
            width: `${kotak.width}px`,
            maxHeight: `${Math.min(240, keAtas ? atas : bawah)}px`,
            top: keAtas ? 'auto' : `${kotak.bottom + 4}px`,
            bottom: keAtas ? `${window.innerHeight - kotak.top + 4}px` : 'auto',
        };
    },
});
