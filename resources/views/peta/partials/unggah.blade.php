{{-- Modal Unggah Peta (unggahPeta di resources/js/peta.js): pilih berkas, lihat pratinjau, lalu kirim satu per satu --}}
@php
    $batas = config('atlas.unggah_peta');
    $maksKb = \App\Support\UnggahPeta::maksKb();
    $tahunOpsi = range(config('atlas.tahun_min'), config('atlas.tahun_maks'));
@endphp
<div x-data="unggahPeta(@js(['maksBerkas' => $batas['maks_berkas'], 'maksTotalMb' => $batas['maks_total_mb'], 'tahun' => (string) old('tahun', $periode['tahun']), 'semester' => (string) old('semester', $periode['semester'])]))"
     @buka-unggah-peta.window="buka()" @keydown.escape.window="terbuka && tutup()" @beforeunload.window="tahanHalaman($event)"
     x-show="terbuka" x-cloak
     class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
     @click.self="tutup()">
    <div role="dialog" aria-modal="true" aria-label="Unggah Peta Wilkerstat"
         class="bg-permukaan rounded-xl w-full p-6 max-h-full overflow-y-auto" :class="tahap === 'pilih' ? 'max-w-lg' : 'max-w-3xl'">
        <h3 class="font-semibold text-teks mb-4" x-text="judul"></h3>

        {{-- Tahap 1: pilih periode dan berkas --}}
        <form x-show="tahap === 'pilih'" x-ref="unggah" action="{{ route('peta.store') }}" data-periksa="{{ route('peta.unggah.periksa') }}"
              @submit.prevent="periksa()" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <x-pilih-cari id="unggah-tahun" name="tahun" label="Tahun" x-model="tahun" kosong="Tahun tidak ditemukan"
                              :opsi="array_combine($tahunOpsi, $tahunOpsi)" :nilai="old('tahun', $periode['tahun'])" />
                <div>
                    <label for="unggah-semester" class="block text-sm text-teks-2 mb-1">Semester</label>
                    <select id="unggah-semester" name="semester" x-model="semester" required class="w-full border rounded-lg px-3 py-2 text-sm">
                        <option value="1">1</option>
                        <option value="2">2</option>
                    </select>
                </div>
            </div>
            <x-pilih-berkas id="unggah-berkas" name="file_peta" label="File Peta" multiple :maks-kb="$maksKb"
                            accept=".{{ implode(',.', \App\Support\UnggahPeta::EKSTENSI) }}" @berkas="berkas = $event.detail; galat = ''">
                <p>
                    Nama file harus diawali kode SubSLS 16 digit, contoh <code>9203140001000100_WSS.jpg</code>.
                    Peta dengan kode dan periode yang sama akan digantikan.
                </p>
                <p>
                    Format JPG, PNG, atau PDF. Maksimal {{ $batas['maks_berkas'] }} berkas sekali unggah,
                    {{ \App\Support\UnggahPeta::maksTeks() }} per berkas, dan {{ $batas['maks_total_mb'] }} MB seluruhnya.
                </p>
            </x-pilih-berkas>
            <p x-show="galat" x-text="galat" role="alert"
               class="bg-bahaya-latar border border-bahaya/40 text-bahaya text-sm rounded-lg px-3 py-2"></p>
            <div class="flex justify-end gap-2">
                <button type="button" @click="tutup()" class="px-4 py-2 text-sm rounded-lg border">Batal</button>
                <button type="submit" :disabled="memuat || ! berkas.length" x-text="memuat ? 'Memeriksa…' : 'Periksa Berkas'"
                        class="px-4 py-2 text-sm rounded-lg bg-aksen text-white hover:bg-aksen-kuat disabled:opacity-50 disabled:cursor-not-allowed"></button>
            </div>
        </form>

        {{-- Tahap 2-4: pratinjau, pengiriman, dan hasil memakai daftar yang sama --}}
        <div x-show="tahap !== 'pilih'" class="space-y-4">
            <dl x-show="tahap === 'pratinjau'" class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                <template x-for="[kunci, label] in kotak" :key="kunci">
                    <div class="border rounded-lg p-2">
                        <dt class="text-xs text-teks-2" x-text="label"></dt>
                        <dd class="text-xl font-bold text-teks" x-text="jumlah(kunci)"></dd>
                    </div>
                </template>
            </dl>

            <div x-show="tahap === 'proses' || tahap === 'selesai'">
                <div class="flex justify-between gap-3 text-sm text-teks mb-1">
                    <span x-text="keterangan"></span>
                    <span class="whitespace-nowrap" x-text="`${selesaiDikirim} dari ${antrean.length}`"></span>
                </div>
                <div role="progressbar" aria-label="Kemajuan unggah" aria-valuemin="0" :aria-valuemax="antrean.length" :aria-valuenow="selesaiDikirim"
                     class="h-2 rounded-full bg-permukaan-2 overflow-hidden">
                    <div class="h-full bg-hijau transition-all" :style="{ width: `${antrean.length ? (selesaiDikirim / antrean.length) * 100 : 0}%` }"></div>
                </div>
            </div>

            <p x-show="tahap === 'selesai'" role="status" x-text="ringkasan" class="text-sm font-medium text-teks"></p>

            <p x-show="tahap === 'pratinjau' && ! antrean.length" role="alert"
               class="bg-peringatan-latar border border-peringatan/40 text-peringatan text-sm rounded-lg px-3 py-2">
                Tidak ada peta yang bisa diunggah.
                <span x-show="jumlah('diabaikan')" x-text="`Kode SubSLS-nya tidak ada di ${periodeTeks}. Master SubSLS periode itu mungkin belum diunggah.`"></span>
            </p>
            <p x-show="tahap === 'pratinjau' && antrean.length && jumlah('diabaikan')"
               class="bg-peringatan-latar border border-peringatan/40 text-peringatan text-sm rounded-lg px-3 py-2"
               x-text="`${jumlah('diabaikan')} peta diabaikan karena kodenya tidak ada di ${periodeTeks}.`"></p>

            <div class="overflow-auto max-h-72 border rounded-lg">
                <table class="w-full text-sm">
                    <thead class="sticky top-0 bg-permukaan-2 text-left text-teks-2">
                        <tr><th class="py-2 px-3">Berkas</th><th class="py-2 px-3">Status</th></tr>
                    </thead>
                    <tbody>
                        <template x-for="(b, i) in urutan" :key="i">
                            <tr class="border-t align-top">
                                <td class="py-2 px-3">
                                    <span class="font-mono text-xs text-teks" :title="b.nama" x-text="namaPendek(b.nama)"></span>
                                    <span class="block text-xs text-teks-2" x-text="ukuranTeks(b.file.size)"></span>
                                </td>
                                <td class="py-2 px-3">
                                    <span class="font-medium" :class="status[b.status].warna" x-text="status[b.status].label"></span>
                                    <span class="block text-xs text-teks-2" x-show="b.catatan" x-text="b.catatan"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div x-show="tahap === 'pratinjau' && jumlah('menimpa')" class="bg-bahaya-latar border border-bahaya/40 text-bahaya text-sm rounded-lg px-3 py-2 space-y-2">
                <p role="alert">
                    <strong x-text="`${jumlah('menimpa')} peta akan MENIMPA peta yang sudah ada.`"></strong>
                    Berkas lama dihapus permanen dan tidak bisa dikembalikan.
                </p>
                <label class="flex items-center gap-2 text-teks">
                    <input type="checkbox" x-model="setuju"> Saya mengerti peta lama akan diganti
                </label>
            </div>

            <div x-show="tahap === 'proses' && mintaTutup" role="alert"
                 class="flex flex-wrap items-center justify-between gap-2 bg-peringatan-latar border border-peringatan/40 text-peringatan text-sm rounded-lg px-3 py-2">
                <span>Unggahan masih berjalan. Hentikan lalu tutup? Peta yang sudah terkirim tetap tersimpan.</span>
                <span class="flex gap-2">
                    <button type="button" @click="mintaTutup = false" class="px-3 py-1.5 rounded-lg border bg-permukaan text-teks">Lanjutkan</button>
                    <button type="button" @click="hentikan(); tutupSetelahnya = true" :disabled="tutupSetelahnya"
                            class="px-3 py-1.5 rounded-lg bg-red-700 text-white hover:bg-red-800 disabled:opacity-50">Hentikan dan tutup</button>
                </span>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <template x-if="tahap === 'pratinjau'">
                    <div class="flex flex-wrap justify-end gap-2">
                        <button type="button" @click="tahap = 'pilih'" class="px-4 py-2 text-sm rounded-lg border">Kembali</button>
                        <button type="button" @click="kirim()" :disabled="! antrean.length || (jumlah('menimpa') > 0 && ! setuju)"
                                class="inline-flex items-center gap-2 px-4 py-2 text-sm rounded-lg bg-aksen text-white hover:bg-aksen-kuat disabled:opacity-50 disabled:cursor-not-allowed">
                            <x-ikon.unggah /> <span x-text="`Unggah ${antrean.length} peta`"></span>
                        </button>
                    </div>
                </template>
                <button type="button" x-show="tahap === 'proses'" @click="hentikan()" :disabled="berhenti"
                        x-text="berhenti ? 'Menghentikan…' : 'Batal'" class="px-4 py-2 text-sm rounded-lg border disabled:opacity-50"></button>
                <template x-if="tahap === 'selesai'">
                    <div class="flex flex-wrap justify-end gap-2">
                        <button type="button" x-show="bisaDiulang.length" @click="ulangi()" class="px-4 py-2 text-sm rounded-lg border"
                                x-text="`Coba lagi (${bisaDiulang.length})`"></button>
                        <button type="button" @click="tutup()" class="px-4 py-2 text-sm rounded-lg bg-aksen text-white hover:bg-aksen-kuat">Selesai</button>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
