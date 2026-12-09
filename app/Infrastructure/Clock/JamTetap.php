<?php

declare(strict_types=1);

namespace App\Infrastructure\Clock;

use App\Domain\Contracts\JamInterface;
use DateTimeImmutable;

/** Waktu yang dibekukan, dipakai pada unit test. */
final class JamTetap implements JamInterface
{
    public function __construct(private DateTimeImmutable $waktu)
    {
    }

    public function pindahKe(DateTimeImmutable $waktu): void
    {
        $this->waktu = $waktu;
    }

    public function sekarang(): DateTimeImmutable
    {
        return $this->waktu;
    }
}
