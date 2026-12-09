<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class TanggalKunjunganTidakValidException extends WakalokaException
{
    public function __construct(public readonly string $tanggal)
    {
        parent::__construct("Tanggal kunjungan {$tanggal} tidak boleh sebelum hari ini.");
    }

    public function status(): int
    {
        return 422;
    }

    public function kode(): string
    {
        return 'tanggal_kunjungan_tidak_valid';
    }

    public function data(): array
    {
        return ['tanggal' => $this->tanggal];
    }
}
