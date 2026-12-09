<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class WisataTidakDitemukanException extends WakalokaException
{
    public function __construct(public readonly int $idWisata)
    {
        parent::__construct("Destinasi dengan ID {$idWisata} tidak ditemukan.");
    }

    public function status(): int
    {
        return 404;
    }

    public function kode(): string
    {
        return 'wisata_tidak_ditemukan';
    }

    public function data(): array
    {
        return ['id_wisata' => $this->idWisata];
    }
}
