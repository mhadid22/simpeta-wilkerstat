<?php

namespace App\Console\Commands;

use App\Models\MasterSubSls;
use App\Models\PetaWilkerstat;
use App\Support\ImportMaster;
use App\Support\PetaThumbnail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ImportWilkerstatData extends Command
{
    /**
     * php artisan import:wilkerstat
     *   --mfd=database/imports/mfd_25_2_9203.xlsx
     *   --subsls=database/imports/msubsls_25_2_9203.xlsx
     *   --peta=database/imports/peta
     */
    protected $signature = 'import:wilkerstat
        {--mfd=database/imports/mfd_25_2_9203.xlsx : Path file Excel Master File Desa}
        {--subsls=database/imports/msubsls_25_2_9203.xlsx : Path file Excel Master SubSLS}
        {--peta=database/imports/peta : Folder berisi file JPG peta wilkerstat}
        {--periode= : Periode peta, contoh 2026_1 (bawaan: periode terbaru tiap SubSLS)}
        {--hapus : Hapus desa dan SubSLS periode itu yang tidak ada di file SubSLS}';

    protected $description = 'Import data Master File Desa, Master SubSLS, dan peta JPG wilkerstat dari file BPS';

    public function handle(): int
    {
        if ($this->option('periode') && ! preg_match('/^\d{4}_[12]$/', $this->option('periode'))) {
            $this->error('Format --periode harus tahun_semester, contoh 2026_1.');

            return self::INVALID;
        }

        // Satu transaksi: jauh lebih sedikit commit, dan data tidak setengah masuk bila gagal
        try {
            DB::transaction(function () {
                // SubSLS membentuk desa, MFD hanya melengkapinya
                $this->importMaster(ImportMaster::SUBSLS, base_path($this->option('subsls')));
                $this->importMaster(ImportMaster::MFD, base_path($this->option('mfd')));
            });
        } catch (ValidationException $e) {
            $this->error($e->getMessage().' Tidak ada data master yang diubah.');

            return self::FAILURE;
        }

        $this->importPeta(base_path($this->option('peta')));

        $this->info('Import selesai.');

        return self::SUCCESS;
    }

    protected function importMaster(string $jenis, string $path): void
    {
        $label = $jenis === ImportMaster::MFD ? 'Master File Desa' : 'Master SubSLS';
        $satuan = $jenis === ImportMaster::MFD ? 'desa' : 'SubSLS';

        if (! file_exists($path)) {
            $this->warn("File {$label} tidak ditemukan: {$path}");

            return;
        }

        $import = ImportMaster::untuk($jenis);
        ['kolom' => $kolom, 'baris' => $baris] = ImportMaster::baca($path);
        $import->pastikanKolom($kolom);
        $this->info("Mengimpor {$label}: ".count($baris).' baris...');
        ['periode' => $periode, 'ditolak' => $ditolak] = $import->susun($baris);

        foreach ($ditolak as $d) {
            $this->warn("  Lewati {$satuan} {$d['kode']} (baris {$d['baris']}): {$d['alasan']}.");
        }

        foreach ($periode as $kunci => $isi) {
            [$tahun, $semester] = ImportMaster::pecah($kunci);
            $r = $import->ringkas($tahun, $semester, $isi);
            // Baris yang ditolak tampak seperti tidak ada di file, jadi jangan menghapus apa pun
            $hapus = $this->option('hapus') && ! $ditolak;

            $import->terapkan($tahun, $semester, $isi, $hapus);
            $this->line("  {$tahun} Semester {$semester}: {$r['baru']} baru, {$r['berubah']} berubah, {$r['tetap']} tetap, ".($hapus ? $r['hapus'] : 0).' dihapus.');

            if ($tanpaMfd = count($r['daftar_tanpa_mfd'] ?? [])) {
                $this->warn("  {$tanpaMfd} desa di Master SubSLS tidak ada di file MFD, jadi statusnya tidak diperbarui.");
            }

            $sisa = $r['hapus'] + ($r['desa_hapus'] ?? 0);
            if ($sisa && ! $hapus) {
                $this->warn("  {$r['hapus']} SubSLS dan {$r['desa_hapus']} desa di database tidak ada di file dan dibiarkan. ".($ditolak
                    ? 'Perbaiki dulu baris yang dilewati, lalu gunakan --hapus.'
                    : 'Gunakan --hapus untuk menghapusnya.'));
            }
        }
    }

    protected function importPeta(string $folder): void
    {
        if (! is_dir($folder)) {
            $this->warn("Folder peta tidak ditemukan: {$folder}");
            return;
        }

        $files = File::files($folder);
        $this->info('Mengimpor peta JPG: ' . count($files) . ' file...');

        $bar = $this->output->createProgressBar(count($files));

        foreach ($files as $file) {
            $filename = $file->getFilename();

            // Pola nama file: {idsubsls 16 digit}_WSS.jpg
            if (! preg_match('/^(\d{16})_/', $filename, $m)) {
                $this->warn("  Lewati {$filename}: pola nama file tidak dikenali.");
                $bar->advance();
                continue;
            }

            $idsubsls = $m[1];
            // SubSLS yang sama bisa ada di beberapa periode; pakai periode terbaru
            $subSls = MasterSubSls::with('masterFileDesa')
                ->where('idsubsls', $idsubsls)
                ->when($this->option('periode'), function ($q, $periode) {
                    [$tahun, $semester] = ImportMaster::pecah($periode);
                    $q->whereRelation('masterFileDesa', fn ($m) => $m->where('tahun', $tahun)->where('semester', $semester));
                })
                ->get()
                ->sortByDesc(fn ($s) => [$s->masterFileDesa->tahun, $s->masterFileDesa->semester])
                ->first();

            if (! $subSls) {
                $this->warn("  Lewati {$filename}: data SubSLS {$idsubsls} tidak ditemukan. Import Master SubSLS dulu.");
                $bar->advance();
                continue;
            }

            $mfd = $subSls->masterFileDesa;

            // Satu folder per periode; file yang isinya berubah (peta revisi) menggantikan yang lama
            $disk = Storage::disk(PetaWilkerstat::DISK);
            $storedPath = "peta-wilkerstat/{$mfd->tahun}_{$mfd->semester}/{$filename}";
            $berubah = ! $disk->exists($storedPath)
                || hash_file('xxh128', $disk->path($storedPath)) !== hash_file('xxh128', $file->getPathname());

            if ($berubah) {
                $disk->put($storedPath, file_get_contents($file->getPathname()));
            }

            if ($berubah || ! $disk->exists(PetaThumbnail::path($storedPath))) {
                $disk->delete(PetaThumbnail::path($storedPath));
                PetaThumbnail::buat($storedPath);
            }

            $kunci = ['idsubsls' => $idsubsls, 'tahun' => $mfd->tahun, 'semester' => $mfd->semester];
            $pathLama = PetaWilkerstat::where($kunci)->value('path_file');

            PetaWilkerstat::updateOrCreate(
                $kunci,
                [
                    'wilayah_id'        => $mfd->wilayah_id,
                    'master_sub_sls_id' => $subSls->id,
                    'nama_kegiatan'     => 'WSS', // Wilayah Kerja Statistik SubSLS - sesuaikan bila perlu
                    'nama_file'         => $filename,
                    'path_file'         => $storedPath,
                    'jenis_file'        => 'jpeg',
                    'uploaded_by'       => null,
                ]
            );

            // Bersihkan file dari lokasi lama bila tidak lagi dipakai peta mana pun
            if ($pathLama && $pathLama !== $storedPath && ! PetaWilkerstat::where('path_file', $pathLama)->exists()) {
                $disk->delete([$pathLama, PetaThumbnail::path($pathLama)]);
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
    }
}
