import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Mulai setelah semua modul halaman (mis. mfd.js) selesai mendaftarkan komponennya
document.addEventListener('DOMContentLoaded', () => Alpine.start());
