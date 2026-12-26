import $ from 'jquery';
import 'datatables.net-dt';
import 'datatables.net-dt/css/jquery.dataTables.css';

/** Tabel server-side halaman Master. URL dan periode dibaca dari atribut data-* elemen tabel. */
export function buatTabel(elemen, columns) {
    return $(elemen).DataTable({
        processing: true,
        serverSide: true,
        dom: 'lf<"overflow-x-auto clear-both"rt>ip', // hanya tabelnya yang digulir, bukan pencarian dan halaman
        ajax: {
            url: elemen.dataset.url,
            data: (d) => {
                d.tahun = elemen.dataset.tahun;
                d.semester = elemen.dataset.semester;
            },
        },
        // Nama wilayah berasal dari file Excel, jadi selalu ditampilkan sebagai teks biasa
        columns: columns.map((k) => ({ name: k.data, render: $.fn.dataTable.render.text(), ...k })),
    });
}
