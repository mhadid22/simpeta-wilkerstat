import './tema.js';

const isian = document.getElementById('password');
const tombol = document.getElementById('intip-sandi');

function tampil(terlihat) {
    isian.type = terlihat ? 'text' : 'password';
    tombol.setAttribute('aria-pressed', terlihat);
    tombol.title = terlihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
    tombol.setAttribute('aria-label', tombol.title);
}

tombol.addEventListener('mousedown', (e) => e.preventDefault()); // kursor tetap di kolom isian
tombol.addEventListener('click', () => tampil(isian.type === 'password'));
window.addEventListener('pageshow', () => tampil(false));
