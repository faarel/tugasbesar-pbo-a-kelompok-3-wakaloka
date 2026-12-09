<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Services\PemesananService;
use App\Application\Services\ValidasiTiketService;
use App\Domain\Entities\Pengguna;
use App\Domain\Enums\PeranPengguna;
use App\Domain\Enums\StatusTiket;
use App\Domain\Exceptions\AksesDitolakException;
use App\Domain\Exceptions\TiketKedaluwarsaException;
use App\Domain\Exceptions\TiketSudahDigunakanException;
use App\Domain\Exceptions\TiketTidakDitemukanException;
use App\Infrastructure\Clock\JamTetap;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryPemesananRepository;
use Tests\Support\InMemoryWisataRepository;
use Tests\Support\Waktu;

class ValidasiTiketServiceTest extends TestCase
{
    private JamTetap $jam;
    private PemesananService $pesan;
    private ValidasiTiketService $validasi;
    private Pengguna $petugas;
    private string $idTiket;

    protected function setUp(): void
    {
        $repo = new InMemoryPemesananRepository();
        $this->jam = new JamTetap(Waktu::di('2026-04-20 09:00'));
        $this->pesan = new PemesananService(InMemoryWisataRepository::berisiDataWakaloka(), $repo, $this->jam);
        $this->validasi = new ValidasiTiketService($repo, $repo, $this->jam); // repo yang sama bertindak sebagai dua interface

        $wisatawan = new Pengguna(1, 'Wisatawan', 'w@wakaloka.test', '0812', 'hash', PeranPengguna::Wisatawan);
        $this->petugas = new Pengguna(2, 'Petugas', 'p@wakaloka.test', '0813', 'hash', PeranPengguna::Petugas);
        $this->idTiket = $this->pesan->buat($wisatawan, 1, Waktu::di('2026-04-25 00:00'), 1)->tiket->id; // berlaku sampai 2 Mei
    }

    public function test_validasi_berhasil_menandai_tiket_terpakai(): void
    {
        $p = $this->validasi->validasi($this->petugas, $this->idTiket);

        $this->assertSame(StatusTiket::Terpakai, $p->tiket->statusEfektif($this->jam->sekarang()));
    }

    public function test_tiket_hanya_bisa_divalidasi_satu_kali(): void
    {
        $this->validasi->validasi($this->petugas, $this->idTiket);

        try {
            $this->validasi->validasi($this->petugas, $this->idTiket);
            $this->fail('Seharusnya melempar TiketSudahDigunakanException');
        } catch (TiketSudahDigunakanException $e) {
            $this->assertSame($this->idTiket, $e->idTiket);
        }
    }

    public function test_hari_terakhir_diterima(): void
    {
        $this->jam->pindahKe(Waktu::di('2026-05-02 23:00'));
        $p = $this->validasi->validasi($this->petugas, $this->idTiket);
        $this->assertSame(StatusTiket::Terpakai, $p->tiket->status);
    }

    public function test_sehari_setelah_masa_berlaku_ditolak_dengan_data_tanggal(): void
    {
        $this->jam->pindahKe(Waktu::di('2026-05-03 08:00'));
        try {
            $this->validasi->validasi($this->petugas, $this->idTiket);
            $this->fail('Seharusnya melempar TiketKedaluwarsaException');
        } catch (TiketKedaluwarsaException $e) {
            $this->assertSame($this->idTiket, $e->idTiket);
            $this->assertSame('2026-05-02', $e->berlakuSampai);
        }
    }

    public function test_id_tiket_yang_tidak_ada_ditolak(): void
    {
        try {
            $this->validasi->validasi($this->petugas, 'tidak-ada');
            $this->fail('Seharusnya melempar TiketTidakDitemukanException');
        } catch (TiketTidakDitemukanException $e) {
            $this->assertSame('tidak-ada', $e->idTiket);
        }
    }

    public function test_wisatawan_tidak_boleh_memvalidasi(): void
    {
        $wisatawan = new Pengguna(1, 'Wisatawan', 'w@wakaloka.test', '0812', 'hash', PeranPengguna::Wisatawan);
        try {
            $this->validasi->validasi($wisatawan, $this->idTiket);
            $this->fail('Seharusnya melempar AksesDitolakException');
        } catch (AksesDitolakException $e) {
            $this->assertSame('petugas', $e->peranDibutuhkan);
        }
    }

    public function test_mencari_tiket_tidak_mengubah_statusnya(): void
    {
        $p = $this->validasi->cari($this->petugas, $this->idTiket);
        $this->assertSame(StatusTiket::Aktif, $p->tiket->status);
        $this->assertSame('Wisatawan', $p->namaPemesan);
    }
}
