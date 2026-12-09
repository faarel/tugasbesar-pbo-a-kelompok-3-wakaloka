<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class TiketKedaluwarsaException extends WakalokaException
{
    public function __construct(public readonly string $idTiket, public readonly string $berlakuSampai)
    {
        parent::__construct("Tiket {$idTiket} sudah kedaluwarsa sejak {$berlakuSampai}.");
    }

    public function status(): int
    {
        return 409;
    }

    public function kode(): string
    {
        return 'tiket_kedaluwarsa';
    }

    public function data(): array
    {
        return ['id_tiket' => $this->idTiket, 'berlaku_sampai' => $this->berlakuSampai];
    }
}
