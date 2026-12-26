<?php

namespace Tests\Feature;

use App\Models\MasterFileDesa;
use App\Models\MasterSubSls;
use App\Models\PetaWilkerstat;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MasterTest extends TestCase
{
    use RefreshDatabase;

    private const DESA = ['9203010001' => 'MATE', '9203010002' => 'ISOGO', '9203140001' => 'PASIR PUTIH'];

    private function masuk(string $role): User
    {
        $this->actingAs($user = User::factory()->create(['role' => $role]));

        return $user;
    }

    /** @param list<array<string, mixed>> $baris int ditulis sebagai Number, string sebagai Text */
    private function excel(string $nama, array $baris): UploadedFile
    {
        $buku = new Spreadsheet;
        $sheet = $buku->getActiveSheet()->fromArray(array_keys($baris[0]), null, 'A1');
        foreach ($baris as $i => $b) {
            foreach (array_values($b) as $k => $v) {
                $sheet->setCellValueExplicit([$k + 1, $i + 2], $v, is_string($v) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'uji');
        (new Xlsx($buku))->save($path);
        $isi = file_get_contents($path);
        unlink($path);

        return UploadedFile::fake()->createWithContent($nama, $isi);
    }

    private function barisMfd(string $kode, string $nama, string $semester = '2025_2', array $ganti = []): array
    {
        return array_replace([
            'semester' => $semester, 'iddesa' => $kode, 'nmprov' => 'PAPUA BARAT DAYA', 'kdkab' => '03', 'nmkab' => 'SORONG SELATAN',
            'kdkec' => substr($kode, 4, 3), 'nmkec' => 'KEC '.substr($kode, 4, 3), 'kddesa' => substr($kode, 7), 'nmdesa' => $nama,
            'latitude' => -1.525, 'jml_sls' => 1, 'jml_nonsls' => 1, 'jml_subsls' => 2,
        ], $ganti);
    }

    private function barisSubSls(string $kode, string $semester = '2025_2', array $ganti = []): array
    {
        return array_replace([
            'semester' => $semester, 'idsubsls' => $kode, 'nmsls' => 'HUTAN', 'nama_ketua' => 'NAMA RAHASIA', 'jenis' => 'NONSLS',
            'kdsls' => '1', 'kdsubsls' => '0', 'jumlah_kk' => 10, 'jumlah_bstt' => 0, 'jumlah_bsbtt' => 0, 'jumlah_bsttk' => 0,
            'jumlah_bku' => 0, 'jumlah_usaha' => 0, 'jumlah_muatan' => 12,
        ], $ganti);
    }

    private function periksa(string $rute, UploadedFile $file): TestResponse
    {
        return $this->postJson(route("{$rute}.unggah.periksa"), ['file' => $file]);
    }

    private function terapkan(string $rute, UploadedFile $file): TestResponse
    {
        $token = $this->periksa($rute, $file)->assertOk()->json('token');

        return $this->postJson(route("{$rute}.unggah.terapkan"), ['token' => $token, 'setuju' => 1])->assertOk();
    }

    private function isiMfd(string $semester = '2025_2', ?array $desa = null): UploadedFile
    {
        $desa ??= self::DESA;

        return $this->excel('mfd_'.substr($semester, 2).'_9203.xlsx',
            array_map(fn ($k, $n) => $this->barisMfd((string) $k, $n, $semester), array_keys($desa), $desa));
    }

    /** Dua SubSLS per desa. */
    private function isiSubSls(string $semester = '2025_2', ?array $desa = null): UploadedFile
    {
        $baris = [];
        foreach (array_keys($desa ?? self::DESA) as $k) {
            array_push($baris, $this->barisSubSls("{$k}000100", $semester), $this->barisSubSls("{$k}200100", $semester));
        }

        return $this->excel('msubsls_'.substr($semester, 2).'_9203.xlsx', $baris);
    }

    private function isiAwal(string $semester = '2025_2'): void
    {
        $this->masuk('administrator');
        $this->terapkan('mfd', $this->isiMfd($semester));
        $this->terapkan('subsls', $this->isiSubSls($semester));
    }

    private function data(string $rute, array $query = [], string $semester = '2'): TestResponse
    {
        return $this->getJson(route("{$rute}.data", $query + ['draw' => 1, 'start' => 0, 'length' => 10, 'tahun' => 2025, 'semester' => $semester]))
            ->assertOk();
    }

    private function cari(string $rute, string $kata, array $kolom, string $urut = 'asc'): TestResponse
    {
        return $this->data($rute, [
            'columns' => array_map(fn ($k) => ['data' => $k, 'name' => $k, 'searchable' => 'true', 'orderable' => 'true',
                'search' => ['value' => '', 'regex' => 'false']], $kolom),
            'search' => ['value' => $kata, 'regex' => 'false'],
            'order' => [['column' => 0, 'dir' => $urut]],
        ]);
    }

    // ---------- Hak akses ----------

    /** @return array<string, array{string, bool}> */
    public static function role(): array
    {
        return ['administrator' => ['administrator', true], 'operator' => ['operator', false], 'viewer' => ['viewer', false]];
    }

    #[DataProvider('role')]
    public function test_semua_role_melihat_hanya_admin_mengubah(string $role, bool $admin): void
    {
        $this->isiAwal();
        $subsls = MasterSubSls::first();
        $this->masuk($role);

        foreach (['mfd' => 'Unggah File MFD', 'subsls' => 'Unggah File SubSLS'] as $rute => $tombol) {
            $halaman = $this->get(route("{$rute}.index"))->assertOk()->assertSee('aria-controls="menu-', false);
            $this->assertSame($admin, str_contains($halaman->content(), $tombol));
            $this->data($rute);
            $this->postJson(route("{$rute}.unggah.periksa"))->assertStatus($admin ? 422 : 403);
            $this->postJson(route("{$rute}.unggah.terapkan"))->assertStatus($admin ? 422 : 403);
        }

        $this->patchJson(route('subsls.update', $subsls), array_fill_keys(MasterSubSls::JUMLAH, 1))->assertStatus($admin ? 200 : 403);
    }

    // ---------- Tabel ----------

    public function test_tabel_mfd_berlabel_kode_dan_bisa_dicari(): void
    {
        $this->isiAwal();
        $this->masuk('viewer');

        $this->assertEquals([
            'iddesa' => '9203010001', 'jml_sls' => 1, 'jml_nonsls' => 1, 'jml_subsls' => 2,
            'kecamatan' => '[010] KEC 010', 'desa' => '[001] MATE',
        ], $this->data('mfd')->json('data.0'));

        $kolom = ['iddesa', 'kecamatan', 'desa'];
        foreach (['140' => 1, 'mate' => 1, '[010]' => 2, 'kec 010' => 2, '%' => 0, '_' => 0, 'tidak ada' => 0] as $kata => $jumlah) {
            $this->assertSame($jumlah, $this->cari('mfd', (string) $kata, $kolom)->json('recordsFiltered'), "cari {$kata}");
        }
        $this->assertSame('9203140001', $this->cari('mfd', '', $kolom, 'desc')->json('data.0.iddesa'));
    }

    public function test_tabel_subsls_lengkap_tanpa_nama_ketua(): void
    {
        $this->isiAwal();
        $this->masuk('operator');

        $baris = $this->data('subsls')->assertDontSee('RAHASIA')->json('data.1');
        unset($baris['id']);
        $this->assertEqualsCanonicalizing([
            'idsubsls' => '9203010001200100', 'kecamatan' => '[010] KEC 010', 'desa' => '[001] MATE', 'sls' => '[2001] HUTAN',
            'kode_subsls' => '00', 'jenis' => 'NONSLS', 'jumlah_kk' => 10, 'jumlah_bstt' => 0, 'jumlah_bsbtt' => 0,
            'jumlah_bsttk' => 0, 'jumlah_bku' => 0, 'jumlah_usaha' => 0, 'jumlah_muatan' => 12,
        ], $baris);

        $kolom = ['idsubsls', 'kecamatan', 'desa', 'sls', 'kode_subsls', 'jenis'];
        $this->assertSame(3, $this->cari('subsls', '[2001] hutan', $kolom)->json('recordsFiltered'));
        $this->assertSame(2, $this->cari('subsls', 'pasir', $kolom)->json('recordsFiltered'));
        // Isi nama ketua tidak bisa ditebak lewat pencarian: kolomnya diabaikan, jadi hasil tidak berbeda
        $this->assertSame(
            $this->cari('subsls', 'BUKAN NAMA', ['nama_ketua'])->json('recordsFiltered'),
            $this->cari('subsls', 'RAHASIA', ['nama_ketua'])->json('recordsFiltered'),
        );
    }

    public function test_jumlah_query_tidak_bertambah_seiring_data(): void
    {
        $hitung = function (string $url) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson($url)->assertOk();

            return count(DB::getQueryLog());
        };
        $url = [
            route('home'),
            route('mfd.data', ['draw' => 1, 'start' => 0, 'length' => 50, 'tahun' => 2025, 'semester' => '2']),
            route('subsls.data', ['draw' => 1, 'start' => 0, 'length' => 50, 'tahun' => 2025, 'semester' => '2']),
        ];
        $this->masuk('administrator');
        $satu = ['9203010001' => 'MATE'];
        $this->terapkan('mfd', $this->isiMfd(desa: $satu));
        $this->terapkan('subsls', $this->isiSubSls(desa: $satu));
        $awal = array_map($hitung, $url);

        $banyak = [];
        foreach (range(1, 12) as $i) {
            $banyak[sprintf('9203%03d001', $i * 10)] = "DESA {$i}";
        }
        $this->terapkan('mfd', $this->isiMfd(desa: $banyak));
        $this->terapkan('subsls', $this->isiSubSls(desa: $banyak));

        $this->assertSame($awal, array_map($hitung, $url));
    }

    // ---------- Unggah ----------

    public function test_unggah_ulang_idempoten_dan_periode_baru_muncul_di_filter(): void
    {
        $this->isiAwal();
        $this->assertSame('PAPUA BARAT DAYA', Wilayah::firstWhere('kode_wilayah', '9203010001')->parent->parent->parent->nama_wilayah);

        foreach (['mfd' => [$this->isiMfd(), 3], 'subsls' => [$this->isiSubSls(), 6]] as $rute => [$file, $jumlah]) {
            $this->periksa($rute, $file)->assertOk()->assertJsonPath('sudah_ada', true)
                ->assertJsonPath('ringkasan.tetap', $jumlah)->assertJsonPath('ringkasan.baru', 0)
                ->assertJsonPath('ringkasan.berubah', 0)->assertJsonPath('ringkasan.hapus', 0);
        }

        $this->periksa('mfd', $this->isiMfd('2026_1'))->assertJsonPath('sudah_ada', false)->assertJsonPath('periode', '2026 Semester 1');
        $url = $this->terapkan('mfd', $this->isiMfd('2026_1', self::DESA + ['9203150001' => 'DESA BARU']))->json('url');
        $this->get($url)->assertSee('2026 Semester 1, 4 desa: 4 baru, 0 berubah, 0 dihapus.')->assertSee('data-tahun="2026" data-semester="1"', false);
        $this->assertSame([3, 4], [MasterFileDesa::where('tahun', 2025)->count(), MasterFileDesa::where('tahun', 2026)->count()]);
        $this->assertTrue(Wilayah::where('kode_wilayah', '9203150001')->exists());
    }

    public function test_baris_yang_hilang_dihapus_tanpa_menyentuh_peta_dan_periode_lain(): void
    {
        Storage::fake(PetaWilkerstat::DISK);
        $this->isiAwal('2025_2');
        $this->isiAwal('2026_1');
        $subsls = MasterSubSls::where('idsubsls', '9203140001000100')->whereRelation('masterFileDesa', 'tahun', 2025)->sole();
        Storage::disk(PetaWilkerstat::DISK)->put('peta-wilkerstat/a.jpg', 'ISI');
        $peta = PetaWilkerstat::create([
            'wilayah_id' => Wilayah::firstWhere('kode_wilayah', '9203140001')->id, 'master_sub_sls_id' => $subsls->id,
            'idsubsls' => $subsls->idsubsls, 'nama_file' => 'a.jpg', 'path_file' => 'peta-wilkerstat/a.jpg',
            'jenis_file' => 'jpeg', 'tahun' => 2025, 'semester' => '2',
        ]);
        $sisa = array_slice(self::DESA, 0, 1, true);

        $this->periksa('mfd', $this->isiMfd(desa: $sisa))->assertJsonPath('ringkasan.hapus', 2)
            ->assertJsonPath('ringkasan.subsls_terhapus', 4)->assertJsonPath('ringkasan.peta_terkait', 1)
            ->assertJsonPath('ringkasan.daftar_hapus.0', ['kode' => '9203010002', 'nama' => 'ISOGO']);
        $this->terapkan('mfd', $this->isiMfd(desa: $sisa));

        $hitung = fn (int $tahun) => [
            MasterFileDesa::where('tahun', $tahun)->count(),
            MasterSubSls::whereRelation('masterFileDesa', 'tahun', $tahun)->count(),
        ];
        $this->assertSame([[1, 2], [3, 6]], [$hitung(2025), $hitung(2026)]);
        $this->assertNull($peta->refresh()->master_sub_sls_id);
        $this->get(route('peta.lihat', $peta))->assertOk();

        // Data kembali: tautan peta ke SubSLS pulih
        $this->terapkan('mfd', $this->isiMfd());
        $this->terapkan('subsls', $this->isiSubSls());
        $this->assertSame('9203140001000100', $peta->refresh()->masterSubSls->idsubsls);

        $this->terapkan('subsls', $this->isiSubSls(desa: $sisa));
        $this->assertSame([[3, 2], [3, 6]], [$hitung(2025), $hitung(2026)]);
    }

    public function test_nama_wilayah_tidak_mundur_saat_periode_lama_diunggah_ulang(): void
    {
        $this->masuk('administrator');
        $this->terapkan('mfd', $this->isiMfd('2026_1', ['9203010001' => 'NAMA BARU']));
        $this->terapkan('mfd', $this->isiMfd('2025_2', ['9203010001' => 'NAMA LAMA']));

        $this->assertSame('NAMA BARU', Wilayah::firstWhere('kode_wilayah', '9203010001')->nama_wilayah);
        $this->assertSame('NAMA LAMA', MasterFileDesa::firstWhere('tahun', 2025)->nmdesa);
    }

    public function test_file_yang_tidak_sesuai_ditolak(): void
    {
        $this->masuk('administrator');
        $tolak = fn (string $rute, UploadedFile $f, string $pesan) => $this->assertStringContainsString(
            $pesan, $this->periksa($rute, $f)->assertUnprocessable()->json('message'));
        $baris = $this->barisMfd('9203010001', 'MATE');
        $mfd = fn (string $nama, array ...$isi) => $this->excel($nama, $isi ?: [$baris]);

        $tolak('mfd', $mfd('data.xlsx'), 'Nama file tidak sesuai');
        $tolak('mfd', $mfd('mfd_25_3_9203.xlsx'), 'Nama file tidak sesuai');
        $tolak('mfd', $mfd('msubsls_25_2_9203.xlsx'), 'Master SubSLS');
        $tolak('mfd', $mfd('mfd_25_2_9201.xlsx'), 'bukan 9203');
        $tolak('mfd', $mfd('mfd_26_1_9203.xlsx'), 'seharusnya "2026_1"');
        $tolak('mfd', $mfd('mfd_25_2_9203.xlsx', $this->barisMfd('9201010001', 'X')), 'tidak berawalan 9203');
        $tolak('mfd', $mfd('mfd_25_2_9203.xlsx', array_diff_key($baris, ['jml_nonsls' => 1, 'nmkec' => 1])), 'nmkec, jml_nonsls');
        $tolak('mfd', UploadedFile::fake()->createWithContent('mfd_25_2_9203.xlsx', 'rusak'), 'File tidak dapat dibaca');
        $tolak('mfd', UploadedFile::fake()->create('mfd_25_2_9203.xlsx', 5121), 'maksimal 5 MB');
        $tolak('subsls', $this->isiSubSls(), 'Unggah file MFD periode ini lebih dulu.');
        config(['atlas.unggah_master.maks_baris' => 1]);
        $tolak('mfd', $this->isiMfd(), 'melebihi 1 baris');

        $this->assertSame(0, MasterFileDesa::count());
    }

    public function test_baris_bermasalah_dilaporkan_dan_mengunci_penerapan(): void
    {
        $this->isiAwal();
        $k = '9203010001000100';

        $hasil = $this->periksa('subsls', $this->excel('msubsls_25_2_9203.xlsx', [
            $this->barisSubSls($k),
            $this->barisSubSls($k),
            $this->barisSubSls($k, ganti: ['idsubsls' => 9203010001200100]),
            $this->barisSubSls('9203010001'),
            $this->barisSubSls('9203999001000100'),
            $this->barisSubSls('9203010002000100', ganti: ['jumlah_kk' => -1]),
            $this->barisSubSls('9203010002200100', ganti: ['jumlah_kk' => 1.5]),
        ]))->assertOk()->assertJsonPath('token', null)->assertJsonPath('ringkasan.ditolak', 6);

        $alasan = implode('|', array_column($hasil->json('ditolak'), 'alasan'));
        foreach (['sama dengan baris 2', 'berformat Number', '16 digit', 'tidak ada di Master File Desa', 'bilangan bulat'] as $a) {
            $this->assertStringContainsString($a, $alasan);
        }
        $this->assertSame(6, MasterSubSls::count());
    }

    public function test_penerapan_memerlukan_persetujuan_token_sendiri_dan_data_yang_belum_berubah(): void
    {
        $this->masuk('administrator');
        $token = $this->periksa('mfd', $this->isiMfd())->json('token');
        $kirim = function (string $rute = 'mfd', array $isi = ['setuju' => 1]) use (&$token) {
            return $this->postJson(route("{$rute}.unggah.terapkan"), ['token' => $token] + $isi);
        };

        $kirim(isi: [])->assertUnprocessable()->assertJsonValidationErrors('setuju');
        $kirim('subsls')->assertUnprocessable();
        $pemilik = auth()->user();
        $this->masuk('administrator');
        $kirim()->assertUnprocessable();

        $this->terapkan('mfd', $this->isiMfd(desa: ['9203010001' => 'MATE'])); // admin lain mendahului
        $this->actingAs($pemilik);
        $kirim()->assertUnprocessable()->assertJsonPath('message', fn ($p) => str_contains($p, 'berubah sejak pemeriksaan'));

        $token = $this->periksa('mfd', $this->isiMfd())->json('token');
        $kirim()->assertOk();
        $kirim()->assertUnprocessable(); // sekali pakai
        $this->assertSame($pemilik->id, MasterFileDesa::firstWhere('iddesa', '9203010002')->updated_by);
    }

    public function test_command_tidak_menghapus_kecuali_diminta(): void
    {
        $this->isiAwal();
        $path = 'storage/framework/testing/mfd-'.uniqid().'.xlsx';
        file_put_contents(base_path($path), $this->isiMfd(desa: ['9203010001' => 'MATE BARU'])->getContent());
        $opsi = ['--mfd' => $path, '--subsls' => 'tidak-ada', '--peta' => 'tidak-ada'];

        try {
            $this->artisan('import:wilkerstat', $opsi)->expectsOutputToContain('Gunakan --hapus')->assertSuccessful();
            $this->assertSame(3, MasterFileDesa::count());
            $this->artisan('import:wilkerstat', $opsi + ['--hapus' => true])->assertSuccessful();
        } finally {
            unlink(base_path($path));
        }

        $this->assertSame('MATE BARU', MasterFileDesa::sole()->nmdesa);
    }

    // ---------- Ubah jumlah ----------

    public function test_ubah_hanya_tujuh_jumlah_dan_unggahan_menimpanya(): void
    {
        $this->isiAwal();
        $s = MasterSubSls::firstWhere('idsubsls', '9203010001000100');
        $isi = array_combine(MasterSubSls::JUMLAH, range(1, 7));

        $this->patchJson(route('subsls.update', $s), $isi + ['nmsls' => 'DIRETAS', 'idsubsls' => '1', 'master_file_desa_id' => 0])
            ->assertOk()->assertJsonPath('pesan', 'Data SubSLS 9203010001000100 berhasil diperbarui.');
        $s->refresh();
        $this->assertSame($isi, $s->only(MasterSubSls::JUMLAH));
        $this->assertSame(['HUTAN', '9203010001000100'], [$s->nmsls, $s->idsubsls]);

        foreach ([-1, 1.5, 'abc', '', MasterSubSls::MAKS_JUMLAH + 1] as $salah) {
            $this->patchJson(route('subsls.update', $s), ['jumlah_bku' => $salah] + $isi)
                ->assertUnprocessable()->assertJsonValidationErrors('jumlah_bku');
        }

        $this->periksa('subsls', $this->isiSubSls())->assertJsonPath('ringkasan.berubah', 1);
        $this->terapkan('subsls', $this->isiSubSls());
        $this->assertSame(10, $s->refresh()->jumlah_kk);
    }

    // ---------- Beranda, login, tema ----------

    public function test_beranda_menampilkan_kelengkapan_per_kecamatan(): void
    {
        $this->masuk('administrator');
        $this->get(route('home'))->assertOk()->assertSee('Belum ada data Master File Desa');

        $this->terapkan('mfd', $this->isiMfd()); // SubSLS belum diunggah
        $this->get(route('home'))->assertOk()->assertSee('[010] KEC 010');

        $this->terapkan('subsls', $this->isiSubSls());
        $this->get(route('home'))->assertSee('Data periode 2025 Semester 2')
            ->assertSeeInOrder(['[010] KEC 010', '[140] KEC 140', 'Total kabupaten'])
            ->assertSee('prov=92&amp;kab=03&amp;kec=140', false);
    }

    public function test_login_dan_layout_memuat_tema_dan_ikon_atlas(): void
    {
        $login = $this->get(route('login'))->assertSee('autocomplete="current-password"', false)
            ->assertSee('id="password" type="password"', false)->assertSee('aria-label="Tampilkan kata sandi"', false);
        $this->masuk('viewer');

        foreach ([$login, $this->get(route('home'))] as $halaman) {
            $halaman->assertSee('terapkanTema')->assertSee('data-tema-pilih="sistem"', false)->assertSee('atlas-favicon.svg');
            preg_match_all('#(?:src|href)="http://[^/"]+(/branding/[^"]+)"#', $halaman->content(), $m);
            $this->assertNotEmpty($m[1]);
            foreach ($m[1] as $berkas) {
                $this->assertFileExists(public_path($berkas));
            }
        }
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
    }
}
