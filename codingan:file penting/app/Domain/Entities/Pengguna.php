<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\PeranPengguna;

final class Pengguna
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $nama,
        public readonly string $email,
        public readonly string $noTelp,
        public readonly string $passwordHash,
        public readonly PeranPengguna $peran,
    ) {
    }

    public function denganId(int $id): self
    {
        return new self($id, $this->nama, $this->email, $this->noTelp, $this->passwordHash, $this->peran);
    }

    /** Hash sandi tidak pernah ikut ke keluaran API. */
    public function toArray(): array
    {
        return [
            'id_pengguna' => $this->id,
            'nama' => $this->nama,
            'email' => $this->email,
            'no_telp' => $this->noTelp,
            'peran' => $this->peran->value,
        ];
    }
}
