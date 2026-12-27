{{-- Filter tahun dan semester halaman Master dan Beranda. Mengganti tahun membuka semester terbarunya. --}}
<form method="GET" class="flex items-center gap-2">
    <select name="tahun" aria-label="Tahun" class="border rounded-lg px-3 py-2 text-sm"
            onchange="this.form.semester.disabled = true; this.form.submit()">
        @forelse ($tahunOptions as $t)
            <option value="{{ $t }}" @selected($tahun == $t)>{{ $t }}</option>
        @empty
            <option value="">Belum ada data</option>
        @endforelse
    </select>
    <select name="semester" aria-label="Semester" class="border rounded-lg px-3 py-2 text-sm" onchange="this.form.submit()">
        @foreach ($semesterOptions ?? ['1', '2'] as $s)
            <option value="{{ $s }}" @selected($semester === $s)>Semester {{ $s }}</option>
        @endforeach
    </select>
</form>
