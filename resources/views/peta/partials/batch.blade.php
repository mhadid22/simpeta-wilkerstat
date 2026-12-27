{{-- Modal Unduh Batch Peta: unggah Excel, lihat hasil pemeriksaan, lalu unduh ZIP --}}
<div x-data="batchPeta" @buka-batch.window="buka()" @keydown.escape.window="terbuka = false"
     x-show="terbuka" x-cloak
     class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
     @click.self="terbuka = false">
    <div role="dialog" aria-modal="true" aria-label="Unduh Batch Peta"
         class="bg-permukaan rounded-xl w-full p-6 max-h-full flex flex-col" :class="hasil ? 'max-w-3xl' : 'max-w-md'">
        <h3 class="font-semibold text-teks mb-4" x-text="hasil ? 'Hasil Pemeriksaan' : 'Unduh Batch Peta'"></h3>

        {{-- Tahap 1: unggah --}}
        <form x-show="!hasil" x-ref="unggah" action="{{ route('peta.batch.periksa') }}" enctype="multipart/form-data"
              @submit.prevent="periksa($event.target)" class="space-y-4">
            @csrf
            <p class="text-sm text-teks-2">
                Isi daftar kode peta di template, lalu unggah di sini.
                <a href="{{ route('peta.batch.template') }}" class="text-tautan font-medium hover:underline">Unduh Template</a>
            </p>
            <x-pilih-berkas id="batch-file" name="file" label="File Excel (.xlsx)" accept=".xlsx"
                            :maks-kb="config('atlas.batch.maks_excel_kb')" @berkas="galat = ''">
                <p>
                    Format .xlsx, maksimal {{ round(config('atlas.batch.maks_excel_kb') / 1024) }} MB.
                    Satu unduhan berisi paling banyak {{ config('atlas.batch.maks_peta') }} peta atau {{ config('atlas.batch.maks_mb') }} MB.
                </p>
            </x-pilih-berkas>
            <p x-show="galat" x-text="galat" role="alert"
               class="bg-bahaya-latar border border-bahaya/40 text-bahaya text-sm rounded-lg px-3 py-2"></p>
            <div class="flex justify-end gap-2">
                <button type="button" @click="terbuka = false" class="px-4 py-2 text-sm rounded-lg border">Batal</button>
                <button type="submit" :disabled="memuat" x-text="memuat ? 'Memeriksa…' : 'Periksa File'"
                        class="px-4 py-2 text-sm rounded-lg bg-aksen text-white hover:bg-aksen-kuat disabled:opacity-50"></button>
            </div>
        </form>

        {{-- Tahap 2: hasil --}}
        <template x-if="hasil">
            <div class="flex flex-col min-h-0">
                <dl class="grid grid-cols-2 sm:grid-cols-5 gap-2 mb-4 text-center">
                    <template x-for="[kunci, label] in ringkasan" :key="kunci">
                        <div class="border rounded-lg p-2">
                            <dt class="text-xs text-teks-2" x-text="label"></dt>
                            <dd class="text-xl font-bold text-teks" x-text="hasil.ringkasan[kunci]"></dd>
                        </div>
                    </template>
                </dl>

                <div class="overflow-auto border rounded-lg min-h-24">
                    <table class="w-full text-sm">
                        <thead class="sticky top-0 bg-permukaan-2 text-left text-teks-2">
                            <tr>
                                <th class="py-2 px-3">Baris</th>
                                <th class="py-2 px-3">Kode Peta</th>
                                <th class="py-2 px-3">Nama SLS</th>
                                <th class="py-2 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="b in hasil.baris" :key="b.baris">
                                <tr class="border-t">
                                    <td class="py-2 px-3 text-teks-2" x-text="b.baris"></td>
                                    <td class="py-2 px-3 font-mono text-xs" x-text="b.kode"></td>
                                    <td class="py-2 px-3" x-text="b.nama ?? '-'"></td>
                                    <td class="py-2 px-3">
                                        <span class="font-medium" :class="status[b.status].warna" x-text="status[b.status].label"></span>
                                        <span class="block text-xs text-teks-2" x-show="b.catatan" x-text="b.catatan"></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <form method="POST" action="{{ route('peta.batch.unduh') }}" @submit="tandaiMenyiapkan()"
                      class="flex flex-wrap justify-end gap-2 pt-4">
                    @csrf
                    <input type="hidden" name="token" :value="hasil.token">
                    <button type="button" @click="terbuka = false" class="px-4 py-2 text-sm rounded-lg border">Tutup</button>
                    <button type="button" @click="ulang()" class="px-4 py-2 text-sm rounded-lg border">Unggah ulang</button>
                    <button type="submit" :disabled="!hasil.token || menyiapkan"
                            x-text="menyiapkan ? 'Menyiapkan ZIP…' : `Unduh ZIP (${hasil.ringkasan.siap} peta)`"
                            :title="hasil.token ? `Sekitar ${hasil.ukuran_mb} MB` : 'Tidak ada peta yang siap diunduh'"
                            class="px-4 py-2 text-sm rounded-lg bg-hijau text-white hover:bg-hijau-kuat disabled:opacity-50 disabled:cursor-not-allowed"></button>
                </form>
            </div>
        </template>
    </div>
</div>
