/** Tombol tema di header dan halaman login. Penerapannya ada di partials/tema.blade.php. */
function tampilkan() {
    const { pilihan, gelap } = window.terapkanTema();

    for (const tombol of document.querySelectorAll('[data-tema-ganti]')) {
        tombol.title = gelap ? 'Ganti ke mode terang' : 'Ganti ke mode gelap';
        tombol.setAttribute('aria-label', tombol.title);
        tombol.setAttribute('aria-pressed', gelap);
    }
    for (const tombol of document.querySelectorAll('[data-tema-pilih]')) {
        tombol.setAttribute('aria-pressed', tombol.dataset.temaPilih === pilihan);
    }
}

function simpan(pilihan) {
    try {
        if (pilihan === 'sistem') localStorage.removeItem('tema');
        else localStorage.setItem('tema', pilihan);
    } catch {
        // Penyimpanan browser diblokir: tema tetap mengikuti sistem
    }
    tampilkan();
}

document.addEventListener('click', (e) => {
    const pilih = e.target.closest('[data-tema-pilih]');

    if (e.target.closest('[data-tema-ganti]')) {
        simpan(document.documentElement.classList.contains('dark') ? 'terang' : 'gelap');
    } else if (pilih) {
        simpan(pilih.dataset.temaPilih);
    }

    for (const menu of document.querySelectorAll('[data-tema-menu][open]')) {
        if (pilih || !menu.contains(e.target)) menu.open = false;
    }
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('[data-tema-menu][open]').forEach((menu) => (menu.open = false));
});

window.addEventListener('storage', tampilkan); // diganti di tab lain
window.addEventListener('pageshow', tampilkan); // kembali lewat tombol Back
matchMedia('(prefers-color-scheme: dark)').addEventListener('change', tampilkan);
tampilkan();
