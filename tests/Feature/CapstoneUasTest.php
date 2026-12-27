<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CapstoneUasTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_riwayat_pasien_menampilkan_kunjungan_sendiri_dari_yang_terbaru(): void
    {
        $jadwal = $this->buatJadwal();
        $pasien = User::factory()->create();
        $lama = $this->daftarkan($jadwal, $pasien, '2026-11-27', 123);
        $baru = $this->daftarkan($jadwal, $pasien, '2026-12-04', 456);
        $this->daftarkan($jadwal, User::factory()->create(), '2026-12-25', 789);
        Periksa::create([
            'id_daftar_poli' => $lama->id,
            'tgl_periksa' => '2026-11-27 08:15:00',
            'biaya_periksa' => 150000,
        ]);

        $this->actingAs($pasien)->get(route('pasien.riwayat.index'))
            ->assertOk()
            ->assertSeeTextInOrder(['04/12/2026', '456', 'Belum diperiksa', '27/11/2026', '123', 'Sudah diperiksa'])
            ->assertSee(route('pasien.riwayat.show', $lama))
            ->assertDontSee(route('pasien.riwayat.show', $baru))
            ->assertDontSeeText('25/12/2026');
    }

    public function test_pasien_tidak_bisa_melihat_detail_kunjungan_pasien_lain(): void
    {
        $kunjungan = $this->daftarkan($this->buatJadwal(), User::factory()->create(), '2026-12-04');
        Periksa::create([
            'id_daftar_poli' => $kunjungan->id,
            'tgl_periksa' => '2026-12-04 08:15:00',
            'biaya_periksa' => 150000,
        ]);

        $this->actingAs(User::factory()->create())->get(route('pasien.riwayat.show', $kunjungan))
            ->assertNotFound();
    }

    public function test_pendaftaran_mencatat_tanggal_jadwal_berikutnya(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 11:00:00', 'Asia/Jakarta'));
        $jadwal = $this->buatJadwal();
        $pasien = User::factory()->create();

        $this->actingAs($pasien)->post(route('pasien.daftar.submit'), [
            'id_poli' => $jadwal->dokter->id_poli,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'Keluhan uji',
        ])->assertRedirect(route('pasien.daftar'))->assertSessionHasNoErrors();

        $this->assertSame('2026-12-11', DaftarPoli::where('id_pasien', $pasien->id)->firstOrFail()->tanggal_jadwal->toDateString());
    }

    public function test_resep_mengurangi_stok_dan_tampil_di_hasil_pemeriksaan_pasien(): void
    {
        $jadwal = $this->buatJadwal();
        $pasien = User::factory()->create();
        $kunjungan = $this->daftarkan($jadwal, $pasien, '2026-12-04');
        $obat = Obat::factory()->create(['nama_obat' => 'Obat Uji', 'harga' => 20000, 'stok' => 2]);

        $this->actingAs($jadwal->dokter)->post(route('periksa-pasien.store'), [
            'id_daftar_poli' => $kunjungan->id,
            'catatan' => '<uji> Catatan pemeriksaan',
            'obat_ids' => [$obat->id],
        ])->assertRedirect(route('periksa-pasien.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('obat', ['id' => $obat->id, 'stok' => 1]);
        $this->actingAs($pasien)->get(route('pasien.riwayat.show', $kunjungan))
            ->assertOk()
            ->assertSee('<uji> Catatan pemeriksaan')
            ->assertDontSee('<uji>', escape: false)
            ->assertSeeText('Obat Uji')
            ->assertSeeText('Rp170.000');
    }

    public function test_resep_dengan_obat_habis_tidak_menyimpan_pemeriksaan_atau_mengurangi_stok(): void
    {
        $jadwal = $this->buatJadwal();
        $kunjungan = $this->daftarkan($jadwal, User::factory()->create(), '2026-12-04');
        $tersedia = Obat::factory()->create(['stok' => 3]);
        $habis = Obat::factory()->create(['nama_obat' => 'Obat Habis', 'stok' => 0]);

        $this->actingAs($jadwal->dokter)->post(route('periksa-pasien.store'), [
            'id_daftar_poli' => $kunjungan->id,
            'obat_ids' => [$tersedia->id, $habis->id],
        ])->assertSessionHasErrors(['obat_ids' => 'Stok Obat Habis habis.']);

        $this->assertDatabaseHas('obat', ['id' => $tersedia->id, 'stok' => 3]);
        $this->assertDatabaseMissing('periksa', ['id_daftar_poli' => $kunjungan->id]);
    }

    public function test_admin_menyimpan_stok_dan_menolak_angka_negatif(): void
    {
        $admin = User::factory()->admin()->create();
        $data = ['nama_obat' => 'Obat Uji', 'harga' => 1000, 'stok' => 5];

        $this->actingAs($admin)->post(route('obat.store'), $data)
            ->assertRedirect(route('obat.index'));
        $this->assertDatabaseHas('obat', $data);

        $obat = Obat::where('nama_obat', 'Obat Uji')->firstOrFail();
        $this->put(route('obat.update', $obat), array_replace($data, ['stok' => -1]))->assertSessionHasErrors('stok');
        $this->assertDatabaseHas('obat', $data);
    }

    #[DataProvider('roles')]
    public function test_pengguna_bisa_mengganti_password_sendiri(string $role): void
    {
        $pengguna = User::factory()->withRole($role)->create(['password' => 'lama-rahasia']);

        $this->actingAs($pengguna)->get(route('profil.edit'))->assertOk()->assertSeeText('Ganti Password');
        $this->put(route('profil.password'), [
            'current_password' => 'lama-rahasia',
            'password' => 'baru-rahasia',
            'password_confirmation' => 'baru-rahasia',
        ])->assertRedirect(route('profil.edit'))->assertSessionHas('success', 'Password berhasil diganti.');

        $this->assertTrue(Hash::check('baru-rahasia', $pengguna->fresh()->password));
    }

    public function test_password_lama_salah_dan_konfirmasi_berbeda_menampilkan_pesan_di_profil(): void
    {
        $pengguna = User::factory()->create(['password' => 'lama-rahasia']);

        $this->actingAs($pengguna)->from(route('profil.edit'))->put(route('profil.password'), [
            'current_password' => 'salah',
            'password' => 'baru-rahasia',
            'password_confirmation' => 'tidak-sama',
        ])->assertRedirect(route('profil.edit'))->assertSessionHasErrors([
            'current_password' => 'Password lama salah.',
            'password_confirmation' => 'Konfirmasi harus sama dengan password baru.',
        ]);

        $this->assertTrue(Hash::check('lama-rahasia', $pengguna->fresh()->password));
    }

    public function test_tamu_diarahkan_ke_login_dari_halaman_profil(): void
    {
        $this->get(route('profil.edit'))->assertRedirect(route('login'));
    }

    #[DataProvider('jenisLaporan')]
    public function test_admin_bisa_mengunduh_excel_dan_pdf(string $data): void
    {
        $admin = User::factory()->admin()->create();
        match ($data) {
            'dokter', 'pasien' => User::factory()->withRole($data)->create(['nama' => 'Nama Uji', 'no_hp' => '08123456789']),
            'obat' => Obat::factory()->create(['nama_obat' => '=1+1', 'harga' => 12000, 'stok' => 0]),
        };

        $excel = $this->actingAs($admin)->get(route('admin.laporan', ['data' => $data, 'format' => 'xlsx']))
            ->assertOk()
            ->assertDownload("data-{$data}.xlsx");
        $workbook = IOFactory::load($excel->baseResponse->getFile()->getPathname());
        $sheet = $workbook->getActiveSheet();
        if ($data === 'obat') {
            $this->assertSame('Stok', $sheet->getCell('D1')->getValue());
            $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('D2')->getDataType());
            $this->assertSame('0', (string) $sheet->getCell('D2')->getValue());
            $this->assertSame('12000', (string) $sheet->getCell('C2')->getValue());
            $this->assertSame('=1+1', $sheet->getCell('A2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A2')->getDataType());
        } else {
            $this->assertSame('Nama Uji', $sheet->getCell('A2')->getValue());
            $this->assertSame('08123456789', $sheet->getCell('D2')->getValue());
        }
        $workbook->disconnectWorksheets();

        $pdf = $this->get(route('admin.laporan', ['data' => $data, 'format' => 'pdf']))
            ->assertOk()
            ->assertDownload("data-{$data}.pdf")
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    #[DataProvider('rolesNonAdmin')]
    public function test_non_admin_ditolak_saat_mengunduh_laporan(string $role): void
    {
        $this->actingAs(User::factory()->withRole($role)->create())
            ->get(route('admin.laporan', ['data' => 'pasien', 'format' => 'pdf']))
            ->assertForbidden();
    }

    public static function roles(): array
    {
        return ['admin' => ['admin'], ...self::rolesNonAdmin()];
    }

    public static function rolesNonAdmin(): array
    {
        return ['dokter' => ['dokter'], 'pasien' => ['pasien']];
    }

    public static function jenisLaporan(): array
    {
        return ['dokter' => ['dokter'], 'pasien' => ['pasien'], 'obat' => ['obat']];
    }

    private function buatJadwal(): JadwalPeriksa
    {
        $poli = Poli::create(['nama_poli' => 'Poli Uji']);
        $dokter = User::factory()->withRole('dokter')->create(['id_poli' => $poli->id]);

        return JadwalPeriksa::create([
            'id_dokter' => $dokter->id,
            'hari' => 'Jumat',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
        ]);
    }

    private function daftarkan(JadwalPeriksa $jadwal, User $pasien, string $tanggal, int $nomor = 1): DaftarPoli
    {
        $kunjungan = new DaftarPoli([
            'id_pasien' => $pasien->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'Keluhan uji',
            'no_antrian' => $nomor,
            'tanggal_jadwal' => $tanggal,
        ]);
        $kunjungan->created_at = $tanggal.' 07:00:00';
        $kunjungan->save();

        return $kunjungan;
    }
}
