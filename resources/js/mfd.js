import { buatTabel } from './tabel.js';
import './unggah-master.js';

const angka = (data) => ({ data, searchable: false });

buatTabel(document.getElementById('mfd-table'), [
    { data: 'iddesa' },
    { data: 'kecamatan' },
    { data: 'desa' },
    { data: 'status_desa', defaultContent: '-' }, // kosong sampai file MFD diunggah
    { data: 'status_pem', defaultContent: '-' },
    angka('jml_sls'),
    angka('jml_nonsls'),
    angka('jml_subsls'),
]);
