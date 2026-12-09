<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Entities\Tiket;
use App\Domain\Enums\StatusTiket;
use App\Domain\Repositories\TiketRepositoryInterface;
use App\Domain\ValueObjects\MasaBerlaku;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

final class DbTiketRepository implements TiketRepositoryInterface
{
    public function cari(string $idTiket): ?Tiket
    {
        $r = DB::table('tiket')->where('id_tiket', $idTiket)->first();

        return $r ? new Tiket($r->id_tiket, (int) $r->id_pemesanan, StatusTiket::from($r->status_tiket), new MasaBerlaku(new DateTimeImmutable($r->tgl_berlaku))) : null;
    }

    public function tandaiTerpakai(string $idTiket, DateTimeImmutable $sekarang): bool
    {
        // Satu UPDATE bersyarat: hanya berhasil jika masih aktif dan belum lewat masa berlaku
        return DB::table('tiket')
            ->where('id_tiket', $idTiket)
            ->where('status_tiket', StatusTiket::Aktif->value)
            ->whereDate('tgl_berlaku', '>=', $sekarang->format('Y-m-d'))
            ->update(['status_tiket' => StatusTiket::Terpakai->value]) === 1;
    }
}
