<?php

declare(strict_types=1);

namespace App\Infrastructure\Clock;

use App\Domain\Contracts\JamInterface;
use DateTimeImmutable;
use DateTimeZone;

/** Waktu sungguhan pada zona waktu aplikasi (bawaan Asia/Jakarta, sama dengan config/app.php). */
final class JamSistem implements JamInterface
{
    public function __construct(private readonly string $zona = 'Asia/Jakarta')
    {
    }

    public function sekarang(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone($this->zona));
    }
}
