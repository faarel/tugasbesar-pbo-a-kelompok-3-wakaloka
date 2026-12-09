<?php

declare(strict_types=1);

namespace App\Domain\Contracts;

/** Kontrak untuk apa pun yang punya nilai rupiah: item tagihan maupun tagihan secara keseluruhan. */
interface DapatDihitung
{
    public function subtotal(): int;

    public function deskripsi(): string;
}
