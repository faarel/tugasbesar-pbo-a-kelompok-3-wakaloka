<?php

declare(strict_types=1);

namespace App\Domain\Contracts;

use DateTimeImmutable;

/** Sumber waktu. Diganti JamTetap saat pengujian supaya hasil tes tidak bergantung pada tanggal hari ini. */
interface JamInterface
{
    public function sekarang(): DateTimeImmutable;
}
