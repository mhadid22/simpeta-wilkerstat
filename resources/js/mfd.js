import $ from 'jquery';
import 'datatables.net-dt';
import 'datatables.net-dt/css/jquery.dataTables.css';

/** Form tambah/ubah MFD. `awal` berisi nilai bawaan atau input lama setelah validasi gagal. */
window.Alpine.data('mfdForm', (awal) => ({
    open: awal.open,
    id: awal.id,
    form: { ...awal.form },
    memuat: false,

    get action() {
        return this.id ? `${awal.url}/${this.id}` : awal.url;
    },

    tambah() {
        this.id = null;
        this.form = { ...awal.kosong };
        this.open = true;
    },

    async ubah(id) {
        if (this.memuat) return;
        this.memuat = true;

        try {
            const res = await fetch(`${awal.url}/${id}`, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error(res.status);
            this.form = await res.json();
            this.id = id;
            this.open = true;
        } catch {
            alert('Data gagal dimuat. Muat ulang halaman lalu coba lagi.');
        } finally {
            this.memuat = false;
        }
    },
}));

const tabel = document.getElementById('mfd-table');
const columns = [
    { data: 'iddesa', name: 'iddesa' },
    { data: 'nmdesa', name: 'nmdesa' },
    { data: 'nmkec', name: 'nmkec' },
    { data: 'jml_sls', name: 'jml_sls' },
    { data: 'jumlah_subsls', name: 'jumlah_subsls', orderable: false, searchable: false },
    { data: 'total_kk', name: 'total_kk', orderable: false, searchable: false },
];

if (tabel.dataset.admin === '1') {
    columns.push({ data: 'aksi', name: 'aksi', orderable: false, searchable: false });
}

$(tabel).DataTable({
    processing: true,
    serverSide: true,
    ajax: {
        url: tabel.dataset.url,
        data: (d) => {
            d.tahun = tabel.dataset.tahun;
            d.semester = tabel.dataset.semester;
        },
    },
    columns,
});
