<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class KredensialTidakValidException extends WakalokaException
{
    public function __construct()
    {
        parent::__construct("Email atau nomor telepon dan kata sandi tidak sesuai.");
    }

    public function status(): int
    {
        return 401;
    }

    public function kode(): string
    {
        return 'kredensial_tidak_valid';
    }
}
