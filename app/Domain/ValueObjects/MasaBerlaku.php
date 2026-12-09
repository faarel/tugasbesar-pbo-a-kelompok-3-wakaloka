<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use DateTimeImmutable;

/** Tanggal terakhir tiket berlaku (inklusif). Tidak bisa diubah setelah dibuat. */
final readonly class MasaBerlaku
{
    public const HARI = 7;

    public function __construct(public DateTimeImmutable $akhir)
    {
    }

    /** Kunjungan 25 April berlaku sampai 2 Mei (tujuh hari sesudahnya). */
    public static function dariKunjungan(DateTimeImmutable $kunjungan, int $hari = self::HARI): self
    {
        return new self($kunjungan->modify("+{$hari} days"));
    }

    public function sudahLewat(DateTimeImmutable $sekarang): bool
    {
        return $sekarang->format('Y-m-d') > $this->akhir->format('Y-m-d');
    }

    public function akhirTeks(): string
    {
        return $this->akhir->format('Y-m-d');
    }
}
