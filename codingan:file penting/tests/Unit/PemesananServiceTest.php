<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Services\PemesananService;
use App\Domain\Entities\Pengguna;
use App\Domain\Enums\PeranPengguna;
use App\Domain\Enums\StatusTiket;
use App\Domain\Exceptions\AksesDitolakException;
use App\Domain\Exceptions\ProdukBukanMilikWisataException;
use App\Domain\Exceptions\TanggalKunjunganTidakValidException;
use App\Domain\Exceptions\TiketTidakDitemukanException;
use App\Domain\Exceptions\WisataTidakDitemukanException;
use App\Infrastructure\Clock\JamTetap;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryPemesananRepository;
use Tests\Support\InMemoryWisataRepository;
use Tests\Support\Waktu;

class PemesananServiceTest extends TestCase
{
    private InMemoryPemesananRepository $repo;
    private PemesananService $layanan;

    protected function setUp(): void
    {
        $this->repo = new InMemoryPemesananRepository();
        // Dependency injection lewat konstruktor: service hanya mengenal interface, jadi repository palsu bisa dipasang
        $this->layanan = new PemesananService(InMemoryWisataRepository::berisiDataWakaloka(), $this->repo, new JamTetap(Waktu::di('2026-04-20 09:00')));
    }

    private function wisatawan(int $id = 1): Pengguna
    {
        return new Pengguna($id, "Wisatawan $id", "w$id@wakaloka.test", "08120$id", 'hash', PeranPengguna::Wisatawan);
    }

    public function test_pesanan_tomia_dengan_tenun_gelo_bertotal_215000(): void
    {
        $p = $this->layanan->buat($this->wisatawan(), 1, Waktu::di('2026-04-25 00:00'), 1, [['id_produk' => 1, 'jumlah' => 1]]);

        $this->assertSame(215000, $p->total());
        $this->assertSame(25000, $p->hargaTiket());
        $this->assertSame(StatusTiket::Aktif, $p->tiket->status);
        $this->assertSame('2026-05-02', $p->tiket->masaBerlaku->akhirTeks());
        $this->assertCount(1, $this->repo->data);
    }

    public function test_produk_yang_sama_dua_kali_digabung(): void
    {
        $p = $this->layanan->buat($this->wisatawan(), 1, Waktu::di('2026-04-25 00:00'), 2, [['id_produk' => 1, 'jumlah' => 1], ['id_produk' => 1, 'jumlah' => 2]]);

        $this->assertCount(1, $p->tagihan->produk());
        $this->assertSame(3, $p->tagihan->produk()[0]->jumlah());
        $this->assertSame(25000 * 2 + 190000 * 3, $p->total());
    }

    public function test_produk_dari_destinasi_lain_ditolak_dan_tidak_menyimpan_apa_pun(): void
    {
        try {
            $this->layanan->buat($this->wisatawan(), 2, Waktu::di('2026-04-25 00:00'), 1, [['id_produk' => 1, 'jumlah' => 1]]);
            $this->fail('Seharusnya melempar ProdukBukanMilikWisataException');
        } catch (ProdukBukanMilikWisataException $e) {
            $this->assertSame(1, $e->idProduk);
            $this->assertSame(2, $e->idWisata);
            $this->assertCount(0, $this->repo->data);
        }
    }

    public function test_tanggal_kunjungan_masa_lalu_ditolak(): void
    {
        try {
            $this->layanan->buat($this->wisatawan(), 1, Waktu::di('2026-04-19 00:00'), 1);
            $this->fail('Seharusnya melempar TanggalKunjunganTidakValidException');
        } catch (TanggalKunjunganTidakValidException $e) {
            $this->assertSame('2026-04-19', $e->tanggal);
        }
    }

    public function test_tanggal_kunjungan_hari_ini_diterima(): void
    {
        $p = $this->layanan->buat($this->wisatawan(), 5, Waktu::di('2026-04-20 00:00'), 4);
        $this->assertSame(600000, $p->total()); // Pulau Hoga 4 orang
    }

    public function test_petugas_tidak_boleh_memesan(): void
    {
        $petugas = new Pengguna(9, 'Petugas', 'p@wakaloka.test', '0899', 'hash', PeranPengguna::Petugas);
        try {
            $this->layanan->buat($petugas, 1, Waktu::di('2026-04-25 00:00'), 1);
            $this->fail('Seharusnya melempar AksesDitolakException');
        } catch (AksesDitolakException $e) {
            $this->assertSame('wisatawan', $e->peranDibutuhkan);
            $this->assertSame(403, $e->status());
        }
    }

    public function test_destinasi_yang_tidak_ada_ditolak(): void
    {
        $this->expectException(WisataTidakDitemukanException::class);
        $this->layanan->buat($this->wisatawan(), 99, Waktu::di('2026-04-25 00:00'), 1);
    }

    public function test_tiket_orang_lain_dianggap_tidak_ada_dan_riwayat_hanya_milik_sendiri(): void
    {
        $milikA = $this->layanan->buat($this->wisatawan(1), 1, Waktu::di('2026-04-25 00:00'), 1);
        $this->layanan->buat($this->wisatawan(2), 3, Waktu::di('2026-04-26 00:00'), 2);

        $this->assertCount(1, $this->layanan->riwayat($this->wisatawan(1)));
        $this->assertSame($milikA->tiket->id, $this->layanan->tiketMilik($this->wisatawan(1), $milikA->tiket->id)->tiket->id);

        try {
            $this->layanan->tiketMilik($this->wisatawan(2), $milikA->tiket->id);
            $this->fail('Seharusnya melempar TiketTidakDitemukanException');
        } catch (TiketTidakDitemukanException $e) {
            $this->assertSame($milikA->tiket->id, $e->idTiket);
        }
    }
}
