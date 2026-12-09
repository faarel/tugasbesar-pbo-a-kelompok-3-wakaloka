<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Enums\StatusTiket;
use App\Domain\ValueObjects\MasaBerlaku;
use PHPUnit\Framework\TestCase;
use Tests\Support\Waktu;

class StatusTiketTest extends TestCase
{
    private function masa(): MasaBerlaku
    {
        return MasaBerlaku::dariKunjungan(Waktu::di('2026-04-25 00:00')); // berlaku sampai 2 Mei 2026
    }

    public function test_label_setiap_status(): void
    {
        $this->assertSame('Belum digunakan', StatusTiket::Aktif->label());
        $this->assertSame('Sudah digunakan', StatusTiket::Terpakai->label());
        $this->assertSame('Kedaluwarsa', StatusTiket::Kedaluwarsa->label());
    }

    public function test_hanya_status_aktif_yang_bisa_divalidasi(): void
    {
        $this->assertTrue(StatusTiket::Aktif->bisaDivalidasi());
        $this->assertFalse(StatusTiket::Terpakai->bisaDivalidasi());
        $this->assertFalse(StatusTiket::Kedaluwarsa->bisaDivalidasi());
    }

    public function test_hari_terakhir_masa_berlaku_masih_aktif(): void
    {
        $s = StatusTiket::hitung(StatusTiket::Aktif, $this->masa(), Waktu::di('2026-05-02 23:59'));
        $this->assertSame(StatusTiket::Aktif, $s);
    }

    public function test_sehari_setelah_masa_berlaku_menjadi_kedaluwarsa(): void
    {
        $s = StatusTiket::hitung(StatusTiket::Aktif, $this->masa(), Waktu::di('2026-05-03 00:00'));
        $this->assertSame(StatusTiket::Kedaluwarsa, $s);
    }

    public function test_tiket_terpakai_tetap_terpakai_walau_sudah_lewat(): void
    {
        $s = StatusTiket::hitung(StatusTiket::Terpakai, $this->masa(), Waktu::di('2026-06-01 00:00'));
        $this->assertSame(StatusTiket::Terpakai, $s);
    }

    public function test_enum_dapat_dibuat_dari_nilai_database(): void
    {
        $this->assertSame(StatusTiket::Terpakai, StatusTiket::from('terpakai'));
        $this->assertNull(StatusTiket::tryFrom('rusak'));
    }
}
