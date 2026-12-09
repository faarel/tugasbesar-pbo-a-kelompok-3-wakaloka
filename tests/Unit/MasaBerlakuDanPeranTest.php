<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Enums\PeranPengguna;
use App\Domain\ValueObjects\MasaBerlaku;
use PHPUnit\Framework\TestCase;
use Tests\Support\Waktu;

class MasaBerlakuDanPeranTest extends TestCase
{
    public function test_kunjungan_25_april_berlaku_sampai_2_mei(): void
    {
        $this->assertSame('2026-05-02', MasaBerlaku::dariKunjungan(Waktu::di('2026-04-25 00:00'))->akhirTeks());
    }

    public function test_batas_masa_berlaku_inklusif(): void
    {
        $m = MasaBerlaku::dariKunjungan(Waktu::di('2026-04-25 00:00'));
        $this->assertFalse($m->sudahLewat(Waktu::di('2026-05-02 20:00')));
        $this->assertTrue($m->sudahLewat(Waktu::di('2026-05-03 00:01')));
    }

    public function test_peran_wisatawan_hanya_boleh_memesan(): void
    {
        $this->assertTrue(PeranPengguna::Wisatawan->bolehMemesan());
        $this->assertFalse(PeranPengguna::Wisatawan->bolehMemvalidasi());
    }

    public function test_peran_petugas_hanya_boleh_memvalidasi(): void
    {
        $this->assertTrue(PeranPengguna::Petugas->bolehMemvalidasi());
        $this->assertFalse(PeranPengguna::Petugas->bolehMemesan());
        $this->assertSame('Petugas Loket', PeranPengguna::Petugas->label());
    }
}
