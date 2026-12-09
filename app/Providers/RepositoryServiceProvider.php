<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Services\AuthService;
use App\Domain\Contracts\JamInterface;
use App\Domain\Repositories\PemesananRepositoryInterface;
use App\Domain\Repositories\PenggunaRepositoryInterface;
use App\Domain\Repositories\TiketRepositoryInterface;
use App\Domain\Repositories\WisataRepositoryInterface;
use App\Infrastructure\Clock\JamSistem;
use App\Infrastructure\Repositories\DbPemesananRepository;
use App\Infrastructure\Repositories\DbPenggunaRepository;
use App\Infrastructure\Repositories\DbTiketRepository;
use App\Infrastructure\Repositories\DbWisataRepository;
use Illuminate\Support\ServiceProvider;

/** Tempat satu-satunya yang tahu implementasi konkret; sisanya hanya bergantung pada interface (dependency injection). */
class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PenggunaRepositoryInterface::class, DbPenggunaRepository::class);
        $this->app->bind(WisataRepositoryInterface::class, DbWisataRepository::class);
        $this->app->bind(PemesananRepositoryInterface::class, DbPemesananRepository::class);
        $this->app->bind(TiketRepositoryInterface::class, DbTiketRepository::class);
        $this->app->bind(JamInterface::class, fn () => new JamSistem(config('app.timezone')));

        $this->app->bind(AuthService::class, fn ($app) => new AuthService(
            $app->make(PenggunaRepositoryInterface::class),
            (string) config('wakaloka.kode_petugas'),
        ));
    }
}
