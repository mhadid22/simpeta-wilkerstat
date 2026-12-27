import Alpine from 'alpinejs';
import './tema.js';
import pilihBerkas from './pilih-berkas.js';
import pilihCari from './pilih-cari.js';

window.Alpine = Alpine;
Alpine.data('pilihBerkas', pilihBerkas);
Alpine.data('pilihCari', pilihCari);

// Mulai setelah semua modul halaman (mis. mfd.js) selesai mendaftarkan komponennya
document.addEventListener('DOMContentLoaded', () => Alpine.start());
