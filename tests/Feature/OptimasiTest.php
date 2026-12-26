<?php

namespace Tests\Feature;

use App\Models\MasterFileDesa;
use App\Models\MasterSubSls;
use App\Models\PetaWilkerstat;
use App\Models\User;
use App\Models\Wilayah;
use App\Support\PetaThumbnail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OptimasiTest extends TestCase
{
    use RefreshDatabase;

    private function buatDesa(string $kode, array $kk, int $tahun = 2025): MasterFileDesa
    {
        $wilayah = Wilayah::firstOrCreate(['kode_wilayah' => $kode], ['nama_wilayah' => "Desa {$kode}", 'level' => 'desa']);
        $mfd = MasterFileDesa::create([
            'wilayah_id' => $wilayah->id, 'iddesa' => $kode, 'kdkab' => 3, 'nmkab' => 'SORONG SELATAN',
            'kdkec' => 10, 'nmkec' => 'KEC', 'kddesa' => 1, 'nmdesa' => "Desa {$kode}",
            'jml_sls' => 1, 'jml_subsls' => count($kk), 'tahun' => $tahun, 'semester' => '2',
        ]);

        foreach ($kk as $i => $jumlah) {
            MasterSubSls::create([
                'master_file_desa_id' => $mfd->id, 'idsubsls' => sprintf('%s%06d', $kode, $i),
                'nmsls' => 'RT', 'nama_ketua' => 'NAMA RAHASIA', 'jumlah_kk' => $jumlah,
            ]);
        }

        return $mfd;
    }

    private function dataUrl(): string
    {
        return route('mfd.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'tahun' => 2025, 'semester' => '2']);
    }

    public function test_data_mfd_menghitung_agregat_tanpa_membocorkan_subsls(): void
    {
        $this->buatDesa('9203010001', [10, 15]);
        $this->buatDesa('9203010002', []);

        $response = $this->actingAs(User::factory()->create())->getJson($this->dataUrl())->assertOk();

        $response->assertJsonPath('data.0.jumlah_subsls', 2)
            ->assertJsonPath('data.0.total_kk', 25)
            ->assertJsonPath('data.0.aksi', '')
            ->assertJsonPath('data.1.total_kk', 0)
            ->assertDontSee('NAMA RAHASIA');
    }

    public function test_pencarian_mfd_tidak_bisa_memanggil_method_model(): void
    {
        $this->buatDesa('9203010001', [10]);
        $kolom = fn (string $nama) => ['data' => $nama, 'name' => $nama, 'searchable' => 'true',
            'orderable' => 'false', 'search' => ['value' => '', 'regex' => 'false']];

        // GHSA-qrxh-g29w-pchr: path relasi dari klien dulu dijalankan sebagai method model
        $this->actingAs(User::factory()->create())->getJson($this->dataUrl().'&'.http_build_query([
            'columns' => [$kolom('nmdesa'), $kolom('subSls.truncate.id')],
            'search' => ['value' => 'Desa', 'regex' => 'false'],
        ]));

        $this->assertSame(1, MasterFileDesa::count());
        $this->assertSame(1, MasterSubSls::count());
    }

    public function test_jumlah_query_data_mfd_tidak_bertambah_seiring_baris(): void
    {
        $user = User::factory()->create(['role' => 'administrator']);
        $hitung = function () use ($user) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($user)->getJson($this->dataUrl())->assertOk();

            return count(DB::getQueryLog());
        };

        $this->buatDesa('9203010001', [1]);
        $awal = $hitung();
        foreach (range(2, 6) as $i) {
            $this->buatDesa("920301000{$i}", [1, 2]);
        }

        $this->assertSame($awal, $hitung());
    }

    public function test_unggah_peta_membuat_thumbnail_dan_hapus_membersihkannya(): void
    {
        Storage::fake(PetaWilkerstat::DISK);
        $admin = User::factory()->create(['role' => 'administrator']);
        $wilayah = Wilayah::create(['kode_wilayah' => '9203010001', 'nama_wilayah' => 'Desa', 'level' => 'desa']);

        $this->actingAs($admin)->post(route('peta.store'), [
            'wilayah_id' => $wilayah->id, 'tahun' => 2025, 'semester' => '2',
            'file_peta' => UploadedFile::fake()->image('peta.jpg', 1600, 1200),
        ])->assertSessionHasNoErrors();

        $peta = PetaWilkerstat::sole();
        $thumb = PetaThumbnail::path($peta->path_file);
        Storage::disk(PetaWilkerstat::DISK)->assertExists($thumb);
        $this->assertSame(640, getimagesize(Storage::disk(PetaWilkerstat::DISK)->path($thumb))[0]);
        $this->get(route('peta.index'))->assertOk()->assertSee(route('peta.thumbnail', $peta));
        $this->get(route('peta.thumbnail', $peta))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $this->delete(route('peta.destroy', $peta));
        Storage::disk(PetaWilkerstat::DISK)->assertMissing([$peta->path_file, $thumb]);
    }

    public function test_file_peta_hanya_untuk_pengguna_yang_berhak(): void
    {
        Storage::fake(PetaWilkerstat::DISK);
        Storage::disk(PetaWilkerstat::DISK)->put('peta-wilkerstat/a.jpg', 'ISI-ASLI');
        $wilayah = Wilayah::create(['kode_wilayah' => '9203010001', 'nama_wilayah' => 'Desa', 'level' => 'desa']);
        $peta = PetaWilkerstat::create([
            'wilayah_id' => $wilayah->id, 'nama_file' => 'a.jpg', 'path_file' => 'peta-wilkerstat/a.jpg',
            'jenis_file' => 'jpeg', 'tahun' => 2025, 'semester' => '2',
        ]);
        $rute = ['peta.lihat', 'peta.thumbnail', 'peta.download'];
        $operator = User::factory()->create();

        foreach ($rute as $r) {
            $this->get(route($r, $peta))->assertRedirect(route('login'));
        }
        foreach ($rute as $r) {
            $this->actingAs($operator)->get(route($r, $peta))->assertForbidden();
        }

        $operator->sampelKegiatans()->create([
            'wilayah_id' => $wilayah->id, 'nama_kegiatan' => 'SE2026', 'tahun' => 2025, 'semester' => '2',
        ]);

        // Thumbnail belum ada, jadi route thumbnail juga mengirim file asli
        foreach ($rute as $r) {
            $this->assertSame('ISI-ASLI', $this->get(route($r, $peta))->assertOk()->streamedContent());
        }
    }

    /** @param array<string, int> $lebar nama file => lebar gambar */
    private function importPeta(array $lebar, array $opsi = []): void
    {
        $folder = 'storage/framework/testing/peta-'.uniqid();
        mkdir(base_path($folder), recursive: true);

        foreach ($lebar as $nama => $l) {
            $gambar = UploadedFile::fake()->image('x.jpg', $l, 100);
            copy($gambar->getPathname(), base_path("{$folder}/{$nama}"));
        }

        try {
            $this->artisan('import:wilkerstat', ['--mfd' => 'tidak-ada', '--subsls' => 'tidak-ada', '--peta' => $folder] + $opsi)
                ->assertSuccessful();
        } finally {
            File::deleteDirectory(base_path($folder));
        }
    }

    public function test_import_peta_memakai_periode_terbaru(): void
    {
        Storage::fake(PetaWilkerstat::DISK);
        $this->buatDesa('9203140001', [5], 2025);
        $this->buatDesa('9203140001', [5], 2026);

        $this->importPeta(['9203140001000000_WSS.jpg' => 100]);

        $this->assertSame(2026, (int) PetaWilkerstat::sole()->tahun);
    }

    public function test_peta_antarperiode_terpisah_dan_revisi_menggantikan_yang_lama(): void
    {
        Storage::fake(PetaWilkerstat::DISK);
        $disk = Storage::disk(PetaWilkerstat::DISK);
        $nama = '9203140001000000_WSS.jpg';
        $lebar = fn (string $path) => getimagesize($disk->path($path))[0];
        $this->buatDesa('9203140001', [5], 2025);
        $this->buatDesa('9203140001', [5], 2026);

        $this->importPeta([$nama => 100], ['--periode' => '2025_2']);
        $this->importPeta([$nama => 200], ['--periode' => '2026_2']);
        $this->importPeta([$nama => 300], ['--periode' => '2026_2']); // revisi

        $this->assertSame(2, PetaWilkerstat::count());
        $this->assertSame(100, $lebar("peta-wilkerstat/2025_2/{$nama}"));
        $this->assertSame(300, $lebar("peta-wilkerstat/2026_2/{$nama}"));
        $this->assertSame(100, $lebar("peta-wilkerstat/thumbs/2025_2/{$nama}"));
        $this->assertSame(300, $lebar("peta-wilkerstat/thumbs/2026_2/{$nama}"));
    }

    public function test_import_ulang_membersihkan_file_di_lokasi_lama(): void
    {
        Storage::fake(PetaWilkerstat::DISK);
        $disk = Storage::disk(PetaWilkerstat::DISK);
        $nama = '9203140001000000_WSS.jpg';
        $mfd = $this->buatDesa('9203140001', [5]);
        $disk->put("peta-wilkerstat/{$nama}", 'lama');
        PetaWilkerstat::create([
            'wilayah_id' => $mfd->wilayah_id, 'idsubsls' => '9203140001000000', 'nama_file' => $nama,
            'path_file' => "peta-wilkerstat/{$nama}", 'jenis_file' => 'jpeg', 'tahun' => 2025, 'semester' => '2',
        ]);

        $this->importPeta([$nama => 100]);

        $this->assertSame("peta-wilkerstat/2025_2/{$nama}", PetaWilkerstat::sole()->path_file);
        $disk->assertMissing("peta-wilkerstat/{$nama}");
        $disk->assertExists("peta-wilkerstat/2025_2/{$nama}");
    }

    public function test_admin_dapat_mengubah_mfd(): void
    {
        $mfd = $this->buatDesa('9203010001', [10]);
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs(User::factory()->create())->getJson(route('mfd.show', $mfd))->assertForbidden();

        $isi = $this->actingAs($admin)->getJson(route('mfd.show', $mfd))->assertOk()->json();
        $this->put(route('mfd.update', $mfd), ['nmdesa' => 'NAMA BARU'] + $isi)->assertSessionHasNoErrors();
        $this->assertSame('NAMA BARU', $mfd->refresh()->nmdesa);
        $this->assertSame($admin->id, $mfd->updated_by);

        // Validasi gagal: halaman menampilkan pesan dan isian sebelumnya
        $this->from(route('mfd.index'))->followingRedirects()
            ->put(route('mfd.update', $mfd), ['nmdesa' => '', 'nmkec' => 'ISIAN LAMA', '_mfd_id' => $mfd->id] + $isi)
            ->assertSee('nmdesa')->assertSee('ISIAN LAMA');
    }

    public function test_mfd_membuka_semester_terbaru_yang_ada_datanya(): void
    {
        $this->buatDesa('9203010001', []);
        $this->buatDesa('9203010001', [], 2026)->update(['semester' => '1']);
        $this->actingAs(User::factory()->create());

        $this->get(route('mfd.index'))->assertSee('data-tahun="2026" data-semester="1"', false);
        $this->get(route('mfd.index', ['tahun' => 2025]))->assertSee('data-tahun="2025" data-semester="2"', false);
        $this->get(route('mfd.index', ['semester' => '2']))->assertSee('data-tahun="2026" data-semester="2"', false);
    }

    public function test_nama_dengan_tanda_petik_dan_peta_pdf_aman_ditampilkan(): void
    {
        $mfd = $this->buatDesa('9203010001', []);
        PetaWilkerstat::create([
            'wilayah_id' => $mfd->wilayah_id, 'nama_kegiatan' => "x'; alert(1); '", 'nama_file' => 'a.pdf',
            'path_file' => 'peta-wilkerstat/a.pdf', 'jenis_file' => 'pdf', 'tahun' => 2025, 'semester' => '2',
        ]);
        User::factory()->create(['name' => "O'); alert(1); ('"]);
        $this->actingAs(User::factory()->create(['role' => 'administrator']));

        $html = $this->get(route('peta.index'))->assertOk()->assertSee('data-pdf="1"', false)
            ->assertDontSee('pdf-thumbnail.png')->getContent();
        $html .= $this->get(route('pengaturan.index'))->assertOk()->getContent();

        // Data hanya boleh muncul di teks/atribut data-*, tidak di atribut yang dijalankan sebagai kode
        preg_match_all('/(?:@click|onsubmit)="([^"]*)"/', $html, $kode);
        $this->assertStringNotContainsString('alert(1)', implode("\n", $kode[1]));
    }
}
