<div class="flex gap-2">
    <button type="button" class="text-xs text-blue-600 hover:underline"
            onclick="alert('Buka form edit untuk MFD ID {{ $mfd->id }} (implementasikan modal edit sesuai kebutuhan)')">
        Ubah
    </button>
    <form method="POST" action="{{ route('mfd.destroy', $mfd) }}" onsubmit="return confirm('Hapus data ini?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-xs text-red-500 hover:underline">Hapus</button>
    </form>
</div>
