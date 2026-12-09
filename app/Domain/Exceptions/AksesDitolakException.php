<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class AksesDitolakException extends WakalokaException
{
    public function __construct(public readonly string $peranDibutuhkan)
    {
        parent::__construct("Akses ditolak. Endpoint ini khusus peran {$peranDibutuhkan}.");
    }

    public function status(): int
    {
        return 403;
    }

    public function kode(): string
    {
        return 'akses_ditolak';
    }

    public function data(): array
    {
        return ['peran_dibutuhkan' => $this->peranDibutuhkan];
    }
}
