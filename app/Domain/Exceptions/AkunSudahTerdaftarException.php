<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class AkunSudahTerdaftarException extends WakalokaException
{
    public function __construct(public readonly string $kolom)
    {
        parent::__construct("{$kolom} sudah terdaftar.");
    }

    public function status(): int
    {
        return 422;
    }

    public function kode(): string
    {
        return 'akun_sudah_terdaftar';
    }

    public function data(): array
    {
        return ['kolom' => $this->kolom];
    }
}
