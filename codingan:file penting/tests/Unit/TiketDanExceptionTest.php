<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Entities\Tiket;
use App\Domain\Enums\StatusTiket;
use App\Domain\Exceptions\TiketKedaluwarsaException;
use App\Domain\Exceptions\TiketSudahDigunakanException;
use App\Domain\Exceptions\WakalokaException;
use App\Domain\Exceptions\ProdukBukanMilikWisataException;
use App\Domain\ValueObjects\MasaBerlaku;
use PHPUnit\Framework\TestCase;
use Tests\Support\Waktu;

class TiketDanExceptionTest extends TestCase
{
    private function masa(): MasaBerlaku
    {
        return MasaBerlaku::dariKunjungan(Waktu::di('2026-04-25 00:00'));
    }

    public function test_tiket_baru_aktif_dengan_id_uuid_unik(): void
    {
        $a = Tiket::baru($this->masa());
        $b = Tiket::baru($this->masa());

        $this->assertSame(StatusTiket::Aktif, $a->status);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $a->id);
        $this->assertNotSame($a->id, $b->id);
    }

    public function test_tiket_aktif_lolos_pemeriksaan_validasi(): void
    {
        Tiket::baru($this->masa())->pastikanBisaDivalidasi(Waktu::di('2026-04-26 10:00'));
        $this->assertTrue(true); // tidak melempar exception
    }

    public function test_tiket_terpakai_melempar_exception_dengan_id_tiket(): void
    {
        $t = new Tiket('abc-123', 1, StatusTiket::Terpakai, $this->masa());
        try {
            $t->pastikanBisaDivalidasi(Waktu::di('2026-04-26 10:00'));
            $this->fail('Seharusnya melempar TiketSudahDigunakanException');
        } catch (TiketSudahDigunakanException $e) {
            $this->assertSame('abc-123', $e->idTiket);
            $this->assertSame(['id_tiket' => 'abc-123'], $e->data());
            $this->assertSame(409, $e->status());
        }
    }

    public function test_tiket_kedaluwarsa_melempar_exception_dengan_tanggal_berlaku(): void
    {
        $t = new Tiket('xyz-789', 1, StatusTiket::Aktif, $this->masa());
        try {
            $t->pastikanBisaDivalidasi(Waktu::di('2026-05-03 08:00'));
            $this->fail('Seharusnya melempar TiketKedaluwarsaException');
        } catch (TiketKedaluwarsaException $e) {
            $this->assertSame('2026-05-02', $e->berlakuSampai);
            $this->assertSame('tiket_kedaluwarsa', $e->kode());
        }
    }

    public function test_semua_exception_domain_turunan_dari_induk_yang_sama(): void
    {
        $e = new ProdukBukanMilikWisataException(1, 2);
        $this->assertInstanceOf(WakalokaException::class, $e);
        $this->assertSame(['id_produk' => 1, 'id_wisata' => 2], $e->data());
        $this->assertSame(422, $e->status());
        $this->assertSame('Produk UMKM 1 tidak dijual di destinasi 2.', $e->getMessage());
    }

    public function test_tiket_menghasilkan_array_dengan_status_efektif(): void
    {
        $t = new Tiket('t-1', 1, StatusTiket::Aktif, $this->masa());
        $a = $t->toArray(Waktu::di('2026-05-03 08:00'));
        $this->assertSame('kedaluwarsa', $a['status']);
        $this->assertSame('Kedaluwarsa', $a['status_label']);
        $this->assertSame('2026-05-02', $a['berlaku_sampai']);
    }
}
