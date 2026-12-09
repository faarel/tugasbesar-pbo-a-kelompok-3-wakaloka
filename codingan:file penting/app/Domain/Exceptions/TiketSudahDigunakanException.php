<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class TiketSudahDigunakanException extends WakalokaException
{
    public function __construct(public readonly string $idTiket)
    {
        parent::__construct("Tiket {$idTiket} sudah digunakan dan tidak dapat divalidasi lagi.");
    }

    public function status(): int
    {
        return 409;
    }

    public function kode(): string
    {
        return 'tiket_sudah_digunakan';
    }

    public function data(): array
    {
        return ['id_tiket' => $this->idTiket];
    }
}
