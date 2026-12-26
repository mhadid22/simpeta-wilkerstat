@extends('layouts.app')
@section('title', 'Pengaturan Pengguna')

@section('content')
<div x-data="{ addOpen: false }">

    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-bold text-gray-800">Daftar Pengguna</h1>
        <button @click="addOpen = true"
                class="bg-indigo-600 text-white rounded-lg px-4 py-2 text-sm hover:bg-indigo-700">
            + Tambah Pengguna
        </button>
    </div>

    <div class="bg-white rounded-xl shadow overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-gray-500 border-b">
                    <th class="py-3 px-4">Nama</th>
                    <th class="py-3 px-4">Username</th>
                    <th class="py-3 px-4">NIP</th>
                    <th class="py-3 px-4">Jabatan</th>
                    <th class="py-3 px-4">Role</th>
                    <th class="py-3 px-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $u)
                    <tr class="border-b last:border-0">
                        <td class="py-3 px-4 font-medium text-gray-800">{{ $u->name }}</td>
                        <td class="py-3 px-4 text-gray-600">{{ $u->username }}</td>
                        <td class="py-3 px-4 text-gray-600">{{ $u->nip ?? '-' }}</td>
                        <td class="py-3 px-4 text-gray-600">{{ $u->jabatan ?? '-' }}</td>
                        <td class="py-3 px-4">
                            <form method="POST" action="{{ route('pengaturan.updateRole', $u) }}"
                                  x-data x-on:change="$el.submit()">
                                @csrf @method('PATCH')
                                <select name="role"
                                        class="border rounded-lg px-2 py-1 text-xs
                                               {{ $u->role === 'administrator' ? 'text-red-600' : ($u->role === 'viewer' ? 'text-amber-600' : 'text-emerald-600') }}"
                                        {{ $u->id === auth()->id() ? 'disabled' : '' }}>
                                    <option value="administrator" @selected($u->role === 'administrator')>Administrator</option>
                                    <option value="viewer" @selected($u->role === 'viewer')>Viewer</option>
                                    <option value="operator" @selected($u->role === 'operator')>Operator</option>
                                </select>
                            </form>
                        </td>
                        <td class="py-3 px-4">
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('pengaturan.destroy', $u) }}"
                                      data-nama="{{ $u->name }}"
                                      onsubmit="return confirm('Hapus pengguna ' + this.dataset.nama + '?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-500 text-xs hover:underline">Hapus</button>
                                </form>
                            @else
                                <span class="text-xs text-gray-300">Akun Anda</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Modal tambah pengguna --}}
    <div x-show="addOpen" x-cloak
         class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
         @click.self="addOpen = false">
        <div class="bg-white rounded-xl max-w-lg w-full p-6">
            <h3 class="font-semibold text-gray-800 mb-4">Tambah Pengguna Baru</h3>
            <form method="POST" action="{{ route('pengaturan.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" required class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">NIP</label>
                        <input type="text" name="nip" class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-sm text-gray-600 mb-1">Email</label>
                    <input type="email" name="email" required placeholder="muh.hadid@bps.go.id"
                           class="w-full border rounded-lg px-3 py-2 text-sm">
                    <p class="text-xs text-gray-400 mt-1">
                        Hanya domain @bps.go.id atau @gmail.com. Username login otomatis diambil
                        dari bagian sebelum "@" (contoh: muh.hadid).
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Jabatan</label>
                        <input type="text" name="jabatan" class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Role</label>
                        <select name="role" required class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="administrator">Administrator</option>
                            <option value="viewer">Viewer</option>
                            <option value="operator" selected>Operator</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Satuan Kerja</label>
                        <select name="satuan_kerja_id" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="">- Pilih -</option>
                            @foreach ($satuanKerjaOptions as $sk)
                                <option value="{{ $sk->id }}">{{ $sk->nama_satker }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Wilayah</label>
                        <select name="wilayah_id" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="">- Pilih -</option>
                            @foreach ($wilayahOptions as $w)
                                <option value="{{ $w->id }}">{{ $w->nama_wilayah }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Kata Sandi</label>
                        <input type="password" name="password" required class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Konfirmasi Sandi</label>
                        <input type="password" name="password_confirmation" required class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addOpen = false" class="px-4 py-2 text-sm rounded-lg border">Batal</button>
                    <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
