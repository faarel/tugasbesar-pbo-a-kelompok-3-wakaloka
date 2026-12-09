<?php

declare(strict_types=1);

namespace Tests\Support;

use DateTimeImmutable;
use DateTimeZone;

final class Waktu
{
    public static function di(string $teks): DateTimeImmutable
    {
        return new DateTimeImmutable($teks, new DateTimeZone('Asia/Jakarta'));
    }
}
