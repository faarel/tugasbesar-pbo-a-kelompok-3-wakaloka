<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use RuntimeException;

/**
 * Induk semua exception domain Wakaloka (pewarisan).
 * Setiap turunan membawa data spesifik dan tahu kode serta status HTTP-nya sendiri.
 */
abstract class WakalokaException extends RuntimeException
{
    abstract public function status(): int;

    abstract public function kode(): string;

    /** @return array<string,mixed> data tambahan yang ikut dikirim ke klien */
    public function data(): array
    {
        return [];
    }
}
