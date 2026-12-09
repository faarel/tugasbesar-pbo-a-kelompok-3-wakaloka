<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\StatusTiket;
use App\Domain\Exceptions\TiketKedaluwarsaException;
use App\Domain\Exceptions\TiketSudahDigunakanException;
use App\Domain\ValueObjects\MasaBerlaku;
use DateTimeImmutable;

final class Tiket
{
    public function __construct(
        public readonly string $id,
        public readonly int $idPemesanan,
        public readonly StatusTiket $status,
        public readonly MasaBerlaku $masaBerlaku,
    ) {
    }

    /** Tiket baru selalu aktif dan memiliki ID unik (BR-05). idPemesanan diisi saat disimpan. */
    public static function baru(MasaBerlaku $masa, int $idPemesanan = 0): self
    {
        return new self(self::uuid(), $idPemesanan, StatusTiket::Aktif, $masa);
    }

    public static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }

    public function untukPemesanan(int $idPemesanan): self
    {
        return new self($this->id, $idPemesanan, $this->status, $this->masaBerlaku);
    }

    public function statusEfektif(DateTimeImmutable $sekarang): StatusTiket
    {
        return StatusTiket::hitung($this->status, $this->masaBerlaku, $sekarang);
    }

    /** Melempar exception yang membawa data alasan penolakan jika tiket tidak bisa divalidasi. */
    public function pastikanBisaDivalidasi(DateTimeImmutable $sekarang): void
    {
        match ($this->statusEfektif($sekarang)) {
            StatusTiket::Terpakai => throw new TiketSudahDigunakanException($this->id),
            StatusTiket::Kedaluwarsa => throw new TiketKedaluwarsaException($this->id, $this->masaBerlaku->akhirTeks()),
            StatusTiket::Aktif => null,
        };
    }

    public function toArray(DateTimeImmutable $sekarang): array
    {
        $status = $this->statusEfektif($sekarang);

        return [
            'id_tiket' => $this->id,
            'status' => $status->value,
            'status_label' => $status->label(),
            'berlaku_sampai' => $this->masaBerlaku->akhirTeks(),
        ];
    }
}
