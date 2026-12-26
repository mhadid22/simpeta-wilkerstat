@extends('layouts.app')
@section('title', 'Profil Saya')

@section('content')
    <h1 class="text-xl font-bold text-gray-800 mb-6">Profil Saya</h1>

    <div class="bg-white rounded-xl shadow divide-y max-w-3xl">
        @php
            $rows = [
                'Username'     => $user->username,
                'NIP'          => $user->nip ?? '-',
                'Nama'         => $user->name,
                'Email'        => $user->email,
                'Jabatan'      => $user->jabatan ?? '-',
                'Satuan Kerja' => $user->satuanKerja->nama_satker ?? '-',
                'Role'         => ucfirst($user->role),
                'Wilayah'      => $user->wilayah->nama_lengkap ?? '-',
            ];
        @endphp

        @foreach ($rows as $label => $value)
            <div class="grid grid-cols-3 px-6 py-3 {{ $loop->even ? 'bg-gray-50' : '' }}">
                <div class="text-gray-500 text-sm">{{ $label }}</div>
                <div class="col-span-2 text-sm text-gray-800">: &nbsp; {{ $value }}</div>
            </div>
        @endforeach
    </div>
@endsection
