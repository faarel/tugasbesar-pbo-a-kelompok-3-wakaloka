<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class TiketTidakDitemukanException extends WakalokaException
{
    public function __construct(public readonly string $idTiket)
    {
        parent::__construct("Tiket dengan ID {$idTiket} tidak ditemukan.");
    }

    public function status(): int
    {
        return 404;
    }

    public function kode(): string
    {
        return 'tiket_tidak_ditemukan';
    }

    public function data(): array
    {
        return ['id_tiket' => $this->idTiket];
    }
}
