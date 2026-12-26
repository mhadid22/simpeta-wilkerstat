<div class="flex items-center gap-3">
    <div role="progressbar" aria-label="Kelengkapan {{ $nama }}" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100"
         class="flex-1 h-2 rounded-full bg-garis overflow-hidden">
        <div class="h-full rounded-full bg-sukses" style="width: {{ $persen }}%"></div>
    </div>
    <span class="w-14 text-right tabular-nums">{{ str_replace('.', ',', (string) $persen) }}%</span>
</div>
