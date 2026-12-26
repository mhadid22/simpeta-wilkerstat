{{-- Modal unggah file per semester. Variabel: $label (MFD/SubSLS), $jenis (awalan nama file), $rute (awalan nama route) --}}
@php($contoh = $jenis.'_26_1_'.config('atlas.kode_kabupaten').'.xlsx')
<div x-data="unggahMaster" @buka-unggah.window="buka()" @keydown.escape.window="terbuka = false"
     x-show="terbuka" x-cloak
     class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
     @click.self="terbuka = false">
    <div role="dialog" aria-modal="true" aria-label="Unggah File {{ $label }}"
         class="bg-permukaan rounded-xl w-full p-6 max-h-full overflow-y-auto" :class="hasil ? 'max-w-3xl' : 'max-w-md'">
        <h3 class="font-semibold text-teks mb-4"
            x-text="hasil ? `Pratinjau {{ $label }}: ${hasil.periode}` : 'Unggah File {{ $label }}'"></h3>

        {{-- Tahap 1: unggah --}}
        <form x-show="!hasil" x-ref="unggah" action="{{ route("{$rute}.unggah.periksa") }}" enctype="multipart/form-data"
              @submit.prevent="periksa($event.target)" class="space-y-4">
            @csrf
            <div>
                <label for="unggah-file" class="block text-sm text-teks-2 mb-1">File Excel (.xlsx)</label>
                <input id="unggah-file" type="file" name="file" required accept=".xlsx" @change="galat = ''" class="w-full text-sm">
                <p class="text-xs text-teks-2 mt-2">
                    Nama file menentukan periode, contoh <code>{{ $contoh }}</code> untuk 2026 Semester 1.
                    Maksimal {{ round(config('atlas.unggah_master.maks_kb') / 1024) }} MB dan
                    {{ number_format(config('atlas.unggah_master.maks_baris'), 0, ',', '.') }} baris.
                </p>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="terbuka = false" class="px-4 py-2 text-sm rounded-lg border">Batal</button>
                <button type="submit" :disabled="memuat" x-text="memuat ? 'Memeriksa…' : 'Periksa File'"
                        class="px-4 py-2 text-sm rounded-lg bg-aksen text-white hover:bg-aksen-kuat disabled:opacity-50"></button>
            </div>
        </form>

        {{-- Tahap 2: pratinjau --}}
        <template x-if="hasil">
            <form action="{{ route("{$rute}.unggah.terapkan") }}" @submit.prevent="terapkan($event.target)" class="space-y-4">
                @csrf
                <input type="hidden" name="token" :value="hasil.token">

                <dl class="grid grid-cols-2 sm:grid-cols-6 gap-2 text-center">
                    <template x-for="[kunci, judul] in kotak" :key="kunci">
                        <div class="border rounded-lg p-2">
                            <dt class="text-xs text-teks-2" x-text="judul"></dt>
                            <dd class="text-xl font-bold text-teks" x-text="hasil.ringkasan[kunci]"></dd>
                        </div>
                    </template>
                </dl>

                <template x-if="hasil.ringkasan.ditolak">
                    <div>
                        <p class="bg-bahaya-latar border border-bahaya/40 text-bahaya text-sm rounded-lg px-3 py-2 mb-2">
                            File belum bisa diterapkan karena ada baris yang ditolak. Perbaiki barisnya, lalu unggah ulang.
                        </p>
                        <div class="overflow-auto max-h-56 border rounded-lg">
                            <table class="w-full text-sm">
                                <thead class="sticky top-0 bg-permukaan-2 text-left text-teks-2">
                                    <tr><th class="py-2 px-3">Baris</th><th class="py-2 px-3">Kode</th><th class="py-2 px-3">Alasan</th></tr>
                                </thead>
                                <tbody>
                                    <template x-for="d in hasil.ditolak" :key="d.baris">
                                        <tr class="border-t">
                                            <td class="py-2 px-3" x-text="d.baris"></td>
                                            <td class="py-2 px-3 font-mono text-xs" x-text="d.kode || '-'"></td>
                                            <td class="py-2 px-3" x-text="d.alasan"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <p class="text-xs text-teks-2 mt-1" x-show="hasil.ringkasan.ditolak > hasil.ditolak.length"
                           x-text="`Menampilkan ${hasil.ditolak.length} dari ${hasil.ringkasan.ditolak} baris yang ditolak.`"></p>
                    </div>
                </template>

                <template x-if="!hasil.ringkasan.ditolak">
                    <div class="space-y-4">
                        <p x-show="hasil.sudah_ada" class="bg-peringatan-latar border border-peringatan/40 text-peringatan text-sm rounded-lg px-3 py-2">
                            <strong>Periode ini sudah ada.</strong> Data yang ada akan DIGANTI sesuai isi file ini, termasuk nilai
                            yang pernah diubah manual. Pastikan isi file sudah benar dan terbaru.
                        </p>

                        <template x-if="hasil.ringkasan.hapus">
                            <div class="bg-bahaya-latar border border-bahaya/40 text-bahaya text-sm rounded-lg px-3 py-2">
                                <p>
                                    <strong x-text="`${hasil.ringkasan.hapus} baris tidak ada di file dan akan dihapus.`"></strong>
                                    <span x-show="hasil.ringkasan.subsls_terhapus"
                                          x-text="`${hasil.ringkasan.subsls_terhapus} SubSLS di bawahnya ikut terhapus.`"></span>
                                    <span x-show="hasil.ringkasan.peta_terkait"
                                          x-text="`${hasil.ringkasan.peta_terkait} peta terkait tetap disimpan, tetapi SubSLS-nya hilang dari Master.`"></span>
                                </p>
                                <details class="mt-1">
                                    <summary class="cursor-pointer">Lihat daftar</summary>
                                    <ul class="mt-1 max-h-32 overflow-auto font-mono text-xs">
                                        <template x-for="h in hasil.ringkasan.daftar_hapus" :key="h.kode">
                                            <li x-text="`${h.kode} ${h.nama}`"></li>
                                        </template>
                                    </ul>
                                </details>
                            </div>
                        </template>

                        <p x-show="!adaPerubahan" class="text-sm text-teks-2">Isi file sama dengan database. Tidak ada yang perlu diterapkan.</p>
                        <label x-show="adaPerubahan" class="flex items-center gap-2 text-sm text-teks">
                            <input type="checkbox" name="setuju" value="1" x-model="setuju"> Saya sudah memeriksa isi file
                        </label>
                    </div>
                </template>

                <div class="flex flex-wrap justify-end gap-2">
                    <button type="button" @click="terbuka = false" class="px-4 py-2 text-sm rounded-lg border">Tutup</button>
                    <button type="button" @click="ulang()" class="px-4 py-2 text-sm rounded-lg border">Unggah ulang</button>
                    <button type="submit" x-show="hasil.token && adaPerubahan" :disabled="!setuju || memuat"
                            x-text="memuat ? 'Menerapkan…' : 'Terapkan'"
                            class="px-4 py-2 text-sm rounded-lg bg-aksen text-white hover:bg-aksen-kuat disabled:opacity-50 disabled:cursor-not-allowed"></button>
                </div>
            </form>
        </template>

        <p x-show="galat" x-text="galat" role="alert"
           class="bg-bahaya-latar border border-bahaya/40 text-bahaya text-sm rounded-lg px-3 py-2 mt-4"></p>
    </div>
</div>
