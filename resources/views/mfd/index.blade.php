@extends('layouts.app')
@section('title', 'Master File Desa')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.dataTables.min.css">
@endpush

@section('content')
<div x-data="{ addOpen: false }">

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
        <h1 class="text-xl font-bold text-gray-800">Master File Desa &amp; Master SubSLS</h1>

        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('mfd.index') }}" class="flex items-center gap-2" id="filterForm">
                <select name="tahun" class="border rounded-lg px-3 py-2 text-sm" onchange="document.getElementById('filterForm').submit()">
                    @foreach ($tahunOptions as $t)
                        <option value="{{ $t }}" @selected($tahun == $t)>{{ $t }}</option>
                    @endforeach
                </select>
                <select name="semester" class="border rounded-lg px-3 py-2 text-sm" onchange="document.getElementById('filterForm').submit()">
                    <option value="1" @selected($semester == '1')>Semester 1</option>
                    <option value="2" @selected($semester == '2')>Semester 2</option>
                </select>
            </form>

            @if (auth()->user()->isAdministrator())
                <button @click="addOpen = true"
                        class="bg-indigo-600 text-white rounded-lg px-4 py-2 text-sm hover:bg-indigo-700 whitespace-nowrap">
                    + Tambah Data
                </button>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-xl shadow p-4 overflow-x-auto">
        <table id="mfd-table" class="w-full text-sm">
            <thead>
                <tr class="text-left text-gray-500 border-b">
                    <th class="py-2 px-2">Kode Desa</th>
                    <th class="py-2 px-2">Nama Desa</th>
                    <th class="py-2 px-2">Kecamatan</th>
                    <th class="py-2 px-2">Jumlah SLS</th>
                    <th class="py-2 px-2">Jumlah SubSLS</th>
                    <th class="py-2 px-2">Jumlah KK</th>
                    @if (auth()->user()->isAdministrator())
                        <th class="py-2 px-2">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    {{-- Modal tambah data MFD (admin) --}}
    @if (auth()->user()->isAdministrator())
        <div x-show="addOpen" x-cloak
             class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
             @click.self="addOpen = false">
            <div class="bg-white rounded-xl max-w-md w-full p-6">
                <h3 class="font-semibold text-gray-800 mb-4">Tambah Data Master File Desa</h3>
                <form method="POST" action="{{ route('mfd.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Wilayah (Desa)</label>
                        <select name="wilayah_id" required class="w-full border rounded-lg px-3 py-2 text-sm">
                            @foreach ($wilayahOptions as $w)
                                <option value="{{ $w->id }}">{{ $w->nama_wilayah }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Kode Desa</label>
                            <input type="text" name="kode_desa" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Nama Desa</label>
                            <input type="text" name="nama_desa" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Jumlah SLS</label>
                            <input type="number" name="jumlah_sls" value="0" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Jumlah KK</label>
                            <input type="number" name="jumlah_kk" value="0" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Tahun</label>
                            <input type="number" name="tahun" value="{{ $tahun }}" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm text-gray-600 mb-1">Semester</label>
                            <select name="semester" required class="w-full border rounded-lg px-3 py-2 text-sm">
                                <option value="1" @selected($semester == '1')>1</option>
                                <option value="2" @selected($semester == '2')>2</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addOpen = false" class="px-4 py-2 text-sm rounded-lg border">Batal</button>
                        <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
$(function () {
    $('#mfd-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('mfd.data') }}",
            data: function (d) {
                d.tahun = "{{ $tahun }}";
                d.semester = "{{ $semester }}";
            }
        },
        columns: [
            { data: 'kode_desa', name: 'kode_desa' },
            { data: 'nama_desa', name: 'nama_desa' },
            { data: 'kecamatan', name: 'kecamatan', orderable: false, searchable: false },
            { data: 'jumlah_sls', name: 'jumlah_sls' },
            { data: 'jumlah_subsls', name: 'jumlah_subsls', orderable: false, searchable: false },
            { data: 'jumlah_kk', name: 'jumlah_kk' },
            @if (auth()->user()->isAdministrator())
            { data: 'aksi', name: 'aksi', orderable: false, searchable: false },
            @endif
        ]
    });
});
</script>
@endpush
