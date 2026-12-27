import { buatTabel } from './tabel.js';
import './unggah-master.js';

const elemen = document.getElementById('subsls-table');
const JUMLAH = JSON.parse(elemen.dataset.jumlah);
const ikonUbah = document.getElementById('ikon-ubah')?.innerHTML; // hanya ada untuk administrator
const columns = [
    { data: 'idsubsls' },
    { data: 'kecamatan' },
    { data: 'desa' },
    { data: 'sls' },
    { data: 'kode_subsls' },
    { data: 'jenis' },
    ...JUMLAH.map((data) => ({ data, searchable: false })),
];

if (elemen.dataset.admin === '1') {
    columns.push({
        data: 'id',
        orderable: false,
        searchable: false,
        className: 'kolom-aksi',
        render: (_, jenis, baris) => {
            const label = `Ubah ${String(baris.idsubsls).replace(/\D/g, '')}`;
            return `<button type="button" data-ubah title="Ubah" aria-label="${label}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-tautan hover:bg-tautan/15 focus-visible:outline-2 focus-visible:outline-tautan">${ikonUbah}</button>`;
        },
    });
}

const tabel = buatTabel(elemen, columns);

elemen.addEventListener('click', (e) => {
    const tombol = e.target.closest('[data-ubah]');
    if (tombol) window.dispatchEvent(new CustomEvent('ubah-subsls', { detail: tabel.row(tombol.closest('tr')).data() }));
});

window.Alpine.data('ubahSubSls', (url) => ({
    baris: null,
    form: {},
    galat: {},
    pesanGalat: '',
    pesan: '',
    menyimpan: false,

    buka(baris) {
        this.baris = baris;
        this.form = Object.fromEntries(JUMLAH.map((k) => [k, baris[k]]));
        this.galat = {};
        this.pesanGalat = '';
        this.pesan = '';
    },

    async simpan(token) {
        if (this.menyimpan) return;
        this.menyimpan = true;
        this.galat = {};
        this.pesanGalat = '';

        try {
            const res = await fetch(`${url}/${this.baris.id}`, {
                method: 'PATCH',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify(this.form),
            });

            if (res.ok) {
                this.pesan = (await res.json()).pesan;
                this.baris = null;
                tabel.ajax.reload(null, false); // halaman, urutan, dan pencarian tetap
            } else if (res.status === 422) {
                this.galat = (await res.json()).errors;
                this.pesanGalat = 'Periksa lagi isian yang ditandai.';
            } else if (res.status === 401 || res.status === 419) {
                this.pesanGalat = 'Sesi Anda sudah berakhir. Muat ulang halaman lalu coba lagi.';
            } else if (res.status === 404) {
                this.pesanGalat = 'Data ini sudah tidak ada. Muat ulang halaman.';
            } else {
                this.pesanGalat = 'Data gagal disimpan. Coba lagi.';
            }
        } catch {
            this.pesanGalat = 'Tidak bisa terhubung ke server. Coba lagi.';
        } finally {
            this.menyimpan = false;
        }
    },
}));

/*
 * Tooltip singkatan. Diletakkan di <body> dengan posisi fixed agar tidak terpotong pembungkus
 * tabel yang bisa digulir, dan bisa dibuka dengan kursor, fokus keyboard, atau sentuhan.
 */
const tip = document.createElement('div');
tip.setAttribute('aria-hidden', 'true'); // teksnya sudah ada di aria-label tombol
tip.className = 'fixed z-50 hidden max-w-xs rounded-lg bg-teks text-permukaan text-xs px-3 py-2 shadow-lg pointer-events-none';
document.body.append(tip);

function tampilTip(tombol) {
    tip.textContent = tombol.dataset.tip;
    tip.classList.remove('hidden');
    const t = tombol.getBoundingClientRect();
    const kiri = t.left + t.width / 2 - tip.offsetWidth / 2;
    tip.style.left = `${Math.max(8, Math.min(kiri, window.innerWidth - tip.offsetWidth - 8))}px`;
    tip.style.top = `${t.top - tip.offsetHeight - 6}px`;
}
const tutupTip = () => tip.classList.add('hidden');

for (const tombol of elemen.querySelectorAll('[data-tip]')) {
    tombol.addEventListener('mouseenter', () => tampilTip(tombol));
    tombol.addEventListener('mouseleave', tutupTip);
    tombol.addEventListener('focus', () => tampilTip(tombol));
    tombol.addEventListener('blur', tutupTip);
    for (const jenis of ['click', 'keydown', 'keypress']) {
        tombol.addEventListener(jenis, (e) => {
            if (e.key === 'Tab') return;
            e.stopPropagation(); // jangan ikut mengurutkan kolom
            if (e.key === 'Escape') tutupTip();
            else tampilTip(tombol);
        });
    }
}
// Fokus keyboard bisa menggulir tabel ke tombolnya, jadi tooltip ikut pindah, bukan ditutup
window.addEventListener(
    'scroll',
    () => (document.activeElement.matches('[data-tip]') ? tampilTip(document.activeElement) : tutupTip()),
    true,
);
