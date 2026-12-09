<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Services\AuthService;
use App\Domain\Enums\PeranPengguna;
use App\Domain\Exceptions\AkunSudahTerdaftarException;
use App\Domain\Exceptions\KodePetugasSalahException;
use App\Domain\Exceptions\KredensialTidakValidException;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryPenggunaRepository;

class AuthServiceTest extends TestCase
{
    private InMemoryPenggunaRepository $repo;
    private AuthService $auth;

    protected function setUp(): void
    {
        $this->repo = new InMemoryPenggunaRepository();
        $this->auth = new AuthService($this->repo, 'LOKET-TES');
    }

    private function daftarWisatawan(): void
    {
        $this->auth->daftar('Aca', 'aca@wakaloka.test', '08123456789', 'rahasia123', PeranPengguna::Wisatawan, null);
    }

    public function test_daftar_menyimpan_sandi_sebagai_hash(): void
    {
        $u = $this->auth->daftar('Aca', 'aca@wakaloka.test', '08123456789', 'rahasia123', PeranPengguna::Wisatawan, null);

        $this->assertSame(1, $u->id);
        $this->assertNotSame('rahasia123', $u->passwordHash);
        $this->assertTrue(password_verify('rahasia123', $u->passwordHash));
        $this->assertArrayNotHasKey('password_hash', $u->toArray());
    }

    public function test_email_yang_sama_ditolak_dengan_nama_kolom(): void
    {
        $this->daftarWisatawan();
        try {
            $this->auth->daftar('Lain', 'aca@wakaloka.test', '0800', 'rahasia123', PeranPengguna::Wisatawan, null);
            $this->fail('Seharusnya melempar AkunSudahTerdaftarException');
        } catch (AkunSudahTerdaftarException $e) {
            $this->assertSame('Email', $e->kolom);
        }
    }

    public function test_nomor_telepon_yang_sama_ditolak(): void
    {
        $this->daftarWisatawan();
        try {
            $this->auth->daftar('Lain', 'lain@wakaloka.test', '08123456789', 'rahasia123', PeranPengguna::Wisatawan, null);
            $this->fail('Seharusnya melempar AkunSudahTerdaftarException');
        } catch (AkunSudahTerdaftarException $e) {
            $this->assertSame('Nomor telepon', $e->kolom);
        }
    }

    public function test_petugas_butuh_kode_yang_benar(): void
    {
        try {
            $this->auth->daftar('Petugas', 'p@wakaloka.test', '0899', 'rahasia123', PeranPengguna::Petugas, 'SALAH');
            $this->fail('Seharusnya melempar KodePetugasSalahException');
        } catch (KodePetugasSalahException $e) {
            $this->assertCount(0, $this->repo->data);
        }

        $u = $this->auth->daftar('Petugas', 'p@wakaloka.test', '0899', 'rahasia123', PeranPengguna::Petugas, 'LOKET-TES');
        $this->assertSame(PeranPengguna::Petugas, $u->peran);
    }

    public function test_pendaftaran_petugas_dimatikan_jika_kode_tidak_dikonfigurasi(): void
    {
        $auth = new AuthService($this->repo, '');
        $this->expectException(KodePetugasSalahException::class);
        $auth->daftar('Petugas', 'p@wakaloka.test', '0899', 'rahasia123', PeranPengguna::Petugas, '');
    }

    public function test_login_dengan_email_atau_telepon_menghasilkan_token_yang_valid(): void
    {
        $this->daftarWisatawan();

        [$token, $user] = $this->auth->login('aca@wakaloka.test', 'rahasia123');
        $this->assertSame(64, strlen($token));
        $this->assertNotSame($token, $this->repo->token[$user->id]); // yang tersimpan hanya hash-nya
        $this->assertSame($user->id, $this->auth->autentikasi($token)?->id);

        [, $lewatTelepon] = $this->auth->login('08123456789', 'rahasia123');
        $this->assertSame($user->id, $lewatTelepon->id);
    }

    public function test_login_gagal_memakai_pesan_yang_sama_untuk_akun_tidak_ada_dan_sandi_salah(): void
    {
        $this->daftarWisatawan();
        $pesan = [];
        foreach ([['aca@wakaloka.test', 'salahsekali'], ['tidak@ada.test', 'rahasia123']] as [$i, $p]) {
            try {
                $this->auth->login($i, $p);
                $this->fail('Seharusnya melempar KredensialTidakValidException');
            } catch (KredensialTidakValidException $e) {
                $pesan[] = $e->getMessage();
            }
        }
        $this->assertSame($pesan[0], $pesan[1]);
    }

    public function test_token_palsu_atau_kosong_tidak_menghasilkan_pengguna(): void
    {
        $this->daftarWisatawan();
        $this->assertNull($this->auth->autentikasi('token-palsu'));
        $this->assertNull($this->auth->autentikasi(null));
    }
}
