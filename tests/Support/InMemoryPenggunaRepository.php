<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Entities\Pengguna;
use App\Domain\Repositories\PenggunaRepositoryInterface;

/** Repository palsu di memori: bukti bahwa service hanya bergantung pada interface, bukan pada database. */
final class InMemoryPenggunaRepository implements PenggunaRepositoryInterface
{
    /** @var array<int,Pengguna> */
    public array $data = [];
    /** @var array<int,string> */
    public array $token = [];
    private int $urut = 0;

    public function cariByIdentitas(string $emailAtauTelp): ?Pengguna
    {
        foreach ($this->data as $p) {
            if ($p->email === $emailAtauTelp || $p->noTelp === $emailAtauTelp) {
                return $p;
            }
        }

        return null;
    }

    public function cariByTokenHash(string $tokenHash): ?Pengguna
    {
        $id = array_search($tokenHash, $this->token, true);

        return $id === false ? null : $this->data[$id];
    }

    public function emailAda(string $email): bool
    {
        return array_filter($this->data, fn (Pengguna $p) => $p->email === $email) !== [];
    }

    public function telpAda(string $noTelp): bool
    {
        return array_filter($this->data, fn (Pengguna $p) => $p->noTelp === $noTelp) !== [];
    }

    public function simpan(Pengguna $pengguna): Pengguna
    {
        $baru = $pengguna->denganId(++$this->urut);
        $this->data[$baru->id] = $baru;

        return $baru;
    }

    public function simpanTokenHash(int $idPengguna, string $tokenHash): void
    {
        $this->token[$idPengguna] = $tokenHash;
    }
}
