<?php

namespace Tests\Feature;

use App\Models\MasterFileDesa;
use App\Models\MasterSubSls;
use App\Models\PetaWilkerstat;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ZipArchive;

class AtlasTest extends TestCase
{
    use RefreshDatabase;

    private const A = '9203010001000100';

    private const B = '9203010001000201';

    private const C = '9203010002000100';

    private const D = '9203020001000100';

    private const TANPA_PETA = '9203020001200100';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(PetaWilkerstat::DISK);

        foreach (['92' => 'provinsi', '9203' => 'kabupaten', '9203010' => 'kecamatan', '9203020' => 'kecamatan'] as $kode => $level) {
            Wilayah::create(['kode_wilayah' => $kode, 'nama_wilayah' => "NAMA {$kode}", 'level' => $level]);
        }
        // Sengaja tidak berurutan
        foreach ([self::D, self::B, self::C, self::A] as $kode) {
            $this->buatPeta($kode);
        }
        $this->buatSubSls(self::TANPA_PETA);
    }

    private function buatSubSls(string $kode, int $tahun = 2025): MasterSubSls
    {
        $iddesa = substr($kode, 0, 10);
        $wilayah = Wilayah::firstOrCreate(['kode_wilayah' => $iddesa], ['nama_wilayah' => "NAMA {$iddesa}", 'level' => 'desa']);
        $mfd = MasterFileDesa::firstOrCreate(['iddesa' => $iddesa, 'tahun' => $tahun, 'semester' => '2'], [
            'wilayah_id' => $wilayah->id, 'kdkab' => 3, 'nmkab' => 'KAB', 'kdkec' => 10, 'nmkec' => 'KEC',
            'kddesa' => 1, 'nmdesa' => 'DESA',
        ]);

        return MasterSubSls::create([
            'master_file_desa_id' => $mfd->id, 'idsubsls' => $kode, 'nmsls' => 'SLS '.substr($kode, 10, 4)." {$tahun}",
        ]);
    }

    private function buatPeta(string $kode, int $tahun = 2025, ?string $isi = null): PetaWilkerstat
    {
        $subSls = $this->buatSubSls($kode, $tahun);
        $path = "peta-wilkerstat/{$tahun}_2/{$kode}_WSS.jpg";
        Storage::disk(PetaWilkerstat::DISK)->put($path, $isi ?? "ISI {$kode}");

        return PetaWilkerstat::create([
            'wilayah_id' => $subSls->masterFileDesa->wilayah_id, 'master_sub_sls_id' => $subSls->id, 'idsubsls' => $kode,
            'nama_file' => "{$kode}_WSS.jpg", 'path_file' => $path, 'jenis_file' => 'jpeg', 'tahun' => $tahun, 'semester' => '2',
        ]);
    }

    private function masuk(string $role): User
    {
        $this->actingAs($user = User::factory()->create(['role' => $role]));

        return $user;
    }

    /** @param list<string|int> $kode string ditulis sebagai Text, int sebagai Number */
    private function excel(array $kode, string $judul = 'idsubsls'): UploadedFile
    {
        $buku = new Spreadsheet;
        $sheet = $buku->getActiveSheet()->setCellValue('A1', 'no')->setCellValue('B1', $judul);
        foreach ($kode as $i => $k) {
            $sheet->setCellValueExplicit('B'.($i + 2), $k, is_int($k) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
        }
        $path = tempnam(sys_get_temp_dir(), 'uji');
        (new Xlsx($buku))->save($path);
        $isi = file_get_contents($path);
        unlink($path);

        return UploadedFile::fake()->createWithContent('daftar.xlsx', $isi);
    }

    private function periksa(UploadedFile $file): TestResponse
    {
        return $this->postJson(route('peta.batch.periksa'), ['file' => $file]);
    }

    /** @return array<string, string> nama file => isi */
    private function isiZip(TestResponse $response): array
    {
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()));
        $isi = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $isi[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
        }

        return $isi;
    }

    // ---------- Hak akses ----------

    /** @return array<string, array{string, bool, bool}> role, boleh unduh, boleh kelola */
    public static function matriks(): array
    {
        return [
            'administrator' => ['administrator', true, true],
            'operator' => ['operator', true, false],
            'viewer' => ['viewer', false, false],
        ];
    }

    #[DataProvider('matriks')]
    public function test_matriks_hak_akses(string $role, bool $unduh, bool $kelola): void
    {
        $this->masuk($role);
        $peta = PetaWilkerstat::firstWhere('idsubsls', self::A);

        $halaman = $this->get(route('peta.index'))->assertOk()->assertSee(self::A);
        $this->assertSame($unduh, str_contains($halaman->content(), route('peta.download', $peta)));
        $this->assertSame($unduh, str_contains($halaman->content(), 'Unduh Batch Peta'));
        $this->assertSame($kelola, str_contains($halaman->content(), 'Unggah Peta'));

        foreach (['peta.lihat', 'peta.thumbnail'] as $rute) {
            $this->assertSame('ISI '.self::A, $this->get(route($rute, $peta))->assertOk()->streamedContent());
        }

        $statusUnduh = $unduh ? 200 : 403;
        $this->get(route('peta.download', $peta))->assertStatus($statusUnduh);
        $this->get(route('peta.batch.template'))->assertStatus($statusUnduh);
        $this->periksa($this->excel([self::A]))->assertStatus($statusUnduh);
        $this->post(route('peta.batch.unduh'), ['token' => str_repeat('x', 40)])->assertStatus($unduh ? 302 : 403);

        $this->post(route('peta.store'))->assertStatus($kelola ? 302 : 403);
        $this->postJson(route('peta.unggah.periksa'))->assertStatus($kelola ? 422 : 403);
        $this->assertSame($kelola, str_contains($halaman->content(), 'aria-label="Hapus peta '.self::A.'"'));
        $this->delete(route('peta.destroy', $peta))->assertStatus($kelola ? 302 : 403);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $peta = PetaWilkerstat::first();

        foreach (['peta.index', 'peta.lihat', 'peta.thumbnail', 'peta.download', 'peta.batch.template'] as $rute) {
            $this->get(route($rute, $rute === 'peta.index' || $rute === 'peta.batch.template' ? [] : $peta))
                ->assertRedirect(route('login'));
        }
    }

    // ---------- Filter wilayah ----------

    /** @return array<string, array{array<string, string>, list<string>}> */
    public static function filter(): array
    {
        $kab = ['prov' => '92', 'kab' => '03'];
        $desa = $kab + ['kec' => '010', 'desa' => '001'];

        return [
            'tanpa filter memakai bawaan' => [[], [self::A, self::B, self::C, self::D]],
            'provinsi' => [['prov' => '92'], [self::A, self::B, self::C, self::D]],
            'kabupaten' => [$kab, [self::A, self::B, self::C, self::D]],
            'kecamatan' => [$kab + ['kec' => '010'], [self::A, self::B, self::C]],
            'desa' => [$desa, [self::A, self::B]],
            'sls' => [$desa + ['sls' => '0002'], [self::B]],
            'subsls' => [$desa + ['sls' => '0002', 'subsls' => '01'], [self::B]],
            'level atas kosong' => [['prov' => '', 'kab' => '03'], []],
            'kode tidak dikenal diabaikan' => [$kab + ['kec' => '%', 'desa' => '001'], [self::A, self::B, self::C, self::D]],
        ];
    }

    #[DataProvider('filter')]
    public function test_filter_bertingkat(array $query, array $harapan): void
    {
        $this->masuk('operator');

        $daftar = $this->get(route('peta.index', $query))->assertOk()->viewData('petaList');

        $this->assertSame($harapan, $daftar ? $daftar->pluck('idsubsls')->all() : []);
    }

    public function test_dropdown_berlabel_kode_dan_hanya_berisi_anak_wilayah_terpilih(): void
    {
        $this->buatSubSls(self::A, 2026); // nama SLS berubah di periode baru
        $this->masuk('viewer');

        $this->get(route('peta.index', ['prov' => '92', 'kab' => '03', 'kec' => '010', 'desa' => '001', 'sls' => '0001']))
            ->assertSee('[92] NAMA 92')->assertSee('[03] NAMA 9203')->assertSee('[020] NAMA 9203020')
            ->assertSee('[002] NAMA 9203010002')->assertDontSee('NAMA 9203020001')
            ->assertSee('[0001] SLS 0001 2026')->assertDontSee('SLS 0001 2025')
            ->assertSee('[00]');

        $this->get(route('peta.index', ['prov' => '']))->assertSee('Pilih provinsi untuk menampilkan peta.');
        $this->get(route('peta.index', ['prov' => ['92']]))->assertOk();
        $this->get(route('peta.index', ['prov' => '92', 'kab' => '03', 'kec' => '020', 'desa' => '001', 'sls' => '2001']))
            ->assertSee('Belum ada peta untuk wilayah ini.');
    }

    public function test_pagination_mempertahankan_filter(): void
    {
        config(['atlas.peta_per_halaman' => 2]);
        $this->masuk('viewer');

        $this->get(route('peta.index', ['prov' => '92', 'kab' => '03', 'page' => 2]))
            ->assertSee(self::C)->assertDontSee(self::A)
            ->assertSee('prov=92&amp;kab=03&amp;page=1', false);
    }

    // ---------- Unggah ----------

    public function test_unggah_menautkan_subsls_dari_nama_file_dan_mengganti_peta_lama(): void
    {
        $this->masuk('administrator');
        $unggah = fn (string $nama) => $this->post(route('peta.store'), [
            'tahun' => 2025, 'semester' => '2', 'file_peta' => UploadedFile::fake()->image($nama, 50, 50),
        ]);

        $unggah('peta.jpg')->assertSessionHasErrors('file_peta');
        $unggah('9999999999999999_WSS.jpg')->assertSessionHasErrors('file_peta');

        $unggah(self::TANPA_PETA.'_WSS.jpg')->assertSessionHasNoErrors();
        $baru = PetaWilkerstat::firstWhere('idsubsls', self::TANPA_PETA);
        $this->assertSame(self::TANPA_PETA, $baru->masterSubSls->idsubsls);
        $this->assertSame('9203020001', $baru->wilayah->kode_wilayah);

        $lama = PetaWilkerstat::firstWhere('idsubsls', self::A);
        $unggah(self::A.'_WSS.png')->assertSessionHasNoErrors();
        $this->assertSame(1, PetaWilkerstat::where('idsubsls', self::A)->count());
        Storage::disk(PetaWilkerstat::DISK)->assertMissing($lama->path_file);
        Storage::disk(PetaWilkerstat::DISK)->assertExists($lama->refresh()->path_file);
    }

    /** @param list<string|array{string, int}> $berkas nama, atau [nama, ukuran] */
    private function periksaUnggah(array $berkas, int|string $tahun = 2025, string $semester = '2'): TestResponse
    {
        return $this->postJson(route('peta.unggah.periksa'), compact('tahun', 'semester') + [
            'berkas' => array_map(fn ($b) => ['nama' => ((array) $b)[0], 'ukuran' => ((array) $b)[1] ?? 1000], $berkas),
        ]);
    }

    public function test_periksa_unggah_memberi_status_tiap_berkas_tanpa_menyimpan(): void
    {
        $this->masuk('administrator');
        $this->buatSubSls(self::B, 2026);
        $jumlah = PetaWilkerstat::count();

        $jawaban = $this->periksaUnggah([
            self::TANPA_PETA.'_WSS.jpg', self::A.'_WSS.PNG', self::TANPA_PETA.'_revisi.pdf', '9999999999999999_WSS.jpg',
            'peta.jpg', self::B.'_WSS.docx', [self::B.'_WSS.jpg', 21 * 1024 * 1024], self::B.'1_WSS.jpg',
        ])->assertOk();

        $this->assertSame(
            ['baru', 'menimpa', 'ditolak', 'diabaikan', 'ditolak', 'ditolak', 'ditolak', 'ditolak'],
            $jawaban->json('berkas.*.status'),
        );
        $this->assertStringContainsString(self::TANPA_PETA.'_WSS.jpg', $jawaban->json('berkas.2.catatan'));
        $this->assertSame('Kode 9999999999999999 tidak ada di periode 2025 Semester 2. Peta diabaikan dan tidak diunggah.', $jawaban->json('berkas.3.catatan'));

        // Periode lain tidak dicari: A hanya ada di 2025, dan peta B milik 2025 tidak dihitung menimpa
        $this->assertSame(['diabaikan', 'baru'], $this->periksaUnggah([self::A.'_WSS.jpg', self::B.'_WSS.jpg'], 2026)->json('berkas.*.status'));
        $this->assertSame($jumlah, PetaWilkerstat::count());
    }

    public function test_periksa_unggah_menegakkan_batas(): void
    {
        config(['atlas.unggah_peta.maks_berkas' => 3, 'atlas.unggah_peta.maks_total_mb' => 2]);
        $this->masuk('administrator');
        $mb = 1024 * 1024;

        $this->periksaUnggah(['a.jpg', 'b.jpg', 'c.jpg'])->assertOk();
        $this->periksaUnggah(['a.jpg', 'b.jpg', 'c.jpg', 'd.jpg'])->assertJsonPath('message', fn ($p) => str_starts_with($p, 'Maksimal 3 berkas'));
        $this->periksaUnggah([['a.jpg', $mb], ['b.jpg', $mb]])->assertOk();
        $this->periksaUnggah([['a.jpg', $mb], ['b.jpg', $mb + 1]])->assertJsonPath('message', fn ($p) => str_starts_with($p, 'Total ukuran berkas maksimal 2 MB'));
        $this->periksaUnggah([])->assertJsonPath('message', 'Pilih berkas peta terlebih dulu.');

        foreach ([2019, 2101, 'x', ''] as $tahun) {
            $this->periksaUnggah(['a.jpg'], $tahun)->assertStatus(422)->assertJsonPath('message', 'Pilih tahun 2020 sampai 2100.');
        }
        $this->periksaUnggah(['a.jpg'], 2100, '1')->assertOk();
        $this->periksaUnggah(['a.jpg'], 2025, '3')->assertJsonPath('message', 'Pilih semester 1 atau 2.');
    }

    public function test_unggah_per_berkas_ketat_pada_periode_dan_menjawab_json(): void
    {
        $this->masuk('administrator');
        $this->buatSubSls(self::B, 2026);
        $disk = Storage::disk(PetaWilkerstat::DISK);
        $unggah = fn (string $nama, int $tahun, ?UploadedFile $file = null) => $this->postJson(route('peta.store'), [
            'tahun' => $tahun, 'semester' => '2', 'file_peta' => $file ?? UploadedFile::fake()->image($nama, 50, 50),
        ]);

        // Kode hanya ada di 2025: tidak dipaksakan ke 2026
        $unggah(self::A.'_WSS.jpg', 2026)->assertStatus(422)
            ->assertJsonPath('errors.file_peta.0', 'Kode '.self::A.' tidak ada di periode 2026 Semester 2. Peta diabaikan dan tidak diunggah.');
        $this->assertSame(0, PetaWilkerstat::where('tahun', 2026)->count());
        $unggah(self::A.'_WSS.jpg', 2019)->assertJsonValidationErrors(['tahun' => 'Pilih tahun 2020 sampai 2100.']);
        $unggah('', 2025, UploadedFile::fake()->create(self::A.'_WSS.jpg', 21 * 1024, 'image/jpeg'))->assertJsonValidationErrors('file_peta');

        $lama = PetaWilkerstat::firstWhere('idsubsls', self::B);
        $unggah(self::B.'_WSS.jpg', 2026)->assertOk()->assertJsonPath('status', 'berhasil');
        $unggah(self::B.'_WSS.png', 2026)->assertOk()->assertJsonPath('status', 'diganti');

        // Tidak ada berkas yatim, dan peta periode lain tidak berubah
        $this->assertSame(['peta-wilkerstat/2026_2/'.self::B.'_WSS.png'], $disk->files('peta-wilkerstat/2026_2'));
        $this->assertCount(1, $disk->files('peta-wilkerstat/thumbs/2026_2'));
        $this->assertSame('ISI '.self::B, $disk->get($lama->refresh()->path_file));
        $this->assertEquals([2025, 2026], PetaWilkerstat::where('idsubsls', self::B)->orderBy('tahun')->pluck('tahun')->all());
    }

    public function test_laju_unggah_dibatasi_per_pengguna(): void
    {
        config(['atlas.unggah_peta.per_menit' => 2]);
        $this->masuk('administrator');
        $this->postJson(route('peta.store'))->assertStatus(422);
        $this->postJson(route('peta.store'))->assertStatus(422);
        $this->postJson(route('peta.store'))->assertStatus(429)->assertHeader('Retry-After');

        $this->masuk('administrator');
        $this->postJson(route('peta.store'))->assertStatus(422);
    }

    public function test_periode_bawaan_form_unggah(): void
    {
        $this->masuk('administrator');
        $this->buatSubSls(self::B, 2026);
        $periode = fn (array $query) => $this->get(route('peta.index', $query))->assertOk()
            ->assertDontSee('Nama Kegiatan')->assertSee('Tahun tidak ditemukan')->viewData('periode');

        $this->assertEquals(['tahun' => 2026, 'semester' => '2'], $periode([]));
        $this->assertEquals(['tahun' => 2025, 'semester' => '1'], $periode(['periode' => '2025_1']));
    }

    // ---------- Batch ----------

    public function test_template_berkolom_text_dan_punya_petunjuk(): void
    {
        $this->masuk('operator');
        $path = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($path, $this->get(route('peta.batch.template'))->assertOk()->streamedContent());
        $buku = IOFactory::createReader('Xlsx')->load($path);

        $this->assertSame('idsubsls', $buku->getSheet(0)->getCell('A1')->getValue());
        $this->assertSame('@', $buku->getSheet(0)->getStyle('A2')->getNumberFormat()->getFormatCode());
        $this->assertSame('@', $buku->getSheet(0)->getStyle('A1001')->getNumberFormat()->getFormatCode());
        $this->assertSame('Petunjuk', $buku->getSheet(1)->getTitle());

        // Template yang diisi lalu diunggah kembali harus terbaca
        $buku->getSheet(0)->setCellValueExplicit('A2', self::A, DataType::TYPE_STRING);
        $buku->setActiveSheetIndex(1); // tersimpan saat lembar petunjuk terbuka
        (new Xlsx($buku))->save($path);
        $this->periksa(UploadedFile::fake()->createWithContent('isi.xlsx', file_get_contents($path)))
            ->assertOk()->assertJsonPath('ringkasan.siap', 1);
        unlink($path);
    }

    public function test_periksa_memberi_status_tiap_baris_lalu_zip_berisi_yang_siap_saja(): void
    {
        $this->masuk('operator');
        $this->buatPeta(self::A, 2026, 'ISI TERBARU');

        $hasil = $this->periksa($this->excel([
            ' '.self::A.' ', self::B, self::TANPA_PETA, self::A, '123', '', '9203999999999999', (int) self::C,
        ]))->assertOk();

        $this->assertSame(
            ['total' => 7, 'siap' => 2, 'belum' => 1, 'invalid' => 3, 'duplikat' => 1],
            $hasil->json('ringkasan'),
        );
        $this->assertSame(
            [2 => 'siap', 3 => 'siap', 4 => 'belum', 5 => 'duplikat', 6 => 'invalid', 8 => 'invalid', 9 => 'invalid'],
            array_column($hasil->json('baris'), 'status', 'baris'),
        );
        $this->assertSame(self::A, $hasil->json('baris.0.kode'));

        $unduhan = $this->post(route('peta.batch.unduh'), ['token' => $hasil->json('token')])->assertOk();
        $this->assertMatchesRegularExpression(
            '/peta-wilkerstat_\d{8}-\d{6}\.zip/', $unduhan->headers->get('Content-Disposition'));
        $this->assertSame(
            [self::A.'_WSS.jpg' => 'ISI TERBARU', self::B.'_WSS.jpg' => 'ISI '.self::B],
            $this->isiZip($unduhan),
        );

        $zip = $unduhan->baseResponse->getFile()->getPathname();
        ob_start();
        $unduhan->baseResponse->sendContent();
        ob_end_clean();
        $this->assertFileDoesNotExist($zip);
    }

    public function test_token_terikat_ke_pengguna_dan_kedaluwarsa(): void
    {
        $this->masuk('operator');
        $token = $this->periksa($this->excel([self::A]))->json('token');

        $pemilik = auth()->user();
        $this->masuk('operator');
        $this->post(route('peta.batch.unduh'), ['token' => $token])->assertSessionHasErrors('token');

        $this->actingAs($pemilik)->post(route('peta.batch.unduh'), ['token' => $token])->assertOk();

        PetaWilkerstat::firstWhere('idsubsls', self::A)->delete();
        $this->post(route('peta.batch.unduh'), ['token' => $token])->assertSessionHasErrors('token');

        $token = $this->periksa($this->excel([self::B]))->json('token');
        $this->travel(16)->minutes();
        $this->post(route('peta.batch.unduh'), ['token' => $token])->assertSessionHasErrors('token');
    }

    public function test_tanpa_peta_siap_tidak_ada_token(): void
    {
        $this->masuk('operator');
        Storage::disk(PetaWilkerstat::DISK)->delete(PetaWilkerstat::firstWhere('idsubsls', self::A)->path_file);

        $this->periksa($this->excel([self::A, self::TANPA_PETA]))->assertOk()
            ->assertJsonPath('ringkasan.belum', 2)->assertJsonPath('token', null);
    }

    public function test_file_yang_tidak_sesuai_ditolak(): void
    {
        $this->masuk('operator');
        $tolak = fn (UploadedFile $f, string $pesan) => $this->assertStringContainsString(
            $pesan, $this->periksa($f)->assertUnprocessable()->json('message'));

        $tolak(UploadedFile::fake()->createWithContent('a.csv', 'idsubsls'), '.xlsx');
        $tolak(UploadedFile::fake()->createWithContent('a.xlsx', 'bukan excel'), 'tidak dapat dibaca');
        $tolak(UploadedFile::fake()->create('a.xlsx', 1025), 'maksimal');
        $tolak($this->excel([self::A], 'kode'), 'tidak ditemukan');
        $tolak($this->excel([]), 'Belum ada kode');

        // Berkas kecil yang isinya mengembang besar
        $path = tempnam(sys_get_temp_dir(), 'uji');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', str_repeat(' ', 6 * 1024 * 1024));
        $zip->close();
        $tolak(UploadedFile::fake()->createWithContent('a.xlsx', file_get_contents($path)), 'terlalu besar');
        unlink($path);

        config(['atlas.batch.maks_baris' => 1]);
        $tolak($this->excel([self::A, self::B]), 'melebihi 1 baris');
        config(['atlas.batch.maks_baris' => 1000, 'atlas.batch.maks_peta' => 1]);
        $tolak($this->excel([self::A, self::B]), 'melebihi batas 1 peta');
        config(['atlas.batch.maks_peta' => 100, 'atlas.batch.maks_mb' => 0]);
        $tolak($this->excel([self::A]), 'melebihi batas 0 MB');
    }

    // ---------- Import, layout, dan branding ----------

    public function test_import_mengisi_provinsi_dan_menolak_kode_berformat_angka(): void
    {
        $tulis = function (string $nama, array $baris) {
            $buku = new Spreadsheet;
            $buku->getActiveSheet()->fromArray(array_keys($baris[0]), null, 'A1');
            foreach ($baris as $i => $b) {
                foreach (array_values($b) as $k => $nilai) {
                    $buku->getActiveSheet()->setCellValueExplicit([$k + 1, $i + 2], $nilai,
                        is_int($nilai) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                }
            }
            $path = "storage/framework/testing/{$nama}-".uniqid().'.xlsx';
            (new Xlsx($buku))->save(base_path($path));

            return $path;
        };
        $jumlah = array_fill_keys(MasterSubSls::JUMLAH, 0);
        $baris = fn (string|int $kode, string $nama) => ['semester' => '2025_2', 'idsubsls' => $kode, 'nmprov' => 'PROV BARU',
            'nmkab' => 'KAB BARU', 'nmkec' => 'KEC', 'nmdesa' => 'DESA', 'nmsls' => $nama, 'jenis' => 'SLS'] + $jumlah;
        $subsls = $tulis('subsls', [$baris('9101010001000100', 'RT 1'), $baris(9101010001000200, 'RT 2')]);
        $mfd = $tulis('mfd', [['semester' => '2025_2', 'iddesa' => '9101010001', 'nmkec' => 'KEC', 'nmdesa' => 'DESA',
            'status_desa' => 'DEFINITIF', 'status_pem' => 'DESA']]);
        Wilayah::create(['kode_wilayah' => '9101', 'nama_wilayah' => 'KAB BARU', 'level' => 'kabupaten']); // import versi lama

        try {
            $this->artisan('import:wilkerstat', ['--mfd' => $mfd, '--subsls' => $subsls, '--peta' => 'tidak-ada'])
                ->expectsOutputToContain('Lewati SubSLS 9101010001000200')->assertSuccessful();
        } finally {
            unlink(base_path($mfd));
            unlink(base_path($subsls));
        }

        $this->assertSame('PROV BARU', Wilayah::firstWhere('kode_wilayah', '9101')->parent->nama_wilayah);
        $this->assertSame(1, MasterSubSls::where('idsubsls', 'like', '9101%')->count());
    }

    public function test_judul_tab_dan_header_mengikuti_halaman(): void
    {
        $this->get(route('login'))->assertSee('<title>ATLAS - Login</title>', false)
            ->assertSee('Arsip Terpadu Layout dan Aktualisasi Spasial');
        $this->masuk('administrator');

        foreach ([
            'home' => 'Beranda', 'peta.index' => 'Peta Wilkerstat', 'mfd.index' => 'Master File Desa',
            'subsls.index' => 'Master SubSLS', 'profile.index' => 'Profil', 'pengaturan.index' => 'Pengaturan',
        ] as $rute => $judul) {
            $this->get(route($rute))->assertOk()
                ->assertSee("<title>ATLAS - {$judul}</title>", false)
                ->assertSee("truncate\">{$judul}</h1>", false)
                ->assertSee('2026 Tim TI BPS Sorsel with')
                ->assertDontSee('SIMPETA Wilkerstat');
        }
    }

    public function test_beranda_menghitung_subsls_yang_sudah_berpeta(): void
    {
        $this->masuk('viewer');
        $angka = fn () => array_values($this->get(route('home'))->assertOk()->assertDontSee('Fitur Utama')->viewData('stats'));

        $this->assertSame([2, 3, 5, 4, 4, 80.0], $angka());

        // Setelah periode baru masuk, semua angka hanya menghitung periode itu
        $this->buatPeta(self::A, 2026);
        $this->buatSubSls(self::B, 2026);
        $this->assertSame([1, 1, 2, 1, 1, 50.0], $angka());
    }
}
