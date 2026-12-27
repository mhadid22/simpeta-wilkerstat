/** Komponen <x-pilih-berkas>. Mengirim event `berkas` berisi daftar File setiap kali pilihannya berubah. */
const satuDesimal = new Intl.NumberFormat('id', { maximumFractionDigits: 1 });

export const ukuranTeks = (byte) =>
    byte < 1024 * 1024 ? `${Math.max(1, Math.round(byte / 1024))} KB` : `${satuDesimal.format(byte / 1024 / 1024)} MB`;

/** Awal dan akhir nama sama-sama penting (kode wilayah dan ekstensi), jadi yang dipotong tengahnya. */
export const namaPendek = (nama) => (nama.length > 32 ? `${nama.slice(0, 16)}…${nama.slice(-13)}` : nama);

export default ({ multiple, accept, maksKb, wajib }) => ({
    daftar: [], // { id, file, galat }
    seret: false,
    nomor: 0,
    ukuranTeks,
    namaPendek,

    init() {
        // $refs baru terisi setelah isi komponen dibaca Alpine
        this.$nextTick(() => {
            this.$refs.input.form?.addEventListener('reset', () => this.isi([]));
            this.periksaIsian();
        });

        // Berkas yang jatuh meleset dari kotak tidak boleh dibuka browser dan membuang pilihan yang sudah ada
        const modal = this.$root.closest('[role=dialog]')?.parentElement ?? this.$root;
        for (const jenis of ['dragover', 'drop']) {
            modal.addEventListener(jenis, (e) => e.preventDefault());
        }
    },

    galat(file) {
        const akhiran = accept.split(',');
        if (!akhiran.some((a) => file.name.toLowerCase().endsWith(a))) {
            return `Format harus ${akhiran.join(', ')}`;
        }
        return file.size > maksKb * 1024 ? `Ukuran melebihi ${ukuranTeks(maksKb * 1024)}` : '';
    },

    tambah(files) {
        const baru = [...files].map((file) => ({ id: ++this.nomor, file, galat: this.galat(file) }));
        // Dialog pilih berkas yang dibatalkan mengosongkan input di sebagian browser: pilihan lama dipertahankan
        if (!baru.length) return this.isi(this.daftar);
        if (!multiple) return this.isi(baru.slice(0, 1));

        const kunci = ({ file }) => `${file.name}|${file.size}|${file.lastModified}`;
        const ada = new Set(this.daftar.map(kunci));
        this.isi([...this.daftar, ...baru.filter((b) => !ada.has(kunci(b)))]);
    },

    hapus(id) {
        this.isi(this.daftar.filter((b) => b.id !== id));
        this.$refs.input.focus();
    },

    /** Isi input asli disamakan dengan daftar, jadi formulir biasa tetap mengirim berkas hasil seret-dan-lepas. */
    isi(daftar) {
        this.daftar = daftar;
        const data = new DataTransfer();
        daftar.forEach(({ file }) => data.items.add(file));
        this.$refs.input.files = data.files;
        this.periksaIsian();
        this.$dispatch('berkas', daftar.map(({ file }) => file));
    },

    /** Untuk satu berkas, formulir ditahan browser sampai berkasnya sesuai. Pilihan banyak berkas dinilai tahap periksa. */
    periksaIsian() {
        const galat = multiple ? '' : this.daftar[0]?.galat;
        this.$refs.input.setCustomValidity(galat || (wajib && !this.daftar.length ? 'Pilih berkas terlebih dulu.' : ''));
    },

    get totalTeks() {
        return ukuranTeks(this.daftar.reduce((n, { file }) => n + file.size, 0));
    },

    get pengumuman() {
        if (!this.daftar.length) return 'Belum ada berkas dipilih.';
        const salah = this.daftar.filter((b) => b.galat).length;
        const isi = multiple ? `${this.daftar.length} berkas dipilih` : `${this.daftar[0].file.name} dipilih`;
        return salah ? `${isi}, ${multiple ? `${salah} tidak sesuai` : this.daftar[0].galat}.` : `${isi}.`;
    },
});
