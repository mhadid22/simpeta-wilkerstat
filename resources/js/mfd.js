import { buatTabel } from './tabel.js';
import './unggah-master.js';

const angka = (data) => ({ data, searchable: false });

buatTabel(document.getElementById('mfd-table'), [
    { data: 'iddesa' },
    { data: 'kecamatan' },
    { data: 'desa' },
    angka('jml_sls'),
    angka('jml_nonsls'),
    angka('jml_subsls'),
]);
