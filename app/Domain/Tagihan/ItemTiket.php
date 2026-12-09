<?php

declare(strict_types=1);

namespace App\Domain\Tagihan;

/** Baris tiket masuk destinasi: harga tiket × jumlah orang. */
final class ItemTiket extends ItemTagihan
{
    public function jenis(): string
    {
        return 'tiket';
    }
}
