<?php

namespace App\Console\Commands;

use App\Models\MasterFileDesa;
use App\Models\MasterSubSls;
use App\Models\PetaWilkerstat;
use App\Models\SatuanKerja;
use App\Models\Wilayah;
use App\Support\PetaThumbnail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;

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
        {--periode= : Periode peta, contoh 2026_1 (bawaan: periode terbaru tiap SubSLS)}';

    protected $description = 'Import data Master File Desa, Master SubSLS, dan peta JPG wilkerstat dari file BPS';

    public function handle(): int
    {
        if ($this->option('periode') && ! preg_match('/^\d{4}_[12]$/', $this->option('periode'))) {
            $this->error('Format --periode harus tahun_semester, contoh 2026_1.');

            return self::INVALID;
        }

        // Satu transaksi: jauh lebih sedikit commit, dan data tidak setengah masuk bila gagal
        DB::transaction(function () {
            $this->importMasterFileDesa(base_path($this->option('mfd')));
            $this->importMasterSubSls(base_path($this->option('subsls')));
        });

        $this->importPeta(base_path($this->option('peta')));

        $this->info('Import selesai.');

        return self::SUCCESS;
    }

    /**
     * Baca file Excel menjadi array asosiatif per baris (baris pertama = header).
     */
    protected function readSheet(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false); // nilai mentah: angka tetap angka

        // Lepas referensi melingkar PhpSpreadsheet supaya memorinya bisa dibebaskan
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        $header = array_map('trim', array_shift($rows));

        return array_map(fn ($row) => array_combine($header, $row), $rows);
    }

    protected function importMasterFileDesa(string $path): void
    {
        if (! file_exists($path)) {
            $this->warn("File MFD tidak ditemukan: {$path}");
            return;
        }

        $rows = $this->readSheet($path);
        $this->info('Mengimpor Master File Desa: ' . count($rows) . ' baris...');

        // Pastikan satuan kerja BPS Kab. Sorong Selatan tersedia
        $satuanKerja = SatuanKerja::firstOrCreate(
            ['kode_satker' => '9203'],
            ['nama_satker' => 'BPS Kabupaten Sorong Selatan']
        );

        $bar = $this->output->createProgressBar(count($rows));

        foreach ($rows as $row) {
            [$tahun, $semester] = $this->parsePeriode((string) $row['semester']);

            $iddesa = (string) $row['iddesa'];
            $kodeProv = substr($iddesa, 0, 2);
            $kodeKab = substr($iddesa, 0, 4); // prov(2)+kab(2)
            $kodeKec = substr($iddesa, 0, 7); // + kec(3)

            $wilayahProv = Wilayah::firstOrCreate(
                ['kode_wilayah' => $kodeProv],
                ['nama_wilayah' => $row['nmprov'], 'level' => 'provinsi']
            );

            // updateOrCreate: kabupaten dari import versi lama belum punya induk provinsi
            $wilayahKab = Wilayah::updateOrCreate(
                ['kode_wilayah' => $kodeKab],
                ['nama_wilayah' => $row['nmkab'], 'level' => 'kabupaten', 'parent_id' => $wilayahProv->id]
            );

            $wilayahKec = Wilayah::firstOrCreate(
                ['kode_wilayah' => $kodeKec],
                ['nama_wilayah' => $row['nmkec'], 'level' => 'kecamatan', 'parent_id' => $wilayahKab->id]
            );

            $wilayahDesa = Wilayah::updateOrCreate(
                ['kode_wilayah' => $iddesa],
                ['nama_wilayah' => $row['nmdesa'], 'level' => 'desa', 'parent_id' => $wilayahKec->id]
            );

            MasterFileDesa::updateOrCreate(
                ['iddesa' => $iddesa, 'tahun' => $tahun, 'semester' => $semester],
                [
                    'wilayah_id'  => $wilayahDesa->id,
                    'kdkab'       => $row['kdkab'],
                    'nmkab'       => $row['nmkab'],
                    'kdkec'       => $row['kdkec'],
                    'nmkec'       => $row['nmkec'],
                    'kddesa'      => $row['kddesa'],
                    'nmdesa'      => $row['nmdesa'],
                    'klas'        => $row['klas'] ?? null,
                    'status_desa' => $row['status_desa'] ?? null,
                    'status_pem'  => $row['status_pem'] ?? null,
                    'latitude'    => $row['latitude'] ?? null,
                    'longitude'   => $row['longitude'] ?? null,
                    'jml_subsls'  => $row['jml_subsls'] ?? 0,
                    'jml_sls'     => $row['jml_sls'] ?? 0,
                    'jml_nonsls'  => $row['jml_nonsls'] ?? 0,
                    'jml_bs'      => $row['jml_bs'] ?? null,
                    'updated_by'  => null,
                ]
            );

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        unset($satuanKerja);
    }

    protected function importMasterSubSls(string $path): void
    {
        if (! file_exists($path)) {
            $this->warn("File Master SubSLS tidak ditemukan: {$path}");
            return;
        }

        $rows = $this->readSheet($path);
        $this->info('Mengimpor Master SubSLS: ' . count($rows) . ' baris...');

        $bar = $this->output->createProgressBar(count($rows));
        $mfdPerPeriode = []; // "tahun_semester" => [iddesa => id]

        foreach ($rows as $row) {
            // Excel hanya menyimpan 15 digit angka, jadi digit ke-16 pada sel Number tidak bisa dipercaya
            if (! is_string($row['idsubsls']) || ! preg_match('/^\d{16}$/D', $row['idsubsls'])) {
                $this->warn("  Lewati SubSLS {$row['idsubsls']}: kode harus 16 digit dan selnya berformat Text.");
                $bar->advance();
                continue;
            }

            $idsubsls = $row['idsubsls'];
            [$tahun, $semester] = $this->parsePeriode((string) $row['semester']);

            // idsubsls 16 digit, iddesa adalah 10 digit pertamanya
            $iddesa = substr($idsubsls, 0, 10);

            $mfdPerPeriode["{$tahun}_{$semester}"] ??= MasterFileDesa::where('tahun', $tahun)
                ->where('semester', $semester)
                ->pluck('id', 'iddesa');

            $mfdId = $mfdPerPeriode["{$tahun}_{$semester}"][$iddesa] ?? null;

            if (! $mfdId) {
                $this->warn("  Lewati SubSLS {$idsubsls}: MFD induk ({$iddesa}, {$tahun}/{$semester}) belum ada. Import MFD dulu.");
                $bar->advance();
                continue;
            }

            MasterSubSls::updateOrCreate(
                ['idsubsls' => $idsubsls, 'master_file_desa_id' => $mfdId],
                [
                    'nmsls'         => $row['nmsls'] ?? '',
                    'nama_ketua'    => $row['nama_ketua'] ?? null,
                    'jenis'         => $row['jenis'] ?? null,
                    'kdsls'         => $row['kdsls'] ?? null,
                    'kdsubsls'      => $row['kdsubsls'] ?? null,
                    'klas'          => $row['klas'] ?? null,
                    'jumlah_kk'     => $row['jumlah_kk'] ?? 0,
                    'jumlah_bstt'   => $row['jumlah_bstt'] ?? 0,
                    'jumlah_bsbtt'  => $row['jumlah_bsbtt'] ?? 0,
                    'jumlah_bsttk'  => $row['jumlah_bsttk'] ?? 0,
                    'jumlah_bku'    => $row['jumlah_bku'] ?? 0,
                    'jumlah_usaha'  => $row['jumlah_usaha'] ?? 0,
                    'jumlah_muatan' => $row['jumlah_muatan'] ?? 0,
                    'dominan'       => $row['dominan'] ?? null,
                ]
            );

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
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
                    [$tahun, $semester] = $this->parsePeriode($periode);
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

    /**
     * Ubah format semester sumber "2025_2" menjadi [tahun, semester].
     */
    protected function parsePeriode(string $semesterMentah): array
    {
        [$tahun, $semester] = explode('_', $semesterMentah);

        return [(int) $tahun, $semester];
    }
}
